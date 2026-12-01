# CHANGELOG — VIDA 360 — Diciembre 2026

> Entradas de diciembre 2026. Para meses anteriores, ver `CHANGELOG-112026.md`.

## 2026-12-01 — Autorización de EncargosProfesionales en cada petición (Intervención)

Área: Historia Social y editor del plan. Sin instrucciones propias (deuda anotada en el BACKLOG). Sin migraciones.

- **`EncargosProfesionales`** cargaba la historia y el plan sin scopes ni comprobaciones. Ahora autoriza la historia con `AccesoExpediente` sin anotar otra lectura (PG-3) y, en el plan, la policy `view` del plan; sin acceso, 403. Lo hace al montar y al empezar cada petición (`hydrate()`), antes de cualquier acción (`anular()`, `verHistorial()`). Un plan de otra historia responde 404. No usa `SeccionDePlan` porque se monta también en la Historia Social, sin plan.
- **Páginas:** `CiudadanoPage` le pasa la historia ya autorizada y `PlanPage` el plan, para el primer pintado (sin una segunda autorización en esa petición).
- **Cambio visible posible:** quien no puede ver la historia (p. ej. la supervisión sin `intervencion`) recibe 403 en el componente. No llegaba a él por la interfaz, porque tampoco abre la Historia Social.
- **Tests:** TF-PG-63 en `SeccionesPlanTest` (403 al montar en historia y plan, 403 en una petición posterior, 404 con un plan de otra historia); negativo comprobado: con el componente anterior, falla. **Adaptado** TF-ENC-14 bis: montaba el componente como supervisión sola, que no lee la historia; ahora usa a una profesional de otro centro del equipo de un plan en curso (lee sin gestionar, F3-3), que es el caso que el test quería cubrir. `SeccionesPlanTest`, `InterfazEncargoTest`, `AreaEncargoTest` y `SeguimientoCierreEncargoTest` en verde (34 tests). PHPStan del módulo, Pint y `ui:auditar` limpios.

---

## 2026-12-01 — Deuda de páginas grandes en el plan: quitar participante y autorización de derivaciones (Intervención)

Área: editor del plan. Sin instrucciones propias (deuda anotada en el BACKLOG tras la fase 6). Sin migraciones.

- **Quitar participante:** el botón «×» de la sección de participantes no hacía nada. Ahora llama a `ParticipantesPlan::quitarParticipante()`, con confirmación, y este a `ParticipantesPlanService::retirar()`, que exige poder editar el plan y **cierra la participación con `fecha_fin` = hoy** sin borrar la fila (el pasado es inmutable; queda en la auditoría por `Auditable`). Rechaza al responsable del plan (se cambia con el cambio de responsable), una participación ya cerrada, una de otro plan (404) y cualquier cambio con el plan cerrado. La sección pinta solo las participaciones vigentes (`participantesActivos`, como el PDF) y ofrece «Quitar» solo si el plan es editable y no está cerrado (`puedeQuitar`).
- **`DerivacionesPlan` autoriza el plan:** usa el trait `SeccionDePlan` como las demás secciones (persona con `AccesoExpediente` sin otra lectura y policy `view`; 403 sin acceso). Antes cargaba el plan sin scopes ni comprobaciones, en cualquier petición. `PlanPage` le pasa el plan autorizado, si es editable y el estado.
- **`SeccionDePlan::hydrateSeccionDePlan()`:** autoriza el plan al empezar cada petición posterior al montaje, antes de cualquier acción que no pase por `$this->plan` (en derivaciones, `anular()` y `verHistorial()` se ejecutaban antes del render).
- **Decisiones de sesión:** `DS-2026-12-01-01` (`pendiente`): quitar un participante sin motivo y bloquear la retirada en un plan cerrado. Ya aplicadas en este commit, antes de que llegaran las reglas de decisiones de sesión; se cambian si la respuesta es otra.
- **Tests:** TF-PG-61 y 62 en `SeccionesPlanTest`, con negativos (403 de quien no edita, responsable, plan cerrado, participación ya cerrada; 403 de derivaciones al montar y en una petición posterior). Negativo comprobado: con el `DerivacionesPlan` anterior, TF-PG-62 falla. `SeccionesPlanTest`, `InterfazEncargoTest`, `UsuarioSinCentroTest` y `PlanContenidoTest` en verde (59 tests). PHPStan del módulo, Pint y `ui:auditar` limpios.
