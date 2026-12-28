<?php

namespace App\Filament\Acciones;

use App\Models\User;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Modules\Usuarios\Models\AmpliacionAdscripcion;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\ResolucionRolesService;
use Modules\Usuarios\Services\SolicitudesAprobacion;

/**
 * Acción «Resolver solicitud de rol» del backoffice (fase 4 de low hanging fruit): aprueba o
 * deniega desde la fila y la ficha del usuario las solicitudes de rol pendientes de
 * aprobación, con ResolucionRolesService, igual que el escritorio de Supervisión.
 *
 * Solo aparece si el usuario tiene alguna solicitud que el actor puede resolver según las
 * reglas de §2.8 (SolicitudAprobablePolicy::resolver). También las ampliaciones de adscripción.
 * El servicio lo vuelve a comprobar al resolver.
 */
final class ResolverRolAction
{
    public static function make(): Action
    {
        return Action::make('resolverRol')
            ->label('Resolver solicitud')
            ->icon('heroicon-o-shield-check')
            ->color('warning')
            ->modalHeading('Resolver solicitud de rol o adscripción')
            ->modalSubmitActionLabel('Resolver')
            ->visible(fn (User $record): bool => self::resolubles($record)->isNotEmpty())
            ->form(fn (User $record): array => [
                Select::make('solicitud_id')
                    ->label('Solicitud')
                    ->options(self::resolubles($record)->mapWithKeys(fn (UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama $s) => [
                        $s->clave() => ucfirst($s->descripcion()).' · solicitada el '.$s->created_at->format('d/m/Y'),
                    ]))
                    ->default(self::resolubles($record)->first()?->clave())
                    ->required(),
                Radio::make('decision')
                    ->label('Decisión')
                    ->options(['aprobar' => 'Aprobar', 'denegar' => 'Denegar'])
                    ->required()
                    ->live(),
                Textarea::make('motivo')
                    ->label('Motivo de la denegación')
                    ->visible(fn (Get $get): bool => $get('decision') === 'denegar')
                    ->required(fn (Get $get): bool => $get('decision') === 'denegar')
                    ->maxLength(1000),
            ])
            ->action(fn (User $record, array $data) => self::resolver($record, $data));
    }

    /**
     * Solicitudes pendientes del usuario que el actor puede resolver.
     *
     * @return Collection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama>
     */
    public static function resolubles(User $usuario): Collection
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return collect();
        }

        return app(SolicitudesAprobacion::class)->resolublesPor($actor, $usuario);
    }

    /**
     * Aprueba o deniega la solicitud elegida y notifica el resultado o el motivo del rechazo.
     *
     * @param array{solicitud_id: string, decision: string, motivo?: string|null} $data
     */
    private static function resolver(User $usuario, array $data): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        $solicitud = app(SolicitudesAprobacion::class)->porClave($data['solicitud_id']);
        abort_unless($solicitud->usuario_id === $usuario->id, 404);
        $servicio = app(ResolucionRolesService::class);

        try {
            if ($data['decision'] === 'denegar') {
                $servicio->denegar($solicitud, (string) ($data['motivo'] ?? ''), $actor);
                Notification::make()->success()->title('Solicitud denegada')->send();

                return;
            }

            $activada = $servicio->aprobar($solicitud, $actor);
            Notification::make()->success()->title($activada ? 'Solicitud aprobada' : 'Aprobación registrada: faltan otras')->send();
        } catch (AuthorizationException|DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
