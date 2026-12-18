<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Una temporada: un mes natural en Europe/Madrid. Valor sin base de datos (la actual se calcula
 * por fecha); App\Models\Season es la fila que se guarda al cerrarla.
 */
final class Temporada
{
    public const ZONA = 'Europe/Madrid';

    private const MESES = [
        1 => 'enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio',
        'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre',
    ];

    public function __construct(
        public readonly int $año,
        public readonly int $mes,
    ) {}

    public static function actual(): self
    {
        return self::de(CarbonImmutable::now(self::ZONA));
    }

    public static function de(CarbonImmutable $fecha): self
    {
        $local = $fecha->setTimezone(self::ZONA);

        return new self($local->year, $local->month);
    }

    // «2026-11» → temporada; null si no es un mes válido
    public static function desdeSlug(string $slug): ?self
    {
        if (! preg_match('/^(\d{4})-(\d{2})$/', $slug, $partes)) {
            return null;
        }

        [, $año, $mes] = $partes;

        return ((int) $mes >= 1 && (int) $mes <= 12 && (int) $año >= 2000) ? new self((int) $año, (int) $mes) : null;
    }

    // «Temporada de noviembre»
    public function nombre(): string
    {
        return 'Temporada de '.self::MESES[$this->mes];
    }

    // «Temporada de noviembre de 2026» (archivo y títulos, donde el año hace falta)
    public function nombreCompleto(): string
    {
        return $this->nombre().' de '.$this->año;
    }

    public function mesNombre(): string
    {
        return self::MESES[$this->mes];
    }

    public function slug(): string
    {
        return sprintf('%04d-%02d', $this->año, $this->mes);
    }

    // Día 1 a las 00:00 (hora de Madrid)
    public function inicio(): CarbonImmutable
    {
        return CarbonImmutable::create($this->año, $this->mes, 1, 0, 0, 0, self::ZONA);
    }

    // Día 1 del mes siguiente a las 00:00: el límite es abierto [inicio, fin)
    public function fin(): CarbonImmutable
    {
        return $this->inicio()->addMonthNoOverflow();
    }

    public function anterior(): self
    {
        return self::de($this->inicio()->subMonthNoOverflow());
    }

    public function haTerminado(): bool
    {
        return ! $this->fin()->isFuture();
    }

    public function esActual(): bool
    {
        return $this->equals(self::actual());
    }

    public function equals(self $otra): bool
    {
        return $this->año === $otra->año && $this->mes === $otra->mes;
    }
}
