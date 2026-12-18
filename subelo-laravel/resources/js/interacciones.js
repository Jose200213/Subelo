// Microinteracciones: el voto, guardar, los avisos flotantes, las cifras que cuentan
// y copiar el enlace. Todo es ligero (Web Animations API y Alpine, que ya trae Livewire)
// y nada se mueve con `prefers-reduced-motion`.

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const EASE_OUT = 'cubic-bezier(0.23, 1, 0.32, 1)';
// Muelle corto (el mismo de --ease-spring en app.css)
const SPRING =
    'linear(0, 0.009, 0.035 2.1%, 0.141 4.4%, 0.723 12.9%, 0.938 16.7%, 1.017, 1.077, 1.121 24%, 1.149 26.1%, 1.159, 1.163, 1.161 30.4%, 1.154 31.5%, 1.129 34.2%, 1.051 40.9%, 1.017 44.1%, 0.991, 0.977 51%, 0.974 53.8%, 0.975 57.1%, 0.997 69.8%, 1.003 76.9%, 1.004 83.8%, 1)';

// Anima con el muelle y, si el navegador no entiende linear(), con la curva de siempre
function animate(element, keyframes, options) {
    if (!element) {
        return;
    }
    try {
        element.animate(keyframes, { ...options, easing: options.easing ?? SPRING });
    } catch (e) {
        element.animate(keyframes, { ...options, easing: EASE_OUT });
    }
}

// Reinicia una animación CSS de una sola vez (quita la clase, fuerza el recálculo y la pone)
function replay(element, className) {
    if (!element) {
        return;
    }
    element.classList.remove(className);
    void element.offsetWidth;
    element.classList.add(className);
    element.addEventListener('animationend', () => element.classList.remove(className), { once: true });
}

// ── El voto sube ────────────────────────────────────────────────────────────
// VoteButton emite `vote-changed` al votar o quitar el voto: la cifra entra rodando
// desde abajo (sube) o desde arriba (baja); al votar, el marcador da un salto con
// rebote, la flecha brinca y sale una onda menta.
window.bumpScore = (wrapper, up) => {
    if (reduceMotion()) {
        return;
    }

    const board = wrapper.querySelector('.scoreboard');
    const count = wrapper.querySelector('.scoreboard-count');
    const arrow = wrapper.querySelector('.scoreboard-arrow');

    count?.animate(
        [
            { transform: `translateY(${up ? '80%' : '-80%'})`, opacity: 0, filter: 'blur(2px)' },
            { transform: 'translateY(0)', opacity: 1, filter: 'blur(0)' },
        ],
        { duration: 260, easing: EASE_OUT },
    );

    if (up) {
        animate(board, [{ transform: 'scale(0.9)' }, { transform: 'scale(1)' }], { duration: 480 });
        arrow?.animate(
            [{ transform: 'translateY(0)' }, { transform: 'translateY(-6px)' }, { transform: 'translateY(0)' }],
            { duration: 340, easing: EASE_OUT },
        );
        replay(board, 'is-bursting');
        floatPlusOne(board);
    }
};

// «+1» que sube y se desvanece sobre el marcador al votar (transform y opacity, 400 ms)
const floatPlusOne = (board) => {
    if (!board) {
        return;
    }
    const plus = document.createElement('span');
    plus.className = 'vote-plus';
    plus.textContent = '+1';
    plus.setAttribute('aria-hidden', 'true');
    board.appendChild(plus);
    plus.animate(
        [
            { transform: 'translate(-50%, 0) scale(0.9)', opacity: 0 },
            { transform: 'translate(-50%, -10px) scale(1)', opacity: 1, offset: 0.3 },
            { transform: 'translate(-50%, -22px) scale(1)', opacity: 0 },
        ],
        { duration: 400, easing: EASE_OUT },
    ).onfinish = () => plus.remove();
};

// ── Guardar ─────────────────────────────────────────────────────────────────
// BookmarkButton emite `bookmark-changed`: el marcapáginas cae con un rebote y un
// aviso lo confirma (con enlace a Guardados, que es donde va a estar).
window.bookmarkChanged = (wrapper, saved) => {
    if (saved) {
        replay(wrapper.querySelector('.bookmark-btn'), 'is-popping');
    }

    window.toast(saved ? 'Guardado en tu banquillo.' : 'Quitado de guardados.', {
        style: saved ? 'success' : 'info',
        href: saved ? wrapper.dataset.savedUrl : null,
        label: 'Ver guardados',
    });
};

