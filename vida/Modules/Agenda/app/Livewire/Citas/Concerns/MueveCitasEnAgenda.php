<?php

namespace Modules\Agenda\Livewire\Citas\Concerns;

use App\Support\FechaCorta;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Modules\Agenda\Enums\CanalCitaEvento;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\PedidoPor;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Services\Citas\BusquedaHuecosService;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\Citas\PropuestaHueco;

/**
 * Reprogramar con el modo mover y cancelar desde la agenda del centro (diseño §3.4). Los
 * huecos compatibles los da BusquedaHuecosService::paraReprogramar() y las acciones,
 * CitacionService, que comprueba la policy (RN-05 bis: las propias, no) y el estado.
 */
trait MueveCitasEnAgenda
{
    public const MOTIVO_POR_DEFECTO = 'A solicitud del ciudadano';

    public ?int $moviendoCitaId = null;

    /** 'mismo' (por defecto) o 'perfil': cualquier profesional del perfil. */
    public string $alcanceMover = 'mismo';

    public ?int $destinoId = null;

    /** @var array{pedido_por: string, canal: string, motivo: string} */
    public array $mover = ['pedido_por' => 'ciudadano', 'canal' => 'presencial', 'motivo' => self::MOTIVO_POR_DEFECTO];

    /** @var array{pedido_por: string, canal: string, motivo: string, abrir_solicitud: bool} */
    public array $cancelacion = ['pedido_por' => 'ciudadano', 'canal' => 'presencial', 'motivo' => '', 'abrir_solicitud' => false];

    public function empezarModoMover(int $citaId): void
    {
        $cita = $this->citaDelCentro($citaId);
        if (! $this->gestionable($cita, 'reprogramar')) {
            $this->addError('cita', 'No puedes reprogramar esta cita.');

            return;
        }

        $this->moviendoCitaId = $cita->id;
        $this->citaId = $cita->id;
        $this->destinoId = null;
        $this->alcanceMover = 'mismo';
        $this->mover = ['pedido_por' => 'ciudadano', 'canal' => 'presencial', 'motivo' => self::MOTIVO_POR_DEFECTO];
        $this->panel = 'mover';
        unset($this->huecosResaltados);
    }

    public function updatedAlcanceMover(): void
    {
        $this->alcanceMover = $this->alcanceMover === 'perfil' ? 'perfil' : 'mismo';
        $this->destinoId = null;
        unset($this->huecosResaltados);
    }

    /**
     * Canales que ofrecen los formularios de mover y cancelar.
     *
     * @return list<CanalCitaEvento>
     */
    #[Computed]
    public function canalesFormulario(): array
    {
        return CanalCitaEvento::deFormulario();
    }

    /**
     * Huecos compatibles con la cita que se mueve hasta el final del periodo visible.
     *
     * @return list<int>
     */
    public function huecosCompatibles(): array
    {
        $cita = $this->moviendoCitaId !== null ? Cita::with(['solicitud', 'profesional.profesional.cargo'])->find($this->moviendoCitaId) : null;
        if ($cita === null) {
            return [];
        }

        [, $hasta] = $this->rango();

        return app(BusquedaHuecosService::class)
            ->paraReprogramar($cita, $this->alcanceMover === 'mismo', Carbon::parse($hasta->toDateString()), 500)
            ->map(fn (PropuestaHueco $p) => $p->slot->id)
            ->values()
            ->all();
    }

    public function elegirDestino(int $slotId): void
    {
        if (! in_array($slotId, $this->huecosResaltados, true)) {
            $this->addError('mover', 'Ese hueco no admite esta cita. Elige uno de los resaltados.');

            return;
        }

        $this->resetErrorBag();
        $this->destinoId = $slotId;
        $this->panel = 'reprogramar';
    }

    /**
     * Antes y después, para la confirmación.
     *
     * @return array{antes: string, despues: string}|null
     */
    public function cambioPropuesto(): ?array
    {
        $cita = $this->moviendoCitaId !== null ? Cita::with('profesional.profesional')->find($this->moviendoCitaId) : null;
        $destino = $this->destinoId !== null ? Slot::with('usuario.profesional')->find($this->destinoId) : null;
        if ($cita === null || $destino === null) {
            return null;
        }

        $texto = fn ($fecha, string $hora, ?string $quien) => FechaCorta::de($fecha, 'ddd D MMM').' a las '.substr($hora, 0, 5).' · '.$quien;

        return [
            'antes' => $texto($cita->fecha, (string) $cita->hora_inicio, $cita->profesional?->nombreVisible()),
            'despues' => $texto($destino->fecha, (string) $destino->hora_inicio, $destino->usuario?->nombreVisible()),
        ];
    }

