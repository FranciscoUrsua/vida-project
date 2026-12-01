<?php

namespace Modules\Comunitaria\Tests\Feature;

use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Services\DirectorioService;
use Modules\Comunitaria\Services\VinculoService;
use Modules\Comunitaria\Tests\Concerns\ComunitariaTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo B (1/2) — Directorio: altas, duplicados, edición y bajas (TF-COM-05, 06, 08, 09, 10 y 13).
 *
 * @see docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md
 */
class DirectorioTest extends TestCase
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

    /** TF-COM-05 — Alta con contacto: entidad activa y el contacto es la referencia. */
    #[Test]
    public function tf_com_05_alta_con_contacto(): void
    {
        $entidad = $this->servicio()->crearEntidad($this->datosEntidad(), ['nombre' => 'Ana', 'telefono' => '600000000'], $this->psicologaVallecas);

        $this->assertTrue($entidad->activo);
        $this->assertSame($this->psicologaVallecas->id, $entidad->creado_por_id);
        $this->assertSame('Ana', $entidad->contactoReferencia()?->nombre);
    }

    /** TF-COM-06 — Alta sin contacto se rechaza (espacio y entidad). [negativo] */
    #[Test]
    public function tf_com_06_alta_sin_contacto(): void
    {
        foreach ([
            fn () => $this->servicio()->crearEntidad($this->datosEntidad(), [], $this->psicologaVallecas),
            fn () => $this->servicio()->crearEspacio(['nombre' => 'Red de salud', 'tipo_espacio' => 'red'], [], $this->psicologaVallecas),
        ] as $alta) {
            try {
                $alta();
                $this->fail('El alta sin contacto debía rechazarse');
            } catch (DomainException) {
            }
        }
        $this->assertSame(1, EntidadComunitaria::count());
        $this->assertSame(1, EspacioComunitario::count());
    }

    /** TF-COM-08 — Duplicados: por NIF normalizado y por nombre parecido; avisa sin impedir. */
    #[Test]
    public function tf_com_08_duplicados(): void
    {
        $porNif = $this->servicio()->posiblesDuplicados('entidad', ['nombre' => 'Centro de Salud', 'nif' => 'q-2800000a']);
        $this->assertSame([$this->centroSalud->id], array_map(fn ($m) => $m->id, $porNif));

        $porNombre = $this->servicio()->posiblesDuplicados('entidad', ['nombre' => 'centro de salud']);
        $this->assertContains($this->centroSalud->id, array_map(fn ($m) => $m->id, $porNombre));

        // Se puede guardar igualmente
        $this->servicio()->crearEntidad(['nombre' => 'Centro de Salud', 'tipo_entidad' => 'publica', 'sector' => 'salud', 'nif' => 'q-2800000a'], ['nombre' => 'Rosa', 'email' => 'rosa@salud.test'], $this->psicologaVallecas);
        $this->assertSame(2, EntidadComunitaria::where('nif', 'Q2800000A')->count());
    }

    /** TF-COM-09 — `consulta_basica` edita el directorio: alta, edición y contacto. */
    #[Test]
    public function tf_com_09_consulta_basica_edita_el_directorio(): void
    {
        $this->servicio()->crearEntidad($this->datosEntidad(), ['nombre' => 'Ana', 'telefono' => '600000000'], $this->auxVallecas);
        $this->servicio()->actualizar($this->centroSalud, ['telefono' => '910000099'], $this->auxVallecas);
        $this->servicio()->anadirContacto($this->centroSalud, ['nombre' => 'Inés', 'email' => 'ines@salud.test'], $this->auxVallecas);

        $this->assertSame('910000099', $this->centroSalud->fresh()->telefono);
        $this->assertSame(3, $this->centroSalud->contactosActivos()->count());
    }

    /** TF-COM-10 — Otro centro sin módulo no edita. [negativo] */
    #[Test]
    public function tf_com_10_otro_centro_sin_modulo_no_edita(): void
    {
        $this->expectException(AuthorizationException::class);
        $this->servicio()->actualizar($this->centroSalud, ['telefono' => '910000099'], $this->tsNorte);
    }

    /** TF-COM-13 — Solo la administración da de baja; la entidad de baja no admite vínculos nuevos. [negativo] */
    #[Test]
    public function tf_com_13_baja_de_entidad(): void
    {
        try {
            $this->servicio()->darDeBaja($this->centroSalud, 'Cierra', $this->directoraVallecas);
            $this->fail('La supervisión no da de baja el directorio');
        } catch (AuthorizationException) {
        }

        $this->servicio()->darDeBaja($this->centroSalud, 'Cierra el centro', $this->admin);
        $this->assertFalse($this->centroSalud->fresh()->activo);
        $this->assertSame('Cierra el centro', $this->centroSalud->fresh()->motivo_baja);

        $this->expectException(DomainException::class);
        app(VinculoService::class)->crear($this->cssNorte, $this->centroSalud->fresh(), [], $this->admin);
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

    /**
     * Datos de una entidad nueva.
     *
     * @return array<string, mixed>
     */
    private function datosEntidad(): array
    {
        return ['nombre' => 'Asociación Vecinal Entrevías', 'tipo_entidad' => 'tercer_sector', 'sector' => 'otros'];
    }
}
