<?php

namespace Modules\Agenda\Tests\Concerns;

use App\Models\CatalogoSistema;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\PedidoPor;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentro;
use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentroQuery;
use Modules\Agenda\Services\Citas\AgendaCentro\FiltrosAgendaCentro;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Centro\Models\Centro;
use Modules\Usuarios\Models\Cargo;

/**
 * Semana de prueba de la agenda del centro (TF-AGC), sobre el escenario de citas.
 *
 * Equivalencias con los datos de la instrucción: `$ventanillaNorte` = `$this->consulta`,
 * `$tsNorte` = `$this->tsr`, `$tsNorte2` = `$this->tsr2`, `$auxNorte` = `$this->auxiliar`,
 * `$dirNorte` = `$this->supervisor`, `$ana` = `$this->maria` (referencia: `$this->tsr`) y
 * `$pedro` = `$this->juan`.
 *
 * Hoy es miércoles 7 de octubre de 2026 a las 10:00; la semana es la del lunes 5. Los slots
 * empiezan el martes 6 (CitasTestSetup), así que las citas del martes ya han pasado.
 *
 * @see docs/instrucciones-cli/2026-12-agenda-centro.md «Datos»
 */
trait AgendaCentroTestSetup
{
    use CitasTestSetup;

    protected Centro $centro2;

    protected Centro $ciamVallecas;

    protected User $psiMulti;

    protected Ciudadano $marta;

    protected Cita $citaFutura;

    protected Cita $citaAtendida;

    protected Cita $citaIncomparecencia;

    protected Cita $citaPendienteCierre;

    protected Cita $citaCancelada;

    protected Cita $citaMarta;

    protected Cita $citaPropiaAux;

    protected EventoAgenda $eventoInterno;

    protected EventoAgenda $eventoCancelado;

    protected EventoAgenda $reunionDinamizadora;

    protected const LUNES = '2026-10-05';

    protected const MOTIVO_SECRETO = 'Motivo secreto de la solicitud';

    protected function montarAgendaCentro(): void
    {
        $this->montarEscenarioCitas();

        $this->centro2 = $this->centroDeUoNueva('CSS Citas Dos');
        $this->ciamVallecas = $this->centroDeUoNueva('CIAM Vallecas Prueba');
        $this->adscribir($this->consulta, $this->centro2);

        foreach ([$this->tsr, $this->tsr2, $this->auxiliar] as $profesional) {
            $this->perfilHorario($profesional, $this->centro);
        }

        $psicologia = Cargo::create(['nombre' => 'Psicólogo/a', 'slug' => 'psicologo', 'activo' => true]);
        $this->psiMulti = $this->usuarioCitas('psimulti', ['intervencion'], $psicologia);
        $this->adscribir($this->psiMulti, $this->ciamVallecas);
        $this->perfilHorario($this->psiMulti, $this->centro);
        $this->perfilHorario($this->psiMulti, $this->ciamVallecas);
        // Lunes en el centro con pausa de 11:00 a 12:00; martes en el CIAM; miércoles en el centro
        $this->linea($this->psiMulti, $this->centro, '2026-10-05', [['inicio' => '09:00', 'fin' => '11:00'], ['inicio' => '12:00', 'fin' => '14:00']]);
        $this->linea($this->psiMulti, $this->ciamVallecas, '2026-10-06', [['inicio' => '09:00', 'fin' => '14:00']]);
        $this->linea($this->psiMulti, $this->centro, '2026-10-07', [['inicio' => '09:00', 'fin' => '14:00']]);

        $this->marta = Ciudadano::factory()->create(['nombre' => 'Marta', 'apellido1' => 'Reservada', 'telefono' => '600111222', 'colectivo_extra_protegido' => true]);
        HistoriaSocial::factory()->create([
            'ciudadano_id' => $this->marta->id,
            'unidad_organizativa_id' => $this->ciamVallecas->unidad_organizativa_id,
            'estado' => 'abierta',
        ]);

        // Martes (ya pasado): atendida, incomparecencia y pendiente de cierre
        $this->citaAtendida = $this->citaConfirmada($this->maria, $this->tsr, '2026-10-06', '09:00');
        $this->citaIncomparecencia = $this->citaConfirmada($this->juan, $this->tsr, '2026-10-06', '11:00', $this->tipoInformacion);
        $this->citaPendienteCierre = $this->citaConfirmada($this->maria, $this->tsr, '2026-10-06', '12:00');
        $this->citaAtendida->update(['estado' => EstadoCita::Completada]);
        $this->citaIncomparecencia->update(['estado' => EstadoCita::NoShowCiudadano]);

        Carbon::setTestNow('2026-10-07 10:00:00');

        $this->citaFutura = $this->citaConfirmada($this->maria, $this->tsr, '2026-10-07', '11:00');
        $this->citaFutura->solicitud?->update(['motivo' => self::MOTIVO_SECRETO]);
        $this->citaCancelada = $this->citaConfirmada($this->juan, $this->tsr, '2026-10-08', '09:00', $this->tipoInformacion);
        app(CitacionService::class)->cancelar($this->citaCancelada, PedidoPor::Ciudadano, 'No puede venir', $this->consulta);
        $this->citaCancelada->refresh();
        $this->citaMarta = $this->citaConfirmada($this->marta, $this->tsr, '2026-10-08', '11:00');
        $this->citaPropiaAux = $this->citaConfirmada($this->juan, $this->auxiliar, '2026-10-09', '09:00', $this->tipoInformacion);

        CatalogoSistema::firstOrCreate(['grupo' => 'tipo_evento_agenda', 'clave' => 'reunion_equipo'], ['etiqueta' => 'Reunión de equipo', 'orden' => 1, 'activo' => true]);

        // Evento interno con título y ciudadana referenciada; otro cancelado
        $this->eventoInterno = $this->eventoInterno('Coordinación caso Ana', '2026-10-08', '12:00', '12:45', [$this->tsr]);
        $this->eventoInterno->ciudadanos()->attach($this->maria->id);
        // Cancelado: convoca a tsr sin bloquearle la agenda, como queda tras cancelarlo
        $this->eventoCancelado = EventoAgenda::create([
            'centro_id' => $this->centro->id, 'tipo_evento' => 'reunion_equipo', 'titulo' => 'Reunión anulada', 'estado' => 'cancelado',
            'fecha' => '2026-10-09', 'hora_inicio' => '12:00', 'hora_fin' => '12:45', 'creado_por_id' => $this->supervisor->id,
        ]);
        $this->eventoCancelado->profesionales()->attach($this->tsr->id);

        // Reunión dinamizadora externa con 30 + 30 min de desplazamiento
        $this->reunionDinamizadora = EventoAgenda::create([
            'centro_id' => $this->centro->id, 'tipo_evento' => 'reunion_espacio', 'titulo' => 'Mesa del barrio', 'estado' => 'programado',
            'categoria' => 'dinamizadora', 'modalidad' => 'externa', 'ubicacion_externa' => 'C/ Mesa 3',
            'desplazamiento_ida_min' => 30, 'desplazamiento_vuelta_min' => 30,
            'fecha' => '2026-10-07', 'hora_inicio' => '11:00', 'hora_fin' => '12:00', 'creado_por_id' => $this->supervisor->id,
        ]);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($this->reunionDinamizadora, [$this->tsr2->id]);

        // Baja médica de miércoles a viernes de la semana siguiente
        ExcepcionProfesional::create([
            'usuario_id' => $this->tsr2->id,
            'centro_id' => $this->centro->id,
            'tipo' => 'baja_medica',
            'fecha_inicio' => '2026-10-14',
            'fecha_fin' => '2026-10-16',
            'afecta_disponibilidad' => true,
            'origen' => 'manual',
            'creado_por_id' => $this->supervisor->id,
            'notas' => 'Baja por intervención quirúrgica',
        ]);
    }

