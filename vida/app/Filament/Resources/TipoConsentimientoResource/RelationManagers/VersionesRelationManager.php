<?php

namespace App\Filament\Resources\TipoConsentimientoResource\RelationManagers;

use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Consentimientos\Enums\EstadoVersion;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Consentimientos\Services\HojaConsentimientoPdf;

/**
 * Versiones del texto de un tipo (RN-02, RN-18): borrador → publicada → retirada. Todo pasa por
 * CatalogoConsentimientosService; el texto y los apartados solo se editan en borrador, y «validada»
 * se decide al publicar (por defecto, no).
 */
class VersionesRelationManager extends RelationManager
{
    protected static string $relationship = 'versiones';

    protected static ?string $title = 'Versiones del texto';

    public const AYUDA_TEXTO = 'Datos que se rellenan al generar: {{titular_nombre}}, {{otorgante_nombre}}, {{propietario}}, {{fecha}}, {{municipio}}, {{entidad}}.';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('numero')->label('Versión'),
                Tables\Columns\TextColumn::make('estado')->label('Estado')->badge()
                    ->formatStateUsing(fn (EstadoVersion $state) => $state->etiqueta())
                    ->color(fn (EstadoVersion $state) => match ($state) {
                        EstadoVersion::Publicada => 'success',
                        EstadoVersion::Borrador => 'warning',
                        EstadoVersion::Retirada => 'gray',
                    }),
                Tables\Columns\TextColumn::make('validada')->label('Texto')->badge()
                    ->state(fn (VersionConsentimiento $record): ?string => $record->esBorrador() ? null : ($record->validada ? 'Validado' : 'Borrador'))
                    ->color(fn (?string $state): string => $state === 'Validado' ? 'success' : 'warning'),
                Tables\Columns\IconColumn::make('exige_renovar')->label('Exige renovar')->boolean(),
                Tables\Columns\TextColumn::make('publicada_at')->label('Publicada')->dateTime('d/m/Y H:i')->placeholder('—'),
            ])
            ->defaultSort('numero', 'desc')
            ->headerActions([$this->nuevoBorrador()])
            ->recordActions([
                $this->editar(),
                $this->previsualizar(),
                $this->publicar(),
                $this->borrar(),
            ]);
    }

    private function tipo(): TipoConsentimiento
    {
        /** @var TipoConsentimiento $tipo */
        $tipo = $this->getOwnerRecord();

        return $tipo;
    }

    private function gestiona(): bool
    {
        return auth()->user()?->can('update', $this->tipo()) ?? false;
    }

    private function nuevoBorrador(): Action
    {
        return Action::make('nuevoBorrador')
            ->label('Nuevo borrador')
            ->icon('heroicon-o-plus')
            ->visible(fn (): bool => $this->gestiona())
            ->schema([
                Toggle::make('copiar')
                    ->label('Copiar el texto y los apartados de la versión publicada')
                    ->default(true)
                    ->visible(fn (): bool => $this->tipo()->versionPublicada !== null),
            ])
            ->action(function (array $data): void {
                $this->conAviso(fn () => app(CatalogoConsentimientosService::class)->crearBorrador(
                    $this->tipo(),
                    auth()->user(),
                    ($data['copiar'] ?? false) ? $this->tipo()->versionPublicada : null,
                ), 'Borrador creado');
            });
    }

    private function editar(): Action
    {
        return Action::make('editar')
            ->label('Editar')
            ->icon('heroicon-o-pencil-square')
            ->visible(fn (VersionConsentimiento $record): bool => $record->esBorrador() && $this->gestiona())
            ->fillForm(fn (VersionConsentimiento $record): array => [
                'texto' => $record->texto,
                'apartados' => $record->apartados->map(fn ($a) => ['codigo' => $a->codigo, 'texto' => $a->texto])->all(),
            ])
            ->schema([
                Textarea::make('texto')->label('Texto')->rows(12)->required()->helperText(self::AYUDA_TEXTO),
                Repeater::make('apartados')
                    ->label('Apartados (opcional)')
                    ->helperText('Cada uno lleva su casilla «Sí, otorgo» / «No otorgo». Sin apartados, el documento lleva una sola.')
                    ->addActionLabel('Añadir apartado')
                    ->reorderableWithDragAndDrop()
                    ->defaultItems(0)
                    ->columns(3)
                    ->schema([
                        TextInput::make('codigo')->label('Código')->required()->maxLength(60)->regex('/^[a-z][a-z0-9_]*$/')->distinct(),
                        Textarea::make('texto')->label('Texto de la casilla')->required()->rows(2)->columnSpan(2),
                    ]),
            ])
            ->action(function (VersionConsentimiento $record, array $data): void {
                $this->conAviso(fn () => app(CatalogoConsentimientosService::class)->guardarBorrador(
                    $record,
                    (string) $data['texto'],
                    array_values(array_map(fn (array $a) => ['codigo' => (string) $a['codigo'], 'texto' => (string) $a['texto']], $data['apartados'] ?? [])),
                ), 'Borrador guardado');
            });
    }

    /** Hoja de muestra: con la marca BORRADOR si la versión no está validada (siempre en un borrador). */
    private function previsualizar(): Action
    {
        return Action::make('previsualizar')
            ->label('Previsualizar')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->visible(fn (): bool => $this->gestiona())
            ->action(function (VersionConsentimiento $record) {
                $pdf = app(HojaConsentimientoPdf::class)->muestra($record);

                return response()->streamDownload(fn () => print ($pdf), "consentimiento-{$this->tipo()->codigo}-v{$record->numero}-muestra.pdf", ['Content-Type' => 'application/pdf']);
            });
    }

    private function publicar(): Action
    {
        return Action::make('publicar')
            ->label('Publicar')
            ->icon('heroicon-o-check-badge')
            ->color('success')
            ->visible(fn (VersionConsentimiento $record): bool => $record->esBorrador() && $this->gestiona())
            ->modalHeading('Publicar esta versión')
            ->modalDescription('La versión publicada pasará a retirada. Una versión publicada ya no se modifica: para validar el texto más adelante, se publica una versión nueva.')
            ->schema([
                Checkbox::make('validada')
                    ->label('Texto validado por Jurídica y DPD')
                    ->helperText('Si no se marca, el documento se imprime con la marca BORRADOR (RN-18).')
                    ->default(false),
                Checkbox::make('exige_renovar')
                    ->label('Exige renovar los firmados con la versión anterior')
                    ->default(false),
            ])
            ->action(function (VersionConsentimiento $record, array $data): void {
                $this->conAviso(fn () => app(CatalogoConsentimientosService::class)->publicar(
                    $record,
                    auth()->user(),
                    (bool) ($data['validada'] ?? false),
                    (bool) ($data['exige_renovar'] ?? false),
                ), "Versión {$record->numero} publicada");
            });
    }

    private function borrar(): Action
    {
        return Action::make('borrar')
            ->label('Borrar')
            ->icon('heroicon-o-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (VersionConsentimiento $record): bool => $record->esBorrador() && $this->gestiona())
            ->action(fn (VersionConsentimiento $record) => $this->conAviso(
                fn () => app(CatalogoConsentimientosService::class)->borrarBorrador($record),
                'Borrador borrado',
            ));
    }

    private function conAviso(callable $operacion, string $exito): void
    {
        try {
            $operacion();
        } catch (DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return;
        }
        Notification::make()->success()->title($exito)->send();
    }
}
