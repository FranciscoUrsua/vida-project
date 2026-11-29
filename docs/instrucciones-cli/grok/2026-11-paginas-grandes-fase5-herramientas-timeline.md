# Instrucciones CLI — Páginas grandes, fase 5: herramientas y timeline de la Historia Social

**Origen:** `docs/instrucciones-cli/grok/2026-11-paginas-grandes.md` (fase 5) y el análisis (banco de trabajo de la HS).
**Estado:** ejecutable cuando las fases 2 y 3 estén cerradas (el padre ya no gestiona cita, accesos, relaciones ni UC).
**Tests:** TF-PG-35 a TF-PG-48. Regresión: `CiudadanoPageTest`, tests de entrevista / anotación / gestión / valoración / escala que ya existan en Intervención, `FichaAtencionTest`, `FichaCiudadanoPageTest`, `ConsultasExpedienteTest`, los de prescripciones que cubran U2 (`cancelarPrescripcion`).

Lee primero el índice, `docs/modulo-intervencion.md` y las lecturas previas. Si el código contradice este encargo, **detente y pregunta**.

## Objetivo

La Historia Social deja de ser el formulario de cada herramienta y el pintor del timeline. Cada herramienta (y el listado de apuntes) pasa a un hijo o a un flujo ya existente. Las escrituras van a servicios del módulo (`AnotacionService`, `PaseEscalaService`, `ApunteService` si encaja; no uses `HistoriaSocialService` para apuntes: ese servicio abre y actualiza la Historia Social, no las herramientas). `CiudadanoPage` orquesta: elige herramienta, da contexto (`contextoActuacion()`, L1673) y refresca el timeline al evento `actuacion-registrada`.

No reimplementes lo que ya está extraído: `solicitar-prestacion`, `prescribir-recurso-modal`, `FormularioSolicitudCita`, `historial-citas-ficha`, `prestaciones-persona`. `HERRAMIENTAS` (constante pública de `CiudadanoPage`, L121) se queda como catálogo de la página o viaja a un value object / config del módulo; no la reconstruyas en Blade.

## 1. Timeline (`apuntesHS`)

Hoy `CiudadanoPage::apuntesHS()` (L279) y el bloque de la vista filtran, muestran notas privadas y abren `verApunte()` (L1350). Extraer un componente `TimelineHistoriaSocial` (nombre orientativo) en Intervención:

- Recibe la historia ya autorizada (o carga con `registrar: false`, PG-3).
- Mantiene el filtro actual y la regla de **anotaciones privadas: solo el autor**. Un usuario que no es el autor no ve el cuerpo ni un recorte (el apunte puede figurar como privado, si hoy se muestra así).
- `verApunte` / el detalle de un apunte viven en el hijo o en un drawer del mismo módulo. No dejes la acción en el padre si el markup se ha ido.
- Tras `actuacion-registrada` (o el evento que definas), el timeline se refresca. El padre no vuelve a auditar la apertura.

## 2. Herramientas: una a una, escrituras a servicios

Extrae cada herramienta que hoy implementa `CiudadanoPage` a un hijo Livewire (o reutiliza la página/formulario que ya existe). El padre solo hace `seleccionarHerramienta()` (L1312) y muestra el hijo activo. Modo lectura (`exigirActuacion`, L1126): no se ofrecen herramientas de escritura.

| Herramienta | Métodos actuales (`8fce6268`) | Destino |
|---|---|---|
| Entrevista (y seguimiento) | `guardarEntrevista()` L1483 | Hijo que use el servicio de entrevistas / `ContextoActuacion`. Conserva el vínculo de cita del trait (fase 2) y llama a `olvidarCita()` tras guardar, como ahora. |
| Anotación | `guardarAnotacion()` L1559 | `AnotacionService` (ya es el punto de entrada de auditoría de anotaciones; no hagas `Apunte::create` en el hijo). Respeta el flag de privada. |
| Gestión | `guardarGestion()` L1576 | Servicio de gestiones o el que ya use el flujo equivalente. |
| Valoración | `guardarValoracion()` L1608 | **Reutilizar** `FormularioValoracion` / `MuestraFicha` / `RegistrarValoracionPage`. Hoy el comentario del método indica que también lo usa esa página: no rompas ese flujo. Ni el hijo de la HS ni `RegistrarValoracionPage` deben hacer `Valoracion::create` + `Apunte::create` a mano. Extrae o amplía un servicio y que ambos lo llamen. |
| Escala | `guardarEscala()` L1654 | Igual con `PaseEscalaService` y `RegistrarEscalaPage`. |
| Prescripciones | `prescripcionesActivas()` L931, `cancelarPrescripcion()` L1020 | El modal de prescribir ya es hijo; el listado / cancelación (U2) sale con él o a un hijo propio. No dejes `cancelarPrescripcion` en el padre si el markup se ha ido. |
| PDF del plan | `generarPdfPlan()` L1681 | Delegar en `PlanPdfService` (ya existe). Si queda en un botón de cabecera, el método del padre puede ser un delegado de una línea; preferible que el resumen o un botón del plan lo invoquen igual que en `PlanPage`. |
| Solicitar prestación / cita / derivaciones | ya extraídos | No los reescribas. Conecta el evento al timeline si aún no lo hace. |

