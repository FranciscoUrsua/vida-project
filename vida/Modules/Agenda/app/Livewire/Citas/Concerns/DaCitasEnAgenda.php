<?php

namespace Modules\Agenda\Livewire\Citas\Concerns;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Support\FechaCorta;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Modules\Agenda\Enums\CanalCitaEvento;
use Modules\Agenda\Enums\CanalSolicitudCita;
use Modules\Agenda\Enums\DestinoCita;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\EstadoSolicitudCita;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Enums\UrgenciaCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\Citas\BusquedaHuecosService;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\Citas\PropuestaHueco;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Centro\Models\Centro;
use Modules\Intervencion\Services\Asignacion\AsignacionReferenciaService;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoVerificacion;

/**
 * Dar cita desde la agenda del centro: en un hueco elegido en la rejilla (diseño §3.2) o con
 * propuesta de huecos (§3.3). Todo pasa por CitacionService::citarDirecto() o citar(), que
 * comprueban la policy, la compatibilidad del tipo y la urgencia, que el hueco siga libre y los
 * requisitos de la persona (la pantalla usa también `VerificaRequisitos`).
 */
trait DaCitasEnAgenda
{
    public ?int $huecoId = null;

    public ?int $ciudadanoDarId = null;

    /** @var array{tipo_cita_id: string, urgencia: string, observaciones: string, canal: string} */
    public array $dar = ['tipo_cita_id' => '', 'urgencia' => 'ordinaria', 'observaciones' => '', 'canal' => 'presencial'];

    /** Avisos ya mostrados: el segundo «Confirmar» da la cita. */
    public bool $avisosVistos = false;

    /** @var array<string, mixed>|null Cita recién dada, para dictarla o anotarla. */
    public ?array $citaDada = null;

    /** @var list<array{slot_id: int, fecha: string, fecha_iso: string, hora: string, profesional: string, profesional_id: int, modo: string, modo_valor: string}>|null */
    public ?array $propuestas = null;

    public string $canalNueva = 'presencial';

    public bool $sinAgendaNueva = false;

    public function abrirDarCita(int $slotId): void
    {
        $slot = $this->huecoDelCentro($slotId);
        if ($slot === null) {
            $this->addError('dar', self::MENSAJE_HUECO_OCUPADO);
            unset($this->agenda);

            return;
        }

        $this->cerrarPanel();
        $this->huecoId = $slot->id;
        $this->dar['urgencia'] = $slot->estado === EstadoSlot::BloqueadoUrgencia ? UrgenciaCita::Urgente->value : UrgenciaCita::Ordinaria->value;
        $tipos = $this->tiposDelHueco;
        $this->dar['tipo_cita_id'] = count($tipos) === 1 ? (string) array_key_first($tipos) : '';
        $this->panel = 'dar';
    }

    /**
     * Canales de la ventanilla que se ofrecen al dar la cita.
     *
     * @return list<CanalSolicitudCita>
     */
    #[Computed]
    public function canalesVentanilla(): array
    {
        return CanalSolicitudCita::deVentanilla();
    }

    /**
     * @return array<string, mixed>|null
     */
    #[Computed]
    public function hueco(): ?array
    {
        $slot = $this->huecoId !== null ? Slot::with(['tipoSlot:id,nombre', 'usuario.profesional'])->find($this->huecoId) : null;
        if ($slot === null) {
            return null;
        }

        return [
            'id' => $slot->id,
            'profesional_id' => $slot->usuario_id,
            'profesional' => $slot->usuario?->nombreVisible(),
            'fecha' => $slot->fecha->locale('es')->isoFormat('dddd D [de] MMMM'),
            'fecha_iso' => $slot->fecha->toDateString(),
            'hora' => substr((string) $slot->hora_inicio, 0, 5),
            'tipo' => $slot->tipoSlot?->nombre,
            'urgencias' => $slot->estado === EstadoSlot::BloqueadoUrgencia,
        ];
    }

    /**
     * Tipos de cita que admite el tipo de slot del hueco, con su etiqueta pública (nunca el
     * nombre interno, §2.1 de citas).
     *
     * @return array<int, string>
     */
    #[Computed]
    public function tiposDelHueco(): array
    {
        $tipoSlot = $this->huecoId !== null ? Slot::find($this->huecoId)?->tipo_slot_id : null;
        if ($tipoSlot === null) {
            return [];
        }

        return TipoCita::activos()
            ->whereHas('tiposSlot', fn ($q) => $q->whereKey($tipoSlot))
            ->orderBy('etiqueta_publica')
            ->pluck('etiqueta_publica', 'id')
            ->all();
    }

