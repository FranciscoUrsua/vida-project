<?php

namespace App\Services\Analitica;

use App\Enums\AccionAuditEnum;
use App\Enums\Analitica\EstadoEjecucionExportacion;
use App\Exceptions\Analitica\FalloTransitorioPreparacionAnalitica;
use App\Models\Analitica\EjecucionExportacionAnalitica;
use App\Services\AuditService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Modules\Documentos\Services\Almacenamiento\CifradorDocumentos;
use RuntimeException;

class CustodiaResultadoExportacionAnalitica
{
    public function __construct(
        private readonly AlmacenDocumentos $almacen,
        private readonly CifradorDocumentos $cifrador,
        private readonly AuditService $auditoria,
    ) {}

    /**
     * @param list<ConjuntoPreparadoAnalitico> $conjuntos
     *
     * @return array{
     *     resultado_objeto: string,
     *     resultado_clave_cifrada: string,
     *     resultado_id_clave_maestra: string,
     *     resultado_sha256: string,
     *     resultado_bytes: int,
     *     resultado_expira_en: Carbon
     * }
     */
    public function guardar(EjecucionExportacionAnalitica $ejecucion, array $conjuntos, int $caducidadSegundos): array
    {
        if ($caducidadSegundos < 1) {
            throw new RuntimeException('La caducidad del resultado no es válida.');
        }

        $contenido = json_encode(array_map(fn (ConjuntoPreparadoAnalitico $conjunto): array => [
            'codigo' => $conjunto->codigo,
            'version_contrato' => $conjunto->versionContrato,
            'esquema' => $conjunto->esquema,
            'filas' => $conjunto->filas,
        ], $conjuntos), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $cifrado = $this->cifrador->cifrar($contenido);
        $objeto = (string) Str::uuid();

        try {
            $this->almacen->guardar($objeto, $cifrado['contenido']);
        } catch (\Throwable $excepcion) {
            try {
                $this->almacen->eliminar($objeto);
            } catch (\Throwable) {
                // El cifrado no se expone aunque el almacén no permita retirar un objeto parcial.
            }
            throw new FalloTransitorioPreparacionAnalitica('No se pudo custodiar el resultado preparado.', previous: $excepcion);
        }

        return [
            'resultado_objeto' => $objeto,
            'resultado_clave_cifrada' => $cifrado['clave_cifrada'],
            'resultado_id_clave_maestra' => $cifrado['id_clave_maestra'],
            'resultado_sha256' => hash('sha256', $cifrado['contenido']),
            'resultado_bytes' => strlen($cifrado['contenido']),
            'resultado_expira_en' => now()->addSeconds($caducidadSegundos),
        ];
    }

    public function eliminar(string $objeto): void
    {
        $this->almacen->eliminar($objeto);
        if ($this->almacen->existe($objeto)) {
            throw new RuntimeException('No se pudo retirar el resultado custodiado.');
        }
    }

    public function purgarVencidos(): int
    {
        $purgados = 0;
        EjecucionExportacionAnalitica::query()
            ->whereNotNull('resultado_objeto')
            ->whereNotNull('resultado_expira_en')
            ->where('resultado_expira_en', '<=', now())
            ->orderBy('id')
            ->chunkById(100, function ($ejecuciones) use (&$purgados): void {
                foreach ($ejecuciones as $candidata) {
                    DB::transaction(function () use ($candidata, &$purgados): void {
                        $ejecucion = EjecucionExportacionAnalitica::query()->lockForUpdate()->find($candidata->getKey());
                        if ($ejecucion === null || $ejecucion->resultado_objeto === null
                            || $ejecucion->resultado_expira_en === null || $ejecucion->resultado_expira_en->isFuture()) {
                            return;
                        }

                        $this->eliminar($ejecucion->resultado_objeto);
                        $ejecucion->forceFill([
                            'estado' => EstadoEjecucionExportacion::Caducada,
                            'codigo_resultado' => 'resultado_caducado',
                            'resultado_objeto' => null,
                            'resultado_clave_cifrada' => null,
                            'resultado_id_clave_maestra' => null,
                            'resultado_sha256' => null,
                            'resultado_bytes' => null,
                            'resultado_purgado_en' => now(),
                        ])->save();
                        $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $ejecucion->actorServicio, $ejecucion, [
                            'evento' => 'exportacion_resultado_purgado',
                            'perfil_version_id' => $ejecucion->perfil_version_id,
                        ]);
                        $purgados++;
                    });
                }
            });

        return $purgados;
    }
}
