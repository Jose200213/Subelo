<?php

use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MapaController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PanelController;
use App\Http\Controllers\PostCalendarController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\RankingController;
use App\Http\Controllers\SeasonController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\ModeratorMiddleware;
use App\Livewire\EditPost;
use App\Livewire\PreguntaForo;
use Illuminate\Support\Facades\Route;

// Portada pública (también para visitantes)
Route::get('/', HomeController::class)->name('homepage');

// Vista en detalle de un post
Route::get('/post/{id}', [PostController::class, 'show'])->whereNumber('id')->name('post.show');

// «Añadir al calendario»: la convocatoria como evento .ics (también para visitantes)
Route::get('/post/{post}/calendario.ics', PostCalendarController::class)->whereNumber('post')->name('post.calendar');

// Perfil público de un usuario (también para visitantes)
Route::get('/u/{username}', [PublicProfileController::class, 'show'])->name('users.show');

// «Ranking»: los usuarios con más reputación (también para visitantes)
Route::get('/ranking', RankingController::class)->name('ranking');

// «Mapa»: dónde se juega, con cifras por comunidad y provincia (público). La hoja de cada provincia se pide aparte
Route::get('/mapa', [MapaController::class, 'index'])->name('mapa');
Route::get('/mapa/provincia/{slug}', [MapaController::class, 'provincia'])
    ->where('slug', '[a-z0-9-]+')
    // Pública y la pide el navegador al abrir cada provincia (el JS guarda las ya vistas): con tope por IP
    ->middleware('throttle:60,1')
    ->name('mapa.provincia');

// Temporadas (ranking mensual): archivo de las cerradas y el podio de cada una (públicas)
Route::get('/temporadas', [SeasonController::class, 'index'])->name('seasons.index');
Route::get('/temporadas/{temporada}', [SeasonController::class, 'show'])
    ->where('temporada', '[0-9]{4}-[0-9]{2}')
    ->name('seasons.show');

// Panel de administración
Route::get('/admin-panel', [PanelController::class, 'adminPanel'])->name('admin-panel')->middleware(AdminMiddleware::class);

// Panel de moderación
Route::get('/moderation-panel', [PanelController::class, 'moderationPanel'])->name('moderation-panel')->middleware(ModeratorMiddleware::class);

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/notifications', [NotificationController::class, 'index'])
        ->name('notifications.index');

    Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])
        ->name('notifications.read');

    Route::get('/notifications/{id}/redirect', [NotificationController::class, 'redirectToPost'])
        ->name('notifications.redirect');

    Route::get('/my-posts', [PostController::class, 'myPosts'])
        ->name('posts.mine');

    // Posts guardados por el usuario
    Route::get('/guardados', [BookmarkController::class, 'index'])
        ->name('bookmarks.index');

    // Editar un post propio (la autorización está en EditPost::mount)
    Route::get('/post/{post}/edit', EditPost::class)->whereNumber('post')->name('post.edit');

    // «Pregunta a Súbelo»: dudas respondidas solo con publicaciones del foro (404 si la IA está apagada)
    Route::get('/pregunta', PreguntaForo::class)->name('pregunta.index');

    // Mensajes directos y chats de convocatorias (solo con sesión; 404 a quien no participa)
    Route::get('/mensajes', [MessageController::class, 'index'])->name('messages.index');
    Route::get('/mensajes/{conversation}', [MessageController::class, 'show'])
        ->whereNumber('conversation')
        ->name('messages.show');
    Route::get('/post/{post}/chat', [MessageController::class, 'openSignup'])
        ->whereNumber('post')
        ->name('messages.signup');
});
