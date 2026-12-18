<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;

//Con este middleware se asegura que el usuario esté autenticado antes de acceder a ciertas rutas
class Authenticate extends Middleware
{
    protected function redirectTo($request)
    {
        // Si no es petición JSON, redirige a login
        if (! $request->expectsJson()) {
            return route('login');
        }
    }
}