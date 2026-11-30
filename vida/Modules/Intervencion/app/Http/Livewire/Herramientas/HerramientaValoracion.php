<?php

namespace Modules\Intervencion\Http\Livewire\Herramientas;

use App\Models\HistoriaSocial;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Intervencion\Http\Livewire\Concerns\HerramientaDeHistoria;
use Modules\Intervencion\Models\TipoFicha;

/**
 * Herramienta «Valoración» de la Historia Social (páginas grandes, fase 5): elige el tipo de ficha y
 * abre `RegistrarValoracionPage` a pantalla completa, con la cita propuesta si se vincula. No
 * escribe nada: la ficha la registra esa página con `ValoracionService`.
 *
 * @property-read Collection<int, TipoFicha> $tiposFicha
 */
class HerramientaValoracion extends Component
{
    use HerramientaDeHistoria;

    /** Tipo de ficha elegido ('' sin elegir). */
    public string $tipoFichaId = '';

    /**
     * Toma la historia autorizada por la página (o la autoriza aquí, 403 sin acceso).
     *
     * @param HistoriaSocial|null $historia Historia autorizada por la página en esta petición.
     *
     * @return void
     */
    public function mount(?HistoriaSocial $historia = null): void
    {
        $this->iniciarHerramienta($historia);
    }

    /**
     * Tipos de ficha de valoración que se ofrecen: los del centro en que se atiende
     * (docs/modulo-tipo-centro.md §6.2) o, sin centro activo, los activos.
     *
     * @return Collection<int, TipoFicha>
     */
    #[Computed]
    public function tiposFicha(): Collection
    {
        $centro = app(CentroDeUsuario::class)->centroActivo(Auth::user());

        return $centro !== null
            ? app(ConfiguracionEfectivaCentro::class)->tiposFicha($centro)->sortBy('nombre')->values()
            : TipoFicha::where('activo', true)->deValoracion()->orderBy('nombre')->get();
    }

    /**
     * Renderiza el componente.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.herramientas.valoracion');
    }
}
