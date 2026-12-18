{{-- Icono «Mensajes» de la cabecera: sondeo cada 10 s solo con la pestaña visible --}}
<div class="relative inline-flex"
    x-data="{ sondeo: null, init() { this.sondeo = setInterval(() => { if (! document.hidden) $wire.$refresh() }, 10000) }, destroy() { clearInterval(this.sondeo) } }"
    x-on:visibilitychange.document="if (! document.hidden) $wire.$refresh()">
    <a href="{{ route('messages.index') }}" class="icon-btn relative"
        @if (request()->routeIs('messages.*')) aria-current="page" @endif
        title="Mensajes"
        aria-label="Mensajes{{ $unreadCount ? ': '.$unreadCount.' sin leer' : '' }}">
        <i class="fa-solid fa-envelope" aria-hidden="true"></i>

        @if ($unreadCount > 0)
            <span class="msg-header-badge score" aria-hidden="true">{{ $unreadCount > 9 ? '9+' : $unreadCount }}</span>
        @endif
    </a>
</div>
