# Manual de administración funcional de VIDA360

**Borrador de estructura para la versión 1.0 · 22 de diciembre de 2026.** Dirigido a quienes configuran la organización y sus servicios, no a quien instala el servidor ni a quien presta atención directa. Es complementario al [manual de usuario](../manual-usuario/README.md) y al [runbook de instalación](../puesta-en-produccion.md). Los permisos de administración del sistema, administración de usuarios y supervisión son distintos; no se presupone que una misma persona los tenga todos.

<a id="primer-centro"></a>
## Primer recorrido: preparar un centro para trabajar

Partimos de una instalación con datos generales y administrador inicial, y, si procede, el paquete municipal cargado. Si el paquete ya incorpora alguna configuración, compruebe y reutilice lo que existe, no cree duplicados.

1. Acceda a Administración desde el menú de usuario, con la cuenta autorizada. Compruebe que dispone de la organización y el tipo de centro adecuados.
2. Prepare los tipos de slot y las reglas de citas del tipo de centro.
3. Configure su unidad organizativa y el centro, con su tipo y adscripción.
4. Compruebe los tipos de cita y los tipos de slot en que se pueden concertar; configure sus horarios de centro vigentes.
5. Desde la administración de usuarios, configure los profesionales, sus usuarios, roles y adscripciones. La supervisión comprueba sus perfiles horarios.
6. Desde la operativa de supervisión, genere y publique el cuadrante. Compruebe en una instalación de prueba que la agenda muestra huecos y una solicitud puede encontrar disponibilidad.

Para el orden completo, las responsabilidades, las rutas de configuración y las comprobaciones, seguir el [runbook §8 bis](../puesta-en-produccion.md#8-bis-configuración-mínima-para-que-un-centro-funcione). Este recorrido no sustituye las verificaciones técnicas ni autoriza a cambiar datos de un centro en producción como ejercicio.

## Esquema de capítulos por desarrollar

- **Organización y centros:** unidades organizativas, ámbitos territoriales, redes, tipos de centro y capacidades.
- **Usuarios y profesionales:** altas, adscripciones, roles, permisos, bajas y cuentas iniciales.
- **Agenda y atención:** horarios, tipos de slot y cita, perfiles y cuadrantes.
- **Intervención:** tipos de plan, instrumentos, fichas, escalas, objetivos y actuaciones.
- **Prestaciones, recursos y actividades:** catálogo, disponibilidades, tipos de actividad y configuración aplicable.
- **Documentos, informes y consentimientos:** tipos documentales, plantillas, requisitos de acción y circuitos de firma.
- **Comunitaria, comunicaciones y encuestas:** opciones por centro, canales y recogida.
- **Verificación funcional:** casos de prueba de configuración y procedimientos de revisión.

El detalle se desarrollará con el cierre de la 1.0, sin duplicar las especificaciones. La autoría y actualización del paquete municipal, y la gestión de datos de demo o formación, requieren sus propias guías técnicas una vez completada la separación de capas. La política de mantenimiento es la del [manual de usuario](../manual-usuario/README.md#mantenimiento-del-manual).
