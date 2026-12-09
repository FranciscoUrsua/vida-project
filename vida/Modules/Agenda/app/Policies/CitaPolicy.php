<?php

namespace Modules\Agenda\Policies;

use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\Slot;

/**
 * Permisos sobre citas (docs/modulo-citas.md §7).
 *
 * Dan, reprogramar y cancelar citas `consulta_basica` y supervisión del centro
 * (`citas.gestionar`); el profesional atiende las suyas (`citas.atender`).
 * Regla de citas propias (RN-05, RN-05 bis): nadie reprograma ni cancela citas
 * de su propia agenda salvo supervisión; dar citas en slots propios sí se
 * permite a quien gestiona citas (auxiliares con doble rol).
 *
 * El alcance es el centro: el usuario debe estar adscrito a la UO del centro.
 */
class CitaPolicy
{
    /**
     * Ver la cita y su historial: su profesional, quien gestiona o supervisa las
     * del centro, o quien puede leer la Historia Social de la persona (el
     * historial forma parte de su expediente y se abre desde el timeline,
     * docs/modulo-citas.md §2.4 y §5).
     */
    public function view(User $user, Cita $cita): bool
    {
        if ($cita->profesional_id === $user->id
            || ($this->delCentro($user, $cita->centro_id)
                && ($user->can('citas.gestionar') || $user->can('citas.supervisar')))) {
            return true;
        }

        $historia = $cita->ciudadano_id
            ? HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $cita->ciudadano_id)->first()
            : null;

        return $historia !== null && $user->can('view', $historia);
    }

    /** Dar una cita en un slot (también propio, RN-05 bis). */
    public function citar(User $user, Slot $slot): bool
    {
        return $user->can('citas.gestionar') && $this->delCentro($user, $slot->centro_id);
    }

    /**
     * Dar una cita en un slot de la agenda propia sin gestionar citas: el profesional de
     * encargo cita a la persona de su encargo (EP-9 de 2026-11-encargo-profesional.md).
     *
     * Excepción acotada a la matriz de citas (dar citas es de `citas.gestionar`): solo en sus
     * propios slots, en un centro de su UO y con el permiso del encargo profesional. RN-05
     * sigue en pie: no mueve ni anula sus citas. Que la persona sea de un encargo suyo en curso
     * lo comprueba quien llama (Intervención, CitasEncargo).
     */
    public function citarEnAgendaPropia(User $user, Slot $slot): bool
    {
        return $slot->usuario_id === $user->id
            && $user->can('citas.solicitar')
            && $user->can('citas.atender')
            && $user->can('derivacion.registrar_resultado')
            && $this->delCentro($user, $slot->centro_id);
    }

    /** Reprogramar: gestión del centro y no en la agenda propia (salvo supervisión). */
    public function reprogramar(User $user, Cita $cita): Response
    {
        if (! $this->gestionaAjena($user, $cita)) {
            return Response::deny();
        }

        // P2 del cierre de la 1.0: una cita cuya hora ya pasó solo la mueve la supervisión, como la cancelación retroactiva
        if ($cita->yaEmpezo() && ! $this->cancelarRetroactiva($user, $cita)) {
            return Response::deny('Solo la supervisión puede reprogramar una cita cuya hora ya pasó.');
        }

        return Response::allow();
    }

    /** Cancelar: igual que reprogramar. */
    public function cancelar(User $user, Cita $cita): bool
    {
        return $this->gestionaAjena($user, $cita);
    }

    /** Cancelación retroactiva (la hora ya pasó): solo supervisión. */
    public function cancelarRetroactiva(User $user, Cita $cita): bool
    {
        return $user->can('citas.supervisar') && $this->delCentro($user, $cita->centro_id);
    }

    /**
     * Marcar incomparecencia y registrar acompañantes: el profesional de la
     * cita, o supervisión del centro.
     */
    public function atender(User $user, Cita $cita): bool
    {
        return ($cita->profesional_id === $user->id && $user->can('citas.atender'))
            || $this->supervisa($user, $cita);
    }

    /** Pedir un cambio al supervisor sobre una cita propia (RN-05). */
    public function pedirCambio(User $user, Cita $cita): bool
    {
        return $cita->profesional_id === $user->id && $user->can('citas.atender');
    }

    /** Identificar a la persona de una cita externa. */
    public function identificar(User $user, Cita $cita): bool
    {
        return $user->can('citas.gestionar') && $this->delCentro($user, $cita->centro_id);
    }

    /**
     * Vincular un apunte a una cita con incomparecencia o cancelada, para
     * corregir un error de marcado: solo supervisión del centro.
     */
    public function corregirCierre(User $user, Cita $cita): bool
    {
        return $this->supervisa($user, $cita);
    }

    private function gestionaAjena(User $user, Cita $cita): bool
    {
        if (! $user->can('citas.gestionar') || ! $this->delCentro($user, $cita->centro_id)) {
            return false;
        }

        // RN-05 / RN-05 bis: las citas de la propia agenda solo las mueve supervisión
        return $cita->profesional_id !== $user->id || $user->can('citas.supervisar');
    }

    private function supervisa(User $user, Cita $cita): bool
    {
        return $user->can('citas.supervisar') && $this->delCentro($user, $cita->centro_id);
    }

    /** Si el usuario está adscrito a la UO del centro. */
    private function delCentro(User $user, int $centroId): bool
    {
        return AlcanceCentro::incluye($user, $centroId);
    }
}
