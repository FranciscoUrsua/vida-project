# Módulo Intervención Comunitaria — Diseño funcional

**Módulo Laravel:** `Modules\Comunitaria` (nuevo). Las reuniones y las sesiones de actividad se apoyan en `EventoAgenda` (`Modules\Agenda`): no se crea un segundo calendario.
**Estado:** implementado el 1 dic 2026 (pasos 1 a 7; TF-COM-01 a 52). Desviaciones: el supervisor del centro es la supervisión adscrita directamente a su UO (DS-2026-12-01-15); los dinamizadores bloquean los slots que se solapan y los internos siguen como antes (DS-2026-12-01-16); permisos `comunitaria.ver`, `directorio_editar`, `directorio_baja`, `gestionar` y `vinculos_administrar` (DS-2026-12-01-17; `adm_sistema` gestiona vínculos de cualquier centro, no reuniones); la activación, en Supervisión → Configuración (DS-2026-12-01-18); en el calendario del profesional el desplazamiento se pinta como entradas «Desplazamiento» sin rayado; «Nueva reunión comunitaria» del calendario del centro lleva a la portada del módulo, desde donde se elige el espacio o la entidad. Los topes, la ventana de la portada y las duraciones por defecto son parámetros del tipo de centro (2 dic 2026, §8).
**Última revisión:** 3 diciembre 2026
**Primer usuario:** CIAM (Puente de Vallecas). Disponible para cualquier tipo de centro que lo active.
**Dependencias:** Agenda (eventos, slots, salas), Tipo de Centro (activación del módulo), Centro, Usuarios (roles), Mensajes (avisos), Auditoría, versionado transversal. Analítica, más adelante.

**Documentos relacionados:**
- Instrucciones de implementación: `docs/instrucciones-cli/2026-12-intervencion-comunitaria-implementacion.md`
- Tests funcionales: `docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md` (TF-COM-01 a TF-COM-52)

---

## Nota de diseño

Hasta ahora VIDA registra lo que el centro hace **con personas**: citas, intervenciones, planes, actividades con inscripción. La intervención comunitaria es otra cosa: es lo que el centro hace **con el territorio**. Participa en mesas y redes del barrio, se coordina con entidades y organiza con ellas actividades de sensibilización o de formación. En esas actividades no hay historia social, ni ciudadanos identificados, ni inscripción.

El diseño se apoya en cinco ideas:

1. **Un directorio compartido; la relación es de cada centro.** Un centro de salud o una asociación de vecinos se coordina con varios centros municipales. La entidad se registra una sola vez y cada centro tiene su propio **vínculo** con ella: desde cuándo, quién es su referente, cuánto se tarda en llegar.
2. **Una reunión comunitaria es un evento de agenda.** No es una cita, porque no hay compromiso con un ciudadano (`modulo-citas.md`, nota de diseño). Se registra como `EventoAgenda` de la categoría **agenda dinamizadora**, enlazado al espacio o a la entidad. Como ya es un evento, bloquea slots y sale en el calendario sin construir nada nuevo.
3. **Varios profesionales a la vez.** Una cita es siempre de un profesional. Una reunión o una sesión de actividad comunitaria puede ocupar la agenda de **uno o varios** profesionales del centro al mismo tiempo. `EventoAgenda` ya lo permite (`evento_usuario`), y es otra razón para no usar el modelo de citas.
4. **El desplazamiento también ocupa agenda.** Si la reunión o la sesión es fuera del centro, se bloquea el tiempo de ida y de vuelta, y la agenda lo muestra como desplazamiento, no como reunión.
5. **La actividad comunitaria no es una `Actividad` del centro.** La `Actividad` actual tiene sesiones con aforo, inscripción, prescripción y prestación vinculada. La comunitaria no tiene participantes identificados, solo un recuento por sexo. Va en una tabla propia: `actividades_comunitarias`.

**Choque de nombres:** en Agenda, `Espacio` / `espacio_id` es una sala del centro. Para no confundirlos, el nuevo concepto se llama siempre **espacio comunitario** (`EspacioComunitario`, tabla `espacios_comunitarios`).

