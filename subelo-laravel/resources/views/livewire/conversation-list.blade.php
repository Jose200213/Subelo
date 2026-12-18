{{-- Lista de conversaciones: sondeo cada 10 s solo con la pestaña visible --}}
<div class="msg-list-wrap"
    x-data="{ sondeo: null, init() { this.sondeo = setInterval(() => { if (! document.hidden) $wire.$refresh() }, 10000) }, destroy() { clearInterval(this.sondeo) } }"
    x-on:visibilitychange.document="if (! document.hidden) $wire.$refresh()">
    @if ($conversaciones->isEmpty())
        <div class="px-4 py-8">
            <x-empty-state icon="fa-envelope-open" title="Todavía no tienes mensajes">
                Cuando escribas a alguien desde su perfil o desde un post, tus conversaciones aparecerán aquí.
                <x-slot name="action">
                    <a href="{{ route('ranking') }}" class="btn btn-primary">
                        <i class="fa-solid fa-people-group" aria-hidden="true"></i>
                        Ver el ranking
                    </a>
                </x-slot>
            </x-empty-state>
        </div>
    @else
        <ul class="msg-list" aria-label="Conversaciones">
            @foreach ($conversaciones as $item)
                @php
                    $esActiva = $activeConversationId === $item['id'];
                    $esGrupo = $item['kind'] === App\Models\Conversation::KIND_SIGNUP;
                @endphp
                <li wire:key="conv-item-{{ $item['id'] }}">
                    <a href="{{ route('messages.show', $item['id']) }}"
                        @class(['msg-list-item', 'is-active' => $esActiva, 'is-unread' => $item['no_leidos'] > 0])
                        @if ($esActiva) aria-current="page" @endif>
                        @if ($esGrupo)
                            <span class="msg-group-avatar" aria-hidden="true">
                                <i class="fa-solid fa-users"></i>
                            </span>
                        @elseif ($item['avatar_user'] && ! $item['otro_baneado'])
                            <x-avatar :user="$item['avatar_user']" size="size-10" />
                        @else
                            <span class="msg-group-avatar" aria-hidden="true">
                                <i class="fa-solid fa-user-slash"></i>
                            </span>
                        @endif

                        <div class="min-w-0 flex-1">
                            <div class="flex items-baseline justify-between gap-2">
                                <span class="font-semibold text-ink truncate">
                                    {{ $item['titulo'] }}
                                </span>
                                @if ($item['ultimo_en'])
                                    <time class="text-xs text-muted shrink-0 tabular-nums"
                                        datetime="{{ $item['ultimo_en']->toIso8601String() }}"
                                        title="{{ $item['ultimo_en']->format('d/m/Y H:i') }}">
                                        {{ $item['ultimo_en']->isToday() ? $item['ultimo_en']->format('H:i') : $item['ultimo_en']->format('d/m') }}
                                    </time>
                                @endif
                            </div>

                            <div class="mt-0.5 flex items-center justify-between gap-2">
                                <p class="text-sm text-muted truncate">
                                    {{ $item['ultimo_texto'] }}
                                </p>
                                @if ($item['no_leidos'] > 0)
                                    <span class="msg-unread-pill score">
                                        {{ $item['no_leidos'] > 99 ? '99+' : $item['no_leidos'] }}
                                        <span class="sr-only"> sin leer</span>
                                    </span>
                                @endif
                            </div>
                        </div>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
</div>
