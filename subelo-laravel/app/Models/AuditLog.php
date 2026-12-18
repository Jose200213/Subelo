<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

// Registro de actividad de moderación y administración (solo inserción: nunca se edita ni borra)
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    // Acciones cerradas que se registran
    public const ROLE_CHANGED = 'role_changed';

    public const REPORT_ACCEPTED = 'report_accepted';

    public const REPORT_REJECTED = 'report_rejected';

    public const SANCTION_APPLIED = 'sanction_applied';

    public const SANCTION_REVOKED = 'sanction_revoked';

    public const APPEAL_ACCEPTED = 'appeal_accepted';

    public const APPEAL_REJECTED = 'appeal_rejected';

    public const CONTENT_DELETED = 'content_deleted';

    public const USER_DELETED = 'user_deleted';

    // Tipos de sujeto admitidos
    public const SUBJECT_USER = 'user';

    public const SUBJECT_POST = 'post';

    public const SUBJECT_COMMENT = 'comment';

    public const SUBJECT_REPORT = 'report';

    public const SUBJECT_APPEAL = 'appeal';

    public const SUBJECT_SANCTION = 'sanction';

    /** @var array<string, array{etiqueta: string, icono: string}> */
    public const ACCIONES = [
        self::ROLE_CHANGED => ['etiqueta' => 'Cambio de rol', 'icono' => 'fa-user-shield'],
        self::REPORT_ACCEPTED => ['etiqueta' => 'Reporte aceptado', 'icono' => 'fa-flag'],
        self::REPORT_REJECTED => ['etiqueta' => 'Reporte rechazado', 'icono' => 'fa-flag'],
        self::SANCTION_APPLIED => ['etiqueta' => 'Sanción aplicada', 'icono' => 'fa-gavel'],
        self::SANCTION_REVOKED => ['etiqueta' => 'Sanción levantada', 'icono' => 'fa-rotate-left'],
        self::APPEAL_ACCEPTED => ['etiqueta' => 'Apelación aceptada', 'icono' => 'fa-scale-balanced'],
        self::APPEAL_REJECTED => ['etiqueta' => 'Apelación rechazada', 'icono' => 'fa-scale-balanced'],
        self::CONTENT_DELETED => ['etiqueta' => 'Contenido borrado', 'icono' => 'fa-trash'],
        self::USER_DELETED => ['etiqueta' => 'Cuenta eliminada', 'icono' => 'fa-user-xmark'],
    ];

    /** @var array<string, string> */
    private const ROLES = [
        'ADMIN' => 'Administrador',
        'MODERATOR' => 'Moderador',
        'USER' => 'Usuario',
    ];

    /** @var array<string, string> */
    private const TIPOS_SANCION = [
        'WARNING' => 'Aviso',
        'SUSPENSION' => 'Suspensión',
        'BAN' => 'Baneo permanente',
    ];

    /** @var array<string, string> */
    private const FRASES_SANCION_LEVANTADA = [
        'WARNING' => 'Aviso levantado',
        'SUSPENSION' => 'Suspensión levantada',
        'BAN' => 'Baneo permanente levantado',
    ];

    protected $table = 'audit_logs';

    protected $fillable = [
        'actor_id',
        'actor_name',
        'action',
        'subject_type',
        'subject_id',
        'subject_label',
        'metadata',
    ];

    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new LogicException('El registro de auditoría no se puede modificar.');
        });

        static::deleting(function (): void {
            throw new LogicException('El registro de auditoría no se puede eliminar.');
        });
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function etiquetaAccion(): string
    {
        return self::ACCIONES[$this->action]['etiqueta'] ?? $this->action;
    }

    public function iconoAccion(): string
    {
        return self::ACCIONES[$this->action]['icono'] ?? 'fa-clock-rotate-left';
    }

    /**
     * Convierte metadata en una frase legible en español (nunca se pinta JSON crudo).
     */
    public function resumenDetalles(): string
    {
        $datos = is_array($this->metadata) ? $this->metadata : [];

        return match ($this->action) {
            self::ROLE_CHANGED => $this->resumenCambioRol($datos),
            self::REPORT_ACCEPTED => $this->resumenReporteAceptado($datos),
            self::REPORT_REJECTED => $this->resumenReporteRechazado($datos),
            self::SANCTION_APPLIED => $this->resumenSancionAplicada($datos),
            self::SANCTION_REVOKED => $this->resumenSancionLevantada($datos),
            self::APPEAL_ACCEPTED => ! empty($datos['lifted']) ? 'Suspensión levantada' : 'Apelación aceptada (la suspensión ya había terminado)',
            self::APPEAL_REJECTED => 'Suspensión mantenida',
            self::CONTENT_DELETED => $this->resumenContenidoBorrado($datos),
            self::USER_DELETED => isset($datos['role'])
                ? 'Cuenta con rol '.self::nombreRol((string) $datos['role'])
                : 'Cuenta borrada por administración',
            default => '—',
        };
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resumenCambioRol(array $datos): string
    {
        $desde = self::nombreRol((string) ($datos['from'] ?? ''));
        $hasta = self::nombreRol((string) ($datos['to'] ?? ''));

        return "De {$desde} a {$hasta}";
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resumenReporteAceptado(array $datos): string
    {
        $partes = [$this->nombreTipoContenido($datos['content_type'] ?? null)];
        $partes[] = ! empty($datos['deleted']) ? 'contenido borrado' : 'contenido conservado';

        if (! empty($datos['sanctioned'])) {
            $sancion = $this->fraseTipoSancion($datos['sanction_type'] ?? null, $datos['days'] ?? null);
            $autor = ! empty($datos['target_username']) ? ' a @'.$datos['target_username'] : '';
            $partes[] = $sancion.$autor;
        }

        if (! empty($datos['reason'])) {
            $partes[] = '«'.$datos['reason'].'»';
        }

        return implode(' · ', array_filter($partes));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resumenReporteRechazado(array $datos): string
    {
        $tipo = $this->nombreTipoContenido($datos['content_type'] ?? null);

        return "{$tipo} · reporte desestimado";
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resumenSancionAplicada(array $datos): string
    {
        $partes = [$this->fraseTipoSancion($datos['sanction_type'] ?? null, $datos['days'] ?? null)];

        if (! empty($datos['reason'])) {
            $partes[] = (string) $datos['reason'];
        }

        return implode(' · ', array_filter($partes));
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resumenSancionLevantada(array $datos): string
    {
        $partes = [self::FRASES_SANCION_LEVANTADA[$datos['sanction_type'] ?? ''] ?? 'Sanción levantada'];

        if (! empty($datos['closed_appeal'])) {
            $partes[] = 'cerró apelación pendiente';
        }

        return implode(' · ', $partes);
    }

    /**
     * @param  array<string, mixed>  $datos
     */
    private function resumenContenidoBorrado(array $datos): string
    {
        $tipo = $this->nombreTipoContenido($datos['content_type'] ?? null);
        $autor = ! empty($datos['author_username']) ? ' de @'.$datos['author_username'] : '';

        return $tipo.$autor;
    }

    private function nombreTipoContenido(mixed $tipo): string
    {
        return match ($tipo) {
            'post' => 'Post',
            'comment' => 'Comentario',
            'message' => 'Mensaje',
            default => 'Contenido',
        };
    }

    private function fraseTipoSancion(mixed $tipo, mixed $dias): string
    {
        if ($tipo === 'SUSPENSION' && is_numeric($dias) && (int) $dias > 0) {
            $n = (int) $dias;

            return 'Suspensión de '.$n.' '.($n === 1 ? 'día' : 'días');
        }

        return self::TIPOS_SANCION[(string) $tipo] ?? 'Sanción';
    }

    public static function nombreRol(string $rol): string
    {
        return self::ROLES[$rol] ?? ($rol !== '' ? $rol : 'desconocido');
    }
}
