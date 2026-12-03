<?php

namespace Modules\Agenda\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Centro\Models\Centro;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Services\AlertaService;

/**
 * Incorporación de un profesional a los cuadrantes ya publicados (B16, DS-2026-12-03-08).
 *
 * Con el perfil horario verificado por la supervisión, genera sus líneas y huecos desde hoy (o
 * desde que empieza su perfil) hasta fin de mes, en el cuadrante publicado del mes en curso y en el
 * del siguiente si ya está publicado. No toca lo que ya existe: los días con línea y las horas con
 * hueco se saltan, así que repetirlo no duplica. Con el perfil pendiente de verificar, o sin
 * perfil, no genera nada.
 */
class IncorporacionCuadranteService
{
    public const SIN_PERFIL = 'no tiene perfil horario en el centro';

    public const PENDIENTE = 'su perfil horario está pendiente de verificar: se añadirá al cuadrante cuando la supervisión lo guarde';

    public function __construct(
        private readonly CuadranteGeneratorService $generador,
        private readonly SlotMaterializadorService $materializador,
        private readonly AjusteCuadranteService $ajustes,
        private readonly AlertaService $alertas,
    ) {}

    /**
     * @return array{cuadrantes: int, lineas: int, huecos: int, motivo: string|null}
     */
    public function incorporar(User $profesional, Centro $centro, bool $avisar = true): array
    {
        $resultado = ['cuadrantes' => 0, 'lineas' => 0, 'huecos' => 0, 'motivo' => null];

        $perfil = PerfilHorarioProfesional::delCentro($centro->id)->activos()->vigentes()
            ->where('usuario_id', $profesional->id)->latest('vigente_desde')->first()
            ?? PerfilHorarioProfesional::delCentro($centro->id)->activos()
                ->where('usuario_id', $profesional->id)->whereDate('vigente_desde', '>', today())->oldest('vigente_desde')->first();

        $publicados = $this->publicados($centro);
        if ($publicados->isEmpty()) {
            return $resultado;
        }

        if ($perfil === null || $perfil->pendiente_verificar) {
            $resultado['motivo'] = $perfil === null ? self::SIN_PERFIL : self::PENDIENTE;
        } else {
            $desde = today()->max($perfil->vigente_desde);
            DB::transaction(function () use ($publicados, $desde, $profesional, &$resultado): void {
                foreach ($publicados as $cuadrante) {
                    $resultado['lineas'] += $this->generador->generarBorrador($cuadrante, $desde, $profesional->id);
                    $resultado['huecos'] += $this->materializador->materializar($cuadrante, $desde, [$profesional->id]);
                    $this->ajustes->aplicarCuadrante($cuadrante, $desde);
                    $resultado['cuadrantes']++;
                }
            });
        }

        if ($avisar) {
            $this->avisar($centro, $profesional, $resultado);
        }

        return $resultado;
    }

    /** Si el centro tiene cuadrante publicado del mes en curso o del siguiente. */
    public function hayPublicado(Centro $centro): bool
    {
        return $this->publicados($centro)->isNotEmpty();
    }

    /**
     * @return Collection<int, CuadranteMes>
     */
    private function publicados(Centro $centro)
    {
        $mes = today();
        $siguiente = today()->startOfMonth()->addMonth();

        return CuadranteMes::delCentro($centro->id)->publicados()
            ->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('anyo', $mes->year)->where('mes', $mes->month))
                ->orWhere(fn ($q) => $q->where('anyo', $siguiente->year)->where('mes', $siguiente->month)))
            ->orderBy('anyo')->orderBy('mes')
            ->get();
    }

    /**
     * @param array{cuadrantes: int, lineas: int, huecos: int, motivo: string|null} $resultado
     */
    private function avisar(Centro $centro, User $profesional, array $resultado): void
    {
        $nombre = $profesional->nombre_completo;
        $cuerpo = $resultado['motivo'] !== null
            ? "{$nombre} no se ha añadido al cuadrante publicado de {$centro->nombre}: {$resultado['motivo']}."
            : "{$nombre} se ha añadido al cuadrante publicado de {$centro->nombre}: {$resultado['huecos']} huecos de cita desde "
                .Carbon::today()->format('d/m').'. No se ha cambiado nada de los demás.';

        $this->alertas->crear([
            'tipo' => TipoAlerta::Aviso,
            'origen_type' => User::class,
            'origen_id' => $profesional->id,
            'titulo' => 'Cuadrante publicado: '.($resultado['motivo'] !== null ? 'profesional sin huecos' : 'profesional añadido'),
            'cuerpo' => $cuerpo,
            'destinatario_type' => DestinatarioType::RolUo,
            'destinatario_rol' => 'supervision',
            'destinatario_uo_id' => $centro->unidad_organizativa_id,
        ]);
    }
}
