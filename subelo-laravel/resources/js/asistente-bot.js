/* Comportamiento vivo de «Míster Súbelo» (cargado con import() solo si existe [data-bot-avatar]):
   - Ojos que miran hacia el cursor (solo puntero fino, rAF bajo demanda, 0 trabajo en reposo).
   - Micro-gestos discretos en reposo (saludo breve con la mano o ladeado curioso de gorra/silbato cada ~10 s).
   - Pausa todas las animaciones decorativas con visibilitychange o prefers-reduced-motion.
   - Globo de saludo único por sesión (sessionStorage), omitido en /mapa y nunca roba foco.
   - Estados reactivos (pensando → hablando → contento → reposo / error) conectados al ciclo de Livewire. */

const CLAVE_SALUDO = 'subelo_bot_saludado';
const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const punteroFino = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;

let iniciado = false;

export function iniciarBotAvatar() {
    if (iniciado) {
        return;
    }
    iniciado = true;

    const root = document.documentElement;
    const enMapa = () => Boolean(document.querySelector('[data-mapa]'));

    // ── 1. Pausar animaciones decorativas cuando la pestaña no es visible ────
    const sincronizarVisibilidad = () => {
        root.toggleAttribute('data-bot-pausado', document.hidden);
    };
    document.addEventListener('visibilitychange', sincronizarVisibilidad);
    sincronizarVisibilidad();

    // ── 2. Ojos que siguen suavemente al cursor (solo puntero fino, sin layout) ─
    let punteroX = 0;
    let punteroY = 0;
    let rafOjos = 0;
    const estadoOjos = new WeakMap();

    const moverOjos = () => {
        rafOjos = 0;
        if (document.hidden || reduceMotion() || !punteroFino()) {
            return;
        }

        const avatares = document.querySelectorAll('[data-bot-avatar][data-bot-ojos]');
        let quedaMovimiento = false;

        avatares.forEach((svg) => {
            const pupilas = svg.querySelector('.bot-pupilas');
            if (!pupilas) {
                return;
            }
            const estado = svg.getAttribute('data-bot-estado') || 'reposo';
            if (estado === 'pensando' || estado === 'contento' || estado === 'error') {
                pupilas.style.transform = '';
                return;
            }

            const rect = svg.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) {
                return;
            }

            const cx = rect.left + rect.width / 2;
            const cy = rect.top + rect.height * 0.42;
            const dx = punteroX - cx;
            const dy = punteroY - cy;
            const dist = Math.hypot(dx, dy) || 1;
            const fuerza = Math.min(1, dist / 280);
            const objX = (dx / dist) * 2.3 * fuerza;
            const objY = (dy / dist) * 1.45 * fuerza;

            const cur = estadoOjos.get(pupilas) || { x: 0, y: 0 };
            cur.x += (objX - cur.x) * 0.22;
            cur.y += (objY - cur.y) * 0.22;
            estadoOjos.set(pupilas, cur);

            pupilas.style.transform = `translate3d(${cur.x.toFixed(2)}px, ${cur.y.toFixed(2)}px, 0)`;

            if (Math.abs(objX - cur.x) > 0.04 || Math.abs(objY - cur.y) > 0.04) {
                quedaMovimiento = true;
            }
        });

        if (quedaMovimiento) {
            rafOjos = requestAnimationFrame(moverOjos);
        }
    };

    const pedirOjos = () => {
        if (!rafOjos && !document.hidden && !reduceMotion() && punteroFino()) {
            rafOjos = requestAnimationFrame(moverOjos);
        }
    };

    window.addEventListener(
        'pointermove',
        (event) => {
            if (event.pointerType !== 'mouse') {
                return;
            }
            punteroX = event.clientX;
            punteroY = event.clientY;
            pedirOjos();
        },
        { passive: true },
    );

    document.addEventListener('pointerleave', () => {
        document.querySelectorAll('[data-bot-avatar][data-bot-ojos] .bot-pupilas').forEach((p) => {
            p.style.transform = '';
            estadoOjos.delete(p);
        });
    });

    // ── 3. Micro-gestos espontáneos en reposo («hace cositas» sin molestar) ──
    const gestos = ['is-gesto-saludo', 'is-gesto-curioso'];
    let indiceGesto = 0;

    const lanzarGestoEspontaneo = () => {
        if (document.hidden || reduceMotion()) {
            return;
        }
        const fab = document.querySelector('.bot-root:not(.is-open):not(.is-saludo) .bot-fab');
        if (!fab) {
            return;
        }
        const clase = gestos[indiceGesto % gestos.length];
        indiceGesto += 1;
        fab.classList.add(clase);
        window.setTimeout(() => fab.classList.remove(clase), 1150);
    };

    if (!reduceMotion()) {
        window.setInterval(lanzarGestoEspontaneo, 10500);
    }

    // ── 4. Globo de saludo una sola vez por sesión (nunca en /mapa) ──────────
    const yaSaludo = () => {
        try {
            return sessionStorage.getItem(CLAVE_SALUDO) === '1';
        } catch {
            return true;
        }
    };

    const marcarSaludado = () => {
        try {
            sessionStorage.setItem(CLAVE_SALUDO, '1');
        } catch {
            // Modo privado sin almacenamiento: se omite sin fallo
        }
    };

    const hayObstaculoParaSaludo = () => {
        if (document.hidden || reduceMotion() || enMapa()) {
            return true;
        }
        const activo = document.activeElement;
        if (activo && activo.matches('input, textarea, select, [contenteditable="true"]')) {
            return true;
        }
        const dialogos = document.querySelectorAll('[role="dialog"]:not(#bot-drawer)');
        for (const d of dialogos) {
            if (d.offsetParent !== null) {
                return true;
            }
        }
        const botRoot = document.querySelector('.bot-root');
        if (!botRoot || botRoot.classList.contains('is-open')) {
            return true;
        }
        return false;
    };

    if (document.querySelector('.bot-root') && !enMapa() && !yaSaludo() && !reduceMotion()) {
        window.setTimeout(() => {
            if (hayObstaculoParaSaludo()) {
                return;
            }
            marcarSaludado();
            window.dispatchEvent(new CustomEvent('bot-saludo-mostrar'));
        }, 750);
    }

    // Si el usuario enfoca un campo mientras está el saludo, se cierra en silencio
    document.addEventListener(
        'focusin',
        (event) => {
            if (event.target?.matches?.('input, textarea, select')) {
                window.dispatchEvent(new CustomEvent('bot-saludo-ocultar'));
            }
        },
        { passive: true },
    );

    // En /mapa: si el usuario abre una provincia o «Ver lista», cierra el chat flotante si estaba abierto
    if (enMapa()) {
        const mapaEl = document.querySelector('.mapa');
        const hojaEl = document.getElementById('hoja');
        const cerrarSiSeTapa = () => {
            if (hojaEl?.classList.contains('is-abierta') || mapaEl?.classList.contains('con-lista')) {
                window.dispatchEvent(new CustomEvent('bot-cerrar-forzado'));
            }
        };
        if (hojaEl) {
            new MutationObserver(cerrarSiSeTapa).observe(hojaEl, { attributes: true, attributeFilter: ['class'] });
        }
        if (mapaEl) {
            new MutationObserver(cerrarSiSeTapa).observe(mapaEl, { attributes: true, attributeFilter: ['class'] });
        }
    }

    // ── 5. Estados reactivos sincronizados con Livewire (pensando/hablando/contento/error) ─
    let timerHabla = null;
    let timerContento = null;
    const emitirEstado = (estado) => window.dispatchEvent(new CustomEvent('bot-estado', { detail: { estado } }));
    const limpiarTimers = () => {
        clearTimeout(timerHabla);
        clearTimeout(timerContento);
    };

    const conectarLivewire = () => {
        if (!window.Livewire?.hook) {
            return;
        }
        window.Livewire.hook('commit', ({ component, commit, succeed, fail }) => {
            const nombre = component?.name;
            if (nombre !== 'asistente-flotante' && nombre !== 'pregunta-foro') {
                return;
            }
            const metodos = (commit?.calls || []).map((c) => c.method);
            const consultando = metodos.some((m) => m === 'preguntar' || m === 'usarSugerencia' || m === 'reintentar');
            if (!consultando) {
                return;
            }

            limpiarTimers();
            emitirEstado('pensando');

            succeed(({ snapshot }) => {
                let tieneAviso = false;
                try {
                    const parsed = typeof snapshot === 'string' ? JSON.parse(snapshot) : snapshot;
                    tieneAviso = Boolean(parsed?.data?.aviso);
                } catch {
                    tieneAviso = false;
                }

                limpiarTimers();
                if (tieneAviso) {
                    emitirEstado('error');
                    timerContento = setTimeout(() => emitirEstado('reposo'), 2800);
                    return;
                }

                emitirEstado('hablando');
                timerHabla = setTimeout(() => {
                    emitirEstado('contento');
                    timerContento = setTimeout(() => emitirEstado('reposo'), 1600);
                }, 1150);
            });

            fail(() => {
                limpiarTimers();
                emitirEstado('error');
                timerContento = setTimeout(() => emitirEstado('reposo'), 2800);
            });
        });
    };

    if (window.Livewire) {
        conectarLivewire();
    } else {
        document.addEventListener('livewire:init', conectarLivewire, { once: true });
    }
}
