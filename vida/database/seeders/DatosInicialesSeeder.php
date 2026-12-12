<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Centro\Database\Seeders\CatalogosCentroSeeder;
use Modules\Centro\Database\Seeders\TiposCentroSeeder;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Comunitaria\Database\Seeders\CatalogosComunitariaSeeder;
use Modules\Consentimientos\Database\Seeders\TiposConsentimientoCiamSeeder;
use Modules\Documentos\Database\Seeders\TiposDocumentalesSeeder;
use Modules\Encuestas\Database\Seeders\EncuestaVersionInicialSeeder;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Intervencion\Database\Seeders\AreasEncargoSeeder;
use Modules\Intervencion\Database\Seeders\FichaSociodemograficaSeeder;
use Modules\Intervencion\Database\Seeders\TipoPlanSeeder;
use Modules\Organizacion\Database\Seeders\OrganizacionSeeder;
use Modules\Prestaciones\Database\Seeders\CatalogosSistemaSeeder;
use Modules\Prestaciones\Database\Seeders\PrestacionesSeeder;

/**
 * Seeder de entrada para producción: solo los datos institucionales de tipo (a) del criterio RB1
 * (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`).
 *
 * Cada seeder llamado solo crea lo que falta y no sobrescribe, así que se puede volver a lanzar
 * tras una actualización. Nada de datos de ejemplo ni de prueba: la configuración de cada
 * organización (centros, tipos de slot, tipos de cita, horarios, plantillas, fichas de valoración,
 * parámetros de informe) se crea en el backoffice. `DatabaseSeeder` sigue siendo el de desarrollo.
 */
class DatosInicialesSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            PermisosSeeder::class,
            RolesSeeder::class,
            ConfiguracionRolesSeeder::class,
            // Configuración global, colectivos protegidos, SAMUR Social, distritos, barrios y secciones
            OrganizacionSeeder::class,
            TiposUnidadOrganizativaSeeder::class,
            // Necesita `nombre_organizacion` (OrganizacionSeeder) y los tipos de UO
            UnidadOrganizativaRaizSeeder::class,
            TipoRelacionSeeder::class,
            CargosSeeder::class,
            RolesSugeridosCargoSeeder::class,
            TitulacionesSeeder::class,
            TiposRelacionProfesionalSeeder::class,
            // Incluye `centro.tipo`, del que salen los tipos de centro
            CatalogosSistemaSeeder::class,
            CatalogosOficialesSeeder::class,
            CatalogosComunitariaSeeder::class,
            CatalogosCentroSeeder::class,
            // Necesita `centro.tipo` y la UO raíz
            TiposCentroSeeder::class,
            // Ofrece los planes de ASP en `css_general` (necesita los tipos de centro)
            TipoPlanSeeder::class,
            TiposDocumentalesSeeder::class,
            // Enlaza las prestaciones a los tipos de centro por código (necesita TiposCentroSeeder)
            PrestacionesSeeder::class,
            EscalaSeeder::class,
            // Enlaza las escalas; las fichas de valoración son de cada organización (DS-2026-12-07-01)
            AreasEncargoSeeder::class,
            FichaSociodemograficaSeeder::class,
            PerfilesAnonimizacionSeeder::class,
            // Versión 1 de la encuesta de satisfacción (también la crea su migración)
            EncuestaVersionInicialSeeder::class,
            // Tipos de consentimiento del CIAM Puente de Vallecas, si existe (paso 9 de consentimientos)
            TiposConsentimientoCiamSeeder::class,
        ]);
    }
}
