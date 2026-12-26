<?php

namespace App\Services\Mundos;

use App\Models\User;
use App\Services\Instantaneas\FalloTecnicoInstantaneaException;
use App\Services\Instantaneas\GestorInstantaneas;
use App\Services\Instantaneas\InstantaneaException;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Demo\FueraDeProduccion;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/** DS-2026-12-23-07: estado de solicitudes fuera de la base y las carpetas restauradas. */
final class SolicitudesMundos
{
    public function __construct(
        private readonly DestinoMundos $destino,
        private readonly ExclusionOperaciones $exclusion,
        private readonly DemoWorldLoader $loader,
        private readonly CargaMundo $carga,
        private readonly GestorInstantaneas $instantaneas,
        private readonly EscrituraAtomicaJson $escrituraJson,
    ) {}

    /** @return list<array<string, mixed>> */
    public function listar(): array
    {
        FueraDeProduccion::exigir(self::class);
        $registros = [];
        foreach (glob($this->carpeta().'/*.json') ?: [] as $ruta) {
            if (! Str::isUuid(pathinfo($ruta, PATHINFO_FILENAME))) {
                continue;
            }
            $registro = json_decode(File::get($ruta), true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($registro) || ($registro['id'] ?? null).'.json' !== basename($ruta)) {
                throw new RuntimeException('Hay un registro de operación ilegible.');
            }
            $registros[] = $registro;
        }
        usort($registros, fn (array $a, array $b) => strcmp($b['fecha'], $a['fecha']));

        return $registros;
    }

    public function ocupada(): bool
    {
        return collect($this->listar())->contains(fn (array $r) => in_array($r['estado'], ['pendiente', 'en_curso'], true))
            || $this->exclusion->hayPendiente($this->destino->recursos());
    }

    public function solicitar(User $actor, string $accion, ?string $mundo = null, ?string $punto = null, string $confirmacion = '', bool $limpia = false, bool $certificada = false): string
    {
        Gate::forUser($actor)->authorize('gestionarMundos');
        if (! in_array($accion, ['validar', 'simular', 'cargar', 'crear', 'restaurar', 'reemplazar'], true)) {
            throw new RechazoOperacionMundosException('Operación no admitida.');
        }
        if (in_array($accion, ['validar', 'simular', 'cargar', 'reemplazar'], true)) {
            $this->loader->load((string) $mundo);
        }
        if (in_array($accion, ['crear', 'restaurar', 'reemplazar'], true)) {
            $this->destino->exigirHabilitado();
            $this->instantaneas->carpeta((string) $punto);
            if ($accion === 'crear') {
                if ($limpia && ! $certificada) {
                    throw new RechazoOperacionMundosException('Certifica expresamente que el punto limpio está preparado.');
                }
            } else {
                if ($confirmacion !== $punto) {
                    throw new RechazoOperacionMundosException('Escribe el nombre del punto para confirmar la pérdida global de datos.');
                }
                $manifiesto = $this->instantaneas->manifiesto((string) $punto);
                if (($manifiesto['huella_destino'] ?? null) !== $this->destino->huella()
                    || ($accion === 'reemplazar' && ($manifiesto['tipo'] ?? null) !== 'limpia')) {
                    throw new RechazoOperacionMundosException('El punto elegido no es compatible con esta operación.');
                }
            }
        }

        return $this->conCandado(function () use ($actor, $accion, $mundo, $punto, $limpia, $certificada): string {
            if ($this->ocupada()) {
                throw new RechazoOperacionMundosException('Hay una operación pendiente o en curso.');
            }
            $id = (string) Str::uuid();
            $this->escribir([
                'id' => $id, 'fecha' => now()->toIso8601String(), 'solicitante' => $actor->id,
                'identidad_solicitante' => hash('sha256', $actor->email), 'destino' => $this->destino->huella(),
                'accion' => $accion, 'mundo' => $mundo, 'punto' => $punto, 'limpia' => $limpia,
                'certificada' => $certificada, 'confirmada' => in_array($accion, ['restaurar', 'reemplazar'], true), 'estado' => 'pendiente', 'resultado' => [],
            ]);

            return $id;
        });
    }

