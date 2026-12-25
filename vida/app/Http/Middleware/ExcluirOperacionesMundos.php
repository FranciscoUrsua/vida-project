<?php

namespace App\Http\Middleware;

use App\Services\Mundos\BarreraEscrituras;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Mantiene las peticiones fuera de restauraciones globales; si no puede entrar, responde 503. */
final class ExcluirOperacionesMundos
{
    public function __construct(private readonly BarreraEscrituras $barrera) {}

    public function handle(Request $peticion, Closure $siguiente): Response
    {
        if ($peticion->isMethod('GET') && $peticion->path() === 'up') {
            return $siguiente($peticion);
        }

        try {
            $salir = $this->barrera->entrar();
        } catch (\Throwable) {
            abort(503, 'Hay una operación de mundos o instantáneas en curso.');
        }

        try {
            return $siguiente($peticion);
        } finally {
            $salir();
        }
    }
}
