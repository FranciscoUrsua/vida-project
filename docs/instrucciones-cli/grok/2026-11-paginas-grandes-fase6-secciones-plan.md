# Instrucciones CLI — Páginas grandes, fase 6: secciones del plan, objetivos primero

**Origen:** `docs/instrucciones-cli/grok/2026-11-paginas-grandes.md` (fase 6) y el análisis (editor del plan).
**Estado:** ejecutable cuando las fases 1 y 4 estén cerradas (fechas de firma sin Eloquent en la vista; cabecera ya es `ResumenPersona`).
**Tests:** TF-PG-49 a TF-PG-60. Regresión: `PlanPageTest`, tests del circuito de plan (crear / activar / firmar / cerrar / PDF), `ConsultasExpedienteTest`, los de fichas aplicadas al plan si existen (`aplicarSeleccionFichas`).

Lee primero el índice, `docs/modulo-intervencion.md` y las lecturas previas. Si el código contradice este encargo, **detente y pregunta**.

## Objetivo

`PlanPage` deja de contener el editor de cada sección y las escrituras directas al modelo. Las secciones autocontenidas salen a hijos. Toda escritura (fichas del plan, objetivos, compromisos, actuaciones del ayuntamiento, participantes, firmas) pasa por un servicio. El protocolo de **motivo** cuando el plan está activo o firmado viaja con el servicio, no se queda solo en la página.

`PlanPage` se queda como orquestador del **circuito**: `mount` (L242), crear/actualizar cabecera si aún vive ahí, `activarPlan()` (L1095), `confirmarCierrePlan()` (L1711), `generarPdf()` (L1782, vía `PlanPdfService`), `exigirEdicion()` (L1887) y el drawer de motivo (`encolarAccion` L1120, `confirmarCambioConMotivo` L1131) como UI que llama al servicio. No conviertas la página en un contenedor vacío que reenvía cada clic: el circuito puede quedar en la página; las secciones, no.

Hoy `PlanDeIntervencionService` solo cubre crear / actualizar / eliminar. En esta fase se amplía (o se crean servicios focalizados: objetivos, compromisos, firmas) en el mismo módulo. No esparcidas las escrituras entre el servicio y el hijo. `EvaluacionObjetivosService` ya registra el **seguimiento** de objetivos (`registrarSeguimiento`); no lo sobrecargues con el alta del catálogo ni con `guardarObjetivo()` salvo que el encaje sea limpio y lo documentes. Si no encaja, un servicio propio de objetivos del plan.

## Orden de extracción (obligatorio)

El análisis pide **objetivos primero**: es el bloque más grande y el que más re-render cuesta (catálogo, `$yaEnPlan` en `plan-page.blade.php` L944–976).

1. **Objetivos.** `guardarObjetivosDesdeCatalogo()` (L1312), `guardarObjetivo()` (L1380), el modal del catálogo y el listado. El computed `documentoVigente()` (L368) y `camposConDatoPorFicha()` (L380) pueden quedar en el padre si varias secciones los leen, o extraerse a un concern del plan; no los borres. El hijo no recalcula `FirmaPlan` en la vista (fase 1).
2. **Compromiso del ciudadano.** `guardarCompromisoCiudadano()` (L1495).
3. **Actuación del ayuntamiento.** `guardarActuacionAyto()` (L1535).
4. **Participantes.** `guardarParticipante()` (L1659).
5. **Fichas aplicadas al plan.** `aplicarSeleccionFichas()` (L777) y `_aplicarFichas()` (L812): la escritura del pivot va al servicio. El UI de selección puede ser un hijo. No toques el componente `fichas-persona` de la ficha (es otro contexto).
6. **Firmas.** `marcarFirmaProfesional()` (L1029) y la firma del ciudadano. Las fechas salen del computed de la fase 1. El `firstOrCreate` / update de `FirmaPlan` vive en el servicio, junto con el motivo si el plan está activo o firmado.

Tras cada bloque, tests de ese bloque en verde antes de pasar al siguiente. Puedes agrupar 2–3–4 en un commit si son simétricos.

## Protocolo de motivo

`encolarAccion` + `confirmarCambioConMotivo` son la UI. La **regla de negocio** («si el plan está activo o firmado, toda mutación de sección exige motivo») se aplica en el servicio. Un hijo no escribe en el modelo saltándose el drawer. Si invocas el servicio desde un test o desde otro entry point, también exige el motivo. No dejes la regla solo en `PlanPage`.

`activarPlan` y `confirmarCierrePlan` pueden seguir usando el mismo drawer. Sus escrituras, si no están ya en `PlanDeIntervencionService`, entran en esta fase.

