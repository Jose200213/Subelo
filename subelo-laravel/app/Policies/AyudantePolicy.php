<?php

namespace App\Policies;

use App\Models\User;

/**
 * Ayudante de crónica. Sin modelo propio: se registra como la habilidad «usar-ayudante»
 * (AppServiceProvider). Los visitantes no llegan aquí (Gate devuelve false sin usuario) y el
 * componente los manda al login.
 */
class AyudantePolicy
{
    // Con sesión y pudiendo participar: suspendidos y baneados, no
    public function usar(User $user): bool
    {
        return $user->canParticipate();
    }
}
