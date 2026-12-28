<?php

namespace Modules\Supervision\Http\Livewire;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\PresentacionPersona;
use App\Services\ResolucionAccesoProtegido;
use Carbon\Exceptions\InvalidFormatException;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Modules\Organizacion\Services\ConfiguracionService;
use Modules\Usuarios\Models\AmpliacionAdscripcion;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\ResolucionRolesService;
use Modules\Usuarios\Services\SolicitudesAprobacion;

/**
 * Pantalla de aprobaciones para el módulo de Supervisión.
 *
 * Bandeja unificada de solicitudes pendientes de acción del supervisor:
 * roles y ampliaciones de adscripción con aprobación previa que el usuario puede resolver (§2.8)
 * y solicitudes de acceso a personas protegidas que el usuario resuelve
 * (RN-18: director del centro o, sin director, su supervisión). La comprobación
 * de quién resuelve está en ResolucionAccesoProtegido, en el servidor.
 *
 * @property string $tabActiva
 * @property string $motivoDenegacion
 * @property-read SupportCollection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama> $solicitudesRol
 * @property string|null $solicitudActiva
 * @property-read Collection<int, AccesoProtegido> $accesosPendientes
 */
#[Layout('layouts.supervision')]
class AprobacionesPage extends Component
{
    /** Pestaña activa: todas | roles | accesos */
    public string $tabActiva = 'todas';

    /** Motivo de denegación al denegar una solicitud */
    public string $motivoDenegacion = '';

    /** Clave de la solicitud que se está denegando («rol-12»). */
    public ?string $solicitudActiva = null;

    /** Solicitud de acceso abierta para resolver. */
    public ?int $accesoActivoId = null;

    /** Acción sobre la solicitud de acceso abierta: aprobar | denegar. */
    public string $accionAcceso = '';

    /** Caducidad del acceso al aprobar (Y-m-d). */
    public string $caducidadAcceso = '';

    /** Motivo al denegar un acceso. */
    public string $motivoAcceso = '';

    /**
     * Indica si el centro tiene colectivos protegidos configurados.
     * Condiciona la visibilidad de la pestaña «Accesos a expedientes».
     */
    #[Computed]
    public function tieneColectivosProtegidos(): bool
    {
        // Quien tiene solicitudes que resolver ve la pestaña aunque no esté configurado
        return (bool) app(ConfiguracionService::class)->get('tiene_colectivos_protegidos', false)
            || $this->accesosPendientes->isNotEmpty();
    }

    /**
     * Solicitudes de acceso a personas protegidas que el usuario resuelve.
     *
     * @return Collection<int, AccesoProtegido>
     */
    #[Computed]
    public function accesosPendientes(): Collection
    {
        $usuario = auth()->user();

        return $usuario instanceof User ? app(ResolucionAccesoProtegido::class)->pendientesPara($usuario) : new Collection;
    }

    /**
     * Abre el formulario para aprobar o denegar una solicitud de acceso.
     *
     * @param string $accion aprobar | denegar
     */
    public function iniciarAcceso(int $accesoId, string $accion): void
    {
        $this->resetErrorBag();
        $this->accesoActivoId = $accesoId;
        $this->accionAcceso = in_array($accion, ['aprobar', 'denegar'], true) ? $accion : '';
        $this->caducidadAcceso = app(ResolucionAccesoProtegido::class)->caducidadPorDefecto()->toDateString();
        $this->motivoAcceso = '';
    }

    /** Cierra el formulario de la solicitud de acceso sin resolverla. */
    public function cancelarAcceso(): void
    {
        $this->reset(['accesoActivoId', 'accionAcceso', 'caducidadAcceso', 'motivoAcceso']);
        $this->resetErrorBag();
    }

    /**
     * Resuelve la solicitud de acceso abierta. Quién puede y las reglas las
     * comprueba ResolucionAccesoProtegido, aunque la petición llegue manipulada.
     */
    public function resolverAcceso(): void
    {
        $acceso = AccesoProtegido::find($this->accesoActivoId);
        $servicio = app(ResolucionAccesoProtegido::class);
        /** @var User $usuario */
        $usuario = auth()->user();

        if ($acceso === null) {
            return;
        }

        try {
            match ($this->accionAcceso) {
                'aprobar' => $servicio->aprobar($acceso, $usuario, $this->caducidadAcceso !== '' ? Carbon::parse($this->caducidadAcceso) : null),
                'denegar' => $servicio->denegar($acceso, $usuario, $this->motivoAcceso),
                default => throw new DomainException('Elige aprobar o denegar.'),
            };
        } catch (AuthorizationException|DomainException|InvalidFormatException $e) {
            $this->addError('accesoActivo', $e->getMessage());

            return;
        }

        $this->cancelarAcceso();
        unset($this->accesosPendientes);
    }

    /** Persona de la solicitud tal como la puede ver el usuario (PresentacionPersona). */
    public function personaDe(AccesoProtegido $acceso): string
    {
        $ciudadano = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($acceso->ciudadano_id);

        return PresentacionPersona::paraListado($ciudadano, auth()->user())['nombre'];
    }

    /**
     * Solicitudes que puede resolver quien mira, con la misma regla que las acciones.
     *
     * @return SupportCollection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama>
     */
    #[Computed]
    public function solicitudesRol(): SupportCollection
    {
        $usuario = auth()->user();

        return $usuario instanceof User ? app(SolicitudesAprobacion::class)->resolublesPor($usuario) : collect();
    }

    /** Qué aprobación falta, para la lista. */
    public function situacionDe(UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama $solicitud): string
    {
        return app(SolicitudesAprobacion::class)->situacion($solicitud);
    }

    /**
     * Da la aprobación que le toca a quien mira (`ResolucionRolesService`).
     *
     * @param string $clave Clave de la solicitud («rol-12», «ampliacion-3»).
     */
    public function aprobarSolicitud(string $clave): void
    {
        try {
            app(ResolucionRolesService::class)->aprobar(app(SolicitudesAprobacion::class)->porClave($clave), auth()->user());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        unset($this->solicitudesRol);
    }

    /**
     * Deniega una solicitud con motivo obligatorio; queda abierta para reformularla.
     *
     * @param string $clave Clave de la solicitud.
     * @param string $motivo Motivo de la denegación (requerido)
     *
     * @throws ValidationException si el motivo es vacío
     */
    public function denegarSolicitud(string $clave, string $motivo): void
    {
        if (trim($motivo) === '') {
            throw ValidationException::withMessages([
                'motivoDenegacion' => 'El motivo es obligatorio para denegar una solicitud.',
            ]);
        }

        try {
            app(ResolucionRolesService::class)->denegar(app(SolicitudesAprobacion::class)->porClave($clave), $motivo, auth()->user());
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        unset($this->solicitudesRol);
        $this->solicitudActiva = null;
        $this->motivoDenegacion = '';
    }

    public function render(): View
    {
        return view('supervision::livewire.aprobaciones-page');
    }
}
