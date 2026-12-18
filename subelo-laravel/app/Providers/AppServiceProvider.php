<?php

namespace App\Providers;

use App\Listeners\WelcomeBanner;
use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Policies\AyudantePolicy;
use App\Support\Mensajes;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Registered;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::morphMap([
            'POST' => Post::class,
            'COMMENT' => Comment::class,
            'MESSAGE' => Message::class,
        ]);

        // Ayudante de crónica: no tiene modelo, así que su policy va como habilidad
        Gate::define('usar-ayudante', [AyudantePolicy::class, 'usar']);

        // Carteles de bienvenida al registrarse («Nuevo fichaje») y al iniciar sesión
        Event::listen(Registered::class, [WelcomeBanner::class, 'registered']);
        Event::listen(Login::class, [WelcomeBanner::class, 'login']);

        // Contadores de notificaciones y mensajes sin leer de la cabecera: se calculan aquí,
        // no en la vista (las vistas no consultan la base de datos)
        View::composer('navigation-menu', function ($view) {
            $user = Auth::user();
            $view->with('unreadNotifications', $user?->unreadNotifications()->count() ?? 0);
            $view->with('unreadMessages', $user ? Mensajes::noLeidasDe($user) : 0);
        });
    }
}
