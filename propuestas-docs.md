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

## PD-2026-12-01-02

- **Fecha y hora:** 2026-12-01 13:57 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md` (apéndice A, PD-A)
- **Fichero y sección:** `CLAUDE.md` § 2 «Convenciones de código», subsección nueva «Autorización» (después de «Tests»)
- **Texto actual (literal):** (no existe)
- **Texto propuesto:**
  ### Autorización
  - Quién puede hacer qué se decide en un método de policy, con los permisos del rol (`$user->can('permiso')`) y,
    cuando la acción es sobre una UO o un centro, con el ámbito (`AmbitoUsuario`, `CentroDeUsuario::adscritoA()`,
    `supervisa()`, `AmbitoGestionUsuarios`). Livewire, servicios, vistas, recursos de Filament y rutas llaman a la
    policy (`Gate::authorize`, `$this->authorize`, `@can`, `can:`) o usan `permission:` si no hay modelo.
  - Prohibido fuera de `*/Policies/*`: `hasRole`, `hasAnyRole`, `hasAllRoles`, `hasExactRoles`, `@role`, `role:` en
    rutas, comparar nombres de rol, y decidir por cargo, nombramiento (`DirectorCentro`) u otros datos del usuario.
    Tampoco un permiso como disfraz de un rol. Lo vigila `tests/Feature/Arquitectura/AutorizacionFueraDePoliciesTest.php`,
    cuya lista de excepciones solo puede bajar.
  - Un permiso nuevo o un cambio de los permisos de un rol es una decisión de producto: se pregunta (`DS-…`).
- **Motivo:** la lista de roles «que pueden leer a una persona» se copió de la ficha a la cabecera (`59bd48ab`) y el rol se coló en una vista (`bb86f8c8`); el 2026-12-01 apareció además autorización por puesto («Director»). El inventario del 2026-12-01 encontró 118 comprobaciones fuera de las policies. La Fase 1 de la instrucción (1 dic) ya las concentra en policies y deja el test de arquitectura en verde.
- **Estado:** pendiente

## PD-2026-12-01-03

- **Fecha y hora:** 2026-12-01 13:57 (Europe/Madrid)
- **Tarea:** `docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md` (apéndice A, PD-C)
- **Fichero y sección:** `docs/principios-vida360.md` § 3.3 «Separación de dimensiones en permisos», final del segundo párrafo
- **Texto actual (literal):** «**Los roles se asignan individualmente, por lo que la persona debe hacer en su servicio.** No se deducen de su cargo ni de su titulación: una abogada puede tener rol `intervencion` en un CIAM y `consulta_profesional` en el Servicio de Orientación Jurídica; una directora de centro tiene `supervision` y, si interviene con casos, también `intervencion`. El cargo puede servir para *sugerir* roles en el alta, nunca para asignarlos.»
- **Texto propuesto:** el mismo párrafo, con esta frase al final: «Tampoco el cargo ni el nombramiento (por ejemplo, director de centro) autorizan nada: autoriza el rol, con sus permisos, en la UO donde el usuario está adscrito».
- **Motivo:** `CentroPolicy::update`/`view`, `HorarioCentroResource` y `AccesoProtegidoPolicy` deciden hoy por el nombramiento `DirectorCentro` (TF-AUT-07 lo caracteriza). El principio dice que el rol no se deduce del cargo, pero no dice que el nombramiento no autorice. Ligada a D-1 (`DS-2026-12-01-09`).
- **Estado:** pendiente
