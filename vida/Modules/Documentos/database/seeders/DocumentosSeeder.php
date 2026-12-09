<?php

namespace Modules\Documentos\Database\Seeders;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;
use Modules\Documentos\Enums\TipoInforme;
use Modules\Documentos\Models\PlantillaInforme;

/**
 * Siembra los datos iniciales del módulo Documentos.
 *
 * Crea:
 * 1. Los tipos documentales de la custodia v2 (TiposDocumentalesSeeder).
 * 2. Los parámetros configurables de ejemplo de los informes (ParametroInformeSeeder).
 * 3. Una plantilla de informe de ejemplo en la UO raíz (inactiva por defecto).
 */
class DocumentosSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    /**
     * Siembra tipos documentales, parámetros y plantilla de ejemplo.
     *
     * @return void
     */
    public function run(): void
    {
        $this->call(TiposDocumentalesSeeder::class);
        $this->call(ParametroInformeSeeder::class);
        $this->sembrarPlantillaEjemplo();
    }

    // -------------------------------------------------------------------------
    // Plantilla de ejemplo
    // -------------------------------------------------------------------------

    private function sembrarPlantillaEjemplo(): void
    {
        // Solo crear si no existe ya una plantilla de ejemplo con este nombre
        if (PlantillaInforme::where('nombre', 'Plantilla de ejemplo — Informe Social')->exists()) {
            return;
        }

        // Buscar la UO raíz (sin parent)
        $uoRaiz = UnidadOrganizativa::whereNull('parent_id')->orderBy('id')->first();

        if (! $uoRaiz) {
            $this->command?->warn('No existe UO raíz. La plantilla de ejemplo no se crea.');

            return;
        }

        // El admin del sistema (primer usuario) o null
        $adminId = User::orderBy('id')->value('id') ?? null;

        if (! $adminId) {
            $this->command?->warn('No existe ningún usuario. La plantilla de ejemplo no se crea.');

            return;
        }

        PlantillaInforme::create([
            'nombre' => 'Plantilla de ejemplo — Informe Social',
            'descripcion' => 'Plantilla básica de informe social con datos del ciudadano y sección de valoración libre. Inactiva — actívela y adapte las secciones antes de usar en producción.',
            'tipo_informe' => TipoInforme::InformeSocial->value,
            'unidad_organizativa_id' => $uoRaiz->id,
            'secciones' => [
                [
                    'id' => 'datos_ciudadano',
                    'titulo' => 'Datos del ciudadano',
                    'tipo' => 'automatico',
                    'fuente' => 'ciudadano.datos_basicos',
                    'obligatorio' => false,
                ],
                [
                    'id' => 'valoracion',
                    'titulo' => 'Valoración',
                    'tipo' => 'texto_libre',
                    'instrucciones' => 'Describa la situación social del ciudadano y el resultado de la valoración profesional.',
                    'obligatorio' => true,
                ],
            ],
            'activa' => false,
            'creada_por' => $adminId,
        ]);
    }
}
