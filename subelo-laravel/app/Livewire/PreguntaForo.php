<?php

namespace App\Livewire;

use App\Actions\Asistente\ConsultaNoDisponible;
use App\Actions\Asistente\ResponderPreguntaForo;
use App\Support\Asistente\Ayudante;
use App\Support\Asistente\Cupo;
use App\Support\Asistente\GuiaSubelo;
use App\Support\Asistente\HistorialAsistente;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Vista completa del asistente de Súbelo (`/pregunta`): comparte exactamente el mismo historial
 * de sesión (`HistorialAsistente`) que el widget flotante, de modo que al pulsar «Vista completa»
 * o volver a cualquier otra página la conversación continúa sin perder mensajes.
 */
#[Layout('layouts.app')]
#[Title('Pregunta a Súbelo')]
class PreguntaForo extends Component
{
    use AuthorizesRequests;

    public string $pregunta = '';

    /**
     * @var list<array<string, mixed>>
     */
    #[Locked]
    public array $mensajes = [];

    #[Locked]
    public ?string $ultimaPregunta = null;

    #[Locked]
    public ?string $respuesta = null;

    /**
     * @var list<array{post_id: int, title: string, url: string, category: ?string, kind: string, username: ?string, fecha: ?string}>
     */
    #[Locked]
    public array $fuentes = [];

    /**
     * @var array{slug: string, label: string, url: string}|null
     */
    #[Locked]
    public ?array $enlace = null;

    #[Locked]
    public bool $sinInformacion = false;

    #[Locked]
    public bool $respuestaFalsa = false;

    #[Locked]
    public int $restantes = 0;

    #[Locked]
    public bool $parado = false;

    #[Locked]
    public ?string $aviso = null;

    #[Locked]
    public ?string $preguntaReintento = null;

    public function mount(HistorialAsistente $historial): void
    {
        abort_unless(Ayudante::activo(), 404);
        $this->authorize('usar-ayudante');

        $this->mensajes = $historial->leer(Auth::user());
        $this->sincronizarUltimoTurno();
        $this->refrescarCupo();

        if (! $this->parado) {
            return;
        }

        $this->aviso = $this->restantes === 0
            ? ConsultaNoDisponible::limiteUsuario(Auth::user())->getMessage()
            : (app(Cupo::class)->enfriando()
                ? ConsultaNoDisponible::agotado()->getMessage()
                : ConsultaNoDisponible::limiteGlobal()->getMessage());
    }

    public function preguntar(ResponderPreguntaForo $accion, HistorialAsistente $historial)
    {
        $user = Auth::user();

        if (! $user) {
            return $this->redirectRoute('login');
        }

        $this->resetErrorBag();
        $this->aviso = null;
        $this->preguntaReintento = null;

        $texto = trim($this->pregunta);

        try {
            $resultado = $accion->handle($user, $texto);
        } catch (ConsultaNoDisponible $e) {
            $this->aviso = $e->getMessage();
            $this->refrescarCupo();
            $this->parado = $this->parado || $e->bloquea();
            $this->preguntaReintento = (! $e->bloquea() && $texto !== '') ? $texto : null;
            $this->dispatch('chat-nuevo-mensaje'); // baja hasta el aviso

            return null;
        }

        $this->mensajes = $historial->registrarTurno($user, $texto, $resultado);
        $this->sincronizarUltimoTurno();
        $this->pregunta = '';
        $this->refrescarCupo();
        $this->dispatch('chat-nuevo-mensaje');

        return null;
    }

    public function reintentar(ResponderPreguntaForo $accion, HistorialAsistente $historial)
    {
        if ($this->preguntaReintento === null || $this->parado) {
            return null;
        }

        $this->pregunta = $this->preguntaReintento;

        return $this->preguntar($accion, $historial);
    }

    public function usarSugerencia(int $indice, ResponderPreguntaForo $accion, HistorialAsistente $historial)
    {
        $sugerencias = GuiaSubelo::sugerenciasParaRol(Auth::user()->role);

        if (! isset($sugerencias[$indice])) {
            return null;
        }

        $this->pregunta = $sugerencias[$indice];

        return $this->preguntar($accion, $historial);
    }

    public function limpiar(HistorialAsistente $historial): void
    {
        $historial->limpiar();
        $this->resetErrorBag();
        $this->pregunta = '';
        $this->preguntaReintento = null;
        $this->mensajes = [];
        $this->ultimaPregunta = null;
        $this->respuesta = null;
        $this->fuentes = [];
        $this->enlace = null;
        $this->sinInformacion = false;
        $this->respuestaFalsa = false;

        if (! $this->parado) {
            $this->aviso = null;
        }
    }

    private function sincronizarUltimoTurno(): void
    {
        $ultimoUsuario = null;
        $ultimoBot = null;

        foreach ($this->mensajes as $msg) {
            if (($msg['autor'] ?? null) === 'usuario') {
                $ultimoUsuario = $msg['texto'] ?? null;
            } elseif (($msg['autor'] ?? null) === 'bot') {
                $ultimoBot = $msg;
            }
        }

        $this->ultimaPregunta = $ultimoUsuario;
        $this->respuesta = $ultimoBot['texto'] ?? null;
        $this->fuentes = $ultimoBot['fuentes'] ?? [];
        $this->enlace = $ultimoBot['enlace'] ?? null;
        $this->sinInformacion = (bool) ($ultimoBot['sinInformacion'] ?? false);
        $this->respuestaFalsa = (bool) ($ultimoBot['falsa'] ?? false);
    }

    private function refrescarCupo(): void
    {
        $user = Auth::user();
        $cupo = app(Cupo::class);

        $this->restantes = $user ? $cupo->restantes($user) : 0;
        $this->parado = $this->restantes === 0 || $cupo->parado();
    }

    public function render()
    {
        return view('livewire.pregunta-foro', [
            'falso' => Ayudante::modoFalso(),
            'maximo' => ResponderPreguntaForo::PREGUNTA_MAX,
            'sugerencias' => GuiaSubelo::sugerenciasParaRol(Auth::user()->role),
            'rolEtiqueta' => match (Auth::user()->role) {
                'ADMIN' => 'Foro y administración',
                'MODERATOR' => 'Foro y moderación',
                default => 'Dudas de la web y el foro',
            },
        ]);
    }
}
