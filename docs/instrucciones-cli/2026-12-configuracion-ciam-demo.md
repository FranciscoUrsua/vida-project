# Instrucciones CLI — Configuración del CIAM y datos de la demo del 21 de diciembre

**Requisito previo:** `docs/instrucciones-cli/2026-12-planes-fichas-escalas-implementacion.md` terminado (pasos 1 a 4 como mínimo; el 5 si se hizo). Consentimientos y encuestas están implementados.
**Contexto:** `docs/analisis-documentos-ciam-2026-12.md`, `docs/plan-demo-ciam-2026-12-21.md`, documentos originales en `docs/referencia/CIAM/`.
**Tipo de trabajo:** **solo datos.** Ni una línea de código de aplicación. Todo lo que hace esta instrucción podría hacerlo un administrador en Filament; el seeder solo lo hace reproducible.

**Regla de trabajo:** si para configurar algo necesitas tocar código de la aplicación, **detente y pregunta**: significa que falta una capacidad genérica, no que haya que programar el caso del CIAM. Ante una duda sobre el contenido de los documentos (qué es selección única o múltiple, qué opciones lleva una pregunta), elige la lectura más sencilla, anótala en `SESSION.md` y sigue.

---

## Principios

- **Configuración, no código.** Tipos de plan, fichas, escalas, prestaciones y objetivos se crean con los modelos, igual que desde Filament.
- **Los instrumentos se nombran por lo que son, no por el centro.** «Valoración VG · Situación económica», no «Ficha CIAM 3». Que hoy solo los ofrezca el tipo de centro CIAM es configuración (`tipo_centro_tipo_ficha`, `tipo_centro_tipo_plan`, `prestacion_tipo_centro`); mañana podría ofrecerlos otro tipo de centro.
- **Minimización** (análisis §6 y plan de la demo §3.1): se configuran los datos necesarios para intervenir, no todo lo que piden los documentos. Las reglas concretas están en el paso 3.
- **Idempotente:** volver a ejecutar el seeder no duplica nada ni pisa cambios hechos después en Filament (busca por `slug` o `codigo`; si existe, no lo toca y lo dice).
- **Entornos:** el seeder de configuración se ejecuta en desarrollo y staging. **No en producción** hasta que las responsables de los CIAM validen los contenidos (los documentos tienen errores pendientes de corregir con ellas). Si `APP_ENV=production`, se niega.

---

## Paso 0 — Verificación (informa antes de seguir)

1. Tipo de centro CIAM: slug y qué tipos de plan, fichas y prestaciones ofrece hoy.
2. Tipo de plan `pia`: dónde se usa (escenarios `Ciam*` del mundo «Prueba CIAM», consentimientos, requisitos de staging). **Propuesta:** conservar el registro y renombrarlo «PIA · Área social» para no romper los datos existentes. Informa antes de hacerlo.
3. Requisitos de staging de consentimientos que apuntan a un «tipo PIA infantil»: qué tipo de plan usan. El PIA infantil de esta instrucción debe ser ese mismo (o el requisito pasar a apuntar al nuevo).
4. Valores de `tipo_valoracion` de los indicadores (`conseguido_proceso_no`, `favorable_mantiene_desfavorable`, `si_no`).
5. Catálogo de prestaciones: qué prestaciones existen ya que sirvan para el CIAM (información, atención social, derivación) para no duplicarlas.
6. Mundo «Prueba CIAM»: centros (CIAM Puente de Vallecas y algún CSS de prueba), usuarios con sus roles y cómo se añaden personas y escenarios nuevos en `DemoMundoAditivoBuilder`.
7. Confirma con la documentación (`modulo-intervencion.md`, apartados «Centro del plan y apertura» y «Acceso del equipo del plan») que una persona con Historia Social en un CSS puede tener planes de entrada directa del CIAM **sobre la misma historia**, y que el equipo del CIAM lee la historia completa. Es la base de la escena principal de la demo.

---

