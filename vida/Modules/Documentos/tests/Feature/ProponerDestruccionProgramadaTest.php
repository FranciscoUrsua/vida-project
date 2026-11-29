<?php

namespace Modules\Documentos\Tests\Feature;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Documentos\Database\Seeders\TiposDocumentalesSeeder;
use Modules\Documentos\Models\PropuestaEliminacion;
use Modules\Documentos\Models\TipoDocumental;
use Modules\Mensajes\Models\Alerta;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * `documentos:proponer-destruccion` en el planificador (paso 6.4 de la fase 6 de low hanging
 * fruit): semanal, los lunes a las 03:00, y sin efecto mientras ningún tipo documental tenga
 * plazo de conservación.
 */
class ProponerDestruccionProgramadaTest extends TestCase
{
    use RefreshDatabase;

    /** El comando está programado los lunes a las 03:00, sin solaparse. */
    #[Test]
    public function programado_los_lunes_a_las_tres(): void
    {
        $eventos = collect(app(Schedule::class)->events())
            ->filter(fn (Event $evento): bool => str_contains((string) $evento->command, 'documentos:proponer-destruccion'));

        $this->assertCount(1, $eventos);
        $this->assertSame('0 3 * * 1', $eventos->first()->expression);
        $this->assertTrue($eventos->first()->withoutOverlapping);
    }

    /** Sin tipos con `conservacion_anyos`, no crea ninguna propuesta ni genera alertas. [negativo] */
    #[Test]
    public function sin_plazos_de_conservacion_no_hace_nada(): void
    {
        $this->seed(TiposDocumentalesSeeder::class);
        $this->assertSame(0, TipoDocumental::whereNotNull('conservacion_anyos')->count());

        $this->artisan('documentos:proponer-destruccion')
            ->expectsOutputToContain('No hay versiones con el plazo de conservación vencido')
            ->assertSuccessful();

        $this->assertSame(0, PropuestaEliminacion::count());
        $this->assertSame(0, Alerta::count());
    }
}
