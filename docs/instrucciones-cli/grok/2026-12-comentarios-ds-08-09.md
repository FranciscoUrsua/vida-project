# Instrucciones CLI — Comentarios que ya no dicen lo que hace el código: las respuestas a `DS-2026-12-08-01` y `DS-2026-12-09-01` a `06`

**Origen:** la limpieza de comentarios y PHPDoc por módulos (`docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md`) dejó siete preguntas abiertas en `decisiones-sesion.md`, porque la regla 4 dice que los comentarios dudosos se preguntan y no se tocan. Francisco contestó el 10 de diciembre de 2026 «OK a todas» a las recomendaciones que se le presentaron. Las respuestas están registradas en cada entrada:

| DS | Módulo | Opción elegida |
|---|---|---|
| `DS-2026-12-08-01` | Documentos | (a) los cuatro comentarios solo remiten al BACKLOG; los merge tags no se rellenan ahora |
| `DS-2026-12-09-01` | Prestaciones | (a) añadir «o inscripción en una actividad» |
| `DS-2026-12-09-02` | Ciudadanía | (a) nombrar la policy que decide, sin hablar de roles |
| `DS-2026-12-09-03` | Supervisión | (a) «el elegido en el selector de Supervisión o el activo; si no, el primero que puede supervisar» |
| `DS-2026-12-09-04` | Mensajes | (a) nombrar el permiso o la policy y el ámbito, más los dos casos añadidos; el mensaje de `noEsSupervisor()` sin nombrar un rol. Ampliada el 10 dic 2026 con el OK de Francisco: el mensaje de `uoAjena()` habla del ámbito, no de la UO propia |
| `DS-2026-12-09-05` | Atención | (a) quitar del comentario la referencia a Centro |
| `DS-2026-12-09-06` | `vida/app` | (a) reescribir los seis (quitar los que no añadan nada) y además `CiudadanoService.php:24` |

**Estado:** listo para aplicar. Líneas comprobadas sobre `master` en `1d2cdd5b`. Si una línea se ha movido, busca el texto citado; si el texto ya no está o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**.

**Cuándo:** **después de terminar** la instrucción de calidad del 9 y 10 de diciembre (`docs/instrucciones-cli/grok/2026-12-calidad-informes-09-10-dic.md`). Solo en paralelo si esa instrucción ya no va a tocar ninguno de los ficheros de esta; si coinciden en un fichero, primero aquella.

**Quién aplica qué:** Claude CLI toca aquí solo comentarios y PHPDoc de `vida/app` y `vida/Modules/*/app`, y **un** texto de excepción (`UnauthorizedException::noEsSupervisor()`, tarea 5). **No** toca `docs/` ni `CLAUDE.md`. Si ve que alguno de esos documentos necesita un cambio, escribe una `PD-…` en `propuestas-docs.md`.

**Fuera de este encargo** (quedan en `BACKLOG.md`):
- Retirar `RegistroAtencion::crearDesdeOrigen()` y su test (`TF-AT-05`), si se confirma que es código muerto (`DS-2026-12-09-05`). Aquí solo se corrige su comentario.
- El texto de pantalla de `app/Filament/Resources/ConfiguracionHorarioLaboralResource.php:48` («…hasta que el módulo de Agenda esté disponible.»). Es la descripción de una sección del formulario, no un comentario (`DS-2026-12-09-06`).
- Rellenar los merge tags a «—» de los informes (`DS-2026-12-08-01`). Aquí solo se corrigen los comentarios.

## Reglas

1. **Sin cambio de conducta.** No se cambia lógica, firmas ni permisos. Las únicas cadenas que cambian son los mensajes de `UnauthorizedException::noEsSupervisor()` y `UnauthorizedException::uoAjena()`.
2. **Comentarios: regla de `CLAUDE.md` §2.** Un comentario solo se escribe si dice algo que el código no puede decir (el porqué, la regla de negocio o la decisión que lo exige, citándola). No se describe lo que el código ya dice.
3. **Permisos: «el binding encuentra, la policy decide».** Los comentarios nombran el permiso o la policy y el ámbito, no un rol, salvo que la regla sea de verdad del rol.
4. **Un commit por tarea** (o por módulo), en español. `git add --` con ficheros concretos; nunca `__pycache__`.

## Paso 0 — Comprobar antes de tocar nada

```
git pull origin master
gh run list --workflow quality.yml --limit 1
```

El último run de «Calidad de código» tiene que estar en verde.

## Tarea 1 — Documentos: `DS-2026-12-08-01`

`vida/Modules/Documentos/app/Services/ResolverFuentesInforme.php`, `construirMapaValores()`:

