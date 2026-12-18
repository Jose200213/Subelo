{{-- Paginación de los componentes Livewire (portada), con el sistema de diseño --}}
@php
    $scrollIntoViewJsSnippet = ($scrollTo ?? 'body') !== false
        ? "(\$el.closest('".($scrollTo ?? 'body')."') || document.querySelector('".($scrollTo ?? 'body')."')).scrollIntoView()"
        : '';
    $pageName = $paginator->getPageName();
@endphp

<div>
    @if ($paginator->hasPages())
        <nav role="navigation" aria-label="Paginación" class="pagination">
            {{-- Anterior --}}
            @if ($paginator->onFirstPage())
                <span class="btn btn-secondary" aria-disabled="true">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Anterior
                </span>
            @else
                <button type="button" class="btn btn-secondary" wire:click="previousPage('{{ $pageName }}')"
                    x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" rel="prev">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Anterior
                </button>
            @endif

            {{-- Números (escritorio) / "Página X de Y" (móvil) --}}
            <p class="pagination-resumen text-sm text-muted">
                Página <span class="score text-base text-ink">{{ $paginator->currentPage() }}</span> de
                <span class="score text-base text-ink">{{ $paginator->lastPage() }}</span>
            </p>

            <ul class="pagination-numeros">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <li aria-hidden="true" class="px-2 text-muted">{{ $element }}</li>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            <li wire:key="paginator-{{ $pageName }}-page{{ $page }}">
                                @if ($page == $paginator->currentPage())
                                    <span aria-current="page"
                                        class="score inline-grid place-items-center size-10 rounded-control bg-ink text-canvas text-base">
                                        <span class="sr-only">Página </span>{{ $page }}
                                    </span>
                                @else
                                    <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                                        x-on:click="{{ $scrollIntoViewJsSnippet }}" aria-label="Ir a la página {{ $page }}"
                                        class="score inline-grid place-items-center size-10 rounded-control text-base text-muted hover:bg-sunken hover:text-ink cursor-pointer transition-colors duration-150">
                                        {{ $page }}
                                    </button>
                                @endif
                            </li>
                        @endforeach
                    @endif
                @endforeach
            </ul>

            {{-- Siguiente --}}
            @if ($paginator->hasMorePages())
                <button type="button" class="btn btn-secondary" wire:click="nextPage('{{ $pageName }}')"
                    x-on:click="{{ $scrollIntoViewJsSnippet }}" wire:loading.attr="disabled" rel="next">
                    Siguiente <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </button>
            @else
                <span class="btn btn-secondary" aria-disabled="true">
                    Siguiente <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </span>
            @endif
        </nav>
    @endif
</div>
