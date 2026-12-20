# Planes, fichas y escalas configurables (evolución 1)

**Estado:** implementado el 13 de diciembre de 2026, con las precisiones aprobadas en DS-2026-12-13-02. Las especificaciones de Intervención y Escalas incorporan estas reglas; se conserva este documento como diseño de la evolución.
**Origen:** análisis de los documentos del CIAM (`docs/analisis-documentos-ciam-2026-12.md`, puntos B1, B6 y B11) y plan de la demo del 21 de diciembre (`docs/plan-demo-ciam-2026-12-21.md`, alcance «imprescindible» y «muy recomendable»).
**Nota sobre el contexto:** los documentos de análisis y plan de demo citados en el origen no estaban en el repositorio al realizar la instrucción; el responsable autorizó seguir sin ellos (DS-2026-12-13-03, 4). No son una dependencia normativa de esta especificación.
**Instrucciones:** `docs/instrucciones-cli/2026-12-planes-fichas-escalas-implementacion.md`. **Tests:** `docs/instrucciones-cli/2026-12-planes-fichas-escalas-tests.md`.

---

## 1. Principio

El CIAM es el primer caso que pide estas mejoras, pero **ninguna es del CIAM**. Todo plan de intervención tiene la misma estructura: diagnóstico apoyado en valoraciones y escalas, objetivos con indicadores, actuaciones, seguimiento con una periodicidad y un documento que se firma. Lo que cambia de un plan a otro (qué valoraciones y escalas lo sustentan, qué objetivos e indicadores ofrece, cada cuánto se revisa, cómo se titula y qué se imprime) es **configuración del tipo de plan en Filament**.

Por tanto:

- No hay código que pregunte por un tipo de centro, un tipo de plan, una ficha o una escala concretos (ni por slug, ni por código, ni por nombre).
- Cada mejora tiene que tener sentido para un centro de mayores, un CSS o un centro de jóvenes tanto como para un CIAM. Los ejemplos de este documento mezclan casos a propósito.
- Lo que hoy funciona sigue funcionando igual si no se configura nada nuevo.

---

## 2. Alcance

| # | Mejora | Qué resuelve |
|---|---|---|
| 1 | **Documento del plan configurable por tipo de plan** | Título, rótulo del diagnóstico y qué se imprime de las valoraciones y escalas. Evita que el documento que firma la persona contenga su valoración íntegra |
| 2 | **Valores por defecto del tipo de plan** | Periodicidad de seguimiento por defecto (hoy fija en «trimestral») |
| 3 | **Instrumentos de valoración del tipo de plan** | Qué fichas y escalas sustentan ese plan, para que el profesional las vea y las tenga a mano en el diagnóstico y en el seguimiento |
| 4 | **Campo de selección múltiple en las fichas** | Preguntas con varias respuestas (tipologías, síntomas, demandas, apoyos) sin una casilla sí/no por opción |
| 5 | **Interpretación por sección en las escalas** | Escalas cuyas secciones funcionan como subescalas, con rangos propios en puntos o en porcentaje, y tono de cada rango |

### Fuera de alcance (después de la demo)

Lógica condicional en fichas (BACKLOG), encabezados de sección en fichas, objetivos agrupados por bloque y con plazo, respuestas de escala que no puntúan y secciones opcionales, fuentes genéricas de las plantillas de informe, subida del plan firmado para tipos distintos del principal, restricción de escalas por tipo de centro.

---

## 3. Documento del plan configurable

### 3.1 Qué se configura en el tipo de plan

| Campo | Valores | Por defecto |
|---|---|---|
| **Título del documento** | Texto (máx. 120) | «Plan de intervención social» |
| **Rótulo del diagnóstico** | Texto (máx. 60) | «Diagnóstico social» |
| **Valoraciones en el documento** | `completo` (todos los campos con valor) · `referencia` (solo nombre de la ficha y fecha) · `ninguno` | `referencia` para todos, incluidos los existentes al introducir la configuración (DS-2026-12-13-02) |
| **Escalas en el documento** | `no` · `resultado` (nombre, fecha, puntuación total y por sección con su interpretación; nunca las respuestas a los ítems) | `no` |

Ejemplos: un PISO de mayores puede configurarse expresamente para imprimir su valoración completa; un plan de un centro de jóvenes puede mostrar solo la referencia a sus valoraciones; un PIA puede imprimir la referencia a la valoración y el resultado de la escala de empoderamiento.

### 3.2 Reglas