---

## 1. Reglas de negocio

**RN-01 — Módulo opcional.** La intervención comunitaria se activa o no en cada centro. El **tipo de centro** da el valor por defecto (activo en CIAM, inactivo en el resto) y el **supervisor del centro** puede cambiarlo desde la pantalla de configuración del centro. Es una propiedad **sobrescribible** de Tipo de Centro (`modulo-tipo-centro.md` RN-04). Si está inactivo, el módulo no aparece en menús ni en la agenda y sus rutas responden 403. Desactivarlo no borra nada: lo registrado sigue ahí y vuelve a verse al reactivarlo.

**RN-02 — Directorio único.** Los espacios comunitarios y las entidades forman un directorio municipal común. Antes de dar de alta uno nuevo, el sistema busca posibles duplicados por nombre, NIF (en entidades) y dirección, y los muestra. Avisa, no impide.

**RN-03 — Vínculo por centro.** Un centro trabaja con un espacio o una entidad del directorio a través de un **vínculo**. Las reuniones y las actividades de un centro solo pueden enlazar espacios o entidades con los que tenga un vínculo activo.

**RN-04 — Personas de contacto.** Cada espacio o entidad tiene **al menos una** persona de contacto activa, y una de ellas es la **referencia**. El alta exige el primer contacto, que pasa a ser la referencia. No se puede dar de baja el último contacto activo: antes hay que añadir otro. Si se da de baja la referencia, hay que elegir otra en el mismo paso. Los contactos son del directorio, no del vínculo: si un centro actualiza un teléfono, lo ven todos.

**RN-05 — El supervisor organiza la agenda dinamizadora.** Las reuniones y las actividades comunitarias las crea, cambia y cancela el **supervisor del centro**. En cada una convoca a uno o varios profesionales adscritos al centro. Los profesionales no ponen reuniones ni actividades en su propia agenda (coherente con RN-05 de citas).

**RN-06 — Agenda dinamizadora.** Las reuniones y las sesiones de actividad comunitaria son eventos de agenda de la categoría `dinamizadora`. En el calendario se distinguen de los eventos internos (color e icono propios), se pueden filtrar y se suman aparte en los informes de actividad de cada profesional y del centro.

**RN-07 — Lugar y desplazamiento.** Cada reunión o sesión tiene una modalidad: **en el centro**, **externa** o **en línea**. Solo las externas tienen desplazamiento: los minutos de ida y de vuelta se bloquean en la agenda de cada profesional convocado, antes y después. El valor por defecto sale del vínculo; si el vínculo no lo tiene, del centro (30 minutos de ida y 30 de vuelta, que el tipo de centro propone y cada centro puede cambiar). El supervisor puede cambiarlo en cada reunión o sesión. Cada trayecto, el de ida y el de vuelta, no puede pasar de 60 minutos (valor del tipo de centro, que cada centro puede cambiar). Se valida al guardar una reunión, una sesión, un vínculo o el valor por defecto del centro.

**RN-08 — No se pisan citas.** La reunión o sesión y su desplazamiento solo bloquean slots `disponible`. Si algún convocado tiene citas confirmadas en esa franja, rige la regla de los eventos (`modulo-agenda.md` §2.10): se avisa al supervisor, profesional por profesional, y no se mueve ninguna cita. El supervisor decide si las reprograma.

**RN-09 — Actividades sin participantes identificados.** Una actividad comunitaria guarda la información de la actividad (título, tipo, temática, público, sesiones, duración, ubicación, con quién se organiza). De los participantes solo guarda **cuántos asistieron a cada sesión, en tres casillas: hombres, mujeres y otro / no consta**. El total se calcula.

**RN-10 — Dos tipos de actividad.** Las actividades son de **sensibilización a la ciudadanía** o de **formación a profesionales** de los recursos comunitarios. Es un catálogo del sistema, ampliable.

