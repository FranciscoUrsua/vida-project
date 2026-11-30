<?php

namespace Modules\Intervencion\Http\Livewire\Herramientas;

use App\Models\HistoriaSocial;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Http\Livewire\Concerns\HerramientaDeHistoria;

/**
 * Herramienta «Escala» de la Historia Social (páginas grandes, fase 5): elige el instrumento y abre
 * `RegistrarEscalaPage` a pantalla completa. No escribe nada: el pase lo registra esa página con
 * `PaseEscalaService`.
 *
 * @property-read Collection<int, TipoEscala> $tiposEscala
 */
class HerramientaEscala extends Component
{
    use HerramientaDeHistoria;

    /** Instrumento elegido ('' sin elegir). */
    public string $tipoEscalaId = '';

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
     * Instrumentos activos, por nombre.
     *
     * @return Collection<int, TipoEscala>
     */
    #[Computed]
    public function tiposEscala(): Collection
    {
        return TipoEscala::where('activa', true)->orderBy('nombre')->get();
    }

    /**
     * Renderiza el componente.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.herramientas.escala');
    }
}
