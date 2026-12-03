<?php

namespace Tests\Feature\Auditoria;

use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Models\Ficha;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Purga de las auditorías antiguas con valores en claro (B14 de los bloqueantes de la 1.0,
 * criterio por contenido de DS-2026-12-03-06) y comprobación de que las nuevas quedan cifradas.
 *
 * @see docs/instrucciones-cli/2026-12-bloqueantes-1-0.md (fase 4, TF-BLQ-33 a 35)
 */
class PurgarEnClaroTest extends TestCase
{
    use RefreshDatabase;

    /** TF-BLQ-33 — `--simular` informa del recuento y no borra nada; sin él, borra solo las filas en claro. */
    #[Test]
    public function tf_blq_33_purga_simulada_y_real(): void
    {
        $ciudadano = Ciudadano::factory()->create();
        $enClaro = $this->auditoria(Ciudadano::class, $ciudadano->id, ['nombre' => 'Ana'], ['nombre' => 'Ana María']);
        $cifrada = $this->auditoria(Ciudadano::class, $ciudadano->id, ['nombre' => encrypt('Ana', false)], ['nombre' => encrypt('Ana María', false)]);
        $sinCifrados = $this->auditoria(Ciudadano::class, $ciudadano->id, ['activo' => true], ['activo' => false]);
        $fichaEnClaro = $this->auditoria(Ficha::class, 1, [], ['datos' => ['campo' => 'texto en claro'], 'completada' => true]);
        $total = Audit::count();

        $this->artisan('auditoria:purgar-en-claro', ['--simular' => true])
            ->expectsOutputToContain('2 de '.$total)
            ->assertSuccessful();
        $this->assertSame($total, Audit::count(), 'Simular no borra nada');

        $this->artisan('auditoria:purgar-en-claro')->assertSuccessful();

        $this->assertNull(Audit::find($enClaro->id));
        $this->assertNull(Audit::find($fichaEnClaro->id));
        $this->assertNotNull(Audit::find($cifrada->id), 'Lo cifrado se queda');
        $this->assertNotNull(Audit::find($sinCifrados->id), 'Sin campos cifrados se queda');
    }

    /** TF-BLQ-34 — Con APP_ENV=production el comando se niega y no borra. [negativo] */
    #[Test]
    public function tf_blq_34_se_niega_en_produccion(): void
    {
        $ciudadano = Ciudadano::factory()->create();
        $enClaro = $this->auditoria(Ciudadano::class, $ciudadano->id, ['nombre' => 'Ana'], ['nombre' => 'Ana María']);

        $this->app['env'] = 'production';
        $this->artisan('auditoria:purgar-en-claro')->assertFailed();
        $this->app['env'] = 'testing';

        $this->assertNotNull(Audit::find($enClaro->id));
    }

    /** TF-BLQ-35 — Editar un ciudadano y una ficha deja en `audits` los campos cifrados, no en claro. [negativo] */
    #[Test]
    public function tf_blq_35_auditorias_nuevas_cifradas(): void
    {
        $this->actingAs(User::factory()->create());
        $ciudadano = Ciudadano::factory()->create(['nombre' => 'Nombre Antiguo']);
        $ciudadano->update(['nombre' => 'Nombre Nuevo', 'apellido1' => 'Apellido Nuevo']);

        $ficha = Ficha::factory()->create(['notas' => 'Nota inicial', 'datos' => ['campo' => 'valor inicial']]);
        $ficha->update(['notas' => 'Nota corregida', 'datos' => ['campo' => 'valor corregido']]);

        $filas = Audit::whereIn('auditable_type', [Ciudadano::class, Ficha::class])->get();
        $this->assertNotEmpty($filas);
        $json = $filas->map(fn (Audit $a) => json_encode([$a->datos_antes, $a->datos_despues]))->implode(' ');
        foreach (['Nombre Antiguo', 'Nombre Nuevo', 'Apellido Nuevo', 'Nota inicial', 'Nota corregida', 'valor inicial', 'valor corregido'] as $texto) {
            $this->assertStringNotContainsString($texto, $json, "«{$texto}» no queda en claro");
        }

        $this->artisan('auditoria:purgar-en-claro', ['--simular' => true])->expectsOutputToContain('0 de ')->assertSuccessful();
    }

    /**
     * @param array<string, mixed> $antes
     * @param array<string, mixed> $despues
     */
    private function auditoria(string $tipo, int $id, array $antes, array $despues): Audit
    {
        return Audit::withoutEvents(fn () => Audit::create([
            'accion' => 'editar',
            'auditable_type' => $tipo,
            'auditable_id' => $id,
            'datos_antes' => $antes,
            'datos_despues' => $despues,
        ]));
    }
}
