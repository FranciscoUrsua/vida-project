<?php

namespace Database\Seeders\Demo\Ciam;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Services\AccesoExpediente;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Models\TipoActividad;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Intervencion\Models\ObjetivoCatalogo;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Prestaciones\Models\Prestacion;
use Modules\Usuarios\Models\UsuarioRol;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Symfony\Component\Yaml\Yaml;

/**
 * Deja staging como lo da por hecho el guion de la demo del 21 dic
 * (docs/guion-demo-ciam-2026-12-21.md; instrucción `2026-12-datos-demo-ciam.md`, paso 4).
 * Completa lo que `DemoCiamSeeder` no dejó y corrige lo que estaba distinto, sin duplicar: se
 * puede relanzar. Después de `DemoCiamSeeder`; la escena de Alba es `DemoCiamConsentimientosSeeder`,
 * que guarda ficheros en la custodia y se lanza aparte, como www-data.
 */
class DemoCiamGuionSeeder extends EscenasCiam
{
    public const ACTIVIDAD = 'Taller «Relaciones sanas» para chicas adolescentes';

    public const MESA = GuionDemoCiam::MESA;

    /** Sesiones del taller, después del 22 dic para que estén por venir el día de la demo. */
    public const SESIONES_TALLER = ['2026-12-23', '2026-12-30', '2027-01-13'];

    public const GRUPO_MALESTARES = 'Grupo «Cuerpo, cuidados y malestar»';

    /** Escena 7: sesiones por venir del grupo de Inés, para prescribirlo en directo desde la Historia Social. */
    public const SESIONES_GRUPO_MALESTARES = ['2026-12-22', '2026-12-23'];

    /** Accesos de lectura del equipo a la historia de Lucía, para la auditoría (escena 8). */
    public const ACCESOS_LUCIA = [
        'ts1.ciam@vida.local' => '2026-11-20 10:15',
        'psicologa.ciam@vida.local' => '2026-12-09 12:05',
        'abogada.ciam@vida.local' => '2026-12-11 09:30',
    ];

    protected function cargar(): void
    {
        $this->abogadaConIntervencion();
        $this->objetivosSinNumero();
        $this->tallerAdolescentes();
        $this->sesionesFuturasGrupoMalestares();
        $this->luciaAsignadaAlCss();
        $this->contactosMesa();
        $this->accesosLucia();
    }

