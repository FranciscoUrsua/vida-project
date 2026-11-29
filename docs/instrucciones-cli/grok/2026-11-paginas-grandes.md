# Instrucciones CLI — Páginas Livewire grandes

**Origen:** entrada «Páginas Livewire grandes» del BACKLOG §3.1 Frontend (2026-11-29) y el análisis `docs/instrucciones-cli/grok/analisis-paginas-grandes.md` (medido sobre `b92c5c2c`; este encargo parte de `8fce6268` o posterior).
**Estado:** listo para ejecutar. **PG-1**, **PG-2** y **PG-7** confirmadas por Francisco el 2026-11-30. El resto de decisiones técnicas está fijado en el análisis.
**Requisito previo:** `master` en `8fce6268` o posterior (fases 4–6 de low hanging fruit ya hechas: cabecera con centro, `ciudadanoSeleccionadoUc()`, `documentoVigente()`, `ConsultasExpedienteTest`).
**Tests:** TF-PG-01 a TF-PG-60, repartidos por fase (al final de cada fichero de fase).

**Organización:** un fichero índice (este) y **un fichero por fase**. Cada fase es un encargo cerrado: termina con los tests de la fase en verde, regresión de los ficheros tocados, `ui:auditar` si se ha tocado Blade o SCSS, PHPStan del módulo tocado sin entradas nuevas en el baseline, Pint, CHANGELOG, SESSION, BACKLOG actualizado, commit y push. **No empieces una fase con la anterior a medias.** Orden obligatorio: 1 → 2 → 3 → 4 → 5 → 6.

| Fase | Fichero | Depende de |
|---|---|---|
| 1 — Consultas muertas y Eloquent en vistas | `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase1-consultas-vistas.md` | PG-1 (retirar, confirmada) |
| 2 — Trait `VinculaCita` y widget `AccesosRecientes` | `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase2-cita-accesos.md` | Fase 1 (PG-1 ya aplicada) |
| 3 — `RelacionesPersona` y `UnidadConvivenciaPanel` | `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase3-relaciones-uc.md` | Fase 2 |
| 4 — Resumen de persona de solo lectura | `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase4-resumen-persona.md` | Fase 3 (UC ya es hijo; no mezclar con el formulario de la ficha) y PG-2 (UO de la historia, confirmada) |
| 5 — Herramientas y timeline de la Historia Social | `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase5-herramientas-timeline.md` | Fase 2 (cita) y fase 3 (la HS ya no gestiona UC/relaciones en el padre) |
| 6 — Secciones del plan, objetivos primero | `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase6-secciones-plan.md` | Fase 1 (fechas de firma sin Eloquent en la vista) y fase 4 (cabecera del plan) |

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se toca. Sin funcionalidad nueva fuera de lo que se lista. **BD compartida con staging:** nada de `demo:reset`, `migrate:fresh` ni `db:seed` general.

**Antes de empezar (todas las fases):** `CLAUDE.md`, `SESSION.md`, `BACKLOG.md`, `docs/principios-vida360.md`, `docs/decisiones-tecnicas.md`, `docs/design-system/SKILL.md`, `docs/instrucciones-cli/grok/analisis-paginas-grandes.md`, este índice y el fichero de la fase. Si la fase toca UI, leer también `docs/modulo-ciudadania.md` o `docs/modulo-intervencion.md` según corresponda. Sigue las convenciones de `CLAUDE.md` (es lo que aplica Claude CLI): nombres de variables, métodos y clases en inglés salvo la convención ya establecida del proyecto (`CiudadanoPage`, `AccesoExpediente`…); comentarios y PHPDoc en español; commits `tipo(módulo): descripción`; PHPUnit con `#[Test]` y nombres `snake_case` sin prefijo `test_`; PHPDoc en clases y métodos públicos/protegidos.

---

## Ya hecho (no repetir)

