<?php

/**
 * Tests locales con las reglas de AGENTS.md §5 (PD-2026-12-28-05): ficheros explícitos, 15 como
 * máximo, sin dos ejecuciones a la vez y solo contra PostgreSQL `vida_testing`.
 *
 *   composer test-acotado -- tests/Feature/UnoTest.php Modules/X/tests/Feature/DosTest.php --filter=caso
 *
 * `--comprobar` valida la orden sin lanzar nada.
 */
const MAXIMO = 15;

function rechazar(string $motivo): never
{
    fwrite(STDERR, "✘ {$motivo}\n  Uso: composer test-acotado -- <fichero>Test.php … [--filter=…] [--stop-on-failure]\n");
    exit(1);
}

$raiz = dirname(__DIR__);
$ficheros = [];
$opciones = [];
$soloComprobar = false;

foreach (array_slice($_SERVER['argv'], 1) as $argumento) {
    if ($argumento === '--comprobar') {
        $soloComprobar = true;
    } elseif ($argumento === '--stop-on-failure' || str_starts_with($argumento, '--filter=')) {
        $opciones[] = $argumento;
    } elseif (str_starts_with($argumento, '-')) {
        rechazar("Opción no admitida: {$argumento}.");
    } else {
        $ruta = realpath(str_starts_with($argumento, '/') ? $argumento : "{$raiz}/{$argumento}");
        if ($ruta === false) {
            rechazar("No existe {$argumento}.");
        }
        if (is_dir($ruta)) {
            rechazar("{$argumento} es un directorio: indica los ficheros.");
        }
        if (preg_match('#^'.preg_quote($raiz, '#').'/((?:Modules/[^/]+/)?tests/.+Test\.php)$#', $ruta, $partes) !== 1) {
            rechazar("{$argumento} no es un fichero de test.");
        }
        $ficheros[$partes[1]] = true;
    }
}

$ficheros = array_keys($ficheros);
if ($ficheros === []) {
    rechazar('Indica al menos un fichero de test; la suite completa corre en GitHub Actions.');
}
if (count($ficheros) > MAXIMO) {
    rechazar(count($ficheros).' ficheros: el máximo es '.MAXIMO.'.');
}

// La configuración en caché y las variables del entorno pueden llevar los tests a otra base
if (is_file("{$raiz}/bootstrap/cache/config.php")) {
    rechazar('Hay configuración en caché (bootstrap/cache/config.php): bórrala con «php artisan config:clear».');
}
foreach (['DB_CONNECTION' => 'pgsql', 'DB_DATABASE' => 'vida_testing', 'APP_ENV' => 'testing', 'DB_URL' => ''] as $variable => $esperado) {
    $valor = getenv($variable);
    if ($valor !== false && $valor !== $esperado) {
        rechazar("El entorno trae otro valor de {$variable}: los tests solo van contra PostgreSQL vida_testing.");
    }
}

if ($soloComprobar) {
    echo count($ficheros)." ficheros admitidos.\n";
    exit(0);
}

// En el temporal del sistema: todas las copias del repositorio comparten la base
$cerrojo = fopen(sys_get_temp_dir().'/vida_testing.lock', 'c');
if ($cerrojo === false || ! flock($cerrojo, LOCK_EX | LOCK_NB)) {
    rechazar('Ya hay otra ejecución de tests contra vida_testing: espera a que termine.');
}

chdir($raiz);
$orden = implode(' ', array_map(escapeshellarg(...), [PHP_BINARY, 'artisan', 'test', ...$opciones, ...$ficheros]));
passthru($orden, $codigo);
exit($codigo);
