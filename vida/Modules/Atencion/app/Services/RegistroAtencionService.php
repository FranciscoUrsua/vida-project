<?php

namespace Modules\Atencion\Services;

use App\Models\Ciudadano;
use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Models\Cita;
use Modules\Atencion\Models\RegistroAtencion;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Services\VerificadorRequisitos;
use Modules\Requisitos\Support\ContextoAccion;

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
     * @param array{tipo: string, fecha: string, prestacion_id: int|null, demanda: string, respuesta: string|null} $datos
     * @param int|null $citaId Cita vinculable que completa la atención, si la hay.
     * @param string|null $justificacionRequisitos Para los requisitos salvables sin cumplir (consentimientos, paso 6).
     *
     * @throws AuthorizationException Si el usuario no puede registrar atenciones.
     * @throws DomainException Si no puede actuar en el centro de la operación (RN-15).
     */
    public function registrar(int $ciudadanoId, User $autor, array $datos, ?int $citaId = null, ?string $justificacionRequisitos = null): RegistroAtencion
    {
        Gate::forUser($autor)->authorize('create', RegistroAtencion::class);

        // El centro de la acción: el de la cita o el activo de quien atiende (sin él, el modelo rechaza por RN-15)
        $centro = $citaId !== null ? Cita::find($citaId)?->centro : app(CentroDeUsuario::class)->centroActivo($autor);

        return DB::transaction(function () use ($ciudadanoId, $autor, $datos, $citaId, $centro, $justificacionRequisitos): RegistroAtencion {
            $requisitos = app(VerificadorRequisitos::class);
            $verificacion = $centro === null ? null : $requisitos->exigir(
                new ContextoAccion(AccionRequisito::RegistrarAtencion, $centro, $autor),
                Ciudadano::withoutGlobalScopes()->findOrFail($ciudadanoId),
                $justificacionRequisitos,
            );

            $registro = $this->crear($ciudadanoId, $autor, $datos, $citaId);
            if ($verificacion !== null) {
                $requisitos->registrarJustificaciones($verificacion, $registro);
            }

            return $registro;
        });
    }

    /** @param array{tipo: string, fecha: string, prestacion_id: int|null, demanda: string, respuesta: string|null} $datos */
    private function crear(int $ciudadanoId, User $autor, array $datos, ?int $citaId): RegistroAtencion
    {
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
