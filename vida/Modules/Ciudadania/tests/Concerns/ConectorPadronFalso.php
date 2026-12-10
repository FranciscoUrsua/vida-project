<?php

namespace Modules\Ciudadania\Tests\Concerns;

use Illuminate\Support\Facades\Log;
use Modules\Ciudadania\Services\Padron\Conectores\MockPadronConector;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;

/**
 * Sustituye el conector del Padrón por uno que apunta cada llamada y responde lo que se
 * le diga, y lleva el canal de log `padron` a un fichero que el test puede leer.
 */
trait ConectorPadronFalso
{
    private string $logPadron = '';

    protected function conectorPadronFalso(?ResultadoPadron $respuesta = null): ConectorPadronEspia
    {
        $conector = new ConectorPadronEspia($respuesta ?? ResultadoPadron::noEncontrado());
        $this->app->instance(MockPadronConector::class, $conector);

        return $conector;
    }

    protected function logPadronEnFichero(): void
    {
        $this->logPadron = sys_get_temp_dir().'/padron-test-'.getmypid().'-'.uniqid().'.log';
        config(['logging.channels.padron' => ['driver' => 'single', 'path' => $this->logPadron, 'level' => 'debug']]);
        Log::forgetChannel('padron');
    }

    protected function contenidoLogPadron(): string
    {
        return is_file($this->logPadron) ? (string) file_get_contents($this->logPadron) : '';
    }

    protected function borrarLogPadron(): void
    {
        if (is_file($this->logPadron)) {
            unlink($this->logPadron);
        }
    }
}
