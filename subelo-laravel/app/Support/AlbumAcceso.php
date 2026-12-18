<?php

namespace App\Support;

/**
 * La página del álbum de las pantallas de acceso (login y registro). Es decorativa: los cromos
 * son de personas ficticias, fijos y sin consultas (ninguno coincide con una cuenta sembrada),
 * y no llevan números ni puntos que puedan pasar por datos reales. Lo único que se calcula es
 * el nombre de la temporada en curso (App\Support\Temporada, sin base de datos).
 *
 * Rejilla de 4 filas: tu hueco ocupa 2 × 2 en el centro (columnas 2-3, filas 2-3) y lo rodean
 * 12 huecos. Si la página es ancha se añade una columna a cada lado (6 columnas, `ancho`).
 */
final class AlbumAcceso
{
    /**
     * Huecos que rodean al tuyo, por filas. `columna`: 1-4 en la rejilla de 4 columnas; 0 y 5
     * son las columnas que solo salen en la de 6. `cromo` null = hueco impreso vacío.
     * `movil` = orden en la tira del móvil (sin valor, no sale); `giro` en grados.
     */
    public const HUECOS = [
        ['fila' => 1, 'columna' => 0, 'cromo' => ['alba_globo', 'suplente', 'padel'], 'giro' => 1.1],
        ['fila' => 1, 'columna' => 1, 'cromo' => ['rafa_10', 'titular', 'futbol'], 'giro' => -1.4],
        ['fila' => 1, 'columna' => 2, 'cromo' => ['nerea_run', 'crack', 'running'], 'giro' => 0.9, 'movil' => 1],
        ['fila' => 1, 'columna' => 3, 'cromo' => ['dani_tenis', 'suplente', 'tenis'], 'giro' => -0.6],
        ['fila' => 1, 'columna' => 4, 'cromo' => ['lapivot', 'suplente', 'balonmano'], 'giro' => 1.6, 'movil' => 5],
        ['fila' => 1, 'columna' => 5, 'cromo' => null],
        ['fila' => 2, 'columna' => 0, 'cromo' => null],
        ['fila' => 2, 'columna' => 1, 'cromo' => ['mati_padel', 'debutante', 'padel'], 'giro' => -0.8, 'movil' => 2],
        ['fila' => 2, 'columna' => 4, 'cromo' => ['eltoro', 'leyenda', 'baloncesto'], 'giro' => 1.2, 'movil' => 4],
        ['fila' => 2, 'columna' => 5, 'cromo' => ['noe_mate', 'titular', 'baloncesto'], 'giro' => -1.2],
        ['fila' => 3, 'columna' => 0, 'cromo' => ['gus_porteria', 'debutante', 'futbol'], 'giro' => 0.7],
        ['fila' => 3, 'columna' => 1, 'cromo' => null],
        ['fila' => 3, 'columna' => 4, 'cromo' => ['sara_voley', 'titular', 'voleibol'], 'giro' => -1.1],
        ['fila' => 3, 'columna' => 5, 'cromo' => ['iker_7m', 'crack', 'balonmano'], 'giro' => 1.4],
        ['fila' => 4, 'columna' => 0, 'cromo' => null],
        ['fila' => 4, 'columna' => 1, 'cromo' => ['vera_saque', 'debutante', 'voleibol'], 'giro' => 1.3],
        ['fila' => 4, 'columna' => 2, 'cromo' => ['luca_10k', 'suplente', 'running'], 'giro' => -0.9],
        ['fila' => 4, 'columna' => 3, 'cromo' => null],
        ['fila' => 4, 'columna' => 4, 'cromo' => ['paula_pala', 'titular', 'padel'], 'giro' => 0.6],
        ['fila' => 4, 'columna' => 5, 'cromo' => ['xavi_tiro', 'debutante', 'futbol'], 'giro' => -1.5],
    ];

    // Nombre visible de cada deporte (los slugs son los de las fichas .cat-{slug})
    public const DEPORTES = [
        'futbol' => 'Fútbol',
        'running' => 'Running',
        'tenis' => 'Tenis',
        'balonmano' => 'Balonmano',
        'padel' => 'Pádel',
        'baloncesto' => 'Baloncesto',
        'voleibol' => 'Voleibol',
    ];

    // Centro de tu hueco en la rejilla de 4 columnas (para escalonar la entrada desde él)
    private const CENTRO = [2.5, 2.5];

    /** @return list<array{usuario: ?string, nivel: ?string, nombreNivel: ?string, deporte: ?string, nombreDeporte: ?string, inicial: ?string, giro: float, movil: ?int, columna: int, columnaAncha: int, ancho: bool, fila: int, retraso: int}> */
    public static function cromos(): array
    {
        $niveles = array_column(Reputacion::NIVELES, 'nombre', 'slug');

        return array_map(function (array $hueco) use ($niveles) {
            [$usuario, $nivel, $deporte] = $hueco['cromo'] ?? [null, null, null];
            $columna = $hueco['columna'];
            // Entrada escalonada desde tu hueco hacia fuera (ms)
            $retraso = (int) round(hypot($columna - self::CENTRO[0], $hueco['fila'] - self::CENTRO[1]) * 55);

            return [
                'usuario' => $usuario,
                'nivel' => $nivel,
                'nombreNivel' => $nivel ? $niveles[$nivel] : null,
                'deporte' => $deporte,
                'nombreDeporte' => $deporte ? self::DEPORTES[$deporte] : null,
                'inicial' => $usuario ? mb_strtoupper(mb_substr($usuario, 0, 1)) : null,
                'giro' => (float) ($hueco['giro'] ?? 0),
                'movil' => $hueco['movil'] ?? null,
                'columna' => $columna,
                'columnaAncha' => $columna + 1,
                'ancho' => $columna === 0 || $columna === 5,
                'fila' => $hueco['fila'],
                'retraso' => $retraso,
            ];
        }, self::HUECOS);
    }

    // «Temporada de diciembre»: cambia sola cada mes (hora de Madrid)
    public static function temporada(): string
    {
        return Temporada::actual()->nombre();
    }

    // Nivel de salida de toda cuenta nueva (Debutante, 0 puntos)
    public static function nivelInicial(): array
    {
        return Reputacion::NIVELES[0];
    }
}
