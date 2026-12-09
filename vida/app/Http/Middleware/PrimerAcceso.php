<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Redirige a inicio si el usuario ya ha completado el onboarding.
 * Solo actúa sobre rutas protegidas con este middleware.
 */
class PrimerAcceso
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->primer_acceso) {
            return redirect()->route('inicio');
        }

        return $next($request);
    }
}