`citaParaApunte()` (L1182) viaja con la herramienta que registra el apunte, o se apoya en el trait `VinculaCita` (fase 2). No dupliques el computed.

## 3. Modal de atención de la ficha

Aplazado en la fase 3. En esta fase, `abrirModalAtencion()` (L1307) y `guardarAtencion()` (L1337, hoy `RegistroAtencion::create` en la página) salen al módulo de Atención, junto con `historialAtenciones`. Escritura en un servicio, no `::create` en el componente. Cita vía el trait. Tests: adaptar `FichaAtencionTest`, no abandonarlo. PG-3 y autorización en el hijo.

Si al inspeccionar el código ves que el historial de atenciones ya es un hijo, no lo reescribas: solo mueve la escritura.

## 4. Orden de extracción recomendado

1. Timeline (el padre pierde el bloque más consultado en cada render).
2. Anotación y gestión (servicios ya claros).
3. Entrevista.
4. Valoración y escala (coordinar con `RegistrarValoracionPage` / `RegistrarEscalaPage`).
5. Prescripciones (listado + cancelar).
6. Atención de la ficha.

Puedes agrupar 2–3 en un commit si los tests quedan en verde; no entregues la fase a medias.

## Fuera de alcance de esta fase

- Secciones del plan (fase 6).
- El stub `App\Models\Apunte` / `HistoriaSocialService` (BACKLOG §3.1).
- Cambiar el modelo de apuntes o el esquema de `audits`.
- Nuevas herramientas que no estén en `HERRAMIENTAS`.

## Al terminar

Cierre común del índice. `CiudadanoPage` no debe conservar `guardar*` ni `apuntesHS` si ya viven en los hijos (un delegado de una línea solo si Livewire lo exige para un contrato público que no puedas mover; prefiere el evento). Commit(s) sugeridos: `refactor(intervencion): timeline de la Historia Social` y `refactor(intervencion): herramientas de la HS en hijos y servicios` (más `refactor(ciudadania): atención de la ficha a un servicio` si aplica).

---

## Tests de esta fase

Incluye siempre el negativo de anotación privada, el de modo lectura, el de autorización y el de auditoría. Los tests existentes de cada herramienta se adaptan al hijo / servicio; no se dejan en rojo «porque el método cambió de clase».

| Id | Qué comprueba | Tipo |
|---|---|---|
| TF-PG-35 | El timeline muestra los apuntes de la historia que ya cubría `CiudadanoPageTest`. El filtro actual sigue funcionando. | [positivo] |
| TF-PG-36 | Una anotación privada solo es legible por su autor. Otro profesional con `historia.leer` no ve el contenido. | [negativo] |
| TF-PG-37 | Guardar una anotación pasa por `AnotacionService`. Se refleja en el timeline tras el evento, sin segunda lectura auditada (PG-3). | [positivo] + [negativo de auditoría] |
| TF-PG-38 | Guardar una gestión se comporta como ahora (autorizada, visible en el timeline). | [positivo] |
| TF-PG-39 | Entrevista con cita vinculable: se registra, se olvida la cita, el timeline se actualiza. Entrevista sin permiso o en modo lectura: no se guarda. | [positivo] + [negativo] |
| TF-PG-40 | Valoración desde la HS y desde `RegistrarValoracionPage` (si este flujo sigue existiendo) usan el mismo servicio. No queda `Valoracion::create` en las páginas. | [positivo] |
| TF-PG-41 | Escala: igual con `PaseEscalaService` / `RegistrarEscalaPage`. | [positivo] |
| TF-PG-42 | Cancelar una prescripción (U2) sigue autorizado y visible. Un usuario sin permiso no cancela. | [positivo] + [negativo] |
| TF-PG-43 | En modo lectura (sin centro de actuación) no se ofrecen herramientas de escritura. | [negativo] |
| TF-PG-44 | Un usuario sin el ability correspondiente recibe 403 al invocar la acción del hijo (no un 404). | [negativo] |
| TF-PG-45 | Atención en la ficha: alta vía servicio, historial visible, cita opcional con el trait. Adaptar `FichaAtencionTest`. | [positivo] |
| TF-PG-46 | `guardarAtencion` / el hijo no hacen `RegistroAtencion::create` directo. Un usuario no autorizado no registra atención. | [negativo] |
| TF-PG-47 | Montar un hijo o guardar una actuación no registra una segunda apertura de expediente (PG-3). El `mount` del padre sí registra una. | [negativo de auditoría] |
| TF-PG-48 | `ConsultasExpedienteTest` sigue bajo techo. Un `wire:model.live` de una herramienta no reconsulta todo el timeline + cabecera + listados del padre por encima del techo. | [positivo, techo] |
