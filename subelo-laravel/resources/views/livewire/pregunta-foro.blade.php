<section class="chat-page" aria-labelledby="pregunta-titulo"
    x-data="{
        estadoBot: '{{ $aviso ? 'error' : 'reposo' }}',
        bajar() {
            this.$nextTick(() => {
                if (this.$refs.stream) {
                    this.$refs.stream.scrollTop = this.$refs.stream.scrollHeight;
                }
            });
        }
    }"
    x-init="bajar()"
    x-on:chat-nuevo-mensaje.window="bajar()"
    x-on:bot-estado.window="estadoBot = $event.detail.estado">

    <div class="chat-shell">
        {{-- Cabecera fija del chat --}}
        <header class="chat-head">
            <div class="flex items-center gap-3 min-w-0">
                <span class="chat-head-avatar" aria-hidden="true">
                    <x-bot-avatar class="size-10" data-bot-ojos x-bind:data-bot-estado="estadoBot" />
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 id="pregunta-titulo" class="display text-xl sm:text-2xl text-ink leading-tight truncate">
                            Asistente de Súbelo
                        </h1>
                        @if ($falso)
                            <span class="pregunta-badge-prueba">Pruebas</span>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-muted truncate">{{ $rolEtiqueta }}</p>
                </div>
            </div>

            <div class="chat-head-acciones">
                <span class="chat-cupo max-sm:hidden">
                    @if ($restantes === 1)
                        1 uso hoy
                    @else
                        {{ $restantes }} usos hoy
                    @endif
                </span>

                @if ($mensajes !== [])
                    <button type="button" class="btn btn-secondary btn-sm" wire:click="limpiar"
                        wire:loading.attr="disabled" wire:target="preguntar,usarSugerencia"
                        title="Nueva charla">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        <span class="max-sm:hidden">Nueva charla</span>
                    </button>
                @endif

                <a href="{{ route('homepage') }}" class="btn btn-ghost btn-sm text-ink" title="Volver al inicio">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    <span class="max-sm:hidden">Volver al inicio</span>
                </a>
            </div>
        </header>

        {{-- Hilo de mensajes con scroll propio --}}
        <div class="chat-stream" x-ref="stream" role="log" aria-live="polite">
            @if ($mensajes === [])
                <div class="chat-empty" wire:loading.remove wire:target="preguntar,usarSugerencia">
                    <span class="chat-empty-avatar" aria-hidden="true">
                        <x-bot-avatar class="size-24" :cuerpo="true" data-bot-ojos x-bind:data-bot-estado="estadoBot" />
                    </span>
                    <div class="space-y-1.5 max-w-lg">
                        <h2 class="display text-2xl sm:text-3xl text-ink">¿En qué te puedo ayudar hoy?</h2>
                        <p class="text-sm sm:text-[0.9375rem] text-muted leading-relaxed">
                            Pregúntame cualquier duda sobre cómo funciona Súbelo o pídeme publicaciones del foro.
                            Tu conversación se sincroniza con el chat flotante.
                        </p>
                    </div>

                    <div class="chat-sugerencias">
                        @foreach ($sugerencias as $indice => $texto)
                            <button type="button" class="chat-sugerencia"
                                wire:click="usarSugerencia({{ $indice }})"
                                wire:loading.attr="disabled" wire:target="preguntar,usarSugerencia"
                                @disabled($parado)>
                                <span class="min-w-0 flex-1 text-left">{{ $texto }}</span>
                                <i class="fa-solid fa-arrow-right text-muted shrink-0" aria-hidden="true"></i>
                            </button>
                        @endforeach
                    </div>

                    <ul class="chat-garantias">
                        <li>
                            <i class="fa-solid fa-book-open" aria-hidden="true"></i>
                            Ayuda sobre Súbelo
                        </li>
                        <li>
                            <i class="fa-solid fa-link" aria-hidden="true"></i>
                            Citas verificadas del foro
                        </li>
                        <li>
                            <i class="fa-solid fa-ban" aria-hidden="true"></i>
                            Sin datos reales, no inventa
                        </li>
                    </ul>
                </div>
            @else
                <div class="chat-mensajes">
                    @foreach ($mensajes as $msg)
                        @if ($msg['autor'] === 'usuario')
                            <div class="chat-turno chat-turno-usuario" wire:key="{{ $msg['id'] }}">
                                <div class="chat-burbuja chat-burbuja-usuario">{{ $msg['texto'] }}</div>
                            </div>
                        @else
                            <div class="chat-turno chat-turno-bot" wire:key="{{ $msg['id'] }}">
                                <span class="chat-turno-avatar" aria-hidden="true">
                                    <x-bot-avatar class="size-7" />
                                </span>

                                <div @class(['chat-burbuja chat-burbuja-bot', 'chat-burbuja-vacia' => ! empty($msg['sinInformacion'])])>
                                    @if (! empty($msg['sinPublicaciones']))
                                        <div class="flex items-center gap-2 text-muted">
                                            <i class="fa-solid fa-compass" aria-hidden="true"></i>
                                            <h2 class="text-sm font-semibold text-ink">Sin publicaciones suficientes</h2>
                                        </div>
                                    @endif

                                    <p class="whitespace-pre-line text-[0.9375rem] leading-relaxed text-ink">{{ $msg['texto'] }}</p>

                                    @if (! empty($msg['enlace']))
                                        <div>
                                            <a href="{{ $msg['enlace']['url'] }}" class="bot-acceso">
                                                <span>{{ $msg['enlace']['label'] }}</span>
                                                <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                            </a>
                                        </div>
                                    @endif

                                    @if (! empty($msg['fuentes']))
                                        <div class="chat-fuentes">
                                            <h2 class="chat-fuentes-titulo">
                                                Fuentes del foro ({{ count($msg['fuentes']) }})
                                            </h2>
                                            <ul class="chat-fuentes-grid">
                                                @foreach ($msg['fuentes'] as $fuente)
                                                    <li wire:key="{{ $msg['id'] }}-fuente-{{ $fuente['post_id'] }}">
                                                        <a href="{{ $fuente['url'] }}" class="pregunta-fuente">
                                                            <div class="min-w-0 flex-1 space-y-0.5">
                                                                <p class="pregunta-fuente-titulo">{{ $fuente['title'] }}</p>
                                                                <p class="pregunta-fuente-meta">
                                                                    @if ($fuente['category'])
                                                                        <span class="capitalize font-medium text-ink">{{ $fuente['category'] }}</span>
                                                                        <span aria-hidden="true">·</span>
                                                                    @endif
                                                                    <span>{{ $fuente['kind'] }}</span>
                                                                    @if ($fuente['username'])
                                                                        <span aria-hidden="true">·</span>
                                                                        <span>{{ '@'.$fuente['username'] }}</span>
                                                                    @endif
                                                                    @if ($fuente['fecha'])
                                                                        <span aria-hidden="true">·</span>
                                                                        <span>{{ $fuente['fecha'] }}</span>
                                                                    @endif
                                                                </p>
                                                            </div>
                                                            <span class="pregunta-fuente-ir" aria-hidden="true">
                                                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                                            </span>
                                                        </a>
                                                    </li>
                                                @endforeach
                                            </ul>
                                        </div>
                                    @endif

                                    @if (! empty($msg['falsa']))
                                        <p class="text-xs text-muted">Respuesta simulada (modo pruebas)</p>
                                    @endif
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            {{-- Indicador de pensamiento mientras responde --}}
            <div wire:loading.flex wire:target="preguntar,usarSugerencia,reintentar" class="chat-turno chat-turno-bot">
                <span class="chat-turno-avatar" aria-hidden="true">
                    <x-bot-avatar class="size-7" estado="pensando" />
                </span>
                <div class="bot-pensando">
                    <span class="bot-puntos" aria-hidden="true">
                        <span></span><span></span><span></span>
                    </span>
                    <span class="text-sm text-muted">Consultando Súbelo…</span>
                </div>
            </div>

            {{-- Aviso de límite agotado, enfriamiento o error --}}
            @if ($aviso)
                <div @class(['notice', 'notice-warn' => $parado, 'notice-danger' => ! $parado]) wire:key="pregunta-aviso-{{ md5($aviso) }}">
                    <i class="fa-solid {{ $parado ? 'fa-hourglass-half' : 'fa-triangle-exclamation' }} mt-0.5 shrink-0" aria-hidden="true"></i>
                    <div class="min-w-0 space-y-2">
                        <p>{{ $aviso }}</p>
                        @if ($preguntaReintento && ! $parado)
                            <button type="button" class="btn btn-secondary btn-sm"
                                wire:click="reintentar"
                                wire:loading.attr="disabled" wire:target="preguntar,usarSugerencia,reintentar">
                                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                                Reintentar
                            </button>
                        @endif
                        @if ($parado)
                            <p class="text-sm">
                                Mientras tanto puedes <a href="{{ route('homepage') }}" class="underline font-medium">buscar directamente en el inicio</a>.
                            </p>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        {{-- Barra de escritura fija abajo --}}
        <form wire:submit="preguntar" class="chat-composer">
            <label for="preguntaForo" class="sr-only">Escribe tu pregunta para el asistente de Súbelo</label>
            <div class="chat-composer-caja">
                <textarea id="preguntaForo" wire:model="pregunta" rows="2" maxlength="{{ $maximo }}"
                    aria-describedby="preguntaPrivacidad"
                    class="chat-input"
                    placeholder="Escribe tu duda sobre Súbelo o pide publicaciones del foro…"
                    x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.preguntar(); }"
                    @disabled($parado)></textarea>
                <button type="submit" class="btn btn-primary chat-enviar"
                    wire:loading.attr="disabled" wire:target="preguntar,usarSugerencia,reintentar"
                    aria-label="Enviar pregunta" title="Enviar pregunta"
                    @disabled($parado)>
                    <span wire:loading.remove wire:target="preguntar,usarSugerencia,reintentar" class="inline-flex items-center gap-2">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        <span class="max-sm:hidden">Enviar</span>
                    </span>
                    <span wire:loading.inline-flex wire:target="preguntar,usarSugerencia,reintentar" class="items-center gap-2">
                        <i class="fa-solid fa-spinner fa-spin-pulse" aria-hidden="true"></i>
                    </span>
                </button>
            </div>
            <x-input-error for="pregunta" class="mt-1.5" />
            <p id="preguntaPrivacidad" class="chat-composer-pie">
                <span><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Respuestas basadas en Súbelo y sus publicaciones. No escribas datos personales.</span>
                <span class="sm:hidden">{{ $restantes === 1 ? '1 uso hoy' : $restantes.' usos hoy' }}</span>
                <span class="max-sm:hidden">Intro para enviar · Shift+Intro salto de línea</span>
            </p>
        </form>
    </div>
</section>