| Línea | Actual | Nuevo |
|---|---|---|
| 239 | `// Expediente — pendiente hasta módulo Intervención (BACKLOG)` | `// Expediente — pendiente (BACKLOG)` |
| 257 | `// Plan de intervención — pendiente hasta módulo Intervención (BACKLOG)` | `// Plan de intervención — pendiente (BACKLOG)` |
| 262 | `// Profesional — campos extendidos pendientes de módulo Usuarios completo (BACKLOG)` | `// Profesional — pendiente (BACKLOG)` |
| 267 | `// Centro — pendiente de relación User→Centro en módulo Usuarios (BACKLOG)` | `// Centro — pendiente (BACKLOG)` |

Los valores siguen a «—»: no se rellenan.

## Tarea 2 — Prestaciones: `DS-2026-12-09-01`

`vida/Modules/Prestaciones/app/Models/PrestacionPersona.php:97`, resumen de `origen()`:

- Actual: `Origen: línea de resolución o prescripción (null en las directas).`
- Nuevo: `Origen: línea de resolución, prescripción o inscripción en una actividad (null en las directas).`

## Tarea 3 — Ciudadanía: `DS-2026-12-09-02`

| Fichero y líneas | Actual | Nuevo |
|---|---|---|
| `Modules/Ciudadania/app/Http/Livewire/FichaCiudadanoPage.php:304-305` (`puedeVerHistoria()`) | «Mira el rol porque reproduce el middleware `role:intervencion` de las rutas de Intervención: con otro rol el enlace llevaría a un 403.» | Quitar esas dos líneas. El comentario en línea de `:313` ya dice «La condición de la ruta de la Historia Social (`HistoriaSocialPolicy::abrirPantallas`)»; queda el resumen «Si se ofrece el enlace a la historia social.» |
| `Modules/Ciudadania/app/Services/CabeceraPersona.php:214-215` (`estadoHistoria()`) | «Estado de la Historia Social y enlace si el usuario puede abrirla (la ruta exige además el rol `intervencion`, como la ficha).» | «Estado de la Historia Social y enlace si el usuario puede abrirla (`HistoriaSocialPolicy::abrirPantalla`, la misma condición que la ruta).» |
| `Modules/Ciudadania/app/Http/Livewire/AltaCiudadano.php:312` (`seleccionarExcepcionPadron()`) | «PSH y VVG solo están disponibles para roles intervencion y supervision.» | «PSH y VVG solo para quien puede `altaSinPadronProtegida` (`CiudadanoPolicy`, permiso `ciudadano.alta_sin_padron_protegida`).» |
| `Modules/Ciudadania/app/Http/Livewire/AltaCiudadano.php:322` (en línea) | «PSH y VVG requieren rol profesional — la UI oculta, el servidor rechaza» | «PSH y VVG: `CiudadanoPolicy::altaSinPadronProtegida`; la UI oculta, el servidor rechaza» |

Hoy el permiso `ciudadano.alta_sin_padron_protegida` lo tienen `intervencion` y `supervision`, pero lo decide el permiso, no el nombre del rol.

## Tarea 4 — Supervisión: `DS-2026-12-09-03`

`Modules/Supervision/app/Http/Livewire/ActividadesPage.php:932` y `Modules/Supervision/app/Http/Livewire/ConfiguracionCentroPage.php:428`, resumen de `centroDelSupervisor()`:

- Actual: `Resuelve el Centro asociado a la primera UO activa del supervisor autenticado.`
- Nuevo: `Centro supervisado: el elegido en el selector de Supervisión o el activo; si no, el primero que puede supervisar.`

Es el orden de `CentroDeUsuario::centroSupervisado()`: el elegido en el selector si sigue siendo supervisable, el centro activo si lo es, si no el primero de los supervisables.

## Tarea 5 — Mensajes: `DS-2026-12-09-04`