    /** Ejecuta una única solicitud pendiente. El resultado sobrevive a una restauración de la BD. */
    public function procesar(): bool
    {
        FueraDeProduccion::exigir(self::class);
        if (! File::isDirectory($this->carpeta())) {
            return false;
        }
        $solicitudPreparada = null;
        try {
            $registro = $this->conCandado(function () use (&$solicitudPreparada): ?array {
                $registros = collect($this->listar());
                $enCurso = $registros->firstWhere('estado', 'en_curso');
                if ($enCurso !== null) {
                    if (($enCurso['ejecutor'] ?? '') === hash('sha256', (string) gethostname()) && is_int($enCurso['pid'] ?? null)
                        && function_exists('posix_kill') && ! posix_kill($enCurso['pid'], 0)) {
                        $enCurso['estado'] = 'interrumpida';
                        $enCurso['fin'] = now()->toIso8601String();
                        $enCurso['resultado'] = ['mensaje' => 'El ejecutor terminó sin confirmar el resultado. Verifica el destino y el punto de recuperación antes de continuar.'];
                        $solicitudPreparada = $enCurso;
                        $this->escribir($enCurso);
                    }

                    return null;
                }
                $pendiente = $registros->last(fn (array $r) => $r['estado'] === 'pendiente');
                if ($pendiente === null) {
                    return null;
                }
                $pendiente['estado'] = 'en_curso';
                $pendiente['inicio'] = now()->toIso8601String();
                $pendiente['pid'] = getmypid();
                $pendiente['ejecutor'] = hash('sha256', (string) gethostname());
                $solicitudPreparada = $pendiente;
                $this->escribir($pendiente);

                return $pendiente;
            });
        } catch (\Throwable $e) {
            if ($this->esFalloOperativo($e)) {
                $this->registrarFallo($e, $solicitudPreparada['id'] ?? null, $solicitudPreparada['accion'] ?? null);
            }

            throw $e;
        }
        if ($registro === null) {
            return false;
        }
        $actorAnterior = Auth::user();
        try {
            $actor = User::find($registro['solicitante']);
            if ($actor === null || ! hash_equals($registro['identidad_solicitante'], hash('sha256', $actor->email))) {
                throw new AuthorizationException;
            }
            Gate::forUser($actor)->authorize('gestionarMundos');
            if ($registro['destino'] !== $this->destino->huella()) {
                throw new RechazoOperacionMundosException('El destino ha cambiado.');
            }
            Auth::setUser($actor);
            $registro['resultado'] = $this->ejecutar($registro);
            $registro['estado'] = 'completada';
        } catch (\Throwable $e) {
            $registro['estado'] = 'fallida';
            $registro['resultado'] = ['mensaje' => match (true) {
                $e instanceof AuthorizationException => 'La autorización de la solicitud ya no es válida.',
                $e instanceof \InvalidArgumentException => 'La definición del mundo no es válida.',
                $e instanceof InstantaneaException => 'No se pudo completar la operación de instantáneas. Comprueba el destino y el punto elegido.',
                $e instanceof RechazoOperacionMundosException => $this->mensajeSeguro($e->getMessage(), 'No se pudo completar la operación. Comprueba los requisitos del destino y el estado de recuperación.'),
                default => 'No se completó la operación. Comprueba los requisitos del destino y el estado de recuperación.',
            }];
            if ($this->esFalloOperativo($e)) {
                $this->registrarFallo($e, $registro['id'], $registro['accion']);
            }
            $recuperacion = $this->instantaneas->resultado($registro['id']);
            if ($recuperacion !== null) {
                $registro['resultado']['recuperacion'] = $recuperacion;
            }
        } finally {
            $actorAnterior === null ? Auth::forgetUser() : Auth::setUser($actorAnterior);
            $registro['fin'] = now()->toIso8601String();
            try {
                $this->conCandado(fn () => $this->escribir($registro));
            } catch (\Throwable $e) {
                if ($this->esFalloOperativo($e)) {
                    $this->registrarFallo($e, $registro['id'], $registro['accion']);
                }

                throw $e;
            }
        }

        return true;
    }

