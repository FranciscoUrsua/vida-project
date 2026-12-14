<?php

namespace Modules\Consentimientos\Livewire\Concerns;

use App\Models\Ciudadano;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Support\Indeterminado;
use Modules\Consentimientos\Support\OtorgantesEsperados;

/**
 * Tipo, vía y propuesta de otorgantes de los modales que parten de un tipo: generar la hoja y
 * registrar uno firmado fuera de VIDA. Necesita `PersonaDeLaTarjeta`.
 *
 * @property-read Collection<int, TipoConsentimiento> $tiposDisponibles
 * @property-read TipoConsentimiento|null $tipoElegido
 * @property-read OtorgantesEsperados|Indeterminado|null $propuesta
 */
trait EligeTipoDeConsentimiento
{
    public ?int $tipoId = null;

    public string $via = '';

    /** @return Collection<int, TipoConsentimiento> */
    #[Computed]
    public function tiposDisponibles(): Collection
    {
        $tipos = app(GeneracionConsentimientoService::class)->tiposDisponibles($this->usuario(), $this->persona);

        return (new EloquentCollection($tipos->all()))->load(['propietario', 'versionPublicada.apartados', 'vias'])->toBase();
    }

    #[Computed]
    public function tipoElegido(): ?TipoConsentimiento
    {
        return $this->tiposDisponibles->firstWhere('id', $this->tipoId);
    }

    /** Quién debe firmar por la persona hoy con el tipo y la vía elegidos. */
    #[Computed]
    public function propuesta(): OtorgantesEsperados|Indeterminado|null
    {
        $tipo = $this->tipoElegido;

        return $tipo === null ? null : app(GeneracionConsentimientoService::class)->propuesta($tipo, $this->persona, $this->usuario(), $this->viaElegida());
    }

    /**
     * Personas relacionadas con la persona, para el hueco libre de una resolución judicial.
     *
     * @return Collection<int, Ciudadano>
     */
    public function relacionados(): Collection
    {
        $ids = CiudadanoRelacion::activas()->where('ciudadano_id', $this->ciudadanoId)->pluck('ciudadano_relacionado_id');

        return Ciudadano::sinAmbito()->whereIn('id', $ids)->orderBy('id')->get()->toBase();
    }

    protected function viaElegida(): ?ViaAlternativa
    {
        $via = ViaAlternativa::tryFrom($this->via);

        return $via !== null && $this->tipoElegido?->vias->contains('via', $via) ? $via : null;
    }
}
