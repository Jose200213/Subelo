{{-- Paginación de las páginas normales (Mis posts, perfil, notificaciones, paneles), con el sistema de diseño --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Paginación" class="pagination">
        {{-- Anterior --}}
        @if ($paginator->onFirstPage())
            <span class="btn btn-secondary" aria-disabled="true">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Anterior
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Anterior
            </a>
        @endif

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
                        <li>
                            @if ($page == $paginator->currentPage())
                                <span aria-current="page"
                                    class="score inline-grid place-items-center size-10 rounded-control bg-ink text-canvas text-base">
                                    <span class="sr-only">Página </span>{{ $page }}
                                </span>
                            @else
                                <a href="{{ $url }}" aria-label="Ir a la página {{ $page }}"
                                    class="score inline-grid place-items-center size-10 rounded-control text-base text-muted hover:bg-sunken hover:text-ink transition-colors duration-150">
                                    {{ $page }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach
        </ul>

        {{-- Siguiente --}}
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn btn-secondary">
                Siguiente <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </a>
        @else
            <span class="btn btn-secondary" aria-disabled="true">
                Siguiente <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </span>
        @endif
    </nav>
@endif
