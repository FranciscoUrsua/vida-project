<?php

namespace Modules\Ciudadania\Http\Livewire;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\AccesoExpediente;
use App\Services\ResolucionAccesoProtegido;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Modules\Ciudadania\Services\CabeceraPersona;
use Modules\Ciudadania\Services\CabeceraPersonaDatos;

/**
 * Cabecera de la persona: pantalla común y sencilla que se abre por defecto al seleccionar a una
 * persona, para resolver de un vistazo una consulta rápida y llevar a la ficha, a la Historia
 * Social, a los planes o a dar cita (docs/instrucciones-cli/2026-11-cabecera-persona.md, C1–C8).
 *
 * Autoriza y audita la apertura como la ficha (`AccesoExpediente`, con `pantalla = cabecera`).
 * Restricción de dominio (CLAUDE.md §3, RN-17 y RN-18): una persona de colectivo protegido que la
 * policy no deja ver se muestra enmascarada, sin ningún dato ni botón, con «Solicitar acceso».
 * Cualquier otra denegación es un 403, como en la ficha.
 *
 * @property-read CabeceraPersonaDatos|null $datos
 */
class CabeceraPersonaPage extends Component
{
    /** Persona. */
    #[Locked]
    public int $ciudadanoId;

    /** Persona protegida que el usuario no puede ver: vista enmascarada (C8). */
    #[Locked]
    public bool $protegida = false;

    /** Modal de solicitud de acceso abierto. */
    public bool $modalSolicitud = false;

    /** Justificación de la solicitud de acceso. */
    public string $justificacion = '';

    /** Solicitud enviada en esta visita. */
    public bool $solicitudEnviada = false;

    /**
     * Autoriza y audita la apertura.
     *
     * @param int $ciudadano Id de la persona (parámetro de ruta).
     *
     * @return void
     *
     * @throws AuthorizationException
     */
    public function mount(int $ciudadano): void
    {
        $usuario = $this->usuario();
        $acceso = app(AccesoExpediente::class);
        $this->ciudadanoId = $ciudadano;

        // Los mismos roles que la ficha; se comprueba aquí para que el intento quede auditado
        if (! $usuario->hasAnyRole(['intervencion', 'tramitacion', 'consulta_basica', 'supervision'])
            && ! $usuario->can('ciudadano.leer_por_encargo')) {
            $acceso->denegarCiudadano($usuario, $ciudadano);
        }

        try {
            $acceso->ciudadano($usuario, $ciudadano, registrar: true, contexto: ['pantalla' => 'cabecera']);
        } catch (AuthorizationException $e) {
            // La denegación ya quedó auditada; a un protegido se le enmascara (RN-18)
            $persona = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($ciudadano);
            if ($persona === null || ! $persona->colectivo_extra_protegido) {
                throw $e;
            }
            $this->protegida = true;
        }
    }

    /**
     * Datos de la cabecera; null en la vista enmascarada.
     *
     * @return CabeceraPersonaDatos|null
     */
    #[Computed]
    public function datos(): ?CabeceraPersonaDatos
    {
        if ($this->protegida) {
            return null;
        }

        // Autoriza en cada petición sin anotar otra lectura (la apertura ya se auditó)
        $persona = app(AccesoExpediente::class)->ciudadano($this->usuario(), $this->ciudadanoId, registrar: false);

        return app(CabeceraPersona::class)->para($persona, $this->usuario());
    }

    /**
     * Abre el modal de solicitud de acceso (solo en la vista enmascarada).
     *
     * @return void
     */
    public function abrirModalSolicitud(): void
    {
        if (! $this->protegida) {
            return;
        }

        $this->justificacion = '';
        $this->resetErrorBag();
        $this->modalSolicitud = true;
    }

    /**
     * Cierra el modal sin enviar.
     *
     * @return void
     */
    public function cerrarModalSolicitud(): void
    {
        $this->modalSolicitud = false;
    }

    /**
     * Envía la solicitud de acceso a la persona protegida (RN-18).
     *
     * @return void
     */
    public function solicitarAcceso(): void
    {
        if (! $this->protegida) {
            return;
        }

        try {
            app(ResolucionAccesoProtegido::class)->solicitar($this->usuario(), $this->ciudadanoId, $this->justificacion);
        } catch (DomainException $e) {
            $this->addError('justificacion', $e->getMessage());

            return;
        }

        $this->modalSolicitud = false;
        $this->solicitudEnviada = true;
    }

    /**
     * Pinta la cabecera dentro de la superficie del usuario (R4).
     *
     * @return View
     */
    public function render(): View
    {
        return view('ciudadania::livewire.cabecera-persona-page')
            ->layout(Auth::user()?->layoutOperativo() ?? 'layouts.operativo');
    }

    /**
     * Usuario autenticado.
     *
     * @return User
     */
    private function usuario(): User
    {
        /** @var User */
        return Auth::user();
    }
}