| Fichero y líneas | Actual | Nuevo |
|---|---|---|
| `Modules/Mensajes/app/Http/Livewire/ControlAlertasPage.php:52` (`mount()`) | «Exige el rol de supervisión.» | «Exige el permiso `supervision.panel`.» |
| `Modules/Mensajes/app/Livewire/NuevoAvisoSupervisor.php:17-18` (cabecera de la clase, caso añadido) | «Solo para el rol de supervisión y solo a una UO en la que el supervisor tenga adscripción vigente (`modulo-mensajes.md` §2.3).» | «Solo con `AlertaPolicy::crearAvisoEquipo` (permiso `mensajes.aviso_uo`) y solo a una UO de su ámbito: la suya o una descendiente (B10).» |
| `Modules/Mensajes/app/Livewire/NuevoAvisoSupervisor.php:35` (`mount()`) | «Exige el rol de supervisión y preselecciona la UO del supervisor.» | «Exige `AlertaPolicy::crearAvisoEquipo` y preselecciona la primera UO de las que puede elegir.» |
| `Modules/Mensajes/app/Services/AlertaService.php:161` (`@param` de `crearAvisoSupervisor()`) | «`$uo` UO del equipo; debe ser la del supervisor.» | «`$uo` UO del equipo; debe estar en el ámbito del supervisor (la suya o una descendiente, B10).» |
| `Modules/Mensajes/app/Services/AlertaService.php:163` (`@throws`) | «Si no tiene el rol de supervisión o la UO no es la suya.» | «Si no puede `AlertaPolicy::crearAvisoEquipo` o la UO no está en su ámbito.» |
| `Modules/Mensajes/app/Exceptions/UnauthorizedException.php:24` (caso añadido) | «Construye la excepción cuando el usuario no tiene el rol de supervisión.» | «Construye la excepción cuando el usuario no puede enviar avisos al equipo.» |
| `Modules/Mensajes/app/Exceptions/UnauthorizedException.php:27` (**mensaje de la excepción**) | `"El usuario #{$usuarioId} no tiene el rol de supervisión."` | `"El usuario #{$usuarioId} no tiene permiso para enviar avisos al equipo."` |
| `Modules/Mensajes/app/Exceptions/UnauthorizedException.php:30` (caso añadido el 10 dic 2026, OK de Francisco) | «Construye la excepción cuando el supervisor no está adscrito a la UO.» | «Construye la excepción cuando la UO del aviso está fuera del ámbito del supervisor.» |
| `Modules/Mensajes/app/Exceptions/UnauthorizedException.php:33` (**mensaje de la excepción**, caso añadido el 10 dic 2026, OK de Francisco) | `"El usuario #{$usuarioId} no puede enviar avisos a la UO #{$uoId}: no es su UO."` | `"El usuario #{$usuarioId} no puede enviar avisos a la UO #{$uoId}: está fuera de su ámbito."` |

`ControlAlertasPage.php:73` («las UO del supervisor y de sus descendientes (su ámbito, B10…)») ya es correcto: no se toca.

Amplía `DS-2026-12-09-04` con el OK de Francisco del 10 dic 2026: `uoAjena()` se lanza cuando `AlertaPolicy::crearAvisoUo()` deniega, y esa policy exige `crearAvisoEquipo` y que la UO esté en `uoSubtreeIds()`, el ámbito del usuario (su UO y las descendientes, B10). Por eso el mensaje habla del ámbito y no de «su UO».

Los mensajes de `:27` y `:33` no los comprueba ningún test por su texto (solo se comprueba el tipo de la excepción). Si alguno lo compara, actualízalo al nuevo texto sin cambiar lo que prueba.

## Tarea 6 — Atención: `DS-2026-12-09-05`

`Modules/Atencion/app/Models/RegistroAtencion.php:209`, docblock de `crearDesdeOrigen()`:

- Actual: `Llamado por el módulo Centro (fase 2) — no requiere profesional.`
- Nuevo: `No requiere profesional.`

No se retira el método ni su test (`TF-AT-05`): eso es otra tarea, en el BACKLOG.

## Tarea 7 — `vida/app`: `DS-2026-12-09-06`