    #[Computed]
    public function personaDar(): ?Ciudadano
    {
        return $this->ciudadanoDarId !== null ? Ciudadano::withoutGlobalScopes()->with('documentoVigente')->find($this->ciudadanoDarId) : null;
    }

    /** Requisitos de dar cita a la persona elegida en el centro de la agenda (consentimientos, §7.3). */
    #[Computed]
    public function requisitosDar(): ?ResultadoVerificacion
    {
        return $this->previaRequisitos(new ContextoAccion(AccionRequisito::DarCita, $this->centro, Auth::user()), $this->personaDar);
    }

    public function elegirPersonaDar(int $ciudadanoId): void
    {
        $this->ciudadanoDarId = $ciudadanoId;
        $this->avisosVistos = false;
        $this->limpiarBusquedaPersona();
        unset($this->personaDar, $this->avisosDar, $this->requisitosDar);
    }

    public function cambiarPersonaDar(): void
    {
        $this->ciudadanoDarId = null;
        $this->avisosVistos = false;
        unset($this->personaDar, $this->avisosDar, $this->requisitosDar);
    }

    public function updatedDar(): void
    {
        $this->avisosVistos = false;
    }

    /**
     * Avisos antes de confirmar (§3.2.3): solicitud pendiente en la bandeja del centro
     * (RN-AC-07), profesional que no es su referencia y otra cita ese día.
     *
     * @return array{solicitud: array{id: int, citable: bool, etiqueta: string}|null, referencia: string|null, otra_cita: string|null}
     */
    #[Computed]
    public function avisosDar(): array
    {
        $avisos = ['solicitud' => null, 'referencia' => null, 'otra_cita' => null];
        $hueco = $this->hueco;
        if ($this->ciudadanoDarId === null || $hueco === null) {
            return $avisos;
        }

        $solicitud = SolicitudCita::query()
            ->where('ciudadano_id', $this->ciudadanoDarId)
            ->where('centro_id', $this->centroId)
            ->whereIn('estado', [EstadoSolicitudCita::Pendiente, EstadoSolicitudCita::EnGestion])
            ->with('tipoCita:id,etiqueta_publica')
            ->oldest()
            ->first(['id', 'estado', 'gestionada_por_id', 'tipo_cita_id', 'urgencia']);
        if ($solicitud !== null) {
            // En gestión por otra persona no se puede citar desde aquí (DS-2026-12-02-11)
            $citable = $solicitud->estado === EstadoSolicitudCita::Pendiente || $solicitud->gestionada_por_id === Auth::id();
            $avisos['solicitud'] = ['id' => $solicitud->id, 'citable' => $citable, 'etiqueta' => $solicitud->tipoCita->etiqueta_publica];
        }

        $referencia = $this->referenciaEnElCentro($this->ciudadanoDarId);
        if ($referencia !== null && $referencia['id'] !== $hueco['profesional_id']) {
            $avisos['referencia'] = $referencia['nombre'];
        }

        $otra = Cita::query()
            ->where('ciudadano_id', $this->ciudadanoDarId)
            ->where('fecha', $hueco['fecha_iso'])
            ->where('estado', EstadoCita::Confirmada)
            ->value('hora_inicio');
        if ($otra !== null) {
            $avisos['otra_cita'] = substr((string) $otra, 0, 5);
        }

        return $avisos;
    }

