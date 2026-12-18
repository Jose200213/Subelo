// Perfil público como álbum abierto (2 dobles páginas):
// 1) Paso de página 3D real sobre el lomo (680 ms, solo transform y opacity), con botones,
//    esquina clicable, flechas del teclado, ancla #reputacion y sin saltos de altura.
// 2) Presentación del cromo tipo desbloqueo (1,28-1,38 s), una vez por perfil/sesión,
//    saltable con un clic y repetible con «Ver presentación».
// 3) Giro rápido manual («Girar cromo») + inclinación 3D al ratón con reflejo plano.
// 4) Pegado de medallas y trofeos con pequeño golpe.
// Con movimiento reducido todo va directo al estado final; en móvil (< 64rem) las páginas van apiladas.

const reduceMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const isDesktopSpread = () => window.matchMedia('(min-width: 64rem)').matches;
const canTilt = () =>
    window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 64rem)').matches && !reduceMotion();

const TURN_MS = 680;
const TURN_EASE = 'cubic-bezier(0.32, 0.04, 0.16, 1)';

const CONFETTI_BASE = ['var(--brand)', 'var(--ink)', 'var(--color-mint)', 'var(--muted)'];
const CONFETTI_LEGEND = ['var(--trophy-gold)', '#f5f8f4', 'var(--brand)', 'var(--color-mint)'];

function stripCloneSemantics(root) {
    root.removeAttribute('id');
    root.setAttribute('aria-hidden', 'true');
    root.querySelectorAll('[id]').forEach((el) => el.removeAttribute('id'));
    root.querySelectorAll('[wire\\:id],[wire\\:snapshot],[wire\\:effects],[wire\\:click]').forEach((el) => {
        el.removeAttribute('wire:id');
        el.removeAttribute('wire:snapshot');
        el.removeAttribute('wire:effects');
        el.removeAttribute('wire:click');
    });
    root.querySelectorAll('a, button, input, select, textarea, [tabindex]').forEach((el) => {
        el.setAttribute('tabindex', '-1');
    });
    return root;
}

