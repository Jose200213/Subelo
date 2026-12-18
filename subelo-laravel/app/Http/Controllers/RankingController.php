<?php

namespace App\Http\Controllers;

use App\Support\Reputacion;
use App\Support\Temporadas;
use Illuminate\Http\Request;

// «Ranking» (/ranking): por defecto, la temporada en curso (votos de este mes); con
// ?vista=historico, el ranking global de siempre. Pública, también sin sesión.
class RankingController extends Controller
{
    // Puestos que se muestran
    public const PUESTOS = 10;

    public const VISTA_HISTORICO = 'historico';

    public function __invoke(Request $request)
    {
        $historico = $request->query('vista') === self::VISTA_HISTORICO;
        $temporada = Temporadas::actual();

        // Una sola consulta en cada vista: los usuarios ya ordenados y con sus puntos (en la
        // temporada, también los globales para su nivel)
        $jugadores = $historico
            ? Reputacion::ranking(self::PUESTOS)
            : Temporadas::ranking($temporada, self::PUESTOS);

        return view('ranking', [
            'historico' => $historico,
            'temporada' => $temporada,
            'quedan' => Temporadas::cuentaAtras($temporada),
            'jugadores' => $jugadores,
            'puntosDelLider' => (int) $jugadores->first()?->puntos,
            'niveles' => Reputacion::NIVELES,
        ]);
    }
}
