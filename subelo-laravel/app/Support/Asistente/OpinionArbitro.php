<?php

namespace App\Support\Asistente;

use Illuminate\Support\Str;

/**
 * Opinión orientativa ya validada del «Árbitro IA» sobre un reporte pendiente.
 *
 * Solo acepta recomendaciones y niveles de confianza de la lista cerrada; si Gemini responde
 * fuera de esquema o vacío, deJson() devuelve null para que la acción devuelva el uso al cupo.
 */
class OpinionArbitro
{
    public const RECOMENDACIONES = ['aceptar', 'rechazar', 'revisar'];

    public const CONFIANZAS = ['alta', 'media', 'baja'];

    public const MAX_MOTIVO = 280;

    public function __construct(
        public readonly string $recomendacion,
        public readonly string $motivo,
        public readonly string $confianza,
        public readonly bool $falsa = false,
    ) {}

    public static function deJson(string $texto): ?self
    {
        $limpio = trim($texto);

        if (preg_match('/^```(?:json)?\s*\n(.*?)\n```$/s', $limpio, $m)) {
            $limpio = trim($m[1]);
        }

        $datos = json_decode($limpio, true);

        if (! is_array($datos)) {
            return null;
        }

        $recomendacion = is_string($datos['recomendacion'] ?? null)
            ? mb_strtolower(trim($datos['recomendacion']), 'UTF-8')
            : '';
        $confianza = is_string($datos['confianza'] ?? null)
            ? mb_strtolower(trim($datos['confianza']), 'UTF-8')
            : '';
        $motivo = is_string($datos['motivo'] ?? null)
            ? trim((string) preg_replace('/\s+/u', ' ', $datos['motivo']))
            : '';

        if (
            ! in_array($recomendacion, self::RECOMENDACIONES, true)
            || ! in_array($confianza, self::CONFIANZAS, true)
            || $motivo === ''
        ) {
            return null;
        }

        return new self(
            recomendacion: $recomendacion,
            motivo: Str::limit($motivo, self::MAX_MOTIVO, '…'),
            confianza: $confianza,
            falsa: false,
        );
    }

    /**
     * Representación plana para el estado del componente Livewire.
     *
     * @return array{recomendacion: string, etiqueta: string, motivo: string, confianza: string, barras: int, falsa: bool}
     */
    public function toArray(): array
    {
        return [
            'recomendacion' => $this->recomendacion,
            'etiqueta' => self::etiquetaRecomendacion($this->recomendacion),
            'motivo' => $this->motivo,
            'confianza' => $this->confianza,
            'barras' => match ($this->confianza) {
                'alta' => 3,
                'media' => 2,
                default => 1,
            },
            'falsa' => $this->falsa,
        ];
    }

    public static function etiquetaRecomendacion(string $recomendacion): string
    {
        return match ($recomendacion) {
            'aceptar' => 'Aceptar reporte',
            'rechazar' => 'Rechazar reporte',
            default => 'Revisar con cuidado',
        };
    }
}
