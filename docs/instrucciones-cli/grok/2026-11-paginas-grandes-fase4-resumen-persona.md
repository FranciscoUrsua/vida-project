# Instrucciones CLI — Páginas grandes, fase 4: resumen de persona de solo lectura

**Origen:** `docs/instrucciones-cli/grok/2026-11-paginas-grandes.md` (fase 4) y el análisis (cabecera / resumen de la persona en plan e Historia Social).
**Estado:** ejecutable cuando la fase 3 esté cerrada en `master`. PG-2 confirmada por Francisco el 2026-11-30: `planNombreCorto` usa la UO de la historia.
**Tests:** TF-PG-29 a TF-PG-34. Regresión: `CabeceraExpedienteTest` (TF-LHF-44, centro de la persona en la HS), `PlanPageTest`, `CiudadanoPageTest`, `NavegacionTest`, `ConsultasExpedienteTest`.

Lee primero el índice y las lecturas previas. Si el código contradice este encargo, **detente y pregunta**.

## Objetivo

Un único bloque de **solo lectura** con la identidad, el plan corto y los metadatos de cabecera que hoy se duplican en el plan y en la Historia Social. No es el formulario de edición de la ficha. No sustituye a `FichaCiudadanoPage`.

## Qué extraer

Nuevo componente (Blade puro o Livewire de solo lectura) en `Modules\Ciudadania`, nombre sugerido `ResumenPersona`. Lo montan:

- `PlanPage` (cabecera: ciudadano, L297; nombre corto del plan, L591).
- `CiudadanoPage` (cabecera: ciudadano, L268; `planNombreCorto` / `planNombreCompleto`, L482–L492; `centrosDeLaPersona()`, L449 — **TF-LHF-44, no perderlo**).

Campos a unificar (los que **ya se pintan** en ambas cabeceras; no inventes un ficha-resumen nueva):

- Identidad visible (`PresentacionPersona` / el helper que ya use la cabecera).
- Enlace a la ficha, si hoy existe.
- Nombre corto y, si se muestra, nombre completo del plan vigente.
- Centro(s) de la persona en la HS (y en el plan solo si ya se muestran; no los añadas al plan «por simetría»).

**PG-2 (confirmada):** ambos lados resuelven la etiqueta corta con la **unidad organizativa de la historia del plan**, no con la UO del profesional autenticado. Hoy `PlanPage::planNombreCorto()` (L591) usa la UO del profesional; `CiudadanoPage::planNombreCorto()` (L482) usa la de la historia. Tras esta fase, las dos coinciden.

El componente **no** edita ficha, no sube documentos, no abre el editor de datos de contacto. Esos flujos siguen en `FichaCiudadanoPage` y en los hijos que ya existen (`fichas-persona`, `documentos-ciudadano`, `domicilio-callejero`, `cambio-referencia`…).

## Qué no mezclar

- El panel de UC y el de relaciones ya salieron en la fase 3: el resumen no los reincorpora.
- `aplicarSeleccionFichas` / `_aplicarFichas` del plan (L777, L812) y el resto del editor se quedan en `PlanPage` hasta la fase 6.
- No construyas la «pantalla Resumen de la persona» del BACKLOG. Solo unificas la cabecera de estas dos páginas.

## Autorización y auditoría

PG-3: el resumen no registra otra lectura. Recibe el `Ciudadano` (y, si hace falta, la historia o el plan) ya autorizados, o carga con `registrar: false`. Autoriza lo que vaya a mostrar (`historia.leer` / la policy de ciudadano que ya aplique). Colectivo protegido: la cabecera usa `PresentacionPersona`; no se filtran datos en la vista.

## Fuera de alcance de esta fase

- Herramientas y timeline de la HS (fase 5).
- Secciones editables del plan (fase 6).
- Cambiar el cálculo de `planNombreCompleto()` salvo lo imprescindible para no contradecir PG-2.
- Añadir el centro de la persona al plan si hoy no está.

## Al terminar

Cierre común del índice. Quita de `PlanPage` y `CiudadanoPage` los computed que ya no usen. Commit sugerido: `refactor(ciudadania): ResumenPersona de solo lectura en plan e Historia Social`.

---

## Tests de esta fase

Adapta `CabeceraExpedienteTest`; no lo dejes apuntando a markup que hayas movido.

| Id | Qué comprueba | Tipo |
|---|---|---|
| TF-PG-29 | Plan e Historia Social montan el mismo resumen y muestran la identidad de la persona. | [positivo] |
| TF-PG-30 | La HS sigue mostrando el centro (o centros) de la persona (regresión TF-LHF-44). | [positivo] |
| TF-PG-31 | `planNombreCorto` en el plan y en la HS coincide y sale de la UO de la historia (PG-2). Un profesional cuya UO es distinta de la de la historia ve la etiqueta de la historia, no la de la suya. | [positivo] |
| TF-PG-32 | El componente no tiene `wire:model` de edición ni botones de guardar ficha / documentos. | [negativo] |
| TF-PG-33 | Renderizar el resumen no registra una segunda lectura de expediente (PG-3). | [negativo de auditoría] |
| TF-PG-34 | `ConsultasExpedienteTest` sigue bajo techo. | [positivo, techo] |
