<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AutorizaGestion;
use App\Filament\Resources\TipoPlanResource\Pages;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Enums\ContenidoEscalasDocumento;
use Modules\Intervencion\Enums\ContenidoValoracionesDocumento;
use Modules\Intervencion\Enums\PeriodicidadSeguimiento;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Intervencion\Models\TipoPlanEscalaRecomendada;
use Modules\Intervencion\Models\TipoPlanFichaRecomendada;

/**
 * Recurso Filament para gestionar los tipos de plan del sistema.
 *
 * Los tipos del seeder (eliminable=false) no pueden borrarse desde la UI.
 * El slug es inmutable una vez creado el tipo.
 */
class TipoPlanResource extends Resource
{
    use AutorizaGestion;

    protected static ?string $model = TipoPlan::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationLabel = 'Tipos de plan';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogos';

    protected static ?string $modelLabel = 'Tipo de plan';

    protected static ?string $pluralModelLabel = 'Tipos de plan';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificación')
                ->columns(2)
                ->schema([
                    TextInput::make('slug')
                        ->label('Slug')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->alphaDash()
                        ->maxLength(60)
                        ->helperText('Identificador estable. No editable una vez creado.')
                        ->disabled(fn ($record) => $record !== null),

                    TextInput::make('nombre')
                        ->label('Nombre del plan')
                        ->required()
                        ->maxLength(120),

                    TextInput::make('sigla')
                        ->label('Sigla o nombre corto')
                        ->maxLength(30)
                        ->helperText('Con el que lo nombran las pantallas. Vacío: el nombre del plan.'),

                    Select::make('ambito')
                        ->label('Ámbito')
                        ->options([
                            'asp' => 'Atención Social Primaria',
                            'especializado' => 'Atención especializada',
                        ])
                        ->required(),

                    Toggle::make('activo')
                        ->label('Activo')
                        ->default(true),

                    Toggle::make('admite_entrada_directa')
                        ->label('Admite entrada directa (sin plan ASP previo)')
                        ->helperText('Los planes especializados de este tipo pueden crearse sin derivación desde un plan ASP: son una puerta de entrada al sistema.')
                        ->default(false),

                    Toggle::make('propone_proteccion')
                        ->label('Proponer la protección especial al abrir un plan')
                        ->helperText('Al profesional que puede marcarla se le propone hacerlo, con motivo. No la marca sola ni condiciona el plan.')
                        ->default(false),

                    Textarea::make('descripcion')
                        ->label('Descripción')
                        ->rows(2)
                        ->columnSpanFull()
                        ->nullable(),
                ]),

            Section::make('Documento y seguimiento')
                ->columns(2)
                ->schema([
                    TextInput::make('titulo_documento')
                        ->label('Título del documento')
                        ->maxLength(120)
                        ->placeholder(TipoPlan::TITULO_DOCUMENTO_DEFECTO)
                        ->helperText('Encabeza el documento que se firma. Vacío: «'.TipoPlan::TITULO_DOCUMENTO_DEFECTO.'».'),

                    TextInput::make('rotulo_diagnostico')
                        ->label('Rótulo del diagnóstico')
                        ->maxLength(60)
                        ->placeholder(TipoPlan::ROTULO_DIAGNOSTICO_DEFECTO)
                        ->helperText('Vacío: «'.TipoPlan::ROTULO_DIAGNOSTICO_DEFECTO.'».'),

                    Select::make('valoraciones_en_documento')
                        ->label('Valoraciones en el documento')
                        ->options(ContenidoValoracionesDocumento::opciones())
                        ->default(ContenidoValoracionesDocumento::Referencia->value)
                        ->required()
                        ->helperText('Solo decide qué se imprime: las fichas siguen en el diagnóstico. Las notas de las fichas no se imprimen nunca.'),

                    Select::make('escalas_en_documento')
                        ->label('Escalas en el documento')
                        ->options(ContenidoEscalasDocumento::opciones())
                        ->default(ContenidoEscalasDocumento::No->value)
                        ->required()
                        ->helperText('Con «Resultado», el último pase de cada escala recomendada; nunca las respuestas.'),

                    Select::make('periodicidad_defecto')
                        ->label('Periodicidad de seguimiento por defecto')
                        ->options(PeriodicidadSeguimiento::opciones())
                        ->default(PeriodicidadSeguimiento::Trimestral->value)
                        ->required()
                        ->helperText('Se propone al crear un plan; el profesional puede cambiarla en cada plan.'),
                ]),

