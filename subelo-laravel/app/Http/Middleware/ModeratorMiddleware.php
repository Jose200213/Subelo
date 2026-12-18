<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\Auth;

class ModeratorMiddleware
{
    /**
     * Solo usuarios con rol 'MODERATOR' pueden pasar
     */
    public function handle($request, Closure $next)
    {
        if (! Auth::check() || Auth::user()->role !== 'MODERATOR') {
            abort(403, 'Acceso denegado: solo moderadores');
        }
        return $next($request);
    }
}