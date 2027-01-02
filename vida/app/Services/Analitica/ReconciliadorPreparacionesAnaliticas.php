<?php

namespace App\Services\Analitica;

use App\Enums\AccionAuditEnum;
use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Jobs\Analitica\IniciarEjecucionExportacionAnalitica;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;

class ReconciliadorPreparacionesAnaliticas
{
    private const RECUPERACIONES_MAXIMAS = 1;

    public function __construct(
        private readonly ConfiguracionReconciliacionAnalitica $configuracion,
        private readonly CustodiaResultadoExportacionAnalitica $custodia,
        private readonly AuditService $auditoria,
    ) {}

    /** @return array{reencoladas: int, fallidas: int, objetos_limpiados: int} */
    public function reconciliar(): array
    {
        $limite = now()->subMinutes($this->configuracion->minutos());
        $resultado = ['reencoladas' => 0, 'fallidas' => 0, 'objetos_limpiados' => 0];

        EjecucionExportacionAnalitica::query()
            ->where('estado', EstadoEjecucionExportacion::Preparacion->value)
            ->whereNotNull('iniciada_en')
            ->where('iniciada_en', '<=', $limite)
            ->orderBy('id')
            ->chunkById(100, function ($candidatas) use ($limite, &$resultado): void {
                foreach ($candidatas as $candidata) {
                    $estado = DB::transaction(function () use ($candidata, $limite): ?string {
                        $ejecucion = EjecucionExportacionAnalitica::query()->lockForUpdate()->find($candidata->getKey());
                        if ($ejecucion === null || $ejecucion->estado !== EstadoEjecucionExportacion::Preparacion
                            || $ejecucion->iniciada_en === null || $ejecucion->iniciada_en->isAfter($limite)) {
                            return null;
                        }

                        if ($ejecucion->resultado_objeto !== null) {
                            $this->custodia->eliminar($ejecucion->resultado_objeto);
                        }

                        $puedeReencolar = $ejecucion->recuperaciones_interrupcion < self::RECUPERACIONES_MAXIMAS;
                        $ejecucion->forceFill([
                            'estado' => $puedeReencolar ? EstadoEjecucionExportacion::Pendiente : EstadoEjecucionExportacion::Fallida,
                            'codigo_resultado' => $puedeReencolar ? 'reintento_interrupcion_programado' : 'preparacion_interrumpida',
                            'iniciada_en' => null,
                            'finalizada_en' => $puedeReencolar ? null : now(),
                            'recuperaciones_interrupcion' => $ejecucion->recuperaciones_interrupcion + ($puedeReencolar ? 1 : 0),
                            'resultado_objeto' => null,
                            'resultado_clave_cifrada' => null,
                            'resultado_id_clave_maestra' => null,
                            'resultado_sha256' => null,
                            'resultado_bytes' => null,
                            'resultado_expira_en' => null,
                        ])->save();
                        $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $ejecucion->actorServicio, $ejecucion, [
                            'evento' => $puedeReencolar ? 'analitica_preparacion_interrumpida_reencolada' : 'analitica_preparacion_interrumpida_fallida',
                            'recuperacion' => $ejecucion->recuperaciones_interrupcion,
                            'objeto_incompleto_retirado' => $candidata->resultado_objeto !== null,
                        ]);

                        if ($puedeReencolar) {
                            IniciarEjecucionExportacionAnalitica::dispatch($ejecucion->getKey())->afterCommit();
                        }

                        return $puedeReencolar ? 'reencolada' : 'fallida';
                    });

                    if ($estado !== null) {
                        $resultado[$estado === 'reencolada' ? 'reencoladas' : 'fallidas']++;
                        if ($candidata->resultado_objeto !== null) {
                            $resultado['objetos_limpiados']++;
                        }
                    }
                }
            });

        $this->limpiarReferenciasSinCustodia($resultado);

        return $resultado;
    }

    /** @param array{reencoladas: int, fallidas: int, objetos_limpiados: int} $resultado */
    private function limpiarReferenciasSinCustodia(array &$resultado): void
    {
        EjecucionExportacionAnalitica::query()
            ->whereNotNull('resultado_objeto')
            ->whereNotIn('estado', [EstadoEjecucionExportacion::Preparacion->value, EstadoEjecucionExportacion::Preparada->value])
            ->orderBy('id')
            ->chunkById(100, function ($candidatas) use (&$resultado): void {
                foreach ($candidatas as $candidata) {
                    DB::transaction(function () use ($candidata, &$resultado): void {
                        $ejecucion = EjecucionExportacionAnalitica::query()->lockForUpdate()->find($candidata->getKey());
                        if ($ejecucion === null || $ejecucion->resultado_objeto === null
                            || in_array($ejecucion->estado, [EstadoEjecucionExportacion::Preparacion, EstadoEjecucionExportacion::Preparada], true)) {
                            return;
                        }
                        $this->custodia->eliminar($ejecucion->resultado_objeto);
                        $ejecucion->forceFill([
                            'resultado_objeto' => null,
                            'resultado_clave_cifrada' => null,
                            'resultado_id_clave_maestra' => null,
                            'resultado_sha256' => null,
                            'resultado_bytes' => null,
                            'resultado_expira_en' => null,
                        ])->save();
                        $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $ejecucion->actorServicio, $ejecucion, [
                            'evento' => 'analitica_objeto_incompleto_retirado',
                            'estado_ejecucion' => $ejecucion->estado->value,
                        ]);
                        $resultado['objetos_limpiados']++;
                    });
                }
            });
    }
}
