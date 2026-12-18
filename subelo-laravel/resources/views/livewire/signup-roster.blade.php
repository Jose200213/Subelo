@php
    $libres = max(0, $slots - $count);
@endphp

{{-- «Convocatoria» de un post «Faltan jugadores»: una plaza por hueco, con el avatar de quien se
     apunta, y el botón para apuntarse o bajarse. Al cambiar, el componente emite `signup-changed`
     y sale un aviso (toast). --}}
<section class="lineup" aria-labelledby="convocatoria-titulo"
    x-data
    x-on:signup-changed="$event.detail.played
        ? toast('El partido ya se jugó: no se admiten más apuntados.', { style: 'warning' })
        : $event.detail.rejected
        ? toast('Se acaba de llenar: ya no quedan plazas.', { style: 'warning' })
        : toast($event.detail.joined ? '¡Apuntado! El autor ya lo sabe.' : 'Te has bajado de la convocatoria.', { style: $event.detail.joined ? 'success' : 'info' })">
    <div class="lineup-head">
        <h2 id="convocatoria-titulo" class="display text-2xl text-ink">Convocatoria</h2>

        <p class="lineup-status" aria-live="polite">
            @if ($played)
                <span class="match-played"><i class="fa-solid fa-flag-checkered" aria-hidden="true"></i> Ya jugado</span>
                <span class="text-muted">· {{ $count }}/{{ $slots }}</span>
            @elseif ($full)
                <span class="lineup-full"><i class="fa-solid fa-people-group" aria-hidden="true"></i> Equipo completo</span>
            @else
                <span><span class="score text-ink">{{ $count }}</span><span class="text-muted">/{{ $slots }}</span></span>
                <span class="text-muted">· {{ $libres === 1 ? 'Falta 1' : "Faltan {$libres}" }}</span>
            @endif
        </p>
    </div>

    {{-- Cuándo y dónde (solo las convocatorias con fecha; las antiguas no la tienen) --}}
    @if ($partido)
        <div class="match-info">
            <time class="match-day" datetime="{{ $partido->toIso8601String() }}" aria-hidden="true">
                <span class="match-day-month">{{ rtrim($partido->locale('es')->isoFormat('MMM'), '.') }}</span>
                <span class="match-day-number score">{{ $partido->day }}</span>
            </time>
            <div class="match-when">
                <p class="match-when-date">
                    <time datetime="{{ $partido->toIso8601String() }}">
                        {{ Illuminate\Support\Str::ucfirst($partido->locale('es')->isoFormat('dddd D [de] MMMM')) }}
                        · <span class="score">{{ $partido->format('H:i') }}</span>
                    </time>
                </p>
                @if ($location)
                    <p class="match-place">
                        <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                        <span><span class="sr-only">Lugar: </span>{{ $location }}</span>
                    </p>
                @endif
            </div>
            @unless ($played)
                {{-- Menú accesible de calendario (Google Calendar o descarga .ics) --}}
                <div class="relative shrink-0"
                    x-data="{
                        open: false,
                        items() { return Array.from(this.$refs.menu?.querySelectorAll('[role=menuitem]') ?? []); },
                        focusItem(index) {
                            const list = this.items();
                            if (! list.length) return;
                            list[(index + list.length) % list.length]?.focus();
                        },
                        move(step) {
                            const list = this.items();
                            const current = list.indexOf(document.activeElement);
                            this.focusItem(current === -1 ? (step > 0 ? 0 : -1) : current + step);
                        },
                        openMenu(index = null) {
                            this.open = true;
                            if (index !== null) this.$nextTick(() => this.focusItem(index));
                        },
                        closeMenu(restoreFocus = false) {
                            if (! this.open) return;
                            this.open = false;
                            if (restoreFocus) this.$nextTick(() => this.$refs.trigger?.focus());
                        },
                    }"
                    x-on:click.outside="closeMenu(false)"
                    x-on:keydown.escape.window="if (open) { $event.stopPropagation(); closeMenu(true); }"
                    x-on:focusout="if (open && ! $el.contains($event.relatedTarget)) open = false">
                    <button type="button" x-ref="trigger" class="btn btn-secondary btn-sm"
                        aria-haspopup="menu" aria-expanded="false" x-bind:aria-expanded="open.toString()"
                        aria-controls="calendario-menu-{{ $postId }}"
                        x-on:click="open ? closeMenu(false) : openMenu()"
                        x-on:keydown.arrow-down.prevent="openMenu(0)"
                        x-on:keydown.arrow-up.prevent="openMenu(-1)">
                        <i class="fa-regular fa-calendar-plus" aria-hidden="true"></i>
                        <span>Añadir al calendario</span>
                        <i class="fa-solid fa-chevron-down text-xs opacity-70" aria-hidden="true"></i>
                    </button>

                    <div id="calendario-menu-{{ $postId }}" x-ref="menu" x-show="open" x-cloak
                        role="menu" aria-label="Añadir al calendario" class="kind-menu"
                        x-on:keydown.arrow-down.prevent="move(1)"
                        x-on:keydown.arrow-up.prevent="move(-1)"
                        x-on:keydown.home.prevent="focusItem(0)"
                        x-on:keydown.end.prevent="focusItem(-1)">
                        <a href="{{ $googleCalendarUrl }}" target="_blank" rel="noopener noreferrer"
                            role="menuitem" class="kind-menu-item no-underline"
                            x-on:click="closeMenu(false)">
                            <span class="kind-menu-icon" aria-hidden="true">
                                <i class="fa-brands fa-google"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="kind-menu-title">Google Calendar</span>
                                <span class="kind-menu-desc">Abre el evento en el navegador</span>
                            </span>
                        </a>

                        <a href="{{ route('post.calendar', $postId) }}" download
                            role="menuitem" class="kind-menu-item no-underline"
                            x-on:click="closeMenu(false)">
                            <span class="kind-menu-icon" aria-hidden="true">
                                <i class="fa-solid fa-download"></i>
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="kind-menu-title">Apple, Outlook y otros</span>
                                <span class="kind-menu-desc">Descarga el archivo .ics</span>
                            </span>
                        </a>
                    </div>
                </div>
            @endunless
        </div>
    @endif

    <ol class="lineup-slots" aria-label="Plazas: {{ $count }} de {{ $slots }} ocupadas">
        @foreach ($jugadores as $jugador)
            <li class="lineup-slot is-filled" wire:key="plaza-{{ $jugador->id }}">
                <a href="{{ route('users.show', $jugador->username) }}" class="lineup-player" title="{{ $jugador->username }}">
                    <x-avatar :user="$jugador" size="size-11" />
                    <span class="lineup-name">{{ $jugador->username }}</span>
                </a>
            </li>
        @endforeach

        @for ($i = 0; $i < $libres; $i++)
            <li class="lineup-slot is-empty" wire:key="libre-{{ $i }}">
                <span class="lineup-hole" aria-hidden="true">{{ $count + $i + 1 }}</span>
                <span class="lineup-name">Libre</span>
            </li>
        @endfor
    </ol>

    <div class="lineup-actions">
        @auth
            @if ($isAuthor || $joined)
                <a href="{{ route('messages.signup', $postId) }}" class="btn btn-secondary shrink-0">
                    <i class="fa-solid fa-comments" aria-hidden="true"></i>
                    Chat del equipo
                </a>
            @endif

            @if ($isAuthor && $played)
                <p class="text-sm text-muted">El partido ya se jugó. ¿Qué tal fue? Cuéntalo en una crónica.</p>
            @elseif ($isAuthor)
                <p class="text-sm text-muted">Es tu convocatoria: te avisamos cuando alguien se apunte y cuando esté completa.</p>
            @elseif ($joined)
                <button type="button" class="btn btn-secondary" wire:click="leave" wire:loading.attr="disabled">
                    <i class="fa-solid fa-user-minus" aria-hidden="true"></i>
                    Me bajo
                </button>
                <p class="text-sm text-muted">{{ $played ? 'Estuviste convocado para este partido.' : 'Estás dentro. Si al final no puedes, bájate para dejar la plaza libre.' }}</p>
            @elseif ($played)
                <button type="button" class="btn btn-secondary" disabled>
                    <i class="fa-solid fa-flag-checkered" aria-hidden="true"></i>
                    Ya jugado
                </button>
                <p class="text-sm text-muted">El partido ya se jugó: no se admiten más apuntados.</p>
            @elseif ($full)
                <button type="button" class="btn btn-secondary" disabled>
                    <i class="fa-solid fa-people-group" aria-hidden="true"></i>
                    Equipo completo
                </button>
            @elsecan('create', [App\Models\PostSignup::class, $post])
                <button type="button" class="btn btn-primary" wire:click="join" wire:loading.attr="disabled">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    ¡Me apunto!
                </button>
            @else
                {{-- Suspendido: el servidor también lo impide --}}
                <button type="button" class="btn btn-primary" disabled title="Tu cuenta está suspendida">
                    <i class="fa-solid fa-user-plus" aria-hidden="true"></i>
                    ¡Me apunto!
                </button>
                <p class="text-sm text-muted">No puedes apuntarte mientras tu cuenta esté suspendida.</p>
            @endif
        @else
            @if ($played)
                <p class="text-sm text-muted">El partido ya se jugó: no se admiten más apuntados.</p>
            @elseif (! $full)
                <a href="{{ route('login') }}" class="btn btn-primary">
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    Inicia sesión para apuntarte
                </a>
            @endif
        @endauth
    </div>
</section>
