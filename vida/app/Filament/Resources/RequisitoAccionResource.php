<?php

namespace App\Filament\Resources;

use App\Filament\Resources\RequisitoAccionResource\Pages;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Requisitos\Contracts\ParametrosEnFilament;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Enums\TipoCondicion;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Services\RegistroTiposRequisito;
use Modules\Requisitos\Support\Condicion;

/**
 * Requisitos de acción (docs/modulo-consentimientos.md §7.1), solo para adm_sistema
 * (RequisitoAccionPolicy). Las reglas las valida el modelo al guardar: ámbito admitido por la
 * acción, condición del catálogo y parámetros del tipo. No se borran: se desactivan.
 */
class RequisitoAccionResource extends Resource
{
    protected static ?string $model = RequisitoAccion::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationLabel = 'Requisitos de acción';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogos';

    protected static ?string $modelLabel = 'requisito de acción';

    protected static ?string $pluralModelLabel = 'Requisitos de acción';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Qué se exige')
                ->columns(2)
                ->schema([
                    Select::make('accion')
                        ->label('Acción')
                        ->options(AccionRequisito::opciones())
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('ambito_tipo', null)),
                    Select::make('tipo_requisito')
                        ->label('Tipo de requisito')
                        ->options(fn () => app(RegistroTiposRequisito::class)->opciones())
                        ->required()
                        ->live(),
                    Group::make(fn (Get $get): array => self::camposParametros($get('tipo_requisito')))
                        ->columnSpanFull(),
                    Select::make('nivel')
                        ->label('Nivel')
                        ->options(NivelRequisito::opciones())
                        ->helperText('Bloqueante: nadie puede saltárselo. Salvable: se hace con una justificación de al menos 20 caracteres. Aviso: solo informa.')
                        ->required(),
                    Toggle::make('activo')->label('Activo')->default(true)->inline(false),
                    Textarea::make('descripcion')->label('Descripción interna')->rows(2)->columnSpanFull(),
                ]),

            Section::make('Dónde')
                ->columns(2)
                ->schema([
                    Select::make('ambito_tipo')
                        ->label('Ámbito')
                        ->options(fn (Get $get): array => static::opcionesTipoAmbito($get('accion')))
                        ->required()
                        ->live()
                        ->afterStateUpdated(fn (Set $set) => $set('ambito_id', null)),
                    Select::make('ambito_id')
                        ->label('Aplicado a')
                        ->options(fn (Get $get): array => static::opcionesAmbito($get('ambito_tipo'), $get('tipo_requisito'), (array) ($get('parametros') ?? [])))
                        ->searchable()
                        ->visible(fn (Get $get): bool => AmbitoRequisito::tryFrom((string) $get('ambito_tipo'))?->exigeId() ?? false)
                        ->required(fn (Get $get): bool => AmbitoRequisito::tryFrom((string) $get('ambito_tipo'))?->exigeId() ?? false),
                ]),

            Section::make('A quién')
                ->description('Sin condición, el requisito se exige a todas las personas. Si falta un dato para saber si se cumple la condición (p. ej. la fecha de nacimiento), se exige.')
                ->columns(3)
                ->schema([
                    Select::make('condicion.tipo')
                        ->label('Condición')
                        ->options(TipoCondicion::opciones())
                        ->placeholder('Sin condición')
                        ->live(),
                    TextInput::make('condicion.n')
                        ->label('Años')
                        ->numeric()->minValue(0)->maxValue(120)
                        ->visible(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadMenorQue->value)
                        ->required(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadMenorQue->value),
                    TextInput::make('condicion.desde')
                        ->label('Desde (años, incluido)')
                        ->numeric()->minValue(0)->maxValue(120)
                        ->visible(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value)
                        ->required(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value),
                    TextInput::make('condicion.hasta')
                        ->label('Hasta (años, sin incluir)')
                        ->numeric()->minValue(0)->maxValue(120)
                        ->visible(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value)
                        ->required(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('accion')->label('Acción')
                    ->formatStateUsing(fn (AccionRequisito $state) => $state->etiqueta()),
                Tables\Columns\TextColumn::make('ambito_tipo')->label('Ámbito')
                    ->formatStateUsing(fn (RequisitoAccion $record) => static::nombreAmbito($record)),
                Tables\Columns\TextColumn::make('condicion')->label('Condición')
                    ->state(fn (RequisitoAccion $record) => $record->condicion ? Condicion::desdeArray($record->condicion)->etiqueta() : 'Todas las personas'),
                Tables\Columns\TextColumn::make('tipo_requisito')->label('Requisito')
                    ->formatStateUsing(fn (string $state) => app(RegistroTiposRequisito::class)->tipo($state)?->etiqueta() ?? $state),
                Tables\Columns\TextColumn::make('nivel')->label('Nivel')->badge()
                    ->formatStateUsing(fn (NivelRequisito $state) => $state->etiqueta())
                    ->color(fn (NivelRequisito $state) => match ($state) {
                        NivelRequisito::Bloqueante => 'danger',
                        NivelRequisito::Salvable => 'warning',
                        NivelRequisito::Aviso => 'gray',
                    }),
                Tables\Columns\IconColumn::make('activo')->label('Activo')->boolean(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('accion')->label('Acción')->options(AccionRequisito::opciones()),
                Tables\Filters\SelectFilter::make('ambito_tipo')->label('Ámbito')
                    ->options(collect(AmbitoRequisito::cases())->mapWithKeys(fn (AmbitoRequisito $a) => [$a->value => $a->etiqueta()])->all()),
                Tables\Filters\SelectFilter::make('centro')->label('Centro')
                    ->options(fn () => Centro::orderBy('nombre')->pluck('nombre', 'id')->all())
                    ->query(fn ($query, array $data) => filled($data['value'] ?? null)
                        ? $query->where('ambito_tipo', AmbitoRequisito::Centro->value)->where('ambito_id', $data['value'])
                        : $query),
                Tables\Filters\TernaryFilter::make('activo')->label('Activo'),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('activar')
                    ->label(fn (RequisitoAccion $record) => $record->activo ? 'Desactivar' : 'Activar')
                    ->icon(fn (RequisitoAccion $record) => $record->activo ? 'heroicon-o-pause' : 'heroicon-o-play')
                    ->requiresConfirmation()
                    ->visible(fn (RequisitoAccion $record) => static::canEdit($record))
                    ->action(function (RequisitoAccion $record): void {
                        $record->update(['activo' => ! $record->activo]);
                        Notification::make()->success()->title($record->activo ? 'Requisito activado' : 'Requisito desactivado')->send();
                    }),
            ])
            ->defaultSort('id', 'desc');
    }

    /** Ámbito legible: «Centro: Centro de Servicios Sociales Norte». */
    public static function nombreAmbito(RequisitoAccion $requisito): string
    {
        $nombre = match ($requisito->ambito_tipo) {
            AmbitoRequisito::Global => null,
            AmbitoRequisito::TipoCentro => TipoCentro::find($requisito->ambito_id)?->nombre,
            AmbitoRequisito::Centro => Centro::find($requisito->ambito_id)?->nombre,
            AmbitoRequisito::TipoPlan => TipoPlan::find($requisito->ambito_id)?->nombre,
            AmbitoRequisito::Actividad => Actividad::find($requisito->ambito_id)?->nombre,
        };

        return $requisito->ambito_tipo->etiqueta().($nombre ? ": {$nombre}" : '');
    }

    /**
     * Ámbitos admitidos por la acción elegida.
     *
     * @return array<string, string>
     */
    public static function opcionesTipoAmbito(?string $accion): array
    {
        $accion = AccionRequisito::tryFrom((string) $accion);

        return $accion === null ? [] : collect($accion->ambitosAdmitidos())->mapWithKeys(fn (AmbitoRequisito $a) => [$a->value => $a->etiqueta()])->all();
    }

    /**
     * Entidades del ámbito; si el tipo de requisito las limita, solo las suyas.
     *
     * @param array<string, mixed> $parametros
     *
     * @return array<int, string>
     */
    public static function opcionesAmbito(?string $ambitoTipo, ?string $tipoRequisito, array $parametros): array
    {
        $ambito = AmbitoRequisito::tryFrom((string) $ambitoTipo);
        if ($ambito === null || ! $ambito->exigeId()) {
            return [];
        }

        $tipo = $tipoRequisito ? app(RegistroTiposRequisito::class)->tipo($tipoRequisito) : null;
        if ($tipo instanceof ParametrosEnFilament && ($limitadas = $tipo->opcionesAmbito($parametros, $ambito)) !== null) {
            return $limitadas;
        }

        return match ($ambito) {
            AmbitoRequisito::TipoCentro => TipoCentro::orderBy('nombre')->pluck('nombre', 'id')->all(),
            AmbitoRequisito::Centro => Centro::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id')->all(),
            AmbitoRequisito::TipoPlan => TipoPlan::where('activo', true)->orderBy('nombre')->pluck('nombre', 'id')->all(),
            AmbitoRequisito::Actividad => Actividad::with('centro')->orderBy('nombre')->get()
                ->mapWithKeys(fn (Actividad $a) => [$a->id => "{$a->nombre} ({$a->centro->nombre})"])->all(),
            AmbitoRequisito::Global => [],
        };
    }

    /** @return array<int, mixed> */
    private static function camposParametros(?string $tipoRequisito): array
    {
        $tipo = $tipoRequisito ? app(RegistroTiposRequisito::class)->tipo($tipoRequisito) : null;

        return $tipo instanceof ParametrosEnFilament ? $tipo->camposParametros() : [];
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRequisitosAccion::route('/'),
            'create' => Pages\CreateRequisitoAccion::route('/create'),
            'edit' => Pages\EditRequisitoAccion::route('/{record}/edit'),
        ];
    }
}
