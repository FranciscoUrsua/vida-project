# CHANGELOG — VIDA 360 — Diciembre 2026

> Entradas de diciembre 2026. Para meses anteriores, ver `CHANGELOG-112026.md`.

## 2026-12-01 — Deuda de páginas grandes en el plan: quitar participante y autorización de derivaciones (Intervención)

Área: editor del plan. Sin instrucciones propias (deuda anotada en el BACKLOG tras la fase 6). Sin migraciones.

- **Quitar participante:** el botón «×» de la sección de participantes no hacía nada. Ahora llama a `ParticipantesPlan::quitarParticipante()`, con confirmación, y este a `ParticipantesPlanService::retirar()`, que exige poder editar el plan y **cierra la participación con `fecha_fin` = hoy** sin borrar la fila (el pasado es inmutable; queda en la auditoría por `Auditable`). Rechaza al responsable del plan (se cambia con el cambio de responsable), una participación ya cerrada, una de otro plan (404) y cualquier cambio con el plan cerrado. La sección pinta solo las participaciones vigentes (`participantesActivos`, como el PDF) y ofrece «Quitar» solo si el plan es editable y no está cerrado (`puedeQuitar`).
- **`DerivacionesPlan` autoriza el plan:** usa el trait `SeccionDePlan` como las demás secciones (persona con `AccesoExpediente` sin otra lectura y policy `view`; 403 sin acceso). Antes cargaba el plan sin scopes ni comprobaciones, en cualquier petición. `PlanPage` le pasa el plan autorizado, si es editable y el estado.
- **`SeccionDePlan::hydrateSeccionDePlan()`:** autoriza el plan al empezar cada petición posterior al montaje, antes de cualquier acción que no pase por `$this->plan` (en derivaciones, `anular()` y `verHistorial()` se ejecutaban antes del render).
- **Decisiones de implementación:** quitar un participante no pide motivo (alcance del 30 nov); un plan cerrado no deja quitar participantes, aunque la policy `update` no distingue el estado.
- **Tests:** TF-PG-61 y 62 en `SeccionesPlanTest`, con negativos (403 de quien no edita, responsable, plan cerrado, participación ya cerrada; 403 de derivaciones al montar y en una petición posterior). Negativo comprobado: con el `DerivacionesPlan` anterior, TF-PG-62 falla. `SeccionesPlanTest`, `InterfazEncargoTest`, `UsuarioSinCentroTest` y `PlanContenidoTest` en verde (59 tests). PHPStan del módulo, Pint y `ui:auditar` limpios.
