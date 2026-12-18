// Búsqueda rápida (Ctrl K o /) y atajos de teclado.
// La búsqueda es el componente Livewire QuickSearch; aquí vive su parte de navegador
// (abrir, moverse con las flechas, elegir) y los atajos de una tecla.
// Los atajos de una tecla se pueden apagar desde la ayuda (?): WCAG 2.1.4.

const SHORTCUTS_KEY = 'shortcuts';

const shortcutsOn = () => {
    try {
        return localStorage.getItem(SHORTCUTS_KEY) !== 'off';
    } catch (e) {
        return true;
    }
};

// Sin tildes ni mayúsculas, para que «clasificacion» encuentre «Clasificación»
const normalize = (text) =>
    String(text)
        .normalize('NFD')
        .replace(/[̀-ͯ]/g, '')
        .toLowerCase()
        .trim();

document.addEventListener('alpine:init', () => {
    Alpine.data('palette', () => ({
        open: false,
        help: false,
        query: '',
        active: 0,
        shortcuts: shortcutsOn(),
        observer: null,

        init() {
            // Livewire cambia los resultados al escribir: se vuelve a marcar la opción activa
            this.observer = new MutationObserver(() => this.mark());
            this.observer.observe(this.$refs.list, { childList: true, subtree: true });
            this.$watch('query', () => {
                this.active = 0;
                this.$nextTick(() => this.mark());
            });
        },

        destroy() {
            this.observer?.disconnect();
        },

        show() {
            this.help = false;
            this.reset();
            this.open = true;
            this.$nextTick(() => {
                this.$refs.input.focus();
                this.mark();
            });
        },

        showHelp() {
            this.open = false;
            this.reset();
            this.help = true;
        },

        close() {
            this.open = false;
            this.help = false;
            this.reset();
        },

        // Vacía lo escrito al cerrar: al volver a abrir no quedan resultados de la vez anterior.
        // Además, los del servidor solo se ven mientras haya algo escrito (x-show en la vista),
        // así que tampoco asoman mientras llega la respuesta de Livewire.
        reset() {
            this.query = '';
            this.active = 0;
            if (this.$wire.q !== '') {
                this.$wire.set('q', '');
            }
        },

        // Opciones visibles, en el orden en que se ven
        options() {
            return [...this.$refs.list.querySelectorAll('[role="option"]')].filter((option) => option.offsetParent !== null);
        },

        mark() {
            const options = this.options();
            this.active = Math.max(0, Math.min(this.active, options.length - 1));

            this.$refs.list.querySelectorAll('[role="option"]').forEach((option) => option.setAttribute('aria-selected', 'false'));
            const current = options[this.active];
            current?.setAttribute('aria-selected', 'true');
            current?.scrollIntoView({ block: 'nearest', behavior: 'instant' });
            this.$refs.input.setAttribute('aria-activedescendant', current?.id ?? '');
        },

        move(step) {
            const total = this.options().length;
            if (total) {
                this.active = (this.active + step + total) % total;
                this.mark();
            }
        },

        hover(option) {
            const index = this.options().indexOf(option);
            if (index >= 0 && index !== this.active) {
                this.active = index;
                this.mark();
            }
        },

        run() {
            this.options()[this.active]?.click();
        },

        // ¿Encaja esta orden con lo escrito?
        matches(text) {
            const query = normalize(this.query);

            return query === '' || normalize(text).includes(query);
        },

        toggleShortcuts() {
            this.shortcuts = !this.shortcuts;
            try {
                localStorage.setItem(SHORTCUTS_KEY, this.shortcuts ? 'on' : 'off');
            } catch (e) {
                // Sin almacenamiento: vale hasta recargar
            }
        },
    }));
});

// ── Atajos ──────────────────────────────────────────────────────────────────
const isTyping = (target) => target.closest?.('input, textarea, select, [contenteditable=""], [contenteditable="true"], .CodeMirror');

// Solo cuenta un diálogo visible e interactivo (ignora paneles ocultos con inert o visibility: hidden, como #bot-drawer cerrado)
const isDialogVisible = (dialog) =>
    !dialog.inert &&
    dialog.getAttribute('aria-hidden') !== 'true' &&
    getComputedStyle(dialog).visibility !== 'hidden' &&
    dialog.getClientRects().length > 0;

const dialogOpen = () => [...document.querySelectorAll('[role="dialog"]')].some(isDialogVisible);

const fire = (name) => window.dispatchEvent(new CustomEvent(name));

// Filas por las que se pasa con J / K: posts, jugadores del ranking y comentarios
const rows = () => [...document.querySelectorAll('.post-row, .squad-row, .comment')];

