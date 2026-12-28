<?php

namespace App\Filament\Resources\UsuarioResource\Pages;

use App\Filament\Acciones\CampoUoOrigen;
use App\Filament\Acciones\DesactivarAction;
use App\Filament\Acciones\ReactivarAction;
use App\Filament\Acciones\ReformularSolicitudAction;
use App\Filament\Acciones\ResolverRolAction;
use App\Filament\Concerns\AvisaDireccionDelCentro;
use App\Filament\Resources\UsuarioResource;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\Auth\AvisoContrasenaCambiada;
use DomainException;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Modules\Intervencion\Services\Asignacion\SalidaCentroBloqueada;
use Modules\Intervencion\Services\Asignacion\SalidaCentroService;
use Modules\Usuarios\Services\AmpliacionAdscripcionService;
use Modules\Usuarios\Services\AsignacionRolesService;
use Modules\Usuarios\Services\RolesSugeridosService;
use Spatie\Permission\Models\Role;

/**
 * Los cambios de roles pasan por AsignacionRolesService (historial y
 * supervisión). Si el cargo del profesional ha cambiado desde la última
 * revisión de roles, el formulario muestra un aviso que desaparece al editar
 * los roles o al descartarlo.
 *
 * Cerrar desde el formulario la adscripción a la UO de un centro exige RN-21: se
 * comprueba antes de guardar nada, y el modelo UsuarioUo lo vuelve a exigir. Lo mismo
 * al quitar el rol intervención a quien es referencia de algún caso (RN-03 bis).
 */
class EditUsuario extends EditRecord
{
    // R3: botón «Avisar a la dirección del centro» de una desactivación bloqueada
    use AvisaDireccionDelCentro;

    protected static string $resource = UsuarioResource::class;

    /**
     * Roles marcados en el formulario, pendientes de sincronizar tras guardar.
     *
     * @var list<int>
     */
    protected array $rolesMarcados = [];

    private bool $contrasenaAsignada = false;

    private bool $hayAmpliaciones = false;

    /** Un cambio de adscripciones y una aprobación de rol a la vez no se cruzan: bloquean al usuario. */
    protected ?bool $hasDatabaseTransactions = true;

