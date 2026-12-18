<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;

// Actividad de un usuario para el mapa de calor del perfil: posts + comentarios
// por día en las últimas SEMANAS semanas. Sin tablas propias.
final class Actividad
{
    // Columnas del mapa (una por semana, de lunes a domingo); la última es la semana en curso
    public const SEMANAS = 26;

    // Contribuciones mínimas de un día para cada intensidad (0 = sin actividad).
    // Único sitio donde viven los cortes; los colores están en app.css (.heat-0 … .heat-4).
    public const NIVELES = [0 => 0, 1 => 1, 2 => 2, 3 => 3, 4 => 5];

    /**
     * @param  array<string, int>  $porDia  ['2026-11-13' => 3, …] solo días con actividad
     */
    public function __construct(
        private readonly array $porDia,
        private readonly Carbon $hoy,
    ) {}

    /**
     * Dos consultas agregadas (una por tabla, agrupadas por día). Los días se
     * recorren después en PHP sobre ese resultado: no hay una consulta por día.
     */
    public static function de(User $user, ?Carbon $hoy = null): self
    {
        $hoy = ($hoy ?? now())->copy()->startOfDay();
        $desde = self::primerDia($hoy);

        $porDia = [];

        foreach ([$user->posts(), $user->comments()] as $contenido) {
            $dias = $contenido
                ->where('creation_date', '>=', $desde)
                ->where('creation_date', '<', $hoy->copy()->addDay())
                ->toBase()
                ->reorder()
                ->selectRaw('DATE(creation_date) as dia, COUNT(*) as total')
                ->groupBy('dia')
                ->pluck('total', 'dia');

            foreach ($dias as $dia => $total) {
                $porDia[$dia] = ($porDia[$dia] ?? 0) + (int) $total;
            }
        }

        return new self($porDia, $hoy);
    }

    // Lunes de la primera semana del mapa
    public static function primerDia(Carbon $hoy): Carbon
    {
        return $hoy->copy()->startOfWeek(Carbon::MONDAY)->subWeeks(self::SEMANAS - 1)->startOfDay();
    }

    // Intensidad (0-4) que corresponde a un número de contribuciones
    public static function nivelPara(int $total): int
    {
        $nivel = 0;

        foreach (self::NIVELES as $candidato => $minimo) {
            if ($total >= $minimo) {
                $nivel = $candidato;
            }
        }

        return $nivel;
    }

    /**
     * El mapa: SEMANAS columnas de 7 días (lunes a domingo). Cada día lleva su
     * fecha, total, nivel y el texto de su `title`; los días que aún no han
     * llegado (resto de la semana en curso) son null.
     *
     * @return list<list<array{fecha: Carbon, total: int, nivel: int, titulo: string}|null>>
     */
    public function semanas(): array
    {
        $dia = self::primerDia($this->hoy);
        $semanas = [];

        for ($semana = 0; $semana < self::SEMANAS; $semana++) {
            for ($i = 0; $i < 7; $i++) {
                $total = $this->porDia[$dia->toDateString()] ?? 0;

                $semanas[$semana][$i] = $dia->gt($this->hoy) ? null : [
                    'fecha' => $dia->copy(),
                    'total' => $total,
                    'nivel' => self::nivelPara($total),
                    'titulo' => self::contribuciones($total).' el '.$dia->translatedFormat('j \d\e F \d\e Y'),
                ];

                $dia->addDay();
            }
        }

        return $semanas;
    }

    /**
     * Rótulos de mes: [número de columna (desde 1) => 'nov'], en la primera
     * semana que empieza dentro de cada mes.
     *
     * @return array<int, string>
     */
    public function meses(): array
    {
        $lunes = self::primerDia($this->hoy);
        $meses = [];
        $anterior = null;

        for ($semana = 1; $semana <= self::SEMANAS; $semana++) {
            if ($lunes->month !== $anterior) {
                // El primer rótulo solo si a ese mes le quedan al menos dos columnas
                if ($anterior !== null || $lunes->day <= 14) {
                    $meses[$semana] = rtrim($lunes->translatedFormat('M'), '.');
                }
                $anterior = $lunes->month;
            }

            $lunes->addWeek();
        }

        return $meses;
    }

    /**
     * Semanas seguidas (de lunes a domingo) con alguna contribución, contando hacia atrás desde
     * la semana en curso. Si esta semana aún no tiene nada, la racha no se ha roto todavía: se
     * cuenta desde la anterior. Como mucho SEMANAS (lo que abarca el mapa). Sin consultas.
     */
    public function racha(): int
    {
        $semanasActivas = [];
        foreach (array_keys($this->porDia) as $dia) {
            $semanasActivas[Carbon::parse($dia)->startOfWeek(Carbon::MONDAY)->toDateString()] = true;
        }

        $lunes = $this->hoy->copy()->startOfWeek(Carbon::MONDAY);
        if (! isset($semanasActivas[$lunes->toDateString()])) {
            $lunes->subWeek();
        }

        $racha = 0;
        while ($racha < self::SEMANAS && isset($semanasActivas[$lunes->toDateString()])) {
            $racha++;
            $lunes->subWeek();
        }

        return $racha;
    }

    public function total(): int
    {
        return array_sum($this->porDia);
    }

    public function diasActivos(): int
    {
        return count($this->porDia);
    }

    /**
     * El día con más contribuciones (el más reciente si hay empate), o null sin actividad.
     *
     * @return array{fecha: Carbon, total: int}|null
     */
    public function mejorDia(): ?array
    {
        if ($this->porDia === []) {
            return null;
        }

        $dias = $this->porDia;
        krsort($dias);
        $fecha = array_search(max($dias), $dias, true);

        return ['fecha' => Carbon::parse($fecha), 'total' => $dias[$fecha]];
    }

    // Frase para lectores de pantalla y para el resumen visible
    public function resumen(): string
    {
        return self::contribuciones($this->total()).' en las últimas '.self::SEMANAS.' semanas';
    }

    public static function contribuciones(int $total): string
    {
        return match ($total) {
            0 => 'Sin contribuciones',
            1 => '1 contribución',
            default => $total.' contribuciones',
        };
    }
}
