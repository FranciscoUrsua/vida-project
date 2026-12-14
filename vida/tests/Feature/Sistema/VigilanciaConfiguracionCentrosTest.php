<?php

namespace Tests\Feature\Sistema;

use App\Models\Callejero\CallejeroImportacion;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Services\Sistema\LatidoPlanificador;
use App\Services\Sistema\VigilanciaSistema;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;
use Modules\Agenda\Models\HorarioCentro;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Models\TipoSlot;
use Modules\Agenda\Services\MotivoCuadranteVacio;
use Modules\Centro\Models\Centro;
use Modules\Mensajes\Models\Alerta;
use Modules\Mensajes\Models\AlertaDestinatario;
use PHPUnit\Framework\Attributes\Test;
use Tests\Concerns\CatalogosVigilados;
use Tests\TestCase;

/**
 * TF-RBK-03 — `sistema:vigilar` avisa a `adm_sistema` de los centros activos sin la
 * configuración mínima de agenda: tipo de slot de citas en su tipo, horario vigente y algún
 * profesional con perfil horario (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`, paso 4).
 *
 * El resto de comprobaciones de la vigilancia quedan en verde, como en `VigilanciaSistemaTest`.
 */
class VigilanciaConfiguracionCentrosTest extends TestCase
{
    use CatalogosVigilados;
    use RefreshDatabase;

    private User $admSistema;

    private User $profesional;

    private Centro $centro;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);
        $this->catalogosMinimosVigilados();

        $this->admSistema = User::factory()->create();
        $this->admSistema->assignRole('adm_sistema');
        $this->profesional = User::factory()->create();
        $this->profesional->assignRole('intervencion');

        Process::fake();
        config(['sistema.vigilancia.disco_minimo_porcentaje' => 0]);
        CallejeroImportacion::create(['version' => '202611', 'origen' => 'prueba', 'numeros' => 10, 'importado_en' => now()->subDays(3)]);
        app(LatidoPlanificador::class)->registrar();

        $uo = UnidadOrganizativa::create(['nombre' => 'CSS Vigilado', 'tipo' => 'centro', 'activa' => true]);
        $this->centro = $this->centroParaUo($uo);
    }

    #[Test]
    public function tf_rbk_03_un_centro_activo_sin_tipo_de_slot_en_su_tipo_avisa_a_adm_sistema_una_vez(): void
    {
        $this->horario();
        $this->perfilHorario();

        $this->artisan('sistema:vigilar')->assertFailed();

        $avisos = $this->avisosDe($this->admSistema);
        $this->assertCount(1, $avisos);
        $this->assertSame(VigilanciaSistema::TITULO_PREFIJO.'hay centros sin la configuración mínima de agenda', $avisos->first()->titulo);
        $this->assertStringContainsString("CSS Vigilado (#{$this->centro->id}): ".MotivoCuadranteVacio::SIN_TIPOS_SLOT.'.', $avisos->first()->cuerpo);
        $this->assertCount(0, $this->avisosDe($this->profesional), 'Solo adm_sistema recibe la vigilancia.');

        // [negativo] Mientras la lista no cambie no se repite el aviso
        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertCount(1, $this->avisosDe($this->admSistema));
    }

    #[Test]
    public function tf_rbk_03_con_la_configuracion_completa_no_avisa(): void
    {
        $this->tipoSlotDeCitas();
        $this->horario();
        $this->perfilHorario();

        $this->artisan('sistema:vigilar')->expectsOutputToContain('Todo en orden.')->assertSuccessful();

        $this->assertCount(0, $this->avisosDe($this->admSistema));
    }

    #[Test]
    public function lista_lo_que_falta_y_vuelve_a_avisar_cuando_la_lista_cambia(): void
    {
        $this->artisan('sistema:vigilar')->assertFailed();
        $cuerpo = $this->avisosDe($this->admSistema)->first()->cuerpo;
        foreach ([MotivoCuadranteVacio::SIN_TIPOS_SLOT, MotivoCuadranteVacio::SIN_HORARIO, MotivoCuadranteVacio::SIN_PERFILES] as $motivo) {
            $this->assertStringContainsString($motivo, $cuerpo);
        }

        $this->horario();
        $this->artisan('sistema:vigilar')->assertFailed();

        $avisos = $this->avisosDe($this->admSistema);
        $this->assertCount(2, $avisos);
        $this->assertStringNotContainsString(MotivoCuadranteVacio::SIN_HORARIO, $avisos->last()->cuerpo);
    }

    #[Test]
    public function un_centro_inactivo_no_cuenta(): void
    {
        $this->centro->update(['activo' => false]);

        $this->artisan('sistema:vigilar')->assertSuccessful();

        $this->assertCount(0, $this->avisosDe($this->admSistema));
    }

    /**
     * TF-BLQ-64 — Manda la fecha de hoy (DS-2026-12-14-03): un horario que entra en vigor a mitad del
     * mes actual no avisa desde ese día, aunque el cuadrante de este mes, del día 1, no lo tenga. [negativo]
     */
    #[Test]
    public function tf_blq_64_un_horario_que_entra_en_vigor_a_mitad_de_mes_cuenta_desde_ese_dia(): void
    {
        // El resto de comprobaciones en verde en la fecha fingida: el latido es de «ahora»
        Carbon::setTestNow('2026-12-20 10:00:00');
        app(LatidoPlanificador::class)->registrar();
        $this->tipoSlotDeCitas();
        $this->perfilHorario();
        $this->horario();
        HorarioCentro::where('centro_id', $this->centro->id)->update(['vigente_desde' => '2026-12-15']);

        $this->assertSame(MotivoCuadranteVacio::SIN_HORARIO, app(MotivoCuadranteVacio::class)->delMes($this->centro->id, 2026, 12), 'El cuadrante del mes mira el día 1.');
        $this->artisan('sistema:vigilar')->expectsOutputToContain('Todo en orden.')->assertSuccessful();
        $this->assertCount(0, $this->avisosDe($this->admSistema));

        // [negativo] Antes de que entre en vigor, avisa
        Carbon::setTestNow('2026-12-10 10:00:00');
        app(LatidoPlanificador::class)->registrar();
        $this->artisan('sistema:vigilar')->assertFailed();
        $this->assertStringContainsString(MotivoCuadranteVacio::SIN_HORARIO, $this->avisosDe($this->admSistema)->first()->cuerpo);
    }

    private function tipoSlotDeCitas(): void
    {
        $this->configurarRejillaCitas($this->centro, TipoSlot::factory()->create(['duracion_minutos' => 45, 'activo' => true]));
    }

    private function horario(): void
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
            'vigente_desde' => today()->subMonth()->toDateString(),
            'modo_agenda' => 'estandar',
            'activo' => true,
        ]);
    }

    private function perfilHorario(): void
    {
        $franja = [['inicio' => '09:00', 'fin' => '14:00']];

        PerfilHorarioProfesional::create([
            'usuario_id' => $this->profesional->id,
            'centro_id' => $this->centro->id,
            'jornada_semanal_horas' => 25,
            'horario_habitual' => ['1' => $franja, '2' => $franja, '3' => $franja, '4' => $franja, '5' => $franja],
            'vigente_desde' => today()->subMonth()->toDateString(),
            'activo' => true,
        ]);
    }

    /**
     * @return Collection<int, Alerta>
     */
    private function avisosDe(User $usuario): Collection
    {
        $ids = AlertaDestinatario::where('usuario_id', $usuario->id)->pluck('alerta_id');

        return Alerta::whereIn('id', $ids)->orderBy('id')->get();
    }
}