// FollowButton emite `follow-changed`: un aviso lo confirma y, al seguir, enlaza a la
// pestaña Siguiendo del Inicio (donde salen sus crónicas).
window.followChanged = (wrapper, following, username) => {
    window.toast(following ? `Ahora sigues a ${username}.` : `Has dejado de seguir a ${username}.`, {
        style: following ? 'success' : 'info',
        href: following ? wrapper.dataset.feedUrl : null,
        label: 'Ver Siguiendo',
    });
};

// ── Confeti ligero (subida de nivel) ────────────────────────────────────────
// Unas decenas de papelitos que salen de la tarjeta y caen girando. Solo transform y opacity
// (Web Animations API), como mucho 1,1 s (excepción decorativa y de una vez, como el campo que
// se traza) y se borran solos. Con movimiento reducido no se lanza: queda solo la tarjeta.
const CONFETI_COLORES = ['var(--brand)', 'var(--ink)', 'var(--color-mint)', 'var(--muted)'];

window.confetti = (el) => {
    if (!el || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const capa = document.createElement('div');
    capa.className = 'confetti-layer';
    capa.setAttribute('aria-hidden', 'true');
    el.appendChild(capa);

    const papelitos = 36;
    let pendientes = papelitos;

    for (let i = 0; i < papelitos; i++) {
        const p = document.createElement('span');
        p.className = 'confetti-piece';
        p.style.left = `${8 + Math.random() * 84}%`;
        p.style.background = CONFETI_COLORES[i % CONFETI_COLORES.length];
        capa.appendChild(p);

        const x = (Math.random() - 0.5) * 160;
        const y = 90 + Math.random() * 120;
        const giro = (Math.random() - 0.5) * 720;
        const animacion = p.animate(
            [
                { transform: 'translate(0, -12px) rotate(0deg)', opacity: 1 },
                { transform: `translate(${x}px, ${y}px) rotate(${giro}deg)`, opacity: 0 },
            ],
            { duration: 700 + Math.random() * 300, delay: Math.random() * 100, easing: 'cubic-bezier(0.23, 1, 0.32, 1)', fill: 'forwards' },
        );
        animacion.onfinish = () => {
            pendientes--;
            if (pendientes === 0) {
                capa.remove();
            }
        };
    }
};

// ── Avisos flotantes ────────────────────────────────────────────────────────
// window.toast('Texto', { style: 'success' | 'danger' | 'warning' | 'info', href, label })
window.toast = (message, options = {}) => {
    window.dispatchEvent(new CustomEvent('toast', { detail: { message, ...options } }));
};

const TOAST_MS = 5000;
const TOAST_MAX = 3;

document.addEventListener('alpine:init', () => {
    Alpine.data('toasts', (initial = null) => ({
        items: [],
        nextId: 1,

        init() {
            if (initial?.message) {
                this.add(initial);
            }
        },

        add({ message, style = 'success', href = null, label = null }) {
            if (!message) {
                return;
            }

            const toast = { id: this.nextId++, message, style, href, label, leaving: false, timer: null };
            this.items.push(toast);
            this.arm(this.items[this.items.length - 1]);

            // Como mucho tres a la vez: el más antiguo deja sitio
            if (this.items.length > TOAST_MAX) {
                this.dismiss(this.items[0].id);
            }
        },

        arm(toast, ms = TOAST_MS) {
            clearTimeout(toast.timer);
            toast.timer = setTimeout(() => this.dismiss(toast.id), ms);
        },

        // Con el ratón encima no se va; al salir, tiene otros dos segundos
        hold(toast) {
            clearTimeout(toast.timer);
        },

        release(toast) {
            this.arm(toast, 2000);
        },

        dismiss(id) {
            const toast = this.items.find((item) => item.id === id);
            if (!toast || toast.leaving) {
                return;
            }

            clearTimeout(toast.timer);
            toast.leaving = true;
            setTimeout(() => {
                this.items = this.items.filter((item) => item.id !== id);
            }, 170);
        },

        dismissAll() {
            this.items.forEach((item) => this.dismiss(item.id));
        },

        icon(style) {
            return (
                { success: 'fa-check', danger: 'fa-triangle-exclamation', warning: 'fa-triangle-exclamation' }[style] ??
                'fa-circle-info'
            );
        },
    }));
});

// ── Cifras que cuentan ──────────────────────────────────────────────────────
// <x-count-up :value="…">: cuenta desde 0 hasta su valor la primera vez que se ve.
// El componente trae la cifra real dos veces: una para lectores de pantalla (sr-only) y otra
// con aria-hidden, que es la única que se toca aquí. Así ningún cambio llega a una región
// aria-live (el MVP va dentro de la lista del Inicio) y al terminar no hay que reponer nada.
function countUp(element, delay = 0) {
    const target = parseInt(element.dataset.countup, 10);
    const visual = element.querySelector('[aria-hidden="true"]');

    // 0 y 1 no necesitan recorrido; a partir de 2 sí se percibe el pulso de marcador
    if (!visual || !Number.isFinite(target) || target < 2) {
        return;
    }

    // Ritmo rápido con raíz cuadrada: cifras bajas ~300 ms, altas hasta 720 ms
    const duration = Math.round(Math.min(720, 260 + Math.sqrt(target) * 32));
    // Ancho fijo mientras cuenta: la cifra no empuja lo que tiene al lado
    visual.style.display = 'inline-block';
    visual.style.minWidth = `${visual.offsetWidth}px`;
    visual.textContent = '0';

    const run = () => {
        const start = performance.now();

        const tick = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - Math.pow(1 - progress, 4);
            visual.textContent = String(Math.round(target * eased));

            if (progress < 1) {
                requestAnimationFrame(tick);
            } else {
                visual.textContent = String(target);
                visual.style.minWidth = '';
            }
        };

        requestAnimationFrame(tick);
    };

    if (delay > 0) {
        window.setTimeout(run, delay);
    } else {
        run();
    }
}

