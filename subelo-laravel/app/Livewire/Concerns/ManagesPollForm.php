<?php

namespace App\Livewire\Concerns;

use App\Livewire\Forms\PollForm;
use Illuminate\Validation\ValidationException;

/**
 * Lo que comparten SendPost y EditPost con la encuesta opcional ($poll, un PollForm): añadir y
 * quitar opciones y validar a la vez el post y la encuesta (los errores de los dos salen juntos).
 *
 * @property PollForm $poll
 */
trait ManagesPollForm
{
    public function addPollOption(): void
    {
        $this->poll->addOption();
    }

    public function removePollOption(int $indice): void
    {
        $this->poll->removeOption($indice);
    }

    /**
     * Ejecuta cada validación y, si alguna falla, relanza la primera excepción con los mensajes de
     * las demás añadidos (como hace Livewire con sus Form Objects): se ven todos los errores a la vez
     * y la excepción conserva su validador (qué regla falló).
     *
     * @throws ValidationException
     */
    protected function validateTogether(callable ...$validaciones): void
    {
        $excepciones = [];

        foreach ($validaciones as $validar) {
            try {
                $validar();
            } catch (ValidationException $e) {
                $excepciones[] = $e;
            }
        }

        if (! $excepciones) {
            return;
        }

        $primera = array_shift($excepciones);
        foreach ($excepciones as $otra) {
            $primera->validator->errors()->merge($otra->validator->errors());
        }

        throw $primera;
    }
}
