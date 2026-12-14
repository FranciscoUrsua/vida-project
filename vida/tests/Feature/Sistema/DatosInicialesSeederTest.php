<?php

namespace Tests\Feature\Sistema;

use App\Models\CatalogoSistema;
use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use Database\Seeders\DatosInicialesSeeder;
use Database\Seeders\Municipios\MadridSeeder;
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
use Modules\Organizacion\Models\ColectivoProtegido;
use Modules\Organizacion\Models\Configuracion;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * TF-RBK-01 y 02 — `DatosInicialesSeeder`, el seeder de producción con los datos de tipo (a)
 * del criterio RB1 (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`).
 *
 * Parte de la BD de tests migrada y vacía. Lo de Madrid (UO raíz, tipos de centro y de plan,
 * prestaciones) lo trae `MadridSeeder` desde la separación del municipio (tarea 1.3).
 */
class DatosInicialesSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function tf_rbk_01_en_una_bd_vacia_crea_los_datos_institucionales_y_ningun_dato_de_prueba(): void
    {
        $this->seed([DatosInicialesSeeder::class, MadridSeeder::class]);

        $this->assertEqualsCanonicalizing(
            ['adm_sistema', 'supervision', 'adm_usuarios', 'intervencion', 'tramitacion', 'consulta_profesional', 'consulta_basica'],
            Role::pluck('name')->all(),
        );
        $this->assertTrue(Role::findByName('intervencion')->permissions()->exists());
        $this->assertSame(7, DB::table('tipos_unidad_organizativa')->count());

        // La UO raíz se crea con el nombre de la organización y sostiene los tipos de centro (DS-2026-12-07-02)
        $raiz = UnidadOrganizativa::sole();
        $this->assertSame('Ayuntamiento de Madrid', $raiz->nombre);
        $this->assertNull($raiz->parent_id);
        $this->assertSame(13, TipoCentro::count());
        $this->assertSame(0, TipoCentro::where('unidad_organizativa_id', '!=', $raiz->id)->count());

        // Las prestaciones quedan enlazadas a sus tipos de centro (el hueco que dejaba el runbook)
        $this->assertSame(113, Prestacion::count());
        $this->assertGreaterThan(0, DB::table('prestacion_tipo_centro')->whereNotNull('tipo_centro_id')->count());

        $this->assertSame(7, TipoPlan::count());
        $this->assertSame('asp_general', TipoPlan::principal()?->slug);
        $this->assertEqualsCanonicalizing(
            ['asp_psicologico', 'asp_socioeducativo'],
            TipoCentro::where('codigo', 'css_general')->sole()->tiposPlan()->pluck('slug')->all(),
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
        $this->assertSame(0, DB::table('demo_world_registros')->count());
        $this->assertSame(['sociodemografica'], TipoFicha::withoutGlobalScopes()->pluck('codigo')->all());
        $this->assertFalse(TipoEscala::where('codigo', 'prueba_riesgo_vivienda')->exists());
    }

    #[Test]
    public function tf_rbk_02_dos_ejecuciones_dejan_lo_mismo_y_no_cambian_lo_modificado_a_mano(): void
    {
        $this->seed([DatosInicialesSeeder::class, MadridSeeder::class]);
        $huella = $this->huella();

        $this->seed([DatosInicialesSeeder::class, MadridSeeder::class]);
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

        $this->seed([DatosInicialesSeeder::class, MadridSeeder::class]);

        $this->assertSame($modificada, $this->huella());
        $this->assertSame('TS (revisado)', Cargo::where('slug', 'ts')->sole()->nombre);
        $this->assertFalse(CatalogoSistema::where('grupo', 'centro.tipo')->where('clave', 'albergue')->sole()->activo);
        $this->assertSame('Certificado (revisado)', TipoDocumental::where('codigo', 'certificado')->sole()->nombre);
    }

    #[Test]
    public function con_una_estructura_de_uo_ya_creada_no_anade_otra_raiz(): void
    {
        $this->seed(TiposUnidadOrganizativaSeeder::class);
        $propia = UnidadOrganizativa::create(['nombre' => 'Diputación de Ejemplo', 'tipo' => 'ayuntamiento', 'activa' => true]);

        $this->seed([DatosInicialesSeeder::class, MadridSeeder::class]);

        $this->assertSame([$propia->id], UnidadOrganizativa::pluck('id')->all());
        $this->assertSame(13, TipoCentro::where('unidad_organizativa_id', $propia->id)->count());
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
