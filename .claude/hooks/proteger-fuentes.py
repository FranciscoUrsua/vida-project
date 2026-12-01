#!/usr/bin/env python3
"""
Hook PreToolUse de VIDA 360: Claude CLI no escribe las fuentes protegidas.

Protegidos: CLAUDE.md y todo bajo docs/.
Permitidos en la raíz: BACKLOG.md, SESSION.md, CHANGELOG-*.md,
decisiones-sesion.md, propuestas-docs.md.

Ver docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md
y CLAUDE.md §1.2. No se desactiva ni se le añaden excepciones.
"""
import json
import os
import re
import sys

MENSAJE = (
    "Fuentes protegidas (CLAUDE.md §1.2): Claude CLI no crea, edita, mueve ni borra "
    "CLAUDE.md ni nada bajo docs/. Si hace falta un cambio, escríbelo como PD-… en "
    "propuestas-docs.md y sigue la versión vigente. "
    "Ver docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md."
)

WRITE_TOOLS = {"Edit", "Write", "MultiEdit", "NotebookEdit"}
GIT_MASIVO = re.compile(
    r"\bgit(?:\s+-\S+)*\s+(add\s+(-A|--all|\.|\s+-u\b)|commit\s+[^\n]*\s-a\b|commit\s+-a\b)"
)
GIT_TOUCH = re.compile(
    r"\bgit(?:\s+-\S+)*\s+(add|rm|restore|checkout|stash)\b"
)
WRITE_BASH = re.compile(
    r"(sed\s+[^\n]*\s-i\b|>\s*\S|>>\s*\S|\btee\b|\bmv\b|\brm\b|\bcp\b"
    r"|perl\s+[^\n]*\s-i\b|python[^\n]*(open\([^)]*['\"]w|write_text)|chmod\b)"
)


def normaliza(path: str, root: str) -> str:
    p = os.path.expanduser(path.strip().strip("'\""))
    if not os.path.isabs(p):
        p = os.path.join(root, p)
    return os.path.normpath(p)


def protegido(path: str, root: str) -> bool:
    p = normaliza(path, root)
    claude = os.path.normpath(os.path.join(root, "CLAUDE.md"))
    docs = os.path.normpath(os.path.join(root, "docs")) + os.sep
    return p == claude or p.startswith(docs)


def denegar() -> None:
    print(json.dumps({
        "hookSpecificOutput": {
            "hookEventName": "PreToolUse",
            "permissionDecision": "deny",
            "permissionDecisionReason": MENSAJE,
        }
    }))
    sys.exit(0)


def paths_en(texto: str, root: str):
    for m in re.finditer(r"(?:^|\s)((?:/|\./)?(?:[\w.-]+/)*[\w.-]+\.md)", texto):
        yield m.group(1)
    if re.search(r"(?:^|\s)docs(?:/|\b)", texto):
        yield "docs/x"


def main() -> None:
    try:
        data = json.load(sys.stdin)
    except Exception:
        return
    root = os.environ.get("CLAUDE_PROJECT_DIR") or os.getcwd()
    tool = data.get("hook_event_name") and data.get("tool_name") or data.get("tool_name", "")
    inp = data.get("tool_input") or {}

    if tool in WRITE_TOOLS:
        for clave in ("file_path", "path", "notebook_path"):
            if inp.get(clave) and protegido(str(inp[clave]), root):
                denegar()
        return

    if tool != "Bash":
        return
    cmd = str(inp.get("command") or "")
    if GIT_MASIVO.search(cmd):
        denegar()
    if GIT_TOUCH.search(cmd) or WRITE_BASH.search(cmd):
        for p in paths_en(cmd, root):
            if protegido(p, root):
                denegar()


if __name__ == "__main__":
    main()