            Section::make('Instrumentos de valoración')
                ->description('Se ofrecen en el diagnóstico de los planes de este tipo. Recomiendan, no obligan.')
                ->columns(2)
                ->schema([
                    Repeater::make('recomendacionesFicha')
                        ->label('Fichas de valoración')
                        ->relationship()
                        ->orderColumn('orden')
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('Añadir ficha')
                        ->simple(
                            Select::make('tipo_ficha_id')
                                ->label('Tipo de ficha')
                                ->options(fn (?TipoPlanFichaRecomendada $record): array => self::opcionesFicha($record?->tipo_ficha_id))
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->required(),
                        ),

                    Repeater::make('recomendacionesEscala')
                        ->label('Escalas')
                        ->relationship()
                        ->orderColumn('orden')
                        ->reorderable()
                        ->defaultItems(0)
                        ->addActionLabel('Añadir escala')
                        ->simple(
                            Select::make('tipo_escala_id')
                                ->label('Escala')
                                ->options(fn (?TipoPlanEscalaRecomendada $record): array => self::opcionesEscala($record?->tipo_escala_id))
                                ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                ->required(),
                        ),
                ]),
        ]);
    }

    /**
     * Tipos de ficha de valoración activos y, si ya estaba en la configuración, el elegido aunque
     * se haya desactivado (sigue configurado; los planes ya no lo ofrecen).
     *
     * @return array<int, string>
     */
    private static function opcionesFicha(?int $actual): array
    {
        return TipoFicha::deValoracion()
            ->where(fn ($q) => $q->where('activo', true)->when($actual !== null, fn ($q) => $q->orWhere('id', $actual)))
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();
    }

    /**
     * Escalas activas y, si ya estaba en la configuración, la elegida aunque se haya desactivado.
     *
     * @return array<int, string>
     */
    private static function opcionesEscala(?int $actual): array
    {
        return TipoEscala::query()
            ->where(fn ($q) => $q->where('activa', true)->when($actual !== null, fn ($q) => $q->orWhere('id', $actual)))
            ->orderBy('nombre')
            ->pluck('nombre', 'id')
            ->all();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('slug')
                    ->label('Slug')
                    ->fontFamily('mono')
                    ->searchable(),

                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable(),

                TextColumn::make('sigla')
                    ->label('Sigla')
                    ->placeholder('—'),

                TextColumn::make('ambito')
                    ->label('Ámbito')
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state === 'asp' ? 'ASP' : 'Especializado')
                    ->color(fn ($state) => $state === 'asp' ? 'primary' : 'warning'),

                IconColumn::make('activo')
                    ->label('Activo')
                    ->boolean(),

                IconColumn::make('eliminable')
                    ->label('Del sistema')
                    ->trueIcon('heroicon-o-lock-closed')
                    ->falseIcon('heroicon-o-pencil')
                    ->trueColor('gray')
                    ->falseColor('success'),
            ])
            ->actions([
                EditAction::make(),
                Action::make('objetivos')
                    ->label('Objetivos')
                    ->icon('heroicon-o-list-bullet')
                    ->url(fn ($record) => static::getUrl('objetivos', ['record' => $record])),
                DeleteAction::make()
                    ->visible(fn ($record) => $record->eliminable),
            ]);
    }

    /**
     * Restringe el borrado a tipos eliminables con rol adm_sistema.
     *
     * @param mixed $record
     */
    public static function canDelete($record): bool
    {
        return $record->eliminable && (auth()->user()?->can('configuracion.acceder') ?? false);
    }

    /** @return array<string, mixed> */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTipoPlanes::route('/'),
            'create' => Pages\CreateTipoPlan::route('/create'),
            'edit' => Pages\EditTipoPlan::route('/{record}/edit'),
            'objetivos' => Pages\GestionarObjetivos::route('/{record}/objetivos'),
        ];
    }
}
