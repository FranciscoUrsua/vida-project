<?php

namespace Modules\Centro\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;

/**
 * Permisos sobre los centros (docs/modulo-tipo-centro.md §9).
 *
 * El administrador del sistema (permiso `centro.gestionar`) lo hace todo. La
 * supervisión adscrita directamente a la UO del centro (permiso `centro.configurar`)
 * solo edita su centro y solo lo de §9: contacto y descripción, horario, cierres
 * propios, protocolo y exclusiones del catálogo si el tipo lo permite. Los campos
 * concretos los valida CentroService. Las propiedades «solo tipo» no las cambia
 * nadie desde el centro. Supervisión ve los centros que supervisa (D1.8).
 *
 * El nombramiento de director (`DirectorCentro`) es un dato informativo del centro:
 * no da permisos (D-1, DS-2026-12-01-09). Autoriza el rol, con sus permisos, en la UO
 * donde el usuario está adscrito.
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
     * Ver un centro: el administrador o quien lo supervisa (rol y ámbito, D1.8).
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function view(User $usuario, Centro $centro): bool
    {
        return $this->administra($usuario)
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
     * Editar el centro: el administrador, o la supervisión adscrita directamente a su UO con
     * los campos limitados de §9 (D-1). La de una UO superior, que tiene el centro en su ámbito
     * solo por descendencia, no.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function update(User $usuario, Centro $centro): bool
    {
        return $this->administra($usuario) || $this->configura($usuario, $centro);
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
        return $usuario->can('referencia.cambiar') && app(CentroDeUsuario::class)->adscritoA($usuario, $centro);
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
        return $usuario->can('asignacion_centro.resolver');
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
        return $usuario->can('agenda.cuadrante_gestionar')
            && ($this->administra($usuario) || app(CentroDeUsuario::class)->supervisa($usuario, $centro));
    }

    /**
     * Gestionar la semana tipo del centro: el mismo criterio que el cuadrante, la administración
     * del sistema o la supervisión con el centro en su ámbito (D-5, DS-2026-12-01-14). Antes no
     * miraba el centro.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function gestionarSemanaTipo(User $usuario, Centro $centro): bool
    {
        return $this->gestionarCuadrante($usuario, $centro);
    }

    /**
     * Ver y crear horarios de centro en el backoffice: el administrador o quien configura algún
     * centro (§9, D-1). Se llama con `Centro::class`.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function gestionarAlgunCalendario(User $usuario): bool
    {
        return $this->administra($usuario) || $this->centrosConCalendario($usuario)->exists();
    }

    /**
     * Centros cuyo calendario gestiona el usuario: todos para el administrador; si no, los de
     * las UO a las que está adscrito directamente, si tiene `centro.configurar` (D-1). Lo usa
     * `HorarioCentroResource` para filtrar el listado y el formulario.
     *
     * @param User $usuario
     *
     * @return Builder<Centro>
     */
    public function centrosConCalendario(User $usuario): Builder
    {
        if ($this->administra($usuario)) {
            return Centro::query();
        }

        if (! $usuario->can('centro.configurar')) {
            return Centro::query()->whereRaw('1 = 0');
        }

        // Los mismos centros que `CentroDeUsuario::centros()`, en consulta para el recurso
        return Centro::query()
            ->whereIn('unidad_organizativa_id', $usuario->adscripcionesVigentes()->select('unidad_organizativa_id'))
            ->where('activo', true);
    }

    /**
     * Si el usuario configura el centro (D-1, DS-2026-12-01-09): `centro.configurar` y adscripción
     * directa vigente a la UO del centro (`CentroDeUsuario::adscritoA()`, el mismo criterio que
     * el cambio de referencia y RN-18). No basta con tener el centro en el ámbito.
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    public function configura(User $usuario, Centro $centro): bool
    {
        return $usuario->can('centro.configurar') && app(CentroDeUsuario::class)->adscritoA($usuario, $centro);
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
