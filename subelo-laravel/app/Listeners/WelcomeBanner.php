<?php

namespace App\Listeners;

use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;

/**
 * Cartel de bienvenida (aviso flotante, por el flash `flash.banner`): «Nuevo fichaje» tras
 * registrarse y «De vuelta en el campo» tras iniciar sesión. Fortify lanza Registered y justo
 * después inicia la sesión (Login): la marca de la sesión distingue los dos casos.
 */
class WelcomeBanner
{
    private const NUEVO = 'subelo.nuevo_fichaje';

    public function registered(Registered $event): void
    {
        if (request()->hasSession()) {
            request()->session()->put(self::NUEVO, true);
        }
    }

    public function login(Login $event): void
    {
        if ($event->guard !== 'web' || ! request()->hasSession()) {
            return;
        }

        $sesion = request()->session();
        $username = $event->user->username ?? null;

        $mensaje = $sesion->pull(self::NUEVO)
            ? 'Nuevo fichaje: bienvenido a Súbelo'.($username ? ", @{$username}" : '').'. Publica tu primera crónica cuando quieras.'
            : 'De vuelta en el campo'.($username ? ", @{$username}" : '').'.';

        $sesion->flash('flash.banner', $mensaje);
        $sesion->flash('flash.bannerStyle', 'success');
    }
}
