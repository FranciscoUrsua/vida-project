<?php

namespace Modules\Intervencion\Http\Livewire\Herramientas;

use App\Models\HistoriaSocial;
use Illuminate\View\View;
use Livewire\Component;
use Modules\Intervencion\Http\Livewire\Concerns\HerramientaDeHistoria;
use Modules\Intervencion\Services\Actuaciones\GestionService;

/**
 * Herramienta «Gestión» de la Historia Social: coordinaciones, trámites y contactos (páginas
 * grandes, fase 5). Escribe solo por `GestionService`.
 */
class HerramientaGestion extends Component
{
    use HerramientaDeHistoria;

    /** @var array{tipo_gestion: string, recurso_interlocutor: string, descripcion: string} */
    public array $formGestion = [
        'tipo_gestion' => '',
        'recurso_interlocutor' => '',
        'descripcion' => '',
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
     * Guarda la gestión como apunte de la Historia Social.
     *
     * @return void
     */
    public function guardarGestion(): void
    {
        app(GestionService::class)->registrar(
            $this->contextoActuacion(),
            (string) $this->formGestion['tipo_gestion'],
            (string) $this->formGestion['recurso_interlocutor'],
            (string) $this->formGestion['descripcion'],
        );

        $this->formGestion = ['tipo_gestion' => '', 'recurso_interlocutor' => '', 'descripcion' => ''];
        $this->terminar();
    }

    /**
     * Renderiza el componente.
     *
     * @return View
     */
    public function render(): View
    {
        return view('intervencion::livewire.herramientas.gestion');
    }
}
