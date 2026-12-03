<?php

namespace Modules\Documentos\Services\Almacenamiento;

use Illuminate\Support\Facades\Log;
use Modules\Documentos\Contracts\ProveedorClavesMaestras;
use Modules\Documentos\Exceptions\ConfiguracionDocumentosException;
use Modules\Documentos\Exceptions\IntegridadDocumentoException;

/**
 * Proveedor de clave maestra local. Cifra las claves de datos con AES-256-GCM.
 *
 * B20: en servidor, la clave se lee de un fichero fuera del repositorio y del `.env`
 * (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`, propiedad de `www-data` y con permisos `0400`).
 * `DOCUMENTOS_CLAVE_MAESTRA` queda para local y tests; en otro entorno funciona, pero
 * deja un aviso en el log. KMS o HSM, en la 1.x.
 *
 * Para rotar, la clave anterior se configura en `DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS`:
 * sigue descifrando lo que cifró hasta que `documentos:rotar-clave` lo vuelve a envolver
 * con la vigente.
 */
class ProveedorClavesLocal implements ProveedorClavesMaestras
{
    private const CIFRADO = 'aes-256-gcm';

    private string $idClaveActual;

    /** @var array<string, string> Claves maestras por identificador: la vigente y las anteriores. */
    private array $claves = [];

    /**
     * @throws ConfiguracionDocumentosException si falta la clave, no se puede leer o no es válida
     */
    public function __construct()
    {
        $fichero = trim((string) config('documentos.clave_maestra_fichero'));

        if ($fichero !== '') {
            $actual = self::decodificar(self::leerFichero($fichero, 'DOCUMENTOS_CLAVE_MAESTRA_FICHERO'), 'DOCUMENTOS_CLAVE_MAESTRA_FICHERO');
        } else {
            $configurada = (string) config('documentos.clave_maestra');
            if ($configurada === '') {
                throw new ConfiguracionDocumentosException('Falta la clave maestra de documentos (DOCUMENTOS_CLAVE_MAESTRA_FICHERO): la custodia de documentos no funciona sin ella.');
            }
            if (! app()->environment(['local', 'testing'])) {
                Log::warning('La clave maestra de documentos se lee de DOCUMENTOS_CLAVE_MAESTRA: fuera de local y tests tiene que estar en un fichero (DOCUMENTOS_CLAVE_MAESTRA_FICHERO).');
            }
            $actual = self::decodificar($configurada, 'DOCUMENTOS_CLAVE_MAESTRA');
        }

        $this->idClaveActual = self::idDe($actual);
        $this->claves[$this->idClaveActual] = $actual;

        foreach (array_filter(array_map('trim', explode(',', (string) config('documentos.claves_anteriores_ficheros')))) as $anterior) {
            $clave = self::decodificar(self::leerFichero($anterior, 'DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS'), 'DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS');
            $this->claves[self::idDe($clave)] = $clave;
        }
    }

    public function idClaveActual(): string
    {
        return $this->idClaveActual;
    }

    /**
     * {@inheritDoc}
     */
    public function cifrarClave(string $claveDatos): array
    {
        $nonce = random_bytes(12);
        $tag = '';
        $cifrada = openssl_encrypt($claveDatos, self::CIFRADO, $this->claves[$this->idClaveActual], OPENSSL_RAW_DATA, $nonce, $tag);

        return [
            'clave_cifrada' => base64_encode($nonce.$tag.$cifrada),
            'id_clave_maestra' => $this->idClaveActual,
        ];
    }

    /**
     * {@inheritDoc}
     *
     * @throws ConfiguracionDocumentosException si la clave la cifró una clave maestra que no está configurada
     * @throws IntegridadDocumentoException si la clave cifrada está alterada
     */
    public function descifrarClave(string $claveCifrada, string $idClaveMaestra): string
    {
        $claveMaestra = $this->claves[$idClaveMaestra]
            ?? throw new ConfiguracionDocumentosException("La clave de datos se cifró con otra clave maestra ({$idClaveMaestra}).");

        $binario = base64_decode($claveCifrada, true);
        $claro = $binario === false || strlen($binario) < 28 ? false : openssl_decrypt(
            substr($binario, 28),
            self::CIFRADO,
            $claveMaestra,
            OPENSSL_RAW_DATA,
            substr($binario, 0, 12),
            substr($binario, 12, 16)
        );

        if ($claro === false) {
            throw new IntegridadDocumentoException('No se ha podido descifrar la clave de datos.');
        }

        return $claro;
    }

    /**
     * Contenido del fichero de una clave. La ruta va al log, nunca al mensaje: la
     * excepción puede acabar delante del usuario.
     *
     * @throws ConfiguracionDocumentosException si no se puede leer
     */
    private static function leerFichero(string $ruta, string $variable): string
    {
        $contenido = is_file($ruta) && is_readable($ruta) ? @file_get_contents($ruta) : false;

        if ($contenido === false) {
            Log::error('No se puede leer el fichero de la clave maestra de documentos.', ['variable' => $variable, 'ruta' => $ruta]);

            throw new ConfiguracionDocumentosException("No se puede leer el fichero de la clave maestra de documentos ({$variable}): comprueba que existe y que el servidor puede leerlo.");
        }

        if ((fileperms($ruta) & 0077) !== 0) {
            Log::warning('El fichero de la clave maestra de documentos es legible por otros usuarios: debe tener permisos 0400.', ['variable' => $variable, 'ruta' => $ruta]);
        }

        return trim($contenido);
    }

    /**
     * @throws ConfiguracionDocumentosException si no es «base64:» y 32 bytes, o coincide con APP_KEY
     */
    private static function decodificar(string $valor, string $origen): string
    {
        $clave = str_starts_with($valor, 'base64:') ? base64_decode(substr($valor, 7), true) : false;

        if ($clave === false || strlen($clave) !== 32) {
            throw new ConfiguracionDocumentosException("La clave maestra de documentos ({$origen}) debe ser «base64:» seguido de 32 bytes en base64.");
        }

        if (hash_equals($valor, (string) config('app.key'))) {
            throw new ConfiguracionDocumentosException("La clave maestra de documentos ({$origen}) no puede ser igual a APP_KEY.");
        }

        return $clave;
    }

    /** Identifica la clave sin revelarla. */
    private static function idDe(string $clave): string
    {
        return 'local-'.substr(hash('sha256', $clave), 0, 16);
    }
}
