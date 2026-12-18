@props(['post'])

{{-- «MVP de la semana»: el post con más votos en los últimos 7 días, encima de la clasificación.
     Llega cargado desde Post::mvpOfWeek() (con `week_votes`): aquí no se consulta la base de datos.
     Es una ficha de partido (app.css, .mvp): superficie del tema, borde fino y la menta solo en el
     trofeo y en la raya bajo la cifra, que cuenta desde cero la primera vez que se ve (<x-count-up>).
     No lleva botón de voto: el mismo post suele estar justo debajo, en la lista, con el suyo. --}}
@php
    $url = route('post.show', $post->post_id);
    $votes = (int) $post->week_votes;
@endphp

<section {{ $attributes->merge(['class' => 'mvp']) }} aria-labelledby="mvp-titulo">
    <div class="min-w-0 flex-1">
        <h2 id="mvp-titulo" class="mvp-label">
            <i class="fa-solid fa-trophy" aria-hidden="true"></i>
            MVP de la semana
        </h2>

        <h3 class="mvp-title display text-2xl sm:text-[1.75rem] mt-1.5">
            <a href="{{ $url }}" class="inline-block py-2 -my-2">
                {{ $post->title }}
            </a>
        </h3>

        <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
            <x-category-chip :category="$post->category" />

            <a href="{{ route('users.show', $post->user->username) }}"
                class="mvp-author inline-flex items-center gap-1.5 min-h-11 sm:min-h-0 font-semibold hover:underline min-w-0">
                <x-avatar :user="$post->user" size="size-6" data-author-avatar />
                <span class="truncate">{{ $post->user->username }}</span>
            </a>
        </div>
    </div>

    <p class="mvp-score" data-mvp-votes="{{ $votes }}">
        <x-count-up :value="$votes" class="score mvp-digits" />
        <span>{{ $votes === 1 ? 'voto' : 'votos' }} <br>esta semana</span>
    </p>
</section>