    /** Primer clic: enseña los avisos si los hay; segundo (o sin avisos): da la cita. */
    public function confirmarDar(): void
    {
        $this->validate([
            'ciudadanoDarId' => ['required', 'integer'],
            'dar.tipo_cita_id' => ['required', 'integer'],
            'dar.urgencia' => ['required', 'in:ordinaria,preferente,urgente'],
            'dar.canal' => ['required', Rule::in(array_column(CanalSolicitudCita::deVentanilla(), 'value'))],
            'dar.observaciones' => ['nullable', 'string', 'max:500'],
        ], [], ['ciudadanoDarId' => 'persona', 'dar.tipo_cita_id' => 'tipo de cita', 'dar.urgencia' => 'urgencia', 'dar.canal' => 'canal', 'dar.observaciones' => 'observaciones']);

        $hueco = $this->hueco;
        if ($hueco === null) {
            return;
        }

        $avisos = $this->avisosDar;
        if (! $this->avisosVistos && array_filter($avisos) !== []) {
            $this->avisosVistos = true;

            return;
        }

        $esReferencia = ($this->referenciaEnElCentro((int) $this->ciudadanoDarId)['id'] ?? null) === $hueco['profesional_id'];
        $datos = [
            'ciudadano_id' => (int) $this->ciudadanoDarId,
            'centro_id' => (int) $this->centroId,
            // El canal queda en la solicitud (DS-2026-12-02-09)
            'canal' => CanalSolicitudCita::desdeVentanilla($this->dar['canal'])->value,
            'tipo_cita_id' => (int) $this->dar['tipo_cita_id'],
            'urgencia' => $this->dar['urgencia'],
            'destino' => $esReferencia ? DestinoCita::Referencia->value : DestinoCita::ProfesionalConcreto->value,
            'profesional_destino_id' => $esReferencia ? null : $hueco['profesional_id'],
            'observaciones_citacion' => $this->dar['observaciones'] ?: null,
        ];
        $modo = $esReferencia ? ModoAsignacionCita::Referencia : ModoAsignacionCita::ProfesionalConcreto;

        $cita = null;
        $ok = $this->ejecutar(function () use (&$cita, $datos, $modo) {
            $cita = $this->conRequisitos(fn (?string $justificacion) => app(CitacionService::class)
                ->citarDirecto($datos, Slot::findOrFail($this->huecoId), $modo, Auth::user(), $justificacion));
        }, 'dar', $this->huecoId);

        if ($ok && $cita instanceof Cita) {
            $this->mostrarCitaDada($cita);
        }
    }

    /** RN-AC-07: cita la solicitud que ya estaba en la bandeja en lugar de crear otra. */
    public function citarSolicitudExistente(): void
    {
        $id = $this->avisosDar['solicitud']['id'] ?? null;
        $hueco = $this->hueco;
        if ($id === null || $hueco === null || ! ($this->avisosDar['solicitud']['citable'] ?? false)) {
            return;
        }

        $esReferencia = ($this->referenciaEnElCentro((int) $this->ciudadanoDarId)['id'] ?? null) === $hueco['profesional_id'];
        $cita = null;
        $ok = $this->ejecutar(function () use (&$cita, $id, $esReferencia) {
            $cita = $this->conRequisitos(fn (?string $justificacion) => app(CitacionService::class)->citar(
                SolicitudCita::where('centro_id', $this->centroId)->findOrFail($id),
                Slot::findOrFail($this->huecoId),
                $esReferencia ? ModoAsignacionCita::Referencia : ModoAsignacionCita::ProfesionalConcreto,
                Auth::user(),
                CanalCitaEvento::desdeFormulario($this->dar['canal']),
                $justificacion,
            ));
        }, 'dar', $this->huecoId);

        if ($ok && $cita instanceof Cita) {
            $this->mostrarCitaDada($cita);
        }
    }

    // ------------------------------------------------------------------
    // Nueva cita con propuesta de huecos (§3.3)
    // ------------------------------------------------------------------

    public function abrirNuevaCita(): void
    {
        $this->cerrarPanel();
        $this->formSolicitud['destino'] = DestinoCita::PrimerLibre->value;
        $this->panel = 'nueva';
    }

    public function buscarHuecosNueva(): void
    {
        if ($this->personaDar === null) {
            $this->addError('nueva', 'Elige primero a la persona.');

            return;
        }

        $canal = CanalSolicitudCita::desdeVentanilla($this->canalNueva);
        $datos = $this->datosSolicitud((int) $this->ciudadanoDarId, (int) $this->centroId, $canal->value);

        $this->ejecutar(function () use ($datos) {
            $borrador = app(SolicitudCitaService::class)->borrador($datos, Auth::user());
            $this->sinAgendaNueva = ! app(BusquedaHuecosService::class)->hayAgendaPublicada($borrador);
            $this->propuestas = app(BusquedaHuecosService::class)->buscar($borrador)
                ->map(fn (PropuestaHueco $p) => [
                    'slot_id' => $p->slot->id,
                    'fecha' => FechaCorta::de($p->slot->fecha, 'ddd D MMM'),
                    'fecha_iso' => $p->slot->fecha->toDateString(),
                    'hora' => substr((string) $p->slot->hora_inicio, 0, 5),
                    'profesional' => $p->profesional->nombreVisible(),
                    'profesional_id' => $p->profesional->id,
                    'modo' => $p->modo->label(),
                    'modo_valor' => $p->modo->value,
                ])
                ->values()
                ->all();
        }, 'nueva');

        // Para su referencia, la vista pasa a la semana de esa persona con el primer hueco
        $primera = $this->propuestas[0] ?? null;
        if ($primera !== null && $this->formSolicitud['destino'] === DestinoCita::Referencia->value) {
            $this->profesionalId = $primera['profesional_id'];
            $this->vista = 'profesional';
            $this->fecha = $primera['fecha_iso'];
        } elseif ($primera !== null) {
            $this->fecha = $primera['fecha_iso'];
        }
    }

