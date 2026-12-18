<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;

class PanelController extends Controller
{
    // Filas por página en las tablas de los paneles
    private const PER_PAGE = 10;

    // Solo ADMIN (AdminMiddleware): reportes, usuarios y posts
    public function adminPanel()
    {
        return view('admin-panel', $this->tables());
    }

    // Solo MODERATOR (ModeratorMiddleware): los botones salen según las policies
    public function moderationPanel()
    {
        return view('moderation-panel', $this->tables());
    }

    /**
     * Usuarios y posts paginados (cada tabla con su propio parámetro de página).
     * El estado de sanción de todos los usuarios de la página se carga con
     * subconsultas agrupadas, no con una consulta por fila.
     */
    private function tables(): array
    {
        $users = User::query()
            ->withCount('sanctions')
            ->withExists(['sanctions as is_banned' => fn ($q) => $q->active()->where('sanction_type', 'BAN')])
            ->withMax(['sanctions as suspended_until' => fn ($q) => $q->active()->where('sanction_type', 'SUSPENSION')], 'expires_at')
            ->withCasts(['suspended_until' => 'datetime'])
            ->orderBy('id')
            ->paginate(self::PER_PAGE, ['*'], 'users_page')
            ->withQueryString()
            ->fragment('usuarios');

        $posts = Post::with('user')
            ->orderByDesc('post_id')
            ->paginate(self::PER_PAGE, ['*'], 'posts_page')
            ->withQueryString()
            ->fragment('posts');

        return compact('users', 'posts');
    }
}
