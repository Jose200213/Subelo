{{-- «Resumen de la jornada»: botón junto al chip de la Jornada y un modal con aspecto de portada de
     periódico deportivo. El resumen solo se calcula al abrirlo (App\Support\ResumenJornada). --}}
<div class="inline-flex">
    <button type="button" class="matchday" wire:click="openSummary" wire:loading.attr="disabled" wire:target="openSummary"
        aria-haspopup="dialog" title="La portada de los últimos {{ App\Models\Post::MVP_DAYS }} días">
        <i class="fa-regular fa-newspaper" aria-hidden="true" wire:loading.remove wire:target="openSummary"></i>
        <i class="fa-solid fa-circle-notch fa-spin" aria-hidden="true" wire:loading wire:target="openSummary"></i>
        <span>Resumen<span class="max-sm:hidden"> de la jornada</span></span>
    </button>

    <x-modal wire:model="open" id="resumen-jornada" maxWidth="2xl">
        @if ($resumen)
            <article class="gazette">
                {{-- Cabecera del periódico: nombre, edición y fechas --}}
                <header class="gazette-masthead">
                    <p class="gazette-kicker">
                        <span>Súbelo</span>
                        <span>Jornada {{ $jornada }}</span>
                    </p>
                    <h2 id="resumen-jornada-title" class="gazette-title display">Resumen de la jornada</h2>
                    <p class="gazette-dateline">
                        Últimos {{ App\Models\Post::MVP_DAYS }} días, del {{ $resumen->desde->translatedFormat('j \d\e F') }} al {{ $resumen->hasta->translatedFormat('j \d\e F') }}, como el MVP.
                    </p>
                </header>

                @if ($resumen->vacio())
                    <p class="gazette-empty">Semana en blanco: en estos {{ App\Models\Post::MVP_DAYS }} días nadie ha votado ni comentado. La portada espera a la próxima crónica.</p>
                @else
                    {{-- Titular: la crónica más votada (el MVP) --}}
                    @if ($resumen->mvp)
                        <section class="gazette-lead" aria-labelledby="gazette-mvp">
                            <p class="gazette-section">La crónica de la semana</p>
                            <h3 id="gazette-mvp" class="gazette-headline display">
                                <a href="{{ route('post.show', $resumen->mvp->post_id) }}">{{ $resumen->mvp->title }}</a>
                            </h3>
                            <p class="gazette-byline">
                                <x-category-chip :category="$resumen->mvp->category" />
                                <span>por <strong>{{ $resumen->mvp->user->username }}</strong></span>
                                <span class="gazette-figure"><span class="score">{{ (int) $resumen->mvp->week_votes }}</span> {{ (int) $resumen->mvp->week_votes === 1 ? 'voto' : 'votos' }} en {{ App\Models\Post::MVP_DAYS }} días</span>
                            </p>
                            @php($extracto = App\Support\Markdown::excerpt($resumen->mvp->content))
                            @if ($extracto !== '')
                                <p class="gazette-excerpt">{{ $extracto }}</p>
                            @endif
                        </section>
                    @endif

                    <div class="gazette-columns">
                        {{-- El debate: más comentarios en estos días --}}
                        <section aria-labelledby="gazette-debate">
                            <p class="gazette-section">El debate</p>
                            @if ($resumen->debate)
                                <h3 id="gazette-debate" class="gazette-subhead display">
                                    <a href="{{ route('post.show', $resumen->debate->post_id) }}#comentarios">{{ $resumen->debate->title }}</a>
                                </h3>
                                <p class="gazette-note">
                                    <span class="score">{{ (int) $resumen->debate->week_comments }}</span>
                                    {{ (int) $resumen->debate->week_comments === 1 ? 'comentario' : 'comentarios' }} esta semana ·
                                    {{ ucfirst($resumen->debate->category?->name ?? 'Sin categoría') }}
                                </p>
                            @else
                                <h3 id="gazette-debate" class="sr-only">El debate</h3>
                                <p class="gazette-note">Sin conversación esta semana.</p>
                            @endif
                        </section>

                        {{-- La figura: más votos recibidos en estos días --}}
                        <section aria-labelledby="gazette-figura">
                            <p class="gazette-section">La figura</p>
                            @if ($resumen->figura)
                                <h3 id="gazette-figura" class="gazette-subhead display">
                                    <a href="{{ route('users.show', $resumen->figura->username) }}" class="gazette-player">
                                        <x-avatar :user="$resumen->figura" size="size-10" />
                                        <span>{{ $resumen->figura->username }}</span>
                                    </a>
                                </h3>
                                <p class="gazette-note">
                                    <span class="score">{{ (int) $resumen->figura->week_points }}</span>
                                    {{ (int) $resumen->figura->week_points === 1 ? 'voto recibido' : 'votos recibidos' }} entre posts y comentarios
                                </p>
                            @else
                                <h3 id="gazette-figura" class="sr-only">La figura</h3>
                                <p class="gazette-note">Nadie ha recibido votos esta semana.</p>
                            @endif
                        </section>
                    </div>
                @endif

                <footer class="gazette-footer">
                    <a href="{{ route('ranking') }}" class="link">Ver el ranking general</a>
                    <button type="button" class="btn btn-secondary btn-sm" x-on:click="show = false">Cerrar</button>
                </footer>
            </article>
        @endif
    </x-modal>
</div>
