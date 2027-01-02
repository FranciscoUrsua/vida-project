<?php

namespace App\Services\Api;

use InvalidArgumentException;
use RuntimeException;

class GeneradorSeudonimos
{
    /** @var array<string, string> */
    private const PREFIJOS = [
        'ciudadano' => 'CIU-',
        'profesional' => 'PRO-',
        'hecho' => 'HEC-',
    ];

    public function validarClave(): void
    {
        $this->clave();
    }

    public function generar(string $tipo, string $identidadCanonica, string $dominioVinculacion, int $versionClave): string
    {
        if (! isset(self::PREFIJOS[$tipo])
            || trim($identidadCanonica) === ''
            || trim($identidadCanonica) !== $identidadCanonica
            || str_contains($identidadCanonica, "\0")
            || trim($dominioVinculacion) === ''
            || preg_match('/^[a-z0-9._:-]+$/', $dominioVinculacion) !== 1
            || $versionClave < 1) {
            throw new InvalidArgumentException('El tipo, identidad, dominio y versión de clave deben ser válidos.');
        }

        $clave = $this->clave();

        $mensaje = implode("\0", [
            'vida360:seudonimo:v1',
            $tipo,
            trim($dominioVinculacion),
            (string) $versionClave,
            $identidadCanonica,
        ]);
        $digest = hash_hmac('sha256', $mensaje, $clave);

        return self::PREFIJOS[$tipo].substr($digest, 0, 32);
    }

    private function clave(): string
    {
        $clave = (string) config('app.pseudonym_key');
        if (str_starts_with($clave, 'base64:')) {
            $decodificada = base64_decode(substr($clave, 7), true);
            $clave = $decodificada === false ? '' : $decodificada;
        } elseif (preg_match('/^[a-f0-9]{64}$/i', $clave) === 1) {
            $decodificada = hex2bin($clave);
            $clave = $decodificada === false ? '' : $decodificada;
        }

        if (strlen($clave) < 32) {
            throw new RuntimeException('APP_PSEUDONYM_KEY debe contener al menos 256 bits y no puede estar vacía.');
        }

        return $clave;
    }
}