## Paso 1 — Prestaciones del CIAM

Crea las que falten (paso 0.5), ofrecidas por el tipo de centro CIAM:

- Atención social individual
- Atención psicológica individual
- Atención psicológica infantil
- Asesoramiento jurídico individual
- Intervención grupal
- Acompañamiento en procedimientos judiciales
- Apoyo en la documentación jurídica
- Coordinación con otros recursos
- Servicio ATEMPRO (con la vía de solicitud y tramitación manual, como cualquier prestación con solicitud)
- Derivación a SAVG 24 horas
- Derivación a la red de atención a la violencia sexual y la trata

---

## Paso 2 — Escalas

### 2.1 Escala de empoderamiento integral e interseccional (E-EIIM) — activa

Fuente: `CIAM-Escala_EEIIM*.xlsx` y `CIAM-MANUAL ESCALA EMPODERAMIENTO INTERSECCIONAL.docx`.

- 6 secciones (los ejes) con sus 28 ítems, opciones 1 a 5 con las etiquetas del documento. Corrige la errata del ítem 28 («economía»).
- **Sin rangos del total** (el manual pide no priorizarlo).
- **Interpretación por sección en porcentaje:** 0–40 «Bajo» `alerta`; 41–70 «Medio» `atencion`; 71–100 «Alto» `favorable`.
- Instrucciones de aplicación y nota de interpretación: resumen del manual en dos o tres frases, incluida la advertencia de que no es un criterio de acceso. Sin interpretación del total, la valoración global la escribe la profesional en cada pase.
- Los 6 ítems de interseccionalidad **no** van en la escala (no puntúan): van en la ficha del paso 3.

### 2.2 CMGB-Interseccional — inactiva

Fuente: `CMGB_Interseccional.xlsx` y `MANUAL TECNICO CMGB-INTERSECCIONAL.docx`.

- 9 secciones (módulos A–I), ítems 0–4, con interpretación por sección según el manual (porcentaje en los módulos que lo usan, puntos absolutos en el E). Tonos: a más puntuación, más malestar (`favorable` → `alerta`).
- **`activa = false`**: el módulo G (transfobia) debe poder marcarse «no aplica» y VIDA aún no admite secciones opcionales (análisis B7). Queda configurada para enseñarla en Filament.

### 2.3 RVD-BCN — no se siembra

Pendiente de respuestas sin puntuación (B7) y de confirmar la licencia.

---

## Paso 3 — Fichas de valoración

### 3.1 Reglas de construcción

- **Una ficha por bloque** del documento original (VIDA aún no tiene encabezados de sección). Nombre: «Valoración VG · <bloque>», «Valoración psicológica VG · <bloque>», etc.
- **Tipos de campo:** opción única → `select`; varias respuestas posibles («selección múltiple», listas de casillas donde caben varias) → `seleccion_multiple`, con «Otros» si el documento lo tiene; «Sí. Especificar / No» → `booleano` + `texto` a continuación, con etiqueta «Especifique»; intensidades 0–3 → `select` con las cuatro opciones; fechas → `fecha`; campos abiertos → `texto`.
- **Nada obligatorio**, salvo lo imprescindible para que la ficha tenga sentido (uno o dos campos como mucho).
- Todas ofrecidas por el tipo de centro CIAM.

### 3.2 Minimización (no negociable para la demo)

- **Salud en el área social:** un solo campo, «¿Hay problemas de salud relevantes para la intervención?» (sí/no + texto breve). Ni tratamiento farmacológico ni consumo de tóxicos: eso va en el área psicológica.
- **Datos penales:** estado del procedimiento como opciones cerradas (sin denuncia / denuncia interpuesta / procedimiento en curso / orden de protección vigente / sentencia firme). Sin textos libres sobre antecedentes. **No** se configura «la usuaria ha sido denunciada o condenada».
- **Presunto agresor:** ningún campo identificativo (nombre, documento, dirección). Solo lo necesario para la intervención (relación, convivencia actual sí/no).
- **Parte de lesiones:** no va en la ficha; es un documento de la custodia.
- **Interseccionalidad:** los 6 ítems de la E-EIIM, todos con opción «Prefiere no contestar».
- **Resumen de ámbitos problemáticos** de la valoración social: no se configura (el propio documento propone eliminarlo).
- **Vivienda:** se reutiliza la ficha de vivienda existente; no se crea otra.
- Los checklists que citan los documentos y no se han aportado (07, 2.4) **no** se inventan.

