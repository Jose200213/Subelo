import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/easymde.js',
                'resources/css/mapa.css',
            ],
            refresh: true,
        }),
    ],
    build: {
        // La maqueta del mapa (Three.js) pesa ~570 kB sin comprimir (~150 kB con gzip) y solo se
        // descarga en /mapa con WebGL: es el único trozo por encima del aviso de 500 kB
        chunkSizeWarningLimit: 600,
    },
});
