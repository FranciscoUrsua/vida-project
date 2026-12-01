# Propuestas de cambio en fuentes protegidas — VIDA 360

Claude CLI no edita `CLAUDE.md` ni nada bajo `docs/`. Cuando cree que uno de esos ficheros está desactualizado, es contradictorio o necesita un cambio, escribe aquí una propuesta. El desarrollador la revisa, la discute con Claude Web y, si procede, edita él el documento. Hasta entonces, el código sigue la versión vigente del documento.

Formato de identificador: `PD-AAAA-MM-DD-NN` (hora de Madrid; `NN` correlativo del día). Reglas: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md` y `CLAUDE.md` §1.2.

Estados: `pendiente` · `aceptada` · `aceptada con cambios` · `rechazada`. El estado lo cambia el desarrollador, no Claude CLI.

---

## Plantilla

## PD-AAAA-MM-DD-NN

- **Fecha y hora:** AAAA-MM-DD HH:MM (Europe/Madrid)
- **Tarea:**
- **Fichero y sección:**
- **Texto actual (literal):**
- **Texto propuesto:**
- **Motivo:**
- **Estado:** pendiente

---

<!-- Las propuestas nuevas se añaden debajo, de la más antigua a la más reciente. No se borran. -->

## PD-2026-12-01-01

- **Fecha y hora:** 2026-12-01 10:52 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-phpstan-ci-baseline.md` (CI «Calidad de código» en rojo desde `912c894c` por entradas del baseline sin casar)
- **Fichero y sección:** `CLAUDE.md` § «Análisis estático (PHPStan)»
- **Texto actual (literal):**
  - En local (1 CPU), analizar por módulo: `vendor/bin/phpstan analyse --memory-limit=750M --no-progress Modules/X`.
    Los `trait.unused` que salgan así son del análisis parcial (el trait se usa en otro módulo) y no aparecen en el CI.
- **Texto propuesto:**
  - En local (1 CPU), analizar por módulo: `vendor/bin/phpstan analyse --memory-limit=750M --no-progress Modules/X`.
    Los `trait.unused` que salgan así son del análisis parcial (el trait se usa en otro módulo) y no aparecen en el CI.
    El análisis por rutas **no** informa de las entradas del baseline que sobran.
  - Tras un refactor que borra o mueve métodos o código con entradas en el baseline, se pasa PHPStan sin rutas
    antes del push (`composer analyse-ci`, o en serie con `--debug` si el paralelo no termina) y se retiran las
    entradas que salgan como «was not matched in reported errors».
  - El estado de PHPStan que se escribe en SESSION y CHANGELOG es el de `gh run list --workflow quality.yml --limit 1`
    (SHA e id del run), no el de una ejecución local por rutas. Una tarea no se da por cerrada con ese run en rojo.
- **Motivo:** de `912c894c` a `3384d6a2` (13 pushes, 30 nov y 1 dic) «Calidad de código» estuvo en rojo por dos entradas de `vida/phpstan-baseline/intervencion.neon` que ya no casaban (`CiudadanoPage::relacionesAgrupadas()`, movido a `RelacionesPersona`, y un `nullsafe.neverNull` de `CiudadanoPage.php`). SESSION decía «PHPStan limpio» porque se analizaba por módulo, y con rutas PHPStan no informa de las entradas sin casar (`reportUnmatchedIgnoredErrors: true`, `vida/phpstan.neon` L30).
- **Estado:** pendiente
