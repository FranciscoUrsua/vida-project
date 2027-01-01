# Intervención comunitaria

Contrato 1.0. [Convenciones](README.md), [Intervención comunitaria](../modulo-intervencion-comunitaria.md) §7. Fuentes VinculoComunitario, EntidadComunitaria, EspacioComunitario, ReunionComunitaria y EventoAgenda, ActividadComunitaria, SesionActividadComunitaria. No hay personas participantes ciudadanas identificadas. Hay profesionales y posibles contextos sensibles; protegerlos. No exportar directorio de contactos, NIF, teléfonos, direcciones, títulos libres, notas, acuerdos, objetivos, actas, valoración ni ubicación exacta.

## vinculos_comunitarios

Grano: vínculo entre centro y espacio/entidad; PK vinculo_id. Selección por vigencia conocida que solape periodo y referencias de reuniones; reconciliación por ID, conservar vínculos históricos. Categorías desde catálogo del objeto vinculado.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| vinculo_id, centro_id | ID | R | O/Q | Vínculo y centro |
| centro_version_id | ID | O | Q | Versión acreditada |
| objeto_comunitario_id | ID | R | Q | Entidad/espacio de referencia, opaco y común dentro del ámbito |
| objeto_tipo | C | R | O | entidad/espacio, no tipo PHP |
| categoria_objeto, sector_codigo, rol_centro_codigo | C | O | Q | Catálogos comunitarios |
| territorio_id | ID | O | Q | Ámbito territorial acreditado |
| T(desde), T(hasta) | temporal | R/O | Q | Inicio y fin del vínculo |
| activo | B | R | O/Q | Estado al corte |

## reuniones_comunitarias

Grano: reunión, PK reunion_id; fecha de EventoAgenda relacionado, no fecha de registro del cierre; sustituir periodo. Dependencias de vínculos y dimensiones.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| reunion_id, vinculo_id | ID | R | Q | Reunión y vínculo |
| centro_id, centro_version_id | ID | R/O | Q | Centro de evento |
| tipo_evento_codigo, modalidad | C | O | Q | Tipo y modalidad registrada |
| T(reunion) | temporal | R | Q | Fecha del evento |
| estado | C | R | Q | programado, celebrado, cancelado del EventoAgenda |
| duracion_agenda_min | I | O | Q | Horario del evento; no medición de duración real |
| desplazamiento_ida_min, desplazamiento_vuelta_min | I | O | Q | Bloques registrados aparte |
| T(cierre), T(cancelacion) | temporal | O | Q | Cierre/cancelación registradas |

## profesionales_reunion

Grano: reunión × profesional registrado en la agenda. PK participacion_id; relación a reunión/persona profesional. Incluye profesionales convocados/asignados, no prueba de presencia individual efectiva. Mismo periodo que reunión. Si perfil no permite relación profesional, limitar a variante de categoría autorizada preservando el grano o no publicar.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| participacion_id, reunion_id | ID | R | P/Q | Fila y reunión |
| profesional_id, profesional_version_id | ID | O | P | Profesional de evento_usuario resuelto a entidad Profesional |
| perfil_profesional_codigo | C | O | Q | Categoría autorizada |

No replicar en cada fila recuentos de ciudadanos; duración del evento en reunión. Explotación externa: una reunión y sus participaciones; dedicación de agenda estimada por la duración y profesionales registrados, no horas trabajadas efectivamente.

## actividades_comunitarias

Grano: actividad comunitaria. PK actividad_comunitaria_id. Incluir actividades referenciadas por sesiones seleccionadas, o selección completa autorizada de actividades incluso sin sesiones; la fecha de creación no implica celebración, no hay periodo de vigencia universal. Actualizar por ID y mantener relaciones necesarias.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| actividad_comunitaria_id | ID | R | Q | Actividad |
| centro_id, centro_version_id | ID | R/O | Q | Centro |
| tipo_actividad_codigo, tematica_principal_codigo | C | R | Q/E | Catálogos, generalizar contexto si sensible |
| reunion_origen_id | ID | O | Q | Origen registrado |
| estado | C | R | Q | acordada, programada, realizada, cancelada |
| T(registro) | temporal | O | Q | Creación del registro, no celebración |

## tematicas_actividad_comunitaria y publicos_actividad_comunitaria

Relaciones N:M separadas, no multiplicar filas de actividades o de asistentes. Grano actividad × código asociado; PK asociacion_id, diferenciada por dominio de conjunto. Mismo alcance que la actividad.

| Conjunto | Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|---|
| ambos | asociacion_id, actividad_comunitaria_id | ID | R | Q | Relación y actividad |
| tematicas_actividad_comunitaria | tematica_codigo | C | R | Q/E | Temática autorizada |
| publicos_actividad_comunitaria | publico_codigo | C | R | Q/E | Público destinatario controlado, no identidad |

Si las categorías se generalizan y colapsan, emitir relación única por código resultante autorizado; no duplicar por categorías de origen invisibles. No inferir participantes efectivos del público destinatario.

## sesiones_comunitarias

Grano: sesión de actividad comunitaria. PK sesion_comunitaria_id. Selección por fecha de EventoAgenda; sustituir periodo. Dependencias actividad y dimensiones.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| sesion_comunitaria_id, actividad_comunitaria_id | ID | R | Q | Sesión y actividad |
| centro_id, centro_version_id | ID | R/O | Q | Centro de evento |
| T(sesion) | temporal | R | Q | Fecha registrada de agenda |
| estado | C | R | Q | programada, realizada, cancelada |
| duracion_agenda_min | I | O | Q | Duración de evento, no tiempo efectivo medido |
| desplazamiento_ida_min, desplazamiento_vuelta_min | I | O | Q | Tiempo registrado en agenda |
| asistentes_hombres, asistentes_mujeres, asistentes_otros_no_consta | I | O | Q/E | Recuentos del cierre, no personas identificadas |
| T(cierre) | temporal | O | Q | Cierre si consta |

Cero conocido no equivale a null; solo recuentos efectivamente registrados y no negativos. No sumar recuentos para deducir personas distintas entre sesiones. No emitir total que permita recuperar una celda suprimida; no usar totalAsistentes que convierte nulos en ceros como fuente de recuento completo. El consumidor suma los tres recuentos si están disponibles y autorizados. No confundir sesión comunitaria con sesión grupal con inscripción individual.

## Aceptación

- Reunión de 120 min con tres profesionales convocados: una reunión, tres relaciones, 120 minutos de agenda del evento; 360 minutos estimados de agenda profesional si se cuentan convocados, no prueba de presencia.
- Actividad con varias temáticas/públicos y dos sesiones: una actividad, dos sesiones; relaciones no multiplican recuentos.
- Sesión cancelada o sin cierre: no imputar cero; cero registrado sí es cero. Recuentos de hombres/mujeres/otro-no-consta preservados cuando autorizados.
- Directorio de contactos no sale; combinaciones raras limitadas antes de entregar.
