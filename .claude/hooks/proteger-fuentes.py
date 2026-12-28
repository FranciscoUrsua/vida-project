#!/usr/bin/env python3
"""
Hook PreToolUse de VIDA 360: Claude CLI no escribe las fuentes protegidas.

Protegidos: AGENTS.md, CLAUDE.md y todo bajo docs/.
Permitidos en la raíz: BACKLOG.md, SESSION.md, CHANGELOG-*.md,
decisiones-sesion.md, propuestas-docs.md.

Mira qué ficheros toca cada orden, no qué rutas nombra: el texto de un registro
puede citar docs/. Si no sabe analizar una orden, la deniega. Las pruebas están
en test_proteger_fuentes.py.

Ver AGENTS.md §1.1. No se desactiva ni se le añaden excepciones.
"""
import json
import os
import re
import shlex
import sys

MENSAJE = (
    "Fuentes protegidas (AGENTS.md §1.1): Claude CLI no crea, edita, mueve ni borra "
    "AGENTS.md, CLAUDE.md ni nada bajo docs/. Si hace falta un cambio, escríbelo como PD-… en "
    "propuestas-docs.md y sigue la versión vigente. Tampoco se usa «git add» masivo."
)

WRITE_TOOLS = {"Edit", "Write", "MultiEdit", "NotebookEdit"}
ESCRIBEN = {
    "tee", "mv", "rm", "cp", "chmod", "chown", "touch", "truncate", "ln", "install", "rsync", "dd",
    "rmdir", "unlink", "patch",
}
GIT_ESCRIBEN = {"add", "rm", "mv", "restore", "checkout", "stash", "clean"}
GIT_TODO = {"-A", "--all", "-u", "--update", ".", "./", ":/"}
INTERPRETES = re.compile(r"^(python[\d.]*|perl|php|ruby|node)$")
SHELLS = {"bash", "sh", "zsh", "dash"}
PREFIJOS = {"sudo", "env", "command", "time", "nohup", "exec", "then", "do", "else", "xargs", "!", "{"}
ESCRITURA_CODIGO = re.compile(
    r"open\([^)]*['\"][wax]|write_text|write_bytes|writeFile|file_put_contents|unlink|rename|remove|rmtree|copy|move"
)
HEREDOC = re.compile(r"<<-?\s*(['\"]?)([\w.-]+)\1")
SEPARADOR = re.compile(r"^[;&|()\n]+$")


def normaliza(path: str, base: str) -> str:
    p = os.path.expanduser(path.strip().strip("'\""))
    if not os.path.isabs(p):
        p = os.path.join(base, p)
    return os.path.normpath(p)


def protegido(path: str, root: str, cwd: str = "") -> bool:
    p = normaliza(path, cwd or root)
    docs = os.path.join(root, "docs")
    return p in {os.path.join(root, "AGENTS.md"), os.path.join(root, "CLAUDE.md"), docs} or p.startswith(docs + os.sep)


def denegar() -> None:
    print(json.dumps({
        "hookSpecificOutput": {
            "hookEventName": "PreToolUse",
            "permissionDecision": "deny",
            "permissionDecisionReason": MENSAJE,
        }
    }))
    sys.exit(0)


def separar_heredocs(cmd: str):
    """Devuelve la orden sin los cuerpos de los heredocs y la lista de (línea que lo abre, cuerpo)."""
    fuera, cuerpos, lineas, i = [], [], cmd.split("\n"), 0
    while i < len(lineas):
        linea = lineas[i]
        fuera.append(linea)
        i += 1
        for _, fin in HEREDOC.findall(linea):
            cuerpo = []
            while i < len(lineas) and lineas[i].strip() != fin:
                cuerpo.append(lineas[i])
                i += 1
            i += 1
            cuerpos.append((linea, "\n".join(cuerpo)))
    return "\n".join(fuera), cuerpos


def trocear(cmd: str):
    lex = shlex.shlex(cmd.replace("\\\n", " "), posix=True, punctuation_chars=";&|()<>\n")
    lex.whitespace = " \t\r"
    lex.whitespace_split = True
    lex.commenters = ""
    tramos, actual = [], []
    for token in lex:
        if SEPARADOR.match(token):
            tramos.append(actual)
            actual = []
        else:
            actual.append(token)
    return tramos + [actual]


def codigo_toca(codigo: str, root: str, cwd: str) -> bool:
    """Código de un intérprete que escribe y tiene como literal una ruta protegida (no una frase que la cite)."""
    return bool(ESCRITURA_CODIGO.search(codigo)) and any(
        protegido(ruta, root, cwd) for ruta in re.findall(r"['\"]([\w./~-]+)['\"]", codigo)
    )


