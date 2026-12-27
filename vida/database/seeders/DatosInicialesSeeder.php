<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Centro\Database\Seeders\CatalogosCentroSeeder;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Comunitaria\Database\Seeders\CatalogosComunitariaSeeder;
use Modules\Documentos\Database\Seeders\TiposDocumentalesSeeder;
use Modules\Encuestas\Database\Seeders\EncuestaVersionInicialSeeder;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Intervencion\Database\Seeders\AreasEncargoSeeder;
use Modules\Intervencion\Database\Seeders\FichasGeneralesSeeder;
use Modules\Intervencion\Database\Seeders\FichaSociodemograficaSeeder;
use Modules\Organizacion\Database\Seeders\OrganizacionSeeder;
use Modules\Prestaciones\Database\Seeders\CatalogosSistemaSeeder;

/**
 * Fuente única de datos generales: solo los datos institucionales de tipo (a) del criterio RB1
 * (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`).
 *
 * Cada seeder llamado solo crea lo que falta y no sobrescribe, así que se puede volver a lanzar
 * tras una actualización. Nada de datos de ejemplo ni de prueba: la configuración de cada
 * organización (centros, tipos de slot, tipos de cita, horarios, plantillas, sus fichas de
 * valoración, parámetros de informe) se incorpora mediante el paquete municipal o el backoffice.
 *
 * Nada de un municipio concreto (separación del municipio, tarea 1.3): sin UO, tipos de
 * centro, tipos de plan ni prestaciones no se pueden crear centros ni abrir planes hasta cargar el
 * paquete del municipio (`vida:municipio:cargar <slug>`) o configurarlos en el backoffice.
 */
class DatosInicialesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermisosSeeder::class,
            RolesSeeder::class,
            ConfiguracionRolesSeeder::class,
            // Claves de configuración, vacías, y colectivos protegidos
            OrganizacionSeeder::class,
            TiposUnidadOrganizativaSeeder::class,
            TipoRelacionSeeder::class,
            CargosSeeder::class,
            RolesSugeridosCargoSeeder::class,
            TitulacionesSeeder::class,
            TiposRelacionProfesionalSeeder::class,
            CatalogosSistemaSeeder::class,
            CatalogosOficialesSeeder::class,
            CatalogosComunitariaSeeder::class,
            CatalogosCentroSeeder::class,
            TiposDocumentalesSeeder::class,
            EscalaSeeder::class,
            // Las tres fichas generales y las áreas, que las enlazan con las escalas (DS-2026-12-14-11);
            // las demás fichas de valoración son de cada organización (DS-2026-12-07-01)
            FichasGeneralesSeeder::class,
            AreasEncargoSeeder::class,
            FichaSociodemograficaSeeder::class,
            PerfilesAnonimizacionSeeder::class,
            // Versión 1 de la encuesta de satisfacción (también la crea su migración)
            EncuestaVersionInicialSeeder::class,
        ]);

        $this->command->warn('Siguiente paso: php artisan vida:crear-admin');
        $this->command->warn('Y, si el municipio tiene paquete, cargarlo: php artisan vida:municipio:cargar <slug> (database/municipios/)');
    }
}
