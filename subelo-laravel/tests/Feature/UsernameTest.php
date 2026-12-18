<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Tests\TestCase;

class UsernameTest extends TestCase
{
    use RefreshDatabase;

    private function registrar(string $username)
    {
        return $this->post('/register', [
            'name' => 'Persona',
            'username' => $username,
            'email' => 'persona@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);
    }

    public function test_el_registro_rechaza_usernames_invalidos(): void
    {
        foreach (['persona@example.com', 'ab', 'con espacios', str_repeat('a', 31), '<b>x</b>'] as $invalido) {
            $this->registrar($invalido)->assertSessionHasErrors('username');
        }

        $this->assertGuest();
    }

    public function test_el_registro_acepta_letras_numeros_y_guiones(): void
    {
        $this->registrar('pepe_futbol-23')->assertSessionHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_el_username_se_puede_editar_en_el_perfil(): void
    {
        $this->actingAs($usuario = User::factory()->create());

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', ['name' => $usuario->name, 'username' => 'nuevo_nombre', 'email' => $usuario->email])
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertSame('nuevo_nombre', $usuario->fresh()->username);
    }

    public function test_el_perfil_rechaza_un_username_invalido_o_repetido(): void
    {
        User::factory()->create(['username' => 'ocupado']);
        $this->actingAs($usuario = User::factory()->create());

        foreach (['mal username', 'ocupado'] as $invalido) {
            Livewire::test(UpdateProfileInformationForm::class)
                ->set('state', ['name' => $usuario->name, 'username' => $invalido, 'email' => $usuario->email])
                ->call('updateProfileInformation')
                ->assertHasErrors('username');
        }
    }

    public function test_un_usuario_antiguo_con_username_invalido_no_queda_bloqueado(): void
    {
        $this->actingAs($usuario = User::factory()->create(['username' => 'viejo@correo.com']));

        Livewire::test(UpdateProfileInformationForm::class)
            ->set('state', ['name' => 'Nombre Nuevo', 'username' => 'viejo@correo.com', 'email' => $usuario->email])
            ->call('updateProfileInformation')
            ->assertHasNoErrors();

        $this->assertSame('Nombre Nuevo', $usuario->fresh()->name);
    }
}