## PDF y derivados

- `generarPdf()` delega en `PlanPdfService`. No dupliques la generación.
- Los hijos ya extraídos (`derivaciones-plan`, `encargos-profesionales`, `piso-firmado-upload`, `informes-historial`) no se reescriben. Solo se conectan al evento `plan-actualizado` si una sección extraída debe refrescarlos.

## Autorización, edición y auditoría

- `exigirEdicion()` (L1887) sigue siendo la guarda de escritura. Los hijos la invocan (o el servicio lanza la misma excepción / 403). En modo no editable no hay botones de guardar.
- PG-3: los hijos autorizan y cargan con `registrar: false`. El `mount` de `PlanPage` sigue registrando la apertura una sola vez.
- Cero Eloquent de dominio en los Blade de las secciones (regresión de la fase 1: nada de `FirmaPlan::`).

## Fuera de alcance de esta fase

- Herramientas de la HS (fase 5).
- Rediseñar el documento de plan, el PDF o el flujo de activación/cierre.
- La pantalla «Resumen de la persona» del BACKLOG.
- Memorizar `AmbitoUsuario` / `CentroDeUsuario`.
- Subir los techos de `ConsultasExpedienteTest` para cubrir un re-render de sección.

## Al terminar

Cierre común del índice. Además:

- `PlanPage` debería quedar en el orden de magnitud que estima el análisis (~600–900 líneas PHP entre las tres páginas al cierre del encargo; no es un techo rígido de esta fase, pero si `PlanPage` sigue cerca de 1 900 líneas, algo no se ha extraído: detente y explica qué queda y por qué).
- En el BACKLOG, la entrada «Páginas Livewire grandes» se puede **cerrar** (mover a hecho / retirar el ítem, según el formato del bloque 3) si las seis fases están en `master`. Si queda deuda menor, déjala anotada en esa entrada o en un ítem nuevo, no la silencies.
- `SESSION.md`: encargo cerrado, siguiente trabajo (bloque 2 del BACKLOG u lo que indique Francisco).

Commit(s) sugeridos, en este orden:

- `refactor(intervencion): objetivos del plan en componente y servicio`
- `refactor(intervencion): compromisos, actuaciones y participantes del plan a servicios`
- `refactor(intervencion): fichas y firmas del plan en servicios, con motivo`

---

## Tests de esta fase

Los tests del circuito (activar, firmar, cerrar, PDF) se adaptan; no se reescriben desde cero ni se ignoran. Incluye siempre un negativo del motivo y uno de autorización.

| Id | Qué comprueba | Tipo |
|---|---|---|
| TF-PG-49 | Añadir objetivos desde el catálogo: quedan en el plan, `$yaEnPlan` (o equivalente) no consulta Eloquent en la vista, el hijo no vive en `PlanPage`. | [positivo] |
| TF-PG-50 | Alta / edición de un objetivo suelto vía servicio. Un plan no editable no permite guardar. | [positivo] + [negativo] |
| TF-PG-51 | Con el plan activo o firmado, guardar un objetivo **sin** motivo falla. Con motivo, se guarda y queda auditado / trazado como ahora. | [negativo] + [positivo] |
| TF-PG-52 | Compromiso del ciudadano y actuación del ayuntamiento: misma regla de motivo y autorización, vía servicio. | [positivo] + [negativo] |
| TF-PG-53 | Alta de participante autorizada. Sin permiso o plan no editable: no se guarda. | [positivo] + [negativo] |
| TF-PG-54 | Aplicar / quitar fichas del plan pasa por el servicio. El pivot no se escribe desde el componente. | [positivo] |
| TF-PG-55 | Marcar o desmarcar firma profesional o ciudadana usa el servicio. Las fechas se ven (regresión TF-PG-02) y no hay `FirmaPlan::` en Blade. | [positivo] |
| TF-PG-56 | Activar y cerrar el plan siguen funcionando desde `PlanPage` (circuito). Cerrar exige lo que ya exigía (motivo / confirmación). | [positivo] + [negativo] |
| TF-PG-57 | `generarPdf` sigue devolviendo el PDF vía `PlanPdfService`. | [positivo] |
| TF-PG-58 | Un usuario sin permiso de edición recibe 403 al invocar la acción del hijo (no un 404). | [negativo] |
| TF-PG-59 | Un hijo del plan no registra una segunda lectura de expediente (PG-3). | [negativo de auditoría] |
| TF-PG-60 | `ConsultasExpedienteTest` sigue bajo techo (90 consultas en el plan). Un `wire:model.live` del catálogo de objetivos no dispara las consultas de firmas, UC y PDF. | [positivo, techo] |
