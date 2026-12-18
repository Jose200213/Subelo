<?php

namespace App\Livewire;

use App\Models\Province;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

// «Tu provincia» en los ajustes del perfil. Solo la provincia, nunca el pueblo ni la dirección. Cada cual
// cambia solo la suya (la de la sesión): no recibe el usuario de fuera.
class UpdateProvinceForm extends Component
{
    // '' = sin provincia
    public $province_id = '';

    public function mount(): void
    {
        $this->province_id = (string) (Auth::user()?->province_id ?? '');
    }

    public function guardar(): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $this->validate(
            ['province_id' => ['nullable', Rule::in(array_keys(Province::opciones()))]],
            ['province_id.in' => 'Elige una provincia de la lista.'],
        );

        $user->forceFill(['province_id' => filled($this->province_id) ? (int) $this->province_id : null])->save();
        $this->dispatch('saved');
    }

    public function render()
    {
        return view('livewire.update-province-form', ['provincias' => Province::opciones()]);
    }
}
