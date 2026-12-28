<?php

namespace Modules\Ciudadania\Services;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Services\AmbitoUsuario;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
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

    /**
     * Marca a una persona propuesta desde otro módulo, que aporta su criterio en `$candidata`. Se
     * evalúa con la persona ya bloqueada: dos confirmaciones a la vez dejan un solo registro.
     *
     * @param Closure(): ?Ciudadano $candidata La persona, si se le sigue proponiendo a este usuario
     *
     * @return Ciudadano|null null si ya no se propone, y entonces no se marca nada
     */
    public function marcarSiPropuesta(int $personaId, User $usuario, string $motivo, Closure $candidata): ?Ciudadano
    {
        return DB::transaction(function () use ($personaId, $usuario, $motivo, $candidata): ?Ciudadano {
            Ciudadano::sinAmbito()->whereKey($personaId)->lockForUpdate()->first();

            $persona = $candidata();
            if ($persona?->id !== $personaId) {
                return null;
            }
            $this->marcar($persona, $usuario, $motivo);

            return $persona;
        });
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

        $centro = $this->centroDesdeElQueActua($actor, $ciudadano);

        $registro = DB::transaction(function () use ($ciudadano, $actor, $motivo, $protegida, $centro): ProteccionCiudadano {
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
                'centro_id' => $centro?->id,
            ]);
        });

        app(AmbitoUsuario::class)->olvidar();

        return $registro;
    }

    /**
     * El centro desde el que se marca, cuya dirección podrá retirarla (DS-2026-12-16-02): de los
     * centros de la persona (historia y planes en curso) a los que está adscrito quien actúa, el
     * activo si es uno de ellos; si no está adscrito a ninguno, el de la historia; sin historia
     * (alta VVG), su centro activo.
     */
    private function centroDesdeElQueActua(User $actor, Ciudadano $ciudadano): ?Centro
    {
        $centros = app(CentroDeUsuario::class);
        $ambito = app(AmbitoUsuario::class);
        $suyos = $ambito->centrosDeLaPersona($ciudadano)->filter(fn (Centro $centro) => $centros->adscritoA($actor, $centro));
        $activo = $centros->centroActivo($actor);

        if ($activo !== null && $suyos->contains('id', $activo->id)) {
            return $activo;
        }

        return $suyos->first() ?? $ambito->historiaPrincipalDe($ciudadano->id)->centro ?? $activo;
    }
}
