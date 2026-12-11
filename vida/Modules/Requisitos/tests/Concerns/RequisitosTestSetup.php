<?php

namespace Modules\Requisitos\Tests\Concerns;

use App\Models\Ciudadano;
use App\Models\User;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoActividad;
use Modules\Ciudadania\Tests\Concerns\RepresentacionTestSetup;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Services\RegistroTiposRequisito;
use Modules\Requisitos\Support\Condicion;
use Modules\Requisitos\Support\ContextoAccion;

/**
 * Escenario del motor de requisitos: el de representación legal, profesionales del CIAM Puente de
 * Vallecas y el tipo de requisito de prueba registrado.
 */
trait RequisitosTestSetup
{
    use RepresentacionTestSetup;

    protected User $psicologaVallecas;

    protected User $directoraVallecas;

    protected function montarRequisitos(): void
    {
        $this->montarRepresentacion();
        $this->psicologaVallecas = $this->usuario('psicologa.vallecas', 'intervencion', $this->uoCiamVallecas);
        $this->directoraVallecas = $this->directora('directora.vallecas', $this->ciamVallecas);
        app(RegistroTiposRequisito::class)->registrar(new TipoRequisitoDePrueba);
    }

    protected function requisito(
        AccionRequisito $accion,
        AmbitoRequisito $ambito,
        ?int $ambitoId,
        string $resultado,
        NivelRequisito $nivel = NivelRequisito::Bloqueante,
        ?Condicion $condicion = null,
    ): RequisitoAccion {
        return RequisitoAccion::create([
            'accion' => $accion,
            'ambito_tipo' => $ambito,
            'ambito_id' => $ambitoId,
            'condicion' => $condicion?->aArray(),
            'tipo_requisito' => TipoRequisitoDePrueba::CLAVE,
            'parametros' => ['resultado' => $resultado],
            'nivel' => $nivel,
            'activo' => true,
        ]);
    }

    protected function actividadEn(Centro $centro, string $nombre): Actividad
    {
        return Actividad::create([
            'centro_id' => $centro->id,
            'tipo_actividad_id' => TipoActividad::firstOrCreate(['nombre' => 'Taller'], ['activo' => true])->id,
            'nombre' => $nombre,
            'modo_acceso' => 'libre',
            'requiere_inscripcion_centro' => false,
            'activa' => true,
            'fecha_alta' => '2026-01-01',
        ]);
    }

    protected function contextoCita(?User $usuario = null, ?Centro $centro = null): ContextoAccion
    {
        return new ContextoAccion(AccionRequisito::DarCita, $centro ?? $this->ciamVallecas, $usuario ?? $this->psicologaVallecas);
    }

    protected function personaAdulta(): Ciudadano
    {
        return $this->ana;
    }
}