let currentRow = null;
let pendingG = 0;

function focusRow(step) {
    const all = rows();
    if (!all.length) {
        return;
    }

    let index = all.indexOf(currentRow);
    index = index === -1 ? (step > 0 ? 0 : all.length - 1) : Math.max(0, Math.min(all.length - 1, index + step));

    currentRow?.classList.remove('is-kbd-focus');
    currentRow = all[index];
    currentRow.classList.add('is-kbd-focus');
    // Teclado: sin desplazamiento animado (se usa muchas veces seguidas)
    currentRow.scrollIntoView({ block: 'nearest', behavior: 'instant' });
    // El título de la fila o, si no tiene (ranking, comentarios), el primer enlace que se puede
    // enfocar: los avatares van con tabindex="-1" y aria-hidden, y no deben recibir el foco
    const target =
        currentRow.querySelector('.row-title a') ??
        [...currentRow.querySelectorAll('a[href]:not([tabindex="-1"])')].find((link) => link.getClientRects().length > 0);
    target?.focus({ preventScroll: true });
}

// La fila señalada con J / K (si sigue en la página)
const selectedRow = () => (currentRow?.isConnected ? currentRow : null);

// En la página de un post, la crónica (show-post.blade.php: data-shortcut-scope="post")
const postArticle = () => document.querySelector('[data-shortcut-scope="post"]');

// V: vota la fila señalada; sin fila, solo en la página de un post (vota la crónica).
// En las listas no hace nada hasta que se señala una fila con J / K.
function voteTarget() {
    return (selectedRow() ?? postArticle())?.querySelector('.scoreboard');
}

// S: en la página de un post guarda siempre la crónica (aunque se haya bajado a un
// comentario con J); en las listas, la fila señalada.
function bookmarkTarget() {
    const scope = postArticle() ?? selectedRow();

    return scope?.querySelector('.bookmark-btn[aria-pressed], a.bookmark-btn');
}

// «G» y después una letra: ir a una sección (los enlaces salen de la búsqueda rápida)
function goTo(key) {
    const link = document.querySelector(`[data-go="${key}"]`);
    if (link?.href) {
        window.location.href = link.href;
    }
}

document.addEventListener('keydown', (event) => {
    if (event.defaultPrevented || event.isComposing) {
        return;
    }

    const key = event.key.toLowerCase();

    // Ctrl K / ⌘ K: la búsqueda rápida se abre desde cualquier sitio, también escribiendo,
    // salvo con otro diálogo a la vista (un modal o la propia búsqueda): no se apilan
    if ((event.ctrlKey || event.metaKey) && !event.altKey && key === 'k') {
        if (!dialogOpen()) {
            event.preventDefault();
            fire('open-palette');
        }

        return;
    }

    if (event.ctrlKey || event.metaKey || event.altKey || isTyping(event.target) || dialogOpen()) {
        return;
    }

    if (key === '/') {
        event.preventDefault();
        fire('open-palette');

        return;
    }

    // «?» abre la ayuda siempre: es donde se vuelven a encender los atajos
    if (event.key === '?') {
        event.preventDefault();
        fire('open-shortcuts');

        return;
    }

    if (!shortcutsOn()) {
        return;
    }

    if (pendingG && Date.now() - pendingG < 1200) {
        pendingG = 0;
        if ('irgnpmce'.includes(key) && key.length === 1) {
            event.preventDefault();
            goTo(key);
        }

        return;
    }

    switch (key) {
        case 'g':
            pendingG = Date.now();
            break;
        case '1':
        case '2':
        case '3':
        case '4': {
            const tab = document.querySelector(`.feed-tabs [data-feed-tab="${key}"]`);
            if (tab) {
                event.preventDefault();
                tab.click();
            }
            break;
        }
        case 'b': {
            if (document.querySelector('.bot-fab')) {
                event.preventDefault();
                fire('bot-toggle');
            }
            break;
        }
        case 'j':
            focusRow(1);
            break;
        case 'k':
            focusRow(-1);
            break;
        case 'v':
            voteTarget()?.click();
            break;
        case 's':
            bookmarkTarget()?.click();
            break;
        case 'c': {
            const comment = document.getElementById('commentContent');
            if (comment) {
                event.preventDefault();
                comment.focus();
            }
            break;
        }
        case 'n':
            document.querySelector('[data-new-post]')?.click();
            break;
        case 't':
            window.toggleTheme();
            break;
        case 'd':
            if (document.querySelector('.standings')) {
                window.setDensity(window.listDensity() === 'compact' ? 'comfortable' : 'compact');
            }
            break;
        default:
    }
});
