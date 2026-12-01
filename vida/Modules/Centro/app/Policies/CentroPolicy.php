<?php

namespace Modules\Centro\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Permisos sobre los centros (docs/modulo-tipo-centro.md §9).
 *
 * El administrador del sistema (permiso `centro.gestionar`) lo hace todo. El
 * director vigente del centro (`DirectorCentro`) solo edita su centro y solo
 * lo de §9: contacto y descripción, horario, cierres propios, protocolo y
 * exclusiones del catálogo si el tipo lo permite. Los campos concretos los
 * valida CentroService. Las propiedades «solo tipo» no las cambia nadie desde
 * el centro. Supervisión ve los centros que supervisa (D1.8).
 */
class CentroPolicy
{
    /**
     * Ver el listado de centros.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function viewAny(User $usuario): bool
    {
        return $usuario->accedeAlBackoffice();
    }

    /**
     * Ver un centro: el administrador, su director o quien lo supervisa.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function view(User $usuario, Centro $centro): bool
    {
        return $this->administra($usuario)
            || $centro->esDirigidoPor($usuario)
            || app(CentroDeUsuario::class)->supervisa($usuario, $centro);
    }

    /**
     * Dar de alta un centro.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function create(User $usuario): bool
    {
        return $this->administra($usuario);
    }

    /**
     * Editar el centro: el administrador, o su director con los campos limitados de §9.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function update(User $usuario, Centro $centro): bool
    {
        return $this->administra($usuario) || $centro->esDirigidoPor($usuario);
    }

    /**
     * Personalizar horario, cierres propios y protocolo del centro.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function gestionarCalendario(User $usuario, Centro $centro): bool
    {
        return $this->update($usuario, $centro);
    }

    /**
     * Excluir elementos del catálogo del tipo (además, el tipo debe permitirlo: RN-08).
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function excluirCatalogo(User $usuario, Centro $centro): bool
    {
        return $this->update($usuario, $centro);
    }

    /**
     * Programar una denominación nueva del centro.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function renombrar(User $usuario, Centro $centro): bool
    {
        return $this->administra($usuario);
    }

    /**
     * Dar de baja el centro (baja lógica).
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function darDeBaja(User $usuario, Centro $centro): bool
    {
        return $this->administra($usuario);
    }

    /**
     * Los centros no se borran: solo se dan de baja.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function delete(User $usuario, Centro $centro): bool
    {
        return false;
    }

    /**
     * Cambiar el profesional de referencia de las personas del centro y ver los casos de cada
     * profesional: la supervisión adscrita directamente al centro (la de UO superiores no,
     * TF-CIR-37). Antes repetido en `CambioReferencia`, `CasosProfesional` y
     * `AsignacionReferenciaService`.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function cambiarReferencias(User $usuario, Centro $centro): bool
    {
        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol `supervision` por el permiso `referencia.cambiar`
        return $usuario->hasRole('supervision') && app(CentroDeUsuario::class)->adscritoA($usuario, $centro);
    }

    /**
     * Asignar o descartar a mano entradas de la bandeja de asignación de centro (RN-04). El
     * servicio comprueba después el centro concreto. Se llama con `Centro::class`.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function asignarManual(User $usuario): bool
    {
        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol `supervision` por el permiso `asignacion_centro.resolver`
        return $usuario->hasRole('supervision');
    }

    /**
     * Gestionar el cuadrante mensual del centro: la administración del sistema, o la
     * supervisión que supervisa el centro (D1.8). Antes en `CuadranteMesComponent`.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function gestionarCuadrante(User $usuario, Centro $centro): bool
    {
        return $this->administra($usuario) || app(CentroDeUsuario::class)->supervisa($usuario, $centro);
    }

    /**
     * Gestionar la semana tipo del centro: la supervisión o la administración del sistema. Hoy
     * no mira el centro (D-5, DS-2026-12-01-14, pregunta si se añade). Antes en
     * `SemanaTypoComponent`.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function gestionarSemanaTipo(User $usuario, Centro $centro): bool
    {
        // Pendiente D-0 (DS-2026-12-01-10) y D-5 (DS-2026-12-01-14): permiso y, si se decide, ámbito del centro
        return $usuario->hasAnyRole(['supervision', 'adm_sistema']);
    }

    /**
     * Ver y crear horarios de centro en el backoffice: el administrador o quien dirige algún
     * centro (§9). Se llama con `Centro::class`.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function gestionarAlgunCalendario(User $usuario): bool
    {
        // Pendiente D-1 (DS-2026-12-01-09): la autoridad del centro deja de ser el nombramiento de director
        return $this->administra($usuario) || Centro::dirigidosPor($usuario)->exists();
    }

    /**
     * Centros cuyo calendario gestiona el usuario: todos para el administrador; si no, los que
     * dirige. Lo usa `HorarioCentroResource` para filtrar el listado y el formulario.
     *
     * @param User $usuario
     *
     * @return Builder<Centro>
     */
    public function centrosConCalendario(User $usuario): Builder
    {
        // Pendiente D-1 (DS-2026-12-01-09): la autoridad del centro deja de ser el nombramiento de director
        return $this->administra($usuario) ? Centro::query() : Centro::query()->dirigidosPor($usuario);
    }

    /**
     * Si el usuario es el administrador del sistema a efectos de centros.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function administra(User $usuario): bool
    {
        return $usuario->can('centro.gestionar');
    }
}