### 3.3 Fichas a crear

| Documento fuente | Fichas |
|---|---|
| `CIAM VG- VALORACIÓN y PIA.docx`, área social | Motivo y situación administrativa · Situación económica y laboral · Historia de la relación y tipología de la violencia · Red de apoyo y afrontamiento · Menores a cargo |
| ídem, área psicológica | Estado emocional y sintomatología · Historia personal y factores de protección · Impacto en la maternidad |
| ídem, área psicológica infantil | Valoración psicológica infantil · Relación materno-filial |
| ídem, área jurídica | Situación jurídica penal · Situación jurídica civil (custodia, régimen de visitas, pensiones) |
| `CIAM MALESTARES- VALORACION Y PIA.docx` | Entrevista de malestares (un texto por bloque A–I, con la orientación del documento como ayuda del campo) |
| `CIAM hij@s adjultosVG-…docx` | Valoración psicológica · hijos e hijas adultos de mujeres víctimas (sin los textos copiados del modelo de mujeres) |
| `CIAM- VALORACIÓN PSICOLÓGICA familiares victimas mortales.docx` | Duelo y sintomatología · Red de apoyo y procedimientos |
| `CIAM-Valoración Hijos Menores Mujer asesinada por VG.docx` | Valoración de menores en situación de orfandad por violencia de género |
| `CIAM-PLAN-DE-SEGURIDAD.xlsx` | Plan de seguridad (solo lo acordado con la mujer: situaciones de riesgo identificadas, medidas acordadas, personas de apoyo, medidas para hijos e hijas, recursos activados, teléfonos clave). Las «observaciones internas» no van: son un apunte |
| `CIAM-Escala_EEIIM*.xlsx`, hoja de interseccionalidad | Interseccionalidad |

Si un bloque queda con más de unos 25 campos, divídelo en dos e informa.

---

## Paso 4 — Tipos de plan

Todos: ámbito especializado, `admite_entrada_directa = true`, ofrecidos por el tipo de centro CIAM, **valoraciones en el documento: `referencia`** (el valor por defecto), título del documento «Plan individual de atención — <área>», rótulo del diagnóstico «Valoración y diagnóstico».

| Tipo | Periodicidad | Escalas en el documento | Fichas recomendadas (paso 5 de la instrucción anterior) | Escalas recomendadas |
|---|---|---|---|---|
| PIA · Área social (renombrado de `pia`, paso 0.2) | Semestral | No | Las 5 del área social + vivienda | — |
| PIA · Área psicológica | Semestral | Resultado | Las 3 del área psicológica + interseccionalidad | E-EIIM |
| PIA · Área jurídica | Semestral | No | Las 2 jurídicas | — |
| PIA · Área psicológica infantil | Semestral | No | Las 2 infantiles | — |
| PIA · Malestares de género | Trimestral | Resultado | Entrevista de malestares + interseccionalidad | E-EIIM (y CMGB cuando se active) |
| PIA · Familiares de víctimas | Semestral | No | Las de familiares de víctimas mortales y la de hijos adultos | — |
| PIA · Menores en orfandad por violencia de género | Semestral | No | La de menores en orfandad | — |
| Plan de seguridad | Semestral | No | Plan de seguridad | — |

