<?php

namespace App\Actions\Asistente;

use App\Models\User;
use App\Support\Asistente\Ayudante;
use App\Support\Asistente\BuscarFuentesForo;
use App\Support\Asistente\ClienteGemini;
use App\Support\Asistente\Cupo;
use App\Support\Asistente\FalloGemini;
use App\Support\Asistente\GuiaSubelo;
use App\Support\Asistente\InstruccionesPregunta;
use App\Support\Asistente\RespuestaForo;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Asistente de Súbelo: responde dudas sobre cómo funciona la web (filtradas por el rol real
 * del usuario) y sobre publicaciones del foro con citas verificadas en servidor.
 *
 * Flujo seguro:
 *  1. Comprueba IA activa y policy `usar-ayudante`.
 *  2. Valida la pregunta.
 *  3. Busca publicaciones relevantes en BD y detecta si la pregunta trata sobre cómo funciona
 *     Súbelo (para el rol de la cuenta). Si no encaja con ninguno de los dos, responde
 *     «sin información» al instante SIN llamar a Gemini ni descontar cupo.
 *  4. Reserva un uso en Cupo, llama a Gemini con salida JSON estructurada (o modo falso local)
 *     y valida en el servidor tanto los post_id citados como el slug de enlace permitido.
 *  5. Registra solo metadatos, nunca preguntas, publicaciones ni respuestas.
 */
class ResponderPreguntaForo
{
    public const PREGUNTA_MIN = 4;

    public const PREGUNTA_MAX = 300;

    public const MAX_SEGUIDOS = 120;

    public function __construct(
        private readonly ClienteGemini $cliente,
        private readonly Cupo $cupo,
        private readonly BuscarFuentesForo $buscador,
    ) {}

    /**
     * @throws ConsultaNoDisponible
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $user, string $pregunta): RespuestaForo
    {
        if (! Ayudante::activo()) {
            throw ConsultaNoDisponible::inactivo();
        }

        Gate::forUser($user)->authorize('usar-ayudante');

        $pregunta = trim((string) preg_replace('/\s+/u', ' ', str_replace("\r\n", "\n", $pregunta)));

        Validator::make(['pregunta' => $pregunta], self::reglas(), self::mensajes())->validate();

        $inicio = hrtime(true);

        // Saludos y agradecimientos breves: respuesta natural inmediata sin llamar a Gemini ni gastar cupo
        if ($cortesia = GuiaSubelo::respuestaCortesia($pregunta)) {
            $this->registrar($user, null, $inicio, 'cortesia', 0, 0);

            return new RespuestaForo(
                respuesta: $cortesia,
                fuentes: [],
                sinInformacion: false,
                falsa: false,
                enlace: null,
                origen: 'cortesia',
            );
        }

        $fuentes = $this->buscador->buscar($pregunta);
        $esDudaWeb = GuiaSubelo::esDudaDeWeb($pregunta, $user->role);
        $buscoPublicaciones = ! $esDudaWeb && ($fuentes->isNotEmpty() || $this->buscador->pareceBusquedaForo($pregunta));

        // Ni publicaciones relevantes ni duda sobre la web: no llamamos a Gemini ni gastamos cupo
        if ($fuentes->isEmpty() && ! $esDudaWeb) {
            $this->registrar($user, null, $inicio, 'sin_fuentes', 0, 0);

            return RespuestaForo::sinInformacion(
                falsa: Ayudante::modoFalso(),
                sinPublicaciones: $buscoPublicaciones,
            );
        }

        if ($this->cupo->enfriando()) {
            throw ConsultaNoDisponible::agotado();
        }

        [$reserva, $motivo] = $this->cupo->reservar($user);

        if ($reserva === null) {
            throw $motivo === 'usuario' ? ConsultaNoDisponible::limiteUsuario($user) : ConsultaNoDisponible::limiteGlobal();
        }

        if (Ayudante::modoFalso()) {
            $simulada = Ayudante::respuestaFalsa($fuentes, $esDudaWeb, $pregunta, $user);
            $this->registrar($user, null, $inicio, 'falso', $fuentes->count(), count($simulada->fuentes));

            return $simulada;
        }

        try {
            $texto = $this->cliente->generar(
                InstruccionesPregunta::sistema(),
                InstruccionesPregunta::mensaje($user, $pregunta, $fuentes, $esDudaWeb),
                InstruccionesPregunta::ESQUEMA,
            );
        } catch (FalloGemini $fallo) {
            $this->registrar($user, $fallo->estado, $inicio, $fallo->tipo, $fuentes->count(), 0);
            $this->cupo->devolver($reserva);

            if ($fallo->tipo === FalloGemini::CUOTA) {
                $this->cupo->enfriar($fallo->esperar);

                throw ConsultaNoDisponible::agotado();
            }

            throw $fallo->tipo === FalloGemini::RESPUESTA
                ? ConsultaNoDisponible::respuesta()
                : ConsultaNoDisponible::fallo();
        }

        $respuesta = RespuestaForo::deJson($texto, $fuentes, $user, $esDudaWeb, $buscoPublicaciones);

        if ($respuesta === null) {
            $this->registrar($user, 200, $inicio, 'respuesta_invalida', $fuentes->count(), 0);
            $this->cupo->devolver($reserva);

            throw ConsultaNoDisponible::respuesta();
        }

        $this->registrar(
            $user,
            200,
            $inicio,
            $respuesta->sinInformacion ? 'sin_informacion' : 'ok',
            $fuentes->count(),
            count($respuesta->fuentes),
        );

        return $respuesta;
    }

    public static function reglas(): array
    {
        return [
            'pregunta' => [
                'required',
                'string',
                'min:'.self::PREGUNTA_MIN,
                'max:'.self::PREGUNTA_MAX,
                function (string $attribute, mixed $value, Closure $fail) {
                    if (preg_match('/\S{'.(self::MAX_SEGUIDOS + 1).',}/u', (string) $value)) {
                        $fail('Evita enlaces o textos muy largos sin espacios (máximo '.self::MAX_SEGUIDOS.' caracteres seguidos).');
                    }
                },
            ],
        ];
    }

    public static function mensajes(): array
    {
        return [
            'pregunta.required' => 'Escribe tu pregunta sobre Súbelo antes de consultar.',
            'pregunta.min' => 'Escribe un poco más para poder ayudarte (al menos :min caracteres).',
            'pregunta.max' => 'La pregunta puede tener como máximo :max caracteres.',
        ];
    }

    // Solo metadatos: nunca la pregunta, las fuentes ni el texto de la respuesta
    private function registrar(
        User $user,
        ?int $estado,
        int $inicio,
        string $resultado,
        int $fuentesEnviadas,
        int $citasValidas,
    ): void {
        Log::info('Pregunta a Súbelo', [
            'user_id' => $user->getKey(),
            'estado' => $estado,
            'ms' => (int) round((hrtime(true) - $inicio) / 1_000_000),
            'resultado' => $resultado,
            'fuentes_enviadas' => $fuentesEnviadas,
            'citas_validas' => $citasValidas,
        ]);
    }
}
