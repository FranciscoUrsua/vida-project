<?php

namespace App\Policies;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Policies\Concerns\ConcedePorOtroRol;
use App\Services\AmbitoUsuario;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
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
    use ConcedePorOtroRol;
    use HandlesAuthorization;

    private const PERMISO_LEER = 'ciudadano.leer';

    /** Lectura limitada a las personas de los encargos profesionales del usuario (EP-6). */
    private const PERMISO_LEER_POR_ENCARGO = 'ciudadano.leer_por_encargo';

    private const PERMISO_CREAR = 'ciudadano.crear';

    private const PERMISO_EDITAR = 'ciudadano.editar';

    private const PERMISO_ELIMINAR = 'ciudadano.eliminar';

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
     * Marcar la protección especial (B11 de los bloqueantes de la 1.0): intervención que gestiona a
     * la persona (`historia.acceder` y `update`: su ámbito y RN-17; la consulta libre no basta) o
     * la dirección de su centro.
     */
    public function marcarProtegida(User $usuario, Ciudadano $ciudadano): bool
    {
        if ($ciudadano->colectivo_extra_protegido) {
            return false;
        }

        return ($usuario->can('historia.acceder') && $this->update($usuario, $ciudadano))
            || $this->dirigeElCentroDe($usuario, $ciudadano);
    }

    /** Quitar la protección especial: solo la dirección del centro de la persona (B11). */
    public function desmarcarProtegida(User $usuario, Ciudadano $ciudadano): bool
    {
        return $ciudadano->colectivo_extra_protegido && $this->dirigeElCentroDe($usuario, $ciudadano);
    }

    /**
     * Decide si el usuario puede crear un ciudadano.
     *
     * La supervisión no da de alta, salvo que otro rol del usuario lo conceda (B5 de los
     * bloqueantes de la 1.0, como `update()`).
     */
    public function create(User $usuario): bool
    {
        if ($usuario->hasRole('supervision') && ! $this->otroRolConcede($usuario, self::PERMISO_CREAR, 'supervision')) {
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
     * @param Ciudadano $ciudadano Ciudadano titular de las relaciones.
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
     * Decide si el usuario puede gestionar la unidad de convivencia del ciudadano desde la ficha
     * y añadir los convivientes que propone el Padrón.
     *
     * Decisión del desarrollador (10 dic 2026, padrón D1): la unidad de convivencia es un dato
     * objetivo como las relaciones, y la gestiona quien edita relaciones, con la misma regla.
     */
    public function gestionarConvivencia(User $usuario, Ciudadano $ciudadano): bool
    {
        return $this->editarRelaciones($usuario, $ciudadano);
    }

    /**
     * Decide si el usuario puede eliminar (baja lógica) el ciudadano.
     *
     * La eliminación solo está permitida dentro del ámbito de UO del usuario.
     */
    public function delete(User $usuario, Ciudadano $ciudadano): bool
    {
        // La supervisión no da de baja, salvo que otro rol del usuario lo conceda (B5)
        if ($usuario->hasRole('supervision') && ! $this->otroRolConcede($usuario, self::PERMISO_ELIMINAR, 'supervision')) {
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
     * Ids de las personas protegidas que el usuario no puede ver: la regla de `view()` en SQL, para
     * listados (P4 del cierre de la 1.0). Una protegida se ve por su encargo, por gestionar su
     * historia principal o un plan en curso en una UO de protegidas (RN-17, F3-3), o con un acceso
     * aprobado vigente. Si se toca `view()`, se toca esto.
     */
    public function protegidasNoVisibles(User $usuario): QueryBuilder
    {
        $consulta = DB::table('ciudadanos as cp')
            ->select('cp.id')
            ->where('cp.colectivo_extra_protegido', true)
            ->whereNull('cp.deleted_at');

        if ($usuario->can(self::PERMISO_LEER_POR_ENCARGO)) {
            $consulta->whereNotIn('cp.id', app(EncargosDeUsuario::class)->personaIds($usuario));
        }

        if (! $usuario->can(self::PERMISO_LEER)) {
            return $consulta;
        }

        $protegidas = app(AmbitoUsuario::class)->uoIdsProtegidos($usuario);

        return $consulta
            ->whereNotExists(function (QueryBuilder $historia) use ($protegidas): void {
                $historia->from('historias_sociales as h')
                    // La historia principal, como obtenerHistoriaPrincipal()
                    ->whereRaw("h.id = (SELECT h2.id FROM historias_sociales h2 WHERE h2.ciudadano_id = cp.id AND h2.deleted_at IS NULL AND h2.estado IN ('abierta', 'en_seguimiento') ORDER BY h2.created_at DESC, h2.id DESC LIMIT 1)")
                    ->where(function (QueryBuilder $q) use ($protegidas): void {
                        $q->whereIn('h.unidad_organizativa_id', $protegidas)
                            ->orWhereExists(function (QueryBuilder $planes) use ($protegidas): void {
                                $planes->from('planes_intervencion as p')
                                    ->join('centros as c', 'c.id', '=', 'p.centro_id')
                                    ->whereColumn('p.historia_id', 'h.id')
                                    ->where('p.estado', '<>', 'cerrado')
                                    ->whereNull('p.deleted_at')
                                    ->whereIn('c.unidad_organizativa_id', $protegidas);
                            });
                    });
            })
            ->whereNotExists(function (QueryBuilder $acceso) use ($usuario): void {
                $acceso->from('accesos_protegidos as ap')
                    ->whereColumn('ap.ciudadano_id', 'cp.id')
                    ->where('ap.usuario_id', $usuario->id)
                    ->where('ap.estado', 'aprobado')
                    ->where(fn (QueryBuilder $q) => $q->whereNull('ap.acceso_valido_hasta')->orWhere('ap.acceso_valido_hasta', '>=', now()));
            });
    }

    /**
     * Si el usuario puede abrir la ficha y la cabecera de una persona: `ciudadano.abrir_ficha`
     * (sin `adm_sistema`, que no trabaja con personas: D-2, DS-2026-12-01-11) o el profesional de encargo (la policy `view` lo limita después a sus
     * personas, EP-6). Las páginas lo preguntan antes de `AccesoExpediente` para que el intento
     * denegado quede auditado. Antes repetido en `FichaCiudadanoPage` y `CabeceraPersonaPage`.
     * Se llama con `Ciudadano::class`.
     */
    public function abrirFicha(User $usuario): bool
    {
        return $usuario->can('ciudadano.abrir_ficha') || $usuario->can('ciudadano.leer_por_encargo');
    }

    /**
     * Si el usuario puede dar de alta a una persona sin padrón por las excepciones protegidas
     * (persona sin hogar, víctima de violencia de género): los roles profesionales. Lo usan la
     * vista y el servidor del alta. Se llama con `Ciudadano::class`.
     */
    public function altaSinPadronProtegida(User $usuario): bool
    {
        return $usuario->can('ciudadano.alta_sin_padron_protegida');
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

    /**
     * La dirección del centro de la persona: la supervisión adscrita al centro de su historia
     * activa (D-1 de autorización, «director → supervisión adscrita»).
     */
    private function dirigeElCentroDe(User $usuario, Ciudadano $ciudadano): bool
    {
        $centro = $this->obtenerHistoriaPrincipal($ciudadano)?->centro;
        $centros = app(CentroDeUsuario::class);

        return $centro !== null && $centros->supervisa($usuario, $centro) && $centros->adscritoA($usuario, $centro);
    }
}
