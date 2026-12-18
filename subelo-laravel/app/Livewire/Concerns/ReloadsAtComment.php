<?php

namespace App\Livewire\Concerns;

/**
 * Recarga la página del post en el navegador, con el ancla de un comentario o sin ninguna.
 *
 * No vale una redirección: si la URL solo cambia en el #ancla, el navegador no recarga (salta
 * al ancla) y el comentario nuevo, o el destacado que tiene que subir, no se vería.
 */
trait ReloadsAtComment
{
    // Con $commentId, en ese comentario (que queda marcado con .comment:target): sin
    // scrollRestoration manual, el navegador volvería a donde estaba en vez de bajar al ancla.
    // Con null, sin ancla y en el mismo punto de la página (el ancla que hubiera dejaría marcado
    // un comentario que ya no hace falta señalar)
    protected function reloadAtComment(?int $commentId): void
    {
        $this->js($commentId !== null
            ? 'history.scrollRestoration = "manual"; window.location.hash = '.json_encode('comentario-'.$commentId).'; window.location.reload()'
            : 'history.replaceState(null, "", window.location.pathname + window.location.search); window.location.reload()');
    }
}