    protected function agenda(User $usuario, string $lunes = self::LUNES, FiltrosAgendaCentro $filtros = new FiltrosAgendaCentro, ?Centro $centro = null): AgendaCentro
    {
        $desde = CarbonImmutable::parse($lunes);

        return app(AgendaCentroQuery::class)->cargar($centro ?? $this->centro, $desde, $desde->addDays(6), $usuario, $filtros);
    }

    /** El perfil activo del profesional en el centro: la adscripción ya crea uno por defecto. */
    protected function perfilHorario(User $profesional, Centro $centro): PerfilHorarioProfesional
    {
        return PerfilHorarioProfesional::where('usuario_id', $profesional->id)->where('centro_id', $centro->id)->where('activo', true)->first()
            ?? PerfilHorarioProfesional::create([
                'usuario_id' => $profesional->id,
                'centro_id' => $centro->id,
                'jornada_semanal_horas' => 25,
                'horario_habitual' => ['1' => [['inicio' => '09:00', 'fin' => '14:00']]],
                'vigente_desde' => '2026-01-01',
                'activo' => true,
            ]);
    }

    /**
     * @param list<array{inicio: string, fin: string}> $franjas
     */
    protected function linea(User $profesional, Centro $centro, string $fecha, array $franjas): LineaCuadrante
    {
        $dia = Carbon::parse($fecha);
        $cuadrante = CuadranteMes::firstOrCreate(
            ['centro_id' => $centro->id, 'anyo' => $dia->year, 'mes' => $dia->month],
            ['estado' => EstadoCuadrante::Publicado->value, 'generado_con_ia' => false, 'generado_automaticamente' => false, 'publicado_en' => now()],
        );

        return LineaCuadrante::create([
            'cuadrante_mes_id' => $cuadrante->id,
            'usuario_id' => $profesional->id,
            'centro_id' => $centro->id,
            'fecha' => $fecha,
            'franjas' => $franjas,
            'anulada' => false,
        ]);
    }

    /**
     * @param list<User> $convocados
     */
    protected function eventoInterno(string $titulo, string $fecha, string $inicio, string $fin, array $convocados): EventoAgenda
    {
        $evento = EventoAgenda::create([
            'centro_id' => $this->centro->id, 'tipo_evento' => 'reunion_equipo', 'titulo' => $titulo,
            'fecha' => $fecha, 'hora_inicio' => $inicio, 'hora_fin' => $fin, 'creado_por_id' => $this->supervisor->id,
        ]);
        app(BloqueoAgendaEventoService::class)->agregarProfesionales($evento, array_map(fn (User $u) => $u->id, $convocados));

        return $evento;
    }

    protected function adscribir(User $usuario, Centro $centro): void
    {
        UsuarioUo::create([
            'usuario_id' => $usuario->id,
            'unidad_organizativa_id' => $centro->unidad_organizativa_id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => '2020-01-01',
        ]);
    }

    protected function centroDeUoNueva(string $nombre): Centro
    {
        $uo = UnidadOrganizativa::create(['nombre' => "UO {$nombre}", 'tipo' => 'centro', 'parent_id' => null, 'activa' => true]);

        return Centro::create([
            'tipo_centro_id' => $this->centro->tipo_centro_id,
            'nombre' => $nombre,
            'tipo_gestion' => 'municipal_directo',
            'unidad_organizativa_id' => $uo->id,
            'activo' => true,
            'fecha_alta' => '2020-01-01',
        ]);
    }
}
