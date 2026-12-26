<?php

namespace App\Services\Instantaneas;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/** Prepara, intercambia y descarta las carpetas y credenciales de una instantánea. */
final class AlmacenCarpetasInstantanea
{
    public function empaquetar(string $ruta, string $fichero): void
    {
        $resultado = Process::timeout(1800)->run([
            $this->binario('tar'), '-czf', $fichero, '-C', dirname($ruta), basename($ruta),
        ]);
        if ($resultado->failed()) {
            throw new FalloTecnicoInstantaneaException("No se ha podido empaquetar {$ruta}: ".trim($resultado->errorOutput()));
        }
    }

    /**
     * Desempaqueta las carpetas junto a las actuales sin tocarlas; si falla, descarta lo preparado.
     *
     * @param array<string, mixed> $manifiesto
     *
     * @return array<string, string> Carpeta desempaquetada por carpeta de destino.
     */
    public function prepararCarpetas(string $carpetaPunto, array $manifiesto): array
    {
        $preparadas = [];
        try {
            /** @var array<string, string> $carpetas */
            $carpetas = $manifiesto['carpetas'];
            foreach ($carpetas as $clave => $ruta) {
                $temporal = $ruta.'.restaurando-'.Str::uuid();
                File::ensureDirectoryExists($temporal, 0700);
                $preparadas[$ruta] = $temporal;
                $archivo = $carpetaPunto."/{$clave}.tar.gz";
                $lista = Process::timeout(1800)->run([$this->binario('tar'), '-tzf', $archivo]);
                $tipos = Process::timeout(1800)->run([$this->binario('tar'), '-tvzf', $archivo]);
                if ($lista->failed() || $tipos->failed()) {
                    throw new FalloTecnicoInstantaneaException("No se ha podido desempaquetar {$clave}.tar.gz.");
                }
                foreach (explode("\n", trim($lista->output())) as $entrada) {
                    if (! str_starts_with($entrada, basename($ruta).'/') || in_array('..', explode('/', $entrada), true)) {
                        throw new InstantaneaException('El archivo contiene rutas fuera de la carpeta esperada.');
                    }
                }
                foreach (explode("\n", trim($tipos->output())) as $entrada) {
                    if (! str_starts_with($entrada, '-') && ! str_starts_with($entrada, 'd')) {
                        throw new InstantaneaException('El archivo contiene enlaces o entradas especiales no admitidas.');
                    }
                }
                $resultado = Process::timeout(1800)->run([
                    $this->binario('tar'), '-xzf', $archivo, '-C', $temporal,
                ]);
                if ($resultado->failed()) {
                    throw new FalloTecnicoInstantaneaException("No se ha podido desempaquetar {$clave}.tar.gz: ".trim($resultado->errorOutput()));
                }
                if (! File::isDirectory($temporal.'/'.basename($ruta))) {
                    throw new FalloTecnicoInstantaneaException("{$clave}.tar.gz no contiene la carpeta ".basename($ruta).'.');
                }
            }
        } catch (\Throwable $e) {
            $this->descartar($preparadas);

            throw $e;
        }

        return $preparadas;
    }

    /**
     * Cambia cada carpeta por la desempaquetada; aparta la actual hasta que la nueva está en su sitio.
     *
     * @param array<string, string> $preparadas
     */
    public function descartar(array $preparadas): void
    {
        foreach ($preparadas as $temporal) {
            File::deleteDirectory($temporal);
        }
    }

    /** @param array<string, string> $preparadas */
    public function intercambiarCarpetas(array $preparadas): void
    {
        foreach ($preparadas as $ruta => $temporal) {
            $apartada = $ruta.'.anterior-'.getmypid();
            File::deleteDirectory($apartada);
            if (File::isDirectory($ruta) && ! rename($ruta, $apartada)) {
                throw new FalloTecnicoInstantaneaException("No se ha podido apartar {$ruta}.");
            }
            if (! rename($temporal.'/'.basename($ruta), $ruta)) {
                if (File::isDirectory($apartada)) {
                    rename($apartada, $ruta);
                }

                throw new FalloTecnicoInstantaneaException("No se ha podido poner en su sitio {$ruta}.");
            }
            File::deleteDirectory($temporal);
            File::deleteDirectory($apartada);
        }
    }

    /**
     * @param array<string, mixed> $manifiesto
     */
    public function restaurarCredenciales(string $ruta, string $carpetaPunto, array $manifiesto, string $ficheroCredenciales): void
    {
        if (! $manifiesto['credenciales']) {
            if (is_file($ruta) && ! unlink($ruta)) {
                throw new FalloTecnicoInstantaneaException('No se pudo retirar el fichero posterior de credenciales.');
            }

            return;
        }
        $temporal = $ruta.'.restaurando-'.Str::uuid();
        $fichero = $carpetaPunto.'/'.$ficheroCredenciales;
        if (! File::copy($fichero, $temporal) || ! chmod($temporal, 0600) || ! rename($temporal, $ruta)
            || hash_file('sha256', $ruta) !== $manifiesto['ficheros'][$ficheroCredenciales]['sha256']) {
            File::delete($temporal);
            throw new FalloTecnicoInstantaneaException('No se pudo recuperar el fichero de credenciales.');
        }
    }

    private function binario(string $nombre): string
    {
        return (string) config("vida.instantaneas.binarios.{$nombre}", $nombre);
    }
}
