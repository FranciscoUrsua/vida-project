<?php

namespace Modules\Requisitos\Services;

use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\RequisitoEnCentro;

/**
 * Los requisitos que aplican hoy a una persona en unos centros, con su resultado (§7.3 del diseño de
 * consentimientos: la tarjeta de la ficha). Prueba cada acción en cada centro, y los requisitos de un
 * tipo de plan o de una actividad del centro con su propio contexto. No audita: es una consulta.
 */
class RequisitosDePersona
{
    public function __construct(private readonly VerificadorRequisitos $verificador) {}

    /**
     * @param iterable<Centro> $centros
     *
     * @return list<RequisitoEnCentro> Sin repetir requisito en un mismo centro.
     */
    public function enCentros(Ciudadano $persona, iterable $centros, User $usuario): array
    {
        // Una sola consulta de requisitos para todas las acciones y centros (correcciones 11-14, tarea 9.2)
        $activos = RequisitoAccion::activos()->orderBy('id')->get();
        $porAmbito = $activos->groupBy(fn (RequisitoAccion $r) => $r->ambito_tipo->value);
        $filas = [];

        foreach ($centros as $centro) {
            foreach ($this->contextos($centro, $usuario, $porAmbito) as $contexto) {
                $verificacion = $this->verificador->verificar($contexto, $persona, $activos);

                foreach ($verificacion->detalles as $detalle) {
                    $filas[$centro->id.'-'.$detalle->requisito->id] ??= new RequisitoEnCentro($centro, $detalle, $verificacion);
                }
            }
        }

        return array_values($filas);
    }

    /**
     * Contexto de cada acción en el centro, y uno más por cada tipo de plan y cada actividad del centro
     * que tengan requisitos.
     *
     * @param Collection<string, EloquentCollection<int, RequisitoAccion>> $porAmbito
     *
     * @return list<ContextoAccion>
     */
    private function contextos(Centro $centro, User $usuario, Collection $porAmbito): array
    {
        $contextos = array_map(fn (AccionRequisito $accion) => new ContextoAccion($accion, $centro, $usuario), AccionRequisito::cases());

        foreach ($porAmbito->get(AmbitoRequisito::TipoPlan->value, collect())->pluck('ambito_id')->unique() as $tipoPlanId) {
            $contextos[] = new ContextoAccion(AccionRequisito::CrearPlan, $centro, $usuario, tipoPlanId: (int) $tipoPlanId);
        }

        $actividades = $porAmbito->get(AmbitoRequisito::Actividad->value, collect())->pluck('ambito_id')->unique();
        if ($actividades->isNotEmpty()) {
            Actividad::whereIn('id', $actividades)->where('centro_id', $centro->id)->get()
                ->each(function (Actividad $actividad) use (&$contextos, $usuario): void {
                    $contextos[] = ContextoAccion::paraActividad($actividad, $usuario);
                });
        }

        return $contextos;
    }
}
