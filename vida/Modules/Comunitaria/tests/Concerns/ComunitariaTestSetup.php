<?php

namespace Modules\Comunitaria\Tests\Concerns;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Support\Carbon;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\ModalidadEvento;
use Modules\Agenda\Enums\OrigenCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\TipoSlot;
use Modules\Comunitaria\Data\DatosEventoComunitario;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;

/**
 * Datos de los tests de intervención comunitaria (TF-COM, sección «Datos» de sus tests).
 *
 * Sobre el circuito (`$ciamVallecas` de tipo `ciam`, `$cssNorte` de tipo `css_general`,
 * `$directoraVallecas`, `$psicologaVallecas`, `$tsNorte`, `$supNorte`, `$coordIgualdad`) añade
 * `$abogadaVallecas` (`intervencion`) y `$auxVallecas` (`consulta_basica`), slots de 30 minutos
 * de 9:00 a 14:00 el 15 y el 16 de diciembre para los cuatro de Vallecas, la cita confirmada
 * `$cita1030`, el directorio (`$mesaIgualdad`, `$centroSalud` y sus contactos) y los vínculos.
 * El reloj queda en el lunes 14 de diciembre de 2026 a las 9:00.
 */
trait ComunitariaTestSetup
{
    use CircuitoTestSetup;

    protected User $abogadaVallecas;

    protected User $auxVallecas;

    protected Cita $cita1030;

    protected EspacioComunitario $mesaIgualdad;

    protected ContactoComunitario $contactoMesa;

    protected EntidadComunitaria $centroSalud;

    protected ContactoComunitario $contactoSalud1;

    protected ContactoComunitario $contactoSalud2;

    protected VinculoComunitario $vinculoMesa;

    protected VinculoComunitario $vinculoSalud;

    /**
     * Monta el escenario de intervención comunitaria.
     *
     * @return void
     */
    protected function montarComunitaria(): void
    {
        $this->montarCircuito();
        // Después del montaje del circuito, que fija su propio reloj
        Carbon::setTestNow('2026-12-14 09:00');

        $this->tipoCiam->update(['intervencion_comunitaria' => true]);
        $this->tipoCss->update(['intervencion_comunitaria' => false]);
        $this->ciamVallecas->refresh();
        $this->cssNorte->refresh();

        $this->abogadaVallecas = $this->profesionalCon('abogada.vallecas', 'intervencion', $this->ciamVallecas, 'Abogado/a');
        $this->auxVallecas = $this->profesionalCon('aux.vallecas', 'consulta_basica', $this->ciamVallecas, 'Auxiliar administrativo/a');

        $tipoSlot = TipoSlot::create(['nombre' => 'Atención', 'duracion_minutos' => 30, 'requiere_espacio' => false, 'porcentaje_urgencias' => 0, 'origen_permitido' => 'ambos', 'activo' => true]);
        $cuadrante = CuadranteMes::create([
            'centro_id' => $this->ciamVallecas->id, 'anyo' => 2026, 'mes' => 12, 'estado' => EstadoCuadrante::Publicado->value,
            'generado_con_ia' => false, 'generado_automaticamente' => false, 'publicado_en' => now(),
        ]);
        foreach ([$this->directoraVallecas, $this->psicologaVallecas, $this->abogadaVallecas, $this->auxVallecas] as $profesional) {
            foreach (['2026-12-15', '2026-12-16'] as $dia) {
                $this->slotsDelDia($cuadrante, $tipoSlot, $profesional, $dia);
            }
        }

        $slotCita = $this->slotDe($this->psicologaVallecas, '2026-12-15', '10:30');
        $slotCita->update(['estado' => EstadoSlot::Reservado->value]);
        $this->cita1030 = Cita::create([
            'slot_id' => $slotCita->id, 'ciudadano_id' => Ciudadano::factory()->create()->id, 'profesional_id' => $this->psicologaVallecas->id,
            'tipo_slot_id' => $tipoSlot->id, 'centro_id' => $this->ciamVallecas->id, 'fecha' => '2026-12-15',
            'hora_inicio' => '10:30', 'hora_fin' => '11:00', 'estado' => EstadoCita::Confirmada->value, 'origen' => OrigenCita::Interno->value,
        ]);

        $this->mesaIgualdad = EspacioComunitario::create(['nombre' => 'Mesa de Igualdad de Puente de Vallecas', 'tipo_espacio' => 'mesa', 'direccion' => 'C/ Mesa 3', 'activo' => true]);
        $this->contactoMesa = $this->mesaIgualdad->contactos()->create(['nombre' => 'Lucía', 'apellidos' => 'Mesa', 'email' => 'lucia@mesa.test', 'es_referencia' => true, 'activo' => true]);

        $this->centroSalud = EntidadComunitaria::create(['nombre' => 'Centro de Salud Ejemplo', 'tipo_entidad' => 'publica', 'sector' => 'salud', 'nif' => 'Q2800000A', 'direccion' => 'C/ Ejemplo 1', 'activo' => true]);
        $this->contactoSalud1 = $this->centroSalud->contactos()->create(['nombre' => 'Marta', 'apellidos' => 'Salud', 'telefono' => '910000001', 'es_referencia' => true, 'activo' => true]);
        $this->contactoSalud2 = $this->centroSalud->contactos()->create(['nombre' => 'Pablo', 'apellidos' => 'Salud', 'email' => 'pablo@salud.test', 'es_referencia' => false, 'activo' => true]);

        $this->vinculoMesa = $this->vincular($this->mesaIgualdad, []);
        $this->vinculoSalud = $this->vincular($this->centroSalud, ['desplazamiento_ida_min' => 20, 'desplazamiento_vuelta_min' => 25]);

        app(AmbitoUsuario::class)->olvidar();
    }

