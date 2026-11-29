<?php

namespace App\Filament\Acciones;

use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\Intervencion\Services\Asignacion\SalidaCentroService;
use Modules\Usuarios\Models\Profesional;

/**
 * Acciones «Reactivar» del backoffice (L9): deshacen una desactivación (RN-20). Las ve quien
 * puede reactivar según SalidaCentroService (L9 bis). No restauran adscripciones ni roles:
 * la confirmación recuerda que hay que adscribirlo de nuevo.
 */
final class ReactivarAction
{
    /** Recordatorio de la confirmación: la reactivación no devuelve las adscripciones. */
    public const AVISO = 'Podrá volver a iniciar sesión, pero no recupera sus adscripciones ni sus horarios: '
        .'hay que adscribirlo de nuevo a su unidad o centro para que trabaje en VIDA.';

    /**
     * Acción de reactivar un usuario.
     *
     * @return Action
     */
    public static function usuario(): Action
    {
        return Action::make('reactivar')
            ->label('Reactivar')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Reactivar usuario')
            ->modalDescription(self::AVISO)
            ->visible(fn (User $record): bool => auth()->user() !== null
                && app(SalidaCentroService::class)->puedeReactivar(auth()->user(), $record))
            ->action(fn (User $record) => self::ejecutar(
                fn () => app(SalidaCentroService::class)->reactivarUsuario($record, auth()->user()),
                'Usuario reactivado',
            ));
    }

    /**
     * Acción de reactivar un profesional (y su cuenta, si la tiene).
     *
     * @return Action
     */
    public static function profesional(): Action
    {
        return Action::make('reactivar')
            ->label('Reactivar')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Reactivar profesional')
            ->modalDescription(self::AVISO)
            ->visible(fn (Profesional $record): bool => auth()->user() !== null
                && app(SalidaCentroService::class)->puedeReactivarProfesional(auth()->user(), $record))
            ->action(fn (Profesional $record) => self::ejecutar(
                fn () => app(SalidaCentroService::class)->reactivarProfesional($record, auth()->user()),
                'Profesional reactivado',
            ));
    }

    /**
     * Ejecuta la reactivación y notifica el resultado o el motivo del rechazo.
     *
     * @param callable(): mixed $reactivar
     * @param string $exito Título de la notificación de éxito.
     *
     * @return void
     */
    private static function ejecutar(callable $reactivar, string $exito): void
    {
        try {
            $reactivar();
            Notification::make()->success()->title($exito)->body('Recuerda adscribirlo de nuevo.')->send();
        } catch (AuthorizationException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