function watchCounters() {
    const counters = document.querySelectorAll('[data-countup]');
    if (!counters.length || reduceMotion() || !('IntersectionObserver' in window)) {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            let batch = 0;
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    observer.unobserve(entry.target);
                    countUp(entry.target, Math.min(batch * 45, 180));
                    batch++;
                }
            });
        },
        { threshold: 0.25 },
    );

    counters.forEach((counter) => observer.observe(counter));
}

// ── Secciones que despiertan al entrar en pantalla (data-reveal) ───────────
// Progresivo: solo marca como «pending» lo que empieza fuera de pantalla (debajo del pliegue),
// así nunca oculta contenido si JS no carga o con movimiento reducido. Al entrar en el viewport
// pasa a «in» una sola vez para disparar barra, escalera, medallas, trofeos y mapa de calor.
function watchReveals() {
    const sections = document.querySelectorAll('[data-reveal]');
    if (!sections.length || reduceMotion() || !('IntersectionObserver' in window)) {
        return;
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    observer.unobserve(entry.target);
                    entry.target.dataset.revealState = 'in';
                }
            });
        },
        { threshold: 0.12, rootMargin: '0px 0px -36px 0px' },
    );

    sections.forEach((section) => {
        const rect = section.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.92) {
            section.dataset.revealState = 'in';
        } else {
            section.dataset.revealState = 'pending';
            observer.observe(section);
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    watchCounters();
    watchReveals();
});

// ── Copiar el enlace ────────────────────────────────────────────────────────
// <button data-copy-link="https://…">: copia esa URL (o la de la página) y lo confirma
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy-link]');
    if (!button) {
        return;
    }

    try {
        await navigator.clipboard.writeText(button.dataset.copyLink || window.location.href);
        window.toast('Enlace copiado. Ya puedes pegarlo donde quieras.');
    } catch (e) {
        window.toast('No se ha podido copiar. Copia la dirección de la barra del navegador.', { style: 'danger' });
    }
});

// Tras publicar una respuesta o destacar un comentario, la página se recarga con su #ancla
// (App\Livewire\Concerns\ReloadsAtComment). Al recargar, el navegador no baja solo al ancla:
// aquel código deja la restauración del desplazamiento en «manual» y aquí, con la página ya
// cargada, se baja al comentario de golpe (sin animación desde arriba). La restauración vuelve
// a «auto» en la vuelta siguiente del bucle: el navegador restaura justo después de `load`.
if (history.scrollRestoration === 'manual') {
    window.addEventListener('load', () => {
        const ancla = location.hash ? document.getElementById(decodeURIComponent(location.hash.slice(1))) : null;
        ancla?.scrollIntoView({ block: 'start', behavior: 'instant' });
        setTimeout(() => {
            history.scrollRestoration = 'auto';
        });
    });
}

