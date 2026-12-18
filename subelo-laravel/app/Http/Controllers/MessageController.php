<?php

namespace App\Http\Controllers;

use App\Actions\Messages\OpenSignupConversation;
use App\Models\Conversation;
use App\Models\Post;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

// Bandeja de mensajes (/mensajes) y conversación concreta (/mensajes/{conversation}).
// Quien no participa recibe siempre 404 para no revelar que la conversación existe.
class MessageController extends Controller
{
    public function index()
    {
        return view('messages.index');
    }

    public function show(Request $request, Conversation $conversation)
    {
        $viewer = Auth::user();

        if (! Gate::forUser($viewer)->allows('view', $conversation)) {
            abort(404);
        }

        $contextPost = null;
        if ($conversation->isDirect() && $request->filled('post')) {
            $contextPost = Post::where('post_id', (int) $request->query('post'))
                ->first(['post_id', 'title']);
        }

        if ($conversation->isDirect()) {
            $otro = $conversation->otherParticipant($viewer);
            $pageTitle = ($otro && ! $otro->isBanned())
                ? "Mensajes con {$otro->username}"
                : 'Mensajes';
        } else {
            $post = $conversation->post()->first(['post_id', 'title']);
            $pageTitle = $post ? "Chat: {$post->title}" : 'Chat del equipo';
        }

        return view('messages.show', [
            'conversation' => $conversation,
            'contextPost' => $contextPost,
            'pageTitle' => $pageTitle,
        ]);
    }

    public function openSignup(Post $post, OpenSignupConversation $accion)
    {
        $conversation = $accion->handle(Auth::user(), $post);

        return redirect()->route('messages.show', $conversation);
    }
}