- **RN-PFE-01.** Las notas de una ficha **nunca** se imprimen en el documento del plan, con independencia de la configuración (D1).
- **RN-PFE-02.** «Valoraciones en el documento» solo decide qué se imprime. Una ficha sigue formando parte del diagnóstico y sigue proponiendo sus objetivos específicos aunque no se imprima. Diagnóstico e impresión quedan desacoplados.
- **RN-PFE-03.** El pie del documento usa el título configurado cuando el estilo institucional no define uno propio.
- **RN-PFE-04.** Cambiar la configuración del tipo afecta a los documentos que se generen después; los ya firmados y escaneados no cambian.

---

## 4. Valores por defecto del tipo de plan

| Campo | Valores | Por defecto |
|---|---|---|
| **Periodicidad de seguimiento por defecto** | Los valores del enum de periodicidad | `trimestral` (comportamiento actual) |

- **RN-PFE-05.** Al crear un plan, la periodicidad se propone con el valor del tipo; el profesional puede cambiarla en ese plan como hoy.

---

## 5. Instrumentos de valoración del tipo de plan

### 5.1 Qué se configura

En el tipo de plan, dos listas ordenadas:

- **Valoraciones recomendadas:** tipos de ficha de uso *valoración*.
- **Escalas recomendadas:** tipos de escala activos.

Ejemplos: un PISO de mayores recomienda la valoración de autonomía, Barthel y Lawton; un plan de familia, la valoración de la unidad de convivencia; un proceso de empoderamiento, la escala de empoderamiento.

### 5.2 Qué ve el profesional

En la pantalla del plan, en el diagnóstico, un bloque **«Instrumentos recomendados para este plan»**:

- Por cada **valoración recomendada**: si la persona tiene alguna ficha de ese tipo en su Historia Social, la fecha de la última y la acción «Incluir en el diagnóstico» (si no está ya incluida); si no tiene, la acción «Registrar» que abre la herramienta de valoración con ese tipo preseleccionado.
- Por cada **escala recomendada**: el último pase (fecha, puntuación total, puntuación e interpretación por sección si las hay) y la acción «Aplicar» que abre la herramienta de escala con esa escala preseleccionada. Si hay más de un pase, el anterior al último también, para ver la evolución (pre y post).

En el **seguimiento** del plan se muestra el mismo bloque de escalas recomendadas con la fecha del último pase, para facilitar repetirla.

### 5.3 Reglas

- **RN-PFE-06.** Los instrumentos son **recomendaciones**: no bloquean crear, firmar ni seguir un plan, y no generan requisitos de acción (D3). Si un centro necesita exigir algo, para eso está el motor de requisitos.
- **RN-PFE-07.** El bloque solo muestra lo que el usuario puede ver de esa Historia Social, con los mismos permisos que la Historia Social.
- **RN-PFE-08.** Las escalas no se guardan en el plan: el bloque muestra siempre los pases vigentes en el momento. El documento del plan, si incluye escalas (`resultado`), imprime el último pase de cada escala recomendada en la fecha de generación.
- **RN-PFE-09.** Un tipo de ficha o de escala desactivado deja de mostrarse en el bloque, pero no se borra de la configuración.

---

## 6. Campo de selección múltiple en las fichas

### 6.1 Definición

Nuevo tipo de campo **«Selección múltiple»** en el constructor de fichas, válido para cualquier uso de ficha (valoración, persona, parámetros de solicitud de prestación):

- **Origen de las opciones:** lista propia (valor y etiqueta) o catálogo (como el campo catálogo actual, admitiendo varios valores).
- **Opción «Otros»** (opcional): añade al final la opción «Otros» con un texto «Especifique».
- **Mínimo y máximo de opciones** (opcionales).
- **Obligatorio:** al menos una opción.

### 6.2 Reglas

- **RN-PFE-10.** El valor se guarda como `{"seleccion": ["valor1", "valor2"], "otro": "texto" | null}`. `otro` solo puede tener texto si «Otros» está marcado, y es obligatorio en ese caso (D5).
- **RN-PFE-11.** Las opciones se muestran como casillas si son 12 o menos y como selector múltiple con búsqueda si son más.
- **RN-PFE-12.** En la visualización (ficha, timeline, documento del plan, solicitud), las etiquetas se muestran separadas por comas, con «Otros: texto» al final.
- **RN-PFE-13.** El valor guardado conserva los valores, no las etiquetas; con `schema_snapshot` la ficha se sigue leyendo bien si la lista cambia después.

---

## 7. Interpretación por sección en las escalas

### 7.1 Definición

En el tipo de escala, además de los rangos del total, cada sección puede tener su propia interpretación:

- **Modo:** `absoluto` (rangos sobre la suma de la sección) o `porcentaje` (rangos de 0 a 100 sobre el porcentaje de la puntuación máxima posible de la sección).
- **Rangos:** desde, hasta, etiqueta, código y **tono**.

