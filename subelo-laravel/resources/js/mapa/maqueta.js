/* «La maqueta»: España como una maqueta sobre la mesa (Three.js, solo en /mapa y solo con WebGL).
   La mesa es el fondo de la web; las piezas, mate y en los cinco tonos del verde de la marca, con sombra.
   Dibuja solo cuando algo cambia (en reposo, ningún fotograma). Excepción de movimiento de esta página:
   vuelos de cámara de hasta 1,3 s y entrada de 1,5 s; con «reducir movimiento», saltos directos. */
import {
    BufferGeometry, Color, CylinderGeometry, DirectionalLight, ExtrudeGeometry, Float32BufferAttribute, Fog, Group,
    HemisphereLight, Line, LineBasicMaterial, LineDashedMaterial, LineSegments, Mesh, MeshStandardMaterial, NoToneMapping,
    Path, PerspectiveCamera, PlaneGeometry, Raycaster, Scene, Shape, ShapeGeometry, ShapeUtils, SphereGeometry, Vector2, Vector3,
    VSMShadowMap, WebGLRenderer,
} from 'three';
import { CURVAS, esOscuro, reducir } from './modelo';

// Equipos flojos (poca memoria o pocos núcleos): menos resolución y sombras más pequeñas desde el principio
const FLOJO = (navigator.deviceMemory > 0 && navigator.deviceMemory <= 4) || (navigator.hardwareConcurrency > 0 && navigator.hardwareConcurrency <= 4);

export class RendererMaqueta {
    constructor(M) {
        this.M = M;
        // Cuántos fotogramas se han dibujado (para comprobar que en reposo no se dibuja nada)
        this.medidas = { cuadros: 0, sombras: 0, calidad: FLOJO ? 'baja' : 'alta' };
    }

