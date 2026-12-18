<?php

namespace App\Support;

use App\Models\Appeal;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Post;
use App\Models\Report;
use App\Models\Sanction;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use InvalidArgumentException;

// Único punto de entrada para guardar filas en el registro de auditoría
class Auditoria
{
    // Claves sensibles que jamás deben entrar en metadata
    private const CLAVES_PROHIBIDAS = [
        'email',
        'correo',
        'password',
        'contrasena',
        'token',
        'content',
        'body',
        'texto',
    ];

    /**
     * @param  array<string, mixed>  $metadata
     */
    public static function registrar(
        User $actor,
        string $accion,
        ?Model $sujeto = null,
        ?string $etiqueta = null,
        array $metadata = [],
    ): AuditLog {
        if (! array_key_exists($accion, AuditLog::ACCIONES)) {
            throw new InvalidArgumentException("Acción de auditoría desconocida: {$accion}");
        }

        [$subjectType, $subjectId] = self::identificarSujeto($sujeto);
        $limpio = self::limpiarMetadata($metadata);

        return AuditLog::create([
            'actor_id' => $actor->id,
            'actor_name' => Str::limit($actor->username, 60, ''),
            'action' => $accion,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $etiqueta !== null ? Str::limit(trim($etiqueta), 120, '…') : null,
            'metadata' => $limpio === [] ? null : $limpio,
        ]);
    }

    /**
     * @return array{0: ?string, 1: ?int}
     */
    private static function identificarSujeto(?Model $sujeto): array
    {
        return match (true) {
            $sujeto instanceof User => [AuditLog::SUBJECT_USER, (int) $sujeto->id],
            $sujeto instanceof Post => [AuditLog::SUBJECT_POST, (int) $sujeto->post_id],
            $sujeto instanceof Comment => [AuditLog::SUBJECT_COMMENT, (int) $sujeto->comment_id],
            $sujeto instanceof Report => [AuditLog::SUBJECT_REPORT, (int) $sujeto->id],
            $sujeto instanceof Appeal => [AuditLog::SUBJECT_APPEAL, (int) $sujeto->id],
            $sujeto instanceof Sanction => [AuditLog::SUBJECT_SANCTION, (int) $sujeto->id],
            default => [null, null],
        };
    }

    /**
     * Descarta claves sensibles o vacías y acota el motivo a 255 caracteres.
     *
     * @param  array<string, mixed>  $metadata
     * @return array<string, mixed>
     */
    private static function limpiarMetadata(array $metadata): array
    {
        $resultado = [];

        foreach ($metadata as $clave => $valor) {
            if (! is_string($clave) || $valor === null) {
                continue;
            }

            if (in_array(strtolower($clave), self::CLAVES_PROHIBIDAS, true)) {
                continue;
            }

            if ($clave === 'reason' && is_string($valor)) {
                $valor = Str::limit(trim($valor), 255, '');
                if ($valor === '') {
                    continue;
                }
            }

            $resultado[$clave] = $valor;
        }

        return $resultado;
    }
}
