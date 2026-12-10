# Encuestas de satisfacción — Diseño funcional

**Módulos afectados:** `Encuestas` (nuevo), `Centro` (tipo de centro: indicador de encuestas), `Prestaciones` y `Actividades` (contexto opcional de la respuesta), `Analitica` (indicadores y exportación), `Usuarios` (permisos).
**Estado:** borrador v0 para discusión. Sin implementar.
**Última revisión:** diciembre 2026

**Documentos relacionados:**
- Fuente del análisis previo: `MemoriaActividades2024.pdf` (§0).
- Tipo de centro: `docs/modulo-tipo-centro.md` (nuevo atributo, §9).
- Instrucciones de implementación y tests: pendientes, cuando se cierre este diseño.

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
- Pregunta abierta para comentarios.

### 0.4 Consecuencias

- La premisa del módulo (una sola encuesta para todos) es correcta y necesaria: hoy no se puede hablar de "la satisfacción de los servicios sociales del Ayuntamiento" con datos.
- Adoptarla **rompe las series históricas** de cada servicio. Hay que asumirlo y decirlo.
- Varios indicadores forman parte de **Cartas de Servicios certificadas** (SAD, Teleasistencia, Centros de Día, Centros de Mayores, CAF, Educación Social) y de **cláusulas de contratos** con entidades. Cambiar el instrumento obliga a revisar esos indicadores. Es una decisión de la dirección, no del módulo (§12).
- Hay públicos que no pueden responder un cuestionario estándar (infancia, discapacidad intelectual). Ver §12.

---

## Nota de diseño

Tres ideas vertebran el módulo:

- **Una encuesta, la misma para todos.** Se diseña una vez, con ámbito global. Ningún centro la modifica. Así todos miden lo mismo y de la misma manera.
- **Anónima de verdad.** La respuesta no se vincula a ninguna persona, ni directa ni indirectamente. Se diseña para que no se pueda reconstruir quién respondió, ni siquiera cruzando datos de la aplicación.
- **Tres maneras de responder, el mismo dato.** Autorrelleno, papel grabado por un profesional o entrevista. El canal queda registrado en cada respuesta, para poder analizar si influye en el resultado.

---

## 1. Reglas de negocio

**RN-01 — Encuesta única y global.** Hay una sola encuesta de satisfacción vigente en toda la aplicación. La diseña el administrador del sistema en Filament. Ningún centro, tipo de centro ni servicio puede añadir, quitar ni cambiar preguntas.

**RN-02 — Versiones.** La encuesta tiene versiones. Una versión publicada no se modifica nunca: cualquier cambio crea una versión nueva. Solo puede haber una versión vigente a la vez. Cada respuesta guarda la versión con la que se respondió.

**RN-03 — Preguntas con código estable.** Cada pregunta tiene un código interno (p. ej. `global`, `trato`, `claridad`) que se mantiene entre versiones si la pregunta mide lo mismo. Los indicadores se calculan por código, no por versión, para que la serie no se rompa cuando cambia la redacción.

**RN-04 — Activación por tipo de centro.** El tipo de centro indica si sus centros pasan encuestas (indicador *realiza encuestas de satisfacción*, por defecto **no**). Política de herencia: **solo tipo** (`modulo-tipo-centro.md` RN-04). En el futuro, lo mismo para los servicios.

**RN-05 — Sin datos personales.** La respuesta no guarda ningún dato de la persona: ni identificador, ni nombre, ni edad, ni sexo, ni distrito, ni historia social. Tampoco se guarda nada que permita enlazarla con una persona: ni el profesional que la grabó, ni la hora exacta, ni una cita o un apunte.

**RN-06 — Contexto opcional.** La respuesta puede indicar qué prestación ha recibido la persona o en qué actividad ha participado, siempre del catálogo del centro. Es opcional.

**RN-07 — Canal registrado.** Cada respuesta indica su canal: autorrelleno, papel o entrevista.

