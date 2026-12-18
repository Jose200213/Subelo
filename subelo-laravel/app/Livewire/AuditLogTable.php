<?php

namespace App\Livewire;

use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

// Registro de actividad de moderación y resumen del equipo (solo visible en /admin-panel para ADMIN)
class AuditLogTable extends Component
{
    use AuthorizesRequests;
    use WithPagination;

    public const PER_PAGE = 25;

    /** @var list<int> */
    public const PERIODOS_DIAS = [7, 30, 90];

    public const DIAS_POR_DEFECTO = 30;

    // Mínimo de reportes resueltos en el periodo para mostrar el porcentaje de aceptación
    public const MIN_REPORTES_PORCENTAJE = 5;

    #[Url(as: 'registro_accion', except: '')]
    public string $accion = '';

    #[Url(as: 'registro_actor', except: '')]
    public string $actor = '';

    #[Url(as: 'equipo_dias', except: 30)]
    public mixed $equipoDias = self::DIAS_POR_DEFECTO;

    public function mount(): void
    {
        $this->autorizar();
        $this->equipoDias = $this->diasValidos();
    }

    public function updatedAccion(): void
    {
        $this->autorizar();
        $this->resetPage('registro_page');
    }

    public function updatedActor(): void
    {
        $this->autorizar();
        $this->resetPage('registro_page');
    }

    // Cambiar el periodo del resumen no toca la paginación del registro
    public function updatedEquipoDias(): void
    {
        $this->autorizar();
        $this->equipoDias = $this->diasValidos();
    }

    public function limpiarFiltros(): void
    {
        $this->autorizar();
        $this->reset(['accion', 'actor']);
        $this->resetPage('registro_page');
    }

    // Lista cerrada [7, 30, 90]; cualquier otro valor (número raro o texto) cae en 30
    public function diasValidos(): int
    {
        if (is_int($this->equipoDias) || (is_string($this->equipoDias) && ctype_digit($this->equipoDias))) {
            $dias = (int) $this->equipoDias;
            if (in_array($dias, self::PERIODOS_DIAS, true)) {
                return $dias;
            }
        }

        return self::DIAS_POR_DEFECTO;
    }

    // WithPagination cambia Paginator::$defaultView en boot() y lo restaura en destroy(); si
    // authorize() aborta antes de destroy(), hay que devolver la vista de paginación de Laravel.
    private function autorizar(): void
    {
        try {
            $this->authorize('viewAny', AuditLog::class);
        } catch (AuthorizationException $e) {
            Paginator::useTailwind();

            throw $e;
        }
    }

    public function render()
    {
        $this->autorizar();

        $accionValida = array_key_exists($this->accion, AuditLog::ACCIONES) ? $this->accion : '';
        $actorId = ctype_digit($this->actor) && (int) $this->actor > 0 ? (int) $this->actor : null;
        $hayFiltros = $accionValida !== '' || $actorId !== null;
        $dias = $this->diasValidos();

        // 1) Entradas del registro paginadas (25 por página en registro_page)
        $entries = AuditLog::query()
            ->with('actor')
            ->when($accionValida !== '', fn ($query) => $query->where('action', $accionValida))
            ->when($actorId !== null, fn ($query) => $query->where('actor_id', $actorId))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(self::PER_PAGE, ['*'], 'registro_page');

        // 2) UNA consulta con todo el equipo actual (ADMIN/MODERATOR) más cualquier actor con
        // entradas en el registro (aunque ya no sea del equipo), compartida entre filtro y resumen.
        $personas = User::query()
            ->whereIn('role', ['ADMIN', 'MODERATOR'])
            ->orWhereIn('id', AuditLog::query()->select('actor_id')->whereNotNull('actor_id'))
            ->orderBy('username')
            ->get(['id', 'username', 'role', 'profile_photo_path']);

        // 3) UNA consulta agregada en la ventana de días (Europe/Madrid, misma zona que created_at)
        $desde = now('Europe/Madrid')->subDays($dias)->startOfDay();

        $agregados = AuditLog::query()
            ->selectRaw('actor_id, actor_name, action, COUNT(*) AS n, MAX(created_at) AS ultima')
            ->where('created_at', '>=', $desde)
            ->groupBy('actor_id', 'actor_name', 'action')
            ->get();

        $resumenEquipo = $this->construirResumenEquipo($personas, $agregados);
        $hayActividadEquipo = $agregados->isNotEmpty();

        return view('livewire.audit-log-table', [
            'entries' => $entries,
            'actores' => $personas,
            'acciones' => AuditLog::ACCIONES,
            'hayFiltros' => $hayFiltros,
            'dias' => $dias,
            'periodos' => [
                7 => 'Últimos 7 días',
                30 => 'Últimos 30 días',
                90 => 'Últimos 90 días',
            ],
            'resumenEquipo' => $resumenEquipo,
            'hayActividadEquipo' => $hayActividadEquipo,
        ]);
    }