def opciones_commit(args):
    """Opciones de `git commit`, sin los valores de -m, -F, -C, -c y -t, que pueden ser cualquier texto."""
    i = 0
    while i < len(args) and args[i] != "--":
        yield args[i]
        i += 2 if re.match(r"^(-[a-zA-Z]*[mFCct]|--message|--file)$", args[i]) else 1


def git_toca(args, root: str, cwd: str):
    """(Si es una orden masiva, rutas que toca) de `git …`."""
    i, base = 1, cwd
    while i < len(args) and args[i].startswith("-"):
        if args[i] in {"-C", "-c"} and i + 1 < len(args):
            base = normaliza(args[i + 1], cwd) if args[i] == "-C" else base
            i += 1
        i += 1
    if i >= len(args):
        return False, []
    sub, resto = args[i], args[i + 1:]
    masivo = (sub == "add" and any(a in GIT_TODO for a in resto)) or (
        sub == "commit" and any(re.match(r"^(-[a-zA-Z]*a[a-zA-Z]*|--all)$", a) for a in opciones_commit(resto))
    )
    return masivo, [normaliza(a, base) for a in resto if not a.startswith("-")] if sub in GIT_ESCRIBEN else []


def toca(cmd: str, root: str, cwd: str) -> bool:
    orden, cuerpos = separar_heredocs(cmd)
    for linea, cuerpo in cuerpos:
        palabras = re.findall(r"[\w.-]+", linea)
        if any(p in SHELLS for p in palabras) and toca(cuerpo, root, cwd):
            return True
        if any(INTERPRETES.match(p) for p in palabras) and codigo_toca(cuerpo, root, cwd):
            return True

    try:
        tramos = trocear(orden)
    except ValueError:
        # Comillas que no cierran: ante la duda, basta con que nombre una fuente
        return bool(re.search(r"(?:^|[\s/'\"=])(docs\b|AGENTS\.md|CLAUDE\.md)", orden))

    # Con variables, xargs o find no se ve el destino: basta con que la orden nombre una ruta protegida
    nombra = any(protegido(t.split("=", 1)[-1], root, cwd) for tramo in tramos for t in tramo if not re.search(r"\s", t))
    indirecto = False

    for tramo in tramos:
        destinos, args, i = [], [], 0
        while i < len(tramo):
            if ">" in tramo[i] and re.match(r"^[<>&|]+$", tramo[i]):
                destinos += tramo[i + 1:i + 2]
                i += 2
                continue
            args.append(tramo[i])
            i += 1

        indirecto = indirecto or "xargs" in args or ("find" in args and ("-exec" in args or "-delete" in args))
        while args and (args[0] in PREFIJOS or re.match(r"^\w+=", args[0])):
            args.pop(0)
        nombre = os.path.basename(args[0]) if args else ""

        if nombre == "cd" and len(args) > 1:
            cwd = normaliza(args[1], cwd)
        elif nombre in ESCRIBEN:
            destinos += [a.split("=", 1)[-1] for a in args[1:]]
        elif nombre in {"sed", "perl"} and any(re.match(r"^(-\w*i|--in-place)", a) for a in args[1:]):
            destinos += args[1:]
        elif nombre == "git":
            masivo, rutas = git_toca(args, root, cwd)
            if masivo:
                return True
            destinos += rutas
        elif INTERPRETES.match(nombre) or nombre in SHELLS:
            for opcion, codigo in zip(args[1:], args[2:]):
                if re.match(r"^-\w*[cer]$", opcion) and (
                    toca(codigo, root, cwd) if nombre in SHELLS else codigo_toca(codigo, root, cwd)
                ):
                    return True

        if any(protegido(d, root, cwd) for d in destinos):
            return True
        indirecto = indirecto or any("$" in d or "`" in d for d in destinos)

    return indirecto and nombra


def main() -> None:
    try:
        data = json.load(sys.stdin)
    except Exception:
        return
    root = os.path.normpath(os.environ.get("CLAUDE_PROJECT_DIR") or os.getcwd())
    tool = data.get("tool_name", "")
    inp = data.get("tool_input") or {}

    if tool in WRITE_TOOLS:
        for clave in ("file_path", "path", "notebook_path"):
            if inp.get(clave) and protegido(str(inp[clave]), root):
                denegar()
        return

    if tool != "Bash":
        return
    try:
        deniega = toca(str(inp.get("command") or ""), root, data.get("cwd") or root)
    except Exception:
        deniega = True
    if deniega:
        denegar()


if __name__ == "__main__":
    main()
