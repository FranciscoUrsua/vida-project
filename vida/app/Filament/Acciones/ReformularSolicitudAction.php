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
use Illuminate\Support\Facades\Gate;
use Modules\Usuarios\Contracts\SolicitudAprobable;
use Modules\Usuarios\Models\AmpliacionAdscripcion;
use Modules\Usuarios\Models\AmpliacionOrganigrama;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\RequisitosAprobacion;
use Modules\Usuarios\Services\SolicitudesAprobacion;

/**
 * Reformula una solicitud denegada o cuyo ámbito ha cambiado, o retira una ampliación de
 * adscripción pendiente (DS-2026-12-27-01 y 04). Un rol pendiente se retira desmarcándolo.
 */
final class ReformularSolicitudAction
{
    public static function make(): Action
    {
        return Action::make('reformularSolicitud')
            ->label('Reformular o retirar solicitud')
            ->icon('heroicon-o-arrow-path')
            ->color('gray')
            ->modalDescription('La revisión nueva abarca todas las adscripciones vigentes del usuario y necesita otra vez todas las aprobaciones. Para dejar fuera un centro, cierra antes su adscripción.')
            ->visible(fn (User $record): bool => self::gestionables($record)->isNotEmpty())
            ->form(fn (User $record): array => [
                Select::make('solicitud_id')
                    ->label('Solicitud')
                    ->options(self::gestionables($record)->mapWithKeys(fn (UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama $s) => [$s->clave() => ucfirst($s->descripcion())]))
                    ->default(self::gestionables($record)->first()?->clave())
                    ->live()
                    ->required(),
                Radio::make('operacion')
                    ->label('Qué quieres hacer')
                    ->options(fn (Get $get): array => str_starts_with((string) $get('solicitud_id'), 'ampliacion-')
                        ? ['reformular' => 'Reformular', 'retirar' => 'Retirar']
                        : ['reformular' => 'Reformular'])
                    ->default('reformular')
                    ->live()
                    ->required(),
                CampoUoOrigen::make()->visible(fn (Get $get): bool => $get('operacion') === 'reformular' && CampoUoOrigen::hayQueElegir()),
                Textarea::make('motivo')
                    ->label('Qué cambia o por qué se vuelve a pedir')
                    ->visible(fn (Get $get): bool => $get('operacion') === 'reformular')
                    ->required(fn (Get $get): bool => $get('operacion') === 'reformular')
                    ->maxLength(1000),
            ])
            ->action(fn (User $record, array $data) => self::ejecutar($record, $data));
    }

    /**
     * Las que hay que reformular y las ampliaciones pendientes, que se pueden retirar siempre.
     *
     * @return Collection<int, UsuarioRol|AmpliacionAdscripcion|AmpliacionOrganigrama>
     */
    private static function gestionables(User $usuario): Collection
    {
        return app(SolicitudesAprobacion::class)->abiertas($usuario)
            ->filter(fn (SolicitudAprobable $s) => Gate::allows('reformular', $s)
                && ($s instanceof AmpliacionAdscripcion || app(RequisitosAprobacion::class)->hayQueReformular($s)))
            ->values();
    }

    /** @param array{solicitud_id: string, operacion: string, motivo?: string|null, uo_origen_id?: int|string|null} $data */
    private static function ejecutar(User $usuario, array $data): void
    {
        /** @var User $actor */
        $actor = auth()->user();
        $servicio = app(SolicitudesAprobacion::class);
        $solicitud = $servicio->porClave($data['solicitud_id']);
        abort_unless($solicitud->usuario_id === $usuario->id, 404);

        try {
            if ($data['operacion'] === 'retirar' && $solicitud instanceof AmpliacionAdscripcion) {
                $servicio->retirar($solicitud, $actor);
                Notification::make()->success()->title('Solicitud retirada')->send();

                return;
            }

            $servicio->reformular($solicitud, $actor, (string) ($data['motivo'] ?? ''), CampoUoOrigen::valor($data));
            Notification::make()->success()->title('Solicitud reformulada')->send();
        } catch (AuthorizationException|DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }
}
