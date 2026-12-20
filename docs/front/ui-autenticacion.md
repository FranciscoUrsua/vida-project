# UI — Autenticación y primer acceso

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** La especificación funcional y las decisiones aprobadas de los módulos referenciados prevalecen; esta guía no concede permisos ni introduce requisitos nuevos. La [versión de diseño anterior](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/ui-autenticacion.md) se conserva en Git.

La portada, autorización, cambio de contraseña, recuperación y destino inicial están especificados en [Usuarios y permisos](../modulo-usuarios-permisos.md) §§2.7 bis y 2.10 y en el [sistema de diseño](../design-system/README.md).

- `/login` es la portada pública: cabecera, presentación con tarjeta de acceso, información de software libre y documentación, sección de demo cuando corresponda y pie. En móvil se prioriza el formulario. La superficie pública utiliza Bootstrap local.
- El identificador de acceso es el correo; las pantallas de recuperación y cambio de contraseña son las previstas por Usuarios y Comunicaciones. La política de intentos y el cambio obligatorio no se implementan solo en la vista.
- El primer acceso usa `/bienvenida` cuando corresponde, tras el eventual cambio de contraseña obligatorio. La página de inicio se decide por capacidades y preferencia autorizada; un enlace directo se trata según las reglas de la especificación.
- El menú común presenta la identidad del profesional y su contexto de centro. Los permisos efectivos son la unión de roles activos, sin selector de rol para operar.
- Ayuda y formación: emplear etiquetas claras y ayuda contextual útil, evitando explicaciones redundantes. La futura documentación de uso está registrada en BACKLOG; el diseño antiguo no impide crearla.

Referencias de implementación: `LoginController`, `OnboardingController`, vistas de `resources/views/auth/`, `DestinoInicial` y `RegistroMenu`.
