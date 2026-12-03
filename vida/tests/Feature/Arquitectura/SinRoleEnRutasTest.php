<?php

namespace Tests\Feature\Arquitectura;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Rutas;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-BLQ-22 — Ninguna ruta registrada usa el middleware `role:` ni `role_or_permission:`: lo que
 * depende de una persona va por policy y lo demás por permiso (R4.4, bloqueantes de la 1.0). Mira
 * las rutas ya montadas, también las de los grupos y los módulos, que el test estático
 * (AutorizacionFueraDePoliciesTest) no ve si el middleware se arma con variables.
 */
class SinRoleEnRutasTest extends TestCase
{
    #[Test]
    public function tf_blq_22_ninguna_ruta_usa_el_middleware_role(): void
    {
        $conRol = collect(Rutas::getRoutes()->getRoutes())
            ->filter(fn (Route $ruta) => collect($ruta->gatherMiddleware())
                ->contains(fn ($m) => is_string($m) && Str::startsWith($m, ['role:', 'role_or_permission:'])))
            ->map(fn (Route $ruta) => $ruta->getName() ?? $ruta->uri())
            ->values()
            ->all();

        $this->assertNotEmpty(Rutas::getRoutes()->getRoutes(), 'Hay rutas que revisar');
        $this->assertSame([], $conRol, 'Rutas con `role:`: '.implode(', ', $conRol));
    }
}
