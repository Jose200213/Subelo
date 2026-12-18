<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Support\Calendario;
use Symfony\Component\HttpFoundation\HeaderUtils;

// «Añadir al calendario» (/post/{post}/calendario.ics): la convocatoria como evento .ics.
// Pública, como el post. Solo existe para un «Faltan jugadores» con fecha.
class PostCalendarController extends Controller
{
    public function __invoke(Post $post)
    {
        abort_unless($post->hasMatchDate(), 404);

        return response(Calendario::evento($post), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_ATTACHMENT,
                Calendario::nombreArchivo($post),
            ),
        ]);
    }
}
