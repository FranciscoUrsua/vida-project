<?php

namespace App\Policies;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Eloquent\Builder;
use Modules\Intervencion\Services\EncargosDeUsuario;

/**
 * Policy de autorización para el modelo Ciudadano.
 *
 * Implementa los tres pasos estándar de seguridad en profundidad:
 *
 *   Paso 1 — Permiso atómico: ¿tiene el usuario el permiso Spatie requerido?
 *   Paso 2 — Ámbito de UO: ¿el ciudadano tiene Historia en la UO del usuario
 *             o en una UO descendiente? (Nivel 1 = gestión, Nivel 2 = consulta)
 *   Paso 3 — Colectivo protegido: solo en Nivel 2, verificar aprobación vigente.
 *
 * Personas protegidas (RN-17): el nivel 1 se limita a quien está adscrito a la
 * UO del centro de su historia (o tiene `intervencion` con el centro en su
 * ámbito); el resto pasa al paso 3 aunque el centro esté en su ámbito
 * (AmbitoUsuario::gestionaHistoria()).
 *
 * La UO se determina vía la Historia Social activa del ciudadano. Si el ciudadano
 * no tiene Historia Social, el acceso corresponde a la UO del usuario activo.
 *
 * Encargo profesional (`ciudadano.leer_por_encargo`, EP-6 y EP-7 de
 * docs/instrucciones-cli/2026-11-encargo-profesional.md): el profesional de encargo
 * lee la ficha de las personas de sus encargos aceptados o cerrados, y de una persona
 * protegida solo mientras el encargo está aceptado (EncargosDeUsuario). No da `update`.
 *
 * Caso especial — supervision: solo lectura, nunca escritura sobre datos de ciudadanos.
 * Caso especial — adm_sistema: también debe pasar los filtros de UO y colectivo protegido.
 *
 * @see docs/modulo-usuarios-permisos.md
 */
class CiudadanoPolicy
{
    use HandlesAuthorization;

    /** Permiso requerido para leer la ficha del ciudadano. */
    private const PERMISO_LEER = 'ciudadano.leer';

    /** Lectura limitada a las personas de los encargos profesionales del usuario (EP-6). */
    private const PERMISO_LEER_POR_ENCARGO = 'ciudadano.leer_por_encargo';

    /** Permiso requerido para crear un ciudadano. */
    private const PERMISO_CREAR = 'ciudadano.crear';

    /** Permiso requerido para editar un ciudadano. */
    private const PERMISO_EDITAR = 'ciudadano.editar';

    /** Permiso requerido para eliminar (baja lógica) un ciudadano. */
    private const PERMISO_ELIMINAR = 'ciudadano.eliminar';

    /**
     * Decide si el usuario puede listar ciudadanos.
     *
     * @param User $usuario Usuario autenticado.
     */
    public function viewAny(User $usuario): bool
    {
        return $usuario->can(self::PERMISO_LEER);
    }

    /**
     * Decide si el usuario puede consultar la ficha del ciudadano.
     *
     * Evaluación en tres pasos estándar más verificación de colectivo protegido.
     * El equipo de un plan en curso de la persona también la consulta (fase 3, F3-3), y el
     * profesional de encargo a las personas de sus encargos (EP-6, EP-7).
     *
     * @param User $usuario Usuario autenticado.
     * @param Ciudadano $ciudadano Ciudadano objetivo.
     *
     * @return bool
     */
    public function view(User $usuario, Ciudadano $ciudadano): bool
    {
        // Encargo profesional: sus personas asignadas, con la regla de protegidas de EP-7
        if ($usuario->can(self::PERMISO_LEER_POR_ENCARGO) && app(EncargosDeUsuario::class)->ve($usuario, $ciudadano)) {
            return true;
        }

        // Paso 1: Permiso atómico requerido
        if (! $usuario->can(self::PERMISO_LEER)) {
            return false;
        }

        // Paso 2: Nivel 1 si gestiona la historia activa (ámbito, y RN-17 si la persona está protegida)
        $historia = $this->obtenerHistoriaPrincipal($ciudadano);

        if ($historia !== null && app(AmbitoUsuario::class)->gestionaHistoria($usuario, $historia)) {
            return true;
        }

        // Equipo de un plan en curso de la persona: lectura (fase 3, F3-3); no da `update`.
        if ($historia !== null && app(AmbitoUsuario::class)->leePorPlan($usuario, $historia)) {
            return true;
        }

        // Nivel 2: consulta libre fuera del ámbito → verificar colectivo protegido
        return $this->resolverConsultaExterna($usuario, $ciudadano);
    }

