#!/usr/bin/env python3
"""Pruebas de proteger-fuentes.py: python3 -B .claude/hooks/test_proteger_fuentes.py"""
import json
import os
import subprocess
import sys
import unittest

HOOK = os.path.join(os.path.dirname(os.path.abspath(__file__)), "proteger-fuentes.py")
RAIZ = "/repo"
VIDA = RAIZ + "/vida"


def deniega(orden: str = "", cwd: str = RAIZ, tool: str = "Bash", **entrada) -> bool:
    datos = {"tool_name": tool, "cwd": cwd, "tool_input": entrada or {"command": orden}}
    salida = subprocess.run([sys.executable, HOOK], input=json.dumps(datos), capture_output=True, text=True,
                            env={**os.environ, "CLAUDE_PROJECT_DIR": RAIZ}, check=True)
    return '"deny"' in salida.stdout


class ProtegerFuentes(unittest.TestCase):
    def test_deniega(self):
        for orden, cwd in [
            ("git add .", RAIZ), ("git add ./", RAIZ), ("git add -A", RAIZ), ("git add -u", RAIZ),
            ("cd vida && git add . && ls", RAIZ), ("git commit -am 'x'", RAIZ), ("git commit -a -m x", RAIZ),
            ("git commit -m x -a", RAIZ), ("git add docs/a.md", RAIZ), ("git add docs", RAIZ),
            ("git add ../docs/a.md", VIDA), ("git add ../AGENTS.md", VIDA), ("git -C /repo add docs", VIDA),
            ("git checkout -- CLAUDE.md", RAIZ), ("echo x > docs/a.md", RAIZ), ("echo x>docs/a.md", RAIZ),
            ("echo x >> AGENTS.md", RAIZ), ("cd docs && rm a.md", RAIZ), ("rm /repo/docs/a.md", "/otro"),
            ("cp /tmp/a.md docs/", RAIZ), ("mv docs/a.md /tmp", RAIZ), ("ls\nrm docs/a.md", RAIZ),
            ("sed -i 's/a/b/' docs/a.md", RAIZ), ("cat <<'E' > docs/a.md\nhola\nE", RAIZ),
            ("ls | tee docs/a.md", RAIZ), ("F=docs/a.md; sed -i s/a/b/ $F", RAIZ),
            ("for f in docs/a.md; do rm \"$f\"; done", RAIZ), ("ls docs/a.md | xargs rm", RAIZ),
            ("find docs -name '*.md' -delete", RAIZ),
            ("python3 - <<'E'\nopen('docs/a.md','w').write('x')\nE", RAIZ),
            ("python3 -c \"open('AGENTS.md','w')\"", RAIZ), ("bash -c 'rm docs/a.md'", RAIZ),
            ("bash <<'E'\nrm docs/a.md\nE", RAIZ), ("rm docs/a.md 'sin cerrar", RAIZ),
        ]:
            with self.subTest(orden):
                self.assertTrue(deniega(orden, cwd))

    def test_permite(self):
        for orden, cwd in [
            ("git add ../BACKLOG.md", VIDA), ("git add ../.githooks/pre-commit", VIDA), ("git add .gitignore", RAIZ),
            ("git add propuestas-docs.md", RAIZ),
            ("cat >> BACKLOG.md <<'E'\nVer docs/modulo-agenda.md y AGENTS.md §5\nE", RAIZ),
            ("echo 'Ver docs/a.md' >> CHANGELOG-122026.md", RAIZ),
            ("python3 - <<'E'\nopen('SESSION.md','w').write('Ver docs/a.md y AGENTS.md')\nE", RAIZ),
            ("git commit -m 'docs: cita docs/a.md -a' > /tmp/x", RAIZ), ("cat docs/a.md | head", RAIZ),
            ("grep -rn x docs 2>/dev/null", RAIZ), ("rm docs/a.md", "/otro"),
        ]:
            with self.subTest(orden):
                self.assertFalse(deniega(orden, cwd))

    def test_herramientas_de_escritura(self):
        self.assertTrue(deniega(tool="Edit", file_path=RAIZ + "/AGENTS.md"))
        self.assertTrue(deniega(tool="Write", file_path=RAIZ + "/docs/nuevo.md"))
        self.assertFalse(deniega(tool="Write", file_path=RAIZ + "/BACKLOG.md"))


if __name__ == "__main__":
    unittest.main()
