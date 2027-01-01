# VIDA360 — Mapa de la documentación

La fuente de verdad es la rama `master` de este repositorio. Este mapa indica dónde encontrar la información; no es una especificación adicional ni un inventario del código.

## 1. Qué documento manda

| Documento | Para qué sirve |
|---|---|
| [Principios](principios-vida360.md) | Marco conceptual, restricciones de dominio y criterios de diseño. |
| [Decisiones técnicas](decisiones-tecnicas.md) | Arquitectura, tecnologías, convenciones y contratos técnicos aprobados. |
| [Glosario](glosario.md) | Significado de los términos del dominio. |
| [AGENTS.md](../AGENTS.md) | Método de trabajo y reglas para los agentes. |
| Especificaciones de los módulos (§3) | Comportamiento esperado y reglas de negocio. No se subordinan a lo que casualmente haga el código. |
| [Sistema de diseño](design-system/README.md) y [SKILL.md](design-system/SKILL.md) | Diseño visual y restricciones de implementación de las interfaces. |
| [Decisiones de sesión](../decisiones-sesion.md) (`DS-…`) | Decisiones expresas del responsable y su trazabilidad; consultar las relevantes, incluidas las posteriores a la última revisión de una especificación. |
| [Propuestas documentales](../propuestas-docs.md) (`PD-…`) | Cambios documentales propuestos; no son decisiones aprobadas por sí solos. |
| [SESSION.md](../SESSION.md) | Punto de continuidad y estado de trabajo declarado; comprobar su fecha. |
| [BACKLOG.md](../BACKLOG.md) | Único registro operativo de pendientes, deuda, ideas y decisiones por tomar. |
| [Manual de usuario](manual-usuario/README.md) y [manual de administración funcional](manual-administracion/README.md) | Borradores de uso y configuración por tareas. No sustituyen a las especificaciones ni conceden permisos. |
| CHANGELOG mensual (p. ej. [diciembre 2026](../CHANGELOG-122026.md)) y Git | Evidencia histórica de cambios e implementación, no especificación vigente. |

Si dos fuentes normativas se contradicen, identificar las decisiones aprobadas aplicables, comunicar la discrepancia y pedir aclaración si no se puede resolver. Las diferencias entre especificación e implementación se registran en BACKLOG; no se corrige la especificación para acomodarla al código sin aprobación. Consultar [AGENTS.md](../AGENTS.md) para el procedimiento de DS y PD.

## 2. Qué leer según el encargo

- **Análisis funcional:** principios aplicables, especificaciones de los módulos afectados, glosario si procede y DS pertinentes. Examinar la implementación existente antes de proponer cambios.
- **Arquitectura o integración:** principios y decisiones técnicas aplicables, contratos de los módulos implicados y, si corresponde, [API](api.md), [geocodificación](geocodificacion.md) y [anonimización](anonimizacion.md). El [marco de integraciones](marco-integraciones.md) está aún en revisión: no es una decisión general aprobada.
- **Interfaz:** especificación funcional, permisos correspondientes y sistema de diseño. Los documentos de `front/` son guías complementarias o referencias históricas con el alcance indicado en §4; no sustituyen a los anteriores.
- **Implementación y pruebas:** AGENTS, instrucciones del encargo, especificaciones y DS aplicables; contrastar código y tests existentes. Las tablas de tests de las especificaciones describen el comportamiento a verificar; para conocer los tests reales consultar el repositorio y para su resultado, las ejecuciones correspondientes.
- **Continuidad y priorización:** SESSION, BACKLOG y las DS/PD abiertas relacionadas con el encargo; CHANGELOG y commits cuando se necesite verificar cuándo o cómo se hizo algo.
- **Uso y formación:** [manual de usuario](manual-usuario/README.md) y [manual de administración funcional](manual-administracion/README.md). Consultar las referencias normativas al revisar su contenido; mantener los apartados destinados a futura ayuda contextual.
- **Instalación, datos y demo:** [README de la raíz](../README.md), [seeders](seeders.md), [puesta en producción](puesta-en-produccion.md) y decisiones técnicas §20. Consultar también [Mundos de prueba, demostración y formación](mundos.md) para las operaciones y garantías de la tercera capa, el paquete del municipio correspondiente y SESSION. El [guion de la demo CIAM del 21 de diciembre](guion-demo-ciam-2026-12-21.md) es la copia de trabajo; su [PDF](guion-demo-ciam-2026-12-21.md.pdf) es una exportación anterior, no sincronizada automáticamente. El responsable confirmó el 20 de diciembre que la instantánea ha sido recreada y comprobada; consultar SESSION.