**RN-08 — Quién responde.** Cada respuesta indica si responde la persona atendida o un familiar o persona cuidadora. No se pide más.

**RN-09 — Nunca hay respuestas obligatorias.** Toda pregunta admite "No sabe / No contesta". Una encuesta se puede grabar aunque tenga preguntas sin responder.

**RN-10 — Umbral mínimo.** Ningún resultado se muestra si se calcula sobre menos de N respuestas (N configurable, por defecto 5). Vale para cualquier combinación de filtros: centro, periodo, prestación, actividad, canal.

**RN-11 — Las respuestas no se modifican.** Una respuesta grabada no se edita. Si se grabó por error, el supervisor del centro la anula indicando el motivo. La anulación queda auditada; la respuesta deja de contar.

---

## 2. Canales de respuesta

### 2.1 Autorrelleno

La persona responde por su cuenta, sin intermediarios.

- **Con el portal del ciudadano** (cuando exista): la encuesta se ofrece en el portal. El portal sabe quién es la persona, pero la respuesta se guarda sin ese vínculo (RN-05). Lo único que se guarda aparte es que esa persona ya ha respondido en ese periodo, para no volver a ofrecérsela.
- **Antes del portal (propuesta):** la hoja impresa (§2.2) lleva un código QR. Si la persona prefiere, lo lee con el móvil y responde en un formulario público sin identificarse. El código es de un solo uso. Ver §12.

### 2.2 Papel

1. El profesional imprime la encuesta desde la ficha del centro. Cada hoja lleva un **folio** único: un código que no está vinculado a ninguna persona.
2. La persona la rellena a mano, sola. Lo ideal es que la deposite en un buzón.
3. Un profesional graba las respuestas en VIDA, introduciendo el folio. Se usa el folio una sola vez.

El folio sirve para tres cosas: impedir que la misma hoja se grabe dos veces, saber cuántas hojas se entregaron y cuántas volvieron (tasa de respuesta), y dificultar que se graben encuestas que nadie ha rellenado.

### 2.3 Entrevista

El profesional lee las preguntas y teclea las respuestas que da la persona.

- La pantalla muestra un recordatorio breve: leer la pregunta y las opciones tal como están escritas y no interpretar.
- Se recomienda que la haga un profesional distinto del que atiende habitualmente a la persona (recomendación del protocolo del centro, no regla del sistema).
- Es el canal con más riesgo de que la persona responda lo que cree que el profesional quiere oír. Por eso el canal se registra (RN-07) y los resultados se pueden ver por canal.

### 2.4 Confianza en el profesional

Papel y entrevista suponen confiar en el profesional. Se asume, como en el resto de VIDA (modelo de responsabilidad profesional). La auditoría registra cuántas encuestas graba cada profesional cada día (§6), sin enlazarlo con las respuestas, para que el supervisor pueda detectar anomalías.

---

## 3. Contenido de la encuesta

### 3.1 Tipos de pregunta

| Tipo | Uso |
|---|---|
| Escala 0 a 10 | Preguntas de satisfacción. Tipo por defecto |
| Opción única | Respuestas cerradas (p. ej. "¿Recomendaría el servicio?": sí / no / no lo sé) |
| Sí / No | |
| Texto libre | Comentarios. Longitud limitada (500 caracteres) |

Todas incluyen "No sabe / No contesta" (RN-09).

**Escala:** 0 a 10 para todas las preguntas de valoración. Es la más usada en la Memoria, la que usan las encuestas municipales generales y la que permite calcular a la vez la media y el porcentaje de satisfechos.

### 3.2 Propuesta de cuestionario v1

Pensada para responder en menos de tres minutos. Lenguaje sencillo.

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
| `comentarios` | ¿Quiere decirnos algo más? | Texto libre |

Además, sin ser preguntas de la encuesta, la respuesta registra canal, quién responde y, opcionalmente, la prestación o actividad (RN-06 a RN-08).

### 3.3 Diseño en Filament

El administrador del sistema:

