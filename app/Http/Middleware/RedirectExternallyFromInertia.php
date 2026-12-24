<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Support\Header;
use Symfony\Component\HttpFoundation\Response;

/**
 * Las redirecciones a otro origen salen de Inertia como navegación real.
 *
 * Los formularios de Inertia se envían por XHR. Al entrar desde una app
 * OAuth, `redirect()->intended()` lleva a `/oauth/authorize` y, si no hace
 * falta pedir permiso, Passport redirige al callback de la app: el navegador
 * intenta seguirlo dentro del XHR, CORS lo corta y el usuario se queda en
 * Vout. Con el 409 de `Inertia::location()` navega la página entera.
 *
 * Mira el código y la cabecera `Location`, no la clase de la respuesta:
 * Passport devuelve un `Response` de Symfony, no un `RedirectResponse`.
 */
class RedirectExternallyFromInertia
{
    private const array DEFAULT_PORTS = ['http' => 80, 'https' => 443];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->headers->has(Header::INERTIA) || ! $response->isRedirection()) {
            return $response;
        }

        $location = $response->headers->get('Location');

        if ($location === null || ! $this->leavesOrigin($request, $location)) {
            return $response;
        }

        return Inertia::location($location);
    }

    /**
     * Compara esquema, host y puerto. Una URL relativa es del mismo origen.
     */
    private function leavesOrigin(Request $request, string $location): bool
    {
        $target = parse_url($location);

        if ($target === false || (! isset($target['scheme']) && ! isset($target['host']))) {
            return false;
        }

        $scheme = strtolower($target['scheme'] ?? $request->getScheme());
        $host = strtolower($target['host'] ?? '');
        $port = $target['port'] ?? self::DEFAULT_PORTS[$scheme] ?? null;

        return [$scheme, $host, $port] !== [$request->getScheme(), $request->getHost(), (int) $request->getPort()];
    }
}
