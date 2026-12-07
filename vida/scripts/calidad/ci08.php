<?php

declare(strict_types=1);

/*
 * CI-08: comprueba que un cambio solo toca comentarios
 * (docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md).
 *
 * Uso: php scripts/calidad/ci08.php <ref> <fichero…>
 * Para cada fichero, compara los tokens de token_get_all() sin T_COMMENT, T_DOC_COMMENT ni
 * T_WHITESPACE entre la versión de <ref> y la del árbol de trabajo. Las rutas pueden ser
 * relativas al directorio actual o a la raíz del repositorio (como las da `git diff --name-only`).
 * Un fichero nuevo o borrado cuenta como diferencia. Sale con 1 si algún fichero difiere.
 */

/** @var list<string> $argumentos */
$argumentos = $_SERVER['argv'] ?? [];

if (count($argumentos) < 3) {
    fwrite(STDERR, "Uso: php scripts/calidad/ci08.php <ref> <fichero…>\n");
    exit(2);
}

$ref = $argumentos[1];
$raiz = trim((string) shell_exec('git rev-parse --show-toplevel'));
if ($raiz === '') {
    fwrite(STDERR, "No es un repositorio git.\n");
    exit(2);
}

/**
 * @return list<string>
 */
function tokensDeCodigo(string $codigo): array
{
    $resultado = [];
    foreach (token_get_all($codigo) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_WHITESPACE], true)) {
                continue;
            }
            $resultado[] = token_name($token[0]).':'.$token[1];
        } else {
            $resultado[] = $token;
        }
    }

    return $resultado;
}

$diferentes = [];
$ficheros = array_slice($argumentos, 2);

foreach ($ficheros as $fichero) {
    $absoluta = realpath($fichero);
    if ($absoluta === false && is_file($raiz.'/'.$fichero)) {
        $absoluta = realpath($raiz.'/'.$fichero);
    }
    if ($absoluta === false) {
        $diferentes[] = "{$fichero}: no existe en el árbol de trabajo";

        continue;
    }
    $relativa = substr($absoluta, strlen($raiz) + 1);

    $anterior = shell_exec('git -C '.escapeshellarg($raiz).' show '.escapeshellarg("{$ref}:{$relativa}").' 2>/dev/null');
    if (! is_string($anterior)) {
        $diferentes[] = "{$relativa}: no existe en {$ref}";

        continue;
    }

    $antes = tokensDeCodigo($anterior);
    $despues = tokensDeCodigo((string) file_get_contents($absoluta));
    if ($antes !== $despues) {
        $indice = 0;
        while ($indice < min(count($antes), count($despues)) && $antes[$indice] === $despues[$indice]) {
            $indice++;
        }
        $diferentes[] = sprintf(
            '%s: tokens distintos desde el n.º %d (%s → %s)',
            $relativa,
            $indice,
            $antes[$indice] ?? 'fin',
            $despues[$indice] ?? 'fin',
        );
    }
}

if ($diferentes !== []) {
    echo 'CI-08: FALLA ('.count($diferentes).' de '.count($ficheros)." ficheros)\n";
    echo implode("\n", $diferentes)."\n";
    exit(1);
}

echo 'CI-08: OK ('.count($ficheros)." ficheros, tokens idénticos)\n";
