<?php

namespace App\Console\Commands;

use App\Models\Audit;
use App\Support\Cifrado\OriginalSinDescifrar;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

/**
 * Borra las filas antiguas de `audits` con valores en claro de atributos cifrados (B14 de los
 * bloqueantes de la 1.0, criterio de DS-2026-12-03-06): una fila se borra si, para algún campo
 * cifrado de su modelo, `datos_antes` o `datos_despues` tiene un valor no vacío sin el formato del
 * cifrado de Laravel. Son datos de prueba anteriores al 27 nov (`OriginalSinDescifrar`) y a las
 * fichas cifradas. De un solo uso; se niega en producción.
 */
class PurgarAuditoriasEnClaroCommand extends Command
{
    protected $signature = 'auditoria:purgar-en-claro {--simular : Solo cuenta, no borra}';

    protected $description = 'Borra las auditorías antiguas con valores en claro de campos cifrados (no en producción)';

    /** Prefijo de un valor cifrado por Laravel (base64 de `{"iv":`). */
    private const PREFIJO_CIFRADO = 'eyJpdiI6';

    /** @var array<string, list<string>> */
    private array $cifradosPorModelo = [];

    public function handle(): int
    {
        if (app()->environment('production')) {
            $this->error('Este comando no se ejecuta en producción.');

            return self::FAILURE;
        }

        $total = Audit::count();
        $ids = [];
        Audit::query()
            ->whereNotNull('auditable_type')
            ->select(['id', 'auditable_type', 'datos_antes', 'datos_despues'])
            ->orderBy('id')
            ->chunkById(500, function ($filas) use (&$ids): void {
                foreach ($filas as $fila) {
                    if ($this->tieneValoresEnClaro($fila)) {
                        $ids[] = $fila->id;
                    }
                }
            });

        $simular = (bool) $this->option('simular');
        $this->info(sprintf('Auditorías con valores en claro: %d de %d.', count($ids), $total));

        if ($simular || $ids === []) {
            return self::SUCCESS;
        }

        // DELETE directo, como `audit:purge`: no pasa por el modelo (su delete() lo impide)
        $borradas = 0;
        foreach (array_chunk($ids, 500) as $lote) {
            $borradas += Audit::whereIn('id', $lote)->delete();
        }

        $this->info(sprintf('Borradas: %d. Quedan: %d.', $borradas, Audit::count()));
        Log::info('auditoria:purgar-en-claro', ['borradas' => $borradas, 'total_antes' => $total]);

        return self::SUCCESS;
    }

    private function tieneValoresEnClaro(Audit $fila): bool
    {
        $cifrados = $this->cifradosDe((string) $fila->auditable_type);

        foreach ([$fila->datos_antes ?? [], $fila->datos_despues ?? []] as $datos) {
            foreach ($cifrados as $campo) {
                if (array_key_exists($campo, $datos) && $this->enClaro($datos[$campo])) {
                    return true;
                }
            }
        }

        return false;
    }

    private function enClaro(mixed $valor): bool
    {
        if ($valor === null || $valor === '' || $valor === []) {
            return false;
        }

        return ! is_string($valor) || ! str_starts_with($valor, self::PREFIJO_CIFRADO);
    }

    /** @return list<string> */
    private function cifradosDe(string $clase): array
    {
        if (! array_key_exists($clase, $this->cifradosPorModelo)) {
            $this->cifradosPorModelo[$clase] = class_exists($clase) && is_subclass_of($clase, Model::class)
                ? OriginalSinDescifrar::atributosCifrados(new $clase)
                : [];
        }

        return $this->cifradosPorModelo[$clase];
    }
}