function initAlbum(shell) {
    if (!shell || shell.dataset.albumBound === '1') {
        return;
    }
    shell.dataset.albumBound = '1';

    const username = shell.dataset.albumUser || 'perfil';
    const levelTier = shell.dataset.albumLevel || 'debutante';
    const stageBook = shell.querySelector('.album-stage');
    const spread1 = shell.querySelector('[data-spread="1"]');
    const spread2 = shell.querySelector('[data-spread="2"]');
    const pager = shell.querySelector('[data-album-pager]');
    const prevBtns = shell.querySelectorAll('[data-album-prev]');
    const nextBtns = shell.querySelectorAll('[data-album-next]');
    const gotoBtns = shell.querySelectorAll('[data-album-goto]');

    let currentPage = location.hash === '#reputacion' ? 2 : 1;
    let activeTurn = null;
    let activeTurnerEl = null;

    const applyPageState = (page) => {
        currentPage = page;
        shell.dataset.page = String(page);

        const desktop = isDesktopSpread();
        if (desktop) {
            spread1.inert = page !== 1;
            spread1.setAttribute('aria-hidden', String(page !== 1));
            spread2.inert = page !== 2;
            spread2.setAttribute('aria-hidden', String(page !== 2));
        } else {
            spread1.inert = false;
            spread1.removeAttribute('aria-hidden');
            spread2.inert = false;
            spread2.removeAttribute('aria-hidden');
        }

        prevBtns.forEach((btn) => {
            btn.disabled = page === 1;
        });
        nextBtns.forEach((btn) => {
            btn.disabled = page === 2;
        });
        gotoBtns.forEach((btn) => {
            const target = Number(btn.dataset.albumGoto);
            if (target === page) {
                btn.setAttribute('aria-current', 'page');
            } else {
                btn.removeAttribute('aria-current');
            }
        });
    };

    const cleanupTurn = () => {
        if (activeTurn) {
            const anim = activeTurn;
            activeTurn = null;
            try {
                anim.cancel();
            } catch (e) {
                // La animación ya terminó
            }
        }
        if (activeTurnerEl) {
            activeTurnerEl.remove();
            activeTurnerEl = null;
        }
        delete shell.dataset.turning;
    };

    const goToPage = (targetPage, { instant = false } = {}) => {
        const next = targetPage === 2 ? 2 : 1;

        if (!isDesktopSpread()) {
            applyPageState(next);
            return;
        }

        // Si ya hay un giro en marcha, lo cerramos limpiamente sin romper estado
        const wasTurning = activeTurn !== null;
        if (wasTurning) {
            cleanupTurn();
            applyPageState(next);
            return;
        }

        if (next === currentPage) {
            return;
        }

        if (instant || reduceMotion()) {
            applyPageState(next);
            return;
        }

        // Creamos la hoja 3D real con anverso (Pág. 02) y reverso (Pág. 03)
        const page2Source = spread1.querySelector('.book-page-right');
        const page3Source = spread2.querySelector('.book-page-left');
        if (!page2Source || !page3Source || !stageBook) {
            applyPageState(next);
            return;
        }

        const turner = document.createElement('div');
        turner.className = 'album-turner';
        turner.setAttribute('aria-hidden', 'true');

        const frontFace = document.createElement('div');
        frontFace.className = 'album-turner-face album-turner-front';
        const frontClone = stripCloneSemantics(page2Source.cloneNode(true));
        frontClone.querySelectorAll('.sticker-card.is-waiting').forEach((s) => s.classList.remove('is-waiting'));
        frontFace.appendChild(frontClone);

        const backFace = document.createElement('div');
        backFace.className = 'album-turner-face album-turner-back';
        backFace.appendChild(stripCloneSemantics(page3Source.cloneNode(true)));

        turner.appendChild(frontFace);
        turner.appendChild(backFace);

        activeTurnerEl = turner;
        shell.dataset.turning = next === 2 ? 'next' : 'prev';
        stageBook.appendChild(turner);

        const keyframes =
            next === 2
                ? [
                      { transform: 'rotateY(0deg)' },
                      { transform: 'rotateY(-90deg)', offset: 0.48 },
                      { transform: 'rotateY(-180deg)' },
                  ]
                : [
                      { transform: 'rotateY(-180deg)' },
                      { transform: 'rotateY(-90deg)', offset: 0.52 },
                      { transform: 'rotateY(0deg)' },
                  ];

        const anim = turner.animate(keyframes, {
            duration: TURN_MS,
            easing: TURN_EASE,
            fill: 'forwards',
        });
        activeTurn = anim;

        anim.onfinish = () => {
            if (activeTurn !== anim) {
                return;
            }
            activeTurn = null;
            turner.remove();
            activeTurnerEl = null;
            delete shell.dataset.turning;
            applyPageState(next);
        };
    };

    // Activar modo álbum interactivo
    shell.dataset.jsReady = '1';
    if (pager) {
        pager.hidden = false;
    }
    applyPageState(currentPage);

    // Si se entra con #reputacion en escritorio, nos aseguramos de estar en la doble página 2
    const syncHash = () => {
        if (location.hash === '#reputacion') {
            goToPage(2, { instant: true });
            shell.scrollIntoView({ behavior: reduceMotion() ? 'auto' : 'smooth', block: 'start' });
        }
    };
    window.addEventListener('hashchange', syncHash);

    // Sincronizar inert al redimensionar entre escritorio y móvil
    const mqDesktop = window.matchMedia('(min-width: 64rem)');
    mqDesktop.addEventListener('change', () => {
        cleanupTurn();
        applyPageState(currentPage);
    });

    prevBtns.forEach((btn) => btn.addEventListener('click', () => goToPage(1)));
    nextBtns.forEach((btn) => btn.addEventListener('click', () => goToPage(2)));
    gotoBtns.forEach((btn) => btn.addEventListener('click', () => goToPage(Number(btn.dataset.albumGoto))));

    // Flechas del teclado para pasar página (sin interferir con campos ni enlaces/botones interactivos)
    document.addEventListener('keydown', (event) => {
        if (!isDesktopSpread() || event.metaKey || event.ctrlKey || event.altKey) {
            return;
        }
        const tag = event.target?.tagName;
        if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || event.target?.isContentEditable) {
            return;
        }
        if (event.key === 'ArrowRight' && currentPage === 1) {
            event.preventDefault();
            goToPage(2);
        } else if (event.key === 'ArrowLeft' && currentPage === 2) {
            event.preventDefault();
            goToPage(1);
        }
    });

    // ── CROMO PROTAGONISTA: PRESENTACIÓN, GIRO RÁPIDO E INCLINACIÓN ──
    const cromoStage = shell.querySelector('[data-cromo-stage]');
    const cromoTilt = shell.querySelector('[data-cromo-tilt]');
    const cromoLift = shell.querySelector('[data-cromo-lift]');
    const cromoFlipper = shell.querySelector('[data-cromo-flipper]');
    const cromoFront = shell.querySelector('[data-cromo-front]');
    const cromoBack = shell.querySelector('[data-cromo-back]');
    const btnFlip = shell.querySelector('[data-cromo-flip-btn]');
    const btnReplay = shell.querySelector('[data-cromo-replay-btn]');
    const leftPage = spread1?.querySelector('.book-page-left');
    const confettiHost = cromoStage?.querySelector('.cromo-confetti-layer');

    let flipped = false;
    let presentTimer = null;
    let impactTimer = null;
    let shakeTimer = null;

    const setFlippedUI = (nextFlipped, { animate = true } = {}) => {
        flipped = nextFlipped;
        if (!cromoFlipper) {
            return;
        }

        if (!animate || reduceMotion()) {
            const prevTransition = cromoFlipper.style.transition;
            cromoFlipper.style.transition = 'none';
            cromoFlipper.classList.toggle('is-flipped', flipped);
            void cromoFlipper.offsetWidth;
            cromoFlipper.style.transition = prevTransition;
            cromoLift?.classList.remove('is-lifting');
        } else {
            cromoFlipper.classList.toggle('is-flipped', flipped);
            if (cromoLift) {
                cromoLift.classList.remove('is-lifting');
                void cromoLift.offsetWidth;
                cromoLift.classList.add('is-lifting');
                cromoLift.addEventListener('animationend', () => cromoLift.classList.remove('is-lifting'), { once: true });
            }
        }

        if (btnFlip) {
            btnFlip.setAttribute('aria-pressed', String(flipped));
            btnFlip.innerHTML = flipped
                ? '<i class="fa-solid fa-rotate-left" aria-hidden="true"></i><span>Ver frente</span>'
                : '<i class="fa-solid fa-rotate" aria-hidden="true"></i><span>Girar cromo</span>';
        }
        cromoFront?.setAttribute('aria-hidden', String(flipped));
        cromoBack?.setAttribute('aria-hidden', String(!flipped));
    };

    const spawnCromoConfetti = () => {
        if (!confettiHost || reduceMotion()) {
            return;
        }
        confettiHost.replaceChildren();
        const isLegend = levelTier === 'leyenda';
        const palette = isLegend ? CONFETTI_LEGEND : CONFETTI_BASE;
        const count = isLegend ? 32 : 20;

        for (let i = 0; i < count; i++) {
            const piece = document.createElement('span');
            piece.className = 'cromo-confetti-piece';
            piece.style.backgroundColor = palette[i % palette.length];
            confettiHost.appendChild(piece);

            const angle = (Math.PI * 2 * i) / count + (Math.random() - 0.5) * 0.35;
            const dist = (isLegend ? 115 : 88) + Math.random() * 75;
            const dx = Math.cos(angle) * dist;
            const dy = Math.sin(angle) * dist - 18;
            const rot = (Math.random() - 0.5) * 520;

            const a = piece.animate(
                [
                    { transform: 'translate(-50%, -50%) scale(0.6) rotate(0deg)', opacity: 1 },
                    { transform: `translate(calc(-50% + ${dx.toFixed(1)}px), calc(-50% + ${dy.toFixed(1)}px)) scale(1) rotate(${rot.toFixed(0)}deg)`, opacity: 0 },
                ],
                {
                    duration: isLegend ? 620 + Math.random() * 240 : 500 + Math.random() * 200,
                    easing: 'cubic-bezier(0.23, 1, 0.32, 1)',
                    fill: 'forwards',
                },
            );
            a.onfinish = () => piece.remove();
        }
    };

    const finishPresentation = () => {
        clearTimeout(presentTimer);
        clearTimeout(impactTimer);
        clearTimeout(shakeTimer);
        presentTimer = null;
        impactTimer = null;
        shakeTimer = null;

        if (cromoStage) {
            delete cromoStage.dataset.presenting;
        }
        leftPage?.classList.remove('is-shaking');
        confettiHost?.replaceChildren();
    };

    const runPresentation = () => {
        if (!cromoStage || reduceMotion()) {
            return;
        }

        // Si estaba en la página 2, volvemos a la 1 antes de presentar
        if (currentPage !== 1 && isDesktopSpread()) {
            goToPage(1, { instant: true });
        }

        // Si estaba en el reverso, volvemos al frente sin giro previo
        if (flipped) {
            setFlippedUI(false, { animate: false });
        }

        finishPresentation();
        // Reiniciamos el tilt para que no interfiera
        if (cromoTilt) {
            cromoTilt.style.transform = '';
        }

        void cromoStage.offsetWidth;
        cromoStage.dataset.presenting = '1';

        const isLegend = levelTier === 'leyenda';
        const impactAt = isLegend ? 1065 : 995;
        const totalMs = isLegend ? 1420 : 1320;

        impactTimer = window.setTimeout(() => {
            spawnCromoConfetti();
            if (leftPage) {
                leftPage.classList.remove('is-shaking');
                void leftPage.offsetWidth;
                leftPage.classList.add('is-shaking');
                shakeTimer = window.setTimeout(() => leftPage.classList.remove('is-shaking'), 220);
            }
        }, impactAt);

        presentTimer = window.setTimeout(() => {
            finishPresentation();
        }, totalMs);
    };

    // Clic en el cromo: si está presentando, salta al estado final; si no, gira rápido
    cromoStage?.addEventListener('click', (event) => {
        if (event.target.closest('a, button, .follow-bar, .album-mod')) {
            return;
        }
        if (cromoStage.dataset.presenting === '1') {
            finishPresentation();
            return;
        }
        setFlippedUI(!flipped);
    });

    btnFlip?.addEventListener('click', (event) => {
        event.stopPropagation();
        if (cromoStage?.dataset.presenting === '1') {
            finishPresentation();
        }
        setFlippedUI(!flipped);
    });

    btnReplay?.addEventListener('click', (event) => {
        event.stopPropagation();
        runPresentation();
    });

    // Presentación automática: una vez por perfil en cada sesión, solo si entramos en Pág. 01
    if (!reduceMotion() && currentPage === 1) {
        const key = `subelo:cromo-intro:${username}`;
        let seen = false;
        try {
            seen = sessionStorage.getItem(key) === '1';
            if (!seen) {
                sessionStorage.setItem(key, '1');
            }
        } catch (e) {
            seen = false;
        }

        if (!seen) {
            runPresentation();
        }
    }

    // Inclinación 3D al ratón + reflejo plano twin-band (pausado durante la presentación)
    if (cromoStage && cromoTilt) {
        const sheens = cromoStage.querySelectorAll('.cromo-sheen');
        let target = { x: 0, y: 0, sx: 0, sy: 0, o: 0 };
        let cur = { x: 0, y: 0, sx: 0, sy: 0, o: 0 };
        let raf = null;

        const step = () => {
            const k = 0.14;
            cur.x += (target.x - cur.x) * k;
            cur.y += (target.y - cur.y) * k;
            cur.sx += (target.sx - cur.sx) * k;
            cur.sy += (target.sy - cur.sy) * k;
            cur.o += (target.o - cur.o) * k;

            const settled =
                Math.abs(target.x - cur.x) < 0.01 &&
                Math.abs(target.y - cur.y) < 0.01 &&
                target.o === 0 &&
                cur.o < 0.01;

            if (settled) {
                cromoTilt.style.transform = '';
                sheens.forEach((s) => {
                    s.style.transform = '';
                    s.style.opacity = '';
                });
                cromoStage.removeAttribute('data-tilting');
                raf = null;
                return;
            }

            cromoTilt.style.transform = `rotateX(${cur.x.toFixed(2)}deg) rotateY(${cur.y.toFixed(2)}deg)`;
            sheens.forEach((s) => {
                s.style.transform = `translate3d(${cur.sx.toFixed(1)}%, ${cur.sy.toFixed(1)}%, 0) rotate(-22deg)`;
                s.style.opacity = cur.o.toFixed(3);
            });
            raf = requestAnimationFrame(step);
        };

        const kick = () => {
            if (raf === null) {
                cromoStage.setAttribute('data-tilting', '');
                raf = requestAnimationFrame(step);
            }
        };

        cromoStage.addEventListener('pointermove', (event) => {
            if (event.pointerType !== 'mouse' || !canTilt() || cromoStage.dataset.presenting === '1') {
                return;
            }
            const r = cromoStage.getBoundingClientRect();
            const px = Math.max(-0.5, Math.min(0.5, (event.clientX - r.left) / r.width - 0.5));
            const py = Math.max(-0.5, Math.min(0.5, (event.clientY - r.top) / r.height - 0.5));
            target = { x: -py * 10, y: px * 10, sx: px * 120, sy: py * 36, o: 1 };
            kick();
        });

        cromoStage.addEventListener('pointerleave', () => {
            target = { x: 0, y: 0, sx: 0, sy: 0, o: 0 };
            kick();
        });
    }

    // Pegatinas (medallas de Pág. 02 y trofeos debajo del álbum) con golpe una a una
    const stickers = document.querySelectorAll('[data-sticker]');
    if (stickers.length && !reduceMotion() && 'IntersectionObserver' in window) {
        const io = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        io.unobserve(entry.target);
                        entry.target.classList.remove('is-waiting');
                        entry.target.classList.add('is-stuck');
                    }
                });
            },
            { threshold: 0.2 },
        );

        stickers.forEach((el) => {
            el.classList.add('is-waiting');
            io.observe(el);
        });
    }
}

const bootAlbums = () => document.querySelectorAll('[data-album]').forEach(initAlbum);
document.addEventListener('DOMContentLoaded', bootAlbums);
document.addEventListener('livewire:navigated', bootAlbums);
