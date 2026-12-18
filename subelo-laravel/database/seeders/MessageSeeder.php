<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\Post;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Conversaciones de ejemplo entre cuentas de demo (sin notificaciones y 100 % idempotente).
 * Crea 3 conversaciones directas (una con contexto de post) y 1 chat de convocatoria «Faltan jugadores».
 */
class MessageSeeder extends Seeder
{
    public function run(): void
    {
        $marcos = User::where('email', 'marcos@subelo.test')->first();
        $ana = User::where('email', 'ana@subelo.test')->first();
        $irene = User::where('email', 'irene@subelo.test')->first();
        $lucia = User::where('email', 'lucia@subelo.test')->first();

        if (! $marcos || ! $ana || ! $irene || ! $lucia) {
            return;
        }

        $postMarcos = Post::where('user_id', $marcos->id)->orderBy('post_id')->first();

        // 1. Directa Marcos ↔ Ana con contexto de post (1 mensaje sin leer para Marcos)
        $this->sembrarDirecta(
            $marcos,
            $ana,
            [
                ['autor' => $ana, 'body' => '¡Gran crónica! ¿Al final seguís jugando en la misma pista los jueves?', 'hace_min' => 140, 'post_id' => $postMarcos?->post_id],
                ['autor' => $marcos, 'body' => 'Sí, a las 20:00 en la pista exterior. Si os apetece pasaros algún día avisad.', 'hace_min' => 115, 'post_id' => null],
                ['autor' => $ana, 'body' => 'Genial, este jueves me paso con raqueta y balón por si falta alguien.', 'hace_min' => 25, 'post_id' => null],
            ],
            lecturaA: now()->subMinutes(100),
            lecturaB: now()->subMinutes(20),
        );

        // 2. Directa Marcos ↔ Irene (todo leído)
        $this->sembrarDirecta(
            $marcos,
            $irene,
            [
                ['autor' => $irene, 'body' => '¿Sabes si abre el pabellón este domingo por la mañana?', 'hace_min' => 1440, 'post_id' => null],
                ['autor' => $marcos, 'body' => 'Sí, de 9:30 a 14:00, aunque conviene llegar pronto porque hay liga escolar.', 'hace_min' => 1410, 'post_id' => null],
            ],
            lecturaA: now()->subMinutes(1400),
            lecturaB: now()->subMinutes(1400),
        );

        // 3. Directa Ana ↔ Lucía (todo leído)
        $this->sembrarDirecta(
            $ana,
            $lucia,
            [
                ['autor' => $ana, 'body' => 'Hola Lucía, gracias por confirmar el horario del torneo de barrio.', 'hace_min' => 2880, 'post_id' => null],
                ['autor' => $lucia, 'body' => '¡Nada! Cualquier duda sobre las pistas nos dices por aquí.', 'hace_min' => 2850, 'post_id' => null],
            ],
            lecturaA: now()->subMinutes(2800),
            lecturaB: now()->subMinutes(2800),
        );

        // 4. Chat de convocatoria «Faltan jugadores» (3 mensajes entre autor y apuntados reales)
        $convocatoria = Post::where('kind', Post::KIND_SIGNUPS)
            ->where('slots', '>', 0)
            ->whereHas('signups')
            ->with(['user', 'signups' => fn ($q) => $q->with('user')->orderBy('id')])
            ->orderBy('post_id')
            ->first();

        if ($convocatoria && $convocatoria->user && $convocatoria->signups->isNotEmpty()) {
            $this->sembrarConvocatoria($convocatoria);
        }
    }

    /**
     * @param  list<array{autor: User, body: string, hace_min: int, post_id: ?int}>  $mensajes
     */
    private function sembrarDirecta(User $a, User $b, array $mensajes, $lecturaA, $lecturaB): void
    {
        $pairKey = Conversation::pairKey((int) $a->id, (int) $b->id);

        if (Conversation::where('pair_key', $pairKey)->exists()) {
            return;
        }

        $ultimo = null;
        $conv = Conversation::create([
            'kind' => Conversation::KIND_DIRECT,
            'post_id' => null,
            'pair_key' => $pairKey,
            'last_message_at' => null,
        ]);

        foreach ($mensajes as $datos) {
            $fecha = now()->subMinutes($datos['hace_min']);
            $msg = new Message([
                'conversation_id' => $conv->id,
                'user_id' => $datos['autor']->id,
                'body' => $datos['body'],
                'post_id' => $datos['post_id'],
            ]);
            $msg->created_at = $fecha;
            $msg->updated_at = $fecha;
            $msg->save();
            $ultimo = $fecha;
        }

        $conv->forceFill(['last_message_at' => $ultimo])->save();

        DB::table('conversation_user')->insertOrIgnore([
            [
                'conversation_id' => $conv->id,
                'user_id' => $a->id,
                'last_read_at' => $lecturaA,
                'created_at' => $ultimo ?? now(),
                'updated_at' => $ultimo ?? now(),
            ],
            [
                'conversation_id' => $conv->id,
                'user_id' => $b->id,
                'last_read_at' => $lecturaB,
                'created_at' => $ultimo ?? now(),
                'updated_at' => $ultimo ?? now(),
            ],
        ]);
    }

    private function sembrarConvocatoria(Post $post): void
    {
        if (Conversation::where('kind', Conversation::KIND_SIGNUP)->where('post_id', $post->post_id)->exists()) {
            return;
        }

        $autor = $post->user;
        $apuntado1 = $post->signups->first()?->user;
        $apuntado2 = $post->signups->skip(1)->first()?->user ?? $apuntado1;

        if (! $autor || ! $apuntado1) {
            return;
        }

        $conv = Conversation::create([
            'kind' => Conversation::KIND_SIGNUP,
            'post_id' => $post->post_id,
            'pair_key' => null,
            'last_message_at' => null,
        ]);

        $mensajes = [
            ['autor' => $autor, 'body' => '¡Bienvenidos al chat del equipo! Quedamos 10 minutos antes en la entrada para calentar.', 'hace_min' => 180],
            ['autor' => $apuntado1, 'body' => 'Perfecto, yo llevo balón y un par de petos de sobra.', 'hace_min' => 120],
            ['autor' => $apuntado2, 'body' => 'Apuntado, allí estaré puntual.', 'hace_min' => 60],
        ];

        $ultimo = null;
        foreach ($mensajes as $datos) {
            $fecha = now()->subMinutes($datos['hace_min']);
            $msg = new Message([
                'conversation_id' => $conv->id,
                'user_id' => $datos['autor']->id,
                'body' => $datos['body'],
                'post_id' => null,
            ]);
            $msg->created_at = $fecha;
            $msg->updated_at = $fecha;
            $msg->save();
            $ultimo = $fecha;
        }

        $conv->forceFill(['last_message_at' => $ultimo])->save();

        // Solo el autor deja registrada su lectura inicial; el resto crea su fila al entrar
        DB::table('conversation_user')->insertOrIgnore([
            'conversation_id' => $conv->id,
            'user_id' => $autor->id,
            'last_read_at' => $ultimo,
            'created_at' => $ultimo ?? now(),
            'updated_at' => $ultimo ?? now(),
        ]);
    }
}
