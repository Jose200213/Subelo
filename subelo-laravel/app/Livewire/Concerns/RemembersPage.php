<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Locked;
use Livewire\Livewire;

// Guarda en el servidor, al montar, la página en la que está el componente,
// para volver a ella tras una acción (sin depender de la cabecera Referer)
trait RemembersPage
{
    #[Locked]
    public $returnTo;

    protected function rememberPage(): void
    {
        $this->returnTo = Livewire::isLivewireRequest() ? route('homepage') : url()->full();
    }

    protected function backToPage(string $message, string $style = 'success')
    {
        session()->flash('flash.banner', $message);
        session()->flash('flash.bannerStyle', $style);

        return redirect($this->returnTo ?? route('homepage'));
    }
}
