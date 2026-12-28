<?php

namespace App\Filament\Resources;

use App\Filament\Concerns\AutorizaGestion;
use App\Filament\Resources\TipoEscalaResource\Pages;
use App\Models\CatalogoSistema;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Escalas\Enums\TonoInterpretacion;
use Modules\Escalas\Models\TipoEscala;

class TipoEscalaResource extends Resource
{
    use AutorizaGestion;

    protected static ?string $model = TipoEscala::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Tipos de escala';

    protected static string|\UnitEnum|null $navigationGroup = 'Informes y Plantillas';

    protected static ?string $modelLabel = 'Tipo de escala';

    protected static ?string $pluralModelLabel = 'Tipos de escala';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('codigo')
                    ->label('Código')
                    ->fontFamily('mono')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('nombre')
                    ->label('Nombre')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('fuente')
                    ->label('Fuente')
                    ->limit(60)
                    ->tooltip(fn ($record) => $record->fuente),

                TextColumn::make('contextos')
                    ->label('Contextos')
                    ->badge()
                    ->separator(','),

                ToggleColumn::make('activa')
                    ->label('Activa'),
            ])
            ->filters([
                TernaryFilter::make('activa')
                    ->label('Estado'),

                SelectFilter::make('contextos')
                    ->label('Contexto')
                    ->options(fn () => CatalogoSistema::opcionesParaSelect('escala.contexto'))
                    ->query(fn ($query, $data) => $data['value']
                        ? $query->whereJsonContains('contextos', $data['value'])
                        : $query
                    ),
            ])
            ->actions([
                EditAction::make(),
                Action::make('desactivar')
                    ->label('Desactivar')
                    ->icon('heroicon-o-eye-slash')
                    ->color('warning')
                    ->visible(fn (TipoEscala $record) => $record->activa)
                    ->action(function (TipoEscala $record): void {
                        $record->update(['activa' => false]);
                        Notification::make()->success()->title('Escala desactivada')->send();
                    }),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Tabs::make('pestanas')
                ->columnSpanFull()
                ->tabs([
                    Tab::make('Datos generales')
                        ->schema([
                            Section::make('Identificación')
                                ->columns(2)
                                ->schema([
                                    TextInput::make('nombre')
                                        ->label('Nombre')
                                        ->required()
                                        ->maxLength(200)
                                        ->columnSpanFull(),

                                    TextInput::make('codigo')
                                        ->label('Código')
                                        ->required()
                                        ->unique(TipoEscala::class, ignoreRecord: true)
                                        ->maxLength(50)
                                        ->helperText('Identificador estable. No se puede modificar una vez que existen pases asociados.')
                                        ->disabled(fn (?TipoEscala $record) => $record?->pases()->exists() ?? false),

                                    TextInput::make('fuente')
                                        ->label('Fuente bibliográfica')
                                        ->maxLength(200),

                                    Toggle::make('activa')
                                        ->label('Activa'),

                                    Toggle::make('confirmar_instrucciones')
                                        ->label('Requiere confirmación de lectura antes del pase'),

                                    CheckboxList::make('contextos')
                                        ->label('Contextos de aplicación')
                                        ->options(fn () => CatalogoSistema::opcionesParaSelect('escala.contexto'))
                                        ->columnSpanFull(),
                                ]),

                            Section::make('Descripción e instrucciones')
                                ->schema([
                                    Textarea::make('descripcion')
                                        ->label('Descripción')
                                        ->rows(3),

                                    Textarea::make('instrucciones_aplicacion')
                                        ->label('Instrucciones de aplicación')
                                        ->helperText('Se muestran al profesional antes de comenzar el pase.')
                                        ->rows(6),
                                ]),
                        ]),

                    Tab::make('Estructura')
                        ->schema([
                            Builder::make('schema')
                                ->label('Secciones e ítems')
                                ->blocks([
                                    Builder\Block::make('seccion')
                                        ->label(fn (?array $state): string => filled($state['titulo'] ?? null)
                                                ? $state['titulo']
                                                : 'Nueva sección'
                                        )
                                        ->icon('heroicon-o-list-bullet')
                                        ->schema([

                                            Placeholder::make('aviso_inmutabilidad')
                                                ->content('Este instrumento tiene pases registrados. Los ítems y opciones existentes no se pueden modificar para preservar la integridad del historial. Solo es posible añadir nuevas secciones o ítems.')
                                                ->visible(fn (?TipoEscala $record): bool => $record !== null && $record->pases()->exists()
                                                ),

                                            TextInput::make('titulo')
                                                ->label('Título de la sección')
                                                ->required()
                                                ->maxLength(200)
                                                ->live(onBlur: true),

                                            Textarea::make('instrucciones')
                                                ->label('Instrucciones de sección')
                                                ->hint('Se muestran al profesional al entrar en esta sección. Opcional.')
                                                ->rows(3)
                                                ->nullable(),

                                            Repeater::make('items')
                                                ->label('Ítems')
                                                ->addActionLabel('Añadir ítem')
                                                ->collapsible()
                                                ->cloneable()
                                                ->reorderableWithDragAndDrop()
                                                ->itemLabel(fn (array $state): ?string => $state['texto'] ?? null)
                                                ->schema([

                                                    TextInput::make('texto')
                                                        ->label('Texto del ítem')
                                                        ->required()
                                                        ->maxLength(500)
                                                        ->disabled(fn (?TipoEscala $record): bool => $record !== null && $record->pases()->exists()
                                                        )
                                                        ->live(onBlur: true),

                                                    Textarea::make('instrucciones')
                                                        ->label('Instrucciones del ítem')
                                                        ->hint('Criterio de puntuación visible durante el pase. Opcional.')
                                                        ->rows(2)
                                                        ->nullable(),

                                                    Repeater::make('opciones')
                                                        ->label('Opciones de respuesta')
                                                        ->addActionLabel('Añadir opción')
                                                        ->reorderableWithDragAndDrop(false)
                                                        ->columns(2)
                                                        ->schema([
                                                            TextInput::make('valor')
                                                                ->label('Valor numérico')
                                                                ->numeric()
                                                                ->integer()
                                                                ->required(),
                                                            TextInput::make('etiqueta')
                                                                ->label('Etiqueta')
                                                                ->required()
                                                                ->maxLength(100),
                                                        ])
                                                        ->minItems(2)
                                                        ->disabled(fn (?TipoEscala $record): bool => $record !== null && $record->pases()->exists()
                                                        ),
                                                ]),
                                        ]),
                                ])
                                ->collapsible()
                                ->collapsed()
                                ->cloneable()
                                ->reorderableWithDragAndDrop()
                                ->addActionLabel('Añadir sección')
                                ->hint('Arrastra para reordenar secciones. Haz clic en el título para expandir.')
                                ->afterStateHydrated(function (Builder $component, mixed $state): void {
                                    if (empty($state)) {
                                        $component->state([]);

                                        return;
                                    }

                                    // Si ya está en formato Builder (['type'=>..., 'data'=>...]), no transformar
                                    $first = is_array($state) ? reset($state) : null;
                                    if (is_array($first) && isset($first['type'])) {
                                        return;
                                    }

                                    // Viene del modelo: ['secciones' => [...]]
                                    if (is_array($state) && isset($state['secciones']) && is_array($state['secciones'])) {
                                        $builderState = [];

                                        foreach ($state['secciones'] as $seccion) {
                                            if (! is_array($seccion)) {
                                                continue;
                                            }

                                            $builderState[] = [
                                                'type' => 'seccion',
                                                'data' => $seccion,
                                            ];
                                        }

                                        $component->state($builderState);

                                        return;
                                    }

                                    // Fallback: estado inesperado — resetear en lugar de explotar
                                    $component->state([]);
                                }),
                            // Sin dehydrateStateUsing: los repeaters internos se deshidratan después y
                            // escribirían sobre el estado ya transformado. Las páginas lo convierten al guardar.
                        ]),

                    Tab::make('Rangos e interpretación')
                        ->schema([
                            Repeater::make('rangos')
                                ->label('Rangos de interpretación del total')
                                ->helperText('Opcionales si alguna sección tiene interpretación propia.')
                                ->defaultItems(0)
                                ->addActionLabel('Añadir rango')
                                ->schema(self::camposRango())
                                ->columns(5),

                            Textarea::make('nota_interpretacion')
                                ->label('Nota de interpretación')
                                ->helperText('Se muestra junto al resultado al cerrar el pase.')
                                ->rows(3),

                            Repeater::make('interpretacion_secciones')
                                ->label('Interpretación por sección')
                                ->helperText('Para escalas cuyas secciones funcionan como subescalas. En porcentaje, los rangos van de 0 a 100 sobre la puntuación máxima de la sección.')
                                ->addActionLabel('Añadir sección')
                                ->schema([
                                    Select::make('seccion')
                                        ->label('Sección')
                                        ->options(fn (Get $get): array => self::opcionesSecciones($get('../../schema')))
                                        ->required(),
                                    Select::make('modo')
                                        ->label('Modo')
                                        ->options(['absoluto' => 'Puntos (suma de la sección)', 'porcentaje' => 'Porcentaje de la puntuación máxima'])
                                        ->required(),
                                    Repeater::make('rangos')
                                        ->label('Rangos')
                                        ->addActionLabel('Añadir rango')
                                        ->schema(self::camposRango())
                                        ->columns(5)
                                        ->minItems(1)
                                        ->columnSpanFull(),
                                ])
                                ->columns(2),
                        ]),
                ]),
        ]);
    }

    /**
     * Campos de un rango de interpretación (del total o de una sección), con su tono (D7).
     *
     * @return array<int, Component>
     */
    private static function camposRango(): array
    {
        return [
            TextInput::make('desde')->label('Desde')->numeric()->integer()->required(),
            TextInput::make('hasta')->label('Hasta')->numeric()->integer()->required(),
            TextInput::make('etiqueta')->label('Etiqueta')->required(),
            TextInput::make('codigo')->label('Código')->required(),
            Select::make('tono')->label('Tono')->options(TonoInterpretacion::opciones())->placeholder('Neutro'),
        ];
    }

    /**
     * Secciones del formulario para elegir en la interpretación por sección, con su
     * puntuación máxima como ayuda. Los ids de las secciones nuevas siguen la misma regla
     * que al guardar el schema (`sec_N`).
     *
     * @return array<string, string>
     */
    private static function opcionesSecciones(mixed $estado): array
    {
        $opciones = [];
        foreach (array_values(self::seccionesDelEstado($estado)) as $i => $seccion) {
            $id = (string) ($seccion['id'] ?? 'sec_'.($i + 1));
            $maximo = 0;
            foreach (is_array($seccion['items'] ?? null) ? $seccion['items'] : [] as $item) {
                $valores = array_map('intval', array_column(is_array($item['opciones'] ?? null) ? array_values($item['opciones']) : [], 'valor'));
                $maximo += ($valores === [] ? 0 : max($valores)) * (int) ($item['peso'] ?? 1);
            }
            $opciones[$id] = ($seccion['titulo'] ?? $id)." (máx. {$maximo})";
        }

        return $opciones;
    }

    /**
     * Secciones del estado del Builder (bloques `type`/`data`) o del schema del modelo.
     *
     * @return array<int|string, array<string, mixed>>
     */
    private static function seccionesDelEstado(mixed $estado): array
    {
        if (! is_array($estado)) {
            return [];
        }

        if (isset($estado['secciones']) && is_array($estado['secciones'])) {
            return $estado['secciones'];
        }

        $secciones = [];
        foreach ($estado as $bloque) {
            if (is_array($bloque) && isset($bloque['data']) && is_array($bloque['data'])) {
                $secciones[] = $bloque['data'];
            } elseif (is_array($bloque) && isset($bloque['items'])) {
                $secciones[] = $bloque;
            }
        }

        return $secciones;
    }

    /**
     * Schema que guarda el modelo a partir de los bloques del Builder: ids `sec_N` e
     * `item_N_M` para las filas nuevas y orden por posición.
     *
     * @return array{secciones: array<int, mixed>}
     */
    public static function schemaDesdeFormulario(mixed $state): array
    {
        if (is_array($state) && isset($state['secciones']) && is_array($state['secciones'])) {
            return ['secciones' => array_values($state['secciones'])];
        }

        if (empty($state) || ! is_array($state)) {
            return ['secciones' => []];
        }

        $secciones = [];

        // Por posición: las filas nuevas del Builder llevan claves UUID
        foreach (array_values($state) as $si => $block) {
            if (! is_array($block) || (($block['type'] ?? null) !== 'seccion')) {
                continue;
            }

            $seccion = $block['data'] ?? [];
            if (! is_array($seccion)) {
                continue;
            }

            $seccion['id'] ??= 'sec_'.($si + 1);
            $seccion['orden'] = $si + 1;

            $items = [];
            $rawItems = $seccion['items'] ?? [];
            if (is_array($rawItems)) {
                foreach (array_values($rawItems) as $ii => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $item['id'] ??= 'item_'.($si + 1).'_'.($ii + 1);
                    $item['orden'] = $ii + 1;
                    $item['opciones'] = array_values(is_array($item['opciones'] ?? null) ? $item['opciones'] : []);
                    $items[] = $item;
                }
            }

            $seccion['items'] = $items;
            $secciones[] = $seccion;
        }

        return ['secciones' => $secciones];
    }

    /**
     * Campos del formulario de rangos a partir de `rangos_interpretacion`.
     *
     * @param array<string, mixed> $rangosInterpretacion
     *
     * @return array{rangos: array<int, mixed>, nota_interpretacion: mixed, interpretacion_secciones: list<array<string, mixed>>}
     */
    public static function formularioDesdeRangos(array $rangosInterpretacion): array
    {
        $secciones = [];
        foreach ($rangosInterpretacion['por_seccion'] ?? [] as $seccionId => $config) {
            $secciones[] = ['seccion' => (string) $seccionId, 'modo' => $config['modo'] ?? null, 'rangos' => $config['rangos'] ?? []];
        }

        return [
            'rangos' => $rangosInterpretacion['rangos'] ?? [],
            'nota_interpretacion' => $rangosInterpretacion['nota_interpretacion'] ?? null,
            'interpretacion_secciones' => $secciones,
        ];
    }

    /**
     * `rangos_interpretacion` a partir del formulario: enteros, sin tono vacío y
     * `por_seccion` indexado por id de sección.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function rangosDesdeFormulario(array $data): array
    {
        $resultado = [
            'rangos' => self::normalizarRangos($data['rangos'] ?? []),
            'nota_interpretacion' => $data['nota_interpretacion'] ?? null,
        ];

        $porSeccion = [];
        foreach (is_array($data['interpretacion_secciones'] ?? null) ? $data['interpretacion_secciones'] : [] as $config) {
            if (! is_array($config) || ! filled($config['seccion'] ?? null)) {
                continue;
            }
            $porSeccion[(string) $config['seccion']] = [
                'modo' => $config['modo'] ?? null,
                'rangos' => self::normalizarRangos($config['rangos'] ?? []),
            ];
        }

        if ($porSeccion !== []) {
            $resultado['por_seccion'] = $porSeccion;
        }

        return $resultado;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private static function normalizarRangos(mixed $rangos): array
    {
        $normalizados = [];
        foreach (is_array($rangos) ? $rangos : [] as $rango) {
            if (! is_array($rango)) {
                continue;
            }
            $fila = [
                'desde' => is_numeric($rango['desde'] ?? null) ? (int) $rango['desde'] : $rango['desde'] ?? null,
                'hasta' => is_numeric($rango['hasta'] ?? null) ? (int) $rango['hasta'] : $rango['hasta'] ?? null,
                'etiqueta' => $rango['etiqueta'] ?? null,
                'codigo' => $rango['codigo'] ?? null,
            ];
            if (filled($rango['tono'] ?? null)) {
                $fila['tono'] = (string) $rango['tono'];
            }
            $normalizados[] = $fila;
        }

        return $normalizados;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTipoEscalas::route('/'),
            'create' => Pages\CreateTipoEscala::route('/create'),
            'edit' => Pages\EditTipoEscala::route('/{record}/edit'),
        ];
    }
}