**RN-11 — Visibilidad.** Nada de lo que guarda el módulo es un dato personal sensible.
- **Profesionales del centro (cualquier rol, también `consulta_basica`):** ven todo lo del módulo en su centro: directorio, contactos, vínculos, reuniones (con notas y acuerdos) y actividades. Quien coordina reuniones o actividades necesita saber, por ejemplo, quién es el contacto de referencia de una entidad.
- **Profesionales de otros centros:** ven el directorio (espacios, entidades y contactos), pero no los vínculos, reuniones ni actividades de otros centros.
- **Supervisión de UO superior:** ve los vínculos, reuniones, actividades y la agenda dinamizadora de todos sus centros descendientes, para poder responder sobre esa actividad.

**RN-12 — Cierre por quienes estuvieron.** Una reunión se marca como celebrada, y una sesión como realizada, por el supervisor del centro o por **cualquiera de los profesionales convocados**. Quien la cierra registra las notas, los acuerdos, el acta y los contactos asistentes (reunión) o el recuento de asistentes (sesión). Esos datos se pueden corregir después, con el mismo permiso, y cada cambio queda auditado.

**RN-13 — Bajas, nunca borrados.** Espacios, entidades, contactos y vínculos se dan de baja con fecha y motivo. Una reunión, una sesión o una actividad se **cancela** con motivo. Solo se puede borrar una actividad que siga *acordada* (sin sesiones). Todo se versiona y se audita.

**RN-14 — Sin datos de ciudadanos.** El módulo no guarda datos de ciudadanos. Coordinarse con una entidad sobre una persona concreta es intervención individual: se registra como apunte de coordinación en su Historia Social, o como evento interno que referencia ciudadanos (`modulo-citas.md` §2.6), no aquí. Los eventos `dinamizadora` no admiten ciudadanos referenciados. Las notas de las reuniones llevan este aviso, que importa más porque las ve todo el centro (RN-11).

**RN-15 — Duración de reuniones y sesiones.** Una reunión o sesión no puede durar más de 240 minutos (valor del tipo de centro, que cada centro puede cambiar). Al programarla, la hora de fin se propone con la duración por defecto (60 minutos en una reunión y 120 en una sesión) cuando se elige la de inicio; no hay hora de inicio por defecto.

---

## 2. Conceptos

### 2.1 Espacio comunitario

Foro estable en el que participan varios agentes del territorio: mesas de barrio, redes, consejos locales, plataformas, comisiones de un plan comunitario.

| Atributo | Descripción | Obligatorio |
|---|---|---|
| Nombre | P. ej. «Mesa de Igualdad de Puente de Vallecas» | Sí |
| Tipo de espacio | Catálogo: mesa, red, consejo, plataforma, comisión, otro | Sí |
| Ámbito territorial | Ciudad, distrito o barrio (se reutiliza el catálogo territorial de Centro) | Sí |
| Temáticas | Catálogo de temáticas (§2.7), varias | No |
| Quién lo convoca o dinamiza | Texto, o una entidad del directorio | No |
| Periodicidad habitual | Texto informativo («primer martes de mes»). No genera reuniones | No |
| Dirección habitual de reunión | Dirección postal | No |
| Entidades participantes | Relación N:M con entidades del directorio, informativa | No |
| Descripción | Texto | No |
| Personas de contacto | Al menos una (RN-04) | Sí |
| Estado, fechas de alta y baja | RN-13 | Sí |

### 2.2 Entidad

Organización con la que el centro se coordina: asociaciones, ONG, centros de salud, centros educativos, otros servicios públicos, empresas.

| Atributo | Descripción | Obligatorio |
|---|---|---|
| Nombre | | Sí |
| Tipo de entidad | Catálogo: pública, tercer sector, privada, otra | Sí |
| Sector | Catálogo: salud, educación, empleo, vivienda, igualdad, seguridad, cultura, otros | Sí |
| NIF | Para el control de duplicados | No |
| Dirección, teléfono y correo generales, web | | No |
| Ámbito territorial | | No |
| Descripción | | No |
| Personas de contacto | Al menos una (RN-04) | Sí |
| Estado, fechas de alta y baja | RN-13 | Sí |

