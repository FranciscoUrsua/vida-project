<?php

namespace Tests\Concerns;

use App\Services\Municipios\Carga\CargadorPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Modules\Organizacion\Database\Seeders\DistritosSeeder;
use RuntimeException;

/**
 * Datos de Madrid para los tests que los necesitan: una base migrada ya no los trae (separación del
 * municipio, tarea 1.2). Salen del paquete `madrid` con el cargador (tarea 2.4), con solo los
 * módulos que hacen falta, para no cargar los 290 centros o las prestaciones sin necesidad.
 */
trait ConDatosMunicipioMadrid
{
    /** Solo los 21 distritos de Madrid: para los tests que montan sus propios barrios y secciones. */
    protected function cargarDistritosMadrid(): void
    {
        $this->seed(DistritosSeeder::class);
    }

    /** Las UO y los 14 tipos de centro de Madrid: para lo que los necesita (planes, prestaciones). */
    protected function cargarTiposCentroMadrid(): void
    {
        $this->cargarPaqueteMadrid(['organizacion', 'tipos_centro']);
    }

    /** Las UO, los tipos de centro y los tipos de plan de Madrid. */
    protected function cargarTiposPlanMadrid(): void
    {
        $this->cargarPaqueteMadrid(['organizacion', 'tipos_centro', 'tipos_plan']);
    }

    /** Distritos, barrios y secciones censales de Madrid. */
    protected function cargarTerritorioMadrid(): void
    {
        $this->cargarPaqueteMadrid(['territorio']);
    }

    /** Los tipos de consentimiento del CIAM, en el centro «CIAM Puente de Vallecas» que haya montado el test. */
    protected function cargarConsentimientosMadrid(): InformeCarga
    {
        return $this->cargarPaqueteMadrid(['consentimientos']);
    }

    /** Todo el paquete; antes, lo general (`DatosInicialesSeeder` o lo que el test necesite). */
    protected function cargarMunicipioMadrid(): InformeCarga
    {
        return $this->cargarPaqueteMadrid();
    }

    /** @param list<string>|null $modulos */
    protected function cargarPaqueteMadrid(?array $modulos = null): InformeCarga
    {
        $resultado = app(CargadorPaquete::class)->cargar(PaqueteMunicipal::porSlug('madrid'), $modulos);

        return $resultado['informe'] ?? throw new RuntimeException('El paquete madrid no valida: '.implode('; ', array_map('strval', $resultado['validacion']->errores)));
    }
}
