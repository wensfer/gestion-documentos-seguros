<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HU-021 (RNF-10, OWASP A02): cabeceras de seguridad en todas las respuestas de
 * /api. Es un middleware global para cubrir también los errores (401, 404, 405...).
 */
class CabecerasSeguridad
{
    /** Nombre de la ruta de la vista previa (HU-017 CA-09), única excepción de marcos (RN-03). */
    public const RUTA_VISTA_PREVIA = 'archivos.vista';

    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        if (! $request->is('api', 'api/*')) {
            return $respuesta;
        }

        // RN-03: solo el archivo entregado admite marcos; los errores de esa ruta no.
        $esVistaPrevia = $request->routeIs(self::RUTA_VISTA_PREVIA) && $respuesta->isSuccessful();
        $marcos = $esVistaPrevia ? $this->origenesDeLaSpa() : "'none'";

        // RN-01
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        $respuesta->headers->set('Referrer-Policy', 'no-referrer');
        $respuesta->headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors {$marcos}");
        if ($esVistaPrevia) {
            // X-Frame-Options no admite una lista de orígenes: aquí decide frame-ancestors.
            $respuesta->headers->remove('X-Frame-Options');
        } else {
            $respuesta->headers->set('X-Frame-Options', 'DENY');
        }

        // RN-02: se aplica a toda la API porque /login también entrega datos sensibles (el token).
        $respuesta->headers->set('Cache-Control', 'no-store');

        // RN-01 (CA-02): PHP agrega X-Powered-By fuera de la respuesta de Laravel (expose_php).
        $respuesta->headers->remove('X-Powered-By');
        if (! headers_sent()) {
            header_remove('X-Powered-By');
        }

        return $respuesta;
    }

    /** 'self' y el origen (esquema, host y puerto) de FRONTEND_URL, si es una URL válida. */
    private function origenesDeLaSpa(): string
    {
        $url = (string) config('app.frontend_url');

        return preg_match('#^(https?://[a-z0-9.-]+(?::\d+)?)(?:/|$)#i', $url, $partes) === 1
            ? "'self' {$partes[1]}"
            : "'self'";
    }
}