    /**
     * Datos de una reunión o sesión con valores por omisión.
     *
     * @param array<string, mixed> $datos
     *
     * @return DatosEventoComunitario
     */
    protected function datosReunion(array $datos = []): DatosEventoComunitario
    {
        return DatosEventoComunitario::desde(array_merge([
            'tipo_evento' => 'reunion_espacio',
            'fecha' => '2026-12-15',
            'hora_inicio' => '12:00',
            'hora_fin' => '13:00',
            'modalidad' => ModalidadEvento::Centro->value,
            'profesional_ids' => [$this->psicologaVallecas->id],
        ], $datos));
    }

    /**
     * Slot de un profesional en una fecha y hora.
     *
     * @param User $profesional
     * @param string $fecha
     * @param string $hora H:i
     *
     * @return Slot
     */
    protected function slotDe(User $profesional, string $fecha, string $hora): Slot
    {
        return Slot::where('usuario_id', $profesional->id)->where('fecha', $fecha)->where('hora_inicio', $hora)->firstOrFail();
    }

    /**
     * Horas de inicio de los slots de un profesional que están en un estado ese día.
     *
     * @param User $profesional
     * @param string $fecha
     * @param EstadoSlot $estado
     *
     * @return list<string>
     */
    protected function horasEn(User $profesional, string $fecha, EstadoSlot $estado): array
    {
        return Slot::where('usuario_id', $profesional->id)->where('fecha', $fecha)->where('estado', $estado->value)
            ->orderBy('hora_inicio')->pluck('hora_inicio')->map(fn ($h) => substr((string) $h, 0, 5))->all();
    }

    /**
     * Slots de 30 minutos de 9:00 a 14:00 de un profesional en un día, disponibles.
     *
     * @param CuadranteMes $cuadrante
     * @param TipoSlot $tipoSlot
     * @param User $profesional
     * @param string $dia
     *
     * @return void
     */
    private function slotsDelDia(CuadranteMes $cuadrante, TipoSlot $tipoSlot, User $profesional, string $dia): void
    {
        $linea = LineaCuadrante::create([
            'cuadrante_mes_id' => $cuadrante->id, 'usuario_id' => $profesional->id, 'centro_id' => $this->ciamVallecas->id,
            'fecha' => $dia, 'franjas' => [['tipo' => 'atencion', 'inicio' => '09:00', 'fin' => '14:00']], 'anulada' => false,
        ]);

        for ($hora = Carbon::parse("{$dia} 09:00"); $hora->format('H:i') < '14:00'; $hora->addMinutes(30)) {
            Slot::create([
                'linea_cuadrante_id' => $linea->id, 'usuario_id' => $profesional->id, 'centro_id' => $this->ciamVallecas->id,
                'tipo_slot_id' => $tipoSlot->id, 'fecha' => $dia, 'hora_inicio' => $hora->format('H:i'),
                'hora_fin' => $hora->copy()->addMinutes(30)->format('H:i'), 'estado' => EstadoSlot::Disponible->value,
            ]);
        }
    }

    /**
     * Vínculo activo del CIAM Puente de Vallecas.
     *
     * @param EspacioComunitario|EntidadComunitaria $vinculable
     * @param array<string, mixed> $datos
     *
     * @return VinculoComunitario
     */
    private function vincular(EspacioComunitario|EntidadComunitaria $vinculable, array $datos): VinculoComunitario
    {
        $vinculo = new VinculoComunitario(array_merge(['centro_id' => $this->ciamVallecas->id, 'desde' => '2026-01-01', 'activo' => true], $datos));
        $vinculo->vinculable()->associate($vinculable);
        $vinculo->save();

        return $vinculo;
    }
}
