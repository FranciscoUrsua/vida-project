<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\Slot;
use Modules\Centro\Models\Centro;

/**
 * Acciones de la agenda del centro decididas por CitaPolicy, no por rol (RN-AC-05).
 *
 * En una carga todas las citas y huecos son del mismo centro, y la policy solo distingue el
 * centro y si la cita es de la agenda del propio usuario (RN-05 bis). Se pregunta a la policy
 * una vez por cada combinación y se reutiliza la respuesta: preguntarle por cada bloque
 * consultaba la UO del centro una vez por cita (TF-AGC-30). El servidor vuelve a preguntar al
 * ejecutar la acción.
 */
final class PermisosAgendaCentro
{
    private ?bool $citar = null;

    /** @var array<string, bool> */
    private array $sobreCitas = [];

    public function __construct(private readonly User $usuario, private readonly Centro $centro) {}

    public function citarEn(Slot $slot): bool
    {
        return $this->citar ??= Gate::forUser($this->usuario)->allows('citar', [Cita::class, $slot]);
    }

    public function reprogramar(Cita $cita): bool
    {
        return $this->sobreCita('reprogramar', $cita);
    }

    public function cancelar(Cita $cita): bool
    {
        return $this->sobreCita('cancelar', $cita);
    }

    private function sobreCita(string $accion, Cita $cita): bool
    {
        $clave = $accion.'|'.($cita->profesional_id === $this->usuario->id ? 'propia' : 'ajena').'|'.$this->centro->id;

        return $this->sobreCitas[$clave] ??= Gate::forUser($this->usuario)->allows($accion, $cita);
    }
}
