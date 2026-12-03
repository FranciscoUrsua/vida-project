<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * B2 de los bloqueantes de la 1.0: quien tiene una contraseña asignada por otro (alta o cambio
 * en el backoffice) solo puede abrir «Cambiar contraseña» y cerrar la sesión hasta cambiarla.
 *
 * Está en el grupo `web` y en el panel de Filament. Es persistente en Livewire: la petición de
 * actualización (`livewire.update`) pasa aquí sin comprobar, y Livewire vuelve a aplicar este
 * middleware con la ruta de la página donde se montó el componente, que es lo que decide.
 */
class ExigirCambioContrasena
{
    /** Rutas abiertas mientras la contraseña está pendiente de cambio. */
    private const RUTAS_PERMITIDAS = ['cuenta.contrasena', 'logout'];

    /**
     * @param Closure(Request): Response $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();
        if (! $usuario instanceof User || ! $usuario->debe_cambiar_contrasena) {
            return $next($request);
        }

        $ruta = (string) $request->route()?->getName();
        if (in_array($ruta, self::RUTAS_PERMITIDAS, true) || Str::endsWith($ruta, 'livewire.update')) {
            return $next($request);
        }

        return redirect()->route('cuenta.contrasena');
    }
}
