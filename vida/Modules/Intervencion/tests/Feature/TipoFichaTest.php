<?php

namespace Modules\Intervencion\Tests\Feature;

use App\Models\Audit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Modules\Intervencion\Models\Ficha;
use Modules\Intervencion\Models\TipoFicha;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests funcionales — Grupo H: Configuración de TipoFicha.
 *
 * @see docs/instrucciones-cli/tipo-ficha-implementacion.md
 * @see docs/modulo-intervencion.md §4.2, §10 Grupo H
 */
class TipoFichaTest extends TestCase
{
    use RefreshDatabase;

    // -------------------------------------------------------------------------
    // Helpers
    // -------------------------------------------------------------------------

    /**
     * @param array<int, array<string, mixed>> $extraCampos
     *
     * @return array{campos: array<int, array<string, mixed>>}
     */
    private function schemaValido(array $extraCampos = []): array
    {
        return [
            'campos' => array_merge([
                [
                    'id' => 'campo_texto',
                    'tipo' => 'texto',
                    'etiqueta' => 'Campo de texto',
                    'descripcion' => null,
                    'obligatorio' => true,
                    'orden' => 1,
                ],
            ], $extraCampos),
        ];
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * TF-INT-H01: TipoFicha con schema válido se guarda correctamente.
     */
    #[Test]
    public function tipo_ficha_con_schema_valido_se_guarda_correctamente(): void
    {
        // Sin contar la ficha inicial de la persona que siembra la migración (bloque E de la ficha sociodemográfica)
        $antes = TipoFicha::count();

        TipoFicha::create([
            'nombre' => 'Test',
            'schema' => $this->schemaValido(),
            'activo' => true,
        ]);

        $this->assertEquals($antes + 1, TipoFicha::count());
    }

    /**
     * TF-INT-H02: TipoFicha sin clave 'campos' en schema lanza ValidationException.
     *
     * Negativo: si se elimina la validación de booted(), este test debe fallar.
     */
    #[Test]
    public function tipo_ficha_sin_clave_campos_lanza_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        TipoFicha::create([
            'nombre' => 'Test',
            'schema' => ['otra_clave' => []],
            'activo' => true,
        ]);
    }

