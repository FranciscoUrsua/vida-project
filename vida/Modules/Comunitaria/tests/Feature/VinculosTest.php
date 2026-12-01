<?php

namespace Modules\Comunitaria\Tests\Feature;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Services\VinculoConProgramacion;
use Modules\Comunitaria\Services\VinculoService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo C — Vínculos de un centro con el directorio (TF-COM-14 a 17).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class VinculosTest extends TestCase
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

    /** TF-COM-14 — La supervisión del centro vincula; la psicóloga, no. [negativo] */
    #[Test]
    public function tf_com_14_crear_vinculo(): void
    {
        $entidad = $this->entidadNueva();

        try {
            $this->servicio()->crear($this->ciamVallecas, $entidad, [], $this->psicologaVallecas);
            $this->fail('La psicóloga no vincula');
        } catch (AuthorizationException) {
        }

        $vinculo = $this->servicio()->crear($this->ciamVallecas, $entidad, ['referente_usuario_id' => $this->psicologaVallecas->id], $this->directoraVallecas);
        $this->assertTrue($vinculo->activo);
        $this->assertSame($this->psicologaVallecas->id, $vinculo->referente_usuario_id);
    }

    /** TF-COM-15 — Un segundo vínculo activo con la misma entidad se rechaza; tras la baja, se puede. [negativo] */
    #[Test]
    public function tf_com_15_vinculo_duplicado(): void
    {
        try {
            $this->servicio()->crear($this->ciamVallecas, $this->centroSalud, [], $this->directoraVallecas);
            $this->fail('Debía rechazarse el duplicado');
        } catch (DomainException) {
        }

        $this->servicio()->darDeBaja($this->vinculoSalud, 'Fin de la colaboración', $this->directoraVallecas);
        $nuevo = $this->servicio()->crear($this->ciamVallecas, $this->centroSalud, [], $this->directoraVallecas);
        $this->assertTrue($nuevo->activo);
    }

    /** TF-COM-16 — El rol del centro se acepta en un espacio y se rechaza en una entidad. [negativo] */
    #[Test]
    public function tf_com_16_rol_solo_en_espacios(): void
    {
        $this->servicio()->actualizar($this->vinculoMesa, ['rol_centro' => 'coordina'], $this->directoraVallecas);
        $this->assertSame('coordina', $this->vinculoMesa->fresh()->rol_centro);

        $this->expectException(DomainException::class);
        $this->servicio()->actualizar($this->vinculoSalud, ['rol_centro' => 'coordina'], $this->directoraVallecas);
    }

    /** TF-COM-17 — Baja con una reunión futura programada: se rechaza y la lista; cancelada, se acepta. [negativo] */
    #[Test]
    public function tf_com_17_baja_con_reuniones_futuras(): void
    {
        $reunion = app(ReunionComunitariaService::class)->programar($this->vinculoSalud, $this->datosReunion([
            'tipo_evento' => 'coordinacion_entidad', 'fecha' => '2026-12-16', 'hora_inicio' => '10:00', 'hora_fin' => '11:00',
        ]), $this->directoraVallecas)->registro;

        try {
            $this->servicio()->darDeBaja($this->vinculoSalud, 'Fin', $this->directoraVallecas);
            $this->fail('Con una reunión futura debía rechazarse');
        } catch (VinculoConProgramacion $e) {
            $this->assertSame([$reunion->evento_agenda_id], $e->eventos->pluck('id')->all());
        }
        $this->assertTrue($this->vinculoSalud->fresh()->activo);

        app(ReunionComunitariaService::class)->cancelar($reunion, 'Se aplaza', $this->directoraVallecas);
        $this->servicio()->darDeBaja($this->vinculoSalud, 'Fin', $this->directoraVallecas);
        $this->assertFalse($this->vinculoSalud->fresh()->activo);
    }

    /**
     * Servicio de vínculos.
     *
     * @return VinculoService
     */
    private function servicio(): VinculoService
    {
        return app(VinculoService::class);
    }

    /**
     * Entidad del directorio sin vínculo.
     *
     * @return EntidadComunitaria
     */
    private function entidadNueva(): EntidadComunitaria
    {
        $entidad = EntidadComunitaria::create(['nombre' => 'IES Vallecas', 'tipo_entidad' => 'publica', 'sector' => 'educacion', 'activo' => true]);
        $entidad->contactos()->create(['nombre' => 'Jefatura', 'email' => 'jefatura@ies.test', 'es_referencia' => true, 'activo' => true]);

        return $entidad;
    }
}