Todos los rangos (del total y de las secciones) admiten un **tono** opcional: `favorable`, `neutro`, `atencion`, `alerta`. El tono lo decide quien configura, porque el sentido cambia de una escala a otra: en una escala de autonomía o de empoderamiento, alto es favorable; en una de malestar o de riesgo, alto es alerta.

Ejemplos: una escala de empoderamiento con 6 ejes en porcentaje (≤ 40 % alerta, 41–70 % atención, ≥ 71 % favorable); una escala de malestar con unos módulos en porcentaje y otro en puntos absolutos; una escala de sobrecarga del cuidador con dos dimensiones.

### 7.2 Reglas

- **RN-PFE-14.** La puntuación máxima de una sección es la suma, ítem a ítem, del valor máximo de sus opciones multiplicado por el peso del ítem. El porcentaje es `puntuación / máximo × 100` redondeado al entero más próximo (los medios hacia arriba) (D6).
- **RN-PFE-15.** Los rangos de una sección no se solapan ni dejan huecos (la misma validación que el total). En modo `porcentaje` cubren de 0 a 100.
- **RN-PFE-16.** La interpretación del total pasa a ser **opcional** cuando al menos una sección tiene interpretación. Sin ninguna de las dos, la escala no se guarda (D9).
- **RN-PFE-17.** Al completar un pase se guarda, junto a las puntuaciones por sección que ya se guardan, la interpretación de cada sección con su código, etiqueta, tono y, en modo porcentaje, el porcentaje. Es una foto: cambiar los rangos después no cambia los pases ya hechos (D8).
- **RN-PFE-18.** El resultado del pase (al cerrarlo, en el timeline y en el bloque de instrumentos del plan) muestra cada sección con su puntuación, el porcentaje si procede y la etiqueta con el color del tono, siguiendo el design system. Sin tono, neutro.
- **RN-PFE-19.** Las escalas ya existentes conservan sus instrumentos y rangos; los pases nuevos calculan y guardan sus interpretaciones, también en estas escalas. Los pases históricos no se recalculan (DS-2026-12-13-02).

### 7.3 Valoración profesional del pase

Para completar cualquier pase, la valoración profesional es obligatoria (mínimo 20 caracteres), cifrada, distinta de las notas e inmutable una vez completado. En el resultado se presenta antes que las puntuaciones. Nunca se imprime en el documento del plan, incluso cuando se imprime el resultado de la escala. La pantalla operativa es `RegistrarEscalaPage`; el servicio `PaseEscalaService::registrar` calcula y persiste puntuaciones e interpretaciones. El modelo admite borrador sin valoración, no completado sin ella. DS-2026-12-13-02 aprueba estas reglas (paso 4.8 de la instrucción).

---

## 8. Permisos

Sin cambios: configurar tipos de plan, fichas y escalas sigue siendo de adm_sistema en Filament; ver y usar el bloque de instrumentos sigue los permisos de la Historia Social y del plan.

---

## 9. Decisiones

| # | Decisión | Estado |
|---|---|---|
| D1 | Las notas de las fichas no se imprimen nunca en el documento del plan. Cambia el PISO actual, que las imprime. Son anotaciones de trabajo del profesional, no contenido acordado con la persona | Incorporada |
| D2 | Todos los tipos, incluidos los existentes, parten de `referencia` | Aprobada (DS-2026-12-13-02) |
| D3 | Los instrumentos son recomendaciones, nunca obligaciones; exigir algo es cosa del motor de requisitos | Incorporada |
| D4 | El documento imprime de las escalas solo el resultado, nunca las respuestas | Incorporada |
| D5 | Formato del valor de la selección múltiple: `{"seleccion": [...], "otro": ...}` | Incorporada |
| D6 | Porcentaje entero, redondeo al más próximo con los medios hacia arriba | Incorporada |
| D7 | Cuatro tonos (`favorable`, `neutro`, `atencion`, `alerta`), sin colores libres | Incorporada |
| D8 | La interpretación por sección se guarda en el pase; los pases anteriores no se recalculan | Incorporada |
| D9 | La interpretación del total es opcional si hay interpretación por sección | Incorporada |
| D10 | Valoración profesional obligatoria al completar; no se imprime en el documento del plan | Aprobada (DS-2026-12-13-02) |

La instrucción histórica llamó «D9» a la valoración profesional y «D10» a su exclusión del PDF. Aquí se conserva la numeración original del diseño (D9: interpretación total opcional) y se agrupan ambas reglas aprobadas en D10 y §7.3.
