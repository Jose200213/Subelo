@props([
    'class' => 'size-9',
    'estado' => 'reposo',
    'cuerpo' => false,
])

{{-- Mascota oficial del asistente de Súbelo («Míster Súbelo»):
     Robot-entrenador deportivo plano, con gorra de visera, auriculares de banda, visor expresivo,
     camiseta con «S!» y silbato al cuello. Sin IDs internos, sin degradados ni brillos neón.
     Estados en data-bot-estado: reposo | pensando | hablando | contento | error. --}}
<svg {{ $attributes->merge(['class' => 'bot-svg '.$class]) }}
    data-bot-avatar
    data-bot-estado="{{ $estado }}"
    viewBox="{{ $cuerpo ? '0 0 88 92' : '4 2 80 58' }}"
    fill="none"
    aria-hidden="true">

    @if ($cuerpo)
        {{-- Sombra suave en la base: el personaje flota libre, sin círculo alrededor --}}
        <ellipse class="bot-sombra" cx="44" cy="87.2" rx="22" ry="3.6" fill="var(--bot-shadow)" />
    @endif

    <g class="bot-personaje">
        @if ($cuerpo)
            {{-- Cuello articulado --}}
            <rect x="37" y="52" width="14" height="7" rx="3" fill="var(--bot-stroke)" />

            {{-- Brazo izquierdo deportivo en reposo --}}
            <g class="bot-brazo-izq">
                <rect x="15.5" y="60" width="8.5" height="17" rx="4.25"
                    fill="var(--bot-shell)" stroke="var(--bot-stroke)" stroke-width="2.2" />
                <rect x="16.6" y="63.5" width="6.3" height="3.2" rx="1.2" fill="var(--brand)" />
            </g>

            {{-- Brazo derecho: saluda al presentarse, al pasar el ratón y al estar contento --}}
            <g class="bot-brazo-saludo">
                <rect x="64" y="54.5" width="8.5" height="17.5" rx="4.25"
                    fill="var(--bot-shell)" stroke="var(--bot-stroke)" stroke-width="2.2" />
                <rect x="65.1" y="64" width="6.3" height="3.2" rx="1.2" fill="var(--brand)" />
                <circle cx="68.25" cy="54.5" r="3.4"
                    fill="var(--brand)" stroke="var(--bot-stroke)" stroke-width="2" />
            </g>

            {{-- Camiseta deportiva de Súbelo --}}
            <path d="M23.5 64 C23.5 59.2 27.6 56.5 33 56.5 H55 C60.4 56.5 64.5 59.2 64.5 64 V77.5 C64.5 80.8 61.8 83 58.5 83 H29.5 C26.2 83 23.5 80.8 23.5 77.5 Z"
                fill="var(--brand)" stroke="var(--bot-stroke)" stroke-width="2.4" stroke-linejoin="round" />

            {{-- Cuello en V y franja lateral blanca --}}
            <path d="M35.5 57.2 L44 63.5 L52.5 57.2" stroke="var(--on-brand)" stroke-width="2.2"
                stroke-linecap="round" stroke-linejoin="round" />
            <path d="M25.5 63.5 V78.5 M62.5 63.5 V78.5" stroke="var(--on-brand)" stroke-width="1.6"
                stroke-linecap="round" opacity="0.55" />

            {{-- Emblema «S!» de Súbelo en el pecho (trazo vectorial puro, sin depender de fuentes) --}}
            <g stroke="var(--on-brand)" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M42.8 69.2 C42.8 67.6 38.2 67.6 38.2 69.5 C38.2 71.2 43 71.4 43 73.4 C43 75.3 38 75.3 38 73.6" />
                <path d="M46.6 68 V72.4" />
                <circle cx="46.6" cy="74.6" r="0.9" fill="var(--on-brand)" stroke="none" />
            </g>

            {{-- Silbato de entrenador colgado al cuello --}}
            <g class="bot-silbato">
                <path d="M38.5 57.2 L51.5 68.5 L49.5 57.2" stroke="var(--bot-stroke)" stroke-width="1.6"
                    stroke-linecap="round" stroke-linejoin="round" />
                <path d="M49.5 68.5 H57.2 C58.6 68.5 59.5 69.5 59.5 70.8 C59.5 72.3 58.3 73.5 56.8 73.5 H52.4 C50.3 73.5 48.8 72 48.8 70.2 C48.8 69.2 49.1 68.5 49.5 68.5 Z"
                    fill="var(--bot-shell)" stroke="var(--bot-stroke)" stroke-width="1.7" stroke-linejoin="round" />
                <circle cx="52.2" cy="70.8" r="1.2" fill="var(--brand)" />
            </g>
        @endif

        {{-- Cabeza completa: auriculares de entrenador, gorra con visera y visor expresivo --}}
        <g class="bot-cabeza">
            {{-- Auriculares laterales de míster + micrófono curvo discreto --}}
            <rect x="11.5" y="30" width="7" height="15" rx="3.5"
                fill="var(--brand)" stroke="var(--bot-stroke)" stroke-width="2.2" />
            <rect x="69.5" y="30" width="7" height="15" rx="3.5"
                fill="var(--brand)" stroke="var(--bot-stroke)" stroke-width="2.2" />
            <path d="M15 44.5 Q18 52.5 28 53" stroke="var(--bot-stroke)" stroke-width="2" stroke-linecap="round" />
            <circle cx="29" cy="53" r="2.2" fill="var(--brand)" stroke="var(--bot-stroke)" stroke-width="1.5" />

            {{-- Casco/cabeza redondeada --}}
            <rect x="18" y="18.5" width="52" height="36.5" rx="15"
                fill="var(--bot-shell)" stroke="var(--bot-stroke)" stroke-width="2.4" />

            {{-- Gorra deportiva de Súbelo con visera ladeada y botón superior --}}
            <g class="bot-gorra">
                {{-- Botón/antena deportiva en la coronilla --}}
                <path class="bot-antena" d="M44 6.5 V11.5" stroke="var(--bot-stroke)" stroke-width="2.4" stroke-linecap="round" />
                <circle class="bot-antena" cx="44" cy="6" r="3" fill="var(--brand)" stroke="var(--bot-stroke)" stroke-width="1.8" />

                {{-- Copa de la gorra --}}
                <path d="M18.2 26 C19.2 14 29 9.8 44 9.8 C59 9.8 68.8 14 69.8 26 Z"
                    fill="var(--brand)" stroke="var(--bot-stroke)" stroke-width="2.4" stroke-linejoin="round" />
                {{-- Franja deportiva frontal de la gorra --}}
                <path d="M23.5 22.4 H64.5" stroke="var(--on-brand)" stroke-width="2" stroke-linecap="round" opacity="0.88" />
                <rect x="38.5" y="14.5" width="11" height="4.2" rx="2.1" fill="var(--on-brand)" opacity="0.92" />

                {{-- Visera ladeada hacia la derecha (silueta asimétrica con carácter) --}}
                <path d="M51 22.8 C62.5 21.8 74.5 23.2 79 26.8 C73.5 28.8 61 28 47.5 26.6 Z"
                    fill="var(--bot-brim)" stroke="var(--bot-stroke)" stroke-width="2.2" stroke-linejoin="round" />
            </g>

            {{-- Visor oscuro interior --}}
            <rect x="23.5" y="28.5" width="41" height="21.5" rx="9.8" fill="var(--bot-visor)" />
            {{-- Reflejo plano mínimo en el cristal del visor --}}
            <path d="M28.5 31.4 H35.5" stroke="#ffffff" stroke-width="1.4" stroke-linecap="round" opacity="0.16" />

            {{-- Ojos normales (parpadean y siguen el cursor con puntero fino) --}}
            <g class="bot-ojos-normal">
                <g class="bot-parpadeo">
                    <g class="bot-pupilas">
                        <rect x="31.4" y="33.2" width="7.4" height="8.4" rx="3.7" fill="var(--bot-eye)" />
                        <circle cx="36.4" cy="35.6" r="1.45" fill="#ffffff" opacity="0.92" />
                        <rect x="49.2" y="33.2" width="7.4" height="8.4" rx="3.7" fill="var(--bot-eye)" />
                        <circle cx="54.2" cy="35.6" r="1.45" fill="#ffffff" opacity="0.92" />
                    </g>
                </g>
            </g>

            {{-- Ojos contentos en arco (^ ^) --}}
            <g class="bot-ojos-contento">
                <path d="M31 38.6 C32.3 34.4 37.9 34.4 39.2 38.6" stroke="var(--bot-eye)" stroke-width="3" stroke-linecap="round" />
                <path d="M48.8 38.6 C50.1 34.4 55.7 34.4 57 38.6" stroke="var(--bot-eye)" stroke-width="3" stroke-linecap="round" />
            </g>

            {{-- Ojos neutros cuando hay un aviso o error --}}
            <g class="bot-ojos-error">
                <path d="M31.6 37.5 H38.6" stroke="var(--bot-eye-muted)" stroke-width="2.8" stroke-linecap="round" />
                <path d="M49.4 37.5 H56.4" stroke="var(--bot-eye-muted)" stroke-width="2.8" stroke-linecap="round" />
            </g>

            {{-- Bocas expresivas por estado --}}
            <path class="bot-boca bot-boca-reposo" d="M39.5 44.2 Q44 47.6 48.5 44.2"
                stroke="var(--bot-eye)" stroke-width="2.3" stroke-linecap="round" />
            <rect class="bot-boca bot-boca-hablando" x="39.5" y="42.7" width="9" height="4.2" rx="2.1"
                fill="var(--bot-eye)" />
            <rect class="bot-boca bot-boca-pensando" x="41.4" y="44.2" width="6.2" height="2.4" rx="1.2"
                fill="var(--bot-eye)" opacity="0.92" />
            <path class="bot-boca bot-boca-contento" d="M38 43.2 Q44 48.8 50 43.2 Z"
                fill="var(--bot-eye)" />
            <path class="bot-boca bot-boca-error" d="M40 45.2 H48"
                stroke="var(--bot-eye-muted)" stroke-width="2.2" stroke-linecap="round" />

            {{-- Chispas planas de celebración en estado contento --}}
            <g class="bot-chispas" stroke="var(--brand)" stroke-width="2.2" stroke-linecap="round">
                <path d="M13 18 L9.5 14.5 M16 14 L14.5 10.5" />
                <path d="M75 18 L78.5 14.5 M72 14 L73.5 10.5" />
            </g>

            {{-- Tres puntitos flotantes mientras piensa --}}
            <g class="bot-pensar-dots" fill="var(--brand)">
                <circle cx="72" cy="14" r="2.1" />
                <circle cx="78" cy="11" r="2.4" />
                <circle cx="84" cy="14" r="2.1" />
            </g>
        </g>
    </g>
</svg>