No es necesario leer toda la documentación en cada tarea; seguir las referencias pertinentes desde los documentos anteriores.

## 3. Especificaciones funcionales

| Área | Documentos |
|---|---|
| Organización, profesionales y acceso | [Centros y UO](modulo-centros.md), [tipo de centro](modulo-tipo-centro.md), [usuarios y permisos](modulo-usuarios-permisos.md), [consulta profesional](rol-consulta-profesional.md), [consulta básica y tramitación](roles-consulta-basica-tramitacion.md). |
| Personas, adscripción y atención | [Ciudadanía](modulo-ciudadania.md), [asignación](modulo-asignacion.md), [atención](modulo-atencion.md). |
| Agenda y citas | [Agenda](modulo-agenda.md), [agenda de centro](modulo-agenda-centro.md), [citas](modulo-citas.md). |
| Intervención social | [Intervención](modulo-intervencion.md), [escalas](modulo-escala.md), [evolución de planes, fichas y escalas](evolucion-planes-fichas-escalas.md) (complemento vigente en los apartados referenciados por las especificaciones), [intervención comunitaria](modulo-intervencion-comunitaria.md). |
| Prestaciones | [Prestaciones](modulo-prestaciones.md), [solicitudes y expedientes](modulo-solicitudes-expedientes.md). |
| Requisitos y documentos | [Requisitos de acción](modulo-requisitos.md), [consentimientos](modulo-consentimientos.md), [documentos e informes](modulo-documentos.md). |
| Comunicación y evaluación | [Mensajes](modulo-mensajes.md), [comunicaciones](modulo-comunicaciones.md), [encuestas de satisfacción](modulo-encuestas-satisfaccion.md). |
| Administración de datos simulados | [Mundos de prueba, demostración y formación](mundos.md) (especificación transversal, no módulo de atención social). |
| Auditoría y datos | [Auditoría](modulo-auditoria.md), [anonimización](anonimizacion.md), [tests funcionales de anonimización](tests-anonimizacion.md), [API](api.md), [geocodificación](geocodificacion.md). |

| Exportación para analítica | [Especificación transversal](exportacion-analitica.md), [catálogo y contratos de datos](datos-analiticos/README.md). La explotación analítica corresponde a herramientas externas. |

La existencia de una especificación no implica que toda su funcionalidad esté implementada. Las reglas generales se referencian desde las especificaciones, en lugar de duplicarse.

## 4. Documentos históricos y parciales

Se conservan para entender decisiones y evolución, no como fuentes que autoricen nuevas implementaciones.

