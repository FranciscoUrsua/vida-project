<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TipoConsentimientoResource\Pages;
use App\Filament\Resources\TipoConsentimientoResource\RelationManagers\VersionesRelationManager;
use Closure;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\PageRegistration;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Servicio;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Requisitos\Enums\TipoCondicion;

/**
 * Catálogo de tipos de consentimiento (RN-01, §3 del diseño), solo para adm_sistema
 * (TipoConsentimientoPolicy). El alta pasa por CatalogoConsentimientosService, que crea el tipo
 * documental; las reglas y las vías se guardan por relación y las valida su modelo; las versiones
 * del texto, en su relation manager.
 */
class TipoConsentimientoResource extends Resource
{
    protected static ?string $model = TipoConsentimiento::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationLabel = 'Tipos de consentimiento';

    protected static string|\UnitEnum|null $navigationGroup = 'Catálogos';

    protected static ?string $modelLabel = 'tipo de consentimiento';

    protected static ?string $pluralModelLabel = 'Tipos de consentimiento';

    public const VIGENCIA_INDEFINIDA = 'indefinida';

    public const VIGENCIA_MESES = 'meses';

    public const VIGENCIA_CIERRE_HS = 'cierre_hs';

    public static function form(Schema $schema): Schema
    {
        $conRegistros = fn (?TipoConsentimiento $record): bool => $record?->tieneRegistros() ?? false;

        return $schema->components([
            Section::make('Tipo')
                ->columns(2)
                ->schema([
                    Select::make('propietario')
                        ->label('Propietario (centro o servicio)')
                        ->options(fn (): array => static::opcionesPropietario())
                        ->searchable()
                        ->required()
                        ->disabled($conRegistros)
                        ->helperText('Su nombre encabeza el documento. No cambia si hay consentimientos registrados.'),
                    TextInput::make('nombre')->label('Nombre')->required()->maxLength(200),
                    TextInput::make('codigo')
                        ->label('Código')
                        ->required()
                        ->maxLength(CatalogoConsentimientosService::MAX_CODIGO)
                        ->regex('/^[a-z][a-z0-9_]*$/')
                        ->validationMessages(['regex' => 'En minúsculas, con palabras separadas por guion bajo (p. ej. uso_imagen).'])
                        ->disabled($conRegistros),
                    TextInput::make('clave_comun')
                        ->label('Clave común')
                        ->maxLength(100)
                        ->regex('/^[a-z][a-z0-9_]*$/')
                        ->validationMessages(['regex' => 'En minúsculas, con palabras separadas por guion bajo (p. ej. uso_imagen).'])
                        ->datalist(fn (): array => TipoConsentimiento::whereNotNull('clave_comun')->distinct()->orderBy('clave_comun')->pluck('clave_comun')->all())
                        ->helperText('Opcional. Agrupa tipos equivalentes de distintos centros o servicios.'),
                    Select::make('naturaleza')
                        ->label('Naturaleza')
                        ->options(NaturalezaConsentimiento::opciones())
                        ->required()
                        ->live(),
                    Select::make('ambito_representacion')
                        ->label('Ámbito de representación')
                        ->options(collect(AmbitoRepresentacion::cases())->mapWithKeys(fn (AmbitoRepresentacion $a) => [$a->value => $a->etiqueta()])->all())
                        ->helperText('Con qué ámbito del alcance de una curatela o defensa se compara. Obligatorio si alguna regla pide curador o representante.'),
                    Toggle::make('exige_escaneo')
                        ->label('Exige escaneo del documento firmado')
                        ->default(true)
                        ->visible(fn (Get $get): bool => $get('naturaleza') === NaturalezaConsentimiento::Informacion->value),
                    Toggle::make('reservado')->label('Reservado')->helperText('Solo lo ve quien ve la Historia Social de la persona (RN-13).'),
                    Toggle::make('activo')->label('Activo')->default(true),
                ]),

            Section::make('Vigencia')
                ->columns(3)
                ->schema([
                    Select::make('vigencia_modo')
                        ->label('Vigencia')
                        ->options([
                            self::VIGENCIA_INDEFINIDA => 'Indefinida',
                            self::VIGENCIA_MESES => 'Un número de meses',
                            self::VIGENCIA_CIERRE_HS => 'Hasta el cierre de la Historia Social',
                        ])
                        ->default(self::VIGENCIA_INDEFINIDA)
                        ->required()
                        ->live(),
                    TextInput::make('vigencia_meses')
                        ->label('Meses')
                        ->numeric()->minValue(1)->maxValue(240)
                        ->visible(fn (Get $get): bool => $get('vigencia_modo') === self::VIGENCIA_MESES)
                        ->required(fn (Get $get): bool => $get('vigencia_modo') === self::VIGENCIA_MESES),
                    Select::make('efecto_cambio_otorgante')
                        ->label('Si cambia quién debe consentir')
                        ->options(EfectoCambioOtorgante::opciones())
                        ->default(EfectoCambioOtorgante::RequiereRenovacion->value)
                        ->required()
                        ->live(),
                    TextInput::make('dias_gracia')
                        ->label('Días de gracia')
                        ->numeric()->minValue(0)->maxValue(365)
                        ->default(30)
                        ->required()
                        ->visible(fn (Get $get): bool => $get('efecto_cambio_otorgante') === EfectoCambioOtorgante::RequiereRenovacion->value),
                ]),

            Section::make('Quién debe consentir')
                ->description('Se aplica la primera regla, en este orden, cuya condición cumple la persona en la fecha de la verificación (RN-03).')
                ->schema([
                    Repeater::make('reglas')
                        ->relationship()
                        ->orderColumn('orden')
                        ->reorderableWithDragAndDrop()
                        ->hiddenLabel()
                        ->addActionLabel('Añadir regla')
                        ->minItems(1)
                        ->required()
                        ->validationMessages(['min' => 'El tipo necesita al menos una regla.', 'required' => 'El tipo necesita al menos una regla.'])
                        ->columns(4)
                        ->schema([
                            Select::make('condicion.tipo')
                                ->label('Si la persona…')
                                ->options(TipoCondicion::opciones())
                                ->required()
                                ->live(),
                            TextInput::make('condicion.n')
                                ->label('Años')
                                ->numeric()->minValue(0)->maxValue(120)
                                ->visible(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadMenorQue->value)
                                ->required(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadMenorQue->value),
                            TextInput::make('condicion.desde')
                                ->label('Desde (incluido)')
                                ->numeric()->minValue(0)->maxValue(120)
                                ->visible(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value)
                                ->required(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value),
                            TextInput::make('condicion.hasta')
                                ->label('Hasta (sin incluir)')
                                ->numeric()->minValue(0)->maxValue(120)
                                ->gt('condicion.desde')
                                ->visible(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value)
                                ->required(fn (Get $get): bool => $get('condicion.tipo') === TipoCondicion::EdadEntre->value),
                            Select::make('otorgante')
                                ->label('… consiente')
                                ->options(RolOtorgante::opciones())
                                ->required()
                                ->rule(fn (Get $get): Closure => function (string $atributo, mixed $valor, Closure $falla) use ($get): void {
                                    if (RolOtorgante::tryFrom((string) $valor)?->exigeAmbitoRepresentacion() && blank($get('../../ambito_representacion'))) {
                                        $falla('Esta regla necesita que el tipo tenga un ámbito de representación.');
                                    }
                                }),
                            Toggle::make('firma_persona')->label('Además, firma la persona')->inline(false),
                        ]),
                ]),

            Section::make('Vías alternativas')
                ->description('Situaciones en que la ley admite otro otorgante; exigen un documento de soporte (§4.3).')
                ->schema([
                    Repeater::make('vias')
                        ->relationship()
                        ->hiddenLabel()
                        ->addActionLabel('Añadir vía')
                        ->defaultItems(0)
                        ->schema([
                            Select::make('via')->label('Vía')->options(ViaAlternativa::opciones())->required()->distinct(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['propietario', 'versionPublicada']))
            ->columns([
                Tables\Columns\TextColumn::make('nombre')->label('Nombre')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('propietario_id')->label('Propietario')
                    ->state(fn (TipoConsentimiento $record): string => $record->nombrePropietario()),
                Tables\Columns\TextColumn::make('codigo')->label('Código')->fontFamily('mono')->searchable(),
                Tables\Columns\TextColumn::make('naturaleza')->label('Naturaleza')
                    ->formatStateUsing(fn (NaturalezaConsentimiento $state) => $state->etiqueta()),
                Tables\Columns\TextColumn::make('texto')->label('Texto')->badge()
                    ->state(fn (TipoConsentimiento $record): string => match (true) {
                        $record->versionPublicada === null => 'Sin publicar',
                        ! $record->versionPublicada->validada => 'Borrador',
                        default => 'Validado',
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Borrador' => 'warning',
                        'Validado' => 'success',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('reservado')->label('Reservado')->boolean(),
                Tables\Columns\IconColumn::make('activo')->label('Activo')->boolean(),
            ])
            ->groups([
                Group::make('clave_comun')
                    ->label('Clave común')
                    ->getTitleFromRecordUsing(fn (TipoConsentimiento $record): string => $record->clave_comun ?? 'Sin clave común'),
            ])
            ->defaultGroup('clave_comun')
            ->filters([
                Tables\Filters\SelectFilter::make('propietario')
                    ->label('Propietario')
                    ->options(fn (): array => static::opcionesPropietario())
                    ->searchable()
                    ->query(function (Builder $query, array $data): Builder {
                        $propietario = static::propietarioDesdeClave($data['value'] ?? null);

                        return $propietario === null ? $query : $query
                            ->where('propietario_type', $propietario->getMorphClass())
                            ->where('propietario_id', $propietario->getKey());
                    }),
                Tables\Filters\TernaryFilter::make('activo')->label('Activo'),
            ])
            ->recordActions([EditAction::make()])
            ->defaultSort('nombre');
    }

    /**
     * Centros y servicios activos, con clave `centro:ID` o `servicio:ID`.
     *
     * @return array<string, string>
     */
    public static function opcionesPropietario(): array
    {
        $centros = Centro::where('activo', true)->orderBy('nombre')->get()->mapWithKeys(fn (Centro $c) => ["centro:{$c->id}" => "Centro · {$c->nombre}"]);
        $servicios = Servicio::where('activo', true)->orderBy('nombre')->get()->mapWithKeys(fn (Servicio $s) => ["servicio:{$s->id}" => "Servicio · {$s->nombre}"]);

        return $centros->merge($servicios)->all();
    }

    public static function propietarioDesdeClave(?string $clave): Centro|Servicio|null
    {
        [$clase, $id] = array_pad(explode(':', (string) $clave, 2), 2, null);

        return match ($clase) {
            'centro' => Centro::find((int) $id),
            'servicio' => Servicio::find((int) $id),
            default => null,
        };
    }

    public static function claveDePropietario(TipoConsentimiento $tipo): string
    {
        return ($tipo->propietario instanceof Servicio ? 'servicio' : 'centro').':'.$tipo->propietario_id;
    }

    /**
     * Pasa los campos del formulario que no son columnas (`vigencia_modo`, `propietario`) a las del
     * modelo.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function datosDelModelo(array $data): array
    {
        $modo = $data['vigencia_modo'] ?? self::VIGENCIA_INDEFINIDA;
        $data['vigencia_meses'] = $modo === self::VIGENCIA_MESES ? (int) $data['vigencia_meses'] : null;
        $data['vigencia_hasta_cierre_hs'] = $modo === self::VIGENCIA_CIERRE_HS;
        $data['clave_comun'] = filled($data['clave_comun'] ?? null) ? $data['clave_comun'] : null;
        if (($data['naturaleza'] ?? null) !== NaturalezaConsentimiento::Informacion->value) {
            $data['exige_escaneo'] = true;
        }

        unset($data['vigencia_modo'], $data['propietario'], $data['reglas'], $data['vias']);

        return $data;
    }

    public static function getRelations(): array
    {
        return [VersionesRelationManager::class];
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return auth()->user()?->can('delete', $record) ?? false;
    }

    /** @return array<string, PageRegistration> */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTiposConsentimiento::route('/'),
            'create' => Pages\CreateTipoConsentimiento::route('/create'),
            'edit' => Pages\EditTipoConsentimiento::route('/{record}/edit'),
        ];
    }
}
