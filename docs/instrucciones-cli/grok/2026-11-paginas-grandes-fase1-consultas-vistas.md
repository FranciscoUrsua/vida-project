# Instrucciones CLI — Páginas grandes, fase 1: consultas muertas y Eloquent en vistas

**Origen:** `docs/instrucciones-cli/grok/2026-11-paginas-grandes.md` y el análisis (bloque «Eloquent en las vistas» y «consultas muertas»).
**Estado:** ejecutable (PG-1 confirmada por Francisco el 2026-11-30: retirar `actividadReciente` de la ficha).
**Tests:** TF-PG-01 a TF-PG-06. También deben seguir en verde `ConsultasExpedienteTest`, `PanelAccesosRecentesTest` (adaptado: el listado corto ya no se prueba en la ficha), `PlanPageTest`, `FichaCiudadanoPageTest`.

Lee primero el índice, `CLAUDE.md` y las lecturas previas que allí se listan. Si el código contradice este encargo, **detente y pregunta**.

## Objetivo

Quitar de las vistas las consultas Eloquent que aún quedan y las lecturas de auditoría que no se pintan. Es una fase corta y se cierra sola: no extrae componentes. Tras ella, un `wire:model.live` no puede disparar `FirmaPlan::where` ni una consulta a `audits` «por si acaso».

## Qué hay que hacer

### 1. Fechas de firma del plan

En `vida/Modules/Intervencion/resources/views/livewire/plan-page.blade.php`, **L665** y **L690** (comprobado en `8fce6268`):

```blade
\Modules\Intervencion\Models\FirmaPlan::where('plan_id', $plan->id)->value('profesional_firmado_en')
\Modules\Intervencion\Models\FirmaPlan::where('plan_id', $plan->id)->value('ciudadano_firmado_en')
```

Sustituirlas por un computed (o dos accessors del documento vigente) en `PlanPage`, por ejemplo `firmaPlan()` o `fechaFirmaProfesional()` / `fechaFirmaCiudadano()`, que cargue **una sola vez** la fila de `FirmaPlan` del plan abierto. Reutilizar la fila si `marcarFirmaProfesional()` / `marcarFirmaCiudadano()` (L1029 y siguientes) ya la tienen en memoria tras un `firstOrCreate`. La vista solo lee propiedades. Cero `FirmaPlan::` / `::where` / `::find` en Blade.

No toques el protocolo de motivo que esas firmas ya exigen cuando el plan está activo o firmado (fase 6 lo moverá a un servicio).

### 2. Consulta muerta de accesos en la ficha (PG-1, confirmada: retirar)

- Eliminar de `FichaCiudadanoPage` los computed `actividadReciente()` (L676), `puedeVerAccesos()` (L639) y `puedeVerTodosLosAccesos()` (L651) si, tras el recorte, nadie los usa. Quitar de `ficha-ciudadano-page.blade.php` la asignación `@php $actividadRec = $this->actividadReciente; @endphp` (L11) y cualquier PHPDoc que los declare.
- Adaptar `vida/tests/Feature/Auditoria/PanelAccesosRecentesTest.php`: hoy prueba `FichaCiudadanoPage::actividadReciente`. El listado corto y el drawer pasan a probarse sobre `CiudadanoPage` o, si ya existe el hijo de la fase 2 (no debería, esta fase va antes), sobre `AccesosRecientes`. Añadir un negativo: renderizar la ficha **no** escribe ni lee `audits` para «actividad reciente» (la apertura en `mount` sí puede seguir registrándose, y no se toca).
- No pintar un widget de accesos en la ficha, ni en esta fase ni en la 2.

### 3. No reabrir lo ya hecho

- `ciudadano-page.blade.php` **no** debe volver a tener `Ciudadano::find`. El computed `ciudadanoSeleccionadoUc()` (L436) se queda.
- No toques `documentoVigente()` ni `camposConDatoPorFicha()`.
- No memorizes `AmbitoUsuario` / `CentroDeUsuario` (fuera de alcance).
- Recorre las tres vistas y confirma que no queda Eloquent de dominio (`Ciudadano::`, `FirmaPlan::`, `DocumentoIdentidad::`, `UnidadConvivencia::`…). Si aparece alguno no listado, detente y pregunta.

## Fuera de alcance de esta fase

- Extraer widgets, traits o servicios (fases 2–6).
- Unificar `planNombreCorto()` (PG-2, fase 4).
- El resto de consultas de las policies (§1.4 del BACKLOG).
- Cambiar el comportamiento de `AccesoExpediente` en el `mount` de las tres páginas.

## Al terminar

Cierre común del índice. Esta fase toca Intervención (fechas de firma) y Ciudadanía (retirar la consulta de la ficha): un solo commit `refactor: consultas muertas y Eloquent fuera de las vistas de plan y ficha`, o dos si queda más claro. Anotar en el BACKLOG que la fase 1 está cerrada.

---

## Tests de esta fase

Regresión: `tests/Feature/Intervencion/ConsultasExpedienteTest.php`, `PlanPageTest.php`, `tests/Feature/Ciudadania/FichaCiudadanoPageTest.php`, `tests/Feature/Auditoria/PanelAccesosRecentesTest.php`.

| Id | Qué comprueba | Tipo |
|---|---|---|
| TF-PG-01 | El Blade del plan no contiene `FirmaPlan::`. Las fechas de firma profesional y ciudadana se leen de un computed / propiedad de `PlanPage`. | [positivo] |
| TF-PG-02 | Con un plan firmado, la pantalla sigue mostrando las dos fechas (mismo formato que ahora). Sin firma, no se inventan fechas. | [positivo] |
| TF-PG-03 | El Blade de la Historia Social no contiene `Ciudadano::find` ni `Ciudadano::`. El modal de UC sigue resolviendo a la persona elegida vía `ciudadanoSeleccionadoUc()`. | [positivo, regresión LHF] |
| TF-PG-04 | Al renderizar `FichaCiudadanoPage` (después del `mount`) no se consulta `audits` para un listado de actividad reciente. La apertura del expediente en `mount` sí puede registrarse. | [negativo] |
| TF-PG-05 | El listado de accesos recientes de la Historia Social y el drawer siguen mostrando lo que ya cubre `PanelAccesosRecentesTest` (adaptado fuera de la ficha). Un usuario sin permiso de «ver todos» no ve accesos ajenos. | [positivo] + [negativo] |
| TF-PG-06 | `ConsultasExpedienteTest` sigue bajo los techos (60 HS / 90 plan). Esta fase no puede subirlos. | [positivo, techo] |
