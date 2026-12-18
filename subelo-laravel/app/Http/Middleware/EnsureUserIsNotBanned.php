<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Symfony\Component\HttpFoundation\Response;

// Si un usuario con la sesión abierta es baneado, se le cierra en su siguiente petición
class EnsureUserIsNotBanned
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isBanned()) {
            return $next($request);
        }

        // Cierra la sesión y olvida el usuario en todos los guards (también sanctum)
        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        // El formulario de login mostrará el motivo
        $errors = (new ViewErrorBag)->put('default', new MessageBag(['email' => __('auth.banned')]));
        $request->session()->flash('errors', $errors);

        // Peticiones de Livewire: un 401 que resources/js/app.js convierte en ir al login
        if ($request->hasHeader('X-Livewire')) {
            abort(401);
        }

        return redirect()->route('login');
    }
}
