<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Añade cabeceras HTTP de seguridad en todas las respuestas web:
 * anti-sniffing, protección frente a clickjacking, política de referrer,
 * permisos de navegador restringidos y Content-Security-Policy (CSP).
 */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        $response->headers->set('Content-Security-Policy', $this->csp());

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }

    /**
     * Construye la Content-Security-Policy de la app.
     * En desarrollo local con Vite (`public/hot`), permite además el origen de HMR.
     */
    private function csp(): string
    {
        $viteHttp = [];
        $viteWs = [];

        if (app()->environment('local') && is_file($hotFile = public_path('hot'))) {
            $hot = trim((string) @file_get_contents($hotFile));
            if ($hot !== '' && preg_match('#^https?://[a-zA-Z0-9.\[\]:-]+$#', $hot)) {
                // La gramática CSP de los navegadores no admite literales IPv6 como [::1]:
                // solo en desarrollo local con Vite sobre IPv6 se abre el esquema http:/ws:.
                if (str_contains($hot, '[')) {
                    $viteHttp[] = 'http:';
                    $viteWs[] = 'ws:';
                } else {
                    $viteHttp[] = $hot;
                    $viteWs[] = preg_replace('/^http/', 'ws', $hot);
                }
            }
        }

        $httpExtra = $viteHttp ? ' '.implode(' ', array_unique($viteHttp)) : '';
        $wsExtra = $viteWs ? ' '.implode(' ', array_unique($viteWs)) : '';

        return implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "object-src 'none'",
            // Identicons en data:, fotos de perfil, recursos locales y fotos HTTPS en Markdown
            "img-src 'self' data: blob: https:".$httpExtra,
            "font-src 'self' data:".$httpExtra,
            "style-src 'self' 'unsafe-inline'".$httpExtra,
            // Alpine.js (expresiones x-data) y el script inicial de tema requieren unsafe-inline / unsafe-eval
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'".$httpExtra,
            "connect-src 'self'".$httpExtra.$wsExtra,
        ]);
    }
}
