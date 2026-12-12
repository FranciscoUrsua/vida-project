<?php

namespace Modules\Intervencion\Services;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Enums\ModoAsignacionReferenciaCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\AsignacionCentroService;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\Asignacion\ResolucionCentroService;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Intervencion\Enums\OrigenAsignacionReferencia;
use Modules\Intervencion\Models\AsignacionProfesional;
use Modules\Intervencion\Services\Asignacion\AsignacionReferenciaService;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Services\VerificadorRequisitos;
use Modules\Requisitos\Support\ContextoAccion;

/**
 * Apertura de la Historia Social de un ciudadano por un profesional.
 *
 * Abrir la historia es un acto profesional explícito (docs/modulo-ciudadania.md).
 * La referencia ya no es siempre quien la abre: depende del modo del centro
 * (docs/modulo-asignacion.md §4.4). La apertura:
 * 1. abre la historia en la UO activa del profesional;
 * 2. toma como centro de la apertura el de esa UO;
 * 3. asegura el centro de la persona del mismo tipo (por domicilio, o el propio
 *    centro si es de libre elección y la persona acude a él);
 * 4. asigna la referencia en el centro de la persona (AsignacionReferenciaService).
 *
 * Si la UO del profesional no tiene centro, o la persona es una persona sin
 * hogar (fuera de esta fase), se mantiene el comportamiento anterior: quien
 * abre queda de referencia. En un centro «quien abre», también.
 * En los demás, si la persona no tiene centro, la historia se abre sin
 * referencia y queda en la bandeja del supervisor. Lo usan el botón de la
 * ficha y la confirmación del alta.
 */
class AperturaHistoriaService
{
    public function __construct(
        private readonly CentroDeUsuario $centros,
        private readonly ResolucionCentroService $resolucion,
        private readonly AsignacionCentroService $asignacionCentro,
        private readonly AsignacionReferenciaService $asignacionReferencia,
        private readonly ConfiguracionEfectivaCentro $configuracion,
    ) {}

    /**
     * Abre la historia del ciudadano en la UO activa del profesional y le asigna
     * profesional de referencia según el modo del centro. Si el ciudadano ya
     * tiene historia, la devuelve sin cambiar nada (la historia social es única).
     *
     * @param int $ciudadanoId Ciudadano cuya historia se abre.
     * @param User $profesional Profesional que la abre.
     * @param User|null $elegido Profesional elegido por la persona (centros de libre elección).
     * @param string|null $justificacionRequisitos Para los requisitos salvables sin cumplir (consentimientos, paso 6).
     *
     * @throws AuthorizationException Si el profesional no puede crear historias.
     * @throws \DomainException Si el profesional no está adscrito a un centro (RN-15).
     */
    public function abrir(int $ciudadanoId, User $profesional, ?User $elegido = null, ?string $justificacionRequisitos = null): HistoriaSocial
    {
        Gate::forUser($profesional)->authorize('create', HistoriaSocial::class);

        return DB::transaction(function () use ($ciudadanoId, $profesional, $elegido, $justificacionRequisitos) {
            // Sin scopes: la historia puede estar en otra UO y sigue siendo la única del ciudadano
            $existente = HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $ciudadanoId)->first();
            if ($existente !== null) {
                return $existente;
            }

            // RN-15: abrir una historia es atención individual y exige adscripción al centro
            $centro = $this->centros->centroActivo($profesional);
            $this->centros->exigirAtencion($profesional, $centro);

            $requisitos = app(VerificadorRequisitos::class);
            // Sin scopes: la persona aún no tiene historia en la UO y el ámbito la ocultaría
            $verificacion = $requisitos->exigir(new ContextoAccion(AccionRequisito::AbrirHistoria, $centro, $profesional), Ciudadano::withoutGlobalScopes()->findOrFail($ciudadanoId), $justificacionRequisitos);

            $historia = HistoriaSocial::create([
                'ciudadano_id' => $ciudadanoId,
                'unidad_organizativa_id' => $centro->unidad_organizativa_id,
                'estado' => 'abierta',
            ]);
            $requisitos->registrarJustificaciones($verificacion, $historia);

            $this->asignarReferencia($historia, Ciudadano::findOrFail($ciudadanoId), $profesional, $centro, $elegido);

            return $historia;
        });
    }

    /**
     * Modo de asignación de referencia del centro en el que abriría la historia
     * el profesional, para adaptar la interfaz. Null si su UO no tiene centro
     * (se comporta como «quien abre»).
     */
    public function modoDelCentro(User $profesional): ?ModoAsignacionReferenciaCentro
    {
        $centro = $this->centros->centroActivo($profesional);

        return $centro === null ? null : $this->configuracion->modoAsignacionReferencia($centro);
    }

    /**
     * Asigna la referencia de la historia recién abierta.
     *
     * @param Centro $centroApertura Centro en el que se abre (RN-15 ya comprobado).
     */
    private function asignarReferencia(HistoriaSocial $historia, Ciudadano $ciudadano, User $profesional, Centro $centroApertura, ?User $elegido): ?AsignacionProfesional
    {
        // Las personas sin hogar quedan fuera de esta fase (se asignarán por el servicio
        // de calle y sus zonas): las asigna quien abre, en el centro de la apertura
        if ($ciudadano->es_psh) {
            return AsignacionProfesional::create([
                'historia_id' => $historia->id,
                'profesional_id' => $profesional->id,
                'centro_id' => $centroApertura->id,
                'origen' => OrigenAsignacionReferencia::QuienAbre,
                'fecha_inicio' => today(),
            ]);
        }

        $centroPersona = $this->centroDeLaPersona($ciudadano, $centroApertura, $profesional);

        if ($centroPersona === null) {
            // En «quien abre» la referencia no depende de la geografía
            if ($this->configuracion->modoAsignacionReferencia($centroApertura) === ModoAsignacionReferenciaCentro::QuienAbre) {
                return $this->asignacionReferencia->asignarInicial($historia, $centroApertura, $profesional);
            }

            $this->asignacionReferencia->registrarSinReferencia($historia, $centroApertura, null);

            return null;
        }

        return $this->asignacionReferencia->asignarInicial($historia, $centroPersona, $profesional, $elegido);
    }

    /**
     * Centro de la persona del mismo tipo que el de la apertura, asignándolo si
     * aún no lo tiene. Si el tipo del centro de la apertura no se asigna ni por
     * domicilio ni por elección, la persona se atiende en él.
     *
     * @return Centro|null Null si no se puede asignar (queda en la bandeja).
     */
    private function centroDeLaPersona(Ciudadano $ciudadano, Centro $centroApertura, User $profesional): ?Centro
    {
        $tipo = $centroApertura->codigoTipo();

        if ($vigente = $this->asignacionCentro->vigente($ciudadano, $tipo)) {
            return $vigente->centro;
        }

        // Acudir a un centro de libre elección y abrir allí la historia es elegirlo
        if ($this->configuracion->inscripcionLibre($centroApertura)) {
            return $this->asignacionCentro->asignarPorEleccion($ciudadano, $centroApertura, $profesional)->centro;
        }

        if (! in_array($tipo, $this->resolucion->tiposPorDomicilio(), true)) {
            return $centroApertura;
        }

        return $this->asignacionCentro->asignarPorDireccion($ciudadano, $tipo, $profesional)?->centro;
    }
}
