# Manual de usuario de VIDA360

**Borrador de trabajo para la versión 1.0 · 22 de diciembre de 2026.** Esta primera edición describe recorridos contrastados con las guías de interfaz, el guion de demostración y las fuentes del proyecto. Falta su revisión en pantalla con usuarios de los distintos perfiles. No es un manual definitivo ni acredita que esté disponible toda la funcionalidad especificada.

VIDA360 ayuda a los profesionales de servicios sociales a atender a las personas, organizar el trabajo, realizar intervenciones, gestionar recursos y colaborar con otros profesionales. El manual está organizado por las tareas que se realizan, no por los módulos informáticos.

## Cómo utilizar el manual

Empiece por la introducción y consulte después los capítulos que correspondan a su trabajo. Un mismo profesional puede tener varias responsabilidades. Las pantallas, botones y acciones disponibles dependen del centro, la configuración, los permisos y la situación de la persona atendida. Los ejemplos no presuponen que todos los profesionales tengan el mismo acceso.

| Capítulo | Aprenderá a… |
|---|---|
| [1. Primeros pasos](introduccion.md) | Acceder, orientarse y entender los conceptos básicos. |
| [2. Personas y atención](ciudadania.md) | Buscar, registrar y consultar a una persona, registrar atenciones y acceder a su Historia Social. |
| [3. Agenda y citas](agenda.md) | Organizar el trabajo, pedir o concertar citas y registrar su resultado. |
| [4. Intervención social](intervencion.md) | Documentar actos profesionales, valorar, elaborar planes y hacer seguimiento. |
| [5. Prestaciones y recursos](prestaciones.md) | Consultar el catálogo y gestionar solicitudes, prescripciones y actividades. |
| [6. Documentos e informes](documentos.md) | Incorporar, consultar y generar documentos, y gestionar consentimientos. |
| [7. Intervención comunitaria](comunitaria.md) | Participar en espacios de coordinación y organizar reuniones y actividades comunitarias. |
| [8. Mensajes y comunicaciones](comunicaciones.md) | Gestionar alertas, mensajes y avisos. |
| [9. Encuestas de satisfacción](encuestas.md) | Recoger la opinión de las personas sin vincular respuestas a su historia. |
| [10. Supervisión y gestión del centro](supervision.md) | Coordinar profesionales, revisar agendas, gestionar aprobaciones y consultar accesos. |

Para configurar un centro, su organización, profesionales o catálogos, consulte el [manual de administración funcional](../manual-administracion/README.md). La instalación y operación técnica están en el [README del proyecto](../../README.md) y el [runbook](../puesta-en-produccion.md).

## Mantenimiento del manual

Este manual es documentación de uso, no una especificación adicional ni una autorización para cambiar el comportamiento. Las reglas de negocio y permisos se consultan en las [fuentes normativas](../documentacion-proyecto.md). Cada capítulo enlaza sus referencias para facilitar la revisión editorial.

- Redactar en español, por objetivos y pasos de trabajo, sin duplicar capítulos por rol ni copiar las especificaciones.
- Comprobar la secuencia, etiquetas y estados en un entorno de formación o prueba con datos ficticios. Incluir capturas solo cuando ayuden; nunca utilizar datos reales, credenciales ni documentos personales. No presentar funciones futuras como disponibles.
- Revisar ejemplos y variantes por tipo de centro, permisos y configuración. Cuando cambie una regla, resolver primero la especificación y su implementación.
- Conservar nombres de fichero y anclas explícitas (por ejemplo `ciudadania.md#buscar-persona`) para que la futura ayuda contextual enlace al apartado correspondiente. Las anclas no implican que exista ya integración con la aplicación.
- El índice y los capítulos Markdown son la fuente del futuro manual web o PDF; no mantener copias divergentes. Las guías rápidas por perfil, si se necesitan, enlazarán a estos recorridos.

**Propuesta de mantenimiento acompasado:** revisar el manual al cerrar cambios visibles para el usuario; gestionar las modificaciones de las fuentes protegidas conforme a [AGENTS.md](../../AGENTS.md). La ayuda contextual, su integración en pantalla y los enlaces de portada se abordarán en un encargo propio; no se modifican aquí.
