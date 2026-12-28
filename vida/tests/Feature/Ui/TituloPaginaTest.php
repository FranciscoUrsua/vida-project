<?php

namespace Tests\Feature\Ui;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class TituloPaginaTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /** TF-LFM-07 — Cada pantalla operativa tiene un solo h1: el suyo o, si no trae, el de la barra superior (D-02). */
    #[Test]
    public function tf_lfm_07_un_solo_h1_por_pagina(): void
    {
        $this->montarCircuito();
        $this->actingAs($this->tsNorte);

        $rutas = [
            route('ciudadania.ciudadano.ficha', $this->ana->id) => false,
            route('intervencion.recursos.index') => false,
            route('intervencion.ciudadano.show', $this->historiaAna->id) => true,
            route('intervencion.plan.show', $this->pisoAna->id) => true,
        ];
        foreach ($rutas as $ruta => $enLaBarra) {
            $html = (string) $this->get($ruta)->assertOk()->getContent();
            $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html), $ruta);
            $cabecera = substr($html, (int) strpos($html, 'op-topbar'), (int) strpos($html, 'op-main') - (int) strpos($html, 'op-topbar'));
            $this->assertSame($enLaBarra, str_contains($cabecera, '<h1'), $ruta);
        }
    }
}
