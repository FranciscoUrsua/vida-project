#!/usr/bin/env bash
# AGENTS.md, CLAUDE.md y docs/ solo cambian en commits que citan la PD o DS que lo autoriza
# (AGENTS.md §1.1, PD-2026-12-28-05). Vale para cualquier agente.
#
#   fuentes-protegidas.sh mensaje <fichero>   hook commit-msg: lo preparado para el commit
#   fuentes-protegidas.sh rango <base> <fin>  CI: cada commit del rango; las fusiones no, sus commits sí
set -euo pipefail

FUENTES=(':(top)AGENTS.md' ':(top)CLAUDE.md' ':(top)docs')
CITA='(PD|DS)-[0-9]{4}-[0-9]{2}-[0-9]{2}-[0-9]{2}'

rechazar() {
  {
    echo "✘ $1 cambia fuentes protegidas sin citar la PD o DS que lo autoriza:"
    sed 's/^/    /' <<<"$2"
    echo "  Cita el identificador (PD-AAAA-MM-DD-NN o DS-AAAA-MM-DD-NN) en el mensaje del commit."
    echo "  Sin autorización, propón el cambio como PD en propuestas-docs.md (AGENTS.md §1.1)."
  } >&2
}

case "${1:-}" in
  mensaje)
    # Al concluir una fusión, lo preparado son commits ya comprobados
    if git rev-parse -q --verify MERGE_HEAD >/dev/null; then exit 0; fi
    ficheros=$(git diff --cached --name-only --no-renames -- "${FUENTES[@]}")
    [[ -z "$ficheros" ]] && exit 0
    # Sin comentarios ni el diff que añade `git commit -v`
    texto=$(sed -e '/^# -* >8 -*$/,$d' -e '/^#/d' "$2")
    if ! grep -qE "$CITA" <<<"$texto"; then rechazar "Este commit" "$ficheros"; exit 1; fi
    ;;
  rango)
    base="$2" fin="$3" fallos=0
    # Rama nueva o historia reescrita: no hay base con la que comparar
    if git cat-file -e "$base^{commit}" 2>/dev/null; then rango=("$base..$fin"); else rango=(-1 "$fin"); fi
    commits=$(git rev-list --no-merges "${rango[@]}")
    for commit in $commits; do
      ficheros=$(git diff-tree --root --no-commit-id --name-only --no-renames -r "$commit" -- "${FUENTES[@]}")
      [[ -z "$ficheros" ]] && continue
      texto=$(git show -s --format=%B "$commit")
      if ! grep -qE "$CITA" <<<"$texto"; then rechazar "$(git show -s --format='%h «%s»' "$commit")" "$ficheros"; fallos=1; fi
    done
    exit "$fallos"
    ;;
  *) echo "Uso: $0 mensaje <fichero> | rango <base> <fin>" >&2; exit 2 ;;
esac