**Objetivos:** los del documento de cada área, como objetivos generales del tipo, con un indicador `conseguido_proceso_no` cada uno. Donde el documento los agrupa por bloques, el bloque va al principio del texto («1. Seguridad psicológica — Reducir la sensación de amenaza»). **Sin** los objetivos de maternidad en el PIA de familiares e hijos adultos. En el plan de seguridad, los objetivos son las medidas tipo (en el domicilio, en las comunicaciones, en los desplazamientos, para hijos e hijas, apoyo de la red).

**Objetivos específicos:** solo si el documento vincula objetivos a una valoración concreta; si no, ninguno.

---

## Paso 5 — Datos de la demo (staging, mundo «Prueba CIAM», etiqueta `TEST_CIAM`)

Seeder aditivo, sin borrar nada de lo existente. Todos los datos ficticios. Las personas de la demo son **protegidas** si tienen un PIA de violencia de género.

### 5.1 Usuarios

Si faltan, en CIAM Puente de Vallecas: trabajadora social, psicóloga, psicóloga infantil, abogada (las cuatro con `intervencion`), directora (supervisión + `intervencion`) y recepción (`consulta_basica`). En el CSS de prueba: una trabajadora social (`intervencion`). Con contraseñas de demo documentadas en `SESSION.md`, no en el código.

### 5.2 Personas y escenas

| Persona | Estado al empezar la demo | Para qué sirve |
|---|---|---|
| **Carmen** (38) y su hijo **Mario** (9) | Alta en el CSS hace meses: identidad, unidad de convivencia con Mario, ficha sociodemográfica rellena, Historia Social abierta en el CSS con PISO activo de la TS del CSS. **Nada en el CIAM.** | Escena en directo: llega al CIAM, recepción la busca y **ya existe**; la TS del CIAM abre el PIA social sobre la misma historia, ve el PISO del CSS y el contexto, no repite datos |
| **Lucía** (42) y su hija **Alba** (11) | Recorrido completo: HS en el CIAM, valoraciones social y psicológica, E-EIIM pre y post (con ejes que mejoran), PIA social y psicológico activos con responsables distintos, plan de seguridad firmado, consentimiento de atención psicológica de Alba otorgado y PIA infantil de Alba activo | Enseñar resultados sin teclear: documentos de los PIA (con referencia a las valoraciones y resultado de la escala), equipo multidisciplinar, consentimientos |
| **Nerea** (14) | Menor sin consentimiento de progenitores (edad elegida para que la regla no dependa de los 16 años) | Enseñar el requisito al abrir el PIA infantil o inscribir en una actividad |
| **Inés** (29) | Malestares de género: entrevista, E-EIIM pre, PIA de malestares trimestral, prescrita en un taller grupal con asistencias, E-EIIM post, una encuesta de satisfacción del taller grabada | Medir para acompañar; actividades; encuestas |
| **Rosario** (61) | Madre de una víctima mortal: valoración de duelo, PIA de familiares | Variedad de PIA sin lógica específica |

Fechas coherentes (pases pre y post separados al menos 3 meses; seguimientos según la periodicidad). Todo pase completado lleva su **valoración profesional**, escrita como la escribiría la profesional (qué indica el resultado y qué se desprende para la intervención), no un resumen de la puntuación.

### 5.3 Comprobaciones

- `DemoInvariantChecker` (o equivalente) en verde.
- Recorre las cinco escenas con los usuarios de 5.1 y anota en `SESSION.md` cualquier pantalla que falle o confunda. **No** lo arregles en esta instrucción: infórmalo.

---

## Cierre

1. Suite completa sin fallos nuevos (no debería haber: solo datos).
2. `docs/seeders.md`: el seeder de configuración del CIAM (entornos, idempotencia, que no corre en producción) y el de la demo.
3. Guion breve de la demo en `docs/guion-demo-ciam-2026-12-21.md`: usuario y persona de cada escena, pasos y qué enseñar (a partir de `docs/plan-demo-ciam-2026-12-21.md` §4.2, con la escena de Carmen primero).
4. CHANGELOG, SESSION. Push y despliegue en staging en verde.
