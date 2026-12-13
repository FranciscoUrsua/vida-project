<?php

namespace Modules\Intervencion\Http\Livewire\Herramientas;

use App\Models\HistoriaSocial;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Agenda\Enums\CanalSolicitudCita;
use Modules\Agenda\Enums\DestinoCita;
use Modules\Agenda\Enums\HerramientaCita;
use Modules\Agenda\Enums\UrgenciaCita;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\Citas\SolicitudCitaService;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Escalas\Models\PaseEscala;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Enums\TipoEntrevista;
use Modules\Intervencion\Http\Livewire\Concerns\HerramientaDeHistoria;
use Modules\Intervencion\Models\PlanObjetivo;
use Modules\Intervencion\Models\SeguimientoPlan;
use Modules\Intervencion\Services\Actuaciones\EntrevistaService;
use Modules\Intervencion\Services\EvaluacionObjetivosService;
use Modules\Intervencion\Services\Planes\InstrumentosPlanService;

/**
 * Herramienta «Entrevista» de la Historia Social (páginas grandes, fase 5): la entrevista con su
 * apunte y, si se programa, el siguiente seguimiento del plan con la evaluación de objetivos y la
 * solicitud de cita para él. Escribe por `EntrevistaService` y `SolicitudCitaService`.
 *
 * Tras guardar emite `seguimiento-registrado` (id del seguimiento y aviso de la cita), para que la
 * página ofrezca solicitar prestaciones desde el seguimiento (fase 3 bis, paso 7).
 *
 * @property-read bool $puedeSeguirPlan
 * @property-read Collection<int, PlanObjetivo> $objetivosParaEvaluar
 * @property-read bool $puedeSolicitarCita
 * @property-read array<int, string> $tiposCitaSeguimiento
 */
class HerramientaEntrevista extends Component
{
    use HerramientaDeHistoria;

    /** Estado vacío del formulario. */
    private const FORM_VACIO = [
        'tipo' => 'seguimiento',
        'modalidad' => 'presencial',
        'notas' => '',
        'programar_seguimiento' => false,
        'fecha_siguiente_seguimiento' => '',
        'solicitar_cita' => false,
        'tipo_cita_id' => '',
    ];

    /** @var array{tipo: string, modalidad: string, notas: string, programar_seguimiento: bool, fecha_siguiente_seguimiento: string, solicitar_cita: bool, tipo_cita_id: string|int} */
    public array $formEntrevista = self::FORM_VACIO;

    /** @var array<int|string, string> Valoración del seguimiento por id de indicador (fase 3, bloque C). */
    public array $valoracionesSeguimiento = [];

    /** @var array<int|string, string> Estado confirmado por id de objetivo (fase 3, bloque C). */
    public array $estadosObjetivos = [];

    /**
     * Toma la historia autorizada por la página (o la autoriza aquí, 403 sin acceso).
     *
     * @param HistoriaSocial|null $historia Historia autorizada por la página en esta petición.
     * @param string|null $tipo Tipo de entrevista con que se abre (desde la agenda: inicial o seguimiento).
     */
    public function mount(?HistoriaSocial $historia = null, ?string $tipo = null): void
    {
        $this->iniciarHerramienta($historia);

        if (in_array($tipo, ['inicial', 'seguimiento'], true)) {
            $this->formEntrevista['tipo'] = $tipo;
        }
    }

    /** Si el usuario puede registrar seguimientos del plan en curso (lo edita, F3-3). */
    #[Computed]
    public function puedeSeguirPlan(): bool
    {
        return $this->planActivo !== null && Auth::user()->can('update', $this->planActivo);
    }

    /**
     * Objetivos activos del plan en curso con su indicador, para evaluarlos en el seguimiento (F3-7).
     *
     * @return Collection<int, PlanObjetivo>
     */
    #[Computed]
    public function objetivosParaEvaluar(): Collection
    {
        if (! $this->puedeSeguirPlan) {
            return collect();
        }

        return PlanObjetivo::where('plan_id', $this->planActivo->id)
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->with('indicador')
            ->orderBy('orden')
            ->get();
    }

    /**
     * Escalas que recomienda el tipo del plan en curso, con su último pase, para aplicarlas en el
     * seguimiento (paso 5.5). Solo informa: no obliga (D3).
     *
     * @return list<array{tipo: TipoEscala, pases: Collection<int, PaseEscala>}>
     */
    #[Computed]
    public function escalasRecomendadas(): array
    {
        if (! $this->puedeSeguirPlan) {
            return [];
        }

        return app(InstrumentosPlanService::class)->escalas($this->planActivo, Auth::user());
    }

    /** Si el usuario puede pedir la cita del seguimiento: puede crear solicitudes y tiene centro activo. */
    #[Computed]
    public function puedeSolicitarCita(): bool
    {
        return Auth::user()->can('create', SolicitudCita::class)
            && app(CentroDeUsuario::class)->centroActivo(Auth::user()) !== null;
    }

