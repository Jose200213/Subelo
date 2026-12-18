<div>
    @if ($activo)
        {{-- El x-data no puede llevar datos de PHP que cambien: al cambiar, Alpine lo reinicia y el panel se cierra --}}
        <div class="bot-root"
            x-data="{
                abierto: false,
                despegando: false,
                aterrizado: false,
                saludo: false,
                timerSaludo: null,
                estadoBot: $wire.aviso ? 'error' : 'reposo',
                mostrarSaludo() {
                    if (this.abierto || this.despegando) return;
                    this.saludo = true;
                    clearTimeout(this.timerSaludo);
                    this.timerSaludo = setTimeout(() => { this.saludo = false; }, 5200);
                },
                ocultarSaludo() {
                    this.saludo = false;
                    clearTimeout(this.timerSaludo);
                },
                abrir() {
                    if (this.abierto || this.despegando) return;
                    this.ocultarSaludo();
                    const reducido = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                    if (reducido) {
                        this.abierto = true;
                        this.$nextTick(() => this.$refs.entrada?.focus());
                        return;
                    }
                    this.despegando = true;
                    setTimeout(() => {
                        this.despegando = false;
                        this.abierto = true;
                        this.aterrizado = true;
                        this.estadoBot = 'hablando';
                    }, 160);
                    setTimeout(() => {
                        this.$refs.entrada?.focus();
                    }, 340);
                    setTimeout(() => {
                        this.aterrizado = false;
                        if (this.estadoBot === 'hablando') this.estadoBot = 'reposo';
                    }, 820);
                },
                cerrar(devolverFoco = false) {
                    const estabaAbierto = this.abierto;
                    this.abierto = false;
                    this.despegando = false;
                    this.aterrizado = false;
                    if (devolverFoco && estabaAbierto) {
                        this.$nextTick(() => this.$refs.fab?.focus());
                    }
                },
                bajarChat() {
                    this.$nextTick(() => {
                        if (this.$refs.hilo) {
                            this.$refs.hilo.scrollTop = this.$refs.hilo.scrollHeight;
                        }
                    });
                }
            }"
            x-on:keydown.escape.window="if (abierto) cerrar(true); else if (saludo) ocultarSaludo();"
            x-on:bot-nuevo-mensaje.window="bajarChat()"
            x-on:bot-saludo-mostrar.window="mostrarSaludo()"
            x-on:bot-saludo-ocultar.window="ocultarSaludo()"
            x-on:bot-cerrar-forzado.window="cerrar()"
            x-on:bot-toggle.window="abierto ? cerrar(true) : abrir()"
            x-on:bot-estado.window="estadoBot = $event.detail.estado"
            :class="{ 'is-open': abierto, 'is-launching': despegando, 'is-landed': aterrizado, 'is-saludo': saludo }">

            {{-- Globo de saludo (una sola vez por sesión, sin robar foco y cerrable) --}}
            <div class="bot-saludo" x-bind:role="saludo ? 'status' : null" x-bind:aria-hidden="(!saludo).toString()" aria-hidden="true">
                <button type="button" class="bot-saludo-texto" x-on:click="abrir()" x-bind:tabindex="saludo ? 0 : -1" tabindex="-1">
                    Hola, soy el asistente de Súbelo. Pregúntame lo que quieras.
                </button>
                <button type="button" class="bot-saludo-cerrar" x-on:click="ocultarSaludo()"
                    x-bind:tabindex="saludo ? 0 : -1" tabindex="-1"
                    aria-label="Cerrar saludo" title="Cerrar">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                </button>
            </div>

            {{-- Mascota flotante abajo a la derecha: busto completo sin círculo alrededor --}}
            <button type="button" class="bot-fab" x-ref="fab" x-on:click="abrir()"
                aria-haspopup="dialog" x-bind:aria-expanded="abierto.toString()" aria-expanded="false"
                aria-controls="bot-drawer" aria-label="Abrir el asistente de Súbelo" title="Preguntar al asistente">
                <span class="bot-fab-avatar" aria-hidden="true">
                    <x-bot-avatar class="w-full h-full" :cuerpo="true" data-bot-ojos
                        x-bind:data-bot-estado="saludo ? 'hablando' : 'reposo'" />
                </span>
            </button>

            {{-- Fondo suave solo en móvil (en escritorio la web queda libre y sin oscurecer) --}}
            <div class="bot-backdrop" x-on:click="cerrar()" aria-hidden="true"></div>

            {{-- Ventana flotante compacta abajo a la derecha (inert cerrado para que Tab no entre en controles invisibles) --}}
            <aside id="bot-drawer" class="bot-drawer" role="dialog" aria-modal="false"
                aria-labelledby="bot-drawer-titulo" x-bind:aria-hidden="(!abierto).toString()"
                x-bind:inert="!abierto" inert>
                <header class="bot-drawer-head">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="bot-head-avatar" aria-hidden="true">
                            <span class="bot-pum-aro"></span>
                            <x-bot-avatar class="size-9" data-bot-ojos x-bind:data-bot-estado="estadoBot" />
                        </span>
                        <div class="min-w-0">
                            <h2 id="bot-drawer-titulo" class="text-base font-bold text-ink leading-tight truncate">
                                Asistente de Súbelo
                            </h2>
                            <p class="text-xs text-muted truncate">
                                {{ $rolEtiqueta }}
                                @if ($falso)
                                    · pruebas
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        @if ($mensajes !== [])
                            <button type="button" class="icon-btn" wire:click="nuevaCharla"
                                wire:loading.attr="disabled" wire:target="preguntar,usarSugerencia"
                                aria-label="Empezar nueva conversación" title="Nueva charla">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            </button>
                        @endif
                        <button type="button" class="icon-btn" x-on:click="cerrar(true)"
                            aria-label="Cerrar el asistente" title="Cerrar (Esc)">
                            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                        </button>
                    </div>
                </header>

                {{-- Hilo de conversación --}}
                <div class="bot-hilo" x-ref="hilo" role="log" aria-live="polite">
                    @if ($mensajes === [])
                        <div class="bot-bienvenida">
                            <div class="bot-burbuja bot-burbuja-bot bot-stagger">
                                <p>
                                    ¡Hola! Soy el asistente de Súbelo. Pregúntame cualquier duda sobre la web o pídeme publicaciones del foro.
                                </p>
                            </div>

                            <div class="bot-sugerencias">
                                <p class="text-xs font-semibold uppercase tracking-wide text-muted px-1 bot-stagger">
                                    Ejemplos rápidos
                                </p>
                                @foreach ($sugerencias as $indice => $texto)
                                    <button type="button" class="bot-sugerencia bot-stagger"
                                        wire:click="usarSugerencia({{ $indice }})"
                                        wire:loading.attr="disabled" wire:target="preguntar,usarSugerencia"
                                        @disabled($parado)>
                                        <span class="min-w-0 flex-1 text-left">{{ $texto }}</span>
                                        <i class="fa-solid fa-arrow-right text-muted shrink-0" aria-hidden="true"></i>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="bot-mensajes">
                            @foreach ($mensajes as $msg)
                                @if ($msg['autor'] === 'usuario')
                                    <div class="bot-turno bot-turno-usuario" wire:key="{{ $msg['id'] }}">
                                        <div class="bot-burbuja bot-burbuja-usuario">{{ $msg['texto'] }}</div>
                                    </div>
                                @else
                                    <div class="bot-turno bot-turno-bot" wire:key="{{ $msg['id'] }}">
                                        <div @class(['bot-burbuja bot-burbuja-bot', 'bot-burbuja-vacia' => ! empty($msg['sinInformacion'])])>
                                            <p class="whitespace-pre-line">{{ $msg['texto'] }}</p>

                                            @if (! empty($msg['fuentes']))
                                                <div class="bot-fuentes">
                                                    <p class="bot-fuentes-titulo">Fuentes del foro</p>
                                                    <ul class="space-y-1.5">
                                                        @foreach ($msg['fuentes'] as $fuente)
                                                            <li wire:key="{{ $msg['id'] }}-f-{{ $fuente['post_id'] }}">
                                                                <a href="{{ $fuente['url'] }}" class="bot-fuente">
                                                                    <span class="min-w-0 flex-1">
                                                                        <span class="bot-fuente-titulo">{{ $fuente['title'] }}</span>
                                                                        <span class="bot-fuente-meta">
                                                                            @if ($fuente['category'])
                                                                                <span class="capitalize">{{ $fuente['category'] }}</span> ·
                                                                            @endif
                                                                            {{ $fuente['kind'] }}
                                                                            @if ($fuente['username'])
                                                                                · {{ '@'.$fuente['username'] }}
                                                                            @endif
                                                                        </span>
                                                                    </span>
                                                                    <i class="fa-solid fa-arrow-up-right-from-square text-xs text-muted shrink-0" aria-hidden="true"></i>
                                                                </a>
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                </div>
                                            @endif

                                            @if (! empty($msg['enlace']))
                                                <div class="pt-1">
                                                    <a href="{{ $msg['enlace']['url'] }}" class="bot-acceso">
                                                        <span>{{ $msg['enlace']['label'] }}</span>
                                                        <i class="fa-solid fa-arrow-right text-xs" aria-hidden="true"></i>
                                                    </a>
                                                </div>
                                            @endif

                                            @if (! empty($msg['falsa']))
                                                <p class="text-[0.6875rem] text-muted">Respuesta simulada (modo pruebas)</p>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    {{-- Indicador de pensamiento mientras responde --}}
                    <div wire:loading.flex wire:target="preguntar,usarSugerencia,reintentar" class="bot-pensando">
                        <span class="bot-puntos" aria-hidden="true">
                            <span></span><span></span><span></span>
                        </span>
                        <span class="text-sm text-muted">Consultando Súbelo…</span>
                    </div>

                    {{-- Avisos de límite o error --}}
                    @if ($aviso)
                        <div @class(['notice mt-3', 'notice-warn' => $parado, 'notice-danger' => ! $parado]) wire:key="bot-aviso-{{ md5($aviso) }}">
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
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Pie con caja de mensaje --}}
                <form wire:submit="preguntar" class="bot-composer">
                    <label for="botEntrada" class="sr-only">Escribe tu pregunta para el asistente de Súbelo</label>
                    <div class="bot-composer-fila">
                        <textarea id="botEntrada" x-ref="entrada" wire:model="pregunta" rows="2" maxlength="{{ $maximo }}"
                            class="bot-input"
                            placeholder="Escribe tu duda o pide posts…"
                            x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.preguntar(); }"
                            @disabled($parado)></textarea>
                        <button type="submit" class="btn bot-enviar"
                            wire:loading.attr="disabled" wire:target="preguntar,usarSugerencia,reintentar"
                            aria-label="Enviar pregunta" title="Enviar pregunta"
                            @disabled($parado)>
                            <i wire:loading.remove wire:target="preguntar,usarSugerencia,reintentar" class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                            <i wire:loading wire:target="preguntar,usarSugerencia,reintentar" class="fa-solid fa-spinner fa-spin-pulse" aria-hidden="true"></i>
                        </button>
                    </div>
                    <x-input-error for="pregunta" class="mt-1" />
                    <div class="bot-composer-pie">
                        <span>
                            @if ($restantes === 1)
                                1 uso hoy
                            @else
                                {{ $restantes }} usos hoy
                            @endif
                        </span>
                        <span>No escribas datos personales · <a href="{{ route('pregunta.index') }}" class="underline">Vista completa</a></span>
                    </div>
                </form>
            </aside>
        </div>
    @endif
</div>