    /**
     * Acciones de cabecera: descartar el aviso de cambio de cargo, desactivar (RN-20), reactivar (L9)
     * y resolver sus solicitudes de rol pendientes.
     *
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('descartarAvisoCargo')
                ->label('Descartar aviso de cargo')
                ->icon('heroicon-o-check')
                ->color('gray')
                ->visible(fn (): bool => app(RolesSugeridosService::class)->avisoCambioCargo($this->usuario()) !== null)
                ->action(fn () => app(RolesSugeridosService::class)->marcarRevisado($this->usuario())),
            DesactivarAction::usuario(),
            ReactivarAction::usuario(),
            ResolverRolAction::make(),
            ReformularSolicitudAction::make(),
        ];
    }

    /**
     * Carga en el selector los roles efectivos y los pendientes de aprobación.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['roles'] = app(AsignacionRolesService::class)->rolesSeleccionados($this->usuario());

        return $data;
    }

    /**
     * Separa los roles del resto de datos: no son un atributo de User.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->rolesMarcados = array_map('intval', $data['roles'] ?? []);
        unset($data['roles'], $data['uo_origen_id']);

        // B2: la contraseña asignada se cambia en el siguiente acceso (nadie edita aquí su propio
        // usuario: UsuarioResource::canEdit)
        if (filled($data['password'] ?? null)) {
            $data['debe_cambiar_contrasena'] = true;
            $this->contrasenaAsignada = true;
        }

        return $data;
    }

    /**
     * Antes de guardar, rechaza la retirada del rol intervención a quien es referencia
     * de algún caso (RN-03 bis) y el cierre de una adscripción a un centro con casos o
     * citas pendientes (RN-21), para no guardar el resto del formulario a medias.
     */
    protected function beforeSave(): void
    {
        // RN-03 bis: quitar intervención a quien es referencia de algún caso, igual que el
        // cierre de adscripción, se rechaza antes de guardar nada
        $intervencion = Role::findByName('intervencion');
        $loTiene = in_array($intervencion->id, app(AsignacionRolesService::class)->rolesSeleccionados($this->usuario()), true);

        if ($loTiene && ! in_array($intervencion->id, $this->rolesMarcados, true)) {
            try {
                app(SalidaCentroService::class)->exigirRetiradaIntervencion($this->usuario());
            } catch (SalidaCentroBloqueada $e) {
                DesactivarAction::notificarBloqueo($e);
                $this->halt();
            }
        }

        $estado = $this->form->getRawState()['adscripciones'] ?? [];

        foreach ($estado as $clave => $fila) {
            // Las filas existentes del repeater llegan como «record-{id}»
            if (! str_starts_with((string) $clave, 'record-')) {
                continue;
            }

            $adscripcion = UsuarioUo::find((int) substr((string) $clave, 7));

            if ($adscripcion === null || $adscripcion->usuario_id !== $this->usuario()->id) {
                continue;
            }

            $adscripcion->fecha_fin = $fila['fecha_fin'] ?? null;
            $adscripcion->unidad_organizativa_id = (int) ($fila['unidad_organizativa_id'] ?? $adscripcion->unidad_organizativa_id);

            try {
                if ($adscripcion->isDirty()) {
                    app(AmpliacionAdscripcionService::class)->exigirAutorizada($adscripcion);
                }
            } catch (DomainException) {
                Notification::make()->danger()
                    ->title('Esta adscripción no se puede ampliar')
                    ->body('El usuario tiene un rol con aprobación previa. Para llevarlo a otra unidad o alargar la fecha de fin, añade una adscripción nueva: quedará pendiente de aprobación.')
                    ->send();
                $this->halt();
            }

            if (! $adscripcion->seCierra()) {
                continue;
            }

            try {
                app(SalidaCentroService::class)->exigirSalidaLibre($adscripcion);
            } catch (SalidaCentroBloqueada $e) {
                DesactivarAction::notificarBloqueo($e);
                $this->halt();
            }
        }
    }

    /**
     * Sincroniza los roles y, si han cambiado, da por revisado el cargo actual. Si se asignó una
     * contraseña, avisa al usuario (P9d del cierre de la 1.0).
     */
    protected function afterSave(): void
    {
        /** @var User|null $autor */
        $autor = auth()->user();

        $cambiado = app(AsignacionRolesService::class)->sincronizar($this->usuario(), $this->rolesMarcados, $autor, $this->uoOrigen());

        if ($cambiado) {
            app(RolesSugeridosService::class)->marcarRevisado($this->usuario());
        }

        if ($this->hayAmpliaciones) {
            Notification::make()->warning()
                ->title('Adscripción pendiente de aprobación')
                ->body('El usuario tiene un rol con aprobación previa: la adscripción nueva no será efectiva hasta que se apruebe. Lo demás ya está guardado.')
                ->persistent()
                ->send();
            $this->hayAmpliaciones = false;
            $this->fillForm();
        }

        if ($this->contrasenaAsignada) {
            app(AvisoContrasenaCambiada::class)->avisar($this->usuario());
            $this->contrasenaAsignada = false;
        }
    }

    /**
     * Datos de una adscripción nueva si se puede crear ya; null si amplía un rol con aprobación
     * previa, y entonces queda solicitada (DS-2026-12-27-02).
     *
     * @param array<string, mixed> $datos
     *
     * @return array<string, mixed>|null
     */
    public function adscripcionOSolicitud(array $datos): ?array
    {
        /** @var User $autor */
        $autor = auth()->user();
        $resultado = app(AmpliacionAdscripcionService::class)->crearOSolicitar($this->usuario(), $datos, $autor, $this->uoOrigen());
        $this->hayAmpliaciones = $this->hayAmpliaciones || $resultado->solicitud !== null;

        return $resultado->datos;
    }

    private function uoOrigen(): ?int
    {
        return CampoUoOrigen::valor($this->data ?? []);
    }

    /**
     * Usuario en edición con su tipo concreto.
     */
    private function usuario(): User
    {
        /** @var User $usuario */
        $usuario = $this->getRecord();

        return $usuario;
    }
}
