<?php

namespace Tests\Feature\Sistema;

use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\DatosInicialesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\HerramientaCita;
use Modules\Agenda\Enums\ModalidadCita;
use Modules\Agenda\Enums\OrigenPermitidoSlot;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Models\TipoSlot;
use Modules\Agenda\Services\Citas\BusquedaHuecosService;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Agenda\Services\CuadranteGeneratorService;
use Modules\Agenda\Services\CuadrantePublicadorService;
use Modules\Agenda\Services\MotivoCuadranteVacio;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\ConDatosMunicipioMadrid;
use Tests\TestCase;

/**
 * TF-RBK-04 — Centro mínimo funcional: sobre los datos iniciales (`DatosInicialesSeeder`), los
 * pasos de «Configuración mínima para que un centro funcione» del runbook bastan para publicar
 * el cuadrante y tener huecos citables (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`).
 *
 * Cada paso hace lo que guarda su pantalla del backoffice o de la operativa.
 */
class CentroMinimoFuncionalTest extends TestCase
{
    use ConDatosMunicipioMadrid;
    use RefreshDatabase;

    private Centro $centro;

    private User $supervisor;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-02-01 09:00:00');
        Queue::fake();
        // Los tipos de centro y las UO son del paquete del municipio (separación de Madrid, tareas 1.3 y 2.4);
        // sin sus centros, porque el test da de alta el suyo
        $this->seed(DatosInicialesSeeder::class);
        $this->cargarPaqueteMadrid(['configuracion', 'organizacion', 'territorio', 'tipos_centro', 'tipos_plan', 'prestaciones']);
    }

    #[Test]
    public function tf_rbk_04_siguiendo_la_configuracion_minima_el_centro_publica_cuadrante_y_tiene_huecos_citables(): void
    {
        $tipoSlot = $this->paso1TipoDeCentroConTipoDeSlot();
        $this->paso2CentroYSuUo();
        $tipoCita = $this->paso3TipoDeCitaEnlazado($tipoSlot);
        $this->paso4HorarioDelCentro();
        $profesional = $this->paso5ProfesionalConPerfilHorario();

        $advertencia = $this->paso6PublicarPrimerCuadrante();

        $this->assertNull($advertencia);
        $this->assertGreaterThan(0, Slot::where('centro_id', $this->centro->id)->where('usuario_id', $profesional->id)->where('estado', EstadoSlot::Disponible->value)->count());

        // La búsqueda de huecos de una solicitud de cita propone huecos del profesional
        $solicitud = app(SolicitudCitaService::class)->crear([
            'ciudadano_id' => Ciudadano::factory()->create()->id,
            'centro_id' => $this->centro->id,
            'tipo_cita_id' => $tipoCita->id,
            'urgencia' => 'ordinaria',
            'destino' => 'primer_libre',
        ], $profesional, false);
        $this->assertNotEmpty(app(BusquedaHuecosService::class)->buscar($solicitud));
    }

    #[Test]
    public function sin_el_tipo_de_slot_en_el_tipo_de_centro_el_cuadrante_se_publica_sin_huecos_y_lo_advierte(): void
    {
        // [negativo] Se salta el paso 1: los datos iniciales no traen tipos de slot
        $this->paso2CentroYSuUo();
        $this->paso4HorarioDelCentro();
        $this->paso5ProfesionalConPerfilHorario();

        $advertencia = $this->paso6PublicarPrimerCuadrante();

        $this->assertSame(MotivoCuadranteVacio::advertencia(MotivoCuadranteVacio::SIN_TIPOS_SLOT), $advertencia);
        $this->assertSame(0, Slot::where('centro_id', $this->centro->id)->count());
    }

    /** Paso 1 (`adm_sistema`): tipo de slot en «Tipos de slot» y, en el tipo de centro, pestaña «Citas». */
    private function paso1TipoDeCentroConTipoDeSlot(): TipoSlot
    {
        $tipoSlot = TipoSlot::create([
            'nombre' => 'Entrevista',
            'duracion_minutos' => 45,
            'requiere_espacio' => false,
            'porcentaje_urgencias' => 20,
            'origen_permitido' => OrigenPermitidoSlot::Ambos->value,
            'activo' => true,
        ]);

        $tipoCentro = TipoCentro::where('codigo', 'css_general')->sole();
        $tipoCentro->tiposSlot()->syncWithoutDetaching([$tipoSlot->id]);
        $tipoCentro->update([
            'tipo_slot_citas_id' => $tipoSlot->id,
            'duracion_cita_min' => 45,
            'porcentaje_urgencias' => 20,
        ]);

        return $tipoSlot;
    }

    /** Paso 2 (`adm_sistema`): UO del centro bajo la estructura y centro con su tipo («Centros»). */
    private function paso2CentroYSuUo(): void
    {
        $uo = UnidadOrganizativa::create([
            'nombre' => 'CSS de Prueba',
            'tipo' => 'centro',
            'parent_id' => UnidadOrganizativa::whereNull('parent_id')->sole()->id,
            'activa' => true,
        ]);

        $this->centro = Centro::create([
            'tipo_centro_id' => TipoCentro::where('codigo', 'css_general')->sole()->id,
            'nombre' => 'CSS de Prueba',
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $uo->id,
            'activo' => true,
            'fecha_alta' => '2027-01-01',
        ]);
    }

    /**
     * Paso 3 (`adm_sistema`, «Tipos de cita»): un tipo de cita propio enlazado al tipo de slot. Sin
     * enlace no tendría huecos; el genérico «Cita» de la migración, sin enlaces, admite cualquiera.
     */
    private function paso3TipoDeCitaEnlazado(TipoSlot $tipoSlot): TipoCita
    {
        $tipoCita = TipoCita::create([
            'codigo' => 'primera_atencion',
            'nombre' => 'Primera atención',
            'etiqueta_publica' => 'Primera atención',
            'herramienta' => HerramientaCita::Atencion,
            'modalidad_defecto' => ModalidadCita::Presencial,
            'requiere_historia_social' => false,
            'activo' => true,
        ]);
        $tipoCita->tiposSlot()->attach($tipoSlot);

        return $tipoCita;
    }

    /** Paso 4 (`adm_sistema` o quien configura el centro): «Horarios de centro». */
    private function paso4HorarioDelCentro(): void
    {
        HorarioCentro::create([
            'centro_id' => $this->centro->id,
            'nombre' => 'Horario general',
            'dias_laborables' => [1, 2, 3, 4, 5],
            'hora_apertura' => '08:00',
            'hora_cierre' => '15:00',
            'hora_inicio_atencion' => '09:00',
            'hora_fin_atencion' => '14:00',
            'buffer_inicio_minutos' => 0,
            'buffer_fin_minutos' => 0,
            'vigente_desde' => '2027-01-01',
            'modo_agenda' => 'estandar',
            'activo' => true,
        ]);
    }

    /**
     * Paso 5 (`adm_usuarios`): profesional y usuario adscrito a la UO del centro; la adscripción
     * le da el perfil horario del centro, que verifica la supervisión.
     */
    private function paso5ProfesionalConPerfilHorario(): User
    {
        $profesional = Profesional::create([
            'nombre' => 'Trabajadora',
            'apellido1' => 'Social',
            'sexo' => 'F',
            'cargo_id' => Cargo::where('slug', 'ts')->sole()->id,
            'tipo_relacion_id' => TipoRelacionProfesional::where('slug', 'funcionario-carrera')->sole()->id,
            'fecha_inicio' => '2027-01-01',
            'activo' => true,
        ]);
        $usuario = $this->usuarioDelCentro('ts@centro.test', ['intervencion', 'consulta_basica'], $profesional);
        $this->supervisor = $this->usuarioDelCentro('supervision@centro.test', ['supervision']);

        $this->assertTrue(PerfilHorarioProfesional::where('usuario_id', $usuario->id)->where('centro_id', $this->centro->id)->where('activo', true)->exists());

        return $usuario;
    }

    /** Paso 6 (supervisión, Agenda › Cuadrante): generar el borrador del mes y publicarlo. */
    private function paso6PublicarPrimerCuadrante(): ?string
    {
        $cuadrante = CuadranteMes::create([
            'centro_id' => $this->centro->id,
            'anyo' => 2027,
            'mes' => 2,
            'estado' => EstadoCuadrante::Borrador->value,
            'generado_con_ia' => false,
            'generado_automaticamente' => false,
        ]);
        app(CuadranteGeneratorService::class)->generarBorrador($cuadrante);

        return app(CuadrantePublicadorService::class)->publicar($cuadrante, $this->supervisor->id);
    }

    /**
     * @param list<string> $roles
     */
    private function usuarioDelCentro(string $email, array $roles, ?Profesional $profesional = null): User
    {
        $usuario = User::create([
            'email' => $email,
            'password' => 'secreto',
            'email_verified_at' => now(),
            'primer_acceso' => false,
            'profesional_id' => $profesional?->id,
        ]);
        $usuario->syncRoles($roles);

        UsuarioUo::create([
            'usuario_id' => $usuario->id,
            'unidad_organizativa_id' => $this->centro->unidad_organizativa_id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => '2027-01-01',
        ]);

        return $usuario;
    }
}
