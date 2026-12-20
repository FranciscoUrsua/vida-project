# UI — Cabecera y ficha de la persona

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** La especificación funcional y las decisiones aprobadas de los módulos referenciados prevalecen; esta guía no concede permisos ni introduce requisitos nuevos. La [versión de diseño anterior](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/ui-ficha-ciudadano.md) se conserva en Git.

## Pantallas diferentes

| Pantalla | Ruta | Propósito |
|---|---|---|
| Cabecera | `/persona/{ciudadano}` · `ciudadania.ciudadano.cabecera` | Destino de selección común; datos y botones autorizados (Ciudadanía §3.6). |
| Ficha de datos | `/ciudadania/ciudadano/{ciudadano}` · `ciudadania.ciudadano.ficha` | Identificación, contacto, documentos de identidad, relaciones, convivencia y otros bloques según permisos. |
| Historia Social | `/intervencion/ciudadano/{historia}` · `intervencion.ciudadano.show` | Intervención social, no una sección abierta a todos los lectores de la ficha. |

[Ciudadanía](../modulo-ciudadania.md) §§2, 3.6, 6 y 7 establece los datos, protección y alcance. [Usuarios y permisos](../modulo-usuarios-permisos.md), [Consulta básica y tramitación](../roles-consulta-basica-tramitacion.md) y [Consulta profesional](../rol-consulta-profesional.md) delimitan lo que puede ver y hacer cada profesional. Los roles suman capacidades; no hay un «rol activo» que se seleccione.

## Ficha

La cabecera de la ficha y las pantallas Historia Social y Plan incorporan «Volver a la persona» como patrón común. Los bloques de la ficha se organizan por responsabilidad: identificación/contacto, relaciones y UC, fichas de persona, documentos, consentimientos, historial de citas, actividades, prestaciones y atenciones. Su presencia y sus acciones dependen de las especificaciones y policies correspondientes; la lista no concede acceso a todos ellos.

- [Documentos](../modulo-documentos.md) y [Consentimientos](../modulo-consentimientos.md): visibilidad y acciones propias de cada tipo.
- [Agenda y citas](../modulo-citas.md) y [Prestaciones](../modulo-prestaciones.md): visualizaciones y actuaciones habilitadas.
- [Intervención](../modulo-intervencion.md): acceso diferenciado a la Historia Social y su ciclo de apertura, cierre y reapertura.

La cabecera protege a menores y personas con protección especial según Ciudadanía §3.6. No mostrar información sensible a través de botones, avisos ni enlaces no autorizados.

Referencias de implementación: `CabeceraPersonaPage`, `FichaCiudadanoPage` y `ciudadania::partials.resumen-persona`. No usar la disposición, widgets ni supuestos de permisos de la primera versión para nuevas pantallas.
