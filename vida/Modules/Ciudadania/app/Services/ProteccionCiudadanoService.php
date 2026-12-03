<?php

namespace Modules\Ciudadania\Services;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Ciudadania\Models\ProteccionCiudadano;

/**
 * Marca y desmarca la protección especial de una persona (B11 de los bloqueantes de la 1.0).
 * Quién puede, lo decide `CiudadanoPolicy` (`marcarProtegida`, `desmarcarProtegida`); aquí se
 * exige el motivo, se deja el registro inmutable y se igualan la persona y sus historias, para
 * que RN-17 la proteja al instante en buscador, ficha y agenda.
 */
class ProteccionCiudadanoService
{
    public function marcar(Ciudadano $ciudadano, User $actor, string $motivo): ProteccionCiudadano
    {
        Gate::forUser($actor)->authorize('marcarProtegida', $ciudadano);

        return $this->cambiar($ciudadano, $actor, $motivo, true);
    }

    public function desmarcar(Ciudadano $ciudadano, User $actor, string $motivo): ProteccionCiudadano
    {
        Gate::forUser($actor)->authorize('desmarcarProtegida', $ciudadano);

        return $this->cambiar($ciudadano, $actor, $motivo, false);
    }

    /**
     * Protección puesta por el alta VVG: sin policy (la decide la excepción de padrón, que ya
     * autorizó `altaSinPadronProtegida`).
     */
    public function marcarPorAltaVvg(Ciudadano $ciudadano, User $actor): ProteccionCiudadano
    {
        return $this->cambiar($ciudadano, $actor, 'Alta por violencia de género (VVG)', true);
    }

    private function cambiar(Ciudadano $ciudadano, User $actor, string $motivo, bool $protegida): ProteccionCiudadano
    {
        $motivo = trim($motivo);
        if ($motivo === '') {
            throw ValidationException::withMessages(['motivo' => 'Indica el motivo.']);
        }

        $registro = DB::transaction(function () use ($ciudadano, $actor, $motivo, $protegida): ProteccionCiudadano {
            $ciudadano->update(['colectivo_extra_protegido' => $protegida]);

            // La historia también cuenta en RN-17 (AmbitoUsuario::historiaProtegida): se iguala
            HistoriaSocial::withoutGlobalScopes()
                ->where('ciudadano_id', $ciudadano->id)
                ->where('ciudadano_protegido', ! $protegida)
                ->get()
                ->each(fn (HistoriaSocial $historia) => $historia->update(['ciudadano_protegido' => $protegida]));

            return ProteccionCiudadano::create([
                'ciudadano_id' => $ciudadano->id,
                'accion' => $protegida ? ProteccionCiudadano::MARCAR : ProteccionCiudadano::DESMARCAR,
                'motivo' => $motivo,
                'usuario_id' => $actor->id,
            ]);
        });

        app(AmbitoUsuario::class)->olvidar();

        return $registro;
    }
}
