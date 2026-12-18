<?php

namespace App\Livewire;

use App\Actions\Asistente\BorradorNoDisponible;
use App\Actions\Asistente\GenerarBorrador;
use App\Models\Category;
use App\Models\Post;
use App\Support\Asistente\Ayudante;
use App\Support\Asistente\Cupo;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Ayudante de crónica dentro del formulario de publicar (y de editar, solo con el cuerpo vacío).
 * Las notas van al servidor; el borrador vuelve al navegador con el evento «ayudante-borrador» y
 * resources/js/easymde.js lo mete como TEXTO en el editor. Nunca publica nada.
 *
 * Sin consultas al montarse: el contador sale de la caché. Tipo y deporte los lee del formulario
 * del padre al pulsar (y el servidor los valida).
 */
class AyudanteBorrador extends Component
{
    // Id del textarea del editor al que va el borrador
    #[Locked]
    public string $editor = 'postContent';

    public string $notas = '';

    #[Locked]
    public int $restantes = 0;

    // Parado: sin usos, tope global o enfriamiento tras un 429 (el botón se desactiva)
    #[Locked]
    public bool $parado = false;

    #[Locked]
    public ?string $aviso = null;

    // El último intento dio borrador (para anunciarlo)
    #[Locked]
    public bool $listo = false;

    public function mount(string $editor = 'postContent'): void
    {
        $this->editor = $editor;
        $this->refrescarCupo();

        if (! $this->parado) {
            return;
        }

        // Al abrir el formulario ya parado: se explica por qué
        $this->aviso = $this->restantes === 0
            ? BorradorNoDisponible::limiteUsuario()->getMessage()
            : (app(Cupo::class)->enfriando()
                ? BorradorNoDisponible::agotado()->getMessage()
                : BorradorNoDisponible::limiteGlobal()->getMessage());
    }

    public function generar(GenerarBorrador $accion, mixed $kind = null, mixed $categoryId = null)
    {
        // Visitante: al login (el servidor no genera nada sin sesión)
        if (! Auth::check()) {
            return $this->redirectRoute('login');
        }

        // Cada intento empieza limpio: ni errores de validación ni avisos del anterior
        // (la acción valida por su cuenta y no vacía la bolsa de errores del componente)
        $this->resetErrorBag();
        $this->aviso = null;
        $this->listo = false;

        $kind = is_string($kind) && $kind !== '' ? $kind : Post::DEFAULT_KIND;
        $deporte = is_numeric($categoryId) ? Category::find((int) $categoryId) : null;

        try {
            $borrador = $accion->handle(Auth::user(), $kind, $deporte, $this->notas);
        } catch (BorradorNoDisponible $e) {
            $this->aviso = $e->getMessage();
            $this->refrescarCupo();
            $this->parado = $this->parado || $e->bloquea();

            return null;
        }

        $this->refrescarCupo();
        $this->listo = true;
        // El título solo se usa si el campo del formulario está vacío (lo decide easymde.js)
        $this->dispatch('ayudante-borrador', borrador: $borrador->cuerpo, titulo: $borrador->titulo, editor: $this->editor);

        return null;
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
        return view('livewire.ayudante-borrador', [
            'activo' => Ayudante::activo(),
            'falso' => Ayudante::modoFalso(),
            'minimo' => (int) config('ayudante.notas_min'),
            'maximo' => (int) config('ayudante.notas_max'),
        ]);
    }
}
