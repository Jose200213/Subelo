@php
    $esGrupo = $conversation->isSignup();
    $tituloCabecera = $esGrupo
        ? ($signupPost?->title ?? 'Chat del equipo')
        : ($otherBanned ? 'Cuenta no disponible' : ($other?->username ?? 'Conversación'));
@endphp

{{-- Conversación abierta: sondeo cada 5 s solo con pestaña visible y auto-scroll inteligente --}}
<div class="msg-thread"
    x-data="{
        sondeo: null,
        cercaDelFinal: true,
        ultimoTotal: @js($messageCount),
        comprobarScroll() {
            const el = this.$refs.flujo;
            if (!el) return;
            this.cercaDelFinal = (el.scrollHeight - el.scrollTop - el.clientHeight) < 80;
        },
        bajarAlFinal() {
            const el = this.$refs.flujo;
            if (!el) return;
            el.scrollTop = el.scrollHeight;
            this.cercaDelFinal = true;
        },
        init() {
            this.$nextTick(() => this.bajarAlFinal());
            this.sondeo = setInterval(() => {
                if (!document.hidden) {
                    this.comprobarScroll();
                    $wire.$refresh();
                }
            }, 5000);
            this.$watch('$wire.messageCount', (nuevo) => {
                if (nuevo > this.ultimoTotal && this.cercaDelFinal) {
                    this.$nextTick(() => this.bajarAlFinal());
                }
                this.ultimoTotal = nuevo;
            });
        },
        destroy() {
            clearInterval(this.sondeo);
        },
    }"
    x-on:visibilitychange.document="if (!document.hidden) { comprobarScroll(); $wire.$refresh(); }"
    x-on:message-sent.window="$nextTick(() => bajarAlFinal())">

    {{-- Cabecera de la conversación --}}
    <header class="msg-thread-head">
        <a href="{{ route('messages.index') }}" class="icon-btn md:hidden shrink-0"
            aria-label="Volver a mensajes" title="Volver a mensajes">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>

        <div class="flex items-center gap-3 min-w-0 flex-1">
            @if ($esGrupo)
                <span class="msg-group-avatar shrink-0" aria-hidden="true">
                    <i class="fa-solid fa-users"></i>
                </span>
            @elseif ($other && ! $otherBanned)
                <a href="{{ route('users.show', $other->username) }}" class="shrink-0 rounded-full"
                    aria-label="Ver perfil de {{ $other->username }}">
                    <x-avatar :user="$other" size="size-10" />
                </a>
            @else
                <span class="msg-group-avatar shrink-0" aria-hidden="true">
                    <i class="fa-solid fa-user-slash"></i>
                </span>
            @endif

            <div class="min-w-0 flex-1">
                <h1 class="display text-xl sm:text-2xl text-ink truncate leading-tight">
                    @if ($esGrupo && $signupPost)
                        <a href="{{ route('post.show', $signupPost->post_id) }}" class="hover:underline">
                            {{ $tituloCabecera }}
                        </a>
                    @elseif (! $esGrupo && $other && ! $otherBanned)
                        <a href="{{ route('users.show', $other->username) }}" class="hover:underline">
                            {{ $tituloCabecera }}
                        </a>
                    @else
                        {{ $tituloCabecera }}
                    @endif
                </h1>
                @if ($esGrupo && $signupPost)
                    <p class="text-xs text-muted truncate">
                        Chat de convocatoria
                        @if ($signupPost->matchShortLabel())
                            · {{ $signupPost->matchShortLabel() }}
                        @endif
                    </p>
                @endif
            </div>
        </div>

        @if (! $esGrupo && $other && ! $otherBanned)
            @if ($viewerBlockedOther)
                <button type="button" wire:key="btn-unblock-{{ $other->id }}" wire:click="toggleBlock" wire:loading.attr="disabled" wire:target="toggleBlock"
                    class="btn btn-ghost btn-sm shrink-0" aria-pressed="true"
                    title="Desbloquear a {{ $other->username }}">
                    <i class="fa-solid fa-unlock" aria-hidden="true"></i>
                    <span class="max-sm:sr-only">Desbloquear</span>
                </button>
            @else
                <button type="button" wire:key="btn-block-{{ $other->id }}" wire:click="toggleBlock" wire:loading.attr="disabled" wire:target="toggleBlock"
                    wire:confirm="¿Bloquear a {{ $other->username }}? Dejaréis de poder enviaros mensajes nuevos, pero el historial se conserva."
                    class="btn btn-ghost btn-sm shrink-0" aria-pressed="false"
                    title="Bloquear a {{ $other->username }}">
                    <i class="fa-solid fa-ban" aria-hidden="true"></i>
                    <span class="max-sm:sr-only">Bloquear</span>
                </button>
            @endif
        @endif
    </header>

    {{-- Flujo de mensajes --}}
    <div class="msg-stream" x-ref="flujo" x-on:scroll.passive="comprobarScroll()"
        aria-live="polite" aria-relevant="additions">
        @if ($hayMas)
            <div class="flex justify-center pb-2">
                <button type="button" wire:click="cargarAnteriores" wire:loading.attr="disabled" wire:target="cargarAnteriores"
                    class="btn btn-secondary btn-sm">
                    <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                    Ver mensajes anteriores
                </button>
            </div>
        @endif

        @if ($grupos === [])
            <div class="py-8">
                <x-empty-state icon="fa-comments" title="Conversación sin mensajes">
                    Escribe el primer mensaje abajo para empezar a hablar.
                </x-empty-state>
            </div>
        @else
            @foreach ($grupos as $grupo)
                <div class="msg-day-group" wire:key="day-{{ $grupo['etiqueta'] }}">
                    <div class="msg-day-divider" role="separator">
                        <span>{{ $grupo['etiqueta'] }}</span>
                    </div>

                    <ol class="msg-day-list">
                        @foreach ($grupo['mensajes'] as $mensaje)
                            @php
                                $esMio = (int) $mensaje->user_id === $viewerId;
                                $eliminado = $mensaje->isDeleted();
                                $puedeBorrar = ! $eliminado && $esMio;
                            @endphp
                            <li wire:key="msg-{{ $mensaje->id }}" @class(['msg-row', 'is-mine' => $esMio, 'is-theirs' => ! $esMio])>
                                <article @class(['msg-bubble', 'msg-bubble-mine' => $esMio, 'msg-bubble-theirs' => ! $esMio, 'is-deleted' => $eliminado])>
                                    @if ($esGrupo && ! $esMio && $mensaje->user)
                                        <p class="msg-sender">{{ $mensaje->user->username }}</p>
                                    @endif

                                    @if (! $eliminado && $mensaje->post)
                                        <p class="msg-context-tag">
                                            <i class="fa-solid fa-link text-[0.7rem]" aria-hidden="true"></i>
                                            <span>Sobre:</span>
                                            <a href="{{ route('post.show', $mensaje->post->post_id) }}" class="underline truncate">
                                                {{ $mensaje->post->title }}
                                            </a>
                                        </p>
                                    @endif

                                    <p @class(['msg-body whitespace-pre-line break-words', 'italic opacity-75' => $eliminado])>{{ $mensaje->textoVisible() }}</p>

                                    <footer class="msg-meta">
                                        <time class="tabular-nums" datetime="{{ $mensaje->created_at->toIso8601String() }}"
                                            title="{{ $mensaje->created_at->format('d/m/Y H:i') }}">
                                            {{ $mensaje->created_at->format('H:i') }}
                                        </time>

                                        @if ($puedeBorrar)
                                            <button type="button" wire:click="deleteMessage({{ $mensaje->id }})"
                                                wire:confirm="¿Eliminar este mensaje? Se mostrará como «Mensaje eliminado»."
                                                class="msg-meta-btn"
                                                aria-label="Eliminar mensaje" title="Eliminar mensaje">
                                                <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                                            </button>
                                        @elseif (! $eliminado && ! $esMio && $viewerCanParticipate)
                                            <livewire:report-item type="message" :item-id="$mensaje->id" variant="msg"
                                                :reported="(bool) $mensaje->viewer_has_reported"
                                                :key="'report-msg-'.$mensaje->id" />
                                        @endif
                                    </footer>
                                </article>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        @endif
    </div>

    {{-- Pie: caja de envío o aviso cuando no se puede escribir --}}
    <div class="msg-composer-wrap">
        @if ($canSend)
            @if ($contextPost)
                <div class="msg-context-banner">
                    <span class="min-w-0 flex-1 truncate">
                        <span class="text-muted">Sobre:</span>
                        <a href="{{ route('post.show', $contextPost->post_id) }}" class="link">{{ $contextPost->title }}</a>
                    </span>
                    <button type="button" wire:click="dismissContext" class="icon-btn !min-h-8 !min-w-8 shrink-0"
                        aria-label="Quitar referencia al post" title="Quitar referencia">
                        <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </button>
                </div>
            @endif

            <form wire:submit="send" class="msg-composer"
                x-data="{ chars: @js(mb_strlen($body)) }"
                x-on:message-sent.window="chars = 0">
                <label for="mensaje-cuerpo" class="sr-only">Escribe un mensaje</label>
                <div class="flex-1 min-w-0">
                    <textarea id="mensaje-cuerpo" wire:model="body" rows="2"
                        maxlength="{{ App\Models\Message::MAX_LENGTH }}"
                        placeholder="Escribe un mensaje…"
                        class="msg-textarea w-full"
                        x-on:input="chars = $el.value.length"
                        {{-- Intro envía solo con teclado físico; en el móvil (puntero táctil) Intro salta de línea y se envía con el botón.
                             Tampoco envía mientras se compone un carácter con el teclado (isComposing) --}}
                        x-on:keydown.enter="if (!$event.shiftKey && !$event.isComposing && !window.matchMedia('(pointer: coarse)').matches) { $event.preventDefault(); $wire.send(); }"></textarea>

                    <div class="mt-1 flex items-center justify-between gap-2 text-xs text-muted">
                        <span>
                            @error('body')
                                <span class="text-danger-text font-medium" role="alert">{{ $message }}</span>
                            @else
                                Texto plano, sin enlaces automáticos.<span class="max-sm:hidden"> Intro envía · Mayús+Intro salta de línea.</span>
                            @enderror
                        </span>
                        <span class="tabular-nums shrink-0" x-text="chars + ' / {{ App\Models\Message::MAX_LENGTH }}'">
                            {{ mb_strlen($body) }} / {{ App\Models\Message::MAX_LENGTH }}
                        </span>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary msg-send-btn shrink-0" wire:loading.attr="disabled" wire:target="send"
                    aria-label="Enviar mensaje" title="Enviar mensaje">
                    <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                    <span class="max-sm:sr-only">Enviar</span>
                </button>
            </form>
        @else
            <p class="notice" role="status">
                <i class="fa-solid fa-circle-info text-muted shrink-0" aria-hidden="true"></i>
                <span>{{ $motivoNoEnvio }}</span>
            </p>
        @endif
    </div>
</div>