Comprobado en `8fce6268` (30 nov 2026, Europe/Madrid). Si el código lo contradice, detente y pregunta.

- `Ciudadano::find($ucCiudadanoSeleccionado)` **ya no está** en `ciudadano-page.blade.php`. La fase 6 de low hanging fruit añadió el computed `ciudadanoSeleccionadoUc()` (`CiudadanoPage.php`, L436). La fase 1 solo verifica que no reaparezca.
- `PlanPage::documentoVigente()` (L368) y `camposConDatoPorFicha()` (L380) ya evitan parte de las consultas en la vista del plan. Siguen las dos llamadas a `FirmaPlan::where(...)` en `plan-page.blade.php` (L665 y L690).
- La cabecera de la Historia Social ya muestra el centro de la persona (`centrosDeLaPersona()`, TF-LHF-44, `CabeceraExpedienteTest`). El resumen de la fase 4 no puede perderlo.
- `CiudadanoPage::HERRAMIENTAS` es una constante pública (L121). No volver a construir esa lista en la vista.
- `ConsultasExpedienteTest` fija techos de 60 consultas en la HS y 90 en un plan (medidas: 48 y 75 el 29 nov). Ninguna fase los sube sin anotarlo en el CHANGELOG y en el BACKLOG §1.4, con la causa.
- Tamaños actuales, para no usar los del análisis (que eran de `b92c5c2c`): `PlanPage` 1 918 líneas PHP / 1 380 Blade; `CiudadanoPage` 1 724 / 1 275; `FichaCiudadanoPage` 1 435 / 911.

---

## Decisiones

| Id | Decisión | Estado |
|---|---|---|
| **PG-1** | **Accesos en la ficha.** Hoy `FichaCiudadanoPage::actividadReciente()` (L676, hasta 10 filas de `audits`) se asigna a `$actividadRec` en la vista (L11) y **no se pinta**. **Decisión:** retirar la computed, la asignación y los `puedeVerAccesos` / `puedeVerTodosLosAccesos` de la ficha. Adaptar `tests/Feature/Auditoria/PanelAccesosRecentesTest.php` para que el listado corto y el drawer se prueben sobre el widget de la Historia Social (o sobre el hijo `AccesosRecientes` de la fase 2). No calcular `audits` en el `render` de la ficha. No se pinta el widget en la ficha. | Confirmada por Francisco el 2026-11-30 (retirar) |
| **PG-2** | **`planNombreCorto()`.** Hoy en la HS (L482) sale de la UO de la historia; en el plan (L591) de la UO del profesional autenticado. **Decisión:** unificar a la **UO de la historia del plan**. Un profesional que actúa sobre una historia de otra UO verá la etiqueta de esa historia, no la de la suya. | Confirmada por Francisco el 2026-11-30 (UO de la historia) |
| **PG-3** | El padre (`CiudadanoPage`, `PlanPage`, `FichaCiudadanoPage`) audita la **apertura una sola vez** en `mount`, vía `AccesoExpediente` (`registrar: true` solo ahí). Los hijos autorizan en cada petición y cargan con `registrar: false`, o reciben el modelo ya autorizado. Un hijo no registra otra lectura de la misma persona o historia en el mismo request. | Fijada (análisis y `CLAUDE.md`) |
| **PG-4** | Toda carga de convivientes o personas relacionadas bypassea `AmbitoUoScope` **y** pasa por `PresentacionPersona`. Cero Eloquent de `Ciudadano` en las vistas. Un colectivo protegido que la policy no deja ver se muestra como «Persona con protección especial», sin enlace ni datos. | Fijada |
| **PG-5** | Al extraer un bloque, la **escritura** sale de la página a un servicio del módulo. El componente Livewire valida, autoriza (`authorize` / `Gate`) y llama al servicio. No copiar `Model::create` / `firstOrCreate` del padre al hijo. | Fijada |
| **PG-6** | No ampliar `vida/phpstan-baseline/*.neon`. Si se corrige un error, se retira su entrada (`reportUnmatchedIgnoredErrors: true`). Pint en modo comprobación al cerrar. `ui:auditar` en verde si se toca Blade o SCSS. | Fijada (`CLAUDE.md`) |
| **PG-7** | El trait `VinculaCita` lo usan en la fase 2 `CiudadanoPage`, `FichaCiudadanoPage` **y** `EncargoPage`. Las tres ya declaran `#[Url(as: 'cita')] $citaPedida`, el flag booleano `$vincularCita` y el computed `citaVinculable()` vía `AtencionCitaService`. Encargo entra en el trait; el citar huecos de Encargo (`CitasEncargo`) no entra. | Confirmada por Francisco el 2026-11-30 (Encargo entra en el trait) |

