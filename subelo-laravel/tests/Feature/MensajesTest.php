<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// L2: los errores de login y validación salen en español
class MensajesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_incorrecto_en_espanol(): void
    {
        $usuario = User::factory()->create();

        $this->from('/login')
            ->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta'])
            ->assertSessionHasErrors(['email' => 'Estas credenciales no coinciden con nuestros registros.']);
    }

    public function test_demasiados_intentos_vuelve_al_login_con_mensaje_en_espanol(): void
    {
        $usuario = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta']);
        }

        $respuesta = $this->from('/login')->post('/login', ['email' => $usuario->email, 'password' => 'incorrecta']);

        $respuesta->assertRedirect('/login');
        $this->assertStringStartsWith('Demasiados intentos', session('errors')->first('email'));
    }

    public function test_validacion_del_registro_en_espanol(): void
    {
        $this->from('/register')
            ->post('/register', ['name' => '', 'username' => 'ok_user', 'email' => 'no-es-email', 'password' => '1', 'password_confirmation' => '2'])
            ->assertSessionHasErrors([
                'name' => 'El campo nombre es obligatorio.',
                'email' => 'El campo correo electrónico debe ser una dirección de correo válida.',
            ]);
    }
}