// ── Ordenar comentarios sin recargar ni mover el scroll ──────────────────────
// Mejora progresiva sobre <nav aria-label="Ordenar comentarios">: pide el HTML completo al
// servidor (sin cambiar la lógica de OrdenComentarios ni Comment::hilos), sustituye solo
// [data-comentarios-lista] manteniendo el scrollY idéntico y actualiza aria-current + URL.
// Si falla el fetch o no hay JS, el enlace navega con normalidad.
(() => {
    const NAV_SELECTOR = 'nav[aria-label="Ordenar comentarios"]';
    const LISTA_SELECTOR = '[data-comentarios-lista]';
    let controlador = null;

    const marcarActivoEnNav = (nav, hrefObjetivo) => {
        const objetivo = new URL(hrefObjetivo, window.location.origin);
        const ordenObjetivo = objetivo.searchParams.get('orden') || 'mejores';

        nav.querySelectorAll('a').forEach((enlace) => {
            const urlEnlace = new URL(enlace.href, window.location.origin);
            const ordenEnlace = urlEnlace.searchParams.get('orden') || 'mejores';
            if (ordenEnlace === ordenObjetivo) {
                enlace.setAttribute('aria-current', 'page');
            } else {
                enlace.removeAttribute('aria-current');
            }
        });
    };

    const sincronizarNav = (navActual, navNuevo) => {
        const actuales = [...navActual.querySelectorAll('a')];
        const nuevos = [...navNuevo.querySelectorAll('a')];

        if (actuales.length !== nuevos.length) {
            navActual.replaceWith(navNuevo);

            return;
        }

        actuales.forEach((enlace, i) => {
            enlace.setAttribute('href', nuevos[i].getAttribute('href') || enlace.href);
            if (nuevos[i].getAttribute('aria-current') === 'page') {
                enlace.setAttribute('aria-current', 'page');
            } else {
                enlace.removeAttribute('aria-current');
            }
        });
    };

    const cambiarOrden = async (urlDestino, { pushState = true, enlacePulsado = null } = {}) => {
        const navActual = document.querySelector(NAV_SELECTOR);
        const listaActual = document.querySelector(LISTA_SELECTOR);
        if (!navActual || !listaActual) {
            window.location.assign(urlDestino);

            return;
        }

        const destino = new URL(urlDestino, window.location.origin);
        const scrollX = window.scrollX;
        const scrollY = window.scrollY;

        controlador?.abort();
        controlador = new AbortController();

        // Desliza la pastilla enseguida sin sustituir el <nav> (el foco no se pierde)
        marcarActivoEnNav(navActual, destino.href);
        listaActual.setAttribute('aria-busy', 'true');

        try {
            const respuesta = await fetch(destino.pathname + destino.search, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                },
                credentials: 'same-origin',
                signal: controlador.signal,
            });

            if (!respuesta.ok) {
                throw new Error(`HTTP ${respuesta.status}`);
            }

            const html = await respuesta.text();
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const nuevaLista = doc.querySelector(LISTA_SELECTOR);
            const nuevoNav = doc.querySelector(NAV_SELECTOR);

            if (!nuevaLista) {
                throw new Error('Contenedor de comentarios ausente');
            }

            // Limpiar árboles Alpine antiguos, sustituir HTML sin tocar el scroll e inicializar los nuevos
            window.Alpine?.destroyTree?.(listaActual);
            listaActual.classList.remove('is-swapped');
            listaActual.innerHTML = nuevaLista.innerHTML;
            window.Alpine?.initTree?.(listaActual);

            if (nuevoNav) {
                sincronizarNav(navActual, nuevoNav);
            }

            // Forzar reflujo mínimo para relanzar el fundido corto de opacidad (<= 150 ms)
            void listaActual.offsetWidth;
            listaActual.classList.add('is-swapped');

            if (pushState) {
                history.pushState({ ordenComentarios: true }, '', destino.pathname + destino.search);
            }

            if (enlacePulsado && document.contains(enlacePulsado)) {
                enlacePulsado.focus({ preventScroll: true });
            }

            window.scrollTo({ top: scrollY, left: scrollX, behavior: 'instant' });
        } catch (error) {
            if (error?.name === 'AbortError') {
                return;
            }
            // Respaldo: navegación completa si falla la red o el servidor
            window.location.assign(urlDestino);
        } finally {
            listaActual.removeAttribute('aria-busy');
        }
    };

    document.addEventListener('click', (event) => {
        const enlace = event.target.closest(`${NAV_SELECTOR} a`);
        if (!enlace) {
            return;
        }

        // Respetar clics con modificadores o botón central (abrir en otra pestaña)
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
            return;
        }

        event.preventDefault();

        if (enlace.getAttribute('aria-current') === 'page') {
            return;
        }

        cambiarOrden(enlace.href, { pushState: true, enlacePulsado: enlace });
    });

    window.addEventListener('popstate', () => {
        if (!document.querySelector(NAV_SELECTOR) || !document.querySelector(LISTA_SELECTOR)) {
            return;
        }

        cambiarOrden(window.location.href, { pushState: false });
    });
})();
