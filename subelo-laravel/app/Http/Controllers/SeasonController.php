<?php

namespace App\Http\Controllers;

use App\Models\Season;
use App\Support\Temporada;
use App\Support\Temporadas;

// Temporadas pasadas (públicas): el archivo (/temporadas) y el podio de cada una
// (/temporadas/{año}-{mes}). La temporada en curso vive en /ranking.
class SeasonController extends Controller
{
    // Puestos de la lista de cada temporada (podio guardado + el resto recalculado)
    public const PUESTOS = 10;

    public function index()
    {
        // Dos consultas: las temporadas cerradas y su podio (con los usuarios, una más)
        $temporadas = Season::closed()
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->with('results.user')
            ->paginate(12);

        return view('seasons.index', ['temporadas' => $temporadas]);
    }

    public function show(string $temporada)
    {
        $mes = Temporada::desdeSlug($temporada);
        abort_if($mes === null, 404);

        // La de este mes no tiene página propia: está en curso en /ranking
        if ($mes->esActual()) {
            return redirect()->route('ranking');
        }

        // Solo las cerradas (una pasada sin cerrar, o una futura, no existe todavía)
        $season = Season::closed()
            ->where('year', $mes->año)
            ->where('month', $mes->mes)
            ->with('results.user')
            ->first();
        abort_if($season === null, 404);

        // Podio: lo guardado al cerrar. Resto de puestos: recalculado ahora (no se guarda), sin
        // repetir a quien ya está en el podio
        $podio = $season->results->filter(fn ($resultado) => $resultado->user !== null)->values();
        $enElPodio = $podio->pluck('user_id')->all();
        $resto = Temporadas::ranking($mes, self::PUESTOS + count($enElPodio))
            ->reject(fn ($user) => in_array($user->id, $enElPodio, true))
            ->take(self::PUESTOS - 3)
            ->values();

        return view('seasons.show', [
            'season' => $season,
            'temporada' => $mes,
            'podio' => $podio,
            'resto' => $resto,
            'puntosDelLider' => (int) $podio->first()?->points,
            'anterior' => Season::closed()->where('ends_at', '<=', $season->starts_at)->orderByDesc('ends_at')->first(),
            'siguiente' => Season::closed()->where('starts_at', '>=', $season->ends_at)->orderBy('starts_at')->first(),
        ]);
    }
}
