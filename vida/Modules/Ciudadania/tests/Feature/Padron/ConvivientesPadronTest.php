<?php

namespace Modules\Ciudadania\Tests\Feature\Padron;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Ciudadania\Http\Livewire\ConvivientesPadron;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Models\UnidadConvivenciaMiembro;
use Modules\Ciudadania\Services\NormalizadorCiudadano;
use Modules\Ciudadania\Services\Padron\ConvivientesPadronService;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\UnidadConvivenciaService;
use Modules\Organizacion\Models\Configuracion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-PAD-24 a 28, 34 y 35: lista de convivientes propuestos por el Padrón.
 *
 * @see docs/instrucciones-cli/2026-12-padron-conectores.md (grupo E)
 */
class ConvivientesPadronTest extends TestCase
{
    use RefreshDatabase;

    private UnidadOrganizativa $uo;

    private User $tsr;

    private Ciudadano $titular;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->seed(TipoRelacionSeeder::class);

        $this->uo = UnidadOrganizativa::create(['nombre' => 'CSS Padrón', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        Centro::create([
            'tipo_centro_id' => $this->tipoCentroId(),
            'nombre' => 'Centro Padrón',
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $this->uo->id,
            'activo' => true,
            'fecha_alta' => today()->toDateString(),
        ]);
        $this->tsr = $this->usuario('tsr.padron', 'intervencion');
        $this->titular = $this->persona('Lucía', 'Romero');
        HistoriaSocial::create(['ciudadano_id' => $this->titular->id, 'unidad_organizativa_id' => $this->uo->id, 'ciudadano_protegido' => false, 'estado' => 'abierta']);
    }

    // TF-PAD-24 [negativo: del no marcado no queda nada]
    #[Test]
    public function confirmar_con_parentesco_guarda_solo_a_los_marcados(): void
    {
        $antes = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->count();

        $this->lista($this->familia())
            ->set('marcadas.0', true)->set('relaciones.0', 'conyuge')
            ->set('marcadas.1', true)->set('relaciones.1', 'hijo')
            ->call('confirmar')
            ->assertHasNoErrors()
            ->assertDispatched('convivientes-padron-terminados', anadidas: 2)
            ->assertSee('Añadidas 2 personas a la unidad de convivencia.');

        $nuevos = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->where('id', '!=', $this->titular->id)->get();
        $this->assertSame($antes + 2, Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->count());
        $this->assertEqualsCanonicalizing(['Andrés', 'Pablo'], $nuevos->pluck('nombre')->all());
        $this->assertNotContains('Sara', $nuevos->pluck('nombre')->all());

        $uc = $this->ucDelTitular();
        $miembros = $uc->miembrosActivos()->where('ciudadano_id', '!=', $this->titular->id)->get();
        $this->assertCount(2, $miembros);
        $this->assertTrue($miembros->every(fn (UnidadConvivenciaMiembro $m) => $m->fuente === 'padron' && ! $m->verificado));

        $this->assertSame(2, CiudadanoRelacion::where('ciudadano_id', $this->titular->id)->count());
        $this->assertSame(2, CiudadanoRelacion::where('ciudadano_relacionado_id', $this->titular->id)->count());

        $identificadores = CiudadanoIdentificador::whereIn('ciudadano_id', $nuevos->pluck('id'))->get();
        $this->assertEqualsCanonicalizing(['77777777B', '88888888Y'], $identificadores->pluck('valor')->all());
        $this->assertTrue($identificadores->every(fn (CiudadanoIdentificador $i) => $i->fuente === 'padron' && ! $i->verificado));
        // El domicilio es el del titular
        $this->assertTrue($nuevos->every(fn (Ciudadano $c) => $c->direccion_texto === $this->titular->direccion_texto));
    }

    // TF-PAD-25 [negativo]
    #[Test]
    public function una_fila_marcada_sin_relacion_no_se_puede_confirmar(): void
    {
        $this->lista($this->familia())
            ->set('marcadas.0', true)
            ->call('confirmar')
            ->assertHasErrors(['relaciones.0'])
            ->assertNotDispatched('convivientes-padron-terminados');

        $this->assertSame(1, Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->count());

        // También en el servicio, aunque la llamada no pase por el componente
        $this->expectException(DomainException::class);
        app(ConvivientesPadronService::class)->confirmar($this->tsr, $this->titular, $this->familia(), [0 => '']);
    }

    // TF-PAD-26
    #[Test]
    public function sin_relacion_de_parentesco_crea_el_miembro_sin_relacion(): void
    {
        $this->lista($this->familia())
            ->set('marcadas.0', true)->set('relaciones.0', ConvivientesPadronService::SIN_PARENTESCO)
            ->call('confirmar')
            ->assertHasNoErrors();

        $this->assertSame(2, $this->ucDelTitular()->miembrosActivos()->count());
        $this->assertSame(0, CiudadanoRelacion::where('ciudadano_id', $this->titular->id)->count());
    }

    // TF-PAD-27
    #[Test]
    public function quien_ya_esta_en_vida_se_enlaza_y_quien_ya_convive_no_se_duplica(): void
    {
        $andres = $this->persona('Andrés', 'Molina', ['telefono' => '600000001']);
        CiudadanoIdentificador::create(['ciudadano_id' => $andres->id, 'tipo' => 'nif', 'valor' => '77777777B', 'fecha_inicio' => '2020-01-01', 'verificado' => true, 'fuente' => 'manual']);
        $pablo = $this->persona('Pablo', 'Molina');
        CiudadanoIdentificador::create(['ciudadano_id' => $pablo->id, 'tipo' => 'nif', 'valor' => '88888888Y', 'fecha_inicio' => '2020-01-01', 'verificado' => false, 'fuente' => 'manual']);
        $uc = app(UnidadConvivenciaService::class)->crear($this->titular);
        $uc->agregarMiembro($pablo->id);
        $antes = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->count();

        $lista = $this->lista($this->familia())
            ->assertSee('Ya está en VIDA')
            ->assertSee('Ya es conviviente');
        $filas = collect($lista->instance()->filas)->keyBy('indice');
        $this->assertSame($andres->id, $filas[0]['ciudadanoId']);
        $this->assertTrue($filas[1]['yaConviviente']);

        $lista->set('marcadas.0', true)->set('relaciones.0', 'conyuge')
            ->set('marcadas.1', true)->set('relaciones.1', 'hijo')
            ->call('confirmar')
            ->assertHasNoErrors();

        $this->assertSame($antes, Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->count());
        $this->assertSame('600000001', $andres->fresh()?->telefono);
        $this->assertSame(1, $uc->miembrosActivos()->where('ciudadano_id', $andres->id)->count());
        $this->assertSame(1, $uc->miembrosActivos()->where('ciudadano_id', $pablo->id)->count());
        $this->assertSame(0, CiudadanoRelacion::where('ciudadano_id', $this->titular->id)->where('ciudadano_relacionado_id', $pablo->id)->count());
    }

    // TF-PAD-34 [negativo] (correcciones 11-14, tarea 11.2): el alta del Padrón y el alta de VIDA
    // usan la misma regla de nivel; la parte del alta la fija nivel_identificacion_… de AltaCiudadanoTest
    #[Test]
    public function el_alta_del_padron_da_el_nivel_de_la_regla_comun(): void
    {
        $casos = [
            'con documento' => [$this->habitante('Inés', 'Vega', '1990-04-04', '12345678Z'), 'identificado'],
            'con nombre y fecha' => [$this->habitante('Juan', 'Vega', '1992-05-05', null), 'probable'],
            'sin documento ni fecha' => [new HabitantePadron(null, null, null, 'Luz', 'Vega', 'Romero', null, 'F', 'Calle de Ejemplo 1, 3º B, 28001 Madrid'), 'no_identificado'],
        ];
        $convivientes = array_column($casos, 0);
        $sinParentesco = array_fill(0, 3, ConvivientesPadronService::SIN_PARENTESCO);

        $anadidas = app(ConvivientesPadronService::class)->confirmar($this->tsr, $this->titular, $convivientes, $sinParentesco);
        $this->assertCount(3, $anadidas);

        foreach (array_values($casos) as $i => [$habitante, $nivel]) {
            $caso = array_keys($casos)[$i];
            $this->assertSame($nivel, NormalizadorCiudadano::nivelIdentificacion($habitante->valorDocumento, $habitante->nombre, $habitante->fechaNacimiento), "Regla común, {$caso}.");
            $persona = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($anadidas[$i]['id']);
            $this->assertSame($nivel, $persona?->nivel_identificacion, "Alta del Padrón, {$caso}.");
        }
    }

    // TF-PAD-35 [negativo] (DS-2026-12-14-08): el corte sin documento es `matching.umbral_conviviente_padron`
    #[Test]
    public function el_corte_de_un_conviviente_sin_documento_se_configura(): void
    {
        // Puntuaciones del matching con la misma fecha: 0,85 con el mismo apellido y 0,70 con uno parecido
        $sara = $this->persona('Sara', 'Molina', ['fecha_nacimiento' => '2018-07-09']);
        $nora = $this->persona('Nora', 'Molinero', ['fecha_nacimiento' => '2016-02-03']);
        $propuestos = [
            $this->habitante('Sara', 'Molina', '2018-07-09', null),
            $this->habitante('Nora', 'Molina', '2016-02-03', null),
        ];
        $enlazados = fn (): array => collect(app(ConvivientesPadronService::class)->filas($this->tsr, $this->titular, $propuestos))->pluck('ciudadanoId')->all();

        $this->assertSame([$sara->id, null], $enlazados());

        $clave = Configuracion::create(['clave' => 'matching.umbral_conviviente_padron', 'valor' => '0.70', 'tipo' => 'numero']);
        $this->assertSame([$sara->id, $nora->id], $enlazados());

        $clave->update(['valor' => '0.86']);
        $this->assertSame([null, null], $enlazados());
    }

    // TF-PAD-28 [negativo]
    #[Test]
    public function los_protegidos_no_aparecen_en_la_lista_ni_en_la_pagina(): void
    {
        $otraUo = UnidadOrganizativa::create(['nombre' => 'CSS otro', 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);
        $remedios = $this->persona('Remedios', 'Oculta', ['colectivo_extra_protegido' => true]);
        HistoriaSocial::create(['ciudadano_id' => $remedios->id, 'unidad_organizativa_id' => $otraUo->id, 'ciudadano_protegido' => true, 'estado' => 'abierta']);
        CiudadanoIdentificador::create(['ciudadano_id' => $remedios->id, 'tipo' => 'nif', 'valor' => '13131313S', 'fecha_inicio' => '2020-01-01', 'verificado' => true, 'fuente' => 'manual']);

        $convivientes = [
            $this->habitante('Irene', 'Soler', '1962-04-18', '99999999R'),
            $this->habitante('Tomás', 'Ibáñez', '1960-06-06', '12121212M', protegido: true),
            $this->habitante('Remedios', 'Oculta', '1980-01-01', '13131313S'),
        ];

        $lista = $this->lista($convivientes)
            ->assertSee('Irene Soler')
            ->assertDontSee('Tomás')
            ->assertDontSee('Ibáñez')
            ->assertDontSee('Remedios')
            ->assertDontSee('Oculta');
        $this->assertSame([0], array_column($lista->instance()->filas, 'indice'));

        // Marcar a mano un índice oculto no lo guarda
        $this->expectException(AuthorizationException::class);
        app(ConvivientesPadronService::class)->confirmar($this->tsr, $this->titular, $convivientes, [2 => 'hermano']);
    }

    /**
     * @param list<HabitantePadron> $convivientes
     *
     * @return Testable<ConvivientesPadron>
     */
    private function lista(array $convivientes): Testable
    {
        $this->actingAs($this->tsr);

        return Livewire::test(ConvivientesPadron::class, [
            'titularId' => $this->titular->id,
            'propuestos' => ConvivientesPadronService::cifrar($convivientes),
        ]);
    }

    /** @return list<HabitantePadron> Los tres de `11111111H` en el mock. */
    private function familia(): array
    {
        return [
            $this->habitante('Andrés', 'Molina', '1978-11-02', '77777777B', 'M'),
            $this->habitante('Pablo', 'Molina', '2009-03-21', '88888888Y', 'M'),
            $this->habitante('Sara', 'Molina', '2018-07-09', null),
        ];
    }

    private function habitante(string $nombre, string $apellido1, string $nacimiento, ?string $documento, string $sexo = 'F', bool $protegido = false): HabitantePadron
    {
        return new HabitantePadron(null, $documento === null ? null : 'nif', $documento, $nombre, $apellido1, 'Romero', $nacimiento, $sexo, 'Calle de Ejemplo 1, 3º B, 28001 Madrid', $protegido);
    }

    private function ucDelTitular(): UnidadConvivencia
    {
        $uc = $this->titular->unidadesConvivenciaActivas()->first();
        $this->assertInstanceOf(UnidadConvivencia::class, $uc);

        return $uc;
    }

    private function usuario(string $alias, string $rol): User
    {
        $usuario = User::create(['name' => $alias, 'email' => "{$alias}@vida360.test", 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);
        $usuario->assignRole($rol);
        UsuarioUo::create(['usuario_id' => $usuario->id, 'unidad_organizativa_id' => $this->uo->id, 'tipo_vinculo' => 'interno', 'fecha_inicio' => today()->toDateString()]);

        return $usuario;
    }

    /** @param array<string, mixed> $atributos */
    private function persona(string $nombre, string $apellido, array $atributos = []): Ciudadano
    {
        return Ciudadano::factory()->create(array_merge([
            'nombre' => $nombre,
            'apellido1' => $apellido,
            'fecha_nacimiento' => '1980-01-01',
            'sexo' => 'F',
            'direccion_texto' => 'Calle de Ejemplo 1, 3º B, 28001 Madrid',
            'nivel_identificacion' => 'identificado',
            'activo' => true,
            'colectivo_extra_protegido' => false,
        ], $atributos));
    }
}