    /**
     * @param array<string, mixed> $registro
     *
     * @return array<string, mixed>
     */
    private function ejecutar(array $registro): array
    {
        $accion = $registro['accion'];
        $mundo = $registro['mundo'];
        $punto = $registro['punto'];
        if ($accion === 'validar') {
            $this->exclusion->ejecutar($this->destino->recursos(), fn () => $this->carga->validarDestino($mundo));

            return ['mensaje' => 'Definición válida y módulos municipales disponibles.'];
        }
        if ($accion === 'simular' || $accion === 'cargar') {
            return $this->carga->cargar($mundo, $accion === 'simular', idOperacion: $registro['id'])['registrador']->resumen();
        }
        if ($accion === 'crear') {
            $this->instantaneas->crear($punto, false, $registro['limpia'] ? 'limpia' : 'trabajo', $registro['certificada'], $registro['id']);

            return ['mensaje' => 'Punto guardado y verificado.'];
        }
        if ($accion === 'restaurar' || $accion === 'reemplazar') {
            if (($registro['confirmada'] ?? false) !== true) {
                throw new RechazoOperacionMundosException('Falta la confirmación de la restauración.');
            }
            $this->instantaneas->restaurar($punto, $punto, $accion === 'reemplazar' ? $mundo : null, idOperacion: $registro['id']);

            return ['mensaje' => 'Operación global completada.'];
        }

        throw new RechazoOperacionMundosException('Operación no admitida.');
    }

    private function carpeta(): string
    {
        return $this->destino->control().'/solicitudes';
    }

    public function mensajeSeguro(string $mensaje, string $sustituto): string
    {
        if (preg_match('~(?:^|[\s("\'])/(?:[^\s"\']+)~', $mensaje) === 1 || preg_match('~\b[A-Za-z]:[\\\\/]~', $mensaje) === 1) {
            return $sustituto;
        }

        return $mensaje;
    }

    private function esFalloOperativo(\Throwable $excepcion): bool
    {
        while (true) {
            if ($excepcion instanceof FalloTecnicoInstantaneaException) {
                return true;
            }
            if ($excepcion instanceof AuthorizationException || $excepcion instanceof \InvalidArgumentException || $excepcion instanceof RechazoOperacionMundosException) {
                return false;
            }
            if ($excepcion instanceof InstantaneaException) {
                $causa = $excepcion->getPrevious();
                if ($causa === null) {
                    return false;
                }
                $excepcion = $causa;

                continue;
            }

            return true;
        }
    }

    private function registrarFallo(\Throwable $excepcion, ?string $solicitudId, ?string $accion): void
    {
        Log::error('Fallo inesperado al procesar una solicitud de mundos.', [
            'solicitud_id' => $solicitudId,
            'accion' => $accion,
            'exception' => $excepcion,
        ]);
    }

    /** @param array<string, mixed> $registro */
    private function escribir(array $registro): void
    {
        $ruta = $this->carpeta().'/'.$registro['id'].'.json';
        if (! $this->escrituraJson->escribir($ruta, $registro)) {
            throw new RuntimeException('No se pudo guardar el estado de la operación.');
        }
    }

    /**
     * Ejecuta bajo el candado del registro de solicitudes, el mismo que toman solicitar y procesar.
     *
     * @template T
     *
     * @param callable(): T $operacion
     *
     * @return T
     */
    public function conCandado(callable $operacion): mixed
    {
        File::ensureDirectoryExists($this->carpeta(), 0700);
        $fichero = fopen($this->carpeta().'/solicitudes.lock', 'c');
        if ($fichero === false) {
            throw new RuntimeException('No se pudo abrir el registro de solicitudes.');
        }
        try {
            if (! flock($fichero, LOCK_EX)) {
                throw new RuntimeException('No se pudo verificar el registro de solicitudes.');
            }

            return $operacion();
        } finally {
            flock($fichero, LOCK_UN);
            fclose($fichero);
        }
    }
}