    /**
     * Decide si el usuario puede crear un ciudadano.
     *
     * El rol supervision no puede crear ciudadanos.
     *
     * @param User $usuario Usuario autenticado.
     */
    public function create(User $usuario): bool
    {
        // supervision: solo lectura
        if ($usuario->hasRole('supervision')) {
            return false;
        }

        return $usuario->can(self::PERMISO_CREAR);
    }

    /**
     * Decide si el usuario puede editar el ciudadano.
     *
     * La edición solo está permitida dentro del ámbito de UO del usuario (nivel 1)
     * o sobre una persona sin historia; fuera de él, la consulta es de solo lectura,
     * también para un colectivo protegido con acceso aprobado.
     * El rol supervision no edita, salvo que el usuario tenga además otro rol que
     * conceda la edición (decisión del 2026-11-12, B3 de estabilización).
     *
     * @param User $usuario Usuario autenticado.
     * @param Ciudadano $ciudadano Ciudadano objetivo.
     *
     * @return bool
     */
    public function update(User $usuario, Ciudadano $ciudadano): bool
    {
        // supervision: solo lectura, salvo que otro rol del usuario edite
        if ($usuario->hasRole('supervision') && ! $this->otroRolConcede($usuario, self::PERMISO_EDITAR, 'supervision')) {
            return false;
        }

        // Paso 1: Permiso atómico requerido
        if (! $usuario->can(self::PERMISO_EDITAR)) {
            return false;
        }

        // Paso 2: Solo permite editar si gestiona la historia (ámbito y RN-17)
        $historia = $this->obtenerHistoriaPrincipal($ciudadano);

        if ($historia === null) {
            // Sin Historia Social conocida → permitir si tiene el permiso (alta inicial)
            return true;
        }

        return app(AmbitoUsuario::class)->gestionaHistoria($usuario, $historia);
    }

    /**
     * Decide si el usuario puede crear, editar y cerrar relaciones del ciudadano.
     *
     * Las relaciones son datos objetivos (fase 4, docs/roles-consulta-basica-tramitacion.md
     * §3.1): las edita quien tiene `ciudadano.editar_relaciones`, con la misma regla de
     * operación que la Capa 1: dentro de su ámbito (y RN-17 si la persona está protegida)
     * o sobre una persona sin historia. Fuera de él, solo lectura.
     *
     * @param User $usuario Usuario autenticado.
     * @param Ciudadano $ciudadano Ciudadano titular de las relaciones.
     *
     * @return bool
     */
    public function editarRelaciones(User $usuario, Ciudadano $ciudadano): bool
    {
        if (! $usuario->can('ciudadano.editar_relaciones')) {
            return false;
        }

        $historia = $this->obtenerHistoriaPrincipal($ciudadano);

        return $historia === null || app(AmbitoUsuario::class)->gestionaHistoria($usuario, $historia);
    }

    /**
     * Decide si el usuario puede eliminar (baja lógica) el ciudadano.
     *
     * La eliminación solo está permitida dentro del ámbito de UO del usuario.
     *
     * @param User $usuario Usuario autenticado.
     * @param Ciudadano $ciudadano Ciudadano objetivo.
     */
    public function delete(User $usuario, Ciudadano $ciudadano): bool
    {
        // supervision: solo lectura
        if ($usuario->hasRole('supervision')) {
            return false;
        }

        // Paso 1: Permiso atómico requerido
        if (! $usuario->can(self::PERMISO_ELIMINAR)) {
            return false;
        }

        // Paso 2: Solo permite eliminar si gestiona la historia (ámbito y RN-17)
        $historia = $this->obtenerHistoriaPrincipal($ciudadano);

        if ($historia === null) {
            return true;
        }

        return app(AmbitoUsuario::class)->gestionaHistoria($usuario, $historia);
    }

