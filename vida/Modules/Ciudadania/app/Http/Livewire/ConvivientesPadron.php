<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Ciudadania\Services\Padron\ConvivientesPadronService;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;

/**
 * Convivientes según el Padrón: el ciudadano marca quién vive de verdad con él y qué es para
 * él cada uno (PAD-5, PAD-6). Se usa en el alta y en el panel de unidad de convivencia, que
 * reciben el aviso `convivientes-padron-terminados` al confirmar u omitir.
 *
 * @property-read Ciudadano $titular
 * @property-read bool $puedeGestionar
 * @property-read list<array{indice: int, nombre: string, edad: ?int, documento: string, ciudadanoId: ?int, yaEnVida: bool, yaConviviente: bool}> $filas
 * @property-read array<string, string> $opcionesRelacion
 */
class ConvivientesPadron extends Component
{
    #[Locked]
    public int $titularId;

    /** Propuestos del Padrón, cifrados (ConvivientesPadronService::cifrar): nunca en claro en la página. */
    #[Locked]
    public string $propuestos = '';

    /** @var array<int|string, bool> Índice de la lista → marcado. */
    public array $marcadas = [];

    /** @var array<int|string, string> Índice de la lista → tipo de relación. */
    public array $relaciones = [];

    /** @var list<array{id: int, nombre: string}>|null Añadidas al confirmar; null mientras no se confirma. */
    public ?array $anadidas = null;

    #[Computed]
    public function titular(): Ciudadano
    {
        // El titular del alta todavía no tiene Historia Social: el ámbito lo filtraría
        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->findOrFail($this->titularId);
    }

    #[Computed]
    public function puedeGestionar(): bool
    {
        return app(ConvivientesPadronService::class)->puedeGestionar($this->usuario(), $this->titular);
    }

    /** @return list<array{indice: int, nombre: string, edad: ?int, documento: string, ciudadanoId: ?int, yaEnVida: bool, yaConviviente: bool}> */
    #[Computed]
    public function filas(): array
    {
        if (! $this->puedeGestionar) {
            return [];
        }

        return app(ConvivientesPadronService::class)->filas($this->usuario(), $this->titular, $this->convivientes());
    }

    /** @return array<string, string> */
    #[Computed]
    public function opcionesRelacion(): array
    {
        return ConvivientesPadronService::opcionesRelacion();
    }

    public function confirmar(): void
    {
        abort_unless($this->puedeGestionar, 403);

        $marcadas = [];
        foreach ($this->filas as $fila) {
            if ($fila['yaConviviente'] || empty($this->marcadas[$fila['indice']])) {
                continue;
            }
            $relacion = (string) ($this->relaciones[$fila['indice']] ?? '');
            if (! isset($this->opcionesRelacion[$relacion])) {
                $this->addError("relaciones.{$fila['indice']}", 'Indica qué es esta persona para el titular.');

                continue;
            }
            $marcadas[$fila['indice']] = $relacion;
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        try {
            $this->anadidas = app(ConvivientesPadronService::class)->confirmar($this->usuario(), $this->titular, $this->convivientes(), $marcadas);
        } catch (DomainException $e) {
            $this->addError('confirmar', $e->getMessage());

            return;
        }

        $this->dispatch('convivientes-padron-terminados', anadidas: count($this->anadidas));
    }

    /** No guarda nada (PAD-5). */
    public function omitir(): void
    {
        $this->dispatch('convivientes-padron-terminados', anadidas: 0);
    }

    /** PAD-8: el panel de unidad de convivencia de la página abre su buscador. */
    public function anadirManual(): void
    {
        $this->dispatch('abrir-alta-conviviente-manual');
    }

    /** Lo añadido a mano con el panel pasa a «Ya es conviviente». */
    #[On('uc-cambiada')]
    public function refrescarFilas(): void
    {
        unset($this->filas);
    }

    public function render(): View
    {
        return view('ciudadania::livewire.convivientes-padron');
    }

    /** @return list<HabitantePadron> */
    private function convivientes(): array
    {
        return ConvivientesPadronService::descifrar($this->propuestos);
    }

    private function usuario(): User
    {
        /** @var User $usuario */
        $usuario = Auth::user();

        return $usuario;
    }
}
