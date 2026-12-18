<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Message;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;

class ReportPolicy
{
    /**
     * Reportar un post, comentario o mensaje: no puede ser propio, no puede estar
     * suspendido y no puede haber ya un reporte suyo pendiente sobre lo mismo.
     * Si es un mensaje, además debe participar en esa conversación y el mensaje no estar eliminado.
     */
    public function create(User $user, Post|Comment|Message $content): bool
    {
        if ((int) $content->user_id === (int) $user->id || ! $user->canParticipate()) {
            return false;
        }

        if ($content instanceof Message) {
            if ($content->isDeleted()) {
                return false;
            }

            $conversation = $content->relationLoaded('conversation')
                ? $content->conversation
                : $content->conversation()->first();

            if ($conversation === null || ! $conversation->hasParticipant($user)) {
                return false;
            }
        }

        // En las listas el dato llega precargado (withViewerState / ConversationView) y no se consulta
        return ! $content->hasPendingReportFrom($user);
    }

    // Ver la cola de reportes: moderadores y admins
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isModerator();
    }

    // Resolver: el admin cualquiera; el moderador solo si el autor es USER
    public function resolve(User $user, Report $report): bool
    {
        // Un moderador o admin suspendido no modera
        if ($report->status !== 'PENDING' || ! $user->canParticipate()) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isModerator() && $report->contentAuthor()?->role === 'USER';
    }
}
