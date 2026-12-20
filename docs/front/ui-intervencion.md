# UI — Navegación de intervención e Historia Social

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** La especificación funcional y las decisiones aprobadas de los módulos referenciados prevalecen; esta guía no concede permisos ni introduce requisitos nuevos. La [versión de diseño anterior](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/ui-intervencion.md) se conserva en Git.

El menú operativo es común y combina las entradas autorizadas de todos los roles. Consulte [Usuarios y permisos](../modulo-usuarios-permisos.md), [Tipo de centro](../modulo-tipo-centro.md) y el [sistema de diseño](../design-system/README.md). No crear barras laterales por rol ni copiar las reglas de acceso en Blade.

| Pantalla | Ruta | Especificación |
|---|---|---|
| Agenda | `intervencion.agenda.index` | [Agenda](../modulo-agenda.md), [Citas](../modulo-citas.md) |
| Mis casos | `intervencion.casos.index` | [Intervención](../modulo-intervencion.md), [Asignación](../modulo-asignacion.md) |
| Mis derivaciones | `intervencion.encargos.index` | [Consulta profesional](../rol-consulta-profesional.md) |
| Personas | `ciudadania.buscar`, `ciudadania.alta` | [Cabecera y ficha](ui-ficha-ciudadano.md), [Alta](alta-ciudadano-funcional.md) |
| Alertas, avisos y mensajes | `intervencion.mensajes.index` | [Mensajes](../modulo-mensajes.md) |
| Recursos | `intervencion.recursos.index` | [Recursos y plazas](ui-plazas-recursos.md) |
| Historia Social | `intervencion.ciudadano.show` | [Intervención](../modulo-intervencion.md) |
| Plan | `intervencion.plan.show`, `intervencion.plan.crear` | [Plan](ui-intervencion-plan.md) |

El buscador y la selección genérica de una persona llevan a su cabecera, no a la ficha o a la Historia según el rol. Los enlaces con propósito concreto conservan su destino (Ciudadanía §3.6).

## Historia Social

`CiudadanoPage` pivota sobre la historia, no sobre el ciudadano. Presenta resumen de persona, planes, recursos prescritos y herramientas de actuación con el historial cronológico. Las herramientas de entrevista, gestión, anotación, valoración, escalas, prestaciones, prescripción, citas, encargos e informes deben respetar las reglas de sus módulos y el ámbito del profesional. Los planes se abren desde aquí, con el tipo disponible en el centro y la autorización correspondiente.

El acceso, la modificación y el cierre/reapertura se rigen por la especificación de Intervención; no inferir autorización de que un botón esté visible. «Volver a la persona» retorna siempre a la cabecera. Los requisitos configurables de acción se verifican según [Requisitos](../modulo-requisitos.md), incluidos [Consentimientos](../modulo-consentimientos.md).

Referencias de implementación: `RegistroMenu`, `MenuOperativo`, `BuscarCiudadanoPage`, `CiudadanoPage`, `PlanPage` y componentes de herramientas. Los estados de desarrollo y tareas futuras se consultan en BACKLOG, no en la tabla de implementación antigua.
