<?php

namespace App\Actions\Comments;

use App\Actions\Mentions\NotifyMentions;
use App\Models\Comment;
use App\Models\Post;
use App\Models\User;
use App\Notifications\CommentReplied;
use App\Notifications\PostCommented;
use App\Support\Menciones;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Publica un comentario en un post o una respuesta a otro comentario del mismo post, y avisa.
 * La autorización (CommentPolicy::create) y la validación del texto van antes, en el componente;
 * aquí solo lo que el formulario no puede saber (ValidationException: clave `content` si la
 * mención pasa del máximo, `replied` si el comentario respondido ya no existe).
 *
 * - Respuestas: cuelgan del comentario respondido. Si ese ya está en el último nivel
 *   (Comment::MAX_DEPTH), la respuesta se guarda a su lado (mismo padre) y empieza mencionando
 *   a su autor, para que se vea a quién contesta.
 * - Avisos, como mucho uno por persona y nunca a uno mismo: al autor del comentario respondido
 *   (CommentReplied, aunque la respuesta se haya guardado a su lado), al autor del post
 *   (PostCommented) y a los @mencionados que no tengan ya uno de los anteriores.
 */
class PublishComment
{
    public function __construct(private NotifyMentions $notifyMentions) {}

    public function handle(Post $post, User $author, string $content, ?Comment $replied = null): Comment
    {
        $parent = $replied;

        if ($replied !== null && $replied->depth() >= Comment::MAX_DEPTH) {
            $parent = $replied->parent;
            $content = $this->withMention($content, $replied->user);

            // El formulario valida lo escrito; la mención añadida también cuenta
            if (mb_strlen($content) > Comment::MAX_LENGTH) {
                throw ValidationException::withMessages([
                    'content' => 'Con la mención a @'.$replied->user->username.' que se añade delante, la respuesta pasa de '
                        .Comment::MAX_LENGTH.' caracteres: acórtala un poco.',
                ]);
            }
        }

        $comment = DB::transaction(function () use ($post, $author, $content, $replied, $parent) {
            // El respondido (y aquel del que colgará la respuesta) puede haberse borrado mientras se
            // escribía: se comprueba bloqueándolos, para que nadie los borre hasta guardar la respuesta
            $necesarios = array_values(array_unique(array_filter([$replied?->comment_id, $parent?->comment_id])));
            if ($necesarios && Comment::whereKey($necesarios)->lockForUpdate()->count() !== count($necesarios)) {
                throw self::repliedGone();
            }

            return Comment::create([
                'content' => $content,
                'creation_date' => now(),
                'post_id' => $post->post_id,
                'parent_id' => $parent?->comment_id,
                'user_id' => $author->id,
            ]);
        });

        $avisados = [$author->id];

        if ($replied?->user && ! in_array($replied->user_id, $avisados, true)) {
            $replied->user->notify(new CommentReplied($comment, $replied, $author));
            $avisados[] = $replied->user_id;
        }

        if ($post->user && ! in_array($post->user_id, $avisados, true)) {
            $post->user->notify(new PostCommented($comment));
            $avisados[] = $post->user_id;
        }

        $this->notifyMentions->handle($comment, $author, $avisados);

        return $comment;
    }

    // El comentario al que se respondía ya no está (clave `replied`: se vuelve a comentar el post)
    public static function repliedGone(): ValidationException
    {
        return ValidationException::withMessages(['replied' => 'El comentario al que respondías ya no existe.']);
    }

    // Antepone «@usuario » si el texto no lo menciona ya
    private function withMention(string $content, ?User $user): string
    {
        $yaMencionado = $user !== null && in_array(
            mb_strtolower($user->username),
            array_map('mb_strtolower', Menciones::extraer($content)),
            true,
        );

        if ($user === null || $yaMencionado) {
            return $content;
        }

        return '@'.$user->username.' '.$content;
    }
}
