<?php

namespace Modules\Atencion\Services;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Modules\Atencion\Models\RegistroAtencion;

/**
 * Registra las atenciones manuales a una persona (información, orientación o contacto) desde la
 * ficha del ciudadano (páginas grandes, fase 5). Es el único punto de escritura de los registros
 * de atención manuales.
 *
 * Autoriza con `RegistroAtencionPolicy::create`. RN-15 (adscripción al centro de la cita o al
 * activo) la comprueba el propio modelo al crearse.
 */
class RegistroAtencionService
{
    /**
     * Guarda el registro de atención; si se vincula una cita, la completa (docs/modulo-citas.md §3.5.2).
     *
     * @param int $ciudadanoId Persona atendida, ya autorizada por la pantalla.
     * @param User $autor Profesional que atiende.
     * @param array{tipo: string, fecha: string, prestacion_id: int|null, demanda: string, respuesta: string|null} $datos
     * @param int|null $citaId Cita vinculable que completa la atención, si la hay.
     *
     * @return RegistroAtencion
     *
     * @throws AuthorizationException Si el usuario no puede registrar atenciones.
     * @throws DomainException Si no puede actuar en el centro de la operación (RN-15).
     */
    public function registrar(int $ciudadanoId, User $autor, array $datos, ?int $citaId = null): RegistroAtencion
    {
        Gate::forUser($autor)->authorize('create', RegistroAtencion::class);

        return RegistroAtencion::create([
            'ciudadano_id' => $ciudadanoId,
            'cita_id' => $citaId,
            'tipo' => $datos['tipo'],
            'fecha' => $datos['fecha'],
            'profesional_id' => $autor->id,
            'prestacion_id' => $datos['prestacion_id'],
            'demanda' => $datos['demanda'],
            'respuesta' => $datos['respuesta'],
            'origen' => 'manual',
        ]);
    }
}
