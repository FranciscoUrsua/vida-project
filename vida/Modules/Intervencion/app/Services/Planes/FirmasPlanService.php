<?php

namespace Modules\Intervencion\Services\Planes;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Models\FirmaPlan;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Registro de firmas de la versión vigente de un plan (`FirmaPlan`): firma en papel del profesional
 * y de la persona, fecha de la firma presencial y observaciones del seguimiento (páginas grandes,
 * fase 6). Es el único punto de escritura de `FirmaPlan` desde el editor del plan; exige poder
 * editarlo. Un plan cerrado no cambia sus firmas.
 */
class FirmasPlanService
{
    /** Quién firma: columnas de la marca y de su fecha. */
    private const FIRMANTES = [
        'profesional' => ['profesional_firmado', 'profesional_firmado_en'],
        'ciudadano' => ['ciudadano_firmado', 'ciudadano_firmado_en'],
    ];

    /**
     * Recibe las dependencias del servicio.
     *
     * @param EdicionPlan $edicion
     */
    public function __construct(private readonly EdicionPlan $edicion) {}

    /**
     * Registro de firmas de la versión vigente, o null si aún no hay ninguna marca.
     *
     * @param PlanDeIntervencion $plan
     *
     * @return FirmaPlan|null
     */
    public function vigente(PlanDeIntervencion $plan): ?FirmaPlan
    {
        return FirmaPlan::where('plan_id', $plan->id)->where('version', $plan->version)->first();
    }

    /**
     * Marca o desmarca la firma en papel del profesional o de la persona, con su fecha y hora.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string $firmante 'profesional' o 'ciudadano'.
     * @param bool $firmado
     *
     * @return FirmaPlan
     *
     * @throws AuthorizationException Si no puede editar el plan.
     * @throws DomainException Si el plan está cerrado, el firmante no existe o no puede actuar (RN-15).
     */
    public function marcar(PlanDeIntervencion $plan, User $usuario, string $firmante, bool $firmado): FirmaPlan
    {
        $columnas = self::FIRMANTES[$firmante] ?? throw new DomainException("Firmante desconocido: {$firmante}.");
        $this->exigirAbierto($plan, $usuario);

        return $this->registrar($plan, [$columnas[0] => $firmado, $columnas[1] => $firmado ? now() : null]);
    }

    /**
     * Guarda la fecha de la firma presencial.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string|null $fecha Fecha (Y-m-d) o null para quitarla.
     *
     * @return FirmaPlan
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan o está cerrado.
     */
    public function guardarFecha(PlanDeIntervencion $plan, User $usuario, ?string $fecha): FirmaPlan
    {
        $this->exigirAbierto($plan, $usuario);

        return $this->registrar($plan, ['fecha_firma' => $fecha ?: null]);
    }

    /**
     * Guarda las observaciones del seguimiento (viven en el registro de firmas de la versión).
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     * @param string $observaciones
     *
     * @return FirmaPlan
     *
     * @throws AuthorizationException|DomainException Si no puede editar el plan.
     */
    public function guardarObservaciones(PlanDeIntervencion $plan, User $usuario, string $observaciones): FirmaPlan
    {
        $this->edicion->exigir($plan, $usuario);

        return $this->registrar($plan, ['observaciones_seguimiento' => $observaciones]);
    }

    /**
     * Exige poder editar el plan y que no esté cerrado.
     *
     * @param PlanDeIntervencion $plan
     * @param User $usuario
     *
     * @return void
     *
     * @throws AuthorizationException|DomainException
     */
    private function exigirAbierto(PlanDeIntervencion $plan, User $usuario): void
    {
        $this->edicion->exigir($plan, $usuario);

        if ($plan->estado === EstadoPlan::Cerrado) {
            throw new DomainException('El plan está cerrado: sus firmas no cambian.');
        }
    }

    /**
     * Crea o actualiza el registro de firmas de la versión vigente con los datos dados.
     *
     * @param PlanDeIntervencion $plan
     * @param array<string, mixed> $datos
     *
     * @return FirmaPlan
     */
    private function registrar(PlanDeIntervencion $plan, array $datos): FirmaPlan
    {
        $firma = FirmaPlan::firstOrNew(['plan_id' => $plan->id, 'version' => $plan->version]);
        $firma->setAttribute('metodo_firma', 'manuscrita');
        foreach ($datos as $atributo => $valor) {
            $firma->setAttribute($atributo, $valor);
        }
        $firma->save();

        return $firma;
    }
}
