{{-- Filas de la hoja de una provincia en el mapa (las pide resources/js/mapa/controlador.js). Llegan con
     Post::forCards: aquí no se consulta nada. Sin el lugar del partido: en el mapa, solo la provincia. --}}
@if ($posts->isEmpty())
    <div class="hoja-vacia">
        @if ($pestana === 'jugar')
            <p>Ahora nadie busca gente en {{ $provincia->name }}.</p>
            <p>Publica una convocatoria y aparecerá aquí.</p>
        @else
            <p>Todavía no hay crónicas ni debates recientes de {{ $provincia->name }}.</p>
        @endif
    </div>
@else
    <ol class="standings">
        @foreach ($posts as $post)
            <li>
                <article class="post-row" aria-labelledby="mapa-post-{{ $post->post_id }}">
                    <div class="post-meta">
                        <x-category-chip :category="$post->category" />
                        <x-kind-chip :post="$post" />
                        <a class="autor" href="{{ route('users.show', $post->user->username) }}">{{ $post->user->username }}</a>
                        <time datetime="{{ $post->creation_date->toIso8601String() }}">{{ $post->creation_date->diffForHumans() }}</time>
                    </div>
                    <h3 class="row-title display" id="mapa-post-{{ $post->post_id }}">
                        <a href="{{ route('post.show', $post->post_id) }}">{{ $post->title }}</a>
                    </h3>
                    <div class="row-foot">
                        @if ($post->hasMatchDate())
                            <span>
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                                <time datetime="{{ $post->match_at->toIso8601String() }}"><span class="sr-only">Partido: </span>{{ $post->matchShortLabel() }}</time>
                            </span>
                        @endif
                        @if ($post->acceptsSignups())
                            <span class="libres">
                                <i class="fa-solid fa-user-check" aria-hidden="true"></i>
                                {{ (int) $post->signups_count }} de {{ (int) $post->slots }} apuntados
                            </span>
                        @else
                            <span>
                                <i class="fa-regular fa-comment" aria-hidden="true"></i>
                                {{ trans_choice(':n comentario|:n comentarios', (int) $post->comments_count, ['n' => (int) $post->comments_count]) }}
                            </span>
                        @endif
                    </div>
                </article>
            </li>
        @endforeach
    </ol>
    @if ($posts->count() >= App\Support\Mapa::FILAS)
        <p class="hoja-mas">Solo salen las {{ App\Support\Mapa::FILAS }} {{ $pestana === 'jugar' ? 'más próximas' : 'más recientes' }}.</p>
    @endif
@endif
