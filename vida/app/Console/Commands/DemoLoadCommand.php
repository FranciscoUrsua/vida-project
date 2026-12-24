<?php

namespace App\Console\Commands;

use App\Services\Mundos\CargaMundo;
use Database\Seeders\Demo\DemoRegistrador;
use Database\Seeders\Demo\DemoWorldLoader;
use Illuminate\Console\Command;

/**
 * Comando de carga aditiva de mundos demo.
 *
 * Añade un mundo con `modo: aditivo` a los datos existentes sin borrar nada:
 * nunca ejecuta TRUNCATE, DELETE ni forceDelete. Pensado para entornos con datos
 * de otros equipos (p. ej. staging), donde `demo:reset` no puede usarse.
 *
 * Garantías:
 * - Una única transacción: si algo falla, no queda nada a medias.
 * - Idempotente: lo creado se registra en demo_world_registros con la etiqueta del
 *   mundo, y una segunda carga lo reutiliza (0 registros creados).
 * - --dry-run ejecuta la carga completa y hace rollback, mostrando el resumen.
 * - Se niega a ejecutarse en producción.
 *
 * @see CargaMundo
 * @see DemoResetCommand
 */
class DemoLoadCommand extends Command
{
    /** @var string */
    protected $signature = 'demo:load
        {--world= : Nombre del mundo YAML aditivo (sin extensión)}
        {--dry-run : Calcula qué se crearía y qué ya existe, sin persistir nada}';

    /** @var string */
    protected $description = 'Carga un mundo demo aditivo sobre los datos existentes, sin borrar nada (idempotente).';

    /** @return int Código de salida (0 = éxito, 1 = error) */
    public function handle(CargaMundo $carga, DemoWorldLoader $loader): int
    {
        set_time_limit(0);

        if (app()->environment('production')) {
            $this->error('Este comando NO puede ejecutarse en entorno de producción.');

            return self::FAILURE;
        }

        $worldName = $this->option('world');

        if (empty($worldName)) {
            $this->error('Debes especificar el mundo con --world.');

            return self::FAILURE;
        }

        try {
            $config = $loader->load($worldName);
        } catch (\InvalidArgumentException $e) {
            $this->error('Error de validación: '.$e->getMessage());

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');

        $this->newLine();
        $this->line("Mundo: <comment>{$config['meta']['nombre']}</comment> (aditivo, etiqueta <comment>{$config['etiqueta']}</comment>)");
        $this->line('Entorno: '.app()->environment().($dryRun ? ' — <comment>DRY-RUN (no se persistirá nada)</comment>' : ''));
        $this->newLine();

        try {
            ['registrador' => $registrador, 'credenciales' => $credenciales] = $carga->cargar($worldName, $dryRun, fn (string $mensaje) => $this->line($mensaje));
        } catch (\Throwable $e) {
            $this->error('Carga fallida: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->mostrarResumen($registrador, $dryRun);

        // Después de confirmar: una carga fallida o simulada no saca contraseñas a la salida (ni al log de Filament)
        if (! $dryRun) {
            foreach ($credenciales->lineasNuevas() as $linea) {
                $this->warn($linea);
            }
        }

        return self::SUCCESS;
    }

    /**
     * Muestra el resumen de la carga: creado / ya existente / referenciado.
     *
     * @param DemoRegistrador $registrador Registrador con la contabilidad de la carga
     * @param bool $dryRun Si la carga fue simulada
     */
    private function mostrarResumen(DemoRegistrador $registrador, bool $dryRun): void
    {
        $resumen = $registrador->resumen();
        $tipos = array_unique(array_merge(
            array_keys($resumen['creados']),
            array_keys($resumen['existentes']),
            array_keys($resumen['referenciados'])
        ));
        sort($tipos);

        $this->newLine();
        $this->table(
            ['Entidad', $dryRun ? 'Se crearía' : 'Creado', 'Ya existente', 'Referenciado'],
            array_map(fn (string $tipo) => [
                $tipo,
                $resumen['creados'][$tipo] ?? 0,
                $resumen['existentes'][$tipo] ?? 0,
                $resumen['referenciados'][$tipo] ?? 0,
            ], $tipos)
        );

        $total = $registrador->totalCreados();

        if ($dryRun) {
            $this->info("DRY-RUN: se crearían {$total} registros. Rollback hecho: no se ha guardado nada.");

            return;
        }

        $this->info("Carga completada: {$total} registros creados con la etiqueta {$registrador->etiqueta()}.");
    }
}