    montar(lienzo, ctx) {
        const M = this.M;
        this.ctx = ctx;
        this.lienzo = lienzo;
        const S = (this.S = 0.1);                         // unidades del mapa → mundo
        this.ALTO = 3.4; this.BISEL = 0.2; this.TOPE = this.ALTO + this.BISEL * 2; this.TAPA = this.ALTO + this.BISEL;   // TAPA: la cara de arriba de la pieza
        this.PIN = 2.6; this.PIN_BASE = this.TAPA + 0.015;   // chinchetas 3D apoyadas en la tapa de cada provincia
        const r = (this.r = new WebGLRenderer({ antialias: true }));
        r.setPixelRatio(Math.min(devicePixelRatio, FLOJO ? 1.5 : 2));
        r.shadowMap.enabled = true;
        r.shadowMap.type = VSMShadowMap;
        r.shadowMap.autoUpdate = false;                   // la sombra solo se recalcula cuando algo se mueve
        r.toneMapping = NoToneMapping;
        lienzo.appendChild(r.domElement);
        r.domElement.setAttribute('aria-hidden', 'true');

        const escena = (this.escena = new Scene());
        this.camara = new PerspectiveCamera(30, 1, 1, 2000);
        this.medidor = new PerspectiveCamera(30, 1, 1, 2000);   // cámara de cálculo para encuadrar

        // Luz de estudio: un cielo blanco suave y un sol bajo que dibuja los cantos y deja sombra
        this.hemi = new HemisphereLight(0xffffff, 0xcfd6d1, 2.0);
        escena.add(this.hemi);
        const sol = (this.sol = new DirectionalLight(0xffffff, 1.5));
        sol.castShadow = true;
        sol.shadow.mapSize.setScalar(FLOJO ? 1024 : 2048);
        Object.assign(sol.shadow.camera, { near: 1, far: 260 });
        sol.shadow.radius = 14; sol.shadow.blurSamples = FLOJO ? 10 : 20; sol.shadow.bias = -0.0008;
        escena.add(sol, sol.target);

        // La mesa: del mismo color que el fondo de la web, solo recibe sombra
        this.mesa = new Mesh(new PlaneGeometry(1200, 1200), new MeshStandardMaterial({ roughness: 1, metalness: 0 }));
        this.mesa.rotation.x = -Math.PI / 2; this.mesa.receiveShadow = true;
        escena.add(this.mesa);

        // Piezas (una por comunidad), su trazo para la entrada y su contorno (para encuadrar)
        this.piezas = {}; this.trazos = []; this.trazoDe = {}; this.contornos = {};
        for (const c of M.comunidades) {
            const g = new Group(); g.userData = { id: c.id, objetivoY: 0 };
            const trazo = (this.trazoDe[c.id] = new Group()); escena.add(trazo);   // el trazo se queda en la mesa
            const mat = new MeshStandardMaterial({ roughness: 1, metalness: 0 });
            this.contornos[c.id] = [];
            for (const pol of c.poligonos) {
                if (pol[0].length < 4) continue;          // islotes de dos puntos: no son una pieza
                const forma = new Shape(pol[0].map(([u, v]) => new Vector2(u * S, -v * S)));
                pol.slice(1).filter((h) => h.length >= 4).forEach((h) => forma.holes.push(new Path(h.map(([u, v]) => new Vector2(u * S, -v * S)))));
                // Islas muy pequeñas sin bisel (el bisel hacia dentro las dejaría en nada)
                const pequena = Math.abs(ShapeUtils.area(forma.getPoints())) < 0.6;
                let geo;
                try {
                    geo = new ExtrudeGeometry(forma, { depth: this.ALTO, bevelEnabled: !pequena, bevelThickness: this.BISEL, bevelSize: this.BISEL, bevelOffset: -this.BISEL, bevelSegments: 2, curveSegments: 1 });
                } catch {
                    continue;
                }
                geo.rotateX(-Math.PI / 2);
                const m = new Mesh(geo, mat);
                m.castShadow = true; m.receiveShadow = true; m.userData.id = c.id;
                g.add(m);
                // Trazo de la costa/frontera sobre la mesa
                const pts = pol[0].map(([u, v]) => new Vector3(u * S, 0.03, v * S)); pts.push(pts[0].clone());
                const linea = new Line(new BufferGeometry().setFromPoints(pts), new LineBasicMaterial({ transparent: true }));
                linea.userData.n = pts.length; linea.userData.x = c.ancla[0]; linea.visible = false;
                trazo.add(linea); this.trazos.push(linea);
                const paso = Math.max(1, Math.ceil(pol[0].length / 80));
                for (let i = 0; i < pol[0].length; i += paso) this.contornos[c.id].push(pol[0][i]);
            }
            g.userData.mat = mat; g.userData.color = new Color();
            escena.add(g); this.piezas[c.id] = g;
        }

        // Provincias: sobre la tapa de la comunidad elegida, cada una con su tono y una línea fina
        this.provincias = {};
        for (const p of M.GEO.provincias) {
            const pos = [];
            for (const pol of p.poligonos) for (const anillo of pol) for (let i = 0; i < anillo.length; i++) {
                const a = anillo[i], b = anillo[(i + 1) % anillo.length];
                pos.push(a[0] * S, this.TAPA + 0.035, a[1] * S, b[0] * S, this.TAPA + 0.035, b[1] * S);
            }
            const geo = new BufferGeometry(); geo.setAttribute('position', new Float32BufferAttribute(pos, 3));
            const l = new LineSegments(geo, new LineBasicMaterial({ transparent: true, opacity: 0.55 }));
            const formas = p.poligonos.filter((pol) => pol[0].length >= 4).map((pol) => {
                const f = new Shape(pol[0].map(([u, v]) => new Vector2(u * S, -v * S)));
                pol.slice(1).filter((h) => h.length >= 4).forEach((h) => f.holes.push(new Path(h.map(([u, v]) => new Vector2(u * S, -v * S)))));
                return f;
            });
            const tapa = new Mesh(new ShapeGeometry(formas).rotateX(-Math.PI / 2), new MeshStandardMaterial({ roughness: 1, metalness: 0, transparent: true, opacity: 0 }));
            tapa.position.y = this.TAPA + 0.015; tapa.receiveShadow = true;
            l.visible = tapa.visible = false;
            this.piezas[p.comunidad].add(tapa, l);
            (this.provincias[p.comunidad] ||= []).push({ id: p.id, linea: l, tapa, color: new Color(), opacidad: 0 });
        }

        // Recuadros de Canarias, Ceuta y Melilla: discontinuos sobre la mesa, como en los atlas
        this.recuadros = {};
        for (const [id, [x0, y0, x1, y1]] of Object.entries(M.RECUADROS)) {
            const esquinas = [[x0, y0], [x1, y0], [x1, y1], [x0, y1], [x0, y0]].map(([x, z]) => new Vector3(x * S, 0.03, z * S));
            const rec = new Line(new BufferGeometry().setFromPoints(esquinas), new LineDashedMaterial({ dashSize: id === '05' ? 0.8 : 0.5, gapSize: id === '05' ? 0.7 : 0.45, transparent: true }));
            rec.computeLineDistances(); escena.add(rec); this.recuadros[id] = rec;
        }

        // Chinchetas 3D de las provincias (solo en escritorio y dentro de una comunidad; geometrías y materiales compartidos)
        this.chinchetas = new Group();
        escena.add(this.chinchetas);
        this.geoAguja = new CylinderGeometry(0.07, 0.07, this.PIN, 8);
        this.geoCabeza = new SphereGeometry(0.32, 16, 12);
        this.matAguja = new MeshStandardMaterial({ roughness: 1, metalness: 0 });
        this.matCabeza = new MeshStandardMaterial({ roughness: 0.85, metalness: 0 });
        this.matCabezaVacia = new MeshStandardMaterial({ roughness: 0.9, metalness: 0 });
        this.chinchetasCom = null;
        this.chinchetasLista = [];

        this.cam = null; this.vista = null; this.encima = null; this.movida = false;
        this.puntero = new Vector2(); this.parallax = { x: 0, y: 0, ox: 0, oy: 0 };
        this.ray = new Raycaster(); this.v3 = new Vector3();
        this.sombraPendiente = true; this.ultimo = 0; this.intervalos = [];
        this.tema();
        this.eventos();
        this.redimensionar(true);
        // Con la pestaña oculta no se dibuja nada; al volver, un fotograma
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) { cancelAnimationFrame(this.raf); this.raf = 0; this.ultimo = 0; } else this.pedir();
        });
    }

    /* ── Dibujar solo cuando algo cambia ── */
    pedir() {
        if (this.raf || document.hidden) return;
        this.raf = requestAnimationFrame((t) => { this.raf = 0; this.cuadro(t); });
    }

    leer(v) { return getComputedStyle(document.documentElement).getPropertyValue(v).trim(); }

    tema() {
        const fondo = new Color(this.leer('--canvas'));
        this.escena.background = fondo;
        this.escena.fog = new Fog(fondo, 200, 700);
        this.mesa.material.color.set(this.leer('--canvas'));
        const oscuro = esOscuro();
        this.hemi.color.set(oscuro ? 0xdfe6e2 : 0xffffff);
        this.hemi.groundColor.set(oscuro ? 0x2a302d : 0xcfd6d1);
        this.hemi.intensity = oscuro ? 1.7 : 2.0;
        this.sol.intensity = oscuro ? 1.4 : 1.5;
        this.trazos.forEach((l) => l.material.color.set(this.leer('--ink')));
        Object.values(this.recuadros).forEach((l) => l.material.color.set(this.leer('--line-strong')));
        this.matAguja.color.set(this.leer('--muted'));
        this.matCabeza.color.set(this.leer('--brand'));
        this.matCabezaVacia.color.set(this.leer(oscuro ? '--tono-2' : '--tono-3'));
        this.solDe = null;
        this.recolorear(true);
    }

    recolorear(instante = false) {
        const M = this.M, v = this.vista, deporte = this.ctx.deporte();
        for (const c of M.comunidades) {
            const g = this.piezas[c.id], apagada = v && v.nivel !== 'espana' && v.com !== c.id;
            g.userData.color.set(this.leer(apagada ? '--tono-apagado' : `--tono-${M.tonoDe(c.id, deporte)}`));
            if (instante) g.userData.mat.color.copy(g.userData.color);
            // Las demás comunidades se hunden en la mesa; la elegida se queda arriba
            g.userData.objetivoY = apagada ? -this.ALTO * 0.72 : 0;
            // Canarias, Ceuta y Melilla van en recuadro: fuera de España y de su propia comunidad no se enseñan
            if (M.RECUADROS[c.id]) g.visible = M.recuadroVisible(c.id, v);
        }
        this.pintarProvincias(instante);
        this.actualizarChinchetas();
        for (const [id, rec] of Object.entries(this.recuadros)) rec.visible = M.recuadroVisible(id, v);
        this.pedir();
    }

    usaChinchetas(vista = this.vista) {
        return !!vista && vista.nivel !== 'espana' && this.ancho >= 768;
    }

    pinTope() {
        return this.PIN_BASE + this.PIN + 0.36;
    }

    // Construye (al cambiar de comunidad) o refresca las chinchetas 3D reutilizando las mismas geometrías y materiales
    ponerChinchetas(retrasoMs = 0) {
        const v = this.vista;
        if (!this.usaChinchetas(v)) {
            if (this.chinchetasLista.length) {
                this.chinchetas.clear();
                this.chinchetasLista = [];
                this.chinchetasCom = null;
                this.sombraPendiente = true;
            }
            return;
        }
        if (this.chinchetasCom === v.com && this.chinchetasLista.length) {
            this.actualizarChinchetas();
            return;
        }
        this.chinchetas.clear();
        this.chinchetasLista = [];
        this.chinchetasCom = v.com;
        const com = this.M.porId[v.com], deporte = this.ctx.deporte();
        const animar = retrasoMs > 0 && !reducir.matches;
        const ahora = performance.now();
        com.provincias.forEach((p, i) => {
            const g = new Group();
            const aguja = new Mesh(this.geoAguja, this.matAguja);
            aguja.position.y = this.PIN / 2;
            const k = this.M.cifrasProvincia(p, deporte);
            const cabeza = new Mesh(this.geoCabeza, k.abiertos || k.leer ? this.matCabeza : this.matCabezaVacia);
            cabeza.position.y = this.PIN;
            aguja.castShadow = cabeza.castShadow = true;
            g.add(aguja, cabeza);
            const [u, w] = this.tr(...p.punto);
            g.position.set(u * this.S, this.PIN_BASE, w * this.S);
            if (animar) {
                g.scale.set(0.01, 0.01, 0.01);
                g.visible = false;
            }
            const item = {
                id: p.codigo,
                prov: p,
                grupo: g,
                cabeza,
                escalaCabeza: 1,
                objetivoCabeza: 1,
                sube: animar ? { t0: ahora + retrasoMs + i * 24, dur: 260 } : null,
            };
            this.chinchetas.add(g);
            this.chinchetasLista.push(item);
        });
        this.actualizarChinchetas(true);
        this.sombraPendiente = true;
    }

    // Actualiza color (si cambia el filtro de deporte) y tamaño de la bola en la provincia abierta o señalada (nunca --ink)
    actualizarChinchetas(instante = false) {
        if (!this.chinchetasLista.length) return;
        const v = this.vista, deporte = this.ctx.deporte();
        for (const item of this.chinchetasLista) {
            const k = this.M.cifrasProvincia(item.prov, deporte);
            item.cabeza.material = k.abiertos || k.leer ? this.matCabeza : this.matCabezaVacia;
            const [u, w] = this.tr(...item.prov.punto);
            item.grupo.position.set(u * this.S, this.PIN_BASE, w * this.S);
            const activa = v && (item.id === v.provincia || item.id === this.encima);
            item.objetivoCabeza = activa ? 1.28 : 1;
            if (instante || reducir.matches) {
                item.escalaCabeza = item.objetivoCabeza;
                item.cabeza.scale.setScalar(item.escalaCabeza);
            }
        }
    }

    // Tono de cada provincia de la comunidad elegida. Sin nada, un tono apagado de su
    // comunidad (no un agujero). La abierta, o la que se señala, se acerca al verde de la marca con el borde en tinta
    pintarProvincias(instante = false) {
        const M = this.M, v = this.vista, deporte = this.ctx.deporte();
        for (const [com, lista] of Object.entries(this.provincias)) {
            const dentro = !!v && v.nivel !== 'espana' && v.com === com, tinta = new Color(this.leer('--ink')), marca = new Color(this.leer('--brand')), frontera = new Color(this.leer('--frontera'));
            for (const p of lista) {
                const marcada = dentro && (p.id === this.encima || p.id === v.provincia);
                p.linea.visible = dentro;
                p.linea.position.y = marcada ? 0.03 : 0;      // por encima del borde de las vecinas
                p.linea.material.color.copy(marcada ? tinta : frontera);
                p.linea.material.opacity = marcada ? 1 : 0.7;
                // En las comunidades de una sola provincia, la pieza ya lleva el tono
                p.opacidad = dentro && lista.length > 1 ? 1 : 0;
                if (dentro) {
                    const tono = M.tonoProvincia(p.id, deporte);
                    p.color.set(this.leer(`--tono-${tono}`));
                    // Los dos tonos flojos se acercan al de su comunidad; el que tiene algo, más que el vacío
                    if (tono < 2) p.color.lerp(this.piezas[com].userData.color, tono ? 0.65 : 0.15);
                    if (marcada) p.color.lerp(marca, 0.3);
                    if (instante || !p.tapa.visible) p.tapa.material.color.copy(p.color);
                    if (p.opacidad) p.tapa.visible = true;
                }
            }
        }
        this.pedir();
    }

    // En España, id = comunidad (su pieza sube); dentro de una comunidad, id = provincia
    resaltar(id) {
        const nuevo = this.vista ? id : null;
        this.lienzo.classList.toggle('is-sobre', !!nuevo);
        if (nuevo === this.encima) return;
        this.encima = nuevo;
        if (this.vista?.nivel !== 'espana') {
            this.pintarProvincias();
            this.actualizarChinchetas();
        }
        this.pedir();
    }

    /* En pantallas altas (móvil) Canarias se pone debajo de la península: el mapa se puede hacer más grande.
       tr() pasa un punto del mapa a donde se dibuja de verdad. */
    mover(si) {
        if (si === this.movida) return;
        this.movida = si;
        const [dx, dz] = si ? [26.4, 22] : [0, 0];
        this.piezas['05'].position.x = dx; this.piezas['05'].position.z = dz;
        this.recuadros['05'].position.set(dx, 0, dz); this.trazoDe['05'].position.set(dx, 0, dz);
        this.sombraPendiente = true;
    }

    tr(u, v) { return this.movida && u < -300 && v > 315 ? [u + 264, v + 220] : [u, v]; }

    /* ── Encuadre: se proyecta el contorno de verdad y se busca la distancia a la que cabe en el hueco libre ── */
    puntosDe(vista) {
        const M = this.M, S = this.S, pts = [];
        const anadir = (u, v, ...alturas) => { const [x, z] = this.tr(u, v); alturas.forEach((y) => pts.push(new Vector3(x * S, y, z * S))); };
        const caja = ([x0, y0, x1, y1], ...alturas) => [[x0, y0], [x1, y0], [x1, y1], [x0, y1]].forEach(([u, v]) => anadir(u, v, ...alturas));
        if (vista.nivel === 'provincia') {
            // Con el traslado de Canarias entero: la caja lleva margen y alguna esquina se saldría de tr()
            const [dx, dy] = this.movida && vista.com === '05' ? [264, 220] : [0, 0], [x0, y0, x1, y1] = vista.bbox;
            const yAlto = this.usaChinchetas(vista) ? this.pinTope() : this.TOPE;
            [[x0, y0], [x1, y0], [x1, y1], [x0, y1]].forEach(([u, v]) => pts.push(new Vector3((u + dx) * S, yAlto, (v + dy) * S)));
            return pts;
        }
        const ids = vista.nivel === 'espana' ? Object.keys(this.contornos) : [vista.com];
        for (const id of ids) {
            if (M.RECUADROS[id]) caja(M.RECUADROS[id], 0, this.TOPE);
            else this.contornos[id].forEach(([u, v]) => anadir(u, v, 0, this.TOPE));
        }
        // Tamaño mínimo de vista (260 × 200): Ceuta o Melilla no se acercan hasta ocupar toda la pantalla
        if (vista.nivel === 'comunidad') {
            const [x0, y0, x1, y1] = M.porId[vista.com].bbox, cx = (x0 + x1) / 2, cy = (y0 + y1) / 2;
            caja([cx - Math.max(130, (x1 - x0) / 2), cy - Math.max(100, (y1 - y0) / 2), cx + Math.max(130, (x1 - x0) / 2), cy + Math.max(100, (y1 - y0) / 2)], 0);
            if (this.usaChinchetas(vista)) {
                const yAlto = this.pinTope();
                for (const p of M.porId[vista.com].provincias) anadir(p.punto[0], p.punto[1], yAlto);
            }
        }
        return pts;
    }

    situar(cam, c) {
        cam.position.set(c.tx + c.dist * Math.sin(c.phi) * Math.sin(c.theta), this.TOPE + c.dist * Math.cos(c.phi), c.tz + c.dist * Math.sin(c.phi) * Math.cos(c.theta));
        cam.lookAt(c.tx, this.TOPE, c.tz);   // se mira a la tapa de las piezas, donde están las cifras
        cam.updateMatrixWorld();
    }

    // Rectángulo en pantalla de unos puntos
    medir(c, pts) {
        this.situar(this.medidor, c);
        const px = (p) => { const q = this.v3.copy(p).project(this.medidor); return [((q.x + 1) / 2) * this.ancho, ((1 - q.y) / 2) * this.alto]; };
        let x0 = Infinity, y0 = Infinity, x1 = -Infinity, y1 = -Infinity;
        for (const p of pts) { const [x, y] = px(p); x0 = Math.min(x0, x); x1 = Math.max(x1, x); y0 = Math.min(y0, y); y1 = Math.max(y1, y); }
        return { x0, y0, x1, y1 };
    }

    encuadre(vista) {
        const zona = this.ctx.zonaLibre();
        this.mover(zona.w / zona.h < 0.9);
        const ANG = { espana: { phi: 0.68, theta: -0.12 }, comunidad: { phi: 0.78, theta: -0.18 }, provincia: { phi: 0.84, theta: -0.2 } }[vista.nivel];
        const pts = this.puntosDe(vista);
        let tx0 = Infinity, tz0 = Infinity, tx1 = -Infinity, tz1 = -Infinity;
        for (const p of pts) { tx0 = Math.min(tx0, p.x); tx1 = Math.max(tx1, p.x); tz0 = Math.min(tz0, p.z); tz1 = Math.max(tz1, p.z); }
        Object.assign(this.medidor, { fov: this.camara.fov, aspect: this.ancho / this.alto }); this.medidor.updateProjectionMatrix();
        // Sitio encima para los carteles y las chinchetas 3D (sin recortes en el norte ni Canarias)
        const arriba = vista.nivel === 'espana' ? 56 : this.usaChinchetas(vista) ? 74 : 56;
        const c = { tx: (tx0 + tx1) / 2, tz: (tz0 + tz1) / 2, dist: 150, ...ANG };
        let e;
        for (let i = 0; i < 6; i++) {
            e = this.medir(c, pts);
            const s = Math.max((e.x1 - e.x0) / zona.w, (e.y1 - e.y0) / (zona.h - arriba));
            c.dist *= s;
            if (Math.abs(s - 1) < 0.005) break;
        }
        e = this.medir(c, pts);
        // Lo que sobre de hueco se reparte: el mapa queda centrado en la zona libre
        c.ox = zona.x + zona.w / 2 - (e.x0 + e.x1) / 2;
        c.oy = zona.y + arriba + (zona.h - arriba) / 2 - (e.y0 + e.y1) / 2;
        return c;
    }

    colocar() {
        const c = this.cam, p = this.parallax;
        this.situar(this.camara, { ...c, phi: c.phi + p.oy, theta: c.theta + p.ox });
        this.camara.setViewOffset(this.ancho, this.alto, -c.ox, -c.oy, this.ancho, this.alto);
        this.escena.fog.near = c.dist * 1.2; this.escena.fog.far = c.dist * 3.2;
        // La sombra sigue al encuadre (así no se pixela al acercarse); solo se recalcula si el encuadre cambia
        if (this.solDe && this.solDe.tx === c.tx && this.solDe.tz === c.tz && this.solDe.dist === c.dist) return false;
        this.solDe = { tx: c.tx, tz: c.tz, dist: c.dist };
        const s = Math.max(20, c.dist * 0.6);
        Object.assign(this.sol.shadow.camera, { left: -s, right: s, top: s, bottom: -s }); this.sol.shadow.camera.updateProjectionMatrix();
        this.sol.position.set(c.tx - 55, 60, c.tz + 40); this.sol.target.position.set(c.tx, 0, c.tz);
        return true;
    }

    ver(vista, { instante = false } = {}) {
        const cambioCom = this.vista?.com !== vista.com || this.vista?.nivel === 'espana';
        this.vista = vista;
        this.encima = null; this.lienzo.classList.remove('is-sobre'); this.recolorear();
        const destino = this.encuadre(vista);
        const volar = !instante && !!this.cam && !reducir.matches;
        const dur = volar ? Math.min(1300, 750 + Math.abs(Math.log(destino.dist / this.cam.dist)) * 380) : 0;
        // Las chinchetas salen al final del vuelo, al ritmo de la pieza y de los carteles
        this.ponerChinchetas(volar && cambioCom ? Math.round(dur * 0.65) : 0);
        this.pedir();
        if (!volar) { this.cam = destino; this.vuelo = null; return Promise.resolve(); }
        const desde = { ...this.cam };
        // El reloj del vuelo empieza en su primer fotograma: si abrir la hoja cuesta, la cámara no da un salto
        return new Promise((fin) => { this.vuelo = { desde, destino, t0: 0, dur, curva: CURVAS.inOut, fin }; });
    }

    aPantalla(u, v, enMesa = false) {
        [u, v] = this.tr(u, v);
        const alto = enMesa ? 0.03 : this.usaChinchetas() ? this.pinTope() : this.TOPE + 0.25;
        const p = this.v3.set(u * this.S, alto, v * this.S).project(this.camara);
        return { x: ((p.x + 1) / 2) * this.ancho, y: ((1 - p.y) / 2) * this.alto, visible: p.z < 1 };
    }

    redimensionar(primera = false) {
        this.ancho = this.lienzo.clientWidth; this.alto = this.lienzo.clientHeight;
        this.r.setSize(this.ancho, this.alto, false);
        this.camara.aspect = this.ancho / this.alto; this.camara.updateProjectionMatrix();
        if (this.vista && !primera) { this.cam = this.encuadre(this.vista); this.ponerChinchetas(0); this.vuelo = null; }
        this.pedir();
    }

    eventos() {
        const el = this.r.domElement;
        let abajo = null;
        const fino = matchMedia('(pointer: fine)');
        const tocar = (e) => {
            const b = el.getBoundingClientRect();
            this.puntero.set(((e.clientX - b.left) / b.width) * 2 - 1, -((e.clientY - b.top) / b.height) * 2 + 1);
            this.ray.setFromCamera(this.puntero, this.camara);
            const golpe = this.ray.intersectObjects(Object.values(this.piezas).filter((g) => g.visible), true).find((h) => h.object.isMesh && h.object.userData.id);
            const id = golpe?.object.userData.id, v = this.vista;
            if (!id || !v || v.nivel === 'espana') return id ?? null;
            // Dentro de una comunidad, la provincia del punto tocado (deshaciendo el traslado de Canarias en móvil)
            if (id !== v.com) return null;
            const g = this.piezas[id].position;
            return this.M.provinciaEn(id, (golpe.point.x - g.x) / this.S, (golpe.point.z - g.z) / this.S).codigo;
        };
        el.addEventListener('pointermove', (e) => {
            // Paralaje leve con el ratón (decorativo): solo con ratón y sin movimiento reducido
            if (e.pointerType === 'mouse' && fino.matches && !reducir.matches) {
                const b = el.getBoundingClientRect();
                this.parallax.x = (e.clientX - b.left) / b.width - 0.5; this.parallax.y = (e.clientY - b.top) / b.height - 0.5; this.pedir();
            }
            this.ctx.alPasar(this.vuelo ? null : tocar(e));
        });
        el.addEventListener('pointerleave', () => { this.ctx.alPasar(null); this.parallax.x = this.parallax.y = 0; this.pedir(); });
        el.addEventListener('pointerdown', (e) => (abajo = { x: e.clientX, y: e.clientY }));
        el.addEventListener('pointerup', (e) => {
            if (!abajo || Math.hypot(e.clientX - abajo.x, e.clientY - abajo.y) > 6) return;
            const id = tocar(e);
            if (id) this.ctx.alElegir(id);
        });
    }

    // Entrada (1,5 s): el contorno se dibuja sobre la mesa y las piezas suben de oeste a este; cada cifra sale con su pieza
    entrada() {
        const ordenadas = this.M.comunidades.slice().sort((a, b) => a.ancla[0] - b.ancla[0]);
        const t0 = performance.now(), retrasos = {};
        const xs = this.trazos.map((l) => l.userData.x), xmin = Math.min(...xs), xmax = Math.max(...xs);
        this.trazos.forEach((l) => { l.visible = true; l.geometry.setDrawRange(0, 0); l.material.opacity = 1; l.userData.retraso = ((l.userData.x - xmin) / (xmax - xmin)) * 220; });
        ordenadas.forEach((c, i) => {
            const ini = 200 + i * 34, g = this.piezas[c.id];
            g.userData.sube = { t0: t0 + ini, dur: 560 }; g.position.y = -this.TOPE - 0.4;
            retrasos[c.id] = ini + 300;
        });
        // La cámara entra un poco más alta y se asienta mientras se monta la maqueta
        if (this.cam) {
            const fin = { ...this.cam };
            this.cam = { ...fin, dist: fin.dist * 1.12, phi: fin.phi - 0.16 };
            this.vuelo = { desde: { ...this.cam }, destino: fin, t0, dur: 1400, curva: CURVAS.out, fin: () => {} };
        }
        this.entrando = { t0 };
        this.pedir();
        const fin = new Promise((ok) => setTimeout(() => { this.entrando = null; this.trazos.forEach((l) => (l.visible = false)); this.pedir(); ok(); this.precalentar(); }, 1450));
        return { fin, retraso: (id) => retrasos[id] ?? 0 };
    }

    // Con el mapa ya quieto, se preparan los sombreadores de lo que aún no ha salido (las provincias):
    // así el primer vuelo a una comunidad no da un tirón
    precalentar() {
        const hacer = () => {
            const prov = Object.values(this.provincias).flat().flatMap((p) => [p.linea, p.tapa]), antes = prov.map((o) => o.visible);
            prov.forEach((o) => (o.visible = true));
            this.r.compile(this.escena, this.camara);
            prov.forEach((o, i) => (o.visible = antes[i]));
        };
        'requestIdleCallback' in window ? requestIdleCallback(hacer, { timeout: 1500 }) : setTimeout(hacer, 200);
    }

    cuadro(t) {
        const dt = this.ultimo ? Math.min(0.05, (t - this.ultimo) / 1000) : 1 / 60;
        if (this.ultimo) this.vigilar(t - this.ultimo);
        this.ultimo = t;
        const ahora = performance.now();
        const k = reducir.matches ? 1 : 1 - Math.exp(-dt * 12);       // suavizado exponencial (interrumpible)
        let sigue = false, sombra = this.sombraPendiente;
        this.sombraPendiente = false;

        if (this.vuelo) {
            this.vuelo.t0 ||= ahora;
            const { desde, destino, t0, dur, curva, fin } = this.vuelo;
            const e = curva(Math.min(1, (ahora - t0) / dur));
            const mezcla = (a, b) => a + (b - a) * e;
            this.cam = {
                tx: mezcla(desde.tx, destino.tx), tz: mezcla(desde.tz, destino.tz), dist: Math.exp(mezcla(Math.log(desde.dist), Math.log(destino.dist))),
                phi: mezcla(desde.phi, destino.phi), theta: mezcla(desde.theta, destino.theta), ox: mezcla(desde.ox, destino.ox), oy: mezcla(desde.oy, destino.oy),
            };
            if (e >= 1) { this.cam = destino; this.vuelo = null; fin(); } else sigue = true;
        }
        const p = this.parallax;
        const px = p.x * 0.05 - p.ox, py = p.y * 0.03 - p.oy;
        if (Math.abs(px) + Math.abs(py) > 1e-4) { p.ox += px * k * 0.5; p.oy += py * k * 0.5; sigue = true; } else { p.ox += px; p.oy += py; }
        if (this.cam) sombra = this.colocar() || sombra;

        // Trazo de entrada
        if (this.entrando) {
            const pasado = ahora - this.entrando.t0;
            this.trazos.forEach((l) => {
                const e = CURVAS.suave(Math.max(0, Math.min(1, (pasado - l.userData.retraso) / 520)));
                l.geometry.setDrawRange(0, Math.ceil(l.userData.n * e));
                l.material.opacity = pasado > 750 ? Math.max(0, 1 - (pasado - 750) / 400) : 1;
            });
            sigue = true;
        }

        for (const g of Object.values(this.piezas)) {
            const u = g.userData;
            if (u.sube) {
                const e = Math.max(0, Math.min(1, (ahora - u.sube.t0) / u.sube.dur));
                g.position.y = (-this.TOPE - 0.4) * (1 - CURVAS.out(e));
                if (e >= 1) u.sube = null;
                sigue = sombra = true;
            } else {
                const objetivo = u.objetivoY + (this.encima === u.id && !reducir.matches ? 1.8 : 0);
                const d = objetivo - g.position.y;
                if (Math.abs(d) > 0.002) { g.position.y += d * k; sigue = sombra = true; } else if (d !== 0) { g.position.y = objetivo; sombra = true; }
            }
            const col = u.mat.color, obj = u.color;
            if (Math.abs(col.r - obj.r) + Math.abs(col.g - obj.g) + Math.abs(col.b - obj.b) > 0.004) { col.lerp(obj, k); sigue = true; } else col.copy(obj);
        }
        for (const lista of Object.values(this.provincias)) for (const p of lista) {
            if (!p.tapa.visible) continue;
            const m = p.tapa.material, d = p.opacidad - m.opacity;
            if (Math.abs(d) > 0.01) { m.opacity += d * k; sigue = true; } else m.opacity = p.opacidad;
            if (m.opacity === 0) p.tapa.visible = false;
            if (Math.abs(m.color.r - p.color.r) + Math.abs(m.color.g - p.color.g) + Math.abs(m.color.b - p.color.b) > 0.004) { m.color.lerp(p.color, k); sigue = true; } else m.color.copy(p.color);
        }
        for (const item of this.chinchetasLista) {
            if (item.sube) {
                const raw = (ahora - item.sube.t0) / item.sube.dur;
                if (raw <= 0) {
                    sigue = true;
                } else {
                    const e = CURVAS.out(Math.min(1, raw));
                    item.grupo.visible = true;
                    item.grupo.scale.set(0.4 + 0.6 * e, Math.max(0.01, e), 0.4 + 0.6 * e);
                    if (raw >= 1) { item.grupo.scale.set(1, 1, 1); item.sube = null; }
                    sigue = sombra = true;
                }
            }
            const ds = item.objetivoCabeza - item.escalaCabeza;
            if (Math.abs(ds) > 0.005) {
                item.escalaCabeza += ds * k;
                item.cabeza.scale.setScalar(item.escalaCabeza);
                sigue = sombra = true;
            } else if (ds !== 0) {
                item.escalaCabeza = item.objetivoCabeza;
                item.cabeza.scale.setScalar(item.escalaCabeza);
                sombra = true;
            }
        }
        if (sombra) { this.r.shadowMap.needsUpdate = true; this.medidas.sombras++; }
        this.r.render(this.escena, this.camara);
        this.medidas.cuadros++;
        if (this.cam) this.ctx.alMover();
        if (sigue) this.pedir(); else this.ultimo = 0;
    }

    // Si el equipo no llega (más de 30 ms por fotograma de media), se baja la calidad una vez
    vigilar(ms) {
        if (this.medidas.calidad === 'baja' || ms > 250) return;
        this.intervalos.push(ms);
        if (this.intervalos.length < 24) return;
        const media = this.intervalos.reduce((a, b) => a + b, 0) / this.intervalos.length;
        this.intervalos = [];
        if (media <= 30) return;
        this.medidas.calidad = 'baja';
        this.r.setPixelRatio(1); this.r.setSize(this.ancho, this.alto, false);
        this.sol.shadow.mapSize.setScalar(1024); this.sol.shadow.blurSamples = 8;
        this.sol.shadow.map?.dispose(); this.sol.shadow.map = null; this.sombraPendiente = true;
    }
}
