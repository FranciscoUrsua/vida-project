<?php

namespace App\Filament\Resources;

use App\Filament\Resources\EncuestaVersionResource\Pages;
use DomainException;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Modules\Encuestas\Enums\EstadoVersion;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Services\HojaEncuestaPdf;
use Modules\Encuestas\Services\VersionService;

/**
 * Versiones de la encuesta de satisfacción, solo para adm_sistema (paso 3). Las escrituras pasan por
 * VersionService; las preguntas no se guardan por relación del formulario. No hay recurso de
 * respuestas: nadie ve una respuesta individual (§8 del diseño).
 */
class EncuestaVersionResource extends Resource
{
    protected static ?string $model = EncuestaVersion::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';

    protected static ?string $navigationLabel = 'Encuesta de satisfacción';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogos';

    protected static ?string $modelLabel = 'versión de la encuesta';

    protected static ?string $pluralModelLabel = 'Versiones de la encuesta';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Versión')
                ->schema([
                    Textarea::make('notas')->label('Notas internas')->rows(2)->maxLength(2000),
                ]),

            Section::make('Preguntas')
                ->description('Todas admiten «No sabe / No contesta». El código identifica lo que mide la pregunta: mantenlo entre versiones si mide lo mismo (RN-03).')
                ->schema([
                    Repeater::make('preguntas')
                        ->hiddenLabel()
                        ->addActionLabel('Añadir pregunta')
                        ->reorderableWithDragAndDrop()
                        ->collapsible()
                        ->itemLabel(fn (array $state): ?string => ($state['codigo'] ?? null) ? "{$state['codigo']} · ".($state['texto'] ?? '') : null)
                        ->columns(2)
                        ->schema([
                            TextInput::make('codigo')
                                ->label('Código')
                                ->required()
                                ->maxLength(60)
                                ->regex(VersionService::PATRON_CODIGO)
                                ->validationMessages(['regex' => 'En minúsculas, con palabras separadas por guion bajo (p. ej. tiempo_espera).'])
                                ->distinct(),
                            Select::make('tipo')
                                ->label('Tipo')
                                ->options(collect(TipoPregunta::cases())->mapWithKeys(fn (TipoPregunta $t) => [$t->value => $t->label()]))
                                ->default(TipoPregunta::Escala010->value)
                                ->required()
                                ->live(),
                            Textarea::make('texto')->label('Pregunta')->required()->rows(2)->columnSpanFull(),
                            TextInput::make('ayuda')->label('Texto de ayuda')->maxLength(300)->columnSpanFull(),
                            Repeater::make('opciones')
                                ->label('Opciones')
                                ->addActionLabel('Añadir opción')
                                ->columns(2)
                                ->columnSpanFull()
                                ->visible(fn (Get $get): bool => $get('tipo') === TipoPregunta::OpcionUnica->value)
                                ->required(fn (Get $get): bool => $get('tipo') === TipoPregunta::OpcionUnica->value)
                                ->minItems(fn (Get $get): int => $get('tipo') === TipoPregunta::OpcionUnica->value ? 1 : 0)
                                ->schema([
                                    TextInput::make('valor')->label('Valor')->required()->maxLength(60)->regex(VersionService::PATRON_CODIGO)->distinct(),
                                    TextInput::make('etiqueta')->label('Etiqueta')->required()->maxLength(100),
                                ]),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('numero')->label('Versión')->sortable(),
                Tables\Columns\TextColumn::make('estado')->label('Estado')->badge()
                    ->formatStateUsing(fn (EstadoVersion $state) => $state->label())
                    ->color(fn (EstadoVersion $state) => match ($state) {
                        EstadoVersion::Publicada => 'success',
                        EstadoVersion::Borrador => 'warning',
                        EstadoVersion::Retirada => 'gray',
                    }),
                Tables\Columns\TextColumn::make('preguntas_count')->label('Preguntas')->counts('preguntas')->alignCenter(),
                Tables\Columns\TextColumn::make('publicada_en')->label('Publicada')->dateTime('d/m/Y H:i')->placeholder('—'),
            ])
            ->recordUrl(fn (EncuestaVersion $record) => static::getUrl(static::canEdit($record) ? 'edit' : 'view', ['record' => $record]))
            ->recordActions([
                Action::make('copiar')
                    ->label('Copiar como borrador')
                    ->icon('heroicon-o-document-duplicate')
                    ->visible(fn (): bool => static::canCreate())
                    ->action(fn (EncuestaVersion $record) => static::crearBorrador($record)),
            ])
            ->defaultSort('numero', 'desc');
    }

    /** Crea un borrador (en blanco o copia) y abre su edición. */
    public static function crearBorrador(?EncuestaVersion $origen): mixed
    {
        try {
            $borrador = app(VersionService::class)->crearBorrador($origen, auth()->user());
        } catch (DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            return null;
        }
        Notification::make()->success()->title("Borrador de la versión {$borrador->numero} creado")->send();

        return redirect(static::getUrl('edit', ['record' => $borrador]));
    }

    /** Previsualización de la hoja impresa con el folio de muestra. */
    public static function accionPrevisualizar(): Action
    {
        return Action::make('previsualizar')
            ->label('Previsualizar hoja')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->action(function (EncuestaVersion $record) {
                $pdf = app(HojaEncuestaPdf::class)->muestra($record);

                return response()->streamDownload(fn () => print ($pdf), "encuesta-satisfaccion-v{$record->numero}-muestra.pdf", ['Content-Type' => 'application/pdf']);
            });
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('viewAny', EncuestaVersion::class) ?? false;
    }

    /** Se crean con «Nuevo borrador» o «Copiar como borrador», no con el formulario de alta. */
    public static function canCreate(): bool
    {
        return auth()->user()?->can('create', EncuestaVersion::class) ?? false;
    }

    public static function canEdit(Model $record): bool
    {
        return auth()->user()?->can('update', $record) ?? false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete', $record) ?? false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListEncuestaVersiones::route('/'),
            'view' => Pages\ViewEncuestaVersion::route('/{record}'),
            'edit' => Pages\EditEncuestaVersion::route('/{record}/edit'),
        ];
    }

    /**
     * Estado del formulario a partir de la versión (las preguntas no van por relación).
     *
     * @return array<string, mixed>
     */
    public static function datosFormulario(EncuestaVersion $version): array
    {
        return [
            'notas' => $version->notas,
            'preguntas' => $version->preguntas()->get()->map(fn ($p) => [
                'codigo' => $p->codigo,
                'tipo' => $p->tipo->value,
                'texto' => $p->texto,
                'ayuda' => $p->ayuda,
                'opciones' => $p->opciones ?? [],
            ])->all(),
        ];
    }
}