### 2.3 Persona de contacto

| Atributo | Descripción | Obligatorio |
|---|---|---|
| Espacio o entidad | Relación polimórfica | Sí |
| Nombre y apellidos | | Sí |
| Cargo o función | | No |
| Teléfono, correo | Al menos uno de los dos | Sí |
| Persona de referencia | Exactamente una activa por espacio o entidad | — |
| Observaciones | Sin datos personales sensibles | No |
| Estado, fecha y motivo de baja | Cuando la persona deja la entidad se da de baja, no se borra | Sí |

Son datos de contacto profesional de personas de otras organizaciones. Se guardan los mínimos (nombre, cargo, contacto profesional) y los cambios se auditan.

### 2.4 Vínculo del centro

Relación de un centro con un espacio o una entidad.

| Atributo | Descripción |
|---|---|
| Centro; espacio o entidad | Uno de los dos |
| Rol del centro | Solo en espacios. Catálogo: miembro, coordina, dinamiza, secretaría, observador |
| Profesional referente del centro | Usuario adscrito al centro. Opcional |
| Desplazamiento por defecto (minutos) | Ida y vuelta. Opcional; si falta, se usa la configuración del centro |
| Desde / hasta, estado, motivo de baja | |
| Observaciones | |

Solo puede haber un vínculo activo por centro y espacio o entidad. La ficha del vínculo reúne todo lo del centro con ese espacio o entidad: contactos, próximas reuniones, reuniones celebradas con sus acuerdos, y actividades.

Dar de baja un vínculo no cancela nada por sí solo: si tiene reuniones o sesiones futuras programadas, el sistema las enseña y no deja continuar hasta que se cancelen.

### 2.5 Reunión comunitaria

Es un `EventoAgenda` con estos datos añadidos:

| Atributo | Descripción |
|---|---|
| Categoría | `dinamizadora` (los eventos que ya existen pasan a `interna`) |
| Tipo de evento | Catálogo `tipo_evento_agenda`, filtrado por categoría: reunión de espacio, reunión de coordinación con entidad, preparación de actividad, otro |
| Espacio o entidad | Enlace al vínculo activo. Obligatorio |
| Modalidad | En el centro / externa / en línea |
| Ubicación | En el centro: sala opcional (lo de siempre). Externa: por defecto la dirección del espacio o entidad, editable y obligatoria. En línea: nada |
| Desplazamiento ida / vuelta (min) | Solo en las externas (RN-07) |
| Profesionales convocados | Uno o varios del centro (`evento_usuario`, ya existe) |
| Contactos asistentes | De los contactos del espacio o entidad. Opcional |
| Estado | Programada / celebrada / cancelada (motivo obligatorio) |
| Objetivos y orden del día | Texto libre. Se preparan al programarla y se cambian mientras está programada, con el permiso de cambiar la reunión. Llevan el aviso de RN-14 |
| Notas, acuerdos y acta | Texto libre, al marcarla como celebrada (RN-12). Llevan el aviso de RN-14 |

Las reuniones periódicas no forman parte de la v1: cada reunión se crea una a una.

### 2.6 Actividad comunitaria

| Atributo | Descripción | Obligatorio |
|---|---|---|
| Título | | Sí |
| Tipo | Sensibilización a la ciudadanía / formación a profesionales (RN-10) | Sí |
| Temática | Catálogo (§2.7), una principal y otras secundarias | Sí la principal |
| Público objetivo | Catálogo (§2.7), varios | Sí, al menos uno |
| Descripción y objetivos | | No |
| Organizada con | Uno o varios espacios o entidades con vínculo activo | Sí, al menos uno |
| Reunión en la que se acordó | Reunión comunitaria de origen, del mismo centro | No |
| Sesiones | Una o varias (§2.6.1) | Al menos una para pasar a programada |
| Duración total | Se calcula de las sesiones no canceladas | — |
| Asistentes | Suma de las sesiones realizadas: hombres, mujeres, otro / no consta y total | — |
| Estado | Acordada / programada / realizada / cancelada | Sí |
| Valoración u observaciones | Al cerrarla | No |

