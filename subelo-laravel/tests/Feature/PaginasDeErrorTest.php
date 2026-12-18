<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Las páginas de error están en español, con el diseño de la web y un enlace para volver
class PaginasDeErrorTest extends TestCase
{
    use RefreshDatabase;

    public function test_el_404_esta_en_espanol_y_enlaza_a_la_portada(): void
    {
        $this->get('/esta-pagina-no-existe')
            ->assertNotFound()
            ->assertSee('Balón fuera')
            ->assertSee('Volver al inicio')
            ->assertSee('lang="es"', false)
            ->assertDontSee('Not Found');
    }

    public function test_el_403_esta_en_espanol(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin-panel'))
            ->assertForbidden()
            ->assertSee('Tarjeta roja')
            ->assertSee('Volver al inicio')
            ->assertDontSee('Forbidden');
    }

    public function test_existen_las_seis_paginas_de_error_con_su_titulo(): void
    {
        $titulos = [
            403 => 'Tarjeta roja', 404 => 'Balón fuera', 419 => 'Tiempo cumplido',
            429 => 'Juego demasiado rápido', 500 => 'Jugador lesionado', 503 => 'Estamos en el descanso',
        ];

        foreach ($titulos as $codigo => $titulo) {
            $html = view("errors.{$codigo}")->render();

            $this->assertStringContainsString($titulo, $html);
            $this->assertStringContainsString("Error {$codigo}", $html);
            $this->assertSame(1, substr_count($html, '<h1'), "La página {$codigo} debe tener un único h1.");
        }
    }
}
