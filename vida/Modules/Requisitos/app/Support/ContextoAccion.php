<?php

namespace Modules\Requisitos\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Requisitos\Enums\AccionRequisito;

/**
 * Dónde y cuándo ocurre una acción. El centro que cuenta es el de la acción (el de la actividad, el
 * del plan, el de la cita), no el de la UO del profesional (§7.1 del diseño).
 */
final readonly class ContextoAccion
{
    public Carbon $fecha;

    public function __construct(
        public AccionRequisito $accion,
        public Centro $centro,
        public User $usuario,
        public ?int $tipoPlanId = null,
        public ?int $actividadId = null,
        ?Carbon $fecha = null,
    ) {
        $this->fecha = ($fecha ?? Carbon::now())->copy();
    }

    public static function paraActividad(Actividad $actividad, User $usuario, ?Carbon $fecha = null): self
    {
        return new self(AccionRequisito::InscribirActividad, $actividad->centro, $usuario, actividadId: $actividad->id, fecha: $fecha);
    }

    public function tipoCentroId(): int
    {
        return $this->centro->tipo_centro_id;
    }
}
