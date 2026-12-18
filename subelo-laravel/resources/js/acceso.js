// ── Pantallas de acceso: la página del álbum responde al ratón y al formulario ──────────
// Solo en /login y /register (app.js lo carga aparte, con import dinámico, si hay [data-acceso]).
// Todo es decorativo: sin JavaScript el formulario funciona igual y el cromo se ve en su sitio.
// Solo toca transform y opacity (vía clases, atributos y variables CSS); con movimiento reducido
// los estados cambian de golpe (las transiciones solo se declaran en `no-preference`).

const movimientoPermitido = () => !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const punteroFino = window.matchMedia('(hover: hover) and (pointer: fine)');

// Mismas reglas que el servidor (UsernameValidationRules: alpha_dash:ascii, 3-30), solo para pintar
const USUARIO_VALIDO = /^[A-Za-z0-9_-]{3,30}$/;
const USUARIO_CARACTER_MALO = /[^A-Za-z0-9_-]/;
const CORREO = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

// El álbum sigue al ratón: los cromos se desplazan un poco (paralaje) y el tuyo se inclina.
// Interpolado en cada fotograma y parado cuando llega a su sitio (no gasta nada en reposo).
function seguirRaton(album, giro) {
    let objetivo = { x: 0, y: 0 };
    const actual = { x: 0, y: 0 };
    let frame = null;

    const paso = () => {
        actual.x += (objetivo.x - actual.x) * 0.1;
        actual.y += (objetivo.y - actual.y) * 0.1;

        const quieto = Math.abs(objetivo.x - actual.x) < 0.002 && Math.abs(objetivo.y - actual.y) < 0.002;
        if (quieto && objetivo.x === 0 && objetivo.y === 0) {
            album.style.removeProperty('--px');
            album.style.removeProperty('--py');
            giro?.style.removeProperty('--rx');
            giro?.style.removeProperty('--ry');
            frame = null;
            return;
        }

        album.style.setProperty('--px', actual.x.toFixed(3));
        album.style.setProperty('--py', actual.y.toFixed(3));
        giro?.style.setProperty('--ry', `${(actual.x * 9).toFixed(2)}deg`);
        giro?.style.setProperty('--rx', `${(-actual.y * 9).toFixed(2)}deg`);
        frame = quieto ? null : requestAnimationFrame(paso);
    };

    const arrancar = () => {
        if (frame === null) {
            frame = requestAnimationFrame(paso);
        }
    };

    album.addEventListener('pointermove', (event) => {
        if (event.pointerType !== 'mouse' || !punteroFino.matches || !movimientoPermitido()) {
            return;
        }
        const caja = album.getBoundingClientRect();
        const limitar = (v) => Math.max(-1, Math.min(1, v));
        objetivo = {
            x: limitar(((event.clientX - caja.left) / caja.width) * 2 - 1),
            y: limitar(((event.clientY - caja.top) / caja.height) * 2 - 1),
        };
        arrancar();
    });

    album.addEventListener('pointerleave', () => {
        objetivo = { x: 0, y: 0 };
        arrancar();
    });
}

// Registro: tu nombre de usuario se escribe en el cromo y cada campo bien escrito llena un tramo.
// Con los cinco, el cromo se pega en su hueco y sale el sello.
function cromoDelRegistro(form, tuyo) {
    const nombre = tuyo.querySelector('[data-acceso-nombre]');
    const inicial = tuyo.querySelector('[data-acceso-inicial]');
    const tramos = Object.fromEntries([...tuyo.querySelectorAll('[data-acceso-progreso] li')].map((li) => [li.dataset.campo, li]));
    const usuario = form.querySelector('[data-acceso-usuario]');
    const ayudaUsuario = form.querySelector('[data-acceso-usuario-ayuda]');
    const campo = (name) => form.elements.namedItem(name);

    const reglas = {
        name: (v) => v.trim() !== '',
        username: (v) => USUARIO_VALIDO.test(v.trim()),
        email: (v) => CORREO.test(v.trim()) && campo('email').validity.valid,
        password: (v) => v.length >= 8,
        password_confirmation: (v) => v.length >= 8 && v === campo('password').value,
    };

    const pintarNombre = () => {
        const valor = usuario.value.trim();
        nombre.textContent = valor || 'tu_usuario';
        nombre.classList.toggle('is-vacio', valor === '');
        nombre.style.setProperty('--largo', String(Math.max(valor.length, 1)));

        const letra = (valor.match(/[A-Za-z0-9]/) || ['?'])[0].toUpperCase();
        if (letra !== inicial.textContent) {
            inicial.textContent = letra;
            if (movimientoPermitido()) {
                inicial.animate([{ transform: 'scale(0.6)', opacity: 0.4 }, { transform: 'none', opacity: 1 }], {
                    duration: 260,
                    easing: 'cubic-bezier(0.34, 1.56, 0.64, 1)',
                });
            }
        }

        if (valor !== '' && USUARIO_CARACTER_MALO.test(valor)) {
            ayudaUsuario.dataset.estado = 'mal';
        } else {
            delete ayudaUsuario.dataset.estado;
        }
    };

    const revisar = () => {
        let completos = 0;
        for (const [name, valida] of Object.entries(reglas)) {
            const ok = valida(campo(name)?.value ?? '');
            tramos[name]?.classList.toggle('is-ok', ok);
            completos += ok ? 1 : 0;
        }
        // Si la web pide aceptar las condiciones, también cuenta (sin tramo propio)
        const condiciones = campo('terms');
        const aceptadas = !condiciones || condiciones.checked;
        tuyo.toggleAttribute('data-listo', completos === Object.keys(reglas).length && aceptadas);
    };

    usuario.addEventListener('input', pintarNombre);
    form.addEventListener('input', revisar);
    form.addEventListener('change', revisar);
    pintarNombre();
    revisar();
}

