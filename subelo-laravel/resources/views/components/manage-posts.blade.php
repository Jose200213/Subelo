<section id="posts" class="panel-section" aria-labelledby="posts-titulo">
    <div class="panel-section-head">
        <h2 id="posts-titulo" class="display text-2xl text-ink">Gestionar posts</h2>
        <p class="text-sm text-muted">Total: {{ $posts->total() }} publicaciones</p>
    </div>

    <div class="overflow-x-auto">
        <table class="data-table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Título</th>
                    <th scope="col">Autor</th>
                    <th scope="col" class="!text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                {{-- Llegan paginados y con su autor cargado, del más nuevo al más antiguo --}}
                @foreach ($posts as $post)
                    <tr>
                        <td class="tabular-nums text-muted whitespace-nowrap">{{ $post->post_id }}</td>
                        <td class="min-w-56">
                            <a href="{{ route('post.show', $post->post_id) }}" class="inline-flex items-center min-h-11 sm:min-h-0 font-semibold text-ink hover:underline">{{ $post->title }}</a>
                        </td>
                        <td class="whitespace-nowrap">
                            <a href="{{ route('users.show', $post->user->username) }}" class="inline-flex items-center gap-2.5 min-h-11 sm:min-h-0 text-ink hover:underline">
                                <x-avatar :user="$post->user" size="size-7" />
                                {{ $post->user->username }}
                            </a>
                        </td>
                        <td>
                            <div class="flex items-center justify-end gap-1">
                                <a href="{{ route('post.show', $post->post_id) }}" class="icon-btn" title="Ver post"
                                    aria-label="Ver el post «{{ $post->title }}»">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </a>
                                @can('delete', $post)
                                    <livewire:delete-item :type="'post'" :post-id="$post->post_id" :label="'«'.$post->title.'»'"
                                        :key="'panel-delete-post-' . $post->post_id" />
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($posts->hasPages())
        <div class="px-4 sm:px-0 py-4 border-t border-line">
            {{ $posts->links() }}
        </div>
    @endif
</section>
