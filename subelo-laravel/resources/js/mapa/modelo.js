/* Modelo del mapa: geometría (proyección, recuadros de Canarias, Ceuta y Melilla) y cifras por provincia.
   Las cifras llegan agregadas del servidor (App\Support\Mapa::datos): nunca posts sueltos ni direcciones. */

// Ceuta y Melilla van en recuadro, como en los atlas: ampliadas ×6 y un poco separadas de la costa
// (a su tamaño real serían un punto). Canarias ya viene desplazada en los datos.
const INSETS = { 18: { escala: 6, mover: [0, 44] }, 19: { escala: 6, mover: [0, 0] } };

// Proyección (la misma que generó espana.js)
const COS = Math.cos((40 * Math.PI) / 180);
const K = 100;
const CAN = { lon: 5.6, lat: 7.25 };
export function proyectar(lon, lat) {
    if (lat < 30) {
        lon += CAN.lon;
        lat += CAN.lat;
    }
    return [(lon + 3.7) * COS * K, -(lat - 40) * K];
}

// Dónde va el marcador de cada comunidad (lon, lat): en su zona central y sin pisar a la vecina
const ANCLAS = {
    '01': [-4.7, 37.45], '02': [-0.75, 41.45], '03': [-5.95, 43.25], '04': [2.95, 39.6], '05': [-15.6, 28.35], '06': [-4.0, 43.15],
    '07': [-4.6, 41.75], '08': [-3.0, 39.5], '09': [1.55, 41.85], 10: [-0.55, 39.45], 11: [-6.15, 39.15], 12: [-7.95, 42.8],
    13: [-3.7, 40.45], 14: [-1.45, 38.0], 15: [-1.6, 42.75], 16: [-2.6, 43.12], 17: [-2.5, 42.27], 18: [-5.32, 35.85], 19: [-2.95, 35.25],
};

// El marcador de una provincia va en el centro de su pieza más grande; en Las Palmas, en Gran Canaria
// (Fuerteventura es mayor, pero nadie la busca ahí)
const ANCLAS_PROVINCIA = { 35: [-15.6, 27.95] };

export const slug = (t) => t.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');

const area = (r) => r.reduce((s, p, i) => {
    const q = r[(i + 1) % r.length];
    return s + p[0] * q[1] - q[0] * p[1];
}, 0) / 2;

function centroide(r) {
    let x = 0, y = 0, a = 0;
    r.forEach((p, i) => {
        const q = r[(i + 1) % r.length], c = p[0] * q[1] - q[0] * p[1];
        a += c; x += (p[0] + q[0]) * c; y += (p[1] + q[1]) * c;
    });
    return [x / (3 * a), y / (3 * a)];
}

function dentro(anillo, u, v) {
    let si = false;
    for (let i = 0, j = anillo.length - 1; i < anillo.length; j = i++) {
        const [xi, yi] = anillo[i], [xj, yj] = anillo[j];
        if (yi > v !== yj > v && u < ((xj - xi) * (v - yi)) / (yj - yi) + xi) si = !si;
    }
    return si;
}

export function bboxDe(puntos, minimo = 0) {
    let x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
    for (const [x, y] of puntos) {
        x0 = Math.min(x0, x); y0 = Math.min(y0, y); x1 = Math.max(x1, x); y1 = Math.max(y1, y);
    }
    const cx = (x0 + x1) / 2, cy = (y0 + y1) / 2, w = Math.max(minimo, x1 - x0), h = Math.max(minimo, y1 - y0);
    return [cx - w / 2, cy - h / 2, cx + w / 2, cy + h / 2];
}

// Curvas de la web: --ease-in-out-strong (0.77,0,0.175,1) y --ease-out-strong (0.23,1,0.32,1)
function bezier(x1, y1, x2, y2) {
    const A = (a, b) => 1 - 3 * b + 3 * a, B = (a, b) => 3 * b - 6 * a, C = (a) => 3 * a;
    const f = (t, a, b) => ((A(a, b) * t + B(a, b)) * t + C(a)) * t;
    const d = (t, a, b) => 3 * A(a, b) * t * t + 2 * B(a, b) * t + C(a);
    return (x) => {
        if (x <= 0 || x >= 1) return x;
        let t = x;
        for (let i = 0; i < 6; i++) {
            const e = f(t, x1, x2) - x, dd = d(t, x1, x2);
            if (Math.abs(dd) < 1e-6) break;
            t -= e / dd;
        }
        return f(t, y1, y2);
    };
}
export const CURVAS = { inOut: bezier(0.77, 0, 0.175, 1), out: bezier(0.23, 1, 0.32, 1), suave: bezier(0.65, 0, 0.35, 1) };