**Estados de la actividad:**

| Estado | Significado |
|---|---|
| Acordada | Sin sesiones. No ocupa agenda. Se puede borrar |
| Programada | Tiene al menos una sesión no cancelada |
| Realizada | La marca el supervisor cuando no quedan sesiones programadas |
| Cancelada | Motivo obligatorio. Cancela sus sesiones programadas |

#### 2.6.1 Sesión de actividad comunitaria

| Atributo | Descripción |
|---|---|
| Fecha, hora de inicio y fin | |
| Modalidad y ubicación | Como en las reuniones: en el centro (con sala), externa (con dirección y desplazamiento) o en línea |
| Profesionales que la realizan | Uno o varios del centro. Por defecto, los de la sesión anterior |
| Estado | Programada / realizada / cancelada (motivo obligatorio) |
| Asistentes | Hombres, mujeres y otro / no consta; el total se calcula. Se registra al marcarla como realizada (RN-12). Puede ser 0 en todas las casillas |

Cada sesión crea un `EventoAgenda` `dinamizadora` con sus profesionales, modalidad y desplazamiento, y queda enlazada a él. Los profesionales de la sesión son los convocados de su evento: no se guardan dos veces.

### 2.7 Catálogos

Todos en `catalogos_sistema`, gestionados desde Filament: tipo de espacio, tipo de entidad, sector, rol del centro en el espacio, temática (igualdad, violencia de género, salud, empleo, convivencia, mayores, infancia, juventud, diversidad, otras), público objetivo (población general, mujeres, jóvenes, mayores, familias, profesionales de salud, de educación, del tercer sector, otros), tipo de actividad comunitaria, y los nuevos valores de `tipo_evento_agenda` para la categoría `dinamizadora`.

---

## 3. Flujos

### 3.1 Dar de alta un espacio o una entidad y vincularse

1. Desde *Comunitaria → Directorio*, cualquier profesional del centro busca. Si ya existe, el supervisor crea el vínculo de su centro.
2. Si no existe, el profesional lo da de alta con al menos un contacto (RN-04). El sistema le enseña posibles duplicados (RN-02) antes de guardar.
3. El supervisor crea el vínculo con su centro: rol, referente y desplazamiento.

### 3.2 Programar una reunión (supervisor)

1. Desde la ficha del vínculo, o desde la agenda del centro con «Nueva reunión comunitaria».
2. Elige el espacio o la entidad, el tipo, la fecha, la hora de inicio (la de fin se propone con la duración por defecto de la reunión y se puede cambiar), la modalidad y **uno o varios profesionales**, y, si quiere, los objetivos y el orden del día.
3. Si es externa, se proponen la dirección y el desplazamiento por defecto, y se pueden cambiar.
4. El sistema calcula la franja bloqueada (inicio − ida, fin + vuelta), muestra por profesional las citas confirmadas afectadas (RN-08) y, al guardar, bloquea los slots disponibles de cada convocado y les avisa.

### 3.3 Después de la reunión

El supervisor o un profesional convocado la marca como **celebrada**, con notas, acuerdos, acta y contactos asistentes (RN-12). Desde ahí el supervisor puede **crear una actividad acordada**, que queda enlazada a la reunión. Las reuniones y sesiones que pasan de fecha sin marcarse aparecen como *pendientes de cerrar* en la agenda de los convocados y en la portada del módulo, sin avisos.

### 3.4 Actividad comunitaria (supervisor)

1. Se crea **acordada** (sin fecha) o directamente con sesiones.
2. Al añadir la primera sesión pasa a **programada**, y cada sesión ocupa la agenda de sus profesionales (§2.6.1).
3. Tras cada sesión, el supervisor o un profesional de la sesión la marca como realizada, con el recuento (RN-12).
4. Cuando no quedan sesiones programadas, el supervisor marca la actividad como **realizada**, con valoración opcional.
5. Cancelar la actividad cancela sus sesiones programadas, libera la agenda y avisa a los profesionales afectados.

### 3.5 Cancelar o cambiar

