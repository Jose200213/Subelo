/* Mapa plano (SVG): el de los navegadores sin WebGL. Mismo contrato que la maqueta:
   montar(), ver(vista, {instante}), aPantalla(u, v), recolorear(), resaltar(), redimensionar(). */
import { CURVAS, reducir } from './modelo';

const NS = 'http://www.w3.org/2000/svg';

export class RendererPlano {
    constructor(M) {
        this.M = M;
        this.cam = null;
    }

    montar(lienzo, ctx) {
        const M = this.M;
        this.ctx = ctx;
        const svg = document.createElementNS(NS, 'svg');
        svg.setAttribute('aria-hidden', 'true');
        svg.innerHTML = '<g class="camara"><g class="recuadros"></g><g class="coms"></g><g class="provs"></g><path class="contorno-sel"/></g>';
        lienzo.appendChild(svg);
        this.svg = svg;
        this.camara = svg.querySelector('.camara');
        for (const [id, [x0, y0, x1, y1]] of Object.entries(M.RECUADROS)) {
            const rect = document.createElementNS(NS, 'rect');
            rect.setAttribute('class', 'recuadro');
            rect.dataset.com = id;
            Object.entries({ x: x0, y: y0, width: x1 - x0, height: y1 - y0, rx: id === '05' ? 8 : 4 }).forEach(([k, v]) => rect.setAttribute(k, v));
            svg.querySelector('.recuadros').appendChild(rect);
        }
        const d = (pols) => pols.map((p) => p.map((r) => `M${r.map((q) => q.join(' ')).join('L')}Z`).join('')).join('');
        this.paths = {};
        for (const c of M.comunidades) {
            const p = document.createElementNS(NS, 'path');
            p.setAttribute('d', d(c.poligonos));
            p.setAttribute('class', 'com');
            p.dataset.id = c.id;
            svg.querySelector('.coms').appendChild(p);
            this.paths[c.id] = p;
        }
        this.provs = {};
        for (const pr of M.GEO.provincias) {
            const p = document.createElementNS(NS, 'path');
            p.setAttribute('d', d(pr.poligonos));
            p.setAttribute('class', 'prov');
            p.dataset.id = pr.id;
            p.dataset.com = pr.comunidad;
            svg.querySelector('.provs').appendChild(p);
            this.provs[pr.id] = p;
        }
        svg.addEventListener('click', (e) => {
            const id = this.bajo(e);
            if (id) ctx.alElegir(id);
        });
        svg.addEventListener('pointerover', (e) => {
            ctx.alPasar(this.bajo(e));
        });
        svg.addEventListener('pointerleave', () => ctx.alPasar(null));
        this.recolorear();
    }

    // Qué hay bajo el puntero: en España, una comunidad; dentro de una comunidad, una de sus provincias
    bajo(e) {
        return e.target.closest(this.vista?.nivel === 'espana' ? '.com' : '.prov')?.dataset.id ?? null;
    }

    // Contorno de lo que se señala; si no se señala nada, el de la provincia abierta
    resaltar(id) {
        const sel = this.svg.querySelector('.contorno-sel');
        const p = this.vista?.nivel === 'espana' ? this.paths[id] : this.provs[id ?? this.vista?.provincia];
        if (p) {
            sel.setAttribute('d', p.getAttribute('d'));
            sel.classList.add('is-visible');
        } else {
            sel.classList.remove('is-visible');
        }
    }

    recolorear() {
        const M = this.M, v = this.vista, deporte = this.ctx.deporte();
        for (const c of M.comunidades) {
            const p = this.paths[c.id];
            const apagada = v && v.nivel !== 'espana' && v.com !== c.id;
            p.style.fill = apagada ? 'var(--tono-apagado)' : `var(--tono-${M.tonoDe(c.id, deporte)})`;
            p.classList.toggle('is-apagada', !!apagada);
        }
        this.svg.querySelectorAll('.recuadro').forEach((r) => r.classList.toggle('is-oculto', !M.recuadroVisible(r.dataset.com, v)));
        Object.keys(M.RECUADROS).forEach((id) => this.paths[id].classList.toggle('is-oculto', !M.recuadroVisible(id, v)));
        for (const [id, p] of Object.entries(this.provs)) {
            const visible = !!v && v.nivel !== 'espana' && p.dataset.com === v.com;
            p.classList.toggle('is-visible', visible);
            if (visible) p.style.fill = M.porId[v.com].unica ? 'transparent' : `color-mix(in oklab, var(--tono-${M.tonoProvincia(id, deporte)}) ${[80, 55][M.tonoProvincia(id, deporte)] ?? 100}%, var(--tono-${M.tonoDe(v.com, deporte)}))`;
        }
    }

    encuadre(bbox, zona) {
        const [x0, y0, x1, y1] = bbox;
        const k = Math.min(zona.w / (x1 - x0), zona.h / (y1 - y0));
        return { cx: (x0 + x1) / 2, cy: (y0 + y1) / 2, k, sx: zona.x + zona.w / 2, sy: zona.y + zona.h / 2 };
    }

    aplicar() {
        const c = this.cam;
        this.camara.setAttribute('transform', `translate(${c.sx} ${c.sy}) scale(${c.k}) translate(${-c.cx} ${-c.cy})`);
        this.ctx.alMover();
    }

    aPantalla(u, v) {
        const c = this.cam;
        return { x: (u - c.cx) * c.k + c.sx, y: (v - c.cy) * c.k + c.sy, visible: true };
    }

    ver(vista, { instante = false } = {}) {
        this.vista = vista;
        this.recolorear();
        this.resaltar(null);
        const zona = this.ctx.zonaLibre();
        // Abajo, los rótulos de Ceuta y Melilla (van por debajo del dibujo); arriba, los carteles de dos cifras
        if (vista.nivel === 'espana') { zona.y += 24; zona.h -= 64; } else { zona.y += 30; zona.h -= 30; }   // las chinchetas necesitan sitio arriba
        const destino = this.encuadre(vista.bbox, zona);
        cancelAnimationFrame(this.raf);
        if (instante || !this.cam || reducir.matches) {
            this.cam = destino;
            this.aplicar();
            return Promise.resolve();
        }
        const desde = { ...this.cam };
        // Más lejos, más tiempo (entre 0,55 y 1 s)
        const dur = Math.min(1000, 550 + Math.abs(Math.log(destino.k / desde.k)) * 260);
        let t0 = 0;
        return new Promise((fin) => {
            const paso = (t) => {
                t0 ||= t;
                const e = CURVAS.inOut(Math.min(1, (t - t0) / dur));
                const lk = Math.log(desde.k) + (Math.log(destino.k) - Math.log(desde.k)) * e;
                this.cam = {
                    k: Math.exp(lk),
                    sx: desde.sx + (destino.sx - desde.sx) * e, sy: desde.sy + (destino.sy - desde.sy) * e,
                    cx: desde.cx + (destino.cx - desde.cx) * e, cy: desde.cy + (destino.cy - desde.cy) * e,
                };
                this.aplicar();
                if (e < 1) this.raf = requestAnimationFrame(paso);
                else fin();
            };
            this.raf = requestAnimationFrame(paso);
        });
    }

    redimensionar() {
        if (this.vista) this.ver(this.vista, { instante: true });
    }

    tema() {}
}
