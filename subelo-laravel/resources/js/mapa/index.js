/* Página «Mapa» (/mapa). Se carga con import() desde app.js solo si hay [data-mapa]: el resto de la web
   no descarga nada de esto. Three.js (y la maqueta) solo si el navegador tiene WebGL; si no, o si falla
   la descarga, el mapa plano en SVG con lo mismo. */
import GEO from './espana';
import { crearModelo, reducir } from './modelo';
import { RendererPlano } from './plano';
import { iniciar } from './controlador';

function hayWebGL() {
    try {
        const c = document.createElement('canvas');
        return !!(c.getContext('webgl2') || c.getContext('webgl'));
    } catch {
        return false;
    }
}

export async function iniciarMapa(raiz) {
    const datos = JSON.parse(raiz.querySelector('#mapa-datos').textContent);
    const M = crearModelo(GEO, datos);

    let renderer = null;
    if (hayWebGL()) {
        try {
            const { RendererMaqueta } = await import('./maqueta');
            renderer = new RendererMaqueta(M);
        } catch {
            renderer = null;
        }
    }
    if (!renderer) {
        renderer = new RendererPlano(M);
        const aviso = document.createElement('p');
        aviso.className = 'aviso-plano';
        aviso.textContent = 'Tu navegador no muestra 3D: este es el mapa plano, con lo mismo.';
        raiz.appendChild(aviso);
    }
    // Para medir (fotogramas en reposo, calidad) sin variables globales
    raiz.mapa = { renderer, reducir: reducir.matches };
    return iniciar(raiz, M, renderer);
}
