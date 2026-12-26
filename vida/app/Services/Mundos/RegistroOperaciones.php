<?php

namespace App\Services\Mundos;

use Database\Seeders\Demo\FueraDeProduccion;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use RuntimeException;

/** Contabilidad de operaciones de mundos conservada fuera de la base y los ficheros restaurados. */
final class RegistroOperaciones
{
    /** Estados finales: al guardarlos se anota `fin`, la fecha de la que cuenta la retención (LHF-10). */
    public const ESTADOS_FINALES = ['completada', 'fallida', 'recuperada', 'rechazada'];

    public function __construct(
        private readonly DestinoMundos $destino,
        private readonly EscrituraAtomicaJson $escrituraJson,
    ) {}

    /** @param array<string, mixed> $registro */
    public function guardar(array $registro): void
    {
        FueraDeProduccion::exigir(self::class);
        if (in_array($registro['estado'] ?? null, self::ESTADOS_FINALES, true)) {
            $registro['fin'] ??= now()->toIso8601String();
        }
        $ruta = $this->ruta($registro['id']);
        File::ensureDirectoryExists(dirname($ruta), 0700);
        if (! $this->escrituraJson->escribir($ruta, $registro)) {
            throw new RuntimeException('No se pudo conservar el resultado de la operación.');
        }
    }

    /** @return array<string, mixed>|null */
    public function obtener(string $id): ?array
    {
        FueraDeProduccion::exigir(self::class);
        $ruta = $this->ruta($id);
        if (! File::exists($ruta)) {
            return null;
        }

        $registro = json_decode(File::get($ruta), true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($registro) || ($registro['id'] ?? null) !== $id) {
            throw new RuntimeException('El resultado guardado no es válido.');
        }

        return $registro;
    }

    private function ruta(string $id): string
    {
        if (! Str::isUuid($id)) {
            throw new RuntimeException('Identidad de operación inválida.');
        }

        return $this->destino->control().'/resultados/'.$id.'.json';
    }
}
