// Las tipografías (DM Sans y Archivo) se declaran en app.css y se precargan en el <head>
import '@fortawesome/fontawesome-free/css/all.min.css';

import './interacciones';
import './atajos';
import './album';

const root = document.documentElement;
const systemDark = window.matchMedia('(prefers-color-scheme: dark)');

export const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Preferencias guardadas en el navegador. Sin almacenamiento (modo privado) duran lo que la página.
export const prefs = {
    get(key) {
        try {
            return localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    },
    set(key, value) {
        try {
            if (value === null) {
                localStorage.removeItem(key);
            } else {
                localStorage.setItem(key, value);
            }
        } catch (e) {
            // Sin almacenamiento: no pasa nada
        }
    },
};

// ── Tema claro / oscuro ─────────────────────────────────────────────────────
// La clase `dark` inicial la pone un script en <head> (sin parpadeo). Aquí se cambia:
// se guarda la elección y, si se puede, se funde la página.
const applyTheme = (dark, save = true) => {
    const apply = () => {
        root.classList.toggle('dark', dark);
        if (save) {
            prefs.set('theme', dark ? 'dark' : 'light');
        }
        document.querySelector('meta[name="theme-color"]')?.setAttribute('content', dark ? '#0e100f' : '#f5f8f4');
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { dark } }));
    };

    const changes = dark !== root.classList.contains('dark');
    if (changes && document.startViewTransition && !reduceMotion()) {
        document.startViewTransition(apply);
    } else if (changes && !reduceMotion()) {
        // Sin View Transitions: 300 ms de fundido de colores y fondos (solo mientras cambia,
        // así no cuesta nada el resto del tiempo ni hay parpadeo al cargar)
        root.setAttribute('data-theme-fading', '');
        apply();
        window.setTimeout(() => root.removeAttribute('data-theme-fading'), 320);
    } else {
        apply();
    }
};

window.toggleTheme = () => applyTheme(!root.classList.contains('dark'));

// Si no hay elección guardada, la web sigue al sistema también cuando este cambia
systemDark.addEventListener('change', (event) => {
    if (!prefs.get('theme')) {
        applyTheme(event.matches, false);
    }
});

// ── Densidad de la lista (cómoda / compacta) ────────────────────────────────
// El atributo inicial también lo pone el script del <head>; el CSS hace el resto.
window.listDensity = () => (root.dataset.density === 'compact' ? 'compact' : 'comfortable');

window.setDensity = (density) => {
    const compact = density === 'compact';
    if (compact) {
        root.dataset.density = 'compact';
    } else {
        delete root.dataset.density;
    }
    prefs.set('density', compact ? 'compact' : null);
    window.dispatchEvent(new CustomEvent('density-changed', { detail: { density: compact ? 'compact' : 'comfortable' } }));
};

// ── Cabecera: se despega con una sombra al bajar por la página ──────────────
const markScrolled = () => root.toggleAttribute('data-scrolled', window.scrollY > 8);
window.addEventListener('scroll', markScrolled, { passive: true });
markScrolled();

// Si el servidor cierra la sesión durante una petición de Livewire (por ejemplo,
// a un usuario baneado), responde 401: en vez del modal de error, vamos al login
document.addEventListener('livewire:init', () => {
    Livewire.hook('request', ({ fail }) => {
        fail(({ status, preventDefault }) => {
            if (status === 401) {
                preventDefault();
                window.location.href = '/login';
            }
        });
    });
});

// ── Carta del perfil: se inclina con el ratón + reflejo plano de carta coleccionable ──
// Decorativa: solo con ratón (hover y puntero fino), en escritorio y sin movimiento reducido.
// El ángulo y el reflejo plano (sin degradados ni brillos difusos) interpolan con inercia
// suave en cada fotograma y vuelven solos al salir. Solo tocan transform y opacity directos.
const TILT_MAX = 3.5; // grados
const canTilt = () =>
    window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 64rem)').matches && !reduceMotion();

const initTilt = (card) => {
    if (card.dataset.tiltReady) {
        return;
    }
    card.dataset.tiltReady = '1';

    const sheen = card.querySelector('.player-card-sheen');
    let target = { x: 0, y: 0, sx: 0, sy: 0, o: 0 };
    let current = { x: 0, y: 0, sx: 0, sy: 0, o: 0 };
    let frame = null;

    const step = () => {
        const ease = 0.14;
        current.x += (target.x - current.x) * ease;
        current.y += (target.y - current.y) * ease;
        current.sx += (target.sx - current.sx) * ease;
        current.sy += (target.sy - current.sy) * ease;
        current.o += (target.o - current.o) * ease;

        const settled =
            Math.abs(target.x - current.x) < 0.01 &&
            Math.abs(target.y - current.y) < 0.01 &&
            Math.abs(target.o - current.o) < 0.01;

        if (settled && target.x === 0 && target.y === 0 && target.o === 0) {
            card.style.transform = '';
            if (sheen) {
                sheen.style.transform = '';
                sheen.style.opacity = '';
            }
            card.removeAttribute('data-tilting');
            frame = null;
            return;
        }

        card.style.transform = `perspective(1100px) rotateX(${current.x.toFixed(2)}deg) rotateY(${current.y.toFixed(2)}deg)`;
        if (sheen) {
            sheen.style.transform = `translate3d(${current.sx.toFixed(1)}%, ${current.sy.toFixed(1)}%, 0) rotate(-22deg)`;
            sheen.style.opacity = current.o.toFixed(3);
        }
        frame = requestAnimationFrame(step);
    };

    const start = () => {
        if (frame === null) {
            card.setAttribute('data-tilting', '');
            frame = requestAnimationFrame(step);
        }
    };

    card.addEventListener('pointermove', (event) => {
        if (event.pointerType !== 'mouse' || !canTilt()) {
            return;
        }
        const rect = card.getBoundingClientRect();
        const px = Math.max(-0.5, Math.min(0.5, (event.clientX - rect.left) / rect.width - 0.5));
        const py = Math.max(-0.5, Math.min(0.5, (event.clientY - rect.top) / rect.height - 0.5));
        target = {
            x: -py * TILT_MAX * 2,
            y: px * TILT_MAX * 2,
            sx: px * 115,
            sy: py * 36,
            o: 1,
        };
        start();
    });

    card.addEventListener('pointerleave', () => {
        target = { x: 0, y: 0, sx: 0, sy: 0, o: 0 };
        start();
    });
};

const initTilts = () =>
    document.querySelectorAll('[data-tilt]:not([data-cromo-stage])').forEach(initTilt);
document.addEventListener('DOMContentLoaded', initTilts);

// ── Pantallas de acceso (login, registro…): su código va en un trozo aparte que solo se
// descarga en ellas (el resto de la web no lo paga)
document.addEventListener('DOMContentLoaded', () => {
    const acceso = document.querySelector('[data-acceso]');
    if (acceso) {
        import('./acceso').then(({ iniciarAcceso }) => iniciarAcceso(acceso));
    }
    // «Mapa»: la maqueta de España (y Three.js, si hay WebGL) solo se descargan en /mapa
    const mapa = document.querySelector('[data-mapa]');
    if (mapa) {
        import('./mapa').then(({ iniciarMapa }) => iniciarMapa(mapa));
    }
    // Robot del asistente: ojos que siguen al cursor, saludo único y estados (solo si está en la página)
    if (document.querySelector('[data-bot-avatar]')) {
        import('./asistente-bot').then(({ iniciarBotAvatar }) => iniciarBotAvatar());
    }
});
document.addEventListener('livewire:navigated', initTilts);