    public function confirmarReprogramar(): void
    {
        $this->validate([
            'mover.pedido_por' => ['required', 'in:ciudadano,centro'],
            'mover.canal' => ['required', Rule::in(array_column(CanalCitaEvento::deFormulario(), 'value'))],
            'mover.motivo' => ['required', 'string', 'max:500'],
        ], [], ['mover.pedido_por' => 'a petición de quién', 'mover.canal' => 'canal', 'mover.motivo' => 'motivo']);

        if ($this->moviendoCitaId === null || $this->destinoId === null) {
            return;
        }

        // La pantalla solo mueve citas confirmadas futuras, también si la petición llega directa (TF-AGC-27);
        // las pasadas, solo la supervisión desde el detalle de la cita (P2 del cierre de la 1.0)
        if (! $this->gestionable($this->citaDelCentro($this->moviendoCitaId), 'reprogramar')) {
            $this->addError('reprogramar', 'No puedes reprogramar esta cita.');

            return;
        }

        $nueva = null;
        $ok = $this->ejecutar(function () use (&$nueva) {
            $nueva = app(CitacionService::class)->reprogramar(
                $this->citaDelCentro((int) $this->moviendoCitaId),
                Slot::findOrFail($this->destinoId),
                PedidoPor::from($this->mover['pedido_por']),
                $this->mover['motivo'],
                Auth::user(),
                CanalCitaEvento::desdeFormulario($this->mover['canal']),
            );
        }, 'reprogramar', $this->destinoId);

        if (! $ok) {
            $this->destinoId = null;
            $this->panel = 'mover';

            return;
        }

        $this->moviendoCitaId = null;
        $this->destinoId = null;
        $this->aviso = 'Cita reprogramada.';
        if ($nueva instanceof Cita) {
            $this->fecha = $nueva->fecha->toDateString();
            $this->abrirCita($nueva->id);
        }
    }

    public function salirModoMover(): void
    {
        $citaId = $this->moviendoCitaId;
        $this->moviendoCitaId = null;
        $this->destinoId = null;
        unset($this->huecosResaltados);

        if ($citaId !== null) {
            $this->abrirCitaSinRegistrar($citaId);
        }
    }

    public function abrirCancelar(int $citaId): void
    {
        $cita = $this->citaDelCentro($citaId);
        if (! $this->gestionable($cita, 'cancelar')) {
            $this->addError('cita', 'No puedes cancelar esta cita.');

            return;
        }

        $this->citaId = $cita->id;
        $this->cancelacion = ['pedido_por' => 'ciudadano', 'canal' => 'presencial', 'motivo' => '', 'abrir_solicitud' => false];
        $this->panel = 'cancelar';
    }

    public function confirmarCancelar(): void
    {
        $this->validate([
            'cancelacion.pedido_por' => ['required', 'in:ciudadano,centro'],
            'cancelacion.canal' => ['required', Rule::in(array_column(CanalCitaEvento::deFormulario(), 'value'))],
            'cancelacion.motivo' => ['required', 'string', 'max:500'],
            'cancelacion.abrir_solicitud' => ['boolean'],
        ], [], ['cancelacion.pedido_por' => 'a petición de quién', 'cancelacion.canal' => 'canal', 'cancelacion.motivo' => 'motivo']);

        if ($this->citaId === null) {
            return;
        }

        // La cancelación retroactiva es de supervisión y no se hace desde esta pantalla
        if (! $this->gestionable($this->citaDelCentro($this->citaId), 'cancelar')) {
            $this->addError('cancelar', 'No puedes cancelar esta cita.');

            return;
        }

        $ok = $this->ejecutar(fn () => app(CitacionService::class)->cancelar(
            $this->citaDelCentro((int) $this->citaId),
            PedidoPor::from($this->cancelacion['pedido_por']),
            $this->cancelacion['motivo'],
            Auth::user(),
            (bool) $this->cancelacion['abrir_solicitud'],
            CanalCitaEvento::desdeFormulario($this->cancelacion['canal']),
        ), 'cancelar');

        if ($ok) {
            $this->aviso = $this->cancelacion['abrir_solicitud'] ? 'Cita cancelada. Hay una solicitud nueva en la bandeja.' : 'Cita cancelada.';
            $this->cerrarPanel();
        }
    }

    /** Vuelve al detalle tras el modo mover: la persona ya se registró al abrirlo. */
    private function abrirCitaSinRegistrar(int $citaId): void
    {
        $this->citaId = $citaId;
        $this->panel = 'cita';
        unset($this->detalleCita);
    }

    private function gestionable(Cita $cita, string $accion): bool
    {
        $usuario = Auth::user();

        return $cita->estado === EstadoCita::Confirmada
            && now()->lt(Carbon::parse($cita->fecha->toDateString().' '.$cita->hora_inicio))
            && $usuario->can($accion, $cita);
    }
}
