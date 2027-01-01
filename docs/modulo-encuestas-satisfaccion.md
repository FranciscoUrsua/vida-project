# Encuestas de satisfacción — Diseño funcional

**Módulos afectados:** `Encuestas` (nuevo), `Centro` (tipo de centro: opción de encuestas), `Prestaciones` y `Actividades` (contexto opcional de la respuesta), analítica (exportación pendiente), `Usuarios` (permisos).
**Estado:** implementado el 2026-12-11 (recogida en papel o entrevista, sin exportación analítica). DS-2026-12-10-01 y DS-2026-12-11-01; exportación al datalake pendiente en BACKLOG.
**Última revisión:** 10 de diciembre de 2026

**Documentos relacionados:**
- Fuente del análisis previo: `MemoriaActividades2024.pdf` (§0).
- Instrucciones de implementación: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md`.
- Tests funcionales: `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md` (identificadores históricos TF-ENC; en la implementación TF-ESA-01 a TF-ESA-32, con el grupo G de exportación pendiente).
- Modifica: `docs/modulo-tipo-centro.md` (§10).

---

## 0. Punto de partida: qué mide hoy cada servicio

Se ha revisado la Memoria de Actividades 2024 para comprobar si las encuestas de satisfacción de los centros y servicios son iguales o parecidas. **No lo son.** Casi todos los servicios miden la satisfacción, pero cada uno a su manera, y los resultados no se pueden comparar ni sumar.

### 0.1 Escalas distintas

| Servicio (Memoria 2024) | Cómo se expresa el resultado |
|---|---|
| Samur Social, alojamiento | 8,1 **sobre 9** |
| SAD (Mayores) | 8,41 sobre 10 |
| Centros de Día de Mayores | "Muy alto (93,9 %)", porcentaje de valoraciones positivas |
| Educación Social (Familia) | 9,3 sobre 10 |
| CAF | % de familias "muy o bastante satisfechas" (88,9 %) |
| Centros de Día Infantiles | Niñas y niños, escala **1 a 5**; familias, escala **0 a 10** |
| Escuelas infantiles | % de valoraciones por encima de 8 |
| Absentismo | % que puntúa 9 o 10 |
| Centro de Día Navas de Tolosa (Discapacidad) | Escala 1 a 10, % de 9 y de 10 |
| Centro Ocupacional Villaverde (Discapacidad) | Usuarios: Bien / Normal / Mal / NS-NC. Familias: escala 1 a 5 |
| Oficina de Discapacidad Intelectual | % que recomendaría el servicio; % con opinión buena o muy buena |
| Espacios de Igualdad (atención individual) | 4,94 sobre 5 |
| Varios programas | "100 %", "muy alto", o escala 0 a 5 |

### 0.2 Otras diferencias

- **Quién responde:** la persona atendida, la familia o ambas, con cuestionarios distintos.
- **Cómo se pasa:** online desde la Subdirección de Familia e Infancia (12 servicios desde 2021), por teléfono a través de una empresa externa en Mayores (más de 8.000 encuestas en 2024), en papel en muchos centros, o por la entidad que gestiona el contrato.
- **Cuándo:** anual en la mayoría; cada dos años en algún centro; sin datos de 2024 cuando cambia el contrato.
- **Qué se pregunta:** desde una sola pregunta global hasta siete bloques (instalaciones, acceso, profesionales, dirección, proceso, satisfacción global…).

### 0.3 Lo que sí se repite

Las dimensiones que más aparecen son muy parecidas en todos los servicios, y sirven de base para el cuestionario común (§3):

- Satisfacción global con el servicio.
- Trato recibido de los profesionales.
- Información clara y lenguaje comprensible.
- Sentirse escuchado y que se tenga en cuenta su opinión.
- Instalaciones y accesibilidad.
- Utilidad: si la atención ha mejorado su situación.
- Recomendación del servicio a otras personas.

### 0.4 Hipótesis y enfoque

**Hipótesis de trabajo:** las diferencias no responden a requisitos distintos de cada servicio, sino a que cada unidad ha implantado sus encuestas como le ha parecido mejor. Lo apoya que las dimensiones de fondo coincidan (§0.3) aunque cambien la escala y la forma de expresar el resultado.

Si la hipótesis es cierta, una herramienta común integrada en el flujo de trabajo tiene ventajas claras sobre encuestas que "van por fuera": no hay que montar nada, el contexto (centro, prestación, actividad) ya está en VIDA, y los resultados llegan solos a la analítica y se pueden comparar.

Por eso el módulo **se ofrece, no se impone**:

- Usarlo es opcional. Lo decide una opción del tipo de centro (RN-04).
- Si conviene "forzar" su uso en un conjunto de centros es decisión de la dirección de cada UO superior o del Área, no del módulo.
- Adoptarlo rompe la serie histórica de cada servicio que lo active. Hay que asumirlo y decirlo.

---

## Nota de diseño

Cinco ideas vertebran el módulo:

- **Una encuesta, la misma para todos.** Se diseña una vez, con ámbito global. Ningún centro la modifica. Así todos los que la usan miden lo mismo y de la misma manera.
- **Opcional.** Cada tipo de centro decide si la usa. El valor está en que sea mejor que la alternativa, no en que sea obligatoria.
- **Anónima de verdad.** La respuesta no se vincula a ninguna persona, ni directa ni indirectamente. Se diseña para que no se pueda reconstruir quién respondió, ni siquiera cruzando datos de la aplicación.
- **Solo respuestas cerradas.** Todo lo que se recoge se puede medir. No hay comentarios libres.
- **VIDA recoge; la analítica analiza.** VIDA no fija cuándo ni a quién se pasa la encuesta (lo decide el protocolo de cada centro) ni calcula indicadores de satisfacción: graba respuestas y prevé su exportación. El análisis se hará fuera de VIDA en la capa analítica; no se ha implementado todavía la exportación (DS-2026-12-10-01 D1). Lo único que VIDA muestra es la gestión de la recogida (§7.2).

---

## 1. Reglas de negocio

**RN-01 — Encuesta única y global.** Hay una sola encuesta de satisfacción vigente en toda la aplicación. La diseña el administrador del sistema en Filament. Ningún centro, tipo de centro ni servicio puede añadir, quitar ni cambiar preguntas.

**RN-02 — Versiones.** La encuesta tiene versiones. Una versión publicada no se modifica nunca: cualquier cambio crea una versión nueva. Solo puede haber una versión vigente a la vez. Cada respuesta guarda la versión con la que se respondió.

**RN-03 — Preguntas con código estable.** Cada pregunta tiene un código interno (p. ej. `global`, `trato`, `claridad`) que se mantiene entre versiones si la pregunta mide lo mismo. Así la analítica puede seguir la serie aunque cambie la redacción.

**RN-04 — Uso opcional, decidido en el tipo de centro.** El tipo de centro tiene una opción simple, *usa las encuestas de satisfacción de VIDA* (sí / no, por defecto **no**). Política de herencia: **solo tipo** (`modulo-tipo-centro.md` RN-04). En el futuro, lo mismo para los servicios. El sistema no obliga a ningún tipo a activarla.

**RN-05 — Sin datos personales.** La respuesta no guarda ningún dato de la persona: ni identificador, ni nombre, ni edad, ni sexo, ni distrito, ni historia social. Tampoco se guarda nada que permita enlazarla con una persona: ni el profesional que la grabó, ni la hora exacta, ni una cita o un apunte, ni un identificador correlativo que delate el orden de grabación.

**RN-06 — Contexto opcional.** La respuesta puede indicar qué prestación ha recibido la persona o en qué actividad ha participado, siempre del catálogo del centro. Es opcional.

**RN-07 — Canal registrado.** Cada respuesta indica su canal: autorrelleno, papel o entrevista.

**RN-08 — Quién responde.** Cada respuesta indica si responde la persona atendida o un familiar o persona cuidadora. No se pide más.

**RN-09 — Solo preguntas cerradas.** La encuesta no admite texto libre.

**RN-10 — Nunca hay respuestas obligatorias.** Toda pregunta admite "No sabe / No contesta". Una encuesta se puede grabar aunque tenga preguntas sin responder; al grabar, cada pregunta debe llevar un valor o NS/NC explícito. Una casilla en blanco en papel se graba como NS/NC; no se convierte automáticamente una pregunta sin marcar en pantalla. El servidor y la pantalla rechazan una grabación incompleta e identifican las preguntas que faltan (DS-2026-12-11-01).

**RN-11 — Operativa libre.** VIDA no programa campañas, no fija periodicidad ni sugiere a quién pasar la encuesta. Cuándo y a quién se pasa lo decide el protocolo de cada centro, fuera de VIDA.

**RN-12 — Confirmar antes de guardar; después, nada cambia.** Antes de guardar, la pantalla muestra un resumen de lo grabado para que el profesional lo compare con la hoja y lo confirme. Una respuesta guardada no se edita ni se anula: como nadie puede ver respuestas individuales (RN-05), no hay forma de localizar una para corregirla. Lo que sí se anula es un **folio** (hoja perdida o estropeada).

**RN-13 — Conviven con otras encuestas.** Las encuestas de VIDA no sustituyen a las que se hacen por contrato o fuera de VIDA (p. ej. las de las empresas de SAD y Teleasistencia en Mayores). VIDA no las graba ni las importa.

---

## 2. Canales de respuesta

### 2.1 Autorrelleno

Solo cuando exista el portal del ciudadano. La encuesta se ofrece en el portal y la persona responde por su cuenta. El portal sabe quién es la persona, pero la respuesta se guarda sin ese vínculo (RN-05). Se diseñará con el portal. En la v1 el canal existe en el modelo de datos, pero no tiene pantalla.

### 2.2 Papel

1. El profesional imprime la encuesta desde VIDA. Cada hoja lleva un **folio** único: un código aleatorio que no está vinculado a ninguna persona.
2. La persona la rellena a mano, sola. Lo ideal es que la deposite en un buzón.
3. Un profesional graba las respuestas en VIDA, introduciendo el folio. Se usa el folio una sola vez.

La hoja se rellena siempre a mano: no lleva QR ni enlace para responder en el móvil.

El folio sirve para tres cosas: impedir que la misma hoja se grabe dos veces, saber cuántas hojas se entregaron y cuántas volvieron (tasa de respuesta), y dificultar que se graben encuestas que nadie ha rellenado.

### 2.3 Entrevista

El profesional lee las preguntas y teclea las respuestas que da la persona. No hay folio.

- La pantalla muestra un recordatorio breve: leer la pregunta y las opciones tal como están escritas y no interpretar.
- Se recomienda que la haga un profesional distinto del que atiende habitualmente a la persona (recomendación del protocolo del centro, no regla del sistema).
- Es el canal con más riesgo de que la persona responda lo que cree que el profesional quiere oír. Por eso el canal se registra (RN-07): la analítica puede comparar resultados por canal.

### 2.4 Confianza en el profesional

Papel y entrevista suponen confiar en el profesional. Se asume, como en el resto de VIDA (modelo de responsabilidad profesional). VIDA registra cuántas encuestas graba cada profesional cada día (§6), sin enlazarlo con las respuestas, y el supervisor lo ve en la pantalla de gestión (§7.2) para poder detectar anomalías.

---

## 3. Contenido de la encuesta

### 3.1 Tipos de pregunta

| Tipo | Uso |
|---|---|
| Escala 0 a 10 | Preguntas de satisfacción. Tipo por defecto |
| Opción única | Respuestas cerradas (p. ej. "¿Recomendaría el servicio?": sí / no / no lo sé) |
| Sí / No | |

Todas incluyen "No sabe / No contesta" (RN-10). No hay texto libre (RN-09).

**Escala:** 0 a 10 para todas las preguntas de valoración. Es la más usada en la Memoria, la que usan las encuestas municipales generales y la que permite calcular a la vez la media y el porcentaje de satisfechos.

### 3.2 Cuestionario v1

Se da por bueno tal como está. Se revisará cuando VIDA360 esté desplegado y haya respuestas reales sobre las que trabajar (§12). Pensado para responder en menos de tres minutos, con lenguaje sencillo.

| Código | Pregunta | Tipo |
|---|---|---|
| `global` | En general, ¿cómo de satisfecho o satisfecha está con la atención que ha recibido en este centro? | 0-10 |
| `trato` | ¿Cómo valora el trato que le han dado los profesionales? | 0-10 |
| `claridad` | ¿Le han explicado las cosas de forma clara y fácil de entender? | 0-10 |
| `escucha` | ¿Siente que le han escuchado y han tenido en cuenta su opinión? | 0-10 |
| `utilidad` | ¿La atención recibida le ha ayudado a mejorar su situación? | 0-10 |
| `instalaciones` | ¿Cómo valora las instalaciones del centro (comodidad, limpieza, accesibilidad)? | 0-10 |
| `espera` | ¿Cómo valora el tiempo que ha tenido que esperar para ser atendido o atendida? | 0-10 |
| `recomienda` | ¿Recomendaría este centro a otra persona que lo necesite? | Sí / No / No lo sé |

Además, sin ser preguntas de la encuesta, la respuesta registra canal, quién responde y, opcionalmente, la prestación o actividad (RN-06 a RN-08).

### 3.3 Diseño en Filament

El administrador del sistema:

- Crea una versión en borrador, en blanco o copiando la vigente, y edita sus preguntas: código, tipo, texto, texto de ayuda, opciones y orden.
- Previsualiza la encuesta como hoja impresa.
- Publica una versión. La anterior pasa a retirada en el mismo momento.
- No puede modificar ni borrar una versión publicada o retirada. Un borrador sí se puede borrar.

---

## 4. Contexto: prestación o actividad

- Al grabar, se puede elegir una prestación del catálogo del centro o una actividad del centro. Solo una de las dos, o ninguna.
- En papel, la hoja puede imprimirse ya con la prestación o la actividad indicada (el profesional la elige al imprimir), o en blanco. Al grabar, el profesional elige el contexto que figura en la hoja.
- Una actividad pequeña puede identificar a quien responde. Por eso la exportación protege los contextos con pocas respuestas (§7.1).

---

## 5. Anonimato

### 5.1 Qué se guarda en cada respuesta

| Dato | Se guarda |
|---|---|
| Identificador | Aleatorio, sin orden (no correlativo) |
| Versión de la encuesta | Sí |
| Centro | Sí |
| Canal | Sí |
| Quién responde (persona atendida / familiar) | Sí |
| Prestación o actividad | Opcional |
| Periodo | **Solo año y mes** |
| Folio | Solo se marca como "grabado" en la tabla de folios; la respuesta no apunta al folio |
| Respuestas | Sí |
| Persona, cita, apunte, historia | **Nunca** |
| Profesional que grabó | **Nunca en la respuesta** (ver §6) |
| Fecha y hora exactas | **Nunca** |

Guardar solo año y mes impide cruzar la respuesta con la agenda ("quien grabó a las 10:42 en el CIAM es quien tenía cita a las 10:30").

Al no haber texto libre (RN-09), la respuesta no puede contener datos personales escritos por la persona.

### 5.2 Portal del ciudadano

Para evitar que alguien responda varias veces, el portal guardará en una tabla aparte "persona X ha respondido en el periodo Y", sin enlace con la respuesta. Se diseñará con el portal.

---

## 6. Registro de actividad

- Se registra la impresión de hojas (quién, cuántas, cuándo).
- Se registra la grabación como **recuento**: "el profesional X grabó N encuestas en el centro C el día D". No se guarda qué respuestas fueron.
- Se registra la anulación de folios (quién, motivo).
- Se registra la publicación de versiones.

---

## 7. Datos para la analítica y gestión de la recogida

### 7.1 Exportación

**Contrato aprobado para 1.0, pendiente de implementación** (DS-2026-12-10-01 D1, DS-2027-01-01-01, BACKLOG). VIDA no calcula indicadores. El [diccionario de encuestas](datos-analiticos/encuestas.md) es el contrato: respuestas e ítems por mes, versiones y preguntas, y conteos de folios por cohorte mensual de impresión con estado al corte (distintos de respuestas por mes). Nunca folios individuales, impresiones, grabaciones diarias ni referencias a personas o actuaciones.

**Umbral mínimo (N, por defecto 5).** Si en un centro y mes hay menos de N respuestas con una misma prestación o actividad, ese contexto se exporta vacío; aplicar asimismo las reglas conjuntas de privacidad del contrato. La explotación externa respeta la política de difusión; VIDA no certifica el uso posterior.

Como orientación para la analítica (no lo calcula VIDA), los indicadores naturales son: media de cada pregunta de escala, % de satisfechos (7 o más), % de muy satisfechos (9 o 10), % que recomendaría, número de respuestas y de "No sabe / No contesta", y tasa de respuesta en papel. El indicador principal es la media de `global` con su número de respuestas.

### 7.2 Gestión de la recogida

El supervisor del centro tiene una pantalla de gestión, sin ningún resultado de satisfacción:

- Por mes: hojas impresas, grabadas, pendientes de grabar y anuladas; encuestas grabadas por canal.
- Por mes y profesional: hojas impresas y encuestas grabadas.
- Anulación de folios pendientes, con motivo.

Las UO superiores ven lo mismo de sus centros descendientes, en lectura.

---

## 8. Permisos

| Acción | adm_sistema | Supervisión / dirección del centro | Intervención | consulta_basica | tramitacion |
|---|---|---|---|---|---|
| Diseñar y publicar versiones | Sí | No | No | No | No |
| Activar las encuestas en un tipo de centro | Sí | No | No | No | No |
| Imprimir hojas | No | Sí | Sí | Sí | Sí |
| Grabar respuestas (papel o entrevista) | No | Sí | Sí | Sí | Sí |
| Anular un folio | Sí | Sí, su centro | No | No | No |
| Gestión de la recogida (§7.2) | Sí | Sí, su centro; UO superior, sus descendientes en lectura | No | No | No |

Permisos: `encuestas.grabar` para intervención, consulta básica, tramitación y supervisión; `encuestas.gestionar_recogida` para supervisión y administrador del sistema, con las reglas específicas de centro y ámbito. `adm_sistema` diseña la plantilla, no imprime ni graba (DS-2026-12-10-01 D2 y D3).

Nadie, ni siquiera adm_sistema, ve una respuesta individual en la interfaz. Las restricciones se aplican en el servidor.

Solo se pueden imprimir y grabar encuestas en centros cuyo tipo tiene activada la opción (RN-04), y solo en el centro al que está adscrito el profesional. Desactivarla no borra lo registrado; la supervisión conserva el acceso a la gestión de recogidas anteriores si hay folios o grabaciones.

---

## 9. Configuración

| Dónde | Qué | Por defecto |
|---|---|---|
| Global (Filament) | Encuesta y sus versiones | Versión 1 con el cuestionario de §3.2 |
| Global | Umbral mínimo de respuestas en la exportación (N) | 5 |
| Tipo de centro | Usa las encuestas de satisfacción de VIDA | No |

---

## 10. Impacto en otros documentos

- **`modulo-tipo-centro.md` §2.1, §4 y §10:** nueva opción *usa las encuestas de satisfacción de VIDA*, política solo tipo.
- **Analítica (pendiente):** datos de respuestas, folios y versiones conforme a §7.1.
- **Portal del ciudadano (futuro):** canal de autorrelleno y control de respuesta única por periodo.

---

## 11. Decisiones tomadas

| Tema | Decisión |
|---|---|
| Ámbito | Encuesta única y global, igual para todos los que la usan |
| Diseño | adm_sistema, en Filament |
| Uso | Opcional. Opción simple (sí / no) en el tipo de centro; en el futuro, también en el servicio |
| Obligar a usarla | Decisión de la dirección de cada UO superior o del Área, fuera del sistema |
| Canales | Autorrelleno (solo con el portal), papel grabado por profesional, entrevista |
| Papel | Siempre a mano. Sin QR ni enlace |
| Datos personales | Ninguno. La respuesta no se asocia a ninguna persona |
| Contexto | Opcional: prestación recibida o actividad |
| Escala | 0 a 10 |
| Cuestionario | El de §3.2, provisional hasta revisarlo tras el despliegue |
| Comentarios libres | No. Solo preguntas cerradas, medibles |
| Corrección de errores | Resumen y confirmación antes de guardar; las respuestas guardadas no se anulan |
| Operativa (cuándo, a quién, campañas) | No se define en VIDA. La decide el protocolo de cada centro |
| Análisis e indicadores | En el módulo de analítica, fuera de VIDA |
| Gestión de la recogida | Sí, para el supervisor: recuentos sin resultados |
| Otras encuestas | Conviven. Las de las empresas de SAD y Teleasistencia, por contrato, se mantienen |

## 12. Fuera de la v1

- **Cartas de Servicios y contratos.** Los indicadores de satisfacción de las cartas certificadas y de los contratos con entidades no se tocan. Son complejos y lentos de cambiar. Cada servicio que active las encuestas de VIDA decide cómo convive con lo que ya tiene.
- **Conversor de encuestas antiguas.** Llevar resultados históricos a la encuesta estándar (p. ej. cambiar de escala con una operación matemática) es posible en algunos casos, pero no sencillo. Se estudiará más adelante.
- **Comunicación clara.** La lectura fácil y el lenguaje claro se abordarán después de la v1 y antes de la v2, como trabajo transversal a toda la comunicación con el ciudadano (encuestas, tramitación de ayudas, informes profesionales, planes de intervención…), no como algo propio de este módulo.
- **Infancia y discapacidad intelectual.** Hoy responden cuestionarios adaptados (caras, escala 1 a 5, Bien/Normal/Mal). Esperan al trabajo de comunicación clara. Entonces se decidirá entre una versión en lectura fácil de la misma encuesta o un segundo instrumento global cuyos resultados no se mezclen con los del principal.
- **Comentarios libres.** Antes de plantearlos habría que verificar con los departamentos quién los usa hoy y si sirven para tomar decisiones. Son de una naturaleza distinta a las respuestas cerradas: no se pueden medir y su lectura es necesariamente subjetiva.
- **Revisión del cuestionario.** Cuando VIDA360 esté desplegado, con respuestas reales, se revisan las preguntas y sus escalas (en especial `espera` y `utilidad`, que no aplican igual en todos los centros).