    /**
     * Tipos de cita para la del siguiente seguimiento: primero los de entrevista de seguimiento.
     *
     * @return array<int, string>
     */
    #[Computed]
    public function tiposCitaSeguimiento(): array
    {
        return TipoCita::activos()->get()
            ->sortBy(fn (TipoCita $t) => [$t->herramienta === HerramientaCita::EntrevistaSeguimiento ? 0 : 1, $t->nombre])
            ->mapWithKeys(fn (TipoCita $t) => [$t->id => $t->nombreParaUsuario(Auth::user())])
            ->all();
    }

    /** Al valorar un indicador, propone el estado de su objetivo (el profesional lo confirma o cambia). */
    public function updatedValoracionesSeguimiento(?string $valor, int|string $indicadorId): void
    {
        $objetivo = $this->objetivosParaEvaluar->first(fn (PlanObjetivo $o) => $o->indicador?->id === (int) $indicadorId);
        $propuesta = $valor ? app(EvaluacionObjetivosService::class)->propuestaDeEstado($valor) : null;

        if ($objetivo !== null && $propuesta !== null) {
            $this->estadosObjetivos[$objetivo->id] = $propuesta;
        }
    }

    /** Guarda la entrevista y, si se programa, el seguimiento con su evaluación y la cita pedida. */
    public function guardarEntrevista(): void
    {
        $this->validate([
            'formEntrevista.tipo' => ['required', Rule::enum(TipoEntrevista::class)],
            'formEntrevista.modalidad' => ['required', Rule::in(['presencial', 'telefonica', 'videollamada', 'domicilio'])],
        ]);

        $conSeguimiento = $this->planActivo && $this->formEntrevista['programar_seguimiento'] && $this->formEntrevista['fecha_siguiente_seguimiento'];

        if ($conSeguimiento && ! $this->puedeSeguirPlan) {
            $this->addError('evaluacion', 'No puedes registrar seguimientos de este plan.');

            return;
        }

        // RN-15 antes que nada: su rechazo lo avisa el manejador común (toast), no la evaluación
        $contexto = $this->contextoActuacion();
        $contexto->exigirActuacion();

        try {
            [, $seguimiento] = app(EntrevistaService::class)->registrar(
                $contexto,
                TipoEntrevista::from($this->formEntrevista['tipo']),
                $this->formEntrevista['modalidad'],
                $this->formEntrevista['notas'] ?: null,
                $conSeguimiento ? [
                    'fecha_siguiente' => $this->formEntrevista['fecha_siguiente_seguimiento'],
                    'valoraciones' => $this->valoracionesSeguimiento,
                    'estados' => $this->estadosObjetivos,
                ] : null,
            );
        } catch (DomainException|InvalidArgumentException $e) {
            // Una valoración o un estado que no vale: se avisa sin perder el formulario
            $this->addError('evaluacion', $e->getMessage());

            return;
        }

        $aviso = null;
        if ($seguimiento !== null && $this->formEntrevista['solicitar_cita']) {
            $aviso = $this->solicitarCitaSeguimiento($seguimiento);
        }

        $this->dispatch('seguimiento-registrado', seguimientoId: $seguimiento?->id, aviso: $aviso);

        $this->formEntrevista = self::FORM_VACIO;
        $this->valoracionesSeguimiento = [];
        $this->estadosObjetivos = [];
        unset($this->objetivosParaEvaluar);
        $this->terminar();
    }

    /**
     * Pide la cita del seguimiento programado: para el propio profesional, desde la fecha prevista y
     * con el plazo ordinario a partir de ella. La entrevista ya está guardada; si la solicitud no es
     * válida, se avisa sin deshacerla.
     *
     * @return string Aviso para la página.
     */
    private function solicitarCitaSeguimiento(SeguimientoPlan $seguimiento): string
    {
        $centro = app(CentroDeUsuario::class)->centroActivo(Auth::user());
        $servicio = app(SolicitudCitaService::class);
        $desde = Carbon::parse($this->formEntrevista['fecha_siguiente_seguimiento']);

        try {
            abort_if($centro === null, 403);
            $servicio->crear([
                'ciudadano_id' => $this->historia->ciudadano_id,
                'centro_id' => $centro->id,
                'canal' => CanalSolicitudCita::Seguimiento->value,
                'tipo_cita_id' => $this->formEntrevista['tipo_cita_id'] !== '' ? (int) $this->formEntrevista['tipo_cita_id'] : null,
                'urgencia' => UrgenciaCita::Ordinaria->value,
                'destino' => DestinoCita::ProfesionalConcreto->value,
                'profesional_destino_id' => Auth::id(),
                'no_antes_de' => $desde->toDateString(),
                'no_despues_de' => $servicio->fechaLimite($centro->id, UrgenciaCita::Ordinaria, $desde)->toDateString(),
                'contexto_type' => $seguimiento->getMorphClass(),
                'contexto_id' => $seguimiento->id,
            ], Auth::user());

            return 'Seguimiento programado y cita solicitada a la bandeja de citación.';
        } catch (ValidationException $e) {
            return 'La entrevista se ha guardado, pero no se ha podido solicitar la cita: '.collect($e->errors())->flatten()->first();
        }
    }

    public function render(): View
    {
        return view('intervencion::livewire.herramientas.entrevista');
    }
}
