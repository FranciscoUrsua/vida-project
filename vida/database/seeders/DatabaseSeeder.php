<?php

namespace Database\Seeders;

use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Database\Seeders\Municipios\Madrid\CentroSeeder;
use Database\Seeders\Municipios\Madrid\ConfiguracionMadridSeeder;
use Database\Seeders\Municipios\Madrid\DistritosSeeder;
use Database\Seeders\Municipios\Madrid\ParametroInformeSeeder;
use Database\Seeders\Municipios\Madrid\ServiciosEmergenciaSeeder;
use Database\Seeders\Municipios\Madrid\UnidadesTerritorialesSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Modules\Agenda\Database\Seeders\AgendaSeeder;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Documentos\Database\Seeders\DocumentosSeeder;
use Modules\Escalas\Database\Seeders\EscalaSeeder;
use Modules\Intervencion\Database\Seeders\AreasEncargoSeeder;
use Modules\Intervencion\Database\Seeders\FichaSociodemograficaSeeder;
use Modules\Intervencion\Database\Seeders\IntervencionSeeder;
use Modules\Organizacion\Database\Seeders\OrganizacionSeeder;
use Modules\Prestaciones\Database\Seeders\CatalogosSistemaSeeder;
use Modules\Prestaciones\Database\Seeders\PrestacionesSeeder;

/**
 * Seeder principal de la base de datos.
 *
 * Orquesta la ejecución de todos los seeders en el orden correcto.
 * El orden importa: RolesSeeder depende de PermisosSeeder,
 * y los seeders de módulos deben ejecutarse después de los del core.
 *
 * Los tipos de centro vienen del paquete del municipio, que no carga ningún seeder (separación del
 * municipio de Madrid, tarea 2.8). Un entorno de desarrollo nuevo: `migrate:fresh`, `db:seed
 * --class=DatosInicialesSeeder`, `vida:municipio:cargar madrid` y, después, `db:seed`. Sin el
 * paquete, `CentroSeeder` se niega diciendo que hay que cargarlo.
 */
class DatabaseSeeder extends Seeder
{
    use SoloFueraDeProduccion;
    use WithoutModelEvents;

    /**
     * Ejecuta los seeders en el orden correcto de dependencias.
     */
    public function run(): void
    {
        // 1. Permisos atómicos (contratos del sistema)
        $this->call(PermisosSeeder::class);

        // 2. Roles con sus permisos asignados
        $this->call(RolesSeeder::class);
        $this->call(ConfiguracionRolesSeeder::class);

        // 3. Estructura de Unidades Organizativas de ejemplo
        $this->call(UoSeeder::class);

        // 4. Datos del módulo Organizacion (configuración y colectivos) y, de Madrid, sus valores,
        // el SAMUR Social y el territorio: el entorno de desarrollo es de Madrid
        $this->call(OrganizacionSeeder::class);
        $this->call(ConfiguracionMadridSeeder::class);
        $this->call(ServiciosEmergenciaSeeder::class);
        $this->call(DistritosSeeder::class);
        $this->call(UnidadesTerritorialesSeeder::class);

        // 5. Catálogos del módulo Ciudadanía
        $this->call(TipoRelacionSeeder::class);

        // 6. Catálogos del módulo Profesional
        $this->call(CargosSeeder::class);
        $this->call(RolesSugeridosCargoSeeder::class);
        $this->call(TitulacionesSeeder::class);
        $this->call(TiposRelacionProfesionalSeeder::class);

        // 7. Catálogos del sistema (el `centro.tipo` y los tipos de centro vienen del paquete)
        $this->call(CatalogosSistemaSeeder::class);
        // 7 ter. Catálogos comunes desde fuentes oficiales (países, estudios, situación laboral, idiomas)
        $this->call(CatalogosOficialesSeeder::class);

        // 7 bis. Módulo Centro: catálogos base, tipos de centro, 3 centros de ejemplo y red
        $this->call(CentroSeeder::class);

        // 8. Módulo Prestaciones: prestaciones de cartera
        $this->call(PrestacionesSeeder::class);

        // 9. Módulo Agenda: horario y tipos de slot de ejemplo (requiere centros)
        $this->call(AgendaSeeder::class);

        // 10. Módulo Documentos: catálogos y plantilla de informe de ejemplo
        $this->call(DocumentosSeeder::class);
        // Parámetros de los informes con los valores de Madrid (salió de DocumentosSeeder, tarea 3.8)
        $this->call(ParametroInformeSeeder::class);

        // 11. Módulo Intervención: tipos de ficha y valoración
        $this->call(IntervencionSeeder::class);

        // 12. Módulo Escalas: instrumentos de valoración (Barthel, Pfeiffer, Lawton-Brody)
        $this->call(EscalaSeeder::class);

        // 12 bis. Áreas del encargo profesional con sus fichas y escalas (requiere 11 y 12)
        $this->call(AreasEncargoSeeder::class);

        // Ficha inicial de la persona «Datos sociodemográficos» (necesita los catálogos oficiales)
        $this->call(FichaSociodemograficaSeeder::class);

        // 13. Perfiles de anonimización predefinidos del sistema
        $this->call(PerfilesAnonimizacionSeeder::class);

        // Sin usuarios: el repositorio es público. El administrador, con `php artisan vida:crear-admin`;
        // los usuarios de desarrollo, de un mundo de demo con el fichero local de credenciales.
    }
}
