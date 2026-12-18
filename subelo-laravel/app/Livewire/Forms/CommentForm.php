<?php

namespace App\Livewire\Forms;

use App\Models\Comment;
use Livewire\Form;

// Texto de un comentario: mismas reglas al crear (SendComment) y al editar (CommentBody)
class CommentForm extends Form
{
    public $content = '';

    protected function rules(): array
    {
        return [
            'content' => ['required', 'string', 'max:'.Comment::MAX_LENGTH],
        ];
    }

    protected function messages(): array
    {
        return [
            'content.required' => 'El comentario no puede estar vacío.',
            'content.max' => 'El comentario puede tener como máximo '.Comment::MAX_LENGTH.' caracteres.',
        ];
    }

    // Quita espacios al principio y al final para que "   " cuente como vacío
    public function validateTrimmed(): void
    {
        $this->content = trim((string) $this->content);
        $this->validate();
    }
}
