<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Nadie usa el portal con una cuenta que no ha aceptado los términos y la
 * privacidad.
 *
 * Pasa con la primera entrada con Google: el callback crea la cuenta e
 * inicia la sesión antes de pedir el consentimiento, que se recoge en
 * `/auth/google/complete`. Sin este filtro bastaba con abrir otra URL para
 * saltarse esa pantalla (y, con el email ya confirmado por Google,
 * autorizar apps o jugar). Solo quedan abiertas la propia pantalla, salir,
 * las páginas legales y el cambio de idioma.
 *
 * Las navegaciones van a la pantalla de consentimiento guardando la URL,
 * así que tras aceptar el usuario sigue donde iba (p. ej. la autorización
 * de una app). Las llamadas JSON reciben 403.
 */
class EnsureTermsAccepted
{
    /**
     * Rutas que se pueden usar sin haber aceptado.
     *
     * @var list<string>
     */
    private const array ALLOWED_ROUTES = [
        'auth.google.complete',
        'auth.google.complete.store',
        'auth.google.cancel',
        'logout',
        'legal.show',
        'locale.update',
    ];

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->terms_accepted_at !== null || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            abort(403, __('auth.consent.pending'));
        }

        return redirect()->guest(route('auth.google.complete'));
    }
}
