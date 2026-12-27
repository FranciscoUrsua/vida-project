<?php

namespace App\Filament\Widgets;

use App\Models\User;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Usuarios\Contracts\SolicitudAprobable;
use Modules\Usuarios\Services\ResolucionRolesService;
use Modules\Usuarios\Services\SolicitudesAprobacion;

/**
 * Roles y ampliaciones de adscripción pendientes de aprobación en el escritorio del backoffice.
 *
 * Cada uno ve las que puede resolver y las que ha pedido él, con el estado del trámite (§2.8).
 * Aprobar o denegar lo decide `SolicitudAprobablePolicy`, y el servicio lo vuelve a comprobar.
 */
class RolesPendientesWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 2;

    protected static ?string $heading = 'Roles pendientes de aprobación';

    /** Lo ven quienes gestionan usuarios. */
    public static function canView(): bool
    {
        return auth()->user()?->can('usuario.editar') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(fn (): array => $this->filas())
            ->columns([
                Tables\Columns\TextColumn::make('usuario')->label('Usuario'),
                Tables\Columns\TextColumn::make('solicitud')->label('Solicitud')->badge(),
                Tables\Columns\TextColumn::make('situacion')->label('Estado')->wrap(),
                Tables\Columns\TextColumn::make('solicitado')->label('Solicitado')->since(),
            ])
            ->actions([
                Action::make('aprobar')
                    ->label('Aprobar')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (array $record): bool => $record['resoluble'])
                    ->action(fn (array $record) => $this->resolver(fn (ResolucionRolesService $servicio, SolicitudAprobable $solicitud, User $actor): string => $servicio->aprobar($solicitud, $actor) ? 'Solicitud aprobada' : 'Aprobación registrada: faltan otras', $record['clave'])),
                Action::make('denegar')
                    ->label('Denegar')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->form([Textarea::make('motivo')->label('Motivo')->required()->maxLength(1000)])
                    ->visible(fn (array $record): bool => $record['resoluble'])
                    ->action(fn (array $record, array $data) => $this->resolver(function (ResolucionRolesService $servicio, SolicitudAprobable $solicitud, User $actor) use ($data): string {
                        $servicio->denegar($solicitud, (string) $data['motivo'], $actor);

                        return 'Solicitud denegada';
                    }, $record['clave'])),
            ])
            ->emptyStateHeading('No hay solicitudes pendientes')
            ->emptyStateDescription('Aquí salen las que puedes resolver y las que has pedido tú.');
    }

    /** @return array<string, array{clave: string, usuario: string, solicitud: string, situacion: string, solicitado: mixed, resoluble: bool}> */
    private function filas(): array
    {
        $servicio = app(SolicitudesAprobacion::class);

        return $servicio->abiertas()
            ->filter(fn (SolicitudAprobable $s) => Gate::allows('verTramite', $s) && ! $s->destinatario()?->is(auth()->user()))
            ->mapWithKeys(fn (SolicitudAprobable $s) => [$s->clave() => [
                'clave' => $s->clave(),
                'usuario' => $s->destinatario()->email ?? '—',
                'solicitud' => $s->descripcion(),
                'situacion' => $servicio->situacion($s),
                'solicitado' => $s->getAttribute('created_at'),
                'resoluble' => Gate::allows('resolver', $s),
            ]])->all();
    }

    /** @param callable(ResolucionRolesService, SolicitudAprobable, User): string $accion */
    private function resolver(callable $accion, string $clave): void
    {
        /** @var User $actor */
        $actor = auth()->user();

        try {
            $exito = $accion(app(ResolucionRolesService::class), app(SolicitudesAprobacion::class)->porClave($clave), $actor);
            Notification::make()->success()->title($exito)->send();
        } catch (AuthorizationException|DomainException $e) {
            Notification::make()->danger()->title('No se ha resuelto')->body($e->getMessage())->send();
        }
    }
}
