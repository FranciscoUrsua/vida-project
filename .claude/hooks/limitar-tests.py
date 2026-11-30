#!/usr/bin/env python3
"""
Hook PreToolUse (Bash) de VIDA 360: limita los tests que Claude lanza durante el día.

CLAUDE.md, «Tests»: durante el día solo los ficheros de lo tocado; la suite completa corre
cada madrugada. Este hook hace cumplir la regla (decisión del desarrollador, 30 nov 2026):

- Un comando de tests (`artisan test`, `phpunit`, `paratest`, `pest`) debe llevar rutas de
  ficheros `*Test.php` o `--filter`. Sin nada lanzaría la suite entera.
- No se admiten directorios (un módulo entero) ni `--testsuite`.
- Como mucho MAX_FICHEROS ficheros por comando.
- `--configuration`/`-c` solo con `phpunit.xml` o con un XML cuyas `<file>` no pasen de
  MAX_FICHEROS y sin `<directory>` (para lanzar varios ficheros en paralelo).

Deniega con un motivo que Claude ve; no afecta a la suite nocturna (GitHub Actions).
"""

import json
import os
import re
import shlex
import sys

MAX_FICHEROS = 15
RE_TESTS = re.compile(r"(artisan\s+test\b|\bphpunit\b|\bparatest\b|\bpest\b)")


def denegar(motivo: str) -> None:
    print(json.dumps({
        "hookSpecificOutput": {
            "hookEventName": "PreToolUse",
            "permissionDecision": "deny",
            "permissionDecisionReason": (
                f"Tests limitados (CLAUDE.md, «Tests»): {motivo} Durante el día, solo los ficheros "
                f"nuevos, los adaptados y la lista de regresión de las instrucciones (máximo "
                f"{MAX_FICHEROS}). El resto lo cubre la suite nocturna."
            ),
        }
    }))
    sys.exit(0)


def revisar_tramo(tramo: str, cwd: str) -> None:
    try:
        tokens = shlex.split(tramo)
    except ValueError:
        tokens = tramo.split()

    # Desde el ejecutable de tests en adelante
    inicio = next((i for i, t in enumerate(tokens) if re.search(r"(artisan|phpunit|paratest|pest)$", t)), None)
    if inicio is None:
        return
    args = tokens[inicio + 1:]
    if args[:1] == ["test"]:
        args = args[1:]

    ficheros, directorios, filtro, config = [], [], False, None
    i = 0
    while i < len(args):
        a = args[i]
        # Redirecciones de la shell: lo que sigue es un fichero de salida, no un test
        if a in (">", ">>", "<", "2>", "&>", "2>>"):
            i += 2
            continue
        if re.match(r"^\d?[<>]|^&>", a):
            i += 1
            continue
        if a in ("--filter", "--group"):
            filtro = True
            i += 2
            continue
        if a.startswith("--filter=") or a.startswith("--group="):
            filtro = True
        elif a == "--testsuite" or a.startswith("--testsuite="):
            denegar("`--testsuite` lanza suites enteras.")
        elif a in ("--configuration", "-c"):
            config = args[i + 1] if i + 1 < len(args) else ""
            i += 2
            continue
        elif a.startswith("--configuration="):
            config = a.split("=", 1)[1]
        elif not a.startswith("-"):
            if a.endswith(".php"):
                ficheros.append(a)
            elif "/" in a or os.path.isdir(os.path.join(cwd, a)):
                directorios.append(a)
        i += 1

    if directorios:
        denegar(f"no se lanzan directorios ({', '.join(directorios)}): un módulo entero son 10-30 minutos.")

    if config and os.path.basename(config) != "phpunit.xml":
        ruta = config if os.path.isabs(config) else os.path.join(cwd, config)
        try:
            xml = open(ruta, encoding="utf-8").read()
        except OSError:
            denegar(f"no se puede leer la configuración `{config}` (créala en un comando anterior al de los tests).")
        # Solo cuenta lo que hay en <testsuites> (<source> lista directorios de código, no de tests)
        suites = "".join(re.findall(r"<testsuites>.*?</testsuites>", xml, flags=re.S))
        if "<directory" in suites:
            denegar(f"la configuración `{config}` incluye directorios de tests.")
        n = len(re.findall(r"<file>", suites))
        if n > MAX_FICHEROS:
            denegar(f"la configuración `{config}` lista {n} ficheros.")
        return

    if len(ficheros) > MAX_FICHEROS:
        denegar(f"el comando lanza {len(ficheros)} ficheros.")
    if not ficheros and not filtro:
        denegar("el comando no indica ficheros ni `--filter`: lanzaría la suite completa.")


def main() -> None:
    try:
        datos = json.load(sys.stdin)
    except ValueError:
        return
    comando = (datos.get("tool_input") or {}).get("command") or ""
    if not RE_TESTS.search(comando):
        return
    cwd = datos.get("cwd") or os.getcwd()
    # Un `cd dir && ...` cambia el directorio de los tramos siguientes
    for tramo in re.split(r"&&|\|\||;|\|", comando):
        m = re.match(r"\s*cd\s+(\S+)\s*$", tramo)
        if m:
            destino = os.path.expanduser(m.group(1))
            cwd = destino if os.path.isabs(destino) else os.path.join(cwd, destino)
            continue
        if RE_TESTS.search(tramo):
            revisar_tramo(tramo, cwd)


if __name__ == "__main__":
    main()
