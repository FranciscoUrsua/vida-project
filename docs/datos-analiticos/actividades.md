# Actividad grupal

Contrato 1.0. [Convenciones](README.md), [Centros](../modulo-centros.md), F6. Modelos Actividad, SesionActividad, InscripcionSesion. Independiente del módulo comunitario. Las actividades son la oferta, las sesiones la programación y las inscripciones relaciones persona-sesión. No equiparar estas últimas a asistencia.

## actividades

Grano: actividad del centro. PK actividad_id. Referencia contextual de las sesiones seleccionadas y, en selección por vigencia, oferta cuyo periodo de alta/baja solapa el solicitado. Actualizar por ID, preservar referencias de sesiones históricas; no convertir número de sesiones en número de actividades.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| actividad_id | ID | R | Q | Actividad |
| centro_id, centro_version_id | ID | R/O | Q | Centro organizador |
| tipo_actividad_codigo | C | R | Q | Tipo aprobado |
| prestacion_codigo | C | O | E | Prestación vinculada |
| modo_acceso | C | O | Q | Modalidad de acceso |
| aforo_total, aforo_prescripcion | I | O | O/Q | Aforo definido de actividad y reservado |
| requiere_inscripcion_centro, activa | B | R | O/Q | Configuración/estado de actividad |
| T(alta), T(baja) | temporal | R/O | Q | Fechas de vigencia conocidas |

No nombre/título ingresado libremente, descripciones, motivos, notas ni listado de profesionales de la actividad. Usar código/tipo autorizado. El aforo de actividad puede ser valor por defecto, no sustituir automáticamente al efectivo de cada sesión.

## sesiones_actividad

Grano: sesión; PK sesion_id. Selección por fecha local de sesión; estado al corte, reemplazar periodo. Dependencia actividad y centro correspondiente.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| sesion_id, actividad_id | ID | R | Q | Sesión y actividad |
| centro_id, centro_version_id | ID | R/O | Q | Centro de la actividad conocido en el acto |
| T(sesion) | temporal | R | Q | Fecha programada/registrada |
| T(inicio_programado), T(fin_programado) | temporal | O | Q | Horarios reservados si autorizados |
| duracion_programada_min | I | O | Q | Horario, no trabajo efectivo |
| aforo_total, aforo_prescripcion | I | O | Q | Capacidad de la sesión |
| estado | C | R | Q | programada, celebrada, cancelada |
| T(cancelacion) | temporal | O | Q | Registro de cancelación, no motivo |

Sin ubicación de sala, motivo ni notas. Celebrada no implica que todos los inscritos asistieran. Aforo no es recuento de asistentes.

## inscripciones_sesion

Grano: inscripción concreta, incluyendo bajas de negocio; PK inscripcion_id (no persona×sesión: puede haber bajas y nuevas inscripciones). Selección por fecha de la sesión, no del alta de inscripción; T(inscripcion) conserva fecha de registro separada. Reemplazar periodo con la visión del corte; corregir asistencia tardía mediante reexportación. Dependencias sesión, actividad y personas autorizadas. Una única inscripción activa por persona/sesión según regla de origen.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| inscripcion_id, sesion_id | ID | R | P | Inscripción y sesión |
| persona_id | ID | O | P | Persona inscrita |
| via, estado | C | R | Q | libre/prescripcion; inscrita/baja |
| T(inscripcion), T(baja) | temporal | R/O | Q | Fecha de registro y baja |
| estado_asistencia | C | O | Q | asistio, no_asistio, desconocida; nulo si no aplicable |
| asistencia_evaluable | B | O | Q | Aplicabilidad conocida según sesión e inscripción; no indicador de protección |
| T(registro_asistencia) | temporal | O | Q | Registro/corrección si permitido, no instante físico de presencia |

No prescripción cruda, notas, motivos de baja, identidad de profesional que inscribió. No inferir el estado de inscripción a una fecha a partir del actual si se carece de historia.

### E1 — Registro de asistencia efectiva

Funcionalidad F6-6 adelantada. Para la 1.0, registro individual de inscritos en la sesión, por actor con permiso de gestión del centro/actividad, sin registrar espontáneos no inscritos. Regla operativa:
- Sesión programada no fuerza estado de asistencia; cerrada/celebrada permite marcar asistió/no asistió a inscritos elegibles, o dejar desconocida. Las sesiones canceladas no se evalúan. No asignar no asistencia automáticamente por cerrar ni por dejar valor vacío.
- Una inscripción dada de baja antes de la sesión, sin asistencia registrada, no es una incomparecencia; una baja posterior no borra el hecho de asistencia acreditado. Si la elegibilidad histórica no se puede establecer, dejar desconocida. No permitir registrar asistencia a una sesión cancelada; si una corrección cambia el estado incompatible, resolver la incoherencia de origen y auditar.
- Registrar autor/instante y versionar correcciones en origen; no exportar la identidad del autor por defecto. Legado sin captura: desconocida, nunca reconstruir usando inscripciones. Captura se incorpora en pantalla existente de actividades/sesiones y no como módulo analítico.
- En la exportación, ausencia de datos legítima no se imputa como cero. Los tres estados son distintos; aplicabilidad nula o falsa cuando proceda según datos de origen y perfil.

## Aceptación

- Sesión celebrada con 18 inscritos, 14 asistencias, 2 ausencias, 2 desconocidas: las cuatro magnitudes son distinguibles; no imputar desconocidos.
- Sesión cancelada con 10 inscritos: no generar diez ausencias. Baja previa no computa como incomparecencia. Legado celebrado sin asistencia: desconocido.
- Nueva inscripción tras baja: no multiplicar la población activa ni colisionar PK. RegistroAtencion automático y vínculo de prestación no equivalen a asistencia.
- Aforo, inscripción, asistencia y duración programada distintos; las fechas/identificadores no exponen circunstancias poco frecuentes en perfiles generalizados.