Cancelar una reunión o una sesión exige motivo, libera los slots bloqueados (también los del desplazamiento) y avisa a los convocados. Cambiar la hora, la modalidad, el desplazamiento o los profesionales vuelve a calcular el bloqueo, con los mismos avisos que al crearla, y avisa a los profesionales que entran o salen. Una reunión celebrada o una sesión realizada ya no se puede mover ni cancelar.

---

## 4. Agenda

- **Categoría del evento.** Columna nueva `categoria` en `eventos_agenda` (`interna` / `dinamizadora`). Todos los eventos que existen hoy pasan a `interna`.
- **Varios profesionales.** Se usa la convocatoria que ya existe (`evento_usuario`). El bloqueo y los avisos de citas afectadas se calculan para cada convocado.
- **Desplazamiento.** Columnas `desplazamiento_ida_min` y `desplazamiento_vuelta_min` (por defecto 0). El bloqueo cubre la franja ampliada. La reunión o sesión se pinta con su hora real y el desplazamiento como bandas rayadas delante y detrás, con la etiqueta «Desplazamiento».
- **Estado del evento.** Columna `estado` (`programado` / `celebrado` / `cancelado`). Los eventos internos que existen hoy pasan a `programado` y su comportamiento no cambia.
- **Calendario.** La agenda dinamizadora tiene color propio y un filtro, en el calendario del profesional y en el del centro. Ambos muestran el total de horas del periodo, con la reunión o sesión y el desplazamiento por separado.
- **Enlaces.** El evento enlaza con la reunión comunitaria o con la sesión de actividad comunitaria.
- **Modo de agenda `basico`.** Los formularios de reunión y de actividad comunitaria funcionan en todos los modos, porque son del módulo y no el formulario general de eventos.

---

## 5. Pantallas (Livewire)

| Pantalla | Contenido |
|---|---|
| Directorio | Buscador de espacios y entidades. Filtros: tipo, sector, temática, ámbito, «con vínculo de mi centro». Alta con control de duplicados. Lo ven todos los centros que tienen el módulo activo |
| Ficha del espacio o entidad | Datos, contactos, entidades participantes (en espacios) y, para el propio centro, la sección *Mi centro* con el vínculo |
| Comunitaria del centro | Portada del módulo: vínculos activos, próximas reuniones y sesiones, pendientes de cerrar, actividades por estado |
| Reunión | Alta y edición con objetivos y orden del día (supervisor); cierre con notas, acuerdos y acta |
| Actividad comunitaria | Alta y sesiones (supervisor); recuento y cierre |
| Agenda | La de siempre, con la categoría dinamizadora (§4) |
| Supervisión de UO superior | Las mismas vistas, en lectura, con filtro por centro descendiente, y un listado agregado de reuniones y actividades por periodo |

Filament: catálogos (§2.7) y el valor por defecto en Tipo de Centro. El supervisor activa o desactiva el módulo en la pantalla de configuración de su centro (§8).

---

## 6. Permisos

| Acción | Profesionales del centro (`intervencion`, `consulta_basica`) | Supervisor del centro | Profesionales de otros centros | Supervisión de UO superior | Adm. sistema |
|---|---|---|---|---|---|
| Ver directorio y contactos | ✅ | ✅ | ✅ | ✅ | ✅ |
| Dar de alta y editar espacios, entidades y contactos | ✅ | ✅ | — | — | ✅ |
| Dar de baja contactos | ✅ | ✅ | — | — | ✅ |
| Dar de baja espacios y entidades del directorio | — | — | — | — | ✅ |
| Crear, editar y dar de baja vínculos del centro | — | ✅ | — | — | ✅ |
| Ver vínculos, reuniones (con notas y acuerdos), actividades y agenda dinamizadora del centro | ✅ | ✅ | — | ✅ (centros descendientes) | — |
| Programar, cambiar y cancelar reuniones, actividades y sesiones; convocar profesionales | — | ✅ | — | — | — |
| Marcar celebrada / realizada; notas, acuerdos, acta, contactos asistentes y recuento | Si está convocado (RN-12) | ✅ | — | — | — |
| Activar o desactivar el módulo en el centro | — | ✅ | — | — | ✅ |

