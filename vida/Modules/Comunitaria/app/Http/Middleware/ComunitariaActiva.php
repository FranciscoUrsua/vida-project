<?php

namespace Modules\Comunitaria\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware `comunitaria.activa`: las rutas del módulo responden 403 si el usuario no puede
 * usarlo, es decir, si su centro activo no tiene el módulo activo y tampoco es supervisión de
 * UO superior con algún centro que lo tenga (RN-01, paso 2.4). La habilidad la decide la
 * policy del directorio (`comunitaria.usar`).
 */
class ComunitariaActiva
{
    /**
     * Deja pasar solo a quien puede usar el módulo.
     *
     * @param Request $request
     * @param Closure(Request): Response $next
     *
     * @return Response
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user() !== null && Gate::forUser($request->user())->allows('comunitaria.usar'), 403, 'La intervención comunitaria no está activa en tu centro.');

        return $next($request);
    }
}
