<?php

namespace Tests\Feature;

use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Livewire\SendPost;
use App\Models\Category;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\Province;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class SeguridadFinalTest extends TestCase
{
    use RefreshDatabase;

    public function test_cabeceras_http_de_seguridad_en_respuestas_web(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');

        $csp = (string) $response->headers->get('Content-Security-Policy');
        $this->assertStringContainsString("default-src 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
    }

    public function test_redireccion_de_notificacion_bloquea_confusion_de_prefijo(): void
    {
        $user = User::factory()->create();
        $id = (string) Str::uuid();

        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'App\\Notifications\\ReportResolved',
            'notifiable_type' => User::class,
            'notifiable_id' => $user->id,
            'data' => json_encode(['url' => rtrim(url('/'), '/').'.evil.com/phish']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('notifications.redirect', $id))
            ->assertRedirect(route('notifications.index'));
    }

    public function test_matriz_de_roles_en_paneles_mensajes_y_pestanas(): void
    {
        $userA = User::factory()->create(['role' => 'USER']);
        $userB = User::factory()->create(['role' => 'USER']);
        $mod = User::factory()->create(['role' => 'MODERATOR']);
        $admin = User::factory()->create(['role' => 'ADMIN']);

        $conv = Conversation::create([
            'kind' => Conversation::KIND_DIRECT,
            'pair_key' => min($userA->id, $userB->id).'-'.max($userA->id, $userB->id),
            'last_message_at' => now(),
        ]);
        $conv->participants()->attach([$userA->id, $userB->id]);

        // Visitante: bloqueado en zonas privadas; en portada los feeds privados se ignoran
        $this->get('/admin-panel')->assertForbidden();
        $this->get('/moderation-panel')->assertForbidden();
        $this->get('/mensajes')->assertRedirect('/login');
        $this->get('/?feed=para-ti')->assertOk();
        $this->get('/?feed=cerca')->assertOk();

        // USER: 403 en paneles
        $this->actingAs($userA)->get('/admin-panel')->assertForbidden();
        $this->actingAs($userA)->get('/moderation-panel')->assertForbidden();

        // MODERATOR: solo /moderation-panel y 404 en conversación ajena
        $this->actingAs($mod)->get('/moderation-panel')->assertOk();
        $this->actingAs($mod)->get('/admin-panel')->assertForbidden();
        $this->actingAs($mod)->get(route('messages.show', $conv))->assertNotFound();

        // ADMIN: solo /admin-panel y 404 en conversación ajena
        $this->actingAs($admin)->get('/admin-panel')->assertOk();
        $this->actingAs($admin)->get('/moderation-panel')->assertForbidden();
        $this->actingAs($admin)->get(route('messages.show', $conv))->assertNotFound();
    }

    public function test_busco_rival_rechaza_peticion_manipulada_sin_provincia(): void
    {
        $user = User::factory()->create(['province_id' => null]);
        $deporte = Category::create(['name' => 'Fútbol']);

        Livewire::actingAs($user)
            ->test(SendPost::class)
            ->set('form.category_id', $deporte->category_id)
            ->set('form.kind', Post::KIND_RIVAL)
            ->set('form.province_id', '')
            ->set('form.title', 'Busco equipo rival este sábado')
            ->set('form.content', 'Partido amistoso de fútbol 7.')
            ->call('sendPost')
            ->assertHasErrors(['form.province_id']);

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_mapa_provincia_escapa_html_y_desactiva_cache(): void
    {
        $autor = User::factory()->create();
        $deporte = Category::create(['name' => 'Pádel']);
        $provincia = Province::where('slug', 'madrid')->firstOrFail();

        Post::create([
            'title' => '<script>alert(1)</script> Partido en Madrid',
            'content' => 'Buscamos dos jugadores.',
            'category_id' => $deporte->category_id,
            'kind' => Post::KIND_RIVAL,
            'province_id' => $provincia->id,
            'user_id' => $autor->id,
            'creation_date' => now(),
        ]);

        $response = $this->get(route('mapa.provincia', ['slug' => 'madrid', 'pestana' => 'jugar']));
        $response->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);

        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_subida_de_avatar_rechaza_archivo_falso_con_extension_jpg(): void
    {
        $user = User::factory()->create();
        $falso = UploadedFile::fake()->createWithContent('avatar.jpg', '<?php echo "no soy imagen"; ?>');

        try {
            app(UpdateUserProfileInformation::class)->update($user, [
                'name' => $user->name,
                'username' => $user->username,
                'email' => $user->email,
                'photo' => $falso,
            ]);
            $this->fail('Se esperaba ValidationException al subir un archivo no imagen como .jpg');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('photo', $e->errors());
        }

        $this->assertNull($user->fresh()->profile_photo_path);
    }

    public function test_usuario_suspendido_no_puede_publicar_aunque_invoque_livewire(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->create(['role' => 'ADMIN']);
        $deporte = Category::create(['name' => 'Baloncesto']);

        Sanction::create([
            'user_id' => $user->id,
            'moderator_id' => $admin->id,
            'sanction_type' => 'SUSPENSION',
            'reason' => 'Prueba de bloqueo',
            'expires_at' => now()->addDays(2),
        ]);

        Livewire::actingAs($user)
            ->test(SendPost::class)
            ->set('form.category_id', $deporte->category_id)
            ->set('form.title', 'Intento estando suspendido')
            ->set('form.content', 'No debería dejarme publicar.')
            ->call('sendPost')
            ->assertForbidden();

        $this->assertDatabaseCount('posts', 0);
    }
}