    /**
     * Guion §1: la abogada tiene intervención (lee la historia del equipo). El 16 nov se le puso
     * `consulta_profesional` en lugar de `intervencion`; se revoca esa asignación y se le da la del guion.
     */
    private function abogadaConIntervencion(): void
    {
        $abogada = $this->usuario('abogada.ciam@vida.local');
        $intervencion = Role::where('name', 'intervencion')->where('guard_name', 'web')->firstOrFail();

        UsuarioRol::where('usuario_id', $abogada->id)->vigentes()->where('rol_id', '!=', $intervencion->id)->get()
            ->each(fn (UsuarioRol $asignacion) => $asignacion->update(['estado' => 'inactivo', 'fecha_fin' => today()]));

        if (! UsuarioRol::where('usuario_id', $abogada->id)->where('rol_id', $intervencion->id)->vigentes()->exists()) {
            $this->registrador->obtenerOCrear('ciam_demo.abogada.rol.intervencion', UsuarioRol::class, fn () => UsuarioRol::create([
                'usuario_id' => $abogada->id,
                'rol_id' => $intervencion->id,
                'fecha_inicio' => today(),
                'estado' => 'activo',
            ]));
        }

        // Spatie, en línea con `usuario_rol`: tenía también `intervencion` sin asignación vigente
        $vigentes = Role::whereIn('id', UsuarioRol::where('usuario_id', $abogada->id)->vigentes()->pluck('rol_id'))->pluck('name')->all();
        $abogada->syncRoles($vigentes);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Paso 3.3: sin el «N. » del bloque del documento fuente, en el catálogo de los tipos del CIAM y
     * en los objetivos ya copiados a los planes; el documento del plan numera solo.
     */
    private function objetivosSinNumero(): void
    {
        $slugs = array_column(Yaml::parseFile(database_path('municipios/madrid/servicios/ciam/tipos_plan.yaml'))['tipos_plan'], 'slug');
        $tipos = TipoPlan::whereIn('slug', $slugs)->pluck('id');
        $patron = '^[0-9]+\. ';

        ObjetivoCatalogo::whereIn('tipo_plan_id', $tipos)->where('texto', '~', $patron)
            ->update(['texto' => DB::raw("regexp_replace(texto, '{$patron}', '')")]);
        DB::table('plan_objetivos')
            ->whereIn('plan_id', DB::table('planes_intervencion')->whereIn('tipo_plan_id', $tipos)->select('id'))
            ->where('texto', '~', $patron)
            ->update(['texto' => DB::raw("regexp_replace(texto, '{$patron}', '')")]);
    }

    /**
     * Escena 6: una actividad abierta del CIAM, de acceso libre y con plazas, en la que recepción
     * inscribe a Nerea. El requisito salvable de autorización para menores es del centro.
     */
    private function tallerAdolescentes(): void
    {
        $this->momento('2026-12-01 09:00');
        $actividad = $this->registrador->obtenerOCrear('ciam_demo.taller_adolescentes', Actividad::class, fn () => Actividad::create([
            'centro_id' => $this->ciam->id,
            'tipo_actividad_id' => TipoActividad::firstOrCreate(['slug' => 'taller'], ['nombre' => 'Taller', 'activo' => true])->id,
            'prestacion_id' => Prestacion::where('codigo', 'intervencion_grupal')->value('id'),
            'nombre' => self::ACTIVIDAD,
            'descripcion' => 'Tres sesiones para chicas de 13 a 17 años sobre buen trato, control en las relaciones y redes sociales.',
            'modo_acceso' => 'libre',
            'aforo_total' => 12,
            'aforo_prescripcion' => 0,
            'requiere_inscripcion_centro' => false,
            'activa' => true,
            'fecha_alta' => today(),
        ]));

        foreach (self::SESIONES_TALLER as $n => $fecha) {
            $this->registrador->obtenerOCrear("ciam_demo.taller_adolescentes.sesion_{$n}", SesionActividad::class, fn () => SesionActividad::create([
                'actividad_id' => $actividad->id,
                'fecha' => $fecha,
                'hora_inicio' => '17:30',
                'hora_fin' => '19:00',
                'estado' => 'programada',
            ]));
        }
        $this->momento(null);
    }

    /**
     * Escena 7: las seis sesiones del grupo están celebradas y «Prescribir recurso» solo ofrece
     * sesiones programadas desde hoy; con estas dos, sin inscritas, se prescribe en directo.
     */
    private function sesionesFuturasGrupoMalestares(): void
    {
        $this->momento('2026-12-17 09:00');
        $actividad = Actividad::where('centro_id', $this->ciam->id)->where('nombre', self::GRUPO_MALESTARES)->firstOrFail();

        foreach (self::SESIONES_GRUPO_MALESTARES as $fecha) {
            $this->registrador->obtenerOCrear("ciam_demo.taller_malestares.sesion_{$fecha}", SesionActividad::class, fn () => SesionActividad::create([
                'actividad_id' => $actividad->id,
                'fecha' => $fecha,
                'hora_inicio' => '17:00',
                'hora_fin' => '18:30',
                'estado' => 'programada',
            ]));
        }
        $this->momento(null);
    }

    /**
     * Lucía Moreno sale «Sin centro asignado»: se le asigna su CSS, el de Entrevías. A mano y no
     * por domicilio, porque los datos territoriales de staging no sirven (la segunda versión del
     * entorno de demo partirá de los seeders comunes y de Madrid). La asignación no da acceso:
     * ts1.css sigue sin verla (escena 3).
     */
    private function luciaAsignadaAlCss(): void
    {
        $lucia = $this->registrador->buscar('ciam_demo.lucia', Ciudadano::class);
        if (! $lucia instanceof Ciudadano) {
            throw new RuntimeException('Falta Lucía (ciam_demo.lucia): lanza antes DemoCiamSeeder.');
        }

        $this->momento('2026-09-01 09:00');
        $this->asignarCentro('ciam_demo.lucia', $lucia, $this->css);
        $this->momento(null);
    }

    /** Escena 8: la Mesa de Igualdad con más de un contacto. */
    private function contactosMesa(): void
    {
        $mesa = EspacioComunitario::where('nombre', self::MESA)->first();
        if ($mesa === null) {
            throw new RuntimeException('Falta la '.self::MESA.' del mundo «Prueba CIAM».');
        }

        $contactos = [
            'ciam_demo.mesa.contacto_cmsc' => ['nombre' => 'Rocío', 'apellidos' => 'Garrido (prueba)', 'cargo' => 'Técnica de igualdad de la Junta Municipal', 'email' => 'igualdad.junta@prueba.test', 'telefono' => '910000101'],
            'ciam_demo.mesa.contacto_asociacion' => ['nombre' => 'Amparo', 'apellidos' => 'Serrano (prueba)', 'cargo' => 'Asociación de mujeres del barrio', 'email' => 'asociacion.mujeres@prueba.test', 'telefono' => '910000102'],
        ];
        foreach ($contactos as $clave => $datos) {
            $this->registrador->obtenerOCrear($clave, ContactoComunitario::class, fn () => ContactoComunitario::create($datos + [
                'contactable_type' => $mesa->getMorphClass(),
                'contactable_id' => $mesa->id,
                'es_referencia' => false,
                'activo' => true,
            ]));
        }
    }

    /**
     * Escena 8: accesos del equipo a la historia de Lucía en la auditoría, registrados como lo hace
     * la aplicación al abrirla. Un acceso por profesional; si ya hay uno, no se repite.
     */
    private function accesosLucia(): void
    {
        $lucia = $this->delMundo('ciam_demo.lucia', Ciudadano::class);
        $historia = $this->delMundo('ciam_demo.lucia.historia', HistoriaSocial::class);
        if ($lucia === null || $historia === null) {
            throw new RuntimeException('Falta Lucía: lanza antes DemoCiamSeeder.');
        }

        foreach (self::ACCESOS_LUCIA as $email => $momento) {
            $usuario = $this->usuario($email);
            $yaHay = DB::table('audits')->where('ciudadano_id', $lucia->id)->where('user_id', $usuario->id)
                ->whereIn('accion', ['ver', 'acceso_restringido'])->exists();
            if ($yaHay) {
                continue;
            }

            $this->momento($momento);
            app(AccesoExpediente::class)->historia($this->como($usuario), $historia->id);
        }
        $this->momento(null);
    }
}
