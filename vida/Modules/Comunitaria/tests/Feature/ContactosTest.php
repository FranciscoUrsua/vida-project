<?php

namespace Modules\Comunitaria\Tests\Feature;

use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Services\DirectorioService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo B (2/2) — Personas de contacto (TF-COM-07, 11 y 12).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class ContactosTest extends TestCase
{
    use ComunitariaTestSetup;
    use RefreshDatabase;

    /**
     * Escenario de intervención comunitaria.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarComunitaria();
    }

    /** TF-COM-07 — Contacto sin teléfono ni correo se rechaza. [negativo] */
    #[Test]
    public function tf_com_07_contacto_sin_telefono_ni_correo(): void
    {
        $this->expectException(DomainException::class);
        $this->servicio()->anadirContacto($this->centroSalud, ['nombre' => 'Sin datos'], $this->psicologaVallecas);
    }

    /** TF-COM-11 — Cambiar la referencia desmarca la anterior; la BD impide dos referencias activas. */
    #[Test]
    public function tf_com_11_cambio_de_referencia(): void
    {
        $this->servicio()->marcarReferencia($this->contactoSalud2, $this->psicologaVallecas);

        $this->assertTrue($this->contactoSalud2->fresh()->es_referencia);
        $this->assertFalse($this->contactoSalud1->fresh()->es_referencia);
        $this->assertSame(1, $this->centroSalud->contactos()->where('activo', true)->where('es_referencia', true)->count());

        // [negativo] El índice parcial de la BD rechaza una segunda referencia activa
        $this->expectException(QueryException::class);
        ContactoComunitario::whereKey($this->contactoSalud1->id)->update(['es_referencia' => true]);
    }

    /** TF-COM-12 — No se da de baja el último contacto; la referencia exige nueva referencia; la baja no borra. [negativo] */
    #[Test]
    public function tf_com_12_ultimo_contacto_y_referencia(): void
    {
        foreach ([
            fn () => $this->servicio()->darDeBajaContacto($this->contactoMesa, 'Deja la mesa', null, $this->psicologaVallecas),
            fn () => $this->servicio()->darDeBajaContacto($this->contactoSalud1, 'Se jubila', null, $this->psicologaVallecas),
        ] as $baja) {
            try {
                $baja();
                $this->fail('Debía rechazarse');
            } catch (DomainException) {
            }
        }
        $this->assertTrue($this->contactoMesa->fresh()->activo);
        $this->assertTrue($this->contactoSalud1->fresh()->activo);

        $this->servicio()->darDeBajaContacto($this->contactoSalud1, 'Se jubila', $this->contactoSalud2, $this->psicologaVallecas);

        $baja = ContactoComunitario::find($this->contactoSalud1->id);
        $this->assertNotNull($baja, 'La baja no borra');
        $this->assertFalse($baja->activo);
        $this->assertSame('Se jubila', $baja->motivo_baja);
        $this->assertTrue($this->contactoSalud2->fresh()->es_referencia);
    }

    /**
     * Servicio del directorio.
     *
     * @return DirectorioService
     */
    private function servicio(): DirectorioService
    {
        return app(DirectorioService::class);
    }
}
