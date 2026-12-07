<?php

declare(strict_types=1);

/*
 * Medición de comentarios de una carpeta PHP para la limpieza de comentarios por módulos
 * (docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md, paso 0).
 *
 * Uso: php scripts/calidad/medir-comentarios.php <carpeta>
 * Las líneas de comentario son las de los tokens T_COMMENT y T_DOC_COMMENT; los `@return void`
 * y los `@param` se cuentan con expresiones regulares sobre esos tokens. Al final, las líneas
 * de comentario por subcarpeta de primer nivel.
 */

/** @var list<string> $argumentos */
$argumentos = $_SERVER['argv'] ?? [];

if (count($argumentos) < 2 || ! is_dir($argumentos[1])) {
    fwrite(STDERR, "Uso: php scripts/calidad/medir-comentarios.php <carpeta>\n");
    exit(2);
}

$carpeta = rtrim($argumentos[1], '/');
$ficheros = [];
$iterador = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($carpeta, FilesystemIterator::SKIP_DOTS));
foreach ($iterador as $fichero) {
    if ($fichero instanceof SplFileInfo && $fichero->isFile() && $fichero->getExtension() === 'php') {
        $ficheros[] = $fichero->getPathname();
    }
}
sort($ficheros);

$total = ['lineas' => 0, 'comentario' => 0, 'docblocks' => 0, 'return_void' => 0, 'param' => 0];
$porCarpeta = [];

foreach ($ficheros as $ruta) {
    $codigo = (string) file_get_contents($ruta);
    $total['lineas'] += substr_count($codigo, "\n") + (str_ends_with($codigo, "\n") || $codigo === '' ? 0 : 1);

    $lineasComentario = [];
    foreach (token_get_all($codigo) as $token) {
        if (! is_array($token) || ! in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
            continue;
        }
        $texto = rtrim($token[1], "\n");
        $primera = $token[2];
        for ($i = 0; $i <= substr_count($texto, "\n"); $i++) {
            $lineasComentario[$primera + $i] = true;
        }
        if ($token[0] === T_DOC_COMMENT) {
            $total['docblocks']++;
        }
        $total['return_void'] += preg_match_all('/@return\s+void\b/', $token[1]);
        $total['param'] += preg_match_all('/@param\b/', $token[1]);
    }

    $total['comentario'] += count($lineasComentario);
    $relativa = substr($ruta, strlen($carpeta) + 1);
    $primerNivel = str_contains($relativa, '/') ? strstr($relativa, '/', true) : '(raíz)';
    $porCarpeta[$primerNivel] = ($porCarpeta[$primerNivel] ?? 0) + count($lineasComentario);
}

printf("Carpeta: %s\n", $carpeta);
printf("Ficheros: %d\n", count($ficheros));
printf("Líneas: %d\n", $total['lineas']);
printf("Líneas de comentario: %d\n", $total['comentario']);
printf("Docblocks: %d\n", $total['docblocks']);
printf("@return void: %d\n", $total['return_void']);
printf("@param: %d\n", $total['param']);
echo "Líneas de comentario por carpeta:\n";
arsort($porCarpeta);
foreach ($porCarpeta as $nombre => $lineas) {
    printf("  %s: %d\n", $nombre, $lineas);
}
