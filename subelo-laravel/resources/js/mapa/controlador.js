/* Controlador del mapa: niveles España › comunidad › provincia con #ruta en la URL (atrás del navegador
   funciona), marcadores (enlaces reales), hoja de la provincia (sus filas las pinta el servidor), buscador,
   «Mi provincia», lista alternativa y filtro de deporte. El renderer (maqueta 3D o plano) solo dibuja. */
import { reducir } from './modelo';

const esc = (t) => String(t).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const plural = (n, uno, varios) => `${n} ${n === 1 ? uno : varios}`;
const normal = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
// Abreviatura compacta a partir de 1.000 para que ningún cartel crezca demasiado si el foro crece
const corto = (n) => (n >= 1000 ? `${(n / 1000).toFixed(n >= 10000 ? 0 : 1).replace(/\.0$/, '').replace('.', ',')} mil` : String(n));

// Las dos cifras del mapa: verde, partidos que buscan gente; con el libro, crónicas y debates para leer
const LIBRO = '<i class="fa-solid fa-book-open" aria-hidden="true"></i>';
const GENTE = '<i class="fa-solid fa-user-plus" aria-hidden="true"></i>';
const paraLeer = (n) => plural(n, 'crónica o debate', 'crónicas y debates');
const ambas = (k) => `${plural(k.abiertos, 'partido busca gente', 'partidos buscan gente')}${k.leer ? `, ${paraLeer(k.leer)} para leer` : ''}`;

// Parte del ancho de España que ocupa Canarias a la izquierda de la península
const CANARIAS = 0.22;

