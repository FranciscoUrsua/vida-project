<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\Instantaneas\GestorInstantaneas;
use App\Services\Mundos\CargaMundo;
use App\Services\Mundos\DestinoMundos;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Mundos\SolicitudesMundos;
use Database\Seeders\Demo\DemoWorldLoader;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class DemoWorldsPage extends Page implements HasActions
{
    use InteractsWithActions;

    private const LIMITE_SOLICITUDES = 50;

    /** @var array{solicitudes: list<array<string, mixed>>, ocupada: bool, habilitada: bool}|null */
    private ?array $estadoOperaciones = null;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-globe-alt';

    protected static ?string $navigationLabel = 'Mundos de prueba, demo y formación';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?int $navigationSort = 99;

    protected static ?string $title = 'Mundos de prueba, demo y formación';

    protected string $view = 'filament.pages.demo-worlds-page';

    public static function canAccess(): bool
    {
        return Gate::allows('gestionarMundos');
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess() && parent::shouldRegisterNavigation();
    }

    /** @return array<string, mixed> */
    public function getViewData(): array
    {
        Gate::authorize('gestionarMundos');
        $loader = app(DemoWorldLoader::class);
        $mundos = [];
        foreach ($loader->listWorlds() as $id) {
            try {
                $config = $loader->load($id);
                $compatible = true;
                try {
                    app(CargaMundo::class)->validarDestino($id);
                } catch (\Throwable) {
                    $compatible = false;
                }
                $mundos[] = [
                    'id' => $id, 'nombre' => $config['meta']['nombre'], 'descripcion' => $config['meta']['descripcion'],
                    'finalidad' => $config['meta']['finalidad'], 'etiqueta' => $config['etiqueta'],
                    'requisitos' => $config['requiere'], 'municipio' => $config['municipio'], 'valido' => true,
                    'compatible' => $compatible, 'cargado' => DB::table('demo_mundos')->where('identidad', $id)->exists(),
                ];
            } catch (\InvalidArgumentException) {
                $mundos[] = ['id' => $id, 'nombre' => $id, 'descripcion' => 'Definición YAML no válida.', 'valido' => false];
            }
        }
        $destino = null;
        try {
            $destino = app(DestinoMundos::class)->identidad();
        } catch (\Throwable) {
            // No se ofrecen operaciones globales cuando el destino no es verificable.
        }
        $estado = $this->estadoOperaciones();

        return [
            'mundos' => $mundos, 'puntos' => $this->puntos(), 'destino' => $destino,
            'habilitada' => $estado['habilitada'], 'ocupada' => $estado['ocupada'],
            'solicitudes' => array_slice($estado['solicitudes'], 0, self::LIMITE_SOLICITUDES),
        ];
    }

    /** @return array<Action> */
    protected function getHeaderActions(): array
    {
        Gate::authorize('gestionarMundos');
        $loader = app(DemoWorldLoader::class);
        foreach ($loader->listWorlds() as $id) {
            try {
                $loader->load($id);
            } catch (\InvalidArgumentException) {
                continue;
            }
            $this->cacheAction($this->accionMundo($id, 'validar', 'Validar'));
            $this->cacheAction($this->accionMundo($id, 'simular', 'Simular'));
            $this->cacheAction($this->accionMundo($id, 'cargar', 'Añadir o completar'));
        }
        if ($this->estadoOperaciones()['habilitada']) {
            $this->cacheAction($this->accionCrearPunto());
            $this->cacheAction($this->accionRestaurar(false));
            $this->cacheAction($this->accionRestaurar(true));
        }

        return [];
    }

    private function accionMundo(string $id, string $accion, string $etiqueta): Action
    {
        $accionFilament = Action::make("{$accion}_{$id}")
            ->label($etiqueta)->authorize(fn (): bool => static::canAccess())
            ->disabled(fn (): bool => $this->ocupada())
            ->action(fn () => $this->solicitar($accion, $id));
        if ($accion === 'cargar') {
            $accionFilament->requiresConfirmation()
                ->modalDescription('Se añadirán las claves nuevas del mundo conservando los datos y modificaciones existentes. La solicitud se ejecutará en segundo plano.')
                ->modalSubmitActionLabel('Añadir o completar');
        }

        return $accionFilament;
    }

    private function accionCrearPunto(): Action
    {
        return Action::make('crear_punto')->label('Guardar punto')
            ->authorize(fn (): bool => static::canAccess())->disabled(fn (): bool => $this->ocupada())
            ->schema([
                TextInput::make('nombre')->label('Nombre del punto')->required()->regex('/^[a-z0-9][a-z0-9._-]*$/'),
                Checkbox::make('limpia')->label('Punto limpio'),
                Checkbox::make('certificada')->label('Certificar que el punto limpio contiene exclusivamente la configuración de partida'),
            ])
            ->action(fn (array $data) => $this->solicitar('crear', punto: $data['nombre'], limpia: (bool) ($data['limpia'] ?? false), certificada: (bool) ($data['certificada'] ?? false)));
    }

    private function accionRestaurar(bool $reemplazar): Action
    {
        $campos = [
            Select::make('punto')->label('Punto de restauración')->options(fn () => $this->opcionesPuntos($reemplazar))->required(),
            TextInput::make('confirmacion')->label('Escribir el nombre del punto para confirmar')->required(),
        ];
        if ($reemplazar) {
            $campos[] = Select::make('mundo')->label('Mundo que se cargará')->options(fn () => $this->opcionesMundos())->required();
        }

        return Action::make($reemplazar ? 'reemplazar_mundo' : 'restaurar_punto')
            ->label($reemplazar ? 'Reemplazar todos los mundos' : 'Restaurar punto')
            ->authorize(fn (): bool => static::canAccess())->disabled(fn (): bool => $this->ocupada())
            ->color('danger')->schema($campos)
            ->modalDescription('La restauración afecta a toda la base y sus ficheros. Se perderán todos los datos y cambios de configuración posteriores al punto elegido. Se guardará un punto de recuperación antes de modificar el entorno.')
            ->modalSubmitActionLabel($reemplazar ? 'Reemplazar todos los mundos' : 'Restaurar punto')
            ->action(fn (array $data) => $this->solicitar($reemplazar ? 'reemplazar' : 'restaurar', $data['mundo'] ?? null, $data['punto'], $data['confirmacion']));
    }

    private function solicitar(string $accion, ?string $mundo = null, ?string $punto = null, string $confirmacion = '', bool $limpia = false, bool $certificada = false): void
    {
        Gate::authorize('gestionarMundos');
        $actor = auth()->user();
        abort_unless($actor instanceof User, 403);
        try {
            app(SolicitudesMundos::class)->solicitar($actor, $accion, $mundo, $punto, $confirmacion, $limpia, $certificada);
            Notification::make()->title('Solicitud registrada')->body('El resultado estará disponible en esta página.')->success()->send();
        } catch (AuthorizationException) {
            Notification::make()->title('No se pudo registrar la solicitud')->body('No tienes autorización para esta operación.')->danger()->send();
        } catch (\RuntimeException|\InvalidArgumentException $e) {
            $mensaje = $this->mensajeSeguro($e->getMessage());
            Notification::make()->title('No se pudo registrar la solicitud')->body($mensaje)->danger()->send();
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('No se pudo registrar la solicitud')->body('Comprueba la selección, la confirmación y si hay otra operación en curso.')->danger()->send();
        }
    }

    private function mensajeSeguro(string $mensaje): string
    {
        if (preg_match('~(?:^|[\s("\'])/(?:[^\s"\']+)~', $mensaje) === 1 || preg_match('~\b[A-Za-z]:[\\\\/]~', $mensaje) === 1) {
            return 'Comprueba la selección, la confirmación y si hay otra operación en curso.';
        }

        return $mensaje;
    }

    private function ocupada(): bool
    {
        return $this->estadoOperaciones()['ocupada'];
    }

    /** @return array{solicitudes: list<array<string, mixed>>, ocupada: bool, habilitada: bool} */
    private function estadoOperaciones(): array
    {
        if ($this->estadoOperaciones !== null) {
            return $this->estadoOperaciones;
        }

        $solicitudes = [];
        $ocupada = false;
        try {
            $solicitudes = app(SolicitudesMundos::class)->listar();
            $ocupada = collect($solicitudes)->contains(fn (array $solicitud): bool => in_array($solicitud['estado'] ?? null, ['pendiente', 'en_curso'], true));
            $ocupada = $ocupada || app(ExclusionOperaciones::class)->hayPendiente(app(DestinoMundos::class)->recursos());
        } catch (\Throwable) {
            $ocupada = true;
        }

        try {
            app(DestinoMundos::class)->exigirHabilitado();
            $habilitada = true;
        } catch (\Throwable) {
            $habilitada = false;
        }

        return $this->estadoOperaciones = [
            'solicitudes' => $solicitudes,
            'ocupada' => $ocupada,
            'habilitada' => $habilitada,
        ];
    }

    /** @return list<array<string, mixed>> */
    private function puntos(): array
    {
        try {
            return app(GestorInstantaneas::class)->listar();
        } catch (\Throwable) {
            return [];
        }
    }

    /** @return array<string, string> */
    private function opcionesPuntos(bool $limpios): array
    {
        $huella = app(DestinoMundos::class)->huella();
        $opciones = [];
        foreach ($this->puntos() as $punto) {
            if (($punto['huella_destino'] ?? null) === $huella && (! $limpios || ($punto['tipo'] === 'limpia' && $punto['certificada']))) {
                $opciones[$punto['nombre']] = $punto['nombre'].' · '.$punto['tipo'].' · '.$punto['fecha'];
            }
        }

        return $opciones;
    }

    /** @return array<string, string> */
    private function opcionesMundos(): array
    {
        $loader = app(DemoWorldLoader::class);
        $opciones = [];
        foreach ($loader->listWorlds() as $id) {
            try {
                $opciones[$id] = $loader->load($id)['meta']['nombre'];
            } catch (\InvalidArgumentException) {
                continue;
            }
        }

        return $opciones;
    }
}
