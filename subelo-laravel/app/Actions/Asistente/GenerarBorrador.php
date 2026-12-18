<?php

namespace App\Actions\Asistente;

use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use App\Support\Asistente\Ayudante;
use App\Support\Asistente\Borrador;
use App\Support\Asistente\ClienteGemini;
use App\Support\Asistente\Cupo;
use App\Support\Asistente\FalloGemini;
use App\Support\Asistente\Instrucciones;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Ayudante de crónica: convierte unas notas en un borrador en Markdown. Nunca publica nada: el
 * borrador vuelve al editor y lo revisa quien escribe.
 *
 * Orden: encendido → policy (usar-ayudante) → notas válidas → enfriamiento → reserva del uso →
 * llamada (o borrador fijo del modo falso en local). Si Google falla, se devuelve el uso; un 429
 * deja además un enfriamiento global.
 *
 * A Google solo le llega lo que escribe el usuario en las notas, el tipo de post y el nombre del
 * deporte: ni su nombre, ni su correo, ni contenido de otras personas. En el registro, solo
 * metadatos (usuario, estado, duración): nunca las notas, el borrador ni la clave.
 */
class GenerarBorrador
{
    // Caracteres seguidos sin espacio (enlaces enormes, cadenas pegadas)
    public const MAX_SEGUIDOS = 200;

    public function __construct(
        private readonly ClienteGemini $cliente,
        private readonly Cupo $cupo,
    ) {}

    /**
     * @throws BorradorNoDisponible
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $user, string $kind, ?Category $deporte, string $notas): Borrador
    {
        if (! Ayudante::activo()) {
            throw BorradorNoDisponible::inactivo();
        }

        Gate::forUser($user)->authorize('usar-ayudante');

        $notas = trim(str_replace("\r\n", "\n", $notas));

        Validator::make(['kind' => $kind, 'notas' => $notas], self::reglas(), self::mensajes())->validate();

        if ($this->cupo->enfriando()) {
            throw BorradorNoDisponible::agotado();
        }

        [$reserva, $motivo] = $this->cupo->reservar($user);

        if ($reserva === null) {
            throw $motivo === 'usuario' ? BorradorNoDisponible::limiteUsuario() : BorradorNoDisponible::limiteGlobal();
        }

        if (Ayudante::modoFalso()) {
            return Ayudante::borradorFalso($kind);
        }

        // Con título sugerido se pide salida estructurada (JSON con «titulo» y «cuerpo»)
        $conTitulo = (bool) config('ayudante.gemini.titulo');
        $inicio = hrtime(true);

        try {
            $texto = $this->cliente->generar(
                Instrucciones::sistema($kind, $conTitulo),
                Instrucciones::mensaje($kind, $deporte?->name, $notas),
                $conTitulo ? Instrucciones::ESQUEMA : null,
            );
        } catch (FalloGemini $fallo) {
            $this->registrar($user, $fallo->estado, $inicio, $fallo->tipo);

            // El usuario no se lleva nada: el uso vuelve al contador
            $this->cupo->devolver($reserva);

            if ($fallo->tipo === FalloGemini::CUOTA) {
                $this->cupo->enfriar($fallo->esperar);

                throw BorradorNoDisponible::agotado();
            }

            throw $fallo->tipo === FalloGemini::RESPUESTA
                ? BorradorNoDisponible::respuesta()
                : BorradorNoDisponible::fallo();
        }

        $this->registrar($user, 200, $inicio, 'ok');

        // Sin JSON válido, todo el texto es el cuerpo y no hay título (Borrador::deJson)
        $borrador = $conTitulo ? Borrador::deJson($texto) : Borrador::de(null, $texto);

        if ($borrador === null || $borrador->cuerpo === '') {
            $this->cupo->devolver($reserva);

            throw BorradorNoDisponible::respuesta();
        }

        return $borrador;
    }

    public static function reglas(): array
    {
        return [
            'kind' => ['required', 'string', Rule::in(array_keys(Post::KINDS))],
            'notas' => [
                'required',
                'string',
                'min:'.(int) config('ayudante.notas_min'),
                'max:'.(int) config('ayudante.notas_max'),
                function (string $attribute, mixed $value, Closure $fail) {
                    if (preg_match('/\S{'.(self::MAX_SEGUIDOS + 1).',}/u', (string) $value)) {
                        $fail('Quita los enlaces o textos muy largos sin espacios (máximo '.self::MAX_SEGUIDOS.' caracteres seguidos).');
                    }
                },
            ],
        ];
    }

    public static function mensajes(): array
    {
        return [
            'kind.required' => 'Elige qué tipo de post quieres escribir.',
            'kind.in' => 'Elige qué tipo de post quieres escribir.',
            'notas.required' => 'Escribe unas notas para que el ayudante tenga algo con lo que trabajar.',
            'notas.min' => 'Cuenta un poco más: al menos :min caracteres.',
            'notas.max' => 'Las notas pueden tener como máximo :max caracteres.',
        ];
    }

    // Solo metadatos: quién, qué estado, cuánto tardó y cómo acabó
    private function registrar(User $user, ?int $estado, int $inicio, string $resultado): void
    {
        Log::info('Ayudante de crónica', [
            'user_id' => $user->getKey(),
            'estado' => $estado,
            'ms' => (int) round((hrtime(true) - $inicio) / 1_000_000),
            'resultado' => $resultado,
        ]);
    }
}
