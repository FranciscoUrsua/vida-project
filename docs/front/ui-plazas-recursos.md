# UI — Recursos, prescripciones y plazas

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** La especificación funcional y las decisiones aprobadas de los módulos referenciados prevalecen; esta guía no concede permisos ni introduce requisitos nuevos. La [versión de diseño anterior](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/ui-plazas-recursos.md) se conserva en Git.

La especificación del flujo reside en [Centros](../modulo-centros.md), [Prestaciones](../modulo-prestaciones.md) e [Intervención](../modulo-intervencion.md). Las reglas de centro, red, disponibilidad, espera, prescripción y asignación no se duplican en esta guía.

- La Historia Social ofrece la herramienta de prescripción y una banda de recursos prescritos. El plan puede iniciar una prescripción en su contexto. Las acciones se sujetan a la policy, requisitos y vías de acceso aplicables.
- «Recursos y plazas» (`intervencion.recursos.index`, `RecursosPage`) ofrece las pestañas **Pendientes** y **Activas** para el circuito de colecciones de plazas. Las pendientes usan la posición de lista de espera y sus acciones; las activas incluyen fecha de asignación, fin previsto, estado y ordenación. La persona enlaza a su cabecera. El modal de asignación elige la plaza; no hay asignación automática.
- La entrada «Plazas» de Supervisión (`supervision.plazas`) es condicional. **Discrepancia de implementación:** a 20 de diciembre la vista `plazas-page.blade.php` es un esqueleto con estado vacío y botón «Nueva plaza» sin acción. No se ha implementado aquí el inventario operativo, altas/bajas ni previsión del diseño inicial. Se registra en BACKLOG, conservando el diseño de referencia en la versión anterior; no se anuncia como funcionalidad realizada.

La prioridad automática de espera, criterios territoriales avanzados y avisos al ciudadano requieren las decisiones y canales que correspondan; no se aprueba ninguna ampliación en esta revisión. La asignación efectiva no se infiere de la existencia de una entrada del menú.