export function iniciar(raiz, M, renderer) {
    const $ = (s) => raiz.querySelector(s);
    const lienzo = $('.mapa-lienzo'), capa = $('.marcadores'), hoja = $('#hoja');
    const h1 = $('#titulo'), resumen = $('#resumen'), ruta = $('#ruta');
    const urls = { provincia: raiz.dataset.urlProvincia, publicar: raiz.dataset.urlPublicar };
    const conSesion = !urls.publicar.includes('/login');
    const tituloBase = document.title.replace(/^[^·]*·\s*/, '');
    const estado = { nivel: 'espana', com: null, prov: null, deporte: 'todos', pestana: 'jugar' };
    let marcadores = [], vuelo = Promise.resolve();

    /* Zona del mapa que no tapan el texto, la hoja ni «Ver lista»: ahí se encuadra.
       En escritorio hay dos candidatas (a la derecha del texto o debajo); gana la que deja el mapa más grande. */
    function zonaLibre() {
        const r = raiz.getBoundingClientRect(), hud = $('.hud').getBoundingClientRect();
        const ancho = r.width >= 768, abierta = hoja.classList.contains('is-abierta');
        const der = ancho && abierta ? r.width - hoja.offsetWidth : r.width;
        const abajo = !ancho && abierta ? Math.max(200, r.height - hoja.offsetHeight) : r.height;
        const candidatas = [];
        if (ancho) {
            const x = hud.right - r.left + 24, y = hud.bottom - r.top + 16;
            candidatas.push({ x, y: 24, w: der - x - 32, h: abajo - 48 });
            // En España, Canarias ocupa la esquina de abajo a la izquierda (un cuarto del ancho y el último
            // tercio del alto): si el texto acaba antes, ese cuarto va debajo de él y el mapa sale más grande
            if (estado.nivel === 'espana' && y < 24 + (abajo - 48) * 0.66) {
                const bajo = Math.max(24, (x - (der - 32) * CANARIAS) / (1 - CANARIAS));
                candidatas.push({ x: bajo, y: 24, w: der - 32 - bajo, h: abajo - 48 });
            }
            candidatas.push({ x: 24, y, w: der - 56, h: abajo - y - 64 });
        } else {
            const y = hud.bottom - r.top + 12;
            candidatas.push({ x: 16, y, w: r.width - 32, h: abajo - y - (abierta ? 8 : 76) });
        }
        const cabe = (z) => Math.min(z.w / 1.33, z.h);       // un mapa es más ancho que alto
        const z = candidatas.reduce((a, b) => (cabe(b) >= cabe(a) && b.w >= a.w || cabe(b) > cabe(a) * 1.05 ? b : a));
        return { x: z.x, y: z.y, w: Math.max(80, z.w), h: Math.max(80, z.h) };
    }

    // Cómo se usó la página por última vez: decide si el foco que pone el JS enseña su recuadro
    let conTeclado = false;
    addEventListener('pointerdown', () => (conTeclado = false), true);
    addEventListener('keydown', (e) => { if (!e.metaKey && !e.ctrlKey && !e.altKey) conTeclado = true; }, true);

    // Lo que un marcador no debe pisar (en coordenadas del mapa). Se guarda: medirlo en cada fotograma
    // obligaría al navegador a recalcular la página entera mientras vuela la cámara
    let obsGuardados = null;
    const olvidarObstaculos = () => (obsGuardados = null);
    const obstaculos = () => (obsGuardados ||= medirObstaculos());
    function medirObstaculos() {
        const r = raiz.getBoundingClientRect();
        const rel = (b) => ({ x0: b.left - r.left, y0: b.top - r.top, x1: b.right - r.left, y1: b.bottom - r.top });
        const lista = [rel($('.hud').getBoundingClientRect()), rel($('#ver-lista').getBoundingClientRect())];
        if (hoja.classList.contains('is-abierta')) {
            lista.push(r.width >= 768 ? { x0: r.width - hoja.offsetWidth, y0: 0, x1: r.width, y1: r.height }
                : { x0: 0, y0: r.height - hoja.offsetHeight, x1: r.width, y1: r.height });
        }
        return { lista, w: r.width, h: r.height };
    }

    renderer.montar(lienzo, {
        zonaLibre,
        deporte: () => estado.deporte,
        alMover: posicionar,
        // En España, id = comunidad; dentro de una comunidad, id = código de la provincia
        alElegir: (id) => ir(estado.nivel === 'espana' ? rutaCom(M.porId[id]) : rutaProv(M.porId[estado.com].provincias.find((p) => p.codigo === id))),
        alPasar: (id) => {
            renderer.resaltar(id);
            marcadores.forEach((m) => m.el.classList.toggle('is-encima', m.id === id));
        },
    });

    // Las comunidades de una sola provincia (Madrid, Asturias…) van directas a su hoja
    const rutaProv = (p) => `#/${M.porId[p.com].slug}/${p.slug}`;
    const rutaCom = (c) => (c.unica ? rutaProv(c.unica) : `#/${c.slug}`);

    /* ── Marcadores ── */
    function crearMarcadores() {
        capa.replaceChildren();
        marcadores = [];
        const com = estado.com && M.porId[estado.com];
        const lista = estado.nivel === 'espana'
            // Ceuta y Melilla: rótulo con el nombre sobre el borde de su recuadro (su forma no se reconoce)
            ? M.comunidades.map((c) => {
                const r = M.INSETS[c.id] && M.RECUADROS[c.id];
                return { id: c.id, nombre: c.nombre, punto: r ? [(r[0] + r[2]) / 2, r[3]] : c.ancla, rotulo: !!r, k: M.cifrasComunidad(c, estado.deporte), href: rutaCom(c), ocultarNombre: !r };
            })
            : com.provincias.map((p) => ({ id: p.codigo, nombre: p.nombre, punto: p.punto, k: M.cifrasProvincia(p, estado.deporte), href: rutaProv(p), actual: p.slug === estado.prov }));
        for (const m of lista) {
            const el = document.createElement('a');
            const { abiertos, leer } = m.k;
            const soloNombre = estado.nivel !== 'espana';
            // España enseña cifras (abreviadas desde 1.000) para ver de un vistazo dónde hay actividad.
            // Dentro de una comunidad o provincia, solo el nombre limpio sobre la chincheta: el color cuenta
            // la actividad y las cifras exactas viven en el resumen, la hoja y el aria-label
            const clase = soloNombre
                ? ` is-nombre${abiertos || leer ? '' : ' is-vacio'}`
                : abiertos ? (leer ? ' is-doble' : '') : leer ? ' is-solo-leer' : ' is-vacio';
            el.className = `marcador${clase}${m.rotulo ? ' is-rotulo' : ''}`;
            el.href = m.href;
            m.alza = 7;   // lo que sobresale la punta del cartel sobre la cabeza de la chincheta o el punto
            el.style.setProperty('--alza', `${m.alza}px`);
            if (m.ocultarNombre) el.dataset.nombreOculto = '';
            if (m.actual) el.setAttribute('aria-current', 'true');
            el.setAttribute('aria-label', `${m.nombre}: ${ambas(m.k)}`);
            el.title = m.ocultarNombre ? '' : ambas(m.k);
            el.innerHTML = soloNombre
                ? `<span class="nombre">${esc(m.nombre)}</span>`
                : `${abiertos ? `<span class="cifra">${GENTE}${corto(abiertos)}</span>` : !leer ? `<span class="cifra">0</span>` : ''}${leer ? `<span class="leer">${LIBRO}${corto(leer)}</span>` : ''}<span class="nombre">${esc(m.nombre)}</span>`;
            el.addEventListener('pointerenter', () => renderer.resaltar(m.id));
            el.addEventListener('pointerleave', () => renderer.resaltar(null));
            el.addEventListener('focus', () => renderer.resaltar(m.id));
            el.addEventListener('blur', () => renderer.resaltar(null));
            capa.appendChild(el);
            marcadores.push({ ...m, el });
        }
        // Medidas una sola vez (no cambian): así colocarlos en cada fotograma no obliga a recalcular la página
        marcadores.forEach((m) => { m.w = m.el.offsetWidth || 40; m.h = m.el.offsetHeight || 32; });
        posicionar();
    }

    function posicionar() {
        if (!marcadores.length) return;
        // y = centro del marcador (los normales cuelgan encima de su punto; los rótulos van centrados en él)
        const pos = marcadores.map((m) => {
            const p = renderer.aPantalla(m.punto[0], m.punto[1], m.rotulo);
            return { m, x: p.x, y: m.rotulo ? p.y : p.y - m.alza - m.h / 2, ax: p.x, visible: p.visible, w: m.w, h: m.h };
        });
        // Separación sencilla para que no se pisen (solo se mueven lo justo). La provincia abierta no se mueve:
        // la cámara la deja en el centro del hueco y es la que no puede esconderse; se apartan las demás
        for (let it = 0; it < 10; it++) {
            for (let i = 0; i < pos.length; i++) for (let j = i + 1; j < pos.length; j++) {
                const a = pos[i], b = pos[j];
                const dx = b.x - a.x, dy = b.y - a.y, mx = (a.w + b.w) / 2 + 4 - Math.abs(dx), my = (a.h + b.h) / 2 + 6 - Math.abs(dy);
                if (mx > 0 && my > 0) {
                    const fa = a.m.actual ? 0 : b.m.actual ? 2 : 1, fb = 2 - fa;
                    if (my < mx) { const s = ((dy >= 0 ? 1 : -1) * my) / 2; a.y -= s * fa; b.y += s * fb; } else { const s = ((dx >= 0 ? 1 : -1) * mx) / 2; a.x -= s * fa; b.x += s * fb; }
                }
            }
        }
        // Un marcador que pisaría el texto, la hoja o «Ver lista» no se enseña (sigue en «Ver lista»)
        const ob = obstaculos(), metidos = [];
        // La provincia abierta, la primera: es la que tiene que verse siempre
        for (const p of pos.sort((a, b) => !!b.m.actual - !!a.m.actual)) {
            // Si el punto está en pantalla pero la separación ha sacado el marcador por un lado, se mete en el borde
            const antes = p.x;
            if (p.ax >= 0 && p.ax <= ob.w) p.x = Math.min(Math.max(p.x, p.w / 2 + 4), ob.w - p.w / 2 - 4);
            const x0 = p.x - p.w / 2, x1 = p.x + p.w / 2, y0 = p.y - p.h / 2, y1 = p.y + p.h / 2 + (p.m.rotulo ? 0 : p.m.alza);
            const ya = p.m.rotulo ? p.y : p.y + p.m.alza + p.h / 2;     // de vuelta al punto que señala
            const fuera = x0 < 0 || y0 < 0 || x1 > ob.w || y1 > ob.h;
            const tapado = ob.lista.some((o) => x0 < o.x1 + 4 && x1 > o.x0 - 4 && y0 < o.y1 + 4 && y1 > o.y0 - 4);
            // Con una provincia abierta, la que al meterse en el borde pisa a otra no se enseña (móvil: sigue en «Ver lista»)
            const pisa = estado.nivel === 'provincia' && metidos.some((o) => Math.abs(o.x - p.x) < (o.w + p.w) / 2 && Math.abs(o.y - p.y) < (o.h + p.h) / 2);
            if ((p.x !== antes || p.m.actual) && !pisa) metidos.push(p);
            // Solo se toca el DOM si algo cambia (posición al décimo de píxel, o visibilidad)
            const t = `${p.x.toFixed(1)}px ${ya.toFixed(1)}px`, vis = p.visible && !fuera && !tapado && !pisa ? '' : 'hidden';
            if (p.m.t !== t) {
                p.m.el.style.translate = t; p.m.t = t;
                // Arriba del todo, el nombre que sale al señalarlo va debajo: encima lo taparía la cabecera
                p.m.el.classList.toggle('is-bajo', y0 < 44);
            }
            if (p.m.vis !== vis) { p.m.el.style.visibility = vis; p.m.vis = vis; }
        }
    }

    // Aparecen con un escalonado corto; en la entrada, cada uno cuando su pieza ya ha subido
    function mostrarMarcadores(retraso = (m, i) => i * 28) {
        if (reducir.matches) return;
        marcadores.forEach((m, i) => m.el.animate([{ opacity: 0, scale: '0.85' }, { opacity: 1, scale: '1' }], { duration: 240, delay: retraso(m, i), easing: 'cubic-bezier(0.23, 1, 0.32, 1)', fill: 'backwards' }));
    }

    /* ── Titular, ruta y resumen ── */
    const deporteActual = () => M.DEPORTES.find((d) => d.slug === estado.deporte);
    function pintarCabecera() {
        const com = estado.com && M.porId[estado.com], prov = estado.prov && M.provinciaPorSlug[estado.prov];
        const dep = deporteActual();
        ruta.hidden = estado.nivel === 'espana';
        ruta.querySelector('ol').innerHTML = [
            '<li><a href="#/">España</a></li>',
            com ? `<li><a href="${rutaCom(com)}" ${estado.nivel === 'comunidad' || com.unica ? 'aria-current="page"' : ''}>${esc(com.nombre)}</a></li>` : '',
            prov && !com.unica ? `<li><a href="${rutaProv(prov)}" aria-current="page">${esc(prov.nombre)}</a></li>` : '',
        ].join('');
        const marco = h1.querySelector('.titulo-marco');
        const texto = estado.nivel === 'espana' ? 'Dónde se juega' : com.nombre;
        if (marco.textContent !== texto) marco.textContent = texto;
        // Una línea por cifra, cada una con la misma marca que en los carteles (así hacen de leyenda)
        // Las mismas dos palabras que las pestañas de la hoja («Para jugar» / «Para leer»), siempre las dos líneas
        const linea = (icono, n, texto, ayuda) => `<li${n ? '' : ' class="es-cero"'} title="${ayuda}"><i class="fa-solid ${icono} marca" aria-hidden="true"></i><span class="score">${n}</span><span>${texto}</span></li>`;
        const pintar = (k, pista) => {
            resumen.innerHTML = `<ul>${linea('fa-user-plus', k.abiertos, 'para jugar', 'Convocatorias con plazas libres y equipos que buscan rival')}${linea('fa-book-open', k.leer, 'para leer', 'Crónicas y debates recientes')}</ul><p class="resumen-nota">Convocatorias y retos · crónicas y debates${pista ? ` · ${pista}` : ''}</p>`;
        };
        if (estado.nivel === 'espana') {
            const todas = M.comunidades.map((c) => M.cifrasComunidad(c, estado.deporte));
            const suma = (campo) => todas.reduce((s, k) => s + k[campo], 0);
            pintar({ abiertos: suma('abiertos'), leer: suma('leer') }, 'Elige una comunidad.');
        } else {
            const k = M.cifrasComunidad(com, estado.deporte);
            const pista = com.unica ? '' : !k.abiertos && !k.leer && dep ? 'Prueba con otro deporte.' : 'Elige una provincia.';
            pintar(k, pista);
        }
    }

    /* ── Hoja de la provincia: cabecera con las cifras; filas pintadas por el servidor ── */
    const filasGuardadas = new Map();
    let pedidoHoja = 0;
    function urlFilas(prov) {
        const u = new URL(urls.provincia.replace('__provincia__', prov.slug), location.href);
        u.searchParams.set('pestana', estado.pestana);
        if (estado.deporte !== 'todos') u.searchParams.set('deporte', estado.deporte);
        return u.toString();
    }
    function pedirFilas(url) {
        if (!filasGuardadas.has(url)) {
            const p = fetch(url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then((r) => { if (!r.ok) throw new Error(r.status); return r.text(); });
            p.catch(() => filasGuardadas.delete(url));
            filasGuardadas.set(url, p);
        }
        return filasGuardadas.get(url);
    }
    const esqueleto = () => `<div aria-hidden="true">${'<div class="skeleton-row"><div class="mapa-esqueleto"><div class="skeleton"></div><div class="skeleton"></div></div></div>'.repeat(3)}</div>`;

    function pintarHoja() {
        const prov = M.provinciaPorSlug[estado.prov], com = M.porId[estado.com];
        const k = M.cifrasProvincia(prov, estado.deporte);
        const dep = deporteActual();
        const frase = k.abiertos
            ? `${k.convocatorias ? `Faltan jugadores en <span class="score">${k.convocatorias}</span> ${k.convocatorias === 1 ? 'partido' : 'partidos'}` : 'Ahora no faltan jugadores'}${k.rival ? ` y ${plural(k.rival, 'equipo busca', 'equipos buscan')} rival` : ''}.${k.plazas ? ` Quedan <span class="score">${k.plazas}</span> ${k.plazas === 1 ? 'plaza libre' : 'plazas libres'}.` : ''}`
            : `Nadie busca gente${dep ? ` de ${dep.nombre.toLowerCase()}` : ''} en ${esc(prov.nombre)} ahora mismo.`;
        // «Publicar en X» abre «Crear post» con la provincia puesta y el tipo de la pestaña (se puede cambiar)
        const tipo = estado.pestana === 'leer' ? 'cronica' : 'faltan-jugadores';
        const publicar = conSesion
            ? `<a class="btn btn-primary btn-sm" href="${esc(urls.publicar.replace('__provincia__', prov.slug).replace('__tipo__', tipo))}"><i class="fa-solid fa-plus" aria-hidden="true"></i>Publicar en ${esc(prov.nombre)}</a>`
            : `<a class="btn btn-primary btn-sm" href="${esc(urls.publicar)}"><i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>Inicia sesión para publicar</a>`;
        // Bajo el nombre, la comunidad (si no se llama igual) y si es la tuya
        const donde = [prov.nombre !== com.nombre && com.nombre, M.miProvincia === prov && 'Tu provincia'].filter(Boolean).join('. ');
        const volver = com.unica ? { href: '#/', nombre: 'España' } : { href: rutaCom(com), nombre: com.nombre };
        // Provincia sin nada: sin pestañas vacías, solo la invitación
        const nada = prov.total === 0;
        hoja.innerHTML = `<span class="asa" aria-hidden="true"></span>
            <div class="hoja-cabeza${nada ? ' is-vacia' : ''}"><div class="fila"><div>
                <h2 class="display" id="hoja-titulo" tabindex="-1">${esc(prov.nombre)}</h2>
                ${donde ? `<p class="donde">${esc(donde)}</p>` : ''}</div>
                <a class="icon-btn" href="${volver.href}" aria-label="Cerrar ${esc(prov.nombre)} y volver a ${esc(volver.nombre)}" title="Cerrar (Esc)"><i class="fa-solid fa-xmark" aria-hidden="true"></i></a></div>
                ${nada ? '' : `<p class="resumen">${frase}</p>
                <div class="segmented" role="tablist" aria-label="Qué ver">
                    <button type="button" role="tab" id="tab-jugar" aria-controls="panel-hoja" aria-selected="${estado.pestana === 'jugar'}" tabindex="${estado.pestana === 'jugar' ? 0 : -1}" data-pestana="jugar">Para jugar<span class="cuenta">${k.abiertos}</span></button>
                    <button type="button" role="tab" id="tab-leer" aria-controls="panel-hoja" aria-selected="${estado.pestana === 'leer'}" tabindex="${estado.pestana === 'leer' ? 0 : -1}" data-pestana="leer">Para leer<span class="cuenta">${k.leer}</span></button>
                </div>`}</div>
            ${nada
                ? `<div class="hoja-cuerpo"><div class="hoja-nada"><p class="display">Aún no hay nada aquí.</p><p>Publica el primero: una convocatoria, una crónica o un debate de ${esc(prov.nombre)}.</p>${publicar}</div></div>`
                : `<div class="hoja-cuerpo" id="panel-hoja" role="tabpanel" aria-labelledby="tab-${estado.pestana}" aria-busy="true" data-volando>${esqueleto()}</div>
            <div class="hoja-pie"><span>Al abrir un post te apuntas o comentas allí.</span>${publicar}</div>`}`;
        if (nada) return;
        const cambiar = (p) => { estado.pestana = p; pintarHoja(); hoja.querySelector(`#tab-${p}`).focus(); };
        hoja.querySelectorAll('[role=tab]').forEach((b) => b.addEventListener('click', () => cambiar(b.dataset.pestana)));
        hoja.querySelector('[role=tablist]').addEventListener('keydown', (e) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(e.key)) return;
            e.preventDefault();
            cambiar(e.key === 'Home' ? 'jugar' : e.key === 'End' ? 'leer' : estado.pestana === 'jugar' ? 'leer' : 'jugar');
        });
        cargarFilas(prov);
    }

    // Las filas entran cuando la cámara ya ha llegado: maquetarlas en pleno vuelo lo frenaría
    function cargarFilas(prov) {
        const yo = ++pedidoHoja, url = urlFilas(prov), cuerpo = () => hoja.querySelector('#panel-hoja');
        // El brillo del esqueleto, solo si las filas tardan más que el vuelo (animarlo en pleno vuelo da un tirón)
        vuelo.then(() => { if (yo === pedidoHoja) cuerpo()?.removeAttribute('data-volando'); });
        Promise.all([pedirFilas(url), vuelo])
            .then(([html]) => {
                if (yo !== pedidoHoja || !cuerpo()) return;
                cuerpo().innerHTML = html;
                cuerpo().removeAttribute('aria-busy');
            })
            .catch(() => {
                if (yo !== pedidoHoja || !cuerpo()) return;
                cuerpo().removeAttribute('aria-busy');
                cuerpo().innerHTML = '<div class="hoja-error"><p>No se han podido cargar los posts de esta provincia.</p><button type="button" class="btn btn-secondary btn-sm">Reintentar</button></div>';
                cuerpo().querySelector('button').addEventListener('click', () => cargarFilas(prov));
            });
    }

    /* ── Navegación por #ruta ── */
    function ir(hash) { if (location.hash === hash) aplicarHash(); else location.hash = hash; }
    function aplicarHash(primera = false) {
        const [cs, sp] = location.hash.replace(/^#\/?/, '').split('/').map((p) => decodeURIComponent(p || ''));
        const com = M.comunidades.find((c) => c.slug === cs);
        // En una comunidad de una sola provincia no hay nivel intermedio: #/asturias es #/asturias/asturias
        const prov = com && (com.unica ?? com.provincias.find((p) => p.slug === sp));
        if (prov && location.hash !== rutaProv(prov)) history.replaceState(history.state, '', rutaProv(prov));
        const antes = { ...estado };
        // Antes de rehacer los marcadores: si el foco está en uno, al cambiar de nivel pasa al titular
        const focoDentro = !primera && (!document.activeElement || document.activeElement === document.body || !!document.activeElement.closest('.marcadores, .ruta, .lista, .hoja'));
        estado.nivel = prov ? 'provincia' : com ? 'comunidad' : 'espana';
        estado.com = com ? com.id : null;
        estado.prov = prov ? prov.slug : null;
        // Si no hay partidos pero sí algo que leer, la hoja se abre directamente en «Para leer»
        if (antes.prov !== estado.prov) {
            const k = prov && M.cifrasProvincia(prov, estado.deporte);
            estado.pestana = k && !k.abiertos && k.leer ? 'leer' : 'jugar';
        }
        const abrir = estado.nivel === 'provincia';
        const cambiaHoja = abrir !== hoja.classList.contains('is-abierta');
        const vista = estado.nivel === 'espana' ? { nivel: 'espana', bbox: M.BBOX_ESPANA }
            : estado.nivel === 'comunidad' ? { nivel: 'comunidad', com: com.id, bbox: com.bbox }
                : { nivel: 'provincia', com: com.id, provincia: prov.codigo, bbox: prov.bbox };
        const mismoSitio = antes.nivel === estado.nivel && antes.com === estado.com && antes.prov === estado.prov;
        // El vuelo (si lo hay) se conoce antes de pintar la hoja: sus filas esperan a que acabe
        let soltar = () => {};
        vuelo = primera || mismoSitio ? Promise.resolve() : new Promise((ok) => (soltar = ok));
        if (abrir && (cambiaHoja || antes.prov !== estado.prov || primera)) pintarHoja();
        hoja.classList.toggle('is-abierta', abrir);
        hoja.setAttribute('aria-hidden', String(!abrir));
        hoja.inert = !abrir;
        raiz.dataset.nivel = estado.nivel;
        olvidarObstaculos();
        document.title = `${estado.nivel === 'espana' ? 'Mapa' : (prov ?? com).nombre} · ${tituloBase}`;
        pintarCabecera();
        if (mismoSitio && !primera) { crearMarcadores(); renderer.recolorear(); return; }
        // Primera pintura: sin vuelo y con los marcadores ya puestos (la entrada los enseña)
        if (primera) { renderer.ver(vista, { instante: true }); crearMarcadores(); return; }
        // Si cambia solo la provincia dentro de la misma comunidad, los marcadores se quedan y cambia cuál está marcado
        const mismosMarcadores = antes.com === estado.com && antes.nivel !== 'espana' && estado.nivel !== 'espana';
        if (!mismosMarcadores) { capa.replaceChildren(); marcadores = []; }
        const espera = cambiaHoja && abrir && !reducir.matches ? 60 : 0;
        setTimeout(() => {
            const p = renderer.ver(vista);
            if (mismosMarcadores) crearMarcadores();
            p.then(() => {
                soltar();
                if (!mismosMarcadores) { crearMarcadores(); mostrarMarcadores(); }
            });
        }, espera);
        // Foco: a la hoja al abrir; al cerrar, al marcador de la provincia; al cambiar de nivel, al titular
        if (abrir) requestAnimationFrame(() => hoja.querySelector('#hoja-titulo')?.focus({ preventScroll: true, focusVisible: conTeclado }));
        else if (antes.nivel === 'provincia' && estado.nivel === 'comunidad') {
            // Al marcador de la provincia que se cerró; si queda tapado (móvil), al titular
            setTimeout(() => {
                const m = capa.querySelector(`a[href$="/${antes.prov}"]`);
                (m && m.style.visibility !== 'hidden' ? m : h1).focus({ preventScroll: true });
            }, 80);
        }
        else if (focoDentro || antes.nivel === 'provincia') h1.focus({ preventScroll: true });
    }
    addEventListener('hashchange', () => aplicarHash());

    /* ── Filtro de deporte ── */
    const tira = $('#deportes');
    tira.innerHTML = [{ slug: 'todos', nombre: 'Todos' }, ...M.DEPORTES]
        .map((d) => `<button type="button" class="filter-chip ${d.icono ? `cat cat-${esc(d.slug)}` : ''}" data-dep="${esc(d.slug)}" aria-pressed="${d.slug === 'todos'}">${d.icono ? `<i class="fa-solid ${esc(d.icono)}" aria-hidden="true"></i>` : ''}${esc(d.nombre)}</button>`)
        .join('');
    tira.addEventListener('click', (e) => {
        const b = e.target.closest('[data-dep]');
        if (!b) return;
        estado.deporte = b.dataset.dep;
        tira.querySelectorAll('[data-dep]').forEach((x) => x.setAttribute('aria-pressed', String(x === b)));
        pintarCabecera(); olvidarObstaculos(); renderer.recolorear(); crearMarcadores();
        if (estado.nivel === 'provincia') pintarHoja();
        if (!lista.hidden) pintarLista();
    });

    /* ── Buscador «Ir a una provincia» (también por su comunidad, sus islas o sus ciudades grandes) ── */
    const campo = $('#buscar'), opciones = $('#buscar-lista');
    let activa = -1, resultados = [];
    const cerrarOpciones = () => { opciones.hidden = true; campo.setAttribute('aria-expanded', 'false'); campo.removeAttribute('aria-activedescendant'); };
    function pintarOpciones() {
        const q = normal(campo.value.trim());
        if (q.length < 2) { resultados = []; cerrarOpciones(); return; }
        // Primero las que empiezan por lo escrito; después por otro nombre («Vigo» → Pontevedra) y por su
        // comunidad. Con el mismo orden, alfabético
        resultados = M.PROVINCIAS.map((p) => {
            const otro = p.otros.find((o) => normal(o).startsWith(q)) ?? p.otros.find((o) => normal(o).includes(q));
            const nombre = normal(p.nombre);
            const orden = nombre.startsWith(q) ? 0 : otro && normal(otro).startsWith(q) ? 1 : nombre.includes(q) ? 2 : otro ? 3 : normal(M.porId[p.com].nombre).includes(q) ? 4 : 9;
            return { p, orden, otro: orden === 1 || orden === 3 ? otro : null };
        }).filter((r) => r.orden < 9)
            .sort((a, b) => a.orden - b.orden || a.p.nombre.localeCompare(b.p.nombre, 'es'))
            .slice(0, 9);
        activa = resultados.length ? 0 : -1;
        opciones.innerHTML = resultados.length
            ? resultados.map(({ p, otro }, i) => `<li role="option" id="op-${esc(p.slug)}" aria-selected="${i === activa}" data-provincia="${esc(p.slug)}"><span>${esc(p.nombre)}</span><small>${esc(otro ?? M.porId[p.com].nombre)}</small></li>`).join('')
            : '<li class="vacio" role="option" aria-disabled="true" aria-selected="false">No la encontramos. Escribe la provincia.</li>';
        opciones.hidden = false;
        campo.setAttribute('aria-expanded', 'true');
        if (activa >= 0) campo.setAttribute('aria-activedescendant', `op-${resultados[activa].p.slug}`);
        else campo.removeAttribute('aria-activedescendant');
    }
    function elegir(p) { campo.value = ''; cerrarOpciones(); campo.blur(); ir(rutaProv(p)); }
    campo.addEventListener('input', pintarOpciones);
    campo.addEventListener('keydown', (e) => {
        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            if (!resultados.length) return;
            e.preventDefault();
            activa = (activa + (e.key === 'ArrowDown' ? 1 : -1) + resultados.length) % resultados.length;
            opciones.querySelectorAll('[role=option]').forEach((o, i) => o.setAttribute('aria-selected', String(i === activa)));
            campo.setAttribute('aria-activedescendant', `op-${resultados[activa].p.slug}`);
        } else if (e.key === 'Enter' && activa >= 0) { e.preventDefault(); elegir(resultados[activa].p); }
        else if (e.key === 'Escape') { e.stopPropagation(); campo.value = ''; cerrarOpciones(); }
    });
    opciones.addEventListener('pointerdown', (e) => {
        const o = e.target.closest('[data-provincia]');
        if (o) { e.preventDefault(); elegir(M.provinciaPorSlug[o.dataset.provincia]); }
    });
    campo.addEventListener('blur', () => setTimeout(cerrarOpciones, 120));

    /* ── «Mi provincia» (la del perfil; nunca la ubicación del dispositivo) ── */
    $('#mi-provincia')?.addEventListener('click', () => { if (M.miProvincia) ir(rutaProv(M.miProvincia)); });

    /* ── Lista alternativa ── */
    const lista = $('#lista'), botonLista = $('#ver-lista');
    function pintarLista() {
        const orden = M.comunidades.map((c) => ({ c, k: M.cifrasComunidad(c, estado.deporte) })).sort((a, b) => b.k.abiertos - a.k.abiertos || b.k.leer - a.k.leer || a.c.nombre.localeCompare(b.c.nombre, 'es'));
        // Las mismas reglas que los carteles: verde lo que busca gente, el libro lo que se lee y el 0 solo si no hay nada
        const cifras = (k) => `<span class="lista-cifras" aria-hidden="true">${k.abiertos || !k.leer ? `<span class="score${k.abiertos ? '' : ' es-cero'}">${k.abiertos}</span>` : ''}${k.leer ? `<span class="leer">${LIBRO}${k.leer}</span>` : ''}</span><span class="sr-only">, ${ambas(k)}</span>`;
        lista.innerHTML = `<div class="lista-dentro"><h2 class="display" id="lista-titulo" tabindex="-1">Todas las comunidades</h2>${orden.map(({ c, k }) => `
            <section class="lista-com" aria-labelledby="lc-${c.id}"><h3 class="display" id="lc-${c.id}"><span>${esc(c.nombre)}</span>${cifras(k)}</h3>
            <ul class="lista-provincias">${c.provincias.map((p) => `<li><button type="button" data-ir="${esc(rutaProv(p))}">${esc(p.nombre)} ${cifras(M.cifrasProvincia(p, estado.deporte))}</button></li>`).join('')}</ul></section>`).join('')}</div>`;
    }
    function verLista(si) {
        lista.hidden = !si;
        raiz.classList.toggle('con-lista', si);
        botonLista.setAttribute('aria-pressed', String(si));
        botonLista.querySelector('span').textContent = si ? 'Ver mapa' : 'Ver lista';
        botonLista.querySelector('i').className = `fa-solid ${si ? 'fa-map' : 'fa-list'}`;
        olvidarObstaculos();
        if (si) {
            // La lista ocupa el sitio del mapa: el texto, los filtros y el botón «Ver mapa» siguen a la vista
            const r = raiz.getBoundingClientRect(), h = $('.hud').getBoundingClientRect();
            lista.style.inset = r.width >= 768 ? `0 0 0 ${Math.round(h.right - r.left + 16)}px` : `${Math.round(h.bottom - r.top + 8)}px 0 0 0`;
            pintarLista();
            $('#lista-titulo').focus({ focusVisible: conTeclado });
        }
    }
    botonLista.addEventListener('click', () => verLista(lista.hidden));
    lista.addEventListener('click', (e) => {
        const b = e.target.closest('[data-ir]');
        if (b) { verLista(false); ir(b.dataset.ir); }
    });

    /* ── Teclado: Esc sube un nivel (salvo escribiendo o con un diálogo abierto, como la búsqueda rápida o el bot) ── */
    addEventListener('keydown', (e) => {
        if (e.key !== 'Escape' || e.defaultPrevented || e.target.matches('input, textarea, select')) return;
        const hayDialogo = [...document.querySelectorAll('[role="dialog"]')].some(
            (d) => !d.inert && d.getAttribute('aria-hidden') !== 'true' && getComputedStyle(d).visibility !== 'hidden' && d.getClientRects().length > 0
        );
        if (hayDialogo) return;
        if (!lista.hidden) {
            verLista(false);
            botonLista.focus({ focusVisible: conTeclado });
            return;
        }
        if (estado.nivel === 'espana') return;
        const com = M.porId[estado.com];
        ir(estado.nivel === 'provincia' && !com.unica ? rutaCom(com) : '#/');
    });

    /* ── Tema: el botón de la cabecera cambia la clase dark de <html>; la maqueta relee los colores ── */
    new MutationObserver(() => { renderer.tema?.(); renderer.recolorear(); })
        .observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });

    let rz;
    addEventListener('resize', () => {
        clearTimeout(rz);
        rz = setTimeout(() => { olvidarObstaculos(); renderer.redimensionar(); posicionar(); }, 80);
    });
    // Las fuentes pueden llegar después de la primera pintura y cambiar la altura del texto
    document.fonts?.ready.then(() => { olvidarObstaculos(); renderer.redimensionar(); posicionar(); });

    // Primera pintura. En España, la entrada de la maqueta: cada cifra aparece cuando su pieza ha subido
    aplicarHash(true);
    const entrada = estado.nivel === 'espana' && !reducir.matches ? renderer.entrada?.() : null;
    if (entrada) mostrarMarcadores((m) => entrada.retraso(m.id));
    else mostrarMarcadores();
    if (!entrada) renderer.precalentar?.();
    performance.mark('mapa-interactivo');
    (entrada ? entrada.fin : Promise.resolve()).then(() => performance.mark('mapa-entrada-fin'));
    return { estado };
}
