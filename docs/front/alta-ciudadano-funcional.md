# UI — Alta de ciudadano/a

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** La especificación funcional y las decisiones aprobadas de los módulos referenciados prevalecen; esta guía no concede permisos ni introduce requisitos nuevos. La [versión de diseño anterior](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/alta-ciudadano-funcional.md) se conserva en Git.

La definición funcional del alta, incluidas las excepciones de padrón, el matching y las garantías de identidad, está en [Ciudadanía](../modulo-ciudadania.md) §§4–7; los permisos, en [Usuarios y permisos](../modulo-usuarios-permisos.md) y [Consulta básica y tramitación](../roles-consulta-basica-tramitacion.md).

## Recorrido

- **Búsqueda previa:** por documento o datos personales; revisar coincidencias y, si ya existe la persona, ir a su cabecera.
- **Verificación en el padrón:** consultar cuando procede o aplicar la excepción autorizada; distinguir no encontrado, error y falta de configuración. No ofrecer una vía que evite los permisos ni consultar VVG.
- **Datos del ciudadano/a:** identificación, documento de identidad y contacto, con el componente común de domicilio.
- **Convivientes según el Padrón:** paso condicional después de guardar al titular; seleccionar a quienes se incorporan y registrar las relaciones. Puede omitirse. Véase Ciudadanía §7.3.
- **Confirmación:** primera demanda si procede, y opción «Abrir la historia social» (marcada inicialmente cuando está autorizada, desmarcable; respeta asignación, requisitos y centro). Los destinos son «Ir a la persona», «Crear una cita ahora» o «Solo guardar y volver a la búsqueda». La apertura es una acción distinta del registro de la persona.

No duplicar algoritmos, umbrales, campos obligatorios ni reglas de acceso aquí. El componente es `AltaCiudadano` (ruta `ciudadania.alta`); su plantilla es `Modules/Ciudadania/resources/views/livewire/alta-ciudadano.blade.php`.

El motor de matching, el padrón real y las integraciones futuras tienen sus pendientes en BACKLOG. El diseño visual se rige por el [sistema de diseño](../design-system/README.md).
