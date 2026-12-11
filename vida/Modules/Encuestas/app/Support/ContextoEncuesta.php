<?php

namespace Modules\Encuestas\Support;

use DomainException;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Prestaciones\Models\Prestacion;

/**
 * Contexto opcional de una hoja o una respuesta (RN-06, §4 del diseño): una prestación del
 * catálogo efectivo del centro (tipo menos exclusiones) o una actividad vigente del centro, nunca
 * las dos. Lo comparten la impresión y la grabación.
 */
final class ContextoEncuesta
{
    private function __construct(
        public readonly ?Prestacion $prestacion,
        public readonly ?Actividad $actividad,
    ) {}

    /** @throws DomainException */
    public static function validar(Centro $centro, ?int $prestacionId, ?int $actividadId): self
    {
        if ($prestacionId !== null && $actividadId !== null) {
            throw new DomainException('Indica una prestación o una actividad, no las dos.');
        }

        $prestacion = null;
        if ($prestacionId !== null) {
            $prestacion = app(ConfiguracionEfectivaCentro::class)->prestaciones($centro)->firstWhere('id', $prestacionId)
                ?? throw new DomainException('La prestación no está en el catálogo del centro.');
        }

        $actividad = null;
        if ($actividadId !== null) {
            $actividad = $centro->actividades()->activas()->whereKey($actividadId)->first()
                ?? throw new DomainException('La actividad no es una actividad vigente del centro.');
        }

        return new self($prestacion, $actividad);
    }

    public function nombre(): ?string
    {
        return $this->prestacion->nombre ?? $this->actividad?->nombre;
    }
}