- Crea y edita versiones en borrador: preguntas, tipo, código, orden, texto de ayuda.
- Previsualiza la encuesta como pantalla de grabación y como hoja impresa.
- Publica una versión. La anterior pasa a retirada en el mismo momento.
- No puede borrar una versión que tenga respuestas.

---

## 4. Contexto: prestación o actividad

- Al grabar, se puede elegir una prestación del catálogo del centro o una actividad del centro. Solo una de las dos, o ninguna.
- En papel, la hoja puede imprimirse ya con la prestación o la actividad indicada (el profesional la elige al imprimir), o en blanco.
- Una actividad pequeña puede identificar a quien responde. Por eso el umbral de RN-10 se aplica también a los filtros por prestación y actividad.

---

## 5. Anonimato

### 5.1 Qué se guarda en cada respuesta

| Dato | Se guarda |
|---|---|
| Versión de la encuesta | Sí |
| Centro | Sí |
| Canal | Sí |
| Quién responde (persona atendida / familiar) | Sí |
| Prestación o actividad | Opcional |
| Periodo | **Solo año y mes** |
| Folio | Solo como "usado" en la tabla de folios; la respuesta no apunta al folio |
| Respuestas | Sí |
| Persona, cita, apunte, historia | **Nunca** |
| Profesional que grabó | **Nunca en la respuesta** (ver §6) |
| Fecha y hora exactas | **Nunca** |

Guardar solo año y mes impide cruzar la respuesta con la agenda ("quien grabó a las 10:42 en el CIAM es quien tenía cita a las 10:30").

### 5.2 Comentarios libres

El texto libre puede contener datos personales (nombres de profesionales, de familiares, circunstancias). Medidas:

- Aviso en pantalla y en la hoja: "No escriba su nombre ni datos personales".
- Los comentarios no salen nunca en la exportación analítica sin pasar por el anonimizador.
- Quién puede leerlos dentro de VIDA: ver §12.

### 5.3 Portal del ciudadano

Para evitar que alguien responda varias veces, el portal guardará en una tabla aparte "persona X ha respondido en el periodo Y", sin enlace con la respuesta. Se diseñará con el portal.

---

## 6. Auditoría

- Se audita la impresión de hojas (quién, cuántas, cuándo).
- Se audita la grabación como **recuento**: "el profesional X grabó N encuestas en el centro C el día D". No se guarda qué respuestas fueron.
- Se audita la anulación de respuestas (quién, motivo).
- Se audita la publicación de versiones.

---

## 7. Resultados e indicadores

### 7.1 Indicadores

Por cada pregunta de escala:

- **Media** (0 a 10).
- **% de personas satisfechas:** puntuación de 7 o más.
- **% de personas muy satisfechas:** puntuación de 9 o 10.
- **Número de respuestas** válidas y de "No sabe / No contesta".

Más:

- **% que recomendaría** el centro.
- **Tasa de respuesta en papel:** folios grabados respecto a folios impresos.

El indicador principal, el que va a la Memoria, es la **media de `global`**, acompañada del número de respuestas.

### 7.2 Pantalla de resultados

En la ficha del centro, pestaña **Satisfacción**:

- Indicadores del periodo elegido, con comparación con el periodo anterior.
- Filtros: periodo, prestación, actividad, canal, quién responde.
- Comparación con la media de los centros del mismo tipo y con la media global.
- Si un filtro deja menos de N respuestas, se muestra "Datos insuficientes" (RN-10).

Las UO superiores ven los resultados de todos sus centros descendientes, agregados y por centro.

### 7.3 Exportación

Las respuestas salen al módulo de analítica (BigQuery y Power BI) como el resto de datos: anonimizadas y con el umbral mínimo aplicado.

---

## 8. Permisos