    /**
     * TF-INT-H03: TipoFicha con tipo de campo inválido lanza ValidationException.
     */
    #[Test]
    public function tipo_ficha_con_tipo_campo_invalido_lanza_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        TipoFicha::create([
            'nombre' => 'Test',
            'schema' => [
                'campos' => [
                    [
                        'id' => 'campo_desplegable',
                        'tipo' => 'desplegable',
                        'etiqueta' => 'Campo inválido',
                        'obligatorio' => false,
                        'orden' => 1,
                    ],
                ],
            ],
            'activo' => true,
        ]);
    }

    /**
     * TF-INT-H04: Campo 'select' sin opciones lanza ValidationException.
     */
    #[Test]
    public function campo_select_sin_opciones_lanza_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        TipoFicha::create([
            'nombre' => 'Test',
            'schema' => [
                'campos' => [
                    [
                        'id' => 'campo_select',
                        'tipo' => 'select',
                        'etiqueta' => 'Selección',
                        'obligatorio' => false,
                        'orden' => 1,
                        // opciones ausente
                    ],
                ],
            ],
            'activo' => true,
        ]);
    }

    /**
     * TF-INT-H05: Campo 'select' con menos de 2 opciones lanza ValidationException.
     */
    #[Test]
    public function campo_select_con_menos_de_dos_opciones_lanza_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        TipoFicha::create([
            'nombre' => 'Test',
            'schema' => [
                'campos' => [
                    [
                        'id' => 'campo_select',
                        'tipo' => 'select',
                        'etiqueta' => 'Selección',
                        'opciones' => ['Solo una'],
                        'obligatorio' => false,
                        'orden' => 1,
                    ],
                ],
            ],
            'activo' => true,
        ]);
    }

    /**
     * TF-INT-H06: Campo 'escala' sin 'tipo_escala_id' lanza ValidationException.
     */
    #[Test]
    public function campo_escala_sin_tipo_escala_id_lanza_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        TipoFicha::create([
            'nombre' => 'Test',
            'schema' => [
                'campos' => [
                    [
                        'id' => 'campo_escala',
                        'tipo' => 'escala',
                        'etiqueta' => 'Resultado escala',
                        'obligatorio' => false,
                        'orden' => 1,
                        // tipo_escala_id ausente
                    ],
                ],
            ],
            'activo' => true,
        ]);
    }

    /**
     * TF-INT-H07: IDs duplicados en el schema lanzan ValidationException.
     */
    #[Test]
    public function ids_duplicados_en_schema_lanzan_validation_exception(): void
    {
        $this->expectException(ValidationException::class);

        TipoFicha::create([
            'nombre' => 'Test',
            'schema' => [
                'campos' => [
                    [
                        'id' => 'campo_duplicado',
                        'tipo' => 'texto',
                        'etiqueta' => 'Campo A',
                        'obligatorio' => false,
                        'orden' => 1,
                    ],
                    [
                        'id' => 'campo_duplicado',
                        'tipo' => 'texto',
                        'etiqueta' => 'Campo B',
                        'obligatorio' => false,
                        'orden' => 2,
                    ],
                ],
            ],
            'activo' => true,
        ]);
    }

    /**
     * TF-INT-H08: Eliminar un campo de un TipoFicha con fichas asociadas está permitido.
     *
     * Con schema_snapshot, las fichas existentes conservan la definición original
     * de sus campos. Eliminar un campo del tipo es seguro: la ficha antigua lo
     * mostrará como «campo retirado» usando su snapshot.
     *
     * Negativo: si se reactiva la guardia de eliminación, este test debe fallar.
     */
    #[Test]
    public function h08_eliminar_campo_de_ficha_con_datos_asociados_esta_permitido(): void
    {
        $tipoFicha = TipoFicha::factory()->create([
            'schema' => ['campos' => [
                ['id' => 'campo_a', 'tipo' => 'texto', 'etiqueta' => 'Campo A', 'obligatorio' => false, 'orden' => 1],
                ['id' => 'campo_b', 'tipo' => 'texto', 'etiqueta' => 'Campo B', 'obligatorio' => false, 'orden' => 2],
            ]],
        ]);

        Ficha::factory()->create(['tipo_ficha_id' => $tipoFicha->id]);

        $this->assertTrue($tipoFicha->tieneFichasAsociadas());

        // Eliminar campo_b del schema — no debe lanzar excepción
        $tipoFicha->schema = ['campos' => [
            ['id' => 'campo_a', 'tipo' => 'texto', 'etiqueta' => 'Campo A', 'obligatorio' => false, 'orden' => 1],
        ]];
        $tipoFicha->save();

        $this->assertCount(1, $tipoFicha->fresh()->schema['campos']);
    }

    /**
     * TF-INT-H09: No se puede cambiar el tipo de un campo con datos asociados.
     */
    #[Test]
    public function no_se_puede_cambiar_tipo_campo_con_datos_asociados(): void
    {
        $tipoFicha = TipoFicha::create([
            'nombre' => 'Ficha un campo',
            'schema' => [
                'campos' => [
                    ['id' => 'campo_a', 'tipo' => 'texto', 'etiqueta' => 'Campo A', 'obligatorio' => false, 'orden' => 1],
                ],
            ],
            'activo' => true,
        ]);

        Ficha::factory()->create(['tipo_ficha_id' => $tipoFicha->id]);

        $this->expectException(ValidationException::class);

        // Intentar cambiar campo_a de 'texto' a 'numero'
        $tipoFicha->update([
            'schema' => [
                'campos' => [
                    ['id' => 'campo_a', 'tipo' => 'numero', 'etiqueta' => 'Campo A', 'obligatorio' => false, 'orden' => 1],
                ],
            ],
        ]);
    }

    /**
     * TF-INT-H10: Se puede añadir un campo nuevo a una ficha con datos asociados.
     */
    #[Test]
    public function se_puede_anadir_campo_nuevo_a_ficha_con_datos_asociados(): void
    {
        $tipoFicha = TipoFicha::create([
            'nombre' => 'Ficha ampliable',
            'schema' => [
                'campos' => [
                    ['id' => 'campo_a', 'tipo' => 'texto', 'etiqueta' => 'Campo A', 'obligatorio' => false, 'orden' => 1],
                ],
            ],
            'activo' => true,
        ]);

        Ficha::factory()->create(['tipo_ficha_id' => $tipoFicha->id]);

        // Actualizar añadiendo campo_b (manteniendo campo_a intacto)
        $tipoFicha->update([
            'schema' => [
                'campos' => [
                    ['id' => 'campo_a', 'tipo' => 'texto', 'etiqueta' => 'Campo A', 'obligatorio' => false, 'orden' => 1],
                    ['id' => 'campo_b', 'tipo' => 'texto', 'etiqueta' => 'Campo B', 'obligatorio' => false, 'orden' => 2],
                ],
            ],
        ]);

        $tipoFicha->refresh();

        $this->assertCount(2, $tipoFicha->schema['campos']);
    }

    /**
     * TF-LHF-26 — Cambiar el schema crea una versión con el schema anterior completo, deja
     * auditoría, y restaurar esa versión devuelve el schema intacto (incidencia del 17 nov).
     */
    #[Test]
    public function tf_lhf_26_tipo_ficha_versionado(): void
    {
        $original = $this->schemaValido([
            ['id' => 'campo_fecha', 'tipo' => 'fecha', 'etiqueta' => 'Fecha', 'descripcion' => 'Fecha del hecho', 'obligatorio' => false, 'orden' => 2],
        ]);
        $tipo = TipoFicha::create(['nombre' => 'Versionada', 'schema' => $original, 'activo' => true]);
        $this->actingAs(User::factory()->create());

        $tipo->update(['schema' => $this->schemaValido([
            ['id' => 'campo_fecha', 'tipo' => 'fecha', 'etiqueta' => 'Fecha', 'descripcion' => 'Fecha del hecho', 'obligatorio' => false, 'orden' => 2],
            ['id' => 'campo_nuevo', 'tipo' => 'texto', 'etiqueta' => 'Nuevo', 'descripcion' => null, 'obligatorio' => false, 'orden' => 3],
        ])]);

        // La versión guarda el schema anterior completo
        $version = $tipo->versiones()->sole();
        $guardado = is_string($version->datos['schema']) ? json_decode($version->datos['schema'], true) : $version->datos['schema'];
        // jsonb reordena las claves: se compara el contenido
        $this->assertEquals($original, $guardado);
        $this->assertTrue(Audit::where('auditable_type', TipoFicha::class)->where('auditable_id', $tipo->id)->where('accion', 'editar')->exists());

        // Restaurar la versión devuelve el schema intacto, no vacío
        $tipo->update(['schema' => $version->datos['schema']]);
        $this->assertEquals($original, $tipo->fresh()->schema);
        $this->assertCount(2, $tipo->fresh()->schema['campos']);
    }
}