| Documento | Situación y sustituto |
|---|---|
| [Visión técnica anterior del proyecto](https://github.com/FranciscoUrsua/vida-project/blob/4c26a9ac71d0c5d324c66db1f4a10008c8116904/docs/documentacion-proyecto.md) | Sustituida por este mapa. Inventarios de módulos, clases, stack y estados ya no vigentes. |
| [Estado del 10 de noviembre](estado-proyecto-2026-11-10.md) y [plan de cierre de noviembre](plan-cierre-funcional-2026-11.md) | Instantánea y plan históricos; el estado y los pendientes se consultan en SESSION/BACKLOG. Las decisiones incorporadas se consultan en las especificaciones y DS. |
| [Plan de refactorización](plan-refactorizacion.md) | Plan histórico; no es una orden de refactorización general. Criterios vigentes en decisiones técnicas y AGENTS, tareas concretas en BACKLOG. |
| [Análisis de gestión documental](analisis-gestion-documentos.md) | Borrador histórico, sustituido como diseño por la especificación de documentos. |
| [Requisitos y tareas guiadas: propuesta inicial](propuesta-requisitos-y-tareas-guiadas.md) | Parcial: requisitos y selector de centro tienen sus especificaciones; tareas guiadas siguen en análisis. |
| [Guía UI inicial](front/ui-guia-general.md) y [corrección visual antigua](front/ui-intervencion-design-system.md) | Históricos; consultar el sistema de diseño y las especificaciones vigentes. La corrección visual anterior a Bootstrap único no debe ejecutarse. |
| [Auditoría frontend](front/revision-frontend-ui.md) y [plan de corrección](front/plan-correccion-frontend-ui.md) | Diagnóstico y plan fechados; no constituyen una lista actual de trabajos. |
| [Agenda de supervisor (diseño inicial)](front/ui-agenda-supervisor.md) y [tests iniciales](front/tests-ui-supervisor-agenda.md) | Históricos; la guía complementaria vigente es [UI Agenda de supervisión](front/ui-supervisor-agenda.md). |
| [Autenticación](front/ui-autenticacion.md) | Guía de navegación actualizada; portada y reglas de acceso se especifican en Usuarios y el sistema de diseño. |
| [Alta](front/alta-ciudadano-funcional.md), [ficha](front/ui-ficha-ciudadano.md), [intervención](front/ui-intervencion.md), [plan](front/ui-intervencion-plan.md), [plazas](front/ui-plazas-recursos.md) y [supervisión](front/ui-supervision.md) | Guías UI complementarias actualizadas (20 dic); no sustituyen las reglas funcionales de los módulos. El diseño anterior queda enlazado en Git. La gestión operativa de plazas en Supervisión sigue pendiente; consultar BACKLOG. |
| [CLAUDE.md](../CLAUDE.md) | Instrucciones históricas; para Codex rige AGENTS. |
| [Instrucciones CLI](instrucciones-cli/) | Histórico inmutable de encargos e iteraciones; consultar solo cuando aporten contexto relevante. |

## 5. Núcleo y datos municipales

El núcleo genérico vive en [vida/](../vida/), con módulos en [Modules/](../vida/Modules/), infraestructura compartida en [app/](../vida/app/) y tests generales en [tests/](../vida/tests/) y tests de los módulos en sus carpetas respectivas. Para conocer las dependencias y estructuras actuales, consultar el código y los manifiestos, no inventarios copiados a Markdown.

- [Paquetes municipales](../vida/database/municipios/): configuración operativa por municipio; el paquete de Madrid es [madrid/](../vida/database/municipios/madrid/). La decisión y el procedimiento se documentan en decisiones técnicas §20 y seeders.
- [Fuentes de referencia](referencia/): originales y materiales de trabajo, incluidos [Madrid](referencia/madrid/README.md) y [CIAM](referencia/CIAM/). Separar estas fuentes y sus transformaciones del paquete operativo; un documento de referencia no constituye por sí mismo una regla del núcleo.
- Guía de Prestaciones de Madrid: conservar la [Guía 2026 (PDF)](referencia/Guiaprestaciones2026.pdf) y el [JSON original](referencia/prestaciones-guia-2026.json) como referencias, no como fuentes de carga. El cargador consume `prestaciones/categorias.csv` y `prestaciones/prestaciones.csv` del paquete municipal; los cambios operativos se realizan allí. Se conserva asimismo el [PDF incorporado en marzo](guiaprestaciones.pdf): es un fichero distinto y no se ha verificado que su contenido sea una edición equivalente.

