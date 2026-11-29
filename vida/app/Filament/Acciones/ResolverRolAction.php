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
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\ResolucionRolesService;

/**
 * Acción «Resolver solicitud de rol» del backoffice (fase 4 de low hanging fruit): aprueba o
 * deniega desde la fila y la ficha del usuario las solicitudes de rol pendientes de
 * aprobación, con ResolucionRolesService, igual que el escritorio de Supervisión.
 *
 * Solo aparece si el usuario tiene alguna solicitud que el actor puede resolver según las
 * reglas de siempre (ResolucionRolesService::puedeResolver): la supervisión con la UO del
 * usuario en su ámbito o, si no hay ninguna competente, `adm_sistema`, nunca sobre una
 * asignación hecha por él ni sobre las propias. El servicio lo vuelve a comprobar al resolver.
 */
final class ResolverRolAction
{
    /**
     * Acción sobre un usuario con solicitudes de rol pendientes.
     *
     * @return Action
     */
    public static function make(): Action
    {
        return Action::make('resolverRol')
            ->label('Resolver solicitud de rol')
            ->icon('heroicon-o-shield-check')
            ->color('warning')
            ->modalHeading('Resolver solicitud de rol')
            ->modalSubmitActionLabel('Resolver')
            ->visible(fn (User $record): bool => self::resolubles($record)->isNotEmpty())
            ->form(fn (User $record): array => [
                Select::make('solicitud_id')
                    ->label('Solicitud')
                    ->options(self::resolubles($record)->mapWithKeys(fn (UsuarioRol $s) => [
                        $s->id => ($s->rol->name ?? '—').' · solicitada el '.$s->created_at->format('d/m/Y'),
                    ]))
                    ->default(self::resolubles($record)->first()?->id)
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
     * @param User $usuario
     *
     * @return Collection<int, UsuarioRol>
     */
    public static function resolubles(User $usuario): Collection
    {
        $actor = auth()->user();

        if (! $actor instanceof User) {
            return collect();
        }

        $servicio = app(ResolucionRolesService::class);

        return UsuarioRol::pendientes()
            ->where('usuario_id', $usuario->id)
            ->with(['usuario', 'rol'])
            ->orderBy('created_at')
            ->get()
            ->filter(fn (UsuarioRol $solicitud) => $servicio->puedeResolver($actor, $solicitud))
            ->values();
    }

    /**
     * Aprueba o deniega la solicitud elegida y notifica el resultado o el motivo del rechazo.
     *
     * @param User $usuario
     * @param array{solicitud_id: int|string, decision: string, motivo?: string|null} $data
     *
     * @return void
     */
    private static function resolver(User $usuario, array $data): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        $solicitud = UsuarioRol::where('usuario_id', $usuario->id)->findOrFail((int) $data['solicitud_id']);
        $servicio = app(ResolucionRolesService::class);

        try {
            if ($data['decision'] === 'denegar') {
                $servicio->denegar($solicitud, (string) ($data['motivo'] ?? ''), $actor);
                Notification::make()->success()->title('Solicitud denegada')->send();

                return;
            }

            $servicio->aprobar($solicitud, $actor);
            Notification::make()->success()->title('Solicitud aprobada')->send();
        } catch (AuthorizationException|DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