    /**
     * Reorganiza en PHP (pivot) los totales por persona del equipo y actores con actividad
     * en el periodo, sin consultas extra ni lectura de JSON.
     *
     * @param  Collection<int, User>  $personas
     * @param  Collection<int, AuditLog>  $agregados
     * @return list<array{
     *     clave: string,
     *     nombre: string,
     *     url: ?string,
     *     foto: ?string,
     *     rol_texto: string,
     *     inactivo_equipo: bool,
     *     titulo_estado: ?string,
     *     reportes_aceptados: int,
     *     reportes_rechazados: int,
     *     porcentaje_aceptados: ?int,
     *     apelaciones_aceptadas: int,
     *     apelaciones_rechazadas: int,
     *     otras: int,
     *     total: int,
     *     ultima: ?Carbon
     * }>
     */
    private function construirResumenEquipo(Collection $personas, Collection $agregados): array
    {
        $porId = $personas->keyBy('id');
        $filas = [];

        // Todos los ADMIN y MODERATOR actuales salen siempre, aunque tengan ceros en el periodo
        foreach ($personas as $persona) {
            if (! in_array($persona->role, ['ADMIN', 'MODERATOR'], true)) {
                continue;
            }

            $clave = 'u:'.$persona->id;
            $filas[$clave] = $this->filaVacia(
                clave: $clave,
                nombre: $persona->username,
                url: route('users.show', $persona->username),
                foto: $persona->profile_photo_url,
                rolTexto: self::etiquetaRolCorto($persona->role),
                inactivoEquipo: false,
                tituloEstado: null,
            );
        }

        foreach ($agregados as $fila) {
            $cantidad = (int) $fila->n;
            $actorId = $fila->actor_id !== null ? (int) $fila->actor_id : null;
            $actorName = (string) $fila->actor_name;

            if ($actorId !== null && $porId->has($actorId)) {
                $clave = 'u:'.$actorId;
                if (! isset($filas[$clave])) {
                    $usuario = $porId->get($actorId);
                    $filas[$clave] = $this->filaVacia(
                        clave: $clave,
                        nombre: $usuario->username,
                        url: route('users.show', $usuario->username),
                        foto: $usuario->profile_photo_url,
                        rolTexto: 'ya no es del equipo',
                        inactivoEquipo: true,
                        tituloEstado: 'Ya no es del equipo',
                    );
                }
            } else {
                $clave = 'del:'.mb_strtolower($actorName);
                if (! isset($filas[$clave])) {
                    $filas[$clave] = $this->filaVacia(
                        clave: $clave,
                        nombre: $actorName,
                        url: null,
                        foto: null,
                        rolTexto: 'cuenta eliminada',
                        inactivoEquipo: true,
                        tituloEstado: 'Cuenta eliminada',
                    );
                }
            }

            match ($fila->action) {
                AuditLog::REPORT_ACCEPTED => $filas[$clave]['reportes_aceptados'] += $cantidad,
                AuditLog::REPORT_REJECTED => $filas[$clave]['reportes_rechazados'] += $cantidad,
                AuditLog::APPEAL_ACCEPTED => $filas[$clave]['apelaciones_aceptadas'] += $cantidad,
                AuditLog::APPEAL_REJECTED => $filas[$clave]['apelaciones_rechazadas'] += $cantidad,
                default => $filas[$clave]['otras'] += $cantidad,
            };

            $filas[$clave]['total'] += $cantidad;

            if ($fila->ultima !== null) {
                $fecha = Carbon::parse((string) $fila->ultima, 'Europe/Madrid');
                if ($filas[$clave]['ultima'] === null || $fecha->greaterThan($filas[$clave]['ultima'])) {
                    $filas[$clave]['ultima'] = $fecha;
                }
            }
        }

        foreach ($filas as $clave => $datos) {
            $resueltos = $datos['reportes_aceptados'] + $datos['reportes_rechazados'];
            $filas[$clave]['porcentaje_aceptados'] = $resueltos >= self::MIN_REPORTES_PORCENTAJE
                ? (int) round(($datos['reportes_aceptados'] / $resueltos) * 100)
                : null;
        }

        $lista = array_values($filas);

        usort($lista, function (array $a, array $b): int {
            if ($a['total'] !== $b['total']) {
                return $b['total'] <=> $a['total'];
            }

            return strcasecmp($a['nombre'], $b['nombre']);
        });

        return $lista;
    }

    /**
     * @return array{
     *     clave: string,
     *     nombre: string,
     *     url: ?string,
     *     foto: ?string,
     *     rol_texto: string,
     *     inactivo_equipo: bool,
     *     titulo_estado: ?string,
     *     reportes_aceptados: int,
     *     reportes_rechazados: int,
     *     porcentaje_aceptados: ?int,
     *     apelaciones_aceptadas: int,
     *     apelaciones_rechazadas: int,
     *     otras: int,
     *     total: int,
     *     ultima: ?Carbon
     * }
     */
    private function filaVacia(
        string $clave,
        string $nombre,
        ?string $url,
        ?string $foto,
        string $rolTexto,
        bool $inactivoEquipo,
        ?string $tituloEstado,
    ): array {
        return [
            'clave' => $clave,
            'nombre' => $nombre,
            'url' => $url,
            'foto' => $foto,
            'rol_texto' => $rolTexto,
            'inactivo_equipo' => $inactivoEquipo,
            'titulo_estado' => $tituloEstado,
            'reportes_aceptados' => 0,
            'reportes_rechazados' => 0,
            'porcentaje_aceptados' => null,
            'apelaciones_aceptadas' => 0,
            'apelaciones_rechazadas' => 0,
            'otras' => 0,
            'total' => 0,
            'ultima' => null,
        ];
    }

    public static function etiquetaRolCorto(string $rol): string
    {
        return match ($rol) {
            'ADMIN' => 'administrador',
            'MODERATOR' => 'moderador',
            default => 'ya no es del equipo',
        };
    }
}
