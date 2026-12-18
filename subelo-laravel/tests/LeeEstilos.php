<?php

namespace Tests;

// Carga resources/css/app.css resolviendo sus @import locales en orden de cascada,
// para que los tests de tokens, categorías y movimiento reducido funcionen aunque
// la hoja principal esté dividida en parciales.
trait LeeEstilos
{
    protected function cssDeApp(): string
    {
        return $this->resolverImportsCss(resource_path('css/app.css'));
    }

    private function resolverImportsCss(string $ruta): string
    {
        $contenido = (string) file_get_contents($ruta);
        $directorio = dirname($ruta);

        return (string) preg_replace_callback(
            '/@import\s+[\'"](\.\/[^\'"]+\.css)[\'"]\s*;/',
            function (array $m) use ($directorio): string {
                $objetivo = realpath($directorio.DIRECTORY_SEPARATOR.$m[1]);

                return $objetivo !== false ? $this->resolverImportsCss($objetivo) : $m[0];
            },
            $contenido,
        );
    }
}