    /**
     * Decide la consulta de una persona desde fuera de la UO responsable (Niveles 2 y 3).
     *
     * Punto único del criterio de colectivo protegido (CLAUDE.md §3): la policy de
     * la historia y la del plan delegan aquí. Un colectivo protegido solo es visible
     * fuera de su UO con un AccesoProtegido aprobado y vigente para ese usuario.
     * El indicador que manda es `ciudadanos.colectivo_extra_protegido`; el de la
     * historia (`ciudadano_protegido`) se suma por si alguna lo tuviera marcado.
     *
     * @param User $usuario Usuario que consulta.
     * @param int $ciudadanoId Persona consultada.
     * @param bool $protegidoSegunRecurso Indicador de protección del recurso (historia o plan).
     *
     * @return bool
     */
    public function consultaExternaPermitida(User $usuario, int $ciudadanoId, bool $protegidoSegunRecurso = false): bool
    {
        $protegido = $protegidoSegunRecurso
            || (bool) Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereKey($ciudadanoId)->value('colectivo_extra_protegido');

        if (! $protegido) {
            return true; // Nivel 2: consulta libre
        }

        // Nivel 3: requiere aprobación vigente
        return AccesoProtegido::vigentePara($usuario->id, $ciudadanoId)->exists();
    }

    /**
     * Si el usuario puede abrir la ficha y la cabecera de una persona: los roles operativos que
     * leen personas o el profesional de encargo (la policy `view` lo limita después a sus
     * personas, EP-6). Las páginas lo preguntan antes de `AccesoExpediente` para que el intento
     * denegado quede auditado. Antes repetido en `FichaCiudadanoPage` y `CabeceraPersonaPage`.
     * Se llama con `Ciudadano::class`.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function abrirFicha(User $usuario): bool
    {
        // Pendiente D-0 y D-2 (DS-2026-12-01-10, DS-2026-12-01-11): permiso en lugar de la lista de roles
        return $usuario->hasAnyRole(['intervencion', 'tramitacion', 'consulta_basica', 'supervision'])
            || $usuario->can('ciudadano.leer_por_encargo');
    }

    /**
     * Si el usuario puede dar de alta a una persona sin padrón por las excepciones protegidas
     * (persona sin hogar, víctima de violencia de género): los roles profesionales. Lo usan la
     * vista y el servidor del alta. Se llama con `Ciudadano::class`.
     *
     * @param User $usuario
     *
     * @return bool
     */
    public function altaSinPadronProtegida(User $usuario): bool
    {
        // Pendiente D-0 (DS-2026-12-01-10): permiso `ciudadano.alta_sin_padron_protegida`
        return $usuario->hasAnyRole(['intervencion', 'supervision']);
    }

    // -------------------------------------------------------------------------
    // Métodos privados
    // -------------------------------------------------------------------------

    /**
     * Indica si algún rol del usuario distinto del excluido concede el permiso.
     *
     * Sirve para que una restricción de rol (supervision: solo lectura) no anule
     * lo que el usuario puede hacer por otro de sus roles.
     *
     * @param User $usuario Usuario autenticado.
     * @param string $permiso Permiso atómico.
     * @param string $rolExcluido Rol que no cuenta.
     *
     * @return bool
     */
    private function otroRolConcede(User $usuario, string $permiso, string $rolExcluido): bool
    {
        return $usuario->roles()
            ->where('name', '!=', $rolExcluido)
            ->whereHas('permissions', fn (Builder $permisos) => $permisos->where('name', $permiso))
            ->exists();
    }

    /**
     * Resuelve el acceso en consulta libre (Nivel 2).
     *
     * Si el ciudadano pertenece a un colectivo especialmente protegido,
     * requiere aprobación vigente de acceso (Nivel 3).
     */
    private function resolverConsultaExterna(User $usuario, Ciudadano $ciudadano): bool
    {
        return $this->consultaExternaPermitida($usuario, $ciudadano->id, $ciudadano->colectivo_extra_protegido);
    }

    /**
     * Obtiene la Historia Social principal del ciudadano para determinar su UO.
     *
     * Devuelve la Historia Social más reciente y activa del ciudadano,
     * que determina a qué UO pertenece funcionalmente.
     *
     * Sin AmbitoUoScope: con el scope, la historia de otra UO no se encuentra y se
     * confundía con «sin historia», que update() y delete() permiten (corregido el
     * 2026-11-12, B3 de estabilización).
     */
    private function obtenerHistoriaPrincipal(Ciudadano $ciudadano): ?HistoriaSocial
    {
        return HistoriaSocial::withoutGlobalScope(AmbitoUoScope::class)
            ->where('ciudadano_id', $ciudadano->id)
            ->whereIn('estado', ['abierta', 'en_seguimiento'])
            ->latest()
            ->first();
    }
}
