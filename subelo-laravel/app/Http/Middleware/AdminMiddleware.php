<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

/// Middleware para verificar si el usuario es administrador
class AdminMiddleware
{
    public function handle($request, Closure $next)
    {
        if (! Auth::check() || Auth::user()->role !== 'ADMIN') {
            // 403 Forbidden
            abort(403, 'Acceso denegado');
        }
        return $next($request);
    }
}