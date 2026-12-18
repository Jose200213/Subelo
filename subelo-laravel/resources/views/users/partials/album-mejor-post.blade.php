{{-- Página 04 del álbum: publicación del usuario con más votos de otras personas --}}
<section class="book-page book-page-right" aria-labelledby="mejor-post-titulo">
    <div class="page-running-head medals-title-row">
        <h2 id="mejor-post-titulo" class="display">Su mejor post</h2>
        <span class="medals-count">Cromo especial</span>
    </div>

    <div class="page-best-main">
        @if ($mejorPost)
            @php
                $postUrl = route('post.show', $mejorPost->post_id);
                $postExtracto = App\Support\Markdown::excerpt($mejorPost->content, 165, separarTitulos: true);
                $postIcono = App\Models\Category::iconoDe($mejorPost->category_name);
                $postVotos = (int) $mejorPost->external_votes;
                $postFecha = $mejorPost->creation_date;
            @endphp
            <article class="best-play-sticker" data-best-play>
                <span class="peel-corner" aria-hidden="true"></span>
                <div class="best-play-inner">
                    <div class="best-play-head">
                        <span class="best-play-sport">
                            <i class="fa-solid {{ $postIcono }}" aria-hidden="true"></i>
                            <span>{{ $mejorPost->category_name }}</span>
                        </span>
                        <span class="best-play-tag">Más votado</span>
                    </div>

                    <div class="best-play-score-band">
                        <span class="best-play-votes score">{{ $postVotos }}</span>
                        <span class="best-play-votes-label">
                            {{ $postVotos === 1 ? 'voto de otros usuarios' : 'votos de otros usuarios' }}
                        </span>
                    </div>

                    <div class="best-play-body">
                        <h3 class="display best-play-title">
                            <a href="{{ $postUrl }}">{{ $mejorPost->title }}</a>
                        </h3>

                        @if ($postExtracto !== '')
                            <p class="best-play-excerpt">{{ $postExtracto }}</p>
                        @endif
                    </div>

                    <div class="best-play-foot">
                        <time datetime="{{ $postFecha->toIso8601String() }}">
                            {{ $postFecha->translatedFormat('j \d\e F \d\e Y') }}
                        </time>
                        <a href="{{ $postUrl }}" class="best-play-link">
                            <span>Leer post</span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </a>
                    </div>
                </div>
            </article>
        @else
            <div class="best-play-empty" data-best-play-empty>
                <div class="slot-head">
                    <span class="slot-num score">★</span>
                    <span class="medal-state">Hueco libre</span>
                </div>
                <div class="best-play-empty-icon" aria-hidden="true">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <div class="best-play-empty-copy">
                    <p class="display best-play-empty-title">Aún sin post destacado</p>
                    <p class="best-play-empty-desc">
                        Aquí se pegará como cromo especial el post de {{ $user->username }} que reciba más votos de otras personas.
                    </p>
                </div>
            </div>
        @endif
    </div>

    <div class="page-folio">
        <span>Solo cuentan votos de otras personas</span>
        <span class="page-num score">Pág. 04</span>
    </div>
</section>
