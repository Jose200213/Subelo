<?php

namespace App\Livewire;

use App\Actions\Asistente\ConsultaNoDisponible;
use App\Actions\Asistente\ResponderPreguntaForo;
use App\Support\Asistente\Ayudante;
use App\Support\Asistente\Cupo;
use App\Support\Asistente\GuiaSubelo;
use App\Support\Asistente\HistorialAsistente;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Widget flotante del asistente de Súbelo, presente en toda la web para usuarios con sesión
 * cuando la IA está activa. Comparte el historial de sesión (`HistorialAsistente`) con la
 * vista completa `/pregunta` para que la conversación continúe al cambiar de página o ampliar.
 *
 * Cero consultas a la base de datos al montarse o renderizarse.
 */
class AsistenteFlotante extends Component
{
    public string $pregunta = '';

    /**
     * @var list<array<string, mixed>>
     */
    #[Locked]
    public array $mensajes = [];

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
        if ($user = Auth::user()) {
            $this->mensajes = $historial->leer($user);
        }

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

    public function preguntar(ResponderPreguntaForo $accion, HistorialAsistente $historial): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $this->resetErrorBag();
        $this->aviso = null;
        $this->preguntaReintento = null;

        $texto = trim($this->pregunta);

        try {
            $resultado = $accion->handle($user, $texto);
        } catch (AuthorizationException) {
            $this->aviso = 'Tu cuenta no puede usar el asistente en este momento.';
            $this->parado = true;
            $this->dispatch('bot-nuevo-mensaje');

            return;
        } catch (ConsultaNoDisponible $e) {
            $this->aviso = $e->getMessage();
            $this->refrescarCupo();
            $this->parado = $this->parado || $e->bloquea();
            $this->preguntaReintento = (! $e->bloquea() && $texto !== '') ? $texto : null;
            $this->dispatch('bot-nuevo-mensaje'); // baja hasta el aviso

            return;
        }

        $this->mensajes = $historial->registrarTurno($user, $texto, $resultado);
        $this->pregunta = '';
        $this->refrescarCupo();
        $this->dispatch('bot-nuevo-mensaje');
    }

    public function reintentar(ResponderPreguntaForo $accion, HistorialAsistente $historial): void
    {
        if ($this->preguntaReintento === null || $this->parado) {
            return;
        }

        $this->pregunta = $this->preguntaReintento;
        $this->preguntar($accion, $historial);
    }

    public function usarSugerencia(int $indice, ResponderPreguntaForo $accion, HistorialAsistente $historial): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $sugerencias = GuiaSubelo::sugerenciasParaRol($user->role);

        if (! isset($sugerencias[$indice])) {
            return;
        }

        $this->pregunta = $sugerencias[$indice];
        $this->preguntar($accion, $historial);
    }

    public function nuevaCharla(HistorialAsistente $historial): void
    {
        $historial->limpiar();
        $this->resetErrorBag();
        $this->pregunta = '';
        $this->preguntaReintento = null;
        $this->mensajes = [];

        if (! $this->parado) {
            $this->aviso = null;
        }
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
        $user = Auth::user();

        return view('livewire.asistente-flotante', [
            'activo' => $user !== null && Ayudante::activo(),
            'falso' => Ayudante::modoFalso(),
            'maximo' => ResponderPreguntaForo::PREGUNTA_MAX,
            'sugerencias' => $user ? GuiaSubelo::sugerenciasParaRol($user->role) : [],
            'rolEtiqueta' => match ($user?->role) {
                'ADMIN' => 'Foro y administración',
                'MODERATOR' => 'Foro y moderación',
                default => 'Dudas de la web y el foro',
            },
        ]);
    }
}
