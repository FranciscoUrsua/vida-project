<?php

namespace Modules\Centro\Services\Actividades;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Enums\AsistenciaSesion;
use Modules\Centro\Models\InscripcionSesion;
use Modules\Centro\Models\SesionActividad;

class AsistenciaActividadService
{
    /** Registra o corrige la asistencia efectiva de una persona inscrita. */
    public function registrar(InscripcionSesion $inscripcion, AsistenciaSesion $asistencia, User $actor): void
    {
        Gate::forUser($actor)->authorize('registrarAsistencia', [InscripcionSesion::class, $inscripcion]);

        DB::transaction(function () use ($inscripcion, $asistencia, $actor): void {
            $sesion = SesionActividad::query()->lockForUpdate()->findOrFail($inscripcion->sesion_actividad_id);
            $inscripcion = InscripcionSesion::query()->lockForUpdate()->findOrFail($inscripcion->getKey());
            Gate::forUser($actor)->authorize('registrarAsistencia', [InscripcionSesion::class, $inscripcion]);

            if ($sesion->estado !== 'celebrada') {
                throw new DomainException('Solo se registra asistencia en una sesión celebrada.');
            }

            if ($inscripcion->estado->value === 'baja' && ($inscripcion->fecha_baja === null || $inscripcion->fecha_baja->lt($sesion->inicio()))) {
                throw new DomainException('La inscripción se dio de baja antes de la sesión y no admite asistencia.');
            }

            $inscripcion->update([
                'asistencia' => $asistencia,
                'asistencia_registrada_por_id' => $actor->id,
                'asistencia_registrada_en' => now(),
            ]);
        });
    }
}
