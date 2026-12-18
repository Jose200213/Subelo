<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\LevelUp;
use App\Support\Temporada;
use App\Support\Temporadas;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;

// Portada pública: cualquiera puede leerla; publicar, votar y reportar piden sesión.
// Los posts los carga el componente Livewire PostList (filtros, orden y paginación).
class HomeController extends Controller
{
    public function __invoke()
    {
        // Un visitante que inicie sesión desde aquí vuelve a la portada con sus filtros
        if (Auth::guest()) {
            session()->put('url.intended', url()->full());
        }

        return view('homepage', [
            'levelUp' => $this->levelUpPendiente(),
            'liderTemporada' => $this->liderTemporadaParaVisitante(),
        ]);
    }

    /**
     * Líder de la temporada en curso para la ficha del campo de fútbol (solo visitantes).
     * Una sola consulta constante vía Temporadas::ranking (sin baneados ni autovotos).
     *
     * @return array{usuario: User, temporada: Temporada, dias: int}|null
     */
    private function liderTemporadaParaVisitante(): ?array
    {
        if (Auth::check()) {
            return null;
        }

        $temporada = Temporadas::actual();
        $usuario = Temporadas::ranking($temporada, limite: 1)->first();

        if (! $usuario) {
            return null;
        }

        return [
            'usuario' => $usuario,
            'temporada' => $temporada,
            'dias' => Temporadas::cuentaAtras($temporada),
        ];
    }

    /**
     * Una subida de nivel sin leer, para felicitar con una tarjeta (solo con sesión y en la
     * página 1). Una consulta por el índice de no leídas; si hay, se marca leída al enseñarla
     * (una más, solo entonces).
     */
    private function levelUpPendiente(): ?DatabaseNotification
    {
        $user = Auth::user();

        if (! $user || (int) request()->query('page', 1) !== 1) {
            return null;
        }

        $aviso = $user->unreadNotifications()->where('type', LevelUp::class)->latest()->first();
        $aviso?->markAsRead();

        return $aviso;
    }
}