export const reducir = matchMedia('(prefers-reduced-motion: reduce)');
export const esOscuro = () => document.documentElement.classList.contains('dark');

/**
 * @param {object} GEO   límites del IGN (espana.js)
 * @param {object} datos lo que pinta MapaController (provincias, deportes, cifras, miProvincia)
 */
export function crearModelo(GEO, datos) {
    // Recuadros de Ceuta y Melilla (se aplican una vez sobre los polígonos)
    for (const [id, ins] of Object.entries(INSETS)) {
        const com = GEO.comunidades.find((c) => c.id === id);
        const pts = com.poligonos.flatMap((p) => p[0]);
        const xs = pts.map((p) => p[0]), ys = pts.map((p) => p[1]);
        ins.centro = [(Math.min(...xs) + Math.max(...xs)) / 2, (Math.min(...ys) + Math.max(...ys)) / 2];
    }
    const enInset = (com, [x, y]) => {
        const ins = INSETS[com];
        if (!ins) return [x, y];
        return [ins.centro[0] + (x - ins.centro[0]) * ins.escala + ins.mover[0], ins.centro[1] + (y - ins.centro[1]) * ins.escala + ins.mover[1]];
    };
    const transformar = (pols, com) => pols.forEach((p) => p.forEach((anillo) => anillo.forEach((q, i) => (anillo[i] = enInset(com, q)))));
    if (!GEO.transformado) {
        GEO.comunidades.forEach((c) => INSETS[c.id] && transformar(c.poligonos, c.id));
        GEO.provincias.forEach((p) => INSETS[p.comunidad] && transformar(p.poligonos, p.comunidad));
        GEO.transformado = true;
    }

    const DEPORTES = datos.deportes.map(([id, s, nombre, icono]) => ({ id, slug: s, nombre, icono }));
    const deportePorId = Object.fromEntries(DEPORTES.map((d) => [d.id, d]));

    const comunidades = GEO.comunidades.map((c) => ({ ...c, slug: slug(c.nombre), provincias: [] }));
    const porId = Object.fromEntries(comunidades.map((c) => [c.id, c]));

    // Los límites (GEO) y los nombres de la web se unen por el código del INE
    const limites = Object.fromEntries(GEO.provincias.map((p) => [p.id, p]));
    const PROVINCIAS = datos.provincias.filter(([, codigo]) => limites[codigo]).map(([id, codigo, nombre, s, otros]) => {
        const { comunidad: com, poligonos } = limites[codigo];
        const mayor = poligonos.reduce((a, b) => (Math.abs(area(b[0])) > Math.abs(area(a[0])) ? b : a))[0];
        const ancla = ANCLAS_PROVINCIA[codigo];
        return {
            id, codigo, nombre, slug: s, com, poligonos, filas: [], total: 0,
            otros: otros ? otros.split(', ') : [],
            punto: ancla ? proyectar(...ancla) : centroide(mayor),
        };
    });
    const provinciaPorId = Object.fromEntries(PROVINCIAS.map((p) => [p.id, p]));
    const provinciaPorCodigo = Object.fromEntries(PROVINCIAS.map((p) => [p.codigo, p]));
    const provinciaPorSlug = Object.fromEntries(PROVINCIAS.map((p) => [p.slug, p]));
    for (const [provincia, deporte, tipo, n, libres] of datos.cifras) {
        const p = provinciaPorId[provincia];
        if (!p) continue;
        p.filas.push({ dep: deportePorId[deporte]?.slug ?? null, tipo, n, libres });
        p.total += n;
    }
    PROVINCIAS.forEach((p) => {
        // Encuadre de una provincia: ella y un poco de lo que la rodea
        const [x0, y0, x1, y1] = bboxDe(p.poligonos.flatMap((q) => q[0])), w = Math.max(150, (x1 - x0) * 1.25), h = Math.max(115, (y1 - y0) * 1.25);
        p.bbox = [(x0 + x1 - w) / 2, (y0 + y1 - h) / 2, (x0 + x1 + w) / 2, (y0 + y1 + h) / 2];
        porId[p.com].provincias.push(p);
    });
    comunidades.forEach((c) => {
        c.provincias.sort((a, b) => a.nombre.localeCompare(b.nombre, 'es'));
        // Madrid, Asturias, Murcia…: comunidad y provincia son lo mismo, se abre su hoja directamente
        c.unica = c.provincias.length === 1 ? c.provincias[0] : null;
    });

    // Provincia de una comunidad en un punto del mapa (en el canto de la pieza, la más cercana)
    function provinciaEn(comId, u, v) {
        const lista = porId[comId].provincias, lejos = (p) => (p.punto[0] - u) ** 2 + (p.punto[1] - v) ** 2;
        return lista.find((p) => p.poligonos.some((pol) => dentro(pol[0], u, v)))
            ?? lista.reduce((a, b) => (lejos(b) < lejos(a) ? b : a));
    }

    // Cifras con el filtro de deporte ('todos' o un slug)
    function cifrasProvincia(p, deporte = 'todos') {
        const k = { abiertos: 0, convocatorias: 0, rival: 0, plazas: 0, leer: 0 };
        for (const f of p.filas) {
            if (deporte !== 'todos' && f.dep !== deporte) continue;
            if (f.tipo === 'c') { k.convocatorias += f.n; k.plazas += f.libres; }
            else if (f.tipo === 'r') k.rival += f.n;
            else k.leer += f.n;
        }
        k.abiertos = k.convocatorias + k.rival;
        return k;
    }
    function cifrasComunidad(com, deporte = 'todos') {
        return com.provincias.map((p) => cifrasProvincia(p, deporte)).reduce(
            (a, b) => ({ abiertos: a.abiertos + b.abiertos, plazas: a.plazas + b.plazas, leer: a.leer + b.leer }),
            { abiertos: 0, plazas: 0, leer: 0 },
        );
    }
    // Tono de 0 a 4 según lo abierto (raíz cuadrada: Madrid no deja a las demás en blanco). Sin partidos
    // pero con algo que leer, el primer tono: no está vacía
    const tono = (k, max) => (k.abiertos === 0 ? (k.leer ? 1 : 0) : Math.max(1, Math.min(4, Math.ceil(Math.sqrt(k.abiertos / max) * 4))));
    function tonoDe(comId, deporte = 'todos') {
        const max = Math.max(1, ...comunidades.map((c) => cifrasComunidad(c, deporte).abiertos));
        return tono(cifrasComunidad(porId[comId], deporte), max);
    }
    // Dentro de una comunidad, lo mismo entre las provincias de toda España
    function tonoProvincia(codigo, deporte = 'todos') {
        const max = Math.max(1, ...PROVINCIAS.map((p) => cifrasProvincia(p, deporte).abiertos));
        return tono(cifrasProvincia(provinciaPorCodigo[codigo], deporte), max);
    }

    comunidades.forEach((c) => {
        c.bbox = bboxDe(c.poligonos.flatMap((p) => p[0]), 70);
        c.ancla = enInset(c.id, proyectar(...ANCLAS[c.id]));
        c.area = c.poligonos.reduce((s, p) => s + Math.abs(area(p[0])), 0);
    });
    const BBOX_ESPANA = bboxDe(comunidades.flatMap((c) => c.poligonos.flatMap((p) => p[0])));
    // Recuadros (Canarias desplazada, Ceuta y Melilla ampliadas): línea discontinua.
    // Ceuta y Melilla dejan sitio abajo: su rótulo va montado sobre el borde inferior
    const RECUADROS = Object.fromEntries(['05', '18', '19'].map((id) => {
        const b = bboxDe(porId[id].poligonos.flatMap((p) => p[0])), [m, abajo] = id === '05' ? [14, 14] : [9, 28];
        return [id, [b[0] - m, b[1] - m, b[2] + m, b[3] + abajo]];
    }));
    // Un recuadro se ve en España y dentro de su comunidad; en las demás comunidades, no
    const recuadroVisible = (id, v) => !v || v.nivel === 'espana' || v.com === id;

    return {
        GEO, INSETS, DEPORTES, comunidades, porId, PROVINCIAS, provinciaPorSlug, provinciaEn, cifrasProvincia, cifrasComunidad, tonoDe, tonoProvincia,
        BBOX_ESPANA, RECUADROS, recuadroVisible, miProvincia: provinciaPorSlug[datos.miProvincia] ?? null,
    };
}
