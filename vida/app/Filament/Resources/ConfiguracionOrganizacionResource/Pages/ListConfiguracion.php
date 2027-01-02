<?php

namespace App\Filament\Resources\ConfiguracionOrganizacionResource\Pages;

use App\Filament\Resources\ConfiguracionOrganizacionResource;
use App\Filament\Resources\Pages\ListRecords;
use App\Models\User;
use App\Services\Analitica\ConfiguracionReconciliacionAnalitica;
use App\Services\Auth\PoliticaContrasenas;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Facades\Gate;
use Modules\Organizacion\Services\ConfiguracionService;

class ListConfiguracion extends ListRecords
{
    protected static string $resource = ConfiguracionOrganizacionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),

            Actions\Action::make('politica_contrasenas')
                ->label('Política de contraseñas')
                ->icon('heroicon-o-key')
                ->visible(fn (): bool => Gate::allows('gestionarPoliticaContrasenas'))
                ->modalDescription(fn (PoliticaContrasenas $politica): string => "Política vigente: {$politica->descripcion()}. Los cambios se aplican a las contraseñas que se establezcan a partir de ahora; nadie tiene que cambiar la que ya usa.")
                ->form([
                    TextInput::make('longitud_minima')
                        ->label('Longitud mínima')
                        ->integer()
                        ->required()
                        ->minValue(PoliticaContrasenas::LONGITUD_SUELO)
                        ->maxValue(PoliticaContrasenas::LONGITUD_TECHO)
                        ->helperText('Entre '.PoliticaContrasenas::LONGITUD_SUELO.' y '.PoliticaContrasenas::LONGITUD_TECHO.' caracteres.'),
                    Toggle::make('letras')->label('Exigir letras')->live(),
                    Toggle::make('mayusculas_minusculas')
                        ->label('Exigir mayúsculas y minúsculas')
                        ->disabled(fn (Get $get): bool => ! $get('letras'))
                        ->dehydrateStateUsing(fn (?bool $state, Get $get): bool => $state === true && $get('letras') === true)
                        ->dehydrated(),
                    Toggle::make('numeros')->label('Exigir números'),
                    Toggle::make('simbolos')->label('Exigir símbolos'),
                ])
                ->fillForm(fn (PoliticaContrasenas $politica): array => $politica->parametros())
                ->action(function (array $data, PoliticaContrasenas $politica): void {
                    /** @var User $actor */
                    $actor = auth()->user();
                    $politica->guardar($actor, $data);
                    Notification::make()->success()->title('Política de contraseñas guardada')->send();
                }),

            Actions\Action::make('limite_preparacion_analitica')
                ->label('Preparación analítica')
                ->icon('heroicon-o-clock')
                ->visible(fn (): bool => Gate::allows('gestionarReconciliacionAnalitica'))
                ->modalDescription('Una preparación que supere este plazo se devuelve a pendiente y se reencola una vez.')
                ->form([
                    TextInput::make('minutos')
                        ->label('Duración máxima (minutos)')
                        ->integer()
                        ->required()
                        ->minValue(fn (): int => app(ConfiguracionReconciliacionAnalitica::class)->minimoMinutos())
                        ->helperText(fn (): string => 'Debe superar el plazo de reserva de la cola (mínimo '.app(ConfiguracionReconciliacionAnalitica::class)->minimoMinutos().' minutos).'),
                ])
                ->fillForm(fn (ConfiguracionReconciliacionAnalitica $configuracion): array => [
                    'minutos' => $configuracion->minutos(),
                ])
                ->action(function (array $data, ConfiguracionReconciliacionAnalitica $configuracion): void {
                    /** @var User $actor */
                    $actor = auth()->user();
                    $configuracion->guardar($actor, (int) $data['minutos']);
                    Notification::make()->success()->title('Límite de preparación analítica guardado')->send();
                }),

            Actions\Action::make('identidad_visual')
                ->label('Identidad visual')
                ->icon('heroicon-o-photo')
                ->form([
                    FileUpload::make('logo_path')
                        ->label('Logotipo de la organización')
                        ->disk('public')
                        ->directory('branding')
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/svg+xml', 'image/webp'])
                        ->helperText('Logo único para toda la organización: se muestra en la barra lateral y en la cabecera de los informes PDF generados. Si no se sube ninguno, en la barra lateral se muestra el nombre de la aplicación o "VIDA360"; en los informes no aparece logo. Dimensiones recomendadas: 200×60 px.'),

                    TextInput::make('nombre_aplicacion')
                        ->label('Nombre de la aplicación')
                        ->maxLength(60)
                        ->placeholder('VIDA360')
                        ->helperText('Se muestra si no hay logotipo. Si se deja vacío, se muestra "VIDA360".'),
                ])
                ->fillForm(fn (): array => [
                    'nombre_aplicacion' => app(ConfiguracionService::class)->get('nombre_aplicacion', ''),
                ])
                ->action(function (array $data): void {
                    $svc = app(ConfiguracionService::class);

                    if (! empty($data['logo_path'])) {
                        $svc->set('logo_path', $data['logo_path']);
                    }

                    $svc->set('nombre_aplicacion', $data['nombre_aplicacion'] ?? '');
                }),
        ];
    }
}
