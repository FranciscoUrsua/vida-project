<?php

namespace Modules\Agenda\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\Slot;
use Modules\Centro\Models\Centro;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Models\Alerta;
use Modules\Mensajes\Services\AlertaService;

/**
 * Publica automáticamente el cuadrante mensual de los centros que no lo tienen
 * (tarea programada `agenda:publicar-cuadrantes`, incidencia del 2026-11-16: sin
 * cuadrante publicado no hay huecos y nadie puede dar citas).
 *
 * Por centro y mes, genera las líneas desde los perfiles horarios y materializa los
 * slots (`CuadranteGeneratorService::generarYPublicarAutomaticamente`). No toca un
 * centro que ya tenga cuadrante ese mes, en cualquier estado: la supervisión puede
 * estar preparándolo a mano. Tampoco publica un cuadrante que nacería vacío (sin
 * horario vigente con tipos de slot o sin perfiles activos), porque ocuparía el mes
 * (un cuadrante por centro y mes) y nadie lo vería. Cuando salta un centro activo por
 * una de esas causas, avisa a su supervisión con el motivo (fase 4 de low hanging
 * fruit), una vez por centro y mes.
 */
class PublicacionAutomaticaCuadrantes
{
    /** Resultado de un centro que ya tiene cuadrante ese mes: no se toca ni se avisa. */
    public const YA_TIENE_CUADRANTE = 'ya tiene cuadrante';

    /**
     * Crea el servicio.
     *
     * @param CuadranteGeneratorService $generador Generación y publicación del cuadrante.
     * @param MotivoCuadranteVacio $motivos Por qué un cuadrante nacería vacío.
     * @param AlertaService $alertas Aviso a la supervisión del centro saltado.
     */
    public function __construct(
        private CuadranteGeneratorService $generador,
        private MotivoCuadranteVacio $motivos,
        private AlertaService $alertas,
    ) {}

    /**
     * Publica el cuadrante del mes en cada centro que lo necesite.
     *
     * @param int $anyo Año.
     * @param int $mes Mes (1-12).
     * @param list<int> $centroIds Centros a considerar; vacío = todos.
     *
     * @return list<array{centro: string, resultado: string, slots: int}> Resultado por centro.
     */
    public function publicarMes(int $anyo, int $mes, array $centroIds = []): array
    {
        $resultados = [];

        $centros = Centro::query()
            ->when($centroIds !== [], fn ($q) => $q->whereIn('id', $centroIds))
            ->orderBy('id')
            ->get();

        foreach ($centros as $centro) {
            $motivo = $this->motivoParaSaltar($centro, $anyo, $mes);

            if ($motivo !== null) {
                $resultados[] = ['centro' => $centro->nombre, 'resultado' => $motivo, 'slots' => 0];

                if ($motivo !== self::YA_TIENE_CUADRANTE && $centro->activo) {
                    $this->avisarSupervision($centro, $anyo, $mes, $motivo);
                }

                continue;
            }

            $cuadrante = DB::transaction(fn (): CuadranteMes => $this->generador->generarYPublicarAutomaticamente($centro, $anyo, $mes));
            $slots = Slot::whereIn('linea_cuadrante_id', $cuadrante->lineas()->select('id'))->count();

            $resultados[] = ['centro' => $centro->nombre, 'resultado' => 'publicado', 'slots' => $slots];
        }

        return $resultados;
    }

    /**
     * Motivo por el que no se publica el cuadrante del centro ese mes, o null si procede.
     *
     * @param Centro $centro Centro.
     * @param int $anyo Año.
     * @param int $mes Mes.
     *
     * @return string|null
     */
    private function motivoParaSaltar(Centro $centro, int $anyo, int $mes): ?string
    {
        if (CuadranteMes::delCentro($centro->id)->delMes($anyo, $mes)->exists()) {
            return self::YA_TIENE_CUADRANTE;
        }

        return $this->motivos->delMes($centro->id, $anyo, $mes);
    }

    /**
     * Avisa a la supervisión del centro de que su cuadrante no se ha publicado y por qué. Una
     * sola vez por centro y mes, aunque la tarea se lance de nuevo.
     *
     * @param Centro $centro
     * @param int $anyo
     * @param int $mes
     * @param string $motivo Una de las constantes de MotivoCuadranteVacio.
     *
     * @return void
     */
    private function avisarSupervision(Centro $centro, int $anyo, int $mes, string $motivo): void
    {
        $periodo = Carbon::create($anyo, $mes, 1)->locale('es')->isoFormat('MMMM [de] YYYY');
        $titulo = "No se ha publicado el cuadrante de {$periodo} de {$centro->nombre}";

        $yaAvisado = Alerta::where('origen_type', Centro::class)
            ->where('origen_id', $centro->id)
            ->where('titulo', $titulo)
            ->exists();

        if ($yaAvisado) {
            return;
        }

        $this->alertas->crear([
            'tipo' => TipoAlerta::Aviso,
            'origen_type' => Centro::class,
            'origen_id' => $centro->id,
            'titulo' => $titulo,
            'cuerpo' => "La publicación automática ha saltado el centro: {$motivo}. "
                .'Sin cuadrante publicado no hay huecos y nadie puede dar citas ese mes. Corrígelo y publícalo a mano.',
            'destinatario_type' => DestinatarioType::RolUo,
            'destinatario_rol' => 'supervision',
            'destinatario_uo_id' => $centro->unidad_organizativa_id,
        ]);
    }
}