| Acción | adm_sistema | Supervisión / dirección del centro | Intervención | consulta_basica |
|---|---|---|---|---|
| Diseñar y publicar versiones | Sí | No | No | No |
| Imprimir hojas | Sí | Sí | Sí | Sí |
| Grabar respuestas (papel o entrevista) | Sí | Sí | Sí | Sí |
| Anular una respuesta | Sí | Sí, su centro | No | No |
| Ver resultados del centro | Sí | Sí | Ver §12 | No |
| Ver resultados de varios centros | Sí | UO superior: sus descendientes | No | No |
| Leer comentarios libres | Ver §12 | Ver §12 | No | No |

Nadie, ni siquiera adm_sistema, ve una respuesta individual en la interfaz: solo resultados agregados. Las restricciones se aplican en el servidor.

Solo se pueden imprimir y grabar encuestas en centros cuyo tipo tiene activado el indicador (RN-04).

---

## 9. Configuración

| Dónde | Qué | Por defecto |
|---|---|---|
| Global (Filament) | Encuesta y sus versiones | — |
| Global | Umbral mínimo de respuestas (N) | 5 |
| Global | Longitud máxima del texto libre | 500 caracteres |
| Tipo de centro | Realiza encuestas de satisfacción | No |

---

## 10. Impacto en otros documentos

- **`modulo-tipo-centro.md` §2.1, §4 y §10:** nuevo atributo *realiza encuestas de satisfacción*, política solo tipo.
- **Analítica:** nuevas tablas de respuestas y folios en la exportación; indicador de satisfacción en el bloque de memorias.
- **Portal del ciudadano (futuro):** canal de autorrelleno y control de respuesta única por periodo.

---

## 11. Decisiones tomadas

| Tema | Decisión |
|---|---|
| Ámbito | Encuesta única y global, igual para todos |
| Diseño | adm_sistema, en Filament |
| Activación | Indicador en el tipo de centro (y en el futuro, en el servicio) |
| Canales | Autorrelleno (portal), papel grabado por profesional, entrevista |
| Datos personales | Ninguno. La respuesta no se asocia a ninguna persona |
| Contexto | Opcional: prestación recibida o actividad |

## 12. Decisiones pendientes

1. **Cartas de Servicios y contratos.** Qué hacer con los indicadores de satisfacción de las cartas certificadas y de los contratos con entidades: sustituirlos por los de VIDA, mantener temporalmente ambas encuestas o anotar la ruptura de serie. Decisión de la dirección.
2. **Encuestas externas.** Si VIDA convive con las encuestas telefónicas de la empresa externa de Mayores o las sustituye. Si conviven, si sus resultados se graban en VIDA (el canal sería "telefónica externa").
3. **Públicos que necesitan otro formato.** Niñas y niños y personas con discapacidad intelectual hoy responden cuestionarios adaptados (caras, escala 1 a 5, Bien/Normal/Mal). Opciones: (a) una versión en lectura fácil de la misma encuesta, con las mismas preguntas y la misma escala; (b) un segundo instrumento, también global, cuyos resultados no se mezclan con los del principal; (c) dejarlos fuera de la v1.
4. **Escala:** confirmar 0 a 10.
5. **Cuestionario v1:** validar con los servicios las preguntas de §3.2, sobre todo `espera` y `utilidad`, que no aplican igual en todos los centros.
6. **Continua o por campañas.** Recoger encuestas todo el año y agregar por periodo, o abrir campañas (p. ej. un mes al año, como hacen hoy muchos servicios). Propuesta: continua, con campañas opcionales más adelante.
7. **QR antes del portal.** Si la hoja impresa permite responder en el móvil con un formulario público anónimo. Ventaja: más respuestas sin intermediarios. Coste: primer punto de entrada público a VIDA, con sus requisitos de seguridad.
8. **Comentarios libres.** Quién los lee dentro de VIDA (dirección del centro, solo adm_sistema, nadie hasta pasar por el anonimizador) y si se muestran con el mes o sin fecha.
9. **Intervención y resultados.** Si los profesionales de intervención ven los resultados de su centro.
10. **Sugerir la encuesta en momentos clave** (cierre de un plan, fin de una actividad), cuando existan las tareas guiadas.
