<?php

namespace App\Livewire;

use App\Support\ResumenJornada;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

// Botón «Resumen» junto al chip de la Jornada y su modal con aspecto de portada. Hasta que se
// abre no consulta nada: el resumen se calcula en el render solo con el modal abierto.
class MatchdaySummary extends Component
{
    public bool $open = false;

    public function openSummary(): void
    {
        $this->open = true;
    }

    public function render()
    {
        return view('livewire.matchday-summary', [
            'resumen' => $this->open ? ResumenJornada::calcular(Auth::user()) : null,
            'jornada' => now()->isoWeek,
        ]);
    }
}
