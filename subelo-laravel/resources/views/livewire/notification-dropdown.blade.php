{{-- Campana: se refresca cada 10 s solo con la pestaña visible, y al volver a ella --}}
<div class="relative"
    x-data="{ sondeo: null, init() { this.sondeo = setInterval(() => { if (! document.hidden) $wire.$refresh() }, 10000) }, destroy() { clearInterval(this.sondeo) } }"
    x-on:visibilitychange.document="if (! document.hidden) $wire.$refresh()">
    <x-dropdown align="right" width="100">
        <x-slot name="trigger">
            <button type="button" class="icon-btn relative" aria-haspopup="true" title="Notificaciones"
                aria-label="Notificaciones{{ $unreadCount ? ': '.$unreadCount.' sin leer' : '' }}">
                <i class="fa-solid fa-bell" aria-hidden="true"></i>

                @if ($unreadCount)
                    <span class="absolute top-1.5 right-1.5 size-2.5 rounded-full bg-danger ring-2 ring-surface" aria-hidden="true"></span>
                @endif
            </button>
        </x-slot>

        <x-slot name="content">
            <p class="px-4 pt-2 pb-1 display text-lg text-ink">Notificaciones</p>

            @forelse($notifications as $n)
                <a href="{{ route('notifications.redirect', $n->id) }}"
                    class="flex items-start gap-3 px-4 py-2.5 hover:bg-sunken focus-visible:bg-sunken focus-visible:outline-offset-[-2px] transition-colors duration-150">
                    <x-notification-icon :data="$n->data" />

                    <span class="flex-1 min-w-0 flex flex-col">
                        <span class="text-[0.9375rem] text-ink break-words">{{ $n->data['message'] }}</span>
                        <span class="text-xs text-muted">{{ $n->created_at->diffForHumans() }}</span>
                    </span>
                </a>
            @empty
                <p class="px-4 py-3 text-sm text-muted">Sin notificaciones nuevas</p>
            @endforelse

            <div class="border-t border-line mt-1.5"></div>

            <x-dropdown-link href="{{ route('notifications.index') }}" class="font-semibold">
                Ver todas ({{ $totalCount }})
            </x-dropdown-link>
        </x-slot>
    </x-dropdown>
</div>
