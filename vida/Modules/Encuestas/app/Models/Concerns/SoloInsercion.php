<?php

namespace Modules\Encuestas\Models\Concerns;

use Illuminate\Support\Str;
use LogicException;

/**
 * Respuesta de encuesta: identificador UUID v4 (aleatorio; no el v7 de HasUuids, que delataría el
 * orden de grabación, RN-05) y de solo inserción (RN-12). La BD lo refuerza con un trigger.
 */
trait SoloInsercion
{
    public static function bootSoloInsercion(): void
    {
        static::creating(function (self $modelo): void {
            $modelo->setAttribute($modelo->getKeyName(), (string) Str::uuid());
        });
        static::updating(fn () => throw new LogicException('Una respuesta de encuesta guardada no se modifica (RN-12).'));
        static::deleting(fn () => throw new LogicException('Una respuesta de encuesta guardada no se borra (RN-12).'));
    }

    public function initializeSoloInsercion(): void
    {
        $this->incrementing = false;
        $this->keyType = 'string';
        $this->timestamps = false;
    }
}