Permisos (`comunitaria.*`, DS-2026-12-01-17). `comunitaria.ver` (`intervencion`, `consulta_basica`, `tramitacion`, `consulta_profesional`, `supervision`, `adm_sistema`): ver el directorio y, con adscripción al centro, sus vínculos, reuniones y actividades. `comunitaria.directorio_editar` (`intervencion`, `consulta_basica`, `supervision`, `adm_sistema`): alta y edición de espacios, entidades y contactos, y baja de contactos. `comunitaria.directorio_baja` (`adm_sistema`): baja de espacios y entidades. `comunitaria.gestionar` (`supervision`, con adscripción directa al centro): vínculos y programar, cambiar y cancelar reuniones, actividades y sesiones. `comunitaria.vinculos_administrar` (`adm_sistema`): crear, editar y dar de baja vínculos de cualquier centro (Filament y datos de prueba), sin programar reuniones ni actividades. Las condiciones de centro (adscripción, módulo activo, ámbito de la UO superior) se comprueban aparte, en las policies.

«Profesionales del centro» son los usuarios adscritos al centro con cualquiera de esos roles. Para editar el directorio, el centro activo del usuario debe tener el módulo activo. Todo se comprueba en el servidor.

---

## 7. Analítica y memoria

El módulo guarda lo necesario para la memoria anual y los informes de actividad sin cálculos aparte:

- espacios y entidades con vínculo, por centro, tipo y sector;
- reuniones celebradas y **horas de agenda dinamizadora** por centro, profesional y tipo, con el desplazamiento aparte (una reunión con tres profesionales cuenta una reunión y tres veces sus horas de profesional);
- actividades y sesiones por tipo, temática y público, con horas y asistentes (hombres, mujeres, otro / no consta y total).

Los conjuntos para herramientas externas se definen en el [contrato comunitario](datos-analiticos/comunitaria.md). Aunque no haya ciudadanos identificados, profesionales y contextos sensibles requieren protección según el perfil; no exportar directorios ni texto libre. Los indicadores y cuadros de mando se calculan fuera de VIDA.

---

## 8. Configuración

| Dónde | Qué | Quién | Por defecto |
|---|---|---|---|
| Tipo de centro | Intervención comunitaria activa (sobrescribible) | Adm. sistema | No; sí en CIAM |
| Centro | Activa / inactiva / heredada del tipo | Supervisor del centro | Heredada |
| Tipo de centro | Desplazamiento por defecto, ida y vuelta (min) | Adm. sistema | 30 / 30 |
| Tipo de centro | Desplazamiento máximo por trayecto (min) | Adm. sistema | 60 |
| Tipo de centro | Duración máxima de una reunión o sesión (min) | Adm. sistema | 240 |
| Tipo de centro | Duración por defecto de una reunión y de una sesión (min) | Adm. sistema | 60 / 120 |
| Tipo de centro | Ventana de la portada (días) | Adm. sistema | 14 |
| Centro | Los parámetros anteriores, personalizables (vacío: los del tipo) | Supervisor del centro | Heredados |
| Vínculo | Desplazamiento propio | Supervisor del centro | Vacío (usa el del centro) |
| Filament | Catálogos de §2.7 | Adm. sistema | Valores iniciales de §2.7 |

En la pantalla de configuración del centro, la propiedad se muestra como **Heredado del tipo** o **Personalizado**, con **Volver al valor del tipo**, igual que el resto de sobrescribibles (`modulo-tipo-centro.md` §4). Los parámetros del tipo de centro se editan en Filament (administración) y, en cada centro, en la configuración del centro (supervisión).

---

## 9. Modelo de datos (resumen)

