# UI — Página del plan de intervención

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** La especificación funcional y las decisiones aprobadas de los módulos referenciados prevalecen; esta guía no concede permisos ni introduce requisitos nuevos. La [versión de diseño anterior](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/ui-intervencion-plan.md) se conserva en Git.

La especificación funcional reside en [Intervención](../modulo-intervencion.md) §5 y [Evolución de planes, fichas y escalas](../evolucion-planes-fichas-escalas.md). La custodia y la firma se rigen por [Documentos](../modulo-documentos.md). No se limita el diseño al PISO ni se presupone que todo plan use las mismas secciones.

## Acceso y organización

- Creación: `intervencion.plan.crear`, con la Historia Social. Consulta: `intervencion.plan.show`. Ambas rutas incluyen `historia.acceder` y se comprueba la policy correspondiente.
- La página conserva el resumen de la persona y la UC del plan; «Volver a la persona» lleva a la cabecera.
- El diagnóstico reúne la valoración seleccionada desde el historial, las escalas e instrumentos previstos por el tipo de plan; distinguir la evidencia de las fichas y la síntesis profesional.
- Mostrar objetivos, actuaciones, compromisos, participantes, encargos, derivaciones y seguimiento según el tipo, estado y reglas del plan. Reutilizar los componentes de cada sección.
- Generar el documento conforme a la configuración documental del tipo de plan. La custodia del PISO firmado ya está implementada mediante el componente correspondiente; no afirmar que el plan firmado es siempre un PDF efímero. Para planes distintos del principal, la extensión de la subida firmada sigue en BACKLOG.

La edición, activación, motivos de modificación, firmas y cierre son reglas funcionales de Intervención y Documentos, no decisiones de layout. Las prescripciones pueden iniciarse desde el plan, pero su resumen de estado aún no aparece en la propia página (entrada correspondiente de BACKLOG); no confundirlo con la banda de la Historia Social.

Referencias de implementación: `PlanPage`, vista `plan-page.blade.php` y componentes Livewire de `plan/`, incluidos instrumentos, objetivos, compromisos, actuaciones y participantes. Las reglas visuales se consultan en el [sistema de diseño](../design-system/README.md).
