<?php

namespace Tests\Feature\Anonimizacion;

use App\Exceptions\Anonimizacion\PerfilAnonimizacionInactivoException;
use App\Exceptions\Anonimizacion\PerfilAnonimizacionInvalidoException;
use App\Exceptions\Anonimizacion\PerfilAnonimizacionNotFoundException;
use App\Models\Ciudadano;
use App\Services\Api\AnonimizadorService;
use Database\Factories\PerfilAnonimizacionFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Grupo 4 — AnonimizadorService (contrato del servicio).
 * Ver docs/tests-anonimizacion.md § Grupo 4.
 */
class AnonimizadorServiceTest extends TestCase
{
    use RefreshDatabase;

    private AnonimizadorService $servicio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->servicio = app(AnonimizadorService::class);
    }

    // -------------------------------------------------------------------------
    // 4.1 El servicio acepta una colección y un perfil y devuelve una colección
    // -------------------------------------------------------------------------

    #[Test]
    public function acepta_coleccion_y_devuelve_coleccion_de_arrays(): void
    {
        PerfilAnonimizacionFactory::new()->analiticaInterna()->create();
        $n = 5;
        $registros = collect(array_map(
            fn (int $i) => ['id' => $i, 'nombre' => "Persona {$i}", 'apellido1' => 'Test', 'fecha_nacimiento' => '1980-01-01', 'sexo' => 'mujer'],
            range(1, $n)
        ));

        $resultado = $this->servicio->anonimizar($registros, 'analitica_interna');

        $this->assertInstanceOf(Collection::class, $resultado);
        $this->assertCount($n, $resultado);

    }

    #[Test]
    public function identidad_canonica_nula_no_se_sustituye_por_el_id_del_hecho(): void
    {
        PerfilAnonimizacionFactory::new()->supervisionInterna()->create();
        $resultado = $this->servicio->anonimizar(collect([[
            'id' => 8821,
            'ciudadano_id' => null,
            'nombre' => 'Persona',
        ]]), 'supervision_interna')->first();

        $this->assertArrayNotHasKey('alias_ciudadano', $resultado);
        $this->assertArrayNotHasKey('id', $resultado);
    }

    // -------------------------------------------------------------------------
    // 4.2 El servicio es transparente para el código consumidor
    // -------------------------------------------------------------------------

    #[Test]
    public function el_servicio_es_transparente_para_el_codigo_consumidor(): void
    {
        PerfilAnonimizacionFactory::new()->supervisionInterna()->create();

        // El consumidor no necesita saber qué campos se transforman
        $registros = collect([['id' => 1, 'nombre' => 'Test', 'fecha_nacimiento' => '1980-01-01']]);

        $resultado = $this->servicio->anonimizar($registros, 'supervision_interna');

        $this->assertInstanceOf(Collection::class, $resultado);
        $this->assertCount(1, $resultado);
    }

    // -------------------------------------------------------------------------
    // 4.3 Perfil inexistente lanza excepción
    // -------------------------------------------------------------------------

    #[Test]
    public function perfil_inexistente_lanza_excepcion(): void
    {
        $this->expectException(PerfilAnonimizacionNotFoundException::class);

        $this->servicio->anonimizar(collect([['id' => 1]]), 'perfil_que_no_existe');
    }

    // -------------------------------------------------------------------------
    // 4.4 Perfil inactivo lanza excepción
    // -------------------------------------------------------------------------

    #[Test]
    public function perfil_inactivo_lanza_excepcion(): void
    {
        PerfilAnonimizacionFactory::new()->inactivo()->create(['nombre' => 'perfil_inactivo']);

        $this->expectException(PerfilAnonimizacionInactivoException::class);

        $this->servicio->anonimizar(collect([['id' => 1]]), 'perfil_inactivo');
    }

    // -------------------------------------------------------------------------
    // 4.5 La capa de transformación actúa después del descifrado
    // -------------------------------------------------------------------------

    #[Test]
    public function la_transformacion_actua_despues_del_descifrado(): void
    {
        PerfilAnonimizacionFactory::new()->supervisionInterna()->create();

        // El modelo Ciudadano tiene el campo 'nombre' con cast 'encrypted'.
        // Al llamar ->toArray(), Eloquent devuelve el valor descifrado.
        // El servicio suprime ese valor — nunca expone el texto cifrado en bruto.
        $ciudadano = Ciudadano::factory()->create(['nombre' => 'María Descifrada']);
        $coleccion = collect([$ciudadano]);

        $resultado = $this->servicio->anonimizar($coleccion, 'supervision_interna')->first();

        $this->assertArrayNotHasKey('nombre', $resultado,
            'El campo nombre debe estar suprimido tras la anonimización');
        // El alias seudonimizado sí debe estar presente
        $this->assertArrayHasKey('alias_ciudadano', $resultado);
    }

    // -------------------------------------------------------------------------
    // 4.6 Colección vacía devuelve colección vacía sin error
    // -------------------------------------------------------------------------

    #[Test]
    public function coleccion_vacia_devuelve_coleccion_vacia_sin_error(): void
    {
        PerfilAnonimizacionFactory::new()->analiticaInterna()->create();

        $resultado = $this->servicio->anonimizar(collect([]), 'analitica_interna');

        $this->assertInstanceOf(Collection::class, $resultado);
        $this->assertCount(0, $resultado);
    }

    // -------------------------------------------------------------------------
    // Verificación de que el servicio no importa clases de Modules\
    // -------------------------------------------------------------------------

    #[Test]
    public function el_servicio_no_tiene_dependencias_con_modulos_funcionales(): void
    {
        $contenido = file_get_contents(
            base_path('app/Services/Api/AnonimizadorService.php')
        );

        $this->assertStringNotContainsString(
            'Modules\\',
            $contenido,
            'AnonimizadorService no debe importar clases de módulos funcionales'
        );
    }

    #[Test]
    public function solo_devuelve_campos_declarados_explicitamente(): void
    {
        PerfilAnonimizacionFactory::new()->create([
            'nombre' => 'lista_positiva',
            'campos' => [['campo' => 'nombre', 'tecnica' => 'suprimir']],
        ]);

        $resultado = $this->servicio->anonimizar(collect([[
            'nombre' => 'Persona',
            'telefono' => '600000000',
            'campo_nuevo' => 'no debe salir',
        ]]), 'lista_positiva')->first();

        $this->assertSame([], $resultado);
    }

    #[Test]
    public function una_tecnica_desconocida_impide_la_transformacion(): void
    {
        PerfilAnonimizacionFactory::new()->create([
            'nombre' => 'tecnica_invalida',
            'campos' => [['campo' => 'nombre', 'tecnica' => 'pasar_sin_cambios']],
        ]);

        $this->expectException(PerfilAnonimizacionInvalidoException::class);

        $this->servicio->anonimizar(collect([['nombre' => 'Persona']]), 'tecnica_invalida');
    }

    #[Test]
    public function distrito_proxy_no_se_acepta_como_precision_territorial(): void
    {
        PerfilAnonimizacionFactory::new()->create([
            'nombre' => 'precision_invalida',
            'campos' => [[
                'campo' => 'codigo_postal',
                'tecnica' => 'generalizar',
                'precision' => 'distrito_proxy',
            ]],
        ]);

        $this->expectException(PerfilAnonimizacionInvalidoException::class);

        $this->servicio->anonimizar(collect([['codigo_postal' => '28004']]), 'precision_invalida');
    }
}