| Tabla | Notas |
|---|---|
| `espacios_comunitarios` | §2.1 |
| `entidades_comunitarias` | §2.2 |
| `espacio_entidad` | Entidades participantes en un espacio |
| `contactos_comunitarios` | §2.3, polimórfica (`contactable`) |
| `vinculos_comunitarios` | §2.4, polimórfica (`vinculable`). Única por (centro, vinculable) entre las activas |
| `eventos_agenda` (+ columnas) | `categoria`, `estado`, `modalidad`, `ubicacion_externa`, `desplazamiento_ida_min`, `desplazamiento_vuelta_min` |
| `reuniones_comunitarias` | 1:1 con el evento: `vinculo_comunitario_id`, `objetivos`, `orden_del_dia`, `notas`, `acuerdos`, `acta`, cierre (quién y cuándo), cancelación |
| `reunion_contacto_comunitario` | Contactos que asistieron a una reunión |
| `actividades_comunitarias` | §2.6 |
| `actividad_comunitaria_vinculo` | Con quién se organiza |
| `sesiones_actividad_comunitaria` | §2.6.1: `evento_agenda_id`, estado, `asistentes_hombres`, `asistentes_mujeres`, `asistentes_otros` |

Lo que entiende cualquier evento (categoría, estado, modalidad, desplazamiento) va en `eventos_agenda`, porque Agenda lo necesita para bloquear y pintar. Lo que es solo comunitario va en tablas del módulo.

---

## 10. Impacto en otros documentos

- **`modulo-agenda.md` §2.10:** categoría, estado y modalidad del evento; desplazamiento y bloqueo de la franja ampliada por convocado; horas de agenda dinamizadora en el calendario.
- **`modulo-tipo-centro.md` §2.1, §4, §9 y §10:** nueva propiedad *intervención comunitaria*, sobrescribible. Su personalización la hace el **supervisor del centro**.
- **`modulo-centros.md`:** se aclara que `Actividad` (con inscripción) y la actividad comunitaria son cosas distintas; configuración del desplazamiento por defecto.
- **`modulo-citas.md` §2.6:** la agenda dinamizadora es un caso más de evento, sin compromiso con el ciudadano, con varios profesionales y sin ciudadanos referenciados.
- **Analítica:** indicadores de §7.

---

## 11. Decisiones tomadas

| Tema | Decisión |
|---|---|
| Uso por centro | Opcional. El tipo da el valor por defecto (activo en CIAM); el supervisor del centro lo cambia en la configuración del centro |
| Directorio | Común a todos los centros, con un vínculo por centro. Lo editan todos los profesionales del centro, también `consulta_basica` |
| Contactos | Al menos uno por espacio o entidad, uno de referencia; son del directorio |
| Reuniones | `EventoAgenda` de la categoría `dinamizadora`, enlazados al espacio o la entidad |
| Reuniones periódicas | No en la v1 |
| Quién organiza | El supervisor del centro crea reuniones y actividades y convoca a uno o varios profesionales |
| Quién cierra | El supervisor o cualquiera de los profesionales convocados |
| Varios profesionales | Una reunión o sesión ocupa a la vez la agenda de todos sus convocados (a diferencia de la cita) |
| Lugar | En el centro, externa o en línea; desplazamiento solo en las externas, 30 + 30 min por defecto (y 60 como máximo por trayecto), y bloquea agenda |
| Actividades | Entidad propia; de sensibilización o de formación a profesionales; sus sesiones ocupan agenda como dinamizadora |
| Asistentes | Recuento por sesión: hombres, mujeres y otro / no consta; total calculado; sin identificar a nadie |
| Visibilidad | Todo el centro lo ve, también `consulta_basica`. Otros centros, solo el directorio. La supervisión de UO superior, todo lo de sus centros |
| Datos de ciudadanos | Ninguno en el módulo; la coordinación sobre un caso va a la Historia Social |

## 12. Fuera de la v1

- Reuniones periódicas (series).
- Avisos por reuniones o sesiones sin cerrar.
- Cuadros de mando: fuera de VIDA. La exportación de conjuntos comunitarios forma parte de 1.0, por el servicio común.
- Adjuntar documentos a las reuniones (orden del día, acta firmada, materiales): con la custodia de documentos (`Modules\Documentos`).
