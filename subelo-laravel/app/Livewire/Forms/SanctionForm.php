<?php

namespace App\Livewire\Forms;

use App\Models\Sanction;
use Illuminate\Validation\Rule;
use Livewire\Form;

// Datos de una sanción: se usa desde el panel (SanctionUser) y al aceptar un reporte
class SanctionForm extends Form
{
    public $type = 'WARNING';

    public $days = null;

    public $reason = '';

    protected function rules(): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(Sanction::TYPES))],
            'days' => ['nullable', 'required_if:type,SUSPENSION', 'integer', Rule::in(Sanction::SUSPENSION_DAYS)],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    protected function messages(): array
    {
        return [
            'type.required' => 'Elige el tipo de sanción.',
            'type.in' => 'El tipo de sanción no es válido.',
            'days.required_if' => 'Elige cuántos días dura la suspensión.',
            'days.in' => 'La suspensión puede durar 1, 3, 7 o 30 días.',
            'reason.required' => 'Indica el motivo de la sanción.',
            'reason.max' => 'El motivo puede tener como máximo 255 caracteres.',
        ];
    }

    // Días solo cuenta para una suspensión
    public function daysForType(): ?int
    {
        return $this->type === 'SUSPENSION' ? (int) $this->days : null;
    }
}
