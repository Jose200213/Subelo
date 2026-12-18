@props(['post'])

{{-- Acciones secundarias de un post (editar, reportar, borrar) recogidas en un menú «⋯».
     Cada opción solo sale si la policy lo permite; el servidor vuelve a autorizar al ejecutarla. --}}
@php
    $canReport = auth()->user()?->can('create', [App\Models\Report::class, $post]) ?? false;
    $canUpdate = auth()->user()?->can('update', $post) ?? false;
    $canDelete = auth()->user()?->can('delete', $post) ?? false;
@endphp

@if ($canReport || $canUpdate || $canDelete)
    <div {{ $attributes->merge(['class' => 'shrink-0']) }}>
        <x-dropdown align="right" width="56">
            <x-slot name="trigger">
                <button type="button" class="icon-btn" aria-haspopup="true" title="Más acciones"
                    aria-label="Más acciones para «{{ $post->title }}»">
                    <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                </button>
            </x-slot>

            <x-slot name="content">
                @if ($canUpdate)
                    <x-dropdown-link href="{{ route('post.edit', $post->post_id) }}">
                        <i class="fa-solid fa-pen w-4 text-muted" aria-hidden="true"></i>
                        Editar
                    </x-dropdown-link>
                @endif

                @if ($canReport)
                    <livewire:report-item type="post" :item-id="$post->post_id" variant="menu"
                        :key="'report-post-' . $post->post_id" />
                @endif

                @if ($canDelete)
                    <livewire:delete-item :type="'post'" :post-id="$post->post_id" variant="menu"
                        :key="'delete-post-' . $post->post_id" />
                @endif
            </x-slot>
        </x-dropdown>
    </div>
@endif
