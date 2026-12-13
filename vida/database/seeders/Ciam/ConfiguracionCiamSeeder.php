<?php

namespace Database\Seeders\Ciam;

use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;
use Modules\Centro\Models\TipoCentro;

/**
 * Configuración del CIAM para la demo del 21 dic (docs/instrucciones-cli/2026-12-configuracion-ciam-demo.md):
 * lo mismo que haría un administrador en Filament, hecho reproducible. Solo datos.
 *
 * Idempotente: cada pieza se busca por su código o slug; si existe, no se toca (puede haberse
 * editado en Filament) y se dice. No corre en producción hasta que las responsables de los CIAM
 * validen los contenidos.
 */
class ConfiguracionCiamSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    public const TIPO_CENTRO = 'ciam';

    public function run(): void
    {
        $tipoCentro = TipoCentro::where('codigo', self::TIPO_CENTRO)->first();
        if ($tipoCentro === null) {
            $this->command->warn('No existe el tipo de centro «'.self::TIPO_CENTRO.'»: no se configura nada.');

            return;
        }

        $informe = new InformeConfiguracion($this->command);

        (new PrestacionesCiam($tipoCentro, $informe))->aplicar();
        (new EscalasCiam($informe))->aplicar();
        (new FichasCiam($tipoCentro, $informe))->aplicar();
        (new TiposPlanCiam($tipoCentro, $informe))->aplicar();

        $informe->resumen();
    }
}
