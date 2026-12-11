<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\TipoCentro\TipoCentroService;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\QuienResponde;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\ImpresionEncuesta;
use Modules\Encuestas\Services\FolioService;
use Modules\Encuestas\Services\GestionRecogidaService;
use Modules\Encuestas\Services\GrabacionService;
use Modules\Encuestas\Services\ImpresionService;
use Modules\Encuestas\Support\DatosGrabacion;
use RuntimeException;

/**
 * Datos de prueba de las encuestas de satisfacción en staging (paso 8 de
 * docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md), en el CIAM Puente de
 * Vallecas: activa la opción en el tipo `ciam` (solo aquí, no en una migración), imprime 20 hojas
 * en noviembre y 10 en diciembre, graba 25 encuestas (16 en papel y 9 por entrevista; 7 con el
 * «Taller de empoderamiento», 2 con el «Grupo de apoyo familiares VVG» y 3 con la prestación CIAM)
 * y anula 2 folios. Todo por los servicios del módulo, con la fecha simulada de cada paso, así que
 * los recuentos diarios cuadran con las respuestas.
 *
 * Anonimato (RN-05): ni las respuestas ni los folios se apuntan en demo_world_registros, que
 * guarda la fecha y hora del registro. Solo se registran las tres impresiones (etiqueta TEST_CIAM),
 * que hacen de marca: si ya están, no se crea nada. Las respuestas son de solo inserción (RN-12):
 * no se pueden borrar después.
 *
 * Se lanza con `php artisan db:seed --class="Database\Seeders\Demo\EncuestasPruebaSeeder"`; con
 * ENCUESTAS_DRY_RUN=1 hace todo y lo deshace al final.
 */
class EncuestasPruebaSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    private const ETIQUETA = 'TEST_CIAM';

    private const MARCA = 'encuestas.impresion.noviembre_1';

    private DemoRegistrador $registrador;

    private Centro $centro;

    private int $actividadA;

    private int $actividadB;

    private int $prestacion;

    /** Contador de encuestas grabadas, para repartir quién responde. */
    private int $grabadas = 0;

    public function run(): void
    {
        $this->registrador = new DemoRegistrador(self::ETIQUETA);
        $dryRun = filter_var(getenv('ENCUESTAS_DRY_RUN'), FILTER_VALIDATE_BOOL);

        if ($this->registrador->buscar(self::MARCA, ImpresionEncuesta::class) !== null) {
            $this->command->info('Las encuestas de prueba ya están cargadas: no se crea nada.');

            return;
        }

        mt_srand(20261211);
        DB::beginTransaction();

        try {
            $this->cargar();
            $resumen = $this->resumen();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
            Auth::forgetUser();
        }

        $dryRun ? DB::rollBack() : DB::commit();

        $this->command->info(($dryRun ? '[simulación, deshecha] ' : '').'Creados: '.json_encode($this->registrador->resumen()['creados'], JSON_UNESCAPED_UNICODE));
        foreach ($resumen as $linea) {
            $this->command->line($linea);
        }
    }

    private function cargar(): void
    {
        $this->centro = Centro::where('nombre', 'CIAM Puente de Vallecas')->firstOrFail();
        $this->actividadA = $this->actividad('Taller de empoderamiento');
        $this->actividadB = $this->actividad('Grupo de apoyo familiares VVG');
        $this->prestacion = (int) DB::table('prestaciones')->where('nombre', 'Centros Integrales de Atención a la Mujer (CIAM)')->value('id')
            ?: throw new RuntimeException('Falta la prestación «Centros Integrales de Atención a la Mujer (CIAM)».');

        $this->activarOpcion();

        $aux1 = $this->usuario('aux1.ciam@vida.local');
        $aux2 = $this->usuario('aux2.ciam@vida.local');
        $adm1 = $this->usuario('adm1.ciam@vida.local');
        $ts1 = $this->usuario('ts1.ciam@vida.local');
        $psicologa = $this->usuario('psicologa.ciam@vida.local');
        $direccion = $this->usuario('dir.ciam@vida.local');

        // Noviembre: 20 hojas (12 del taller y 8 sin contexto), 10 grabadas en papel, 4 entrevistas, 1 anulada
        $n1 = $this->imprimir(self::MARCA, '2026-11-04 10:15', $aux1, 12, null, $this->actividadA);
        $n2 = $this->imprimir('encuestas.impresion.noviembre_2', '2026-11-05 12:40', $adm1, 8);
        $this->papel('2026-11-12 09:30', $aux1, array_slice($n1, 0, 5), actividad: $this->actividadA);
        $this->papel('2026-11-20 13:10', $aux2, [$n1[5]], actividad: $this->actividadA);
        $this->papel('2026-11-20 13:10', $aux2, array_slice($n2, 0, 4));
        $this->entrevistas('2026-11-18 11:00', $psicologa, 2, prestacion: $this->prestacion);
        $this->entrevistas('2026-11-18 11:00', $psicologa, 2);
        $this->anular('2026-11-25 10:00', $direccion, $n2[7], 'Hoja estropeada al imprimir');

        // Diciembre: 10 hojas; 6 grabadas en papel (3 de noviembre), 5 entrevistas, 1 anulada
        $d = $this->imprimir('encuestas.impresion.diciembre', '2026-12-02 09:45', $aux1, 10);
        $this->papel('2026-12-03 10:20', $aux1, [$n1[6]], actividad: $this->actividadA);
        $this->papel('2026-12-03 10:20', $aux1, [$n2[4], $n2[5]]);
        $this->papel('2026-12-09 12:30', $adm1, [$d[0], $d[1]], actividad: $this->actividadB);
        $this->papel('2026-12-09 12:30', $adm1, [$d[2]]);
        $this->entrevistas('2026-12-04 16:00', $psicologa, 1, prestacion: $this->prestacion);
        $this->entrevistas('2026-12-04 16:00', $psicologa, 1);
        $this->entrevistas('2026-12-10 10:30', $ts1, 3);
        $this->anular('2026-12-10 13:00', $direccion, $d[9], 'Hoja perdida en la sala de espera');
    }

    /** La opción en el tipo `ciam`, por el servicio y con adm_sistema como actor (queda en la auditoría). */
    private function activarOpcion(): void
    {
        $tipo = $this->centro->tipoCentro;
        if ($tipo->usa_encuestas_satisfaccion) {
            return;
        }

        $admin = $this->usuario('admin@vida.local');
        Auth::setUser($admin);
        app(TipoCentroService::class)->actualizar($tipo, ['usa_encuestas_satisfaccion' => true], $admin);
        Auth::forgetUser();
        $this->centro->refresh();
    }

    /**
     * @return list<string> Códigos de los folios impresos, en orden.
     */
    private function imprimir(string $clave, string $momento, User $usuario, int $cantidad, ?int $prestacion = null, ?int $actividad = null): array
    {
        $this->momento($momento);
        $antes = EncuestaFolio::where('centro_id', $this->centro->id)->pluck('id')->all();

        $this->registrador->obtenerOCrear($clave, ImpresionEncuesta::class, function () use ($usuario, $cantidad, $prestacion, $actividad): ImpresionEncuesta {
            app(ImpresionService::class)->imprimir($this->centro, $cantidad, $prestacion, $actividad, $usuario);

            return ImpresionEncuesta::where('centro_id', $this->centro->id)->where('usuario_id', $usuario->id)->latest('id')->firstOrFail();
        });

        return EncuestaFolio::where('centro_id', $this->centro->id)->whereNotIn('id', $antes)->orderBy('id')->pluck('codigo')->all();
    }

    /** @param list<string> $folios */
    private function papel(string $momento, User $usuario, array $folios, ?int $actividad = null): void
    {
        $this->momento($momento);
        foreach ($folios as $folio) {
            $this->grabar($usuario, CanalEncuesta::Papel, $folio, null, $actividad);
        }
    }

    private function entrevistas(string $momento, User $usuario, int $cuantas, ?int $prestacion = null): void
    {
        $this->momento($momento);
        for ($i = 0; $i < $cuantas; $i++) {
            $this->grabar($usuario, CanalEncuesta::Entrevista, null, $prestacion, null);
        }
    }

    private function grabar(User $usuario, CanalEncuesta $canal, ?string $folio, ?int $prestacion, ?int $actividad): void
    {
        $this->grabadas++;
        [$respuestas, $nsnc] = $this->respuestas();

        app(GrabacionService::class)->grabar($this->centro, new DatosGrabacion(
            canal: $canal,
            responde: $this->grabadas % 5 === 0 ? QuienResponde::FamiliarCuidador : QuienResponde::PersonaAtendida,
            folio: $folio,
            prestacionId: $prestacion,
            actividadId: $actividad,
            respuestas: $respuestas,
            nsnc: $nsnc,
        ), $usuario);
    }

    private function anular(string $momento, User $usuario, string $codigo, string $motivo): void
    {
        $this->momento($momento);
        Auth::setUser($usuario);
        app(FolioService::class)->anular(EncuestaFolio::where('codigo', $codigo)->sole(), $motivo, $usuario);
        Auth::forgetUser();
    }

    /**
     * Valores verosímiles: la mayoría entre 6 y 10, alguno bajo y algún NS/NC.
     *
     * @return array{0: array<string, int|string>, 1: list<string>}
     */
    private function respuestas(): array
    {
        $respuestas = [];
        $nsnc = [];
        foreach (['global', 'trato', 'claridad', 'escucha', 'utilidad', 'instalaciones', 'espera'] as $codigo) {
            $tirada = mt_rand(1, 100);
            match (true) {
                $tirada <= 8 => $nsnc[] = $codigo,
                $tirada <= 12 => null, // en blanco: se guarda como NS/NC (RN-10)
                $tirada <= 22 => $respuestas[$codigo] = mt_rand(2, 5),
                default => $respuestas[$codigo] = mt_rand(6, 10),
            };
        }

        $tirada = mt_rand(1, 100);
        match (true) {
            $tirada <= 72 => $respuestas['recomienda'] = 'si',
            $tirada <= 82 => $respuestas['recomienda'] = 'no',
            $tirada <= 92 => $respuestas['recomienda'] = 'no_lo_se',
            default => $nsnc[] = 'recomienda',
        };

        return [$respuestas, $nsnc];
    }

    /** @return list<string> */
    private function resumen(): array
    {
        $lineas = [];
        $filas = app(GestionRecogidaService::class)->resumenMensual(
            $this->centro,
            CarbonImmutable::parse('2026-11-01'),
            CarbonImmutable::parse('2026-12-01'),
            $this->usuario('dir.ciam@vida.local'),
        );
        foreach ($filas as $fila) {
            $lineas[] = sprintf(
                '%s: impresas %d, grabadas %d, pendientes %d, anuladas %d; papel %d, entrevistas %d',
                substr($fila['periodo'], 0, 7), $fila['impresos'], $fila['grabados'], $fila['pendientes'], $fila['anulados'],
                $fila['por_canal']['papel'], $fila['por_canal']['entrevista'],
            );
        }
        $porContexto = DB::table('encuesta_respuestas')->where('centro_id', $this->centro->id)
            ->selectRaw("COALESCE('actividad '||actividad_id, 'prestacion '||prestacion_id, 'sin contexto') AS contexto, COUNT(*) AS total")
            ->groupBy('contexto')->orderBy('contexto')->pluck('total', 'contexto');
        $lineas[] = 'Respuestas por contexto: '.json_encode($porContexto, JSON_UNESCAPED_UNICODE);
        $lineas[] = 'Recuento diario: '.DB::table('encuesta_grabaciones_diarias')->where('centro_id', $this->centro->id)->sum('total')
            .' / respuestas: '.DB::table('encuesta_respuestas')->where('centro_id', $this->centro->id)->count();

        return $lineas;
    }

    private function momento(string $momento): void
    {
        Carbon::setTestNow($momento);
        CarbonImmutable::setTestNow($momento);
    }

    private function actividad(string $nombre): int
    {
        return (int) Actividad::where('centro_id', $this->centro->id)->where('nombre', $nombre)->activas()->value('id')
            ?: throw new RuntimeException("Falta la actividad «{$nombre}» en el CIAM Puente de Vallecas.");
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }
}
