<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AutorizaGestionUsuarios;
use App\Filament\Resources\CuadranteMesResource\Pages;
use App\Filament\Resources\CuadranteMesResource\RelationManagers\LineasCuadranteRelationManager;
use App\Support\Ambito\AmbitoGestionUsuarios;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Services\CuadrantePublicadorService;
use Modules\Centro\Models\Centro;

/**
 * Recurso Filament para la gestión de cuadrantes mensuales.
 */
class CuadranteMesResource extends Resource
{
    use AutorizaGestionUsuarios;

    protected static ?string $model = CuadranteMes::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationLabel = 'Cuadrantes mensuales';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $navigationParentItem = 'Supervisión';

    protected static ?string $modelLabel = 'Cuadrante mensual';

    protected static ?string $pluralModelLabel = 'Cuadrantes mensuales';

    protected static ?int $navigationSort = 40;

    /**
     * Define el formulario del cuadrante mensual.
     *
     * @param Schema $schema Esquema base del formulario.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->components([

            Section::make('Centro y período')
                ->columns(3)
                ->schema([
                    Select::make('centro_id')
                        ->label('Centro')
                        ->options(fn () => app(AmbitoGestionUsuarios::class)->opcionesCentros(auth()->user()))
                        ->searchable()
                        ->required(),

                    TextInput::make('anyo')
                        ->label('Año')
                        ->numeric()
                        ->required()
                        ->default(now()->year)
                        ->minValue(2020)
                        ->maxValue(2099),

                    Select::make('mes')
                        ->label('Mes')
                        ->options([
                            1 => 'Enero',
                            2 => 'Febrero',
                            3 => 'Marzo',
                            4 => 'Abril',
                            5 => 'Mayo',
                            6 => 'Junio',
                            7 => 'Julio',
                            8 => 'Agosto',
                            9 => 'Septiembre',
                            10 => 'Octubre',
                            11 => 'Noviembre',
                            12 => 'Diciembre',
                        ])
                        ->required()
                        ->default(now()->month),
                ]),

            Section::make('Estado')
                ->schema([
                    Select::make('estado')
                        ->label('Estado')
                        ->options(collect(EstadoCuadrante::cases())->mapWithKeys(
                            fn (EstadoCuadrante $e) => [$e->value => $e->label()]
                        ))
                        ->required()
                        ->default(EstadoCuadrante::Borrador->value),

                    Textarea::make('notas')
                        ->label('Notas')
                        ->rows(3)
                        ->nullable(),
                ]),
        ]);
    }

    /**
     * Configura el listado de cuadrantes mensuales.
     *
     * @param Table $table Tabla base.
     */
    public static function table(Table $table): Table
    {
        $mesesEs = [
            1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril',
            5 => 'Mayo', 6 => 'Junio', 7 => 'Julio', 8 => 'Agosto',
            9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre',
        ];

        return $table
            ->columns([
                Tables\Columns\TextColumn::make('centro.nombre')
                    ->label('Centro')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\TextColumn::make('mes_anyo')
                    ->label('Período')
                    ->getStateUsing(fn (CuadranteMes $r) => ($mesesEs[$r->mes] ?? $r->mes).' '.$r->anyo)
                    ->sortable(query: fn ($query, $direction) => $query->orderBy('anyo', $direction)->orderBy('mes', $direction)),

                Tables\Columns\TextColumn::make('estado')
                    ->label('Estado')
                    ->badge()
                    ->formatStateUsing(fn (EstadoCuadrante $state) => $state->label())
                    ->color(fn (EstadoCuadrante $state) => match ($state) {
                        EstadoCuadrante::Borrador => 'gray',
                        EstadoCuadrante::Revision => 'warning',
                        EstadoCuadrante::Publicado => 'success',
                    }),

                Tables\Columns\IconColumn::make('generado_con_ia')
                    ->label('IA')
                    ->boolean()
                    ->alignCenter()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('generado_automaticamente')
                    ->label('Auto.')
                    ->boolean()
                    ->alignCenter()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('publicado_en')
                    ->label('Publicado')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('publicadoPor.name')
                    ->label('Publicado por')
                    ->placeholder('—')
                    ->toggleable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('centro_id')
                    ->label('Centro')
                    ->relationship('centro', 'nombre'),

                Tables\Filters\SelectFilter::make('estado')
                    ->label('Estado')
                    ->options(collect(EstadoCuadrante::cases())->mapWithKeys(
                        fn (EstadoCuadrante $e) => [$e->value => $e->label()]
                    )),
            ])
            ->actions([
                Action::make('publicar')
                    ->label('Publicar')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (CuadranteMes $record) => in_array($record->estado, [
                        EstadoCuadrante::Borrador,
                        EstadoCuadrante::Revision,
                    ]))
                    ->requiresConfirmation()
                    ->modalHeading('Publicar cuadrante')
                    ->modalDescription('Al publicar el cuadrante, quedará visible para el equipo y se generarán los huecos de agenda en los que se pueden dar citas.')
                    // Mismo camino que la pantalla del supervisor: publicar materializa los slots.
                    // Antes solo cambiaba el estado y el cuadrante quedaba sin huecos.
                    ->action(function (CuadranteMes $record): void {
                        $advertencia = app(CuadrantePublicadorService::class)->publicar($record, (int) auth()->id());

                        // Sin huecos por falta de horario, tipos de slot o perfiles: se advierte en vez de callar
                        if ($advertencia !== null) {
                            Notification::make()->warning()->title('Cuadrante publicado sin huecos')->body($advertencia)->persistent()->send();
                        }
                    }),

                EditAction::make(),
                DeleteAction::make(),
            ])
            ->defaultSort('anyo', 'desc');
    }

    /**
     * Declara los relation managers del recurso.
     *
     * @return array<int, class-string>
     */
    public static function getRelationManagers(): array
    {
        return [
            LineasCuadranteRelationManager::class,
        ];
    }

    /**
     * Declara las páginas del recurso de cuadrantes mensuales.
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCuadrantesMes::route('/'),
            'create' => Pages\CreateCuadranteMes::route('/create'),
            'edit' => Pages\EditCuadranteMes::route('/{record}/edit'),
        ];
    }

    /**
     * Listado limitado a los centros del ámbito del usuario (adm_usuarios: su UO y las
     * que dependen de ella; adm_sistema, todos).
     *
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        $usuario = auth()->user();
        $query = parent::getEloquentQuery();

        return $usuario === null
            ? $query->whereRaw('1 = 0')
            : app(AmbitoGestionUsuarios::class)->limitarPorCentro($query, $usuario);
    }

    /**
     * Edición: gestión de usuarios y, además, centro del ámbito.
     *
     * @param Model $record
     *
     * @return bool
     */
    public static function canEdit(Model $record): bool
    {
        return self::gestionaElCentroDe($record);
    }

    /**
     * Borrado: gestión de usuarios y, además, centro del ámbito.
     *
     * @param Model $record
     *
     * @return bool
     */
    public static function canDelete(Model $record): bool
    {
        return self::gestionaElCentroDe($record);
    }

    /**
     * Si el usuario gestiona usuarios y el registro es de un centro de su ámbito.
     *
     * @param Model $record
     *
     * @return bool
     */
    private static function gestionaElCentroDe(Model $record): bool
    {
        $usuario = auth()->user();

        return $usuario !== null
            && $usuario->hasAnyRole(['adm_sistema', 'adm_usuarios'])
            && app(AmbitoGestionUsuarios::class)->centroEnAmbito($usuario, $record->getAttribute('centro_id'));
    }
}
