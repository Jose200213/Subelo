<?php

namespace App\Actions\Asistente;

use App\Models\Message;
use App\Models\Report;
use App\Models\User;
use App\Support\Asistente\Ayudante;
use App\Support\Asistente\ClienteGemini;
use App\Support\Asistente\Cupo;
use App\Support\Asistente\FalloGemini;
use App\Support\Asistente\InstruccionesArbitro;
use App\Support\Asistente\OpinionArbitro;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * «Árbitro IA»: devuelve una opinión orientativa (recomendación, motivo breve y confianza)
 * sobre un reporte pendiente.
 *
 * Garantías de diseño:
 *  - Solo orienta: nunca borra contenido, nunca sanciona y nunca cambia el estado del reporte.
 *  - Respeta exactamente los mismos permisos que resolver el reporte (ReportPolicy::resolve):
 *    admin en cualquier pendiente, moderador solo en contenido de usuarios con rol USER y
 *    nunca si el moderador está suspendido o el reporte ya está resuelto.
 *  - Envía únicamente el tipo y texto del contenido reportado + motivo del reporte (sin correos,
 *    nombres reales ni nombres de usuario). Los mensajes privados nunca se envían.
 *  - Reutiliza ClienteGemini, config('ayudante.*'), Cupo compartido y modo falso en local.
 *  - Registra solo metadatos (usuario, report_id, estado, ms, resultado, recomendación).
 */
class OpinarReporte
{
    public function __construct(
        private readonly ClienteGemini $cliente,
        private readonly Cupo $cupo,
    ) {}

    /**
     * @throws OpinionNoDisponible
     * @throws AuthorizationException
     */
    public function handle(User $user, Report $report): OpinionArbitro
    {
        if (! Ayudante::activo()) {
            throw OpinionNoDisponible::inactivo();
        }

        // Asegura que el contenido y su autor están cargados para la policy (sin consultas extra si ya venían)
        $report->loadMissing('reportable.user');

        // Exactamente la misma regla de quién puede resolver este reporte
        Gate::forUser($user)->authorize('resolve', $report);

        if ($report->reportable === null) {
            throw OpinionNoDisponible::sinContenido();
        }

        // Privacidad: el texto de un mensaje privado jamás se manda a un servicio externo (ni con cupo ni en modo falso)
        if ($report->reportable instanceof Message) {
            throw OpinionNoDisponible::mensajePrivado();
        }

        if ($this->cupo->enfriando()) {
            throw OpinionNoDisponible::agotado();
        }

        [$reserva, $motivo] = $this->cupo->reservar($user);

        if ($reserva === null) {
            throw $motivo === 'usuario' ? OpinionNoDisponible::limiteUsuario($user) : OpinionNoDisponible::limiteGlobal();
        }

        $inicio = hrtime(true);

        if (Ayudante::modoFalso()) {
            $simulada = Ayudante::opinionFalsa($report);
            $this->registrar($user, $report, null, $inicio, 'falso', $simulada->recomendacion);

            return $simulada;
        }

        try {
            $texto = $this->cliente->generar(
                InstruccionesArbitro::sistema(),
                InstruccionesArbitro::mensaje($report),
                InstruccionesArbitro::ESQUEMA,
            );
        } catch (FalloGemini $fallo) {
            $this->registrar($user, $report, $fallo->estado, $inicio, $fallo->tipo, null);
            $this->cupo->devolver($reserva);

            if ($fallo->tipo === FalloGemini::CUOTA) {
                $this->cupo->enfriar($fallo->esperar);

                throw OpinionNoDisponible::agotado();
            }

            throw $fallo->tipo === FalloGemini::RESPUESTA
                ? OpinionNoDisponible::respuesta()
                : OpinionNoDisponible::fallo();
        }

        $opinion = OpinionArbitro::deJson($texto);

        if ($opinion === null) {
            $this->registrar($user, $report, 200, $inicio, 'respuesta_invalida', null);
            $this->cupo->devolver($reserva);

            throw OpinionNoDisponible::respuesta();
        }

        $this->registrar($user, $report, 200, $inicio, 'ok', $opinion->recomendacion);

        return $opinion;
    }

    // Solo metadatos: nunca el contenido reportado, el motivo ni datos personales
    private function registrar(
        User $user,
        Report $report,
        ?int $estado,
        int $inicio,
        string $resultado,
        ?string $recomendacion,
    ): void {
        Log::info('Árbitro IA', [
            'user_id' => $user->getKey(),
            'report_id' => $report->getKey(),
            'estado' => $estado,
            'ms' => (int) round((hrtime(true) - $inicio) / 1_000_000),
            'resultado' => $resultado,
            'recomendacion' => $recomendacion,
        ]);
    }
}
