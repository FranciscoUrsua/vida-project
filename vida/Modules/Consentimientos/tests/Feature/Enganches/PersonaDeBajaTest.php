<?php

namespace Modules\Consentimientos\Tests\Feature\Enganches;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Centro\Models\InscripcionSesion;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Services\Actividades\InscripcionActividadService;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-CON-51 — Una persona dada de baja no supera la verificación de requisitos: la acción no se hace
 * (correcciones 11-14, tarea 3; antes, `withoutGlobalScopes()` la encontraba y la inscripción seguía).
 */
class PersonaDeBajaTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
    }

    /** TF-CON-51 — Inscribir en una actividad a una persona dada de baja falla y no deja inscripción. [negativo] */
    #[Test]
    public function tf_con_51_persona_de_baja_no_supera_la_verificacion(): void
    {
        $sesion = SesionActividad::create([
            'actividad_id' => $this->actividadEn($this->ciamVallecas, 'Taller')->id,
            'fecha' => '2026-12-21', 'hora_inicio' => '10:00', 'hora_fin' => '12:00', 'estado' => 'programada',
        ]);
        $inscripciones = app(InscripcionActividadService::class);

        $this->ana->delete();
        $this->assertThrows(fn () => $inscripciones->inscribir($sesion, $this->ana, $this->psicologaVallecas), ModelNotFoundException::class);
        $this->assertSame(0, InscripcionSesion::where('ciudadano_id', $this->ana->id)->count());

        $this->ana->restore();
        $this->assertSame($this->ana->id, $inscripciones->inscribir($sesion, $this->ana, $this->psicologaVallecas)->ciudadano_id);
    }
}