// Login: con correo y contraseña escritos, el dorso asoma una esquina (listo para girarse)
function cromoDelLogin(form, tuyo) {
    const correo = form.elements.namedItem('email');
    const clave = form.elements.namedItem('password');
    const revisar = () => tuyo.toggleAttribute('data-listo', CORREO.test(correo.value.trim()) && clave.value !== '');

    form.addEventListener('input', revisar);
    form.addEventListener('change', revisar);
    revisar();
}

// Al enviar (el navegador ya ha validado los campos): el botón avisa y el cromo acompaña la
// espera. No se impide ni se retrasa el envío.
function alEnviar(modo, form, tuyo) {
    const boton = form.querySelector('[data-acceso-enviar]');
    const texto = boton?.querySelector('[data-acceso-texto]');
    const textoOriginal = texto?.textContent;

    form.addEventListener('submit', () => {
        tuyo.setAttribute('data-enviando', '');
        if (modo === 'login') {
            tuyo.dataset.cara = 'frente';
        }
        boton?.setAttribute('aria-busy', 'true');
        if (texto && boton.dataset.textoEnviando) {
            texto.textContent = boton.dataset.textoEnviando;
        }
    });

    // Al volver con «Atrás» la página puede salir de la caché tal cual: se deja como al llegar
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }
        tuyo.removeAttribute('data-enviando');
        if (modo === 'login') {
            tuyo.dataset.cara = 'dorso';
        }
        boton?.removeAttribute('aria-busy');
        if (texto) {
            texto.textContent = textoOriginal;
        }
    });
}

// Error del servidor ya corregido: al editar un campo marcado se le quita el rojo y su mensaje
// (las dos contraseñas comparten el error de «password»). Al volver a enviar decide el servidor.
function limpiarErroresAlEditar(form) {
    form.addEventListener('input', (event) => {
        const campo = event.target;
        if (campo.getAttribute('aria-invalid') !== 'true') {
            return;
        }
        const nombre = campo.name === 'password_confirmation' ? 'password' : campo.name;
        form.querySelector(`#${nombre}-error`)?.setAttribute('hidden', '');
        form.querySelectorAll(`[aria-describedby~="${nombre}-error"]`).forEach((c) => c.removeAttribute('aria-invalid'));
    });
}

export function iniciarAcceso(raiz) {
    const modo = raiz.dataset.acceso;

    // Si el servidor devolvió errores, el foco va al primer campo marcado (no al primero del formulario)
    const primerError = raiz.querySelector('main [aria-invalid="true"]');
    if (primerError && document.activeElement !== primerError) {
        primerError.focus();
    }

    const album = raiz.querySelector('[data-acceso-album]');
    const tuyo = raiz.querySelector('[data-acceso-tuyo]');
    if (!album || !tuyo) {
        return;
    }

    seguirRaton(album, tuyo.querySelector('[data-acceso-giro]'));

    const form = raiz.querySelector('[data-acceso-form]');
    if (!form || (modo !== 'login' && modo !== 'register')) {
        return;
    }

    limpiarErroresAlEditar(form);
    tuyo.setAttribute('data-vivo', '');
    if (modo === 'register') {
        cromoDelRegistro(form, tuyo);
    } else {
        cromoDelLogin(form, tuyo);
    }
    alEnviar(modo, form, tuyo);
}
