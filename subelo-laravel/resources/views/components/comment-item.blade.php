@props(['comment', 'menciones', 'nivel' => 1])

{{--
    Un comentario y, debajo, sus respuestas (recursivo hasta Comment::MAX_DEPTH niveles).
    `replies` ya viene montado por Comment::hilos(): aquí no se consulta nada.
    `.comment` es solo el comentario (no sus respuestas): J / K lo recorren y :target lo marca.
--}}
<li @class(['py-4 sm:py-5' => $nivel === 1])>
    <article id="comentario-{{ $comment->comment_id }}"
        @class(['comment flex gap-2.5 sm:gap-3 scroll-mt-24', 'py-2.5' => $nivel > 1, 'is-pinned' => $comment->isPinned()])>
        <a href="{{ route('users.show', $comment->user->username) }}" class="shrink-0 mt-0.5" tabindex="-1" aria-hidden="true">
            <x-avatar :user="$comment->user" :size="$nivel > 1 ? 'size-7' : 'size-9'" data-author-avatar />
        </a>

        <div class="min-w-0 flex-1">
            @if ($comment->isPinned())
                <p class="pinned-label">
                    <i class="fa-solid fa-thumbtack" aria-hidden="true"></i>
                    Destacado por el autor
                </p>
            @endif
            <div class="flex flex-wrap items-baseline gap-x-2.5 gap-y-0.5 text-sm leading-snug">
                <a href="{{ route('users.show', $comment->user->username) }}"
                    class="comment-author font-semibold text-ink hover:underline">{{ $comment->user->username }}</a>
                <time class="text-xs text-muted" datetime="{{ $comment->creation_date->toIso8601String() }}"
                    title="{{ $comment->creation_date->format('d/m/Y H:i') }}">{{ $comment->creation_date->diffForHumans() }}</time>
            </div>

            <livewire:comment-body :comment="$comment" :menciones="App\Support\Menciones::de($comment->content, $menciones)"
                :key="'comment-body-' . $comment->comment_id" />

            <div class="comment-actions">
                <livewire:vote-button :item="$comment" :has-voted="(bool) $comment->viewer_has_voted"
                    :count="(int) $comment->total_votes" variant="inline"
                    :key="'vote-comment-' . $comment->comment_id" />

                {{-- Rellena el único formulario de la página (SendComment) y le pasa el foco --}}
                @can('create', App\Models\Comment::class)
                    <button type="button"
                        x-data x-on:click="$dispatch('responder', { id: {{ $comment->comment_id }}, autor: @js($comment->user->username) })"
                        class="comment-action"
                        aria-label="Responder a {{ $comment->user->username }}" title="Responder a {{ $comment->user->username }}">
                        <i class="fa-solid fa-reply" aria-hidden="true"></i>
                        <span>Responder</span>
                    </button>
                @endcan

                @can('update', $comment)
                    <button type="button"
                        x-data x-on:click="$dispatch('editar-comentario', {{ $comment->comment_id }})"
                        class="comment-action"
                        aria-label="Editar comentario" title="Editar comentario">
                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                        <span>Editar</span>
                    </button>
                @endcan

                @can('create', [App\Models\Report::class, $comment])
                    <livewire:report-item type="comment" :item-id="$comment->comment_id" variant="text"
                        :key="'report-comment-' . $comment->comment_id" />
                @endcan

                @can('pin', $comment)
                    <livewire:pin-comment-button :comment-id="$comment->comment_id" :pinned="$comment->isPinned()"
                        :key="'pin-comment-' . $comment->comment_id . ($comment->isPinned() ? '-on' : '-off')" />
                @endcan

                @can('delete', $comment)
                    <livewire:delete-item :type="'comment'" :comment-id="$comment->comment_id" variant="text"
                        :replies="$comment->descendantsCount()"
                        :key="'delete-comment-' . $comment->comment_id" />
                @endcan
            </div>
        </div>
    </article>

    @if ($comment->replies->isNotEmpty())
        <ol class="comment-replies" aria-label="Respuestas a {{ $comment->user->username }}">
            @foreach ($comment->replies as $reply)
                <x-comment-item :comment="$reply" :menciones="$menciones" :nivel="$nivel + 1" />
            @endforeach
        </ol>
    @endif
</li>
