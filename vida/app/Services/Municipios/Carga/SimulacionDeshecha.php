<?php

namespace App\Services\Municipios\Carga;

use RuntimeException;

/** Deshace la transacción de un `--dry-run` cuando la simulación ha terminado. */
final class SimulacionDeshecha extends RuntimeException {}
