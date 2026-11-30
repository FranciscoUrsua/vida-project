<?php

namespace Modules\Intervencion\Http\Livewire\Herramientas;

use App\Models\HistoriaSocial;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Http\Livewire\Concerns\HerramientaDeHistoria;
use Modules\Intervencion\Services\Actuaciones\AnotacionService;

/**
 * Herramienta «Anotación» de la Historia Social (páginas grandes, fase 5). Escribe solo por
 * `AnotacionService`.
 *
 * Restricción de dominio (CLAUDE.md §3): la anotación privada solo la ve su autor; la marca de
 * privada se guarda tal cual y la aplican el scope y la policy de `Apunte`.
 */
class HerramientaAnotacion extends Component
{
    use HerramientaDeHistoria;

    /** @var array{contenido: string, visibilidad: string} */
    public array $formAnotacion = [
        'contenido' => '',
        'visibilidad' => 'profesionales',
    ];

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
     * Guarda la anotación en la Historia Social, vinculada al plan en curso y a la cita propuesta.
     *
     * @return void
     */
    public function guardarAnotacion(): void
    {
        $this->validate([
            'formAnotacion.visibilidad' => ['required', Rule::enum(VisibilidadApunte::class)->only([VisibilidadApunte::Profesionales, VisibilidadApunte::Privada])],
        ]);

        app(AnotacionService::class)->registrar(
            $this->contextoActuacion(),
            $this->formAnotacion['contenido'],
            VisibilidadApunte::from($this->formAnotacion['visibilidad']),
        );

        $this->formAnotacion = ['contenido' => '', 'visibilidad' => 'profesionales'];
        $this->terminar();
    }

    /**
     * Renderiza el componente.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.herramientas.anotacion');
    }
}
