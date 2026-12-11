<?php

namespace Modules\Encuestas\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware `encuestas.activas` (paso 1.4): imprimir y grabar responden 403 si el usuario no puede
 * recoger encuestas en su centro activo, por ejemplo porque el tipo del centro no tiene la opción.
 * La gestión de la recogida no pasa por aquí: desactivar la opción no oculta lo registrado.
 */
class EncuestasActivas
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user() !== null && Gate::forUser($request->user())->allows('encuestas-recoger'), 403, 'Las encuestas de satisfacción no están activas en tu centro.');

        return $next($request);
    }
}