---

## Fuera de alcance (todas las fases)

- Funcionalidad nueva que no esté en el análisis (menú `⋯` del expediente, pantalla «Resumen de la persona» del BACKLOG, rediseño visual).
- Memorizar por petición `AmbitoUsuario` / `CentroDeUsuario` para bajar las consultas repetidas de las policies (BACKLOG §1.4). Es otra tarea; este encargo no la mezcla. Sí hay que respetar los techos de `ConsultasExpedienteTest`.
- Fusionar los stubs `App\Models\Apunte` / `App\Services\HistoriaSocialService` (BACKLOG §3.1, deuda técnica).
- Regenerar el baseline de PHPStan, tocar Pest, o lanzar `migrate:fresh` / `demo:reset`.
- Subir los techos de `ConsultasExpedienteTest` para que el refactor «pase».
- Cambiar datos de staging.

---

## Cierre de cada fase (común)

1. Tests nuevos de la fase (PHPUnit, `#[Test]`, `snake_case`) en verde, **incluidos los negativos** de seguridad, colectivos protegidos y auditoría (PG-3). Durante el día, solo los ficheros tocados, en paralelo si son varios. No lanzar la suite completa ni dos ejecuciones a la vez contra `vida_testing`.
2. Regresión de los tests que ya ejercitan las pantallas tocadas (lista en cada fase).
3. Si se ha tocado Blade o SCSS: `php artisan ui:auditar` en verde (tras `npm run build` si hace falta).
4. PHPStan del módulo tocado (`vendor/bin/phpstan analyse --memory-limit=750M --no-progress Modules/X`, o `app/` si aplica), sin entradas nuevas en el baseline; retirar las que dejen de aplicar.
5. Pint sobre los ficheros tocados.
6. Entrada en `CHANGELOG-112026.md` (módulo, ficheros, decisiones de implementación no previstas).
7. `SESSION.md`: qué se ha cerrado, en qué punto está el proyecto, siguiente fase.
8. `BACKLOG.md`: en la entrada «Páginas Livewire grandes», anotar la fase cerrada. No retirar la entrada hasta cerrar la fase 6.
9. Commit `refactor(<módulo>): …` (o `test` / `docs` si aplica) y `git push origin master`.

---

## Auditoría y autorización (todas las fases)

- «Binding encuentra, policy decide»: un 403, no un 404. Si un hijo carga la persona o la historia, autoriza él. No copiar `withoutGlobalScopes()` «por si acaso».
- Anotaciones privadas: solo el autor, también en el timeline extraído.
- RN-15 / R1: las actuaciones exigen `CentroDeUsuario::exigirActuacion` (o el equivalente ya usado). El modo lectura no ofrece herramientas ni gestión de UC.
- Eventos Livewire explícitos (`relaciones-cambiadas`, `uc-cambiada`, `actuacion-registrada`, `plan-actualizado`, `abrir-detalle-acceso`) para refrescar al padre **sin** volver a auditar la apertura.
- `wire:key` estable en los hijos. Catálogo cerrado de clases CSS; no inventar clases fuera de `config/ui-catalogo.php`.
