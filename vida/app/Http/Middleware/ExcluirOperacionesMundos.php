<?php

namespace App\Http\Middleware;

use App\Services\Mundos\BarreraEscrituras;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ExcluirOperacionesMundos
{
    public function __construct(private readonly BarreraEscrituras $barrera) {}

    public function handle(Request $peticion, Closure $siguiente): Response
    {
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
