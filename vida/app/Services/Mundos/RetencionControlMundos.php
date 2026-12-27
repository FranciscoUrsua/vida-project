<?php

namespace App\Services\Mundos;

use Carbon\CarbonImmutable;
use Database\Seeders\Demo\FueraDeProduccion;
use Illuminate\Support\Str;

/**
 * Retención del registro de control de mundos (DS-2026-12-25-01, LHF-10): las solicitudes
 * completadas o fallidas se conservan 30 días y los resultados completados o fallidos, 90,
 * contados desde su fecha de fin. Los resultados anteriores a LHF-10 no la tienen: cuentan desde su
 * `fecha` (DS-2026-12-26-03). Todo lo demás se conserva: solicitudes pendientes, en curso o
 * interrumpidas, resultados en preparación, en restauración o con la recuperación pendiente,
 * estados desconocidos, solicitudes sin fecha de fin, fechas que no se pueden leer, registros
 * ilegibles y el resultado de una solicitud que no ha terminado. No toca instantáneas, puntos de
 * recuperación ni la barrera de operación pendiente.
 *
 * Trabaja con la exclusión del destino y el candado de las solicitudes, para no cruzarse con el
 * procesador, la carga, la creación ni la restauración; si hay una operación pendiente de
 * verificar, la exclusión la rechaza y no se borra nada. Solo borra ficheros `<uuid>.json`
 * regulares de las dos carpetas del control, sin seguir enlaces.
 */
final class RetencionControlMundos
{
    public const DIAS_SOLICITUDES = 30;

    public const DIAS_RESULTADOS = 90;

    /**
     * Subconjunto intencionado de `RegistroOperaciones::ESTADOS_FINALES`: `recuperada` y `rechazada`
     * también son finales, pero se conservan (DS-2026-12-26-03).
     */
    public const ESTADOS_PURGABLES = ['completada', 'fallida'];

    public function __construct(
        private readonly DestinoMundos $destino,
        private readonly ExclusionOperaciones $exclusion,
        private readonly SolicitudesMundos $solicitudes,
    ) {}

    /**
     * @return array<string, array{examinados: int, elegibles: int, borrados: int, conservados: int, ilegibles: int, fallos: int}>
     */
    public function purgar(bool $aplicar): array
    {
        FueraDeProduccion::exigir(self::class);
        $control = $this->destino->control();

        return $this->exclusion->ejecutar(
            $this->destino->recursos(),
            fn () => $this->solicitudes->conCandado(fn (): array => $this->purgarBloqueado($control, $aplicar)),
        );
    }

    /** @return array<string, array{examinados: int, elegibles: int, borrados: int, conservados: int, ilegibles: int, fallos: int}> */
    private function purgarBloqueado(string $control, bool $aplicar): array
    {
        $ahora = CarbonImmutable::now();
        $solicitudes = $this->leer($control, 'solicitudes');
        // El resultado de una solicitud que no ha terminado (o que no se ha podido leer) se conserva
        $sinTerminar = $solicitudes['ilegibles'];
        foreach ($solicitudes['registros'] as $id => $registro) {
            if (! in_array($registro['estado'] ?? null, self::ESTADOS_PURGABLES, true)) {
                $sinTerminar[$id] = true;
            }
        }
        $resultados = $this->leer($control, 'resultados');
        foreach ($resultados['registros'] as $id => $registro) {
            $resultados['registros'][$id]['fin'] = $registro['fin'] ?? $registro['fecha'] ?? null;
        }

        return [
            'solicitudes' => $this->aplicar($solicitudes, $ahora->subDays(self::DIAS_SOLICITUDES), [], $aplicar),
            'resultados' => $this->aplicar($resultados, $ahora->subDays(self::DIAS_RESULTADOS), $sinTerminar, $aplicar),
        ];
    }

    /**
     * @param array{registros: array<string, array<mixed>>, rutas: array<string, string>, ilegibles: array<string, true>, examinados: int} $leidos
     * @param array<string, true> $protegidos
     *
     * @return array{examinados: int, elegibles: int, borrados: int, conservados: int, ilegibles: int, fallos: int}
     */
    private function aplicar(array $leidos, CarbonImmutable $limite, array $protegidos, bool $aplicar): array
    {
        $ilegibles = count($leidos['ilegibles']);
        $informe = ['examinados' => $leidos['examinados'], 'elegibles' => 0, 'borrados' => 0, 'conservados' => $ilegibles, 'ilegibles' => $ilegibles, 'fallos' => 0];
        foreach ($leidos['registros'] as $id => $registro) {
            if (isset($protegidos[$id]) || ! $this->vencido($registro, $limite)) {
                $informe['conservados']++;

                continue;
            }
            $informe['elegibles']++;
            if (! $aplicar) {
                continue;
            }
            $ruta = $leidos['rutas'][$id];
            // Se vuelve a comprobar justo antes de borrar: sigue siendo un fichero regular, no un enlace
            if (is_link($ruta) || ! is_file($ruta) || ! @unlink($ruta)) {
                $informe['fallos']++;

                continue;
            }
            $informe['borrados']++;
        }

        return $informe;
    }

    /** @param array<mixed> $registro */
    private function vencido(array $registro, CarbonImmutable $limite): bool
    {
        if (! in_array($registro['estado'] ?? null, self::ESTADOS_PURGABLES, true) || ! is_string($registro['fin'] ?? null)) {
            return false;
        }
        try {
            $fin = CarbonImmutable::parse($registro['fin']);
        } catch (\Throwable) {
            return false;
        }

        return $fin->lessThan($limite);
    }

    /**
     * Registros `<uuid>.json` de una carpeta del control. Los ilegibles, los enlaces y los que no
     * dicen su propia identidad se cuentan como ilegibles y se conservan.
     *
     * @return array{registros: array<string, array<mixed>>, rutas: array<string, string>, ilegibles: array<string, true>, examinados: int}
     */
    private function leer(string $control, string $nombre): array
    {
        $leidos = ['registros' => [], 'rutas' => [], 'ilegibles' => [], 'examinados' => 0];
        $carpeta = $control.'/'.$nombre;
        if (! is_dir($carpeta)) {
            return $leidos;
        }
        $raiz = realpath($control);
        if (is_link($control) || is_link($carpeta) || $raiz === false || realpath($carpeta) !== $raiz.'/'.$nombre) {
            throw new RechazoOperacionMundosException('La carpeta de control de mundos no es una ruta local directa; no se purga.');
        }
        foreach (scandir($carpeta) ?: [] as $fichero) {
            if (! str_ends_with($fichero, '.json') || ! Str::isUuid($id = substr($fichero, 0, -5))) {
                continue;
            }
            $leidos['examinados']++;
            $ruta = $carpeta.'/'.$fichero;
            $registro = is_link($ruta) || ! is_file($ruta) ? null : json_decode((string) @file_get_contents($ruta), true);
            if (! is_array($registro) || ($registro['id'] ?? null) !== $id) {
                $leidos['ilegibles'][$id] = true;

                continue;
            }
            $leidos['registros'][$id] = $registro;
            $leidos['rutas'][$id] = $ruta;
        }

        return $leidos;
    }
}