| # | Fichero y línea | Actual | Nuevo |
|---|---|---|---|
| 1 | `app/Filament/Resources/AuditResource.php:149-151` (`canAccess()`) | «Solo accesible para roles supervision y adm_sistema.» (con una línea en blanco dentro del docblock) | «Acceso con el permiso `trazabilidad.consultar`.» Quitar la línea en blanco sobrante. |
| 2 | `app/Filament/Resources/PlantillaInformeResource.php:34` | «Accesible solo a usuarios con rol supervisor o admin_sistema.» | «Acceso con `gestionarPlantillasInforme` (`canViewAny()`).» |
| 2 | `app/Filament/Resources/EstiloInformeResource.php:31` | «Accesible solo a usuarios con rol supervisor o admin_sistema.» | «Acceso con `gestionarPlantillasInforme` (`canViewAny()`).» |
| 3 | `app/Filament/Resources/InformeResource.php:29` | «Los informes se crean desde el expediente del ciudadano (flujo Livewire, pendiente).» | Quitar la frase. Queda «Este recurso permite a supervisores y administradores consultar el estado de todos los informes y ejecutar la acción de anulación cuando proceda.» Si esa frase también nombra roles de forma incorrecta, abre una `DS-…` antes de cambiarla. |
| 4 | `app/Filament/Resources/ConfiguracionHorarioLaboralResource.php:23-24` | «Este horario se usa para calcular los vencimientos de alertas del sistema hasta que el módulo de Agenda esté disponible.» | «Este horario se usa para calcular los vencimientos de alertas del sistema.» **No** tocar la descripción de pantalla de `:48`. |
| 5 | `app/Filament/Widgets/ActividadCatalogosWidget.php:13-15` | «TODO: requiere un modelo de auditoría (`App\Models\Audit` o similar) que no está instalado. Activar cuando se integre owen-it/laravel-auditing o similar. Ver BACKLOG.md — módulo Sistema.» | Quitar el TODO. `App\Models\Audit` existe; el widget sigue con la consulta vacía (`Version::query()->whereNull('id')`), que no se cambia aquí. |
| 5 | `app/Filament/Widgets/ActividadCatalogosWidget.php:32` | «TODO: sustituir por la query real cuando exista App\Models\Audit» | Quitar el TODO. |
| 6 | `app/Queries/AccesosExpedienteQuery.php:29` (`paraUsuario()`) | «Construye el Builder de auditoría filtrado según el rol del usuario.» | «Construye el Builder de auditoría filtrado según lo que decide la policy (`HistoriaSocialPolicy::verAccesos`).» |
| + | `app/Services/CiudadanoService.php:24-25` (añadido) | «La implementación completa corresponde al módulo Ciudadania (pendiente). Este servicio es la capa de autorización mínima para el stub actual.» | Quitar las dos líneas: el servicio ya se usa desde Ciudadanía y Documentos. |

## Aceptación

- «Calidad de código» (Pint, PHPStan, Rector, tests) en verde en el CI, y los tests de los módulos tocados en verde en local (máximo 15 ficheros de test por ejecución, `CLAUDE.md` §2).
- Solo cambian comentarios y PHPDoc, más el mensaje de `UnauthorizedException::noEsSupervisor()`. `git diff` no muestra cambios de lógica.
- Todos los comentarios cumplen la regla de `CLAUDE.md` §2.
- Prueba con `rg` desde `vida/`, pegada en `SESSION.md`:

```
rg -n -i "role:intervencion|roles supervision|rol intervencion|rol \`intervencion\`|roles intervencion|rol de supervisi|rol profesional|primera UO activa|supervisor o admin_sistema|hasta módulo Intervención|módulo Usuarios completo|relación User→Centro|Llamado por el módulo Centro|según el rol del usuario|flujo Livewire, pendiente|hasta que el módulo de Agenda|no está instalado|no es su UO|no está adscrito a la UO|cuando exista App\\\\Models\\\\Audit|módulo Ciudadania \(pendiente\)" \
  Modules/Documentos/app/Services/ResolverFuentesInforme.php \
  Modules/Prestaciones/app/Models/PrestacionPersona.php \
  Modules/Ciudadania/app/Http/Livewire/FichaCiudadanoPage.php \
  Modules/Ciudadania/app/Services/CabeceraPersona.php \
  Modules/Ciudadania/app/Http/Livewire/AltaCiudadano.php \
  Modules/Supervision/app/Http/Livewire/ActividadesPage.php \
  Modules/Supervision/app/Http/Livewire/ConfiguracionCentroPage.php \
  Modules/Mensajes/app/Http/Livewire/ControlAlertasPage.php \
  Modules/Mensajes/app/Livewire/NuevoAvisoSupervisor.php \
  Modules/Mensajes/app/Services/AlertaService.php \
  Modules/Mensajes/app/Exceptions/UnauthorizedException.php \
  Modules/Atencion/app/Models/RegistroAtencion.php \
  app/Filament/Resources/AuditResource.php \
  app/Filament/Resources/PlantillaInformeResource.php \
  app/Filament/Resources/EstiloInformeResource.php \
  app/Filament/Resources/InformeResource.php \
  app/Filament/Resources/ConfiguracionHorarioLaboralResource.php \
  app/Filament/Widgets/ActividadCatalogosWidget.php \
  app/Queries/AccesosExpedienteQuery.php \
  app/Services/CiudadanoService.php
```

  Resultado esperado: solo la descripción de pantalla de `ConfiguracionHorarioLaboralResource.php:48`, que queda en el BACKLOG. Cualquier otra coincidencia se revisa y, si es un comentario de este encargo, se corrige.
- Al terminar, en cada DS de `decisiones-sesion.md`: `Estado` pasa a `aplicada` y se rellena `Dónde se aplicó` con el commit. La respuesta literal no se reescribe.
