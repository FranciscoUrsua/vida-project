<?php

namespace Database\Seeders\Demo\Ciam;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Services\AccesoExpediente;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Models\TipoActividad;
use Modules\Prestaciones\Models\Prestacion;
use RuntimeException;

/** Escenas complementarias del guion, dentro de la carga común del mundo CIAM. */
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

    private Carbon $referencia;

    protected function cargar(): void
    {
        $this->referencia = today();
        $this->tallerAdolescentes();
        $this->sesionesFuturasGrupoMalestares();
        $this->luciaAsignadaAlCss();
        $this->accesosLucia();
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
            'tipo_actividad_id' => TipoActividad::where('slug', 'formacion')->firstOrFail()->id,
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
                'fecha' => $this->fechaFutura($fecha),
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
        $actividad = $this->delMundo('ciam_demo.taller_malestares', Actividad::class) ?? throw new RuntimeException('Falta el grupo de malestares del mundo.');

        foreach (self::SESIONES_GRUPO_MALESTARES as $fecha) {
            $this->registrador->obtenerOCrear("ciam_demo.taller_malestares.sesion_{$fecha}", SesionActividad::class, fn () => SesionActividad::create([
                'actividad_id' => $actividad->id,
                'fecha' => $this->fechaFutura($fecha),
                'hora_inicio' => '17:00',
                'hora_fin' => '18:30',
                'estado' => 'programada',
            ]));
        }
        $this->momento(null);
    }

    private function fechaFutura(string $fecha): string
    {
        $dias = (int) Carbon::parse('2026-12-21')->diffInDays(Carbon::parse($fecha));

        return $this->referencia->copy()->addDays($dias)->toDateString();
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