    public function citarPropuesta(int $slotId): void
    {
        $propuesta = collect($this->propuestas ?? [])->firstWhere('slot_id', $slotId);
        if ($propuesta === null || $this->ciudadanoDarId === null) {
            return;
        }

        $canal = CanalSolicitudCita::desdeVentanilla($this->canalNueva);
        $datos = $this->datosSolicitud((int) $this->ciudadanoDarId, (int) $this->centroId, $canal->value);

        $cita = null;
        $ok = $this->ejecutar(function () use (&$cita, $datos, $slotId, $propuesta) {
            $cita = $this->conRequisitos(fn (?string $justificacion) => app(CitacionService::class)
                ->citarDirecto($datos, Slot::findOrFail($slotId), ModoAsignacionCita::from($propuesta['modo_valor']), Auth::user(), $justificacion));
        }, 'nueva', $slotId);

        if ($ok && $cita instanceof Cita) {
            $this->mostrarCitaDada($cita);
        } elseif (! $ok) {
            // Con un requisito sin cumplir se mantienen los huecos para justificar y volver a elegir
            $this->propuestas = null;
        }
    }

    protected function centroDeLaSolicitud(): ?Centro
    {
        return $this->centro;
    }

    protected function reiniciarDarCita(): void
    {
        $this->huecoId = null;
        $this->ciudadanoDarId = null;
        $this->avisosVistos = false;
        $this->citaDada = null;
        $this->justificacionRequisitos = '';
        $this->reset('dar');
        $this->limpiarBusquedaPersona();
        unset($this->hueco, $this->tiposDelHueco, $this->personaDar, $this->avisosDar, $this->requisitosDar);
    }

    protected function reiniciarNuevaCita(): void
    {
        $this->propuestas = null;
        $this->sinAgendaNueva = false;
        $this->canalNueva = 'presencial';
        $this->reiniciarFormularioSolicitud();
    }

    private function mostrarCitaDada(Cita $cita): void
    {
        $cita->load(['profesional.profesional', 'tipoCita:id,etiqueta_publica', 'centro']);
        $this->reiniciarDarCita();
        $this->reiniciarNuevaCita();
        $this->panel = 'dada';
        $this->citaDada = [
            'id' => $cita->id,
            'fecha' => $cita->fecha->locale('es')->isoFormat('dddd D [de] MMMM YYYY'),
            'hora' => substr((string) $cita->hora_inicio, 0, 5),
            'profesional' => $cita->profesional?->nombreVisible(),
            'etiqueta' => $cita->tipoCita->etiqueta_publica,
            'modalidad' => $cita->modalidad->label(),
            'centro' => $cita->centro->nombre,
            'direccion' => $cita->centro->direccionFormateada(),
            'ciudadano_id' => $cita->ciudadano_id,
        ];
        $this->aviso = 'Cita dada.';
    }

    /**
     * Profesional de referencia vigente de la persona, si es de este centro.
     *
     * @return array{id: int, nombre: string}|null
     */
    private function referenciaEnElCentro(int $ciudadanoId): ?array
    {
        $historia = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $ciudadanoId)->first();
        $asignacion = $historia !== null ? app(AsignacionReferenciaService::class)->vigente($historia) : null;

        if ($asignacion === null || $asignacion->centro_id !== $this->centroId || $asignacion->profesional === null) {
            return null;
        }

        return ['id' => $asignacion->profesional->id, 'nombre' => $asignacion->profesional->nombreVisible()];
    }

    private function huecoDelCentro(int $slotId): ?Slot
    {
        return Slot::query()
            ->where('centro_id', $this->centroId)
            ->whereIn('estado', [EstadoSlot::Disponible, EstadoSlot::BloqueadoUrgencia])
            ->find($slotId);
    }
}
