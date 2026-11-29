<?php

namespace Modules\Intervencion\Http\Livewire;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Centro\Models\ColeccionPlazas;
use Modules\Centro\Models\Plaza;
use Modules\Centro\Models\Prescripcion;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\PrescripcionService;
use Modules\Intervencion\Services\AvisoPlazasService;

/**
 * Modal de asignación de plaza concreta a una prescripción.
 *
 * Componente hijo de RecursosPage. Se activa mediante el evento 'abrir-asignar-plaza'.
 * Muestra al TS el inventario de plazas disponibles del tipo solicitado.
 * Verifica en servidor que la plaza asignada pertenece al centro del profesional autenticado.
 *
 * @property-read Prescripcion|null $prescripcion
 * @property-read Collection<int, Plaza> $plazasDisponibles
 */
class AsignarPlazaModal extends Component
{
    /** @var bool Controla la visibilidad del modal */
    public bool $abierto = false;

    /** @var int|null ID de la prescripción que se está asignando */
    public ?int $prescripcionId = null;

    /** @var string Nota justificativa cuando el tipo de espacio difiere del solicitado */
    public string $notaAsignacion = '';

    // -------------------------------------------------------------------------
    // Eventos
    // -------------------------------------------------------------------------

    /**
     * Abre el modal para la prescripción indicada y resetea el estado interno.
     *
     * @param int $prescripcionId ID de la prescripción a asignar.
     */
    #[On('abrir-asignar-plaza')]
    public function abrir(int $prescripcionId): void
    {
        $this->prescripcionId = $prescripcionId;
        $this->notaAsignacion = '';
        $this->abierto = true;
        unset($this->prescripcion, $this->plazasDisponibles);
    }

    // -------------------------------------------------------------------------
    // Computed properties
    // -------------------------------------------------------------------------

    /**
     * Prescripción que se está asignando.
     */
    #[Computed]
    public function prescripcion(): ?Prescripcion
    {
        if (! $this->prescripcionId) {
            return null;
        }

        return Prescripcion::with(['ciudadano', 'listaEspera'])->find($this->prescripcionId);
    }

    /**
     * Plazas del tipo solicitado en las colecciones del centro del profesional.
     * Incluye plazas libres y ocupadas (para mostrar fecha estimada de liberación).
     *
     * @return Collection<int, Plaza>
     */
    #[Computed]
    public function plazasDisponibles(): Collection
    {
        $prescripcion = $this->prescripcion;
        if (! $prescripcion || $prescripcion->tipo_destino !== 'coleccion_plazas') {
            return collect();
        }

        $coleccionIds = $this->coleccionesDelCentro();

        return Plaza::whereHas('espacio', fn ($q) => $q->whereIn('coleccion_plazas_id', $coleccionIds))
            ->with(['espacio', 'prescripcion.ciudadano'])
            ->orderBy('estado')
            ->orderBy('nombre')
            ->get();
    }

    // -------------------------------------------------------------------------
    // Acciones
    // -------------------------------------------------------------------------

    /**
     * Asigna la plaza seleccionada a la prescripción activa.
     * Verifica en servidor que la plaza pertenece al centro del profesional.
     *
     * @param int $plazaId ID de la plaza a asignar.
     * @param string|null $notaExtra Nota justificativa (si el tipo difiere del solicitado).
     */
    public function asignar(int $plazaId, ?string $notaExtra = null): void
    {
        // Guard de seguridad: la plaza debe pertenecer al centro del profesional
        $coleccionIds = $this->coleccionesDelCentro();
        $plazaValida = Plaza::where('id', $plazaId)
            ->whereHas('espacio', fn ($q) => $q->whereIn('coleccion_plazas_id', $coleccionIds))
            ->exists();

        if (! $plazaValida) {
            $this->addError('plaza', 'No está autorizado para asignar esta plaza.');

            return;
        }

        $prescripcion = $this->prescripcion;
        if (! $prescripcion) {
            return;
        }

        DB::transaction(function () use ($prescripcion, $plazaId, $notaExtra) {
            $notasFinales = trim(($prescripcion->notas ?? '').' '.($notaExtra ?? '')) ?: null;

            $prescripcion->update([
                'estado' => 'asignada',
                'plaza_id' => $plazaId,
                'fecha_asignacion' => today()->toDateString(),
                'notas' => $notasFinales,
            ]);

            Plaza::where('id', $plazaId)->update(['estado' => 'ocupada']);

            if ($prescripcion->listaEspera) {
                $prescripcion->listaEspera->update(['estado' => 'asignada']);
            }

            // Alerta al TSR de referencia del ciudadano
            $this->notificarTsr($prescripcion);

            // Prestación de la persona activa, si la prescripción nació de una prestación (fase 3 bis)
            app(PrescripcionService::class)->plazaAsignada($prescripcion->fresh());
        });

        $this->abierto = false;
        $this->dispatch('plaza-asignada');
    }

    /**
     * Cierra el modal sin realizar cambios.
     */
    public function cancelar(): void
    {
        $this->abierto = false;
        $this->prescripcionId = null;
    }

    // -------------------------------------------------------------------------
    // Utilidades privadas
    // -------------------------------------------------------------------------

    /**
     * IDs de ColeccionPlazas del centro activo del usuario (`CentroDeUsuario`): el de sus
     * adscripciones, no `Profesional::unidad_organizativa_id`, que no tienen los profesionales
     * con cuenta (fase 6 de low hanging fruit). Sin centro activo, ninguna.
     *
     * @return list<int>
     */
    private function coleccionesDelCentro(): array
    {
        $centro = app(CentroDeUsuario::class)->centroActivo(Auth::user());

        if ($centro === null) {
            return [];
        }

        return ColeccionPlazas::where('centro_id', $centro->id)->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
    }

    /**
     * Avisa de la asignación al profesional de referencia vigente o, sin él, a la supervisión
     * del centro de la historia (fase 3, D2): por AlertaService, nunca solo en el log.
     *
     * @param Prescripcion $prescripcion Prescripción recién asignada.
     *
     * @return void
     */
    private function notificarTsr(Prescripcion $prescripcion): void
    {
        app(AvisoPlazasService::class)->avisarAsignacion($prescripcion);
    }

    /**
     * Renderiza el modal de asignación de plaza.
     */
    public function render(): View
    {
        return view('intervencion::livewire.asignar-plaza-modal');
    }
}
