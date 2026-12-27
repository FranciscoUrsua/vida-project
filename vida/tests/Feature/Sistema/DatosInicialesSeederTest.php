<?php

namespace Tests\Feature\Sistema;

use App\Models\CatalogoSistema;
use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\TiposUnidadOrganizativaSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Centro\Models\TipoEspacio;
use Modules\Documentos\Database\Seeders\TiposDocumentalesSeeder;
use Modules\Documentos\Models\ParametroInforme;
use Modules\Documentos\Models\PlantillaInforme;
use Modules\Documentos\Models\TipoDocumental;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Models\AreaEncargo;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoValoracion;
use Modules\Organizacion\Models\ColectivoProtegido;
use Modules\Organizacion\Models\Configuracion;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * TF-RBK-01 y 02 — `DatosInicialesSeeder`, el seeder de producción con los datos de tipo (a)
 * del criterio RB1 (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`).
 *
 * Parte de la BD de tests migrada y vacía. Lo de Madrid (UO, tipos de centro y de plan,
 * prestaciones) lo trae el paquete del municipio desde la separación (tareas 1.3 y 2.4), sin sus
 * centros: los datos de prueba que se comprueban en negativo.
 */
class DatosInicialesSeederTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    private const FICHAS_GENERALES = ['Situación económica', 'Situación de vivienda', 'Valoración social libre'];

    /** Lo del paquete de Madrid que necesitan estos tests: todo menos el territorio, los centros y los consentimientos. */
    private const MODULOS_MADRID = ['configuracion', 'organizacion', 'tipos_centro', 'tipos_plan', 'prestaciones'];

    #[Test]
    public function tf_rbk_01_en_una_bd_vacia_crea_los_datos_institucionales_y_ningun_dato_de_prueba(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarPaqueteMadrid(self::MODULOS_MADRID);

        $this->assertEqualsCanonicalizing(
            ['adm_sistema', 'supervision', 'adm_usuarios', 'intervencion', 'tramitacion', 'consulta_profesional', 'consulta_basica'],
            Role::pluck('name')->all(),
        );
        $this->assertTrue(Role::findByName('intervencion')->permissions()->exists());
        $this->assertSame(9, DB::table('tipos_unidad_organizativa')->count());

        // La UO raíz es la del paquete, y cada tipo de centro cuelga de su UO funcional (D1, tarea 2.4)
        $raiz = UnidadOrganizativa::whereNull('parent_id')->sole();
        $this->assertSame('Ayuntamiento de Madrid', $raiz->nombre);
        $this->assertSame(14, TipoCentro::count());
        $this->assertSame(0, TipoCentro::whereNull('unidad_organizativa_id')->count());

        // Las prestaciones quedan enlazadas a sus tipos de centro (el hueco que dejaba el runbook)
        $this->assertSame(113, Prestacion::count());
        $this->assertGreaterThan(0, DB::table('prestacion_tipo_centro')->whereNotNull('tipo_centro_id')->count());

        $this->assertSame(7, TipoPlan::count());
        $this->assertSame('asp_general', TipoPlan::principal()?->slug);
        $this->assertEqualsCanonicalizing(
            ['asp_general', 'asp_psicologico', 'asp_socioeducativo'],
            TipoCentro::where('codigo', 'css_general')->sole()->tiposPlan()->pluck('slug')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['esp_mayores', 'esp_familia_infancia'],
            TipoCentro::where('codigo', 'css_especializado')->sole()->tiposPlan()->pluck('slug')->all(),
        );

        $this->assertSame(8, TipoDocumental::whereIn('codigo', [...array_column(TiposDocumentalesSeeder::APORTADOS, 0), 'informe_profesional'])->count());
        $this->assertEqualsCanonicalizing(['barthel', 'pfeiffer_spmsq', 'lawton_brody'], TipoEscala::pluck('codigo')->all());
        $this->assertSame(9, Cargo::count());
        $this->assertTrue(ColectivoProtegido::exists());
        $this->assertSame(7, TipoEspacio::count());
        $this->assertTrue(CatalogoSistema::where('grupo', 'prestacion.nivel_atencion')->exists());

        // [negativo] Nada de datos de prueba, de ejemplo ni de la configuración de cada organización
        $this->assertSame(0, User::count());
        $this->assertSame(0, Profesional::count());
        $this->assertSame(0, Ciudadano::withoutGlobalScopes()->count());
        $this->assertSame(0, Centro::withTrashed()->count());
        $this->assertSame(0, TipoSlot::count());
        $this->assertSame(0, HorarioCentro::count());
        $this->assertSame(0, PlantillaInforme::count());
        $this->assertSame(0, ParametroInforme::count());
        $this->assertSame(0, TipoValoracion::count());
        $this->assertSame(0, DB::table('demo_world_registros')->count());
        $this->assertEqualsCanonicalizing(
            [...self::FICHAS_GENERALES, TipoFicha::where('codigo', 'sociodemografica')->sole()->nombre],
            TipoFicha::withoutGlobalScopes()->pluck('nombre')->all(),
        );
        $this->assertFalse(TipoEscala::where('codigo', 'prueba_riesgo_vivienda')->exists());
    }

    #[Test]
    public function tf_rbk_02_dos_ejecuciones_dejan_lo_mismo_y_no_cambian_lo_modificado_a_mano(): void
    {
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarPaqueteMadrid(self::MODULOS_MADRID);
        $huella = $this->huella();

        $this->seed(DatosInicialesSeeder::class);
        $this->cargarPaqueteMadrid(self::MODULOS_MADRID);
        $this->assertSame($huella, $this->huella());

        // [negativo] Lo cambiado en el backoffice sobrevive a una nueva ejecución
        Cargo::where('slug', 'ts')->sole()->update(['nombre' => 'TS (revisado)', 'activo' => false]);
        CatalogoSistema::where('grupo', 'centro.tipo')->where('clave', 'albergue')->sole()->update(['etiqueta' => 'Albergue (revisado)', 'activo' => false]);
        TipoPlan::where('slug', 'esp_mayores')->sole()->update(['nombre' => 'Mayores (revisado)', 'activo' => false]);
        TipoDocumental::where('codigo', 'certificado')->sole()->update(['nombre' => 'Certificado (revisado)']);
        TipoEscala::where('codigo', 'barthel')->sole()->update(['nombre' => 'Barthel (revisado)']);
        ColectivoProtegido::query()->orderBy('id')->firstOrFail()->update(['descripcion' => 'Revisada a mano']);
        TipoEspacio::where('slug', 'sala-comun')->sole()->update(['nombre' => 'Sala común (revisada)']);
        $modificada = $this->huella();

        $this->seed(DatosInicialesSeeder::class);
        $this->cargarPaqueteMadrid(self::MODULOS_MADRID);

        $this->assertSame($modificada, $this->huella());
        $this->assertSame('TS (revisado)', Cargo::where('slug', 'ts')->sole()->nombre);
        $this->assertFalse(CatalogoSistema::where('grupo', 'centro.tipo')->where('clave', 'albergue')->sole()->activo);
        $this->assertSame('Certificado (revisado)', TipoDocumental::where('codigo', 'certificado')->sole()->nombre);
    }

    /** TF-MUN-28 — Las tres fichas generales existen, enlazadas a sus áreas; relanzar no duplica ni pisa cambios. */
    #[Test]
    public function tf_mun_28_las_fichas_de_las_areas_del_encargo_son_generales(): void
    {
        $fichasDe = fn (string $area): array => AreaEncargo::where('codigo', $area)->sole()->tiposFicha()->pluck('nombre')->all();

        $this->seed(DatosInicialesSeeder::class);

        $this->assertSame(3, TipoFicha::whereIn('nombre', self::FICHAS_GENERALES)->count());
        $this->assertEqualsCanonicalizing(['Situación de vivienda', 'Situación económica'], $fichasDe('juridica'));
        $this->assertSame(['Valoración social libre'], $fichasDe('formativa'));

        TipoFicha::where('nombre', 'Situación económica')->sole()->update(['descripcion' => 'Revisada a mano', 'activo' => false]);
        // Una instalación migrada antes de que existieran las fichas: el área está, sin ellas
        AreaEncargo::where('codigo', 'formativa')->sole()->tiposFicha()->detach();
        $this->seed(DatosInicialesSeeder::class);

        $this->assertSame(3, TipoFicha::whereIn('nombre', self::FICHAS_GENERALES)->count());
        $economica = TipoFicha::withoutGlobalScopes()->where('nombre', 'Situación económica')->sole();
        $this->assertSame('Revisada a mano', $economica->descripcion);
        $this->assertFalse($economica->activo);
        $this->assertSame(['Valoración social libre'], $fichasDe('formativa'));
    }

    #[Test]
    public function con_una_estructura_de_uo_ya_creada_no_anade_otra_raiz(): void
    {
        $this->seed(TiposUnidadOrganizativaSeeder::class);
        $propia = UnidadOrganizativa::create(['nombre' => 'Diputación de Ejemplo', 'tipo' => 'ayuntamiento', 'activa' => true]);

        $this->seed(DatosInicialesSeeder::class);
        $this->cargarPaqueteMadrid(self::MODULOS_MADRID);

        // El paquete reconoce la raíz que había, aunque se llame de otra forma, y no la renombra (tarea 2.3)
        $this->assertSame([$propia->id], UnidadOrganizativa::whereNull('parent_id')->pluck('id')->all());
        $this->assertSame('Diputación de Ejemplo', $propia->fresh()?->nombre);
        $this->assertSame(14, TipoCentro::count());
    }

    /**
     * Huella del contenido de las tablas que carga el seeder.
     */
    private function huella(): string
    {
        $tablas = [
            'permissions', 'roles', 'role_has_permissions', 'tipos_unidad_organizativa', 'unidades_organizativas',
            (new Configuracion)->getTable(), (new ColectivoProtegido)->getTable(), 'catalogos_sistema', 'tipos_centro', 'denominaciones',
            'tipos_plan', 'tipo_centro_tipo_plan', 'prestaciones', 'prestacion_tipo_centro',
            (new TipoDocumental)->getTable(), (new TipoEscala)->getTable(), (new Cargo)->getTable(),
            (new TipoEspacio)->getTable(), (new AreaEncargo)->getTable(), (new TipoFicha)->getTable(),
        ];

        return md5(json_encode(array_map(
            fn (string $tabla): array => DB::table($tabla)->get()->sortBy(fn ($fila): string => json_encode($fila) ?: '')->values()->all(),
            $tablas,
        )) ?: '');
    }
}
