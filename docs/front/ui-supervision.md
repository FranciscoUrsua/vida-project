# UI — Supervisión

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** La especificación funcional y las decisiones aprobadas de los módulos referenciados prevalecen; esta guía no concede permisos ni introduce requisitos nuevos. La [versión de diseño anterior](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/ui-supervision.md) se conserva en Git.

La supervisión es parte de la superficie operativa única, no una superficie con menú independiente ni rutas por `role:supervision`. El permiso de acceso a la superficie es `supervision.panel`; cada acción está además sujeta a permisos, ámbito, centro y policies. Ver [Usuarios y permisos](../modulo-usuarios-permisos.md) y [Tipo de centro](../modulo-tipo-centro.md).

| Entrada / pantalla | Referencia |
|---|---|
| Inicio (indicadores, cuadrante de hoy, aprobaciones) | `supervision.inicio` |
| Cuadrante del centro, ausencias, excepciones y eventos | [Agenda](../modulo-agenda.md), [Agenda de centro](../modulo-agenda-centro.md). `supervision.cuadrante` resuelve el centro supervisado y redirige al cuadrante del mes. |
| Actividades grupales | [Centros](../modulo-centros.md), `supervision.actividades` |
| Plazas | [Recursos y plazas](ui-plazas-recursos.md); la pantalla de inventario operativo aún es un esqueleto. |
| Mi equipo | [Usuarios y permisos](../modulo-usuarios-permisos.md), `supervision.equipo` |
| Asignaciones y derivaciones | [Asignación](../modulo-asignacion.md), [Intervención](../modulo-intervencion.md), `supervision.asignaciones` y `supervision.derivaciones` |
| Accesos | [Auditoría](../modulo-auditoria.md), `supervision.auditoria` |
| Exportación de datos (1.0, pendiente) | [Exportación para analítica](../exportacion-analitica.md) RN-EA-16. Entrada por capacidad específica, no por el mero rol de supervisión; estado y descarga de resultados autorizados, sin microdatos en pantalla. |
| Aprobaciones | `supervision.aprobaciones`: solicitudes de acceso protegido y de roles, cada una según su especificación. |
| Control de alertas y bandeja de mensajes | [Mensajes](../modulo-mensajes.md); entradas según permiso. |
| Configuración | [Tipo de centro](../modulo-tipo-centro.md), [Centros](../modulo-centros.md), `supervision.configuracion` |

La dirección puede reunir Supervisión e Intervención: los permisos se suman, no se alterna un rol activo. La supervisión sola no adquiere acceso a contenidos sensibles de Historia Social ni permiso de edición por esta interfaz. Los cambios de configuración por tipo de centro no se sustituyen por ajustes locales que contradigan las decisiones de Tipo de Centro.

Referencias de implementación: `RegistroMenu`, `Modules/Supervision/routes/web.php`, `InicioPage`, `AprobacionesPage` y los componentes de cada módulo. El sistema de diseño aplica a todas las pantallas.
