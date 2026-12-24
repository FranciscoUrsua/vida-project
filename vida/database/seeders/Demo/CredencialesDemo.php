<?php

namespace Database\Seeders\Demo;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Contraseñas de los usuarios que crean los mundos de demo y de prueba.
 *
 * El repositorio es público: las contraseñas viven en un fichero local que git ignora
 * (`credenciales-demo.json`, objeto JSON usuario → contraseña). La plantilla del repositorio
 * (`credenciales-demo.example.json`) solo lleva las claves. A un usuario sin contraseña se le
 * genera una, que se guarda en el fichero con `guardar()` y se muestra una sola vez: quien
 * carga el mundo llama a `guardar()` antes de confirmar la transacción y enseña `nuevas()`
 * después, para que una carga fallida o simulada no deje contraseñas en la salida ni en el log.
 */
final class CredencialesDemo
{
    public const FICHERO = 'seeders/worlds/credenciales-demo.json';

    public const PLANTILLA = 'seeders/worlds/credenciales-demo.example.json';

    public const CABECERA_NUEVAS = 'Contraseñas nuevas (solo se muestran ahora; guardadas en el fichero local de credenciales):';

    private readonly string $ruta;

    /** @var array<string, string>|null */
    private ?array $contrasenas = null;

    /** @var array<string, string> */
    private array $nuevas = [];

    private ?string $contenidoAnterior = null;

    private bool $escrito = false;

    public function __construct(?string $ruta = null)
    {
        $this->ruta = $ruta ?? database_path(self::FICHERO);
    }

    public function ruta(): string
    {
        return $this->ruta;
    }

    /** Contraseña del usuario: la del fichero local o, si no la tiene, una nueva aleatoria. */
    public function para(string $usuario): string
    {
        FueraDeProduccion::exigir(self::class);

        $this->contrasenas ??= $this->leer();

        if (($this->contrasenas[$usuario] ?? '') === '') {
            $this->contrasenas[$usuario] = Str::password(14, symbols: false);
            $this->nuevas[$usuario] = $this->contrasenas[$usuario];
        }

        return $this->contrasenas[$usuario];
    }

    /** Escribe el fichero local si hay contraseñas nuevas: atómico y con permisos 0600. */
    public function guardar(): void
    {
        if ($this->nuevas === [] || $this->contrasenas === null) {
            return;
        }

        if (is_file($this->ruta)) {
            $anterior = file_get_contents($this->ruta);
            if ($anterior === false) {
                throw new RuntimeException('No se pudo conservar el fichero de credenciales anterior.');
            }
            $this->contenidoAnterior = $anterior;
        }
        $json = json_encode($this->contrasenas, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
        $this->escribir($json);
        $this->escrito = true;
    }

    public function compensar(): void
    {
        if (! $this->escrito) {
            return;
        }
        if ($this->contenidoAnterior !== null) {
            $this->escribir($this->contenidoAnterior);
        } elseif (is_file($this->ruta) && ! unlink($this->ruta)) {
            throw new RuntimeException('No se pudo retirar el fichero nuevo de credenciales.');
        }
        $this->escrito = false;
    }

    private function escribir(string $json): void
    {
        if (! is_dir(dirname($this->ruta)) && ! mkdir(dirname($this->ruta), 0700, true) && ! is_dir(dirname($this->ruta))) {
            throw new RuntimeException("No se puede escribir el fichero de credenciales en {$this->ruta}.");
        }

        $temporal = tempnam(dirname($this->ruta), '.credenciales-');

        if ($temporal === false) {
            throw new RuntimeException("No se puede escribir el fichero de credenciales en {$this->ruta}.");
        }

        if (! chmod($temporal, 0600) || file_put_contents($temporal, $json) !== strlen($json) || ! rename($temporal, $this->ruta)) {
            @unlink($temporal);

            throw new RuntimeException("No se puede escribir el fichero de credenciales en {$this->ruta}.");
        }

    }

    /**
     * Contraseñas generadas en esta carga, para mostrarlas una vez.
     *
     * @return array<string, string>
     */
    public function nuevas(): array
    {
        return $this->nuevas;
    }

    /**
     * Líneas para la salida del comando: la cabecera y una por usuario nuevo; vacío si no hay.
     *
     * @return list<string>
     */
    public function lineasNuevas(): array
    {
        if ($this->nuevas === []) {
            return [];
        }

        $lineas = [self::CABECERA_NUEVAS];
        foreach ($this->nuevas as $usuario => $contrasena) {
            $lineas[] = "  {$usuario}: {$contrasena}";
        }

        return $lineas;
    }

    /**
     * Sin fichero local se parte de la plantilla; un fichero local ilegible para la carga
     * en vez de sobrescribirse, porque perdería las contraseñas que guarda.
     *
     * @return array<string, string>
     */
    private function leer(): array
    {
        $ruta = is_file($this->ruta) ? $this->ruta : database_path(self::PLANTILLA);

        if (! is_file($ruta)) {
            return [];
        }

        $datos = json_decode((string) file_get_contents($ruta), true);

        if (! is_array($datos)) {
            throw new RuntimeException("El fichero de credenciales {$ruta} no es un objeto JSON válido.");
        }

        $contrasenas = [];
        foreach ($datos as $usuario => $contrasena) {
            if (! is_string($usuario) || ! is_string($contrasena)) {
                throw new RuntimeException("El fichero de credenciales {$ruta} debe ser un objeto usuario → contraseña (textos).");
            }
            $contrasenas[$usuario] = $contrasena;
        }

        return $contrasenas;
    }
}
