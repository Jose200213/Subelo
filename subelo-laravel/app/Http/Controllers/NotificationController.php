<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function index()
    {
        $notifications = Auth::user()
            ->notifications()  // incluye leídas y no leídas
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return view('notifications.index', compact('notifications'));
    }

    public function markAsRead($id)
    {
        $noti = Auth::user()->notifications()->findOrFail($id);
        $noti->markAsRead();

        return back();
    }

    public function redirectToPost($id)
    {
        $notification = Auth::user()
            ->notifications()
            ->findOrFail($id);

        if (is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        $data = $notification->data;

        // Avisos de reportes y sanciones guardan su propio enlace (siempre del mismo origen, sin confusión de prefijo)
        $base = rtrim(url('/'), '/');
        if (isset($data['url']) && is_string($data['url']) && ($data['url'] === $base || str_starts_with($data['url'], $base.'/'))) {
            return redirect()->to($data['url']);
        }

        $postId = $data['post_id'] ?? $data['object_id'] ?? null;

        // Un aviso sin enlace ni post no lleva a ningún sitio: vuelve a la lista de avisos
        return $postId
            ? redirect()->route('post.show', $postId)
            : redirect()->route('notifications.index');
    }
}
