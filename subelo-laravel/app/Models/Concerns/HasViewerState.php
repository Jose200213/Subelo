<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

// Estado del contenido (post o comentario) respecto a quien lo está viendo.
// Se carga como subconsultas dentro de la misma consulta de la lista, para que
// los botones de votar y reportar no lancen una consulta por tarjeta (N+1).
trait HasViewerState
{
    /**
     * Añade `viewer_has_voted` y `viewer_has_reported` (reporte pendiente).
     * Sin sesión no añade nada: un visitante ni vota ni reporta.
     */
    public function scopeWithViewerState(Builder $query, ?User $viewer): Builder
    {
        if (! $viewer) {
            return $query;
        }

        return $query->withExists([
            'votes as viewer_has_voted' => fn ($votes) => $votes->where('user_id', $viewer->id),
            'reports as viewer_has_reported' => fn ($reports) => $reports->where('status', 'PENDING')->where('reporter_id', $viewer->id),
        ]);
    }

    /**
     * ¿Tiene este usuario un reporte pendiente sobre este contenido? Usa el dato
     * precargado por withViewerState() si existe; si no, lo consulta.
     */
    public function hasPendingReportFrom(User $user): bool
    {
        if (array_key_exists('viewer_has_reported', $this->attributes) && auth()->id() === $user->id) {
            return (bool) $this->attributes['viewer_has_reported'];
        }

        return $this->reports()->pending()->where('reporter_id', $user->id)->exists();
    }
}
