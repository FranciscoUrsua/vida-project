<?php

namespace App\Filament\Resources\CentroResource\RelationManagers;

use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Exceptions\Halt;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\AmbitoTerritorialService;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Organizacion\Models\Barrio;
use Modules\Organizacion\Models\Distrito;
use Modules\Organizacion\Models\SeccionCensal;

/**
 * Ámbito territorial de un centro, en su pantalla de configuración de Filament.
 *
 * Se elige un nivel de detalle (ciudad completa, distritos, barrios o secciones censales) y, con
 * selección múltiple, sus unidades; al guardar, el ámbito queda exactamente así
 * (`AmbitoTerritorialService::definir`). Con él se resuelve el centro de una dirección en los
 * centros con adscripción por domicilio (docs/modulo-asignacion.md §3). Las reglas (un solo nivel,
 * sin solapes con otro centro del mismo tipo) viven en el modelo y se muestran como aviso.
 */
class AmbitosTerritorialesRelationManager extends RelationManager
{
    protected static string $relationship = 'ambitosTeritoriales';

    protected static ?string $title = 'Ámbito territorial';

    /** Resultados del buscador de secciones censales. */
    private const MAX_RESULTADOS = 50;

    /**
     * Tabla de las unidades del ámbito, con la acción de definirlo.
     *
     * @param Table $table Tabla base.
     *
     * @return Table
     */
    public function table(Table $table): Table
    {
        return $table
            ->description(fn () => $this->descripcion())
            ->columns([
                Tables\Columns\TextColumn::make('tipo')
                    ->label('Nivel')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => AmbitoTerritorialService::NIVELES[$state] ?? ucfirst($state)),

                Tables\Columns\TextColumn::make('descripcion')
                    ->label('Unidad')
                    ->searchable(),
            ])
            ->emptyStateHeading('Sin ámbito territorial')
            ->emptyStateDescription('Define el nivel de detalle y las unidades que atiende el centro.')
            ->headerActions([$this->accionDefinir()])
            ->actions([
                DeleteAction::make()->label('Quitar'),
            ])
            ->paginated([25, 50, 100]);
    }

    /**
     * Acción «Definir ámbito territorial»: nivel y unidades, precargados con el ámbito actual.
     *
     * @return Action
     */
    private function accionDefinir(): Action
    {
        return Action::make('definir')
            ->label('Definir ámbito territorial')
            ->icon('heroicon-o-map')
            ->modalHeading('Ámbito territorial del centro')
            ->modalDescription('Al guardar, el ámbito queda exactamente como se indica aquí. Cambiar de nivel sustituye las unidades actuales.')
            ->modalSubmitActionLabel('Guardar ámbito')
            ->fillForm(fn () => $this->estadoActual())
            ->schema([
                Radio::make('nivel')
                    ->label('Nivel de detalle')
                    ->options(AmbitoTerritorialService::NIVELES)
                    ->required()
                    ->live(),

                Select::make('distritos')
                    ->label('Distritos')
                    ->multiple()
                    ->searchable()
                    ->options(fn () => Distrito::query()->orderBy('codigo')->get()
                        ->mapWithKeys(fn (Distrito $d) => [$d->id => AmbitoTerritorialService::etiqueta($d)])->all())
                    ->visible(fn (Get $get) => $get('nivel') === 'demarcacion_oficial')
                    ->required(fn (Get $get) => $get('nivel') === 'demarcacion_oficial'),

                Select::make('barrios')
                    ->label('Barrios')
                    ->multiple()
                    ->searchable()
                    ->options(fn () => Barrio::query()->with('distrito')->orderBy('codigo')->get()
                        ->mapWithKeys(fn (Barrio $b) => [$b->id => AmbitoTerritorialService::etiqueta($b)])->all())
                    ->helperText('Se puede buscar por nombre o código del barrio o del distrito.')
                    ->visible(fn (Get $get) => $get('nivel') === 'barrios')
                    ->required(fn (Get $get) => $get('nivel') === 'barrios'),

                Select::make('filtro_barrio')
                    ->label('Añadir todas las secciones de un barrio')
                    ->searchable()
                    ->options(fn () => Barrio::query()->with('distrito')->orderBy('codigo')->get()
                        ->mapWithKeys(fn (Barrio $b) => [$b->id => AmbitoTerritorialService::etiqueta($b)])->all())
                    ->dehydrated(false)
                    ->live()
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        if ($state === null) {
                            return;
                        }
                        $ids = SeccionCensal::query()->where('barrio_id', (int) $state)->pluck('id')->all();
                        $set('secciones', array_values(array_unique([...array_map('intval', (array) $get('secciones')), ...$ids])));
                        $set('filtro_barrio', null);
                    })
                    ->visible(fn (Get $get) => $get('nivel') === 'secciones_censales'),

                Select::make('secciones')
                    ->label('Secciones censales')
                    ->multiple()
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => self::buscarSecciones($search))
                    ->getOptionLabelsUsing(fn (array $values) => self::etiquetasSecciones($values))
                    ->helperText('Busca por código INE, barrio o distrito.')
                    ->visible(fn (Get $get) => $get('nivel') === 'secciones_censales')
                    ->required(fn (Get $get) => $get('nivel') === 'secciones_censales'),
            ])
            ->action(function (array $data): void {
                $unidades = match ($data['nivel']) {
                    'demarcacion_oficial' => $data['distritos'] ?? [],
                    'barrios' => $data['barrios'] ?? [],
                    'secciones_censales' => $data['secciones'] ?? [],
                    default => [],
                };

                try {
                    app(AmbitoTerritorialService::class)->definir($this->centro(), $data['nivel'], array_map('intval', $unidades));
                } catch (InvalidArgumentException $e) {
                    Notification::make()->title('No se puede guardar el ámbito')->body($e->getMessage())->danger()->send();

                    // Detiene la acción con el formulario abierto: el ámbito anterior se conserva
                    throw new Halt;
                }

                Notification::make()->title('Ámbito territorial guardado')->success()->send();
            });
    }

    /**
     * Valores del formulario a partir del ámbito actual del centro.
     *
     * @return array<string, mixed>
     */
    private function estadoActual(): array
    {
        $ambitos = $this->centro()->ambitosTeritoriales()->get();
        $nivel = $ambitos->first()?->tipo;
        $ids = $ambitos->pluck('referencia_id')->filter()->map(fn ($id) => (int) $id)->values()->all();

        return [
            'nivel' => $nivel,
            'distritos' => $nivel === 'demarcacion_oficial' ? $ids : [],
            'barrios' => $nivel === 'barrios' ? $ids : [],
            'secciones' => $nivel === 'secciones_censales' ? $ids : [],
        ];
    }

    /**
     * Texto bajo el título: el nivel con que trabaja el centro y, en los de libre elección, que
     * el ámbito no se usa para asignar.
     *
     * @return string|null
     */
    private function descripcion(): ?string
    {
        if (app(ConfiguracionEfectivaCentro::class)->inscripcionLibre($this->centro())) {
            return 'Centro de libre elección: el ámbito no se usa para asignar personas por domicilio.';
        }

        $nivel = app(AmbitoTerritorialService::class)->nivel($this->centro());

        return $nivel !== null
            ? 'Nivel de detalle: '.mb_strtolower(AmbitoTerritorialService::NIVELES[$nivel] ?? $nivel).'.'
            : null;
    }

    /**
     * Centro propietario.
     *
     * @return Centro
     */
    private function centro(): Centro
    {
        /** @var Centro */
        return $this->getOwnerRecord();
    }

    /**
     * Secciones censales por código INE, nombre de barrio o de distrito.
     *
     * @param string $texto
     *
     * @return array<int, string>
     */
    private static function buscarSecciones(string $texto): array
    {
        $like = '%'.$texto.'%';

        return SeccionCensal::query()->with('barrio')
            ->where(fn ($q) => $q->where('codigo_ine', 'ilike', $like)
                ->orWhereHas('barrio', fn ($b) => $b->where('nombre', 'ilike', $like))
                ->orWhereHas('distrito', fn ($d) => $d->where('nombre', 'ilike', $like)))
            ->orderBy('codigo_ine')
            ->limit(self::MAX_RESULTADOS)
            ->get()
            ->mapWithKeys(fn (Model $s) => [$s->getKey() => AmbitoTerritorialService::etiqueta($s)])
            ->all();
    }

    /**
     * Etiquetas de las secciones ya elegidas.
     *
     * @param array<int, int|string> $ids
     *
     * @return array<int, string>
     */
    private static function etiquetasSecciones(array $ids): array
    {
        return SeccionCensal::query()->with('barrio')->whereKey($ids)->get()
            ->mapWithKeys(fn (Model $s) => [$s->getKey() => AmbitoTerritorialService::etiqueta($s)])
            ->all();
    }
}
