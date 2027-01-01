# Módulo de Intervención — Modelo Funcional
## VIDA 360 · Documento de diseño

> Este documento describe el modelo funcional del núcleo de intervención de VIDA 360: el conjunto de entidades, flujos y decisiones de diseño que soportan el ciclo completo de atención social desde el primer contacto en el SIA hasta el cierre del Plan de Intervención. Debe leerse junto con `principios-vida360.md` y `Arquitectura.md`.

---

## 1. Visión general del flujo de intervención

El ciclo de intervención sigue la siguiente secuencia general, aunque no todos los casos recorren todas las etapas:

1. **Acogida** (SIA o TSR): si el municipio tiene el SIA implementado, el auxiliar atiende la demanda, da de alta o actualiza al ciudadano y gestiona la cita. Si no, el TSR recibe directamente al ciudadano y asume en la primera entrevista las funciones de acogida y clasificación.
2. **Entrevista con el TSR**: el trabajador social de referencia recibe al ciudadano, recoge información y valora la situación.
3. **Valoración**: en función de la complejidad, el TSR realiza una valoración estructurada mediante fichas configurables.
4. **Plan de Intervención (PISO)**: si la situación lo requiere, se elabora un plan con objetivos, prestaciones y compromisos mutuos.
5. **Seguimiento**: el plan se revisa periódicamente mediante entrevistas de seguimiento y apuntes asociados.
6. **Cierre**: el plan se cierra cuando se alcanzan los objetivos, se produce un abandono o cambian las circunstancias.

Este flujo aplica principalmente a ASP. La atención especializada sigue un modelo análogo con sus propias valoraciones y planes, vinculados al plan general del TSR.

---

## 1.1. Entidad: Asignación de profesional de referencia

La asignación de profesional de referencia (tabla `asignaciones_profesional`) registra
qué profesional es el responsable de una Historia Social durante cada período.

El modelo es análogo al médico de cabecera en sanidad: el profesional está asignado
al caso con independencia de si existe un plan activo, si hay entrevistas en curso o
si la intervención ha comenzado formalmente. La asignación se establece en el momento
en que el profesional abre la Historia Social del ciudadano.

A diferencia del campo `profesional_responsable_id` del Plan de Intervención —que
registra quién es responsable de un plan concreto—, la asignación de referencia es
un vínculo entre el profesional y el caso globalmente. Un ciudadano puede tener
simultáneamente un profesional de referencia (caso general) y varios profesionales
responsables de planes especializados distintos.

### 1.1.1 Atributos

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | bigint PK | |
| `historia_id` | FK a `historias_sociales` | Historia Social del ciudadano |
| `profesional_id` | FK a `users` | Profesional de referencia en este período |
| `fecha_inicio` | date | Inicio de la asignación |
| `fecha_fin` | date nullable | Cierre de la asignación; `null` si está vigente |
| `created_at`, `updated_at` | timestamp | |
| `deleted_at` | timestamp nullable | Soft delete |

### 1.1.2 Historial de cambios de profesional

El registro es aditivo: cuando cambia el profesional de referencia se cierra la
asignación vigente (estableciendo `fecha_fin`) y se crea una nueva con `fecha_fin = null`.
La tabla mantiene el historial completo. La asignación vigente, junto con los planes
en curso de los que el profesional es responsable (p. ej. el PIA en el CIAM), determina
qué casos aparecen en "Mis casos": un listado único, una fila por Historia Social
(`Modules\Intervencion\Queries\MisCasosQuery`), con la columna «Planes» que muestra
todos los planes en curso de la persona por su tipo de plan, de cualquier centro.

### 1.1.3 Origen de la asignación inicial

Solo un profesional con rol `intervencion` abre la historia y puede ser profesional de
referencia, en cualquier modo y vía (decisión del 25 nov 2026; `modulo-asignacion.md`
RN-03 bis).

La referencia inicial depende del modo de asignación del centro en el que se abre la
historia (`docs/modulo-asignacion.md` §4, desde el 2026-09-30):

- **Sorteo** (por defecto): la decide `SorteoReferenciaService` entre los profesionales
  del reparto del centro, con corrección de desvío. Quien abre la historia no queda de
  referencia por abrirla.
- **Libre elección**: el profesional que elige la persona, si está en el reparto; si no
  elige, sorteo.
- **Quien abre** (sin asignación automática): quien abre la historia, como hasta ahora.
- Si algún miembro de la unidad de convivencia ya tiene referencia en el centro, la
  misma, sin sorteo.

Antes, la apertura asegura el centro de la persona (por domicilio o por elección). Si no
se puede asignar, o no hay profesionales en el reparto, la historia se abre sin
referencia y queda en la bandeja de asignaciones del supervisor. Si la UO de quien abre
no tiene centro, o la persona es PSH, se mantiene el comportamiento anterior (quien abre).
Cada asignación guarda su `origen`, si `cuenta_en_reparto` y, en el sorteo, los
candidatos con peso, esperado y recibido. La historia se puede abrir en dos momentos,
los dos por `AperturaHistoriaService::abrir()`:

- **En la confirmación del alta** (`AltaCiudadano::confirmarAlta()`): al profesional con
  rol `intervencion` se le ofrece abrirla, con la opción marcada por defecto. Solo en
  centros «quien abre» queda además como profesional de referencia; en los demás se le
  informa de quién ha sido asignado.
- **Desde la ficha ciudadana** (`FichaCiudadanoPage::abrirHistoriaSocial()`), si el
  ciudadano aún no tiene historia.

Si el ciudadano ya tiene historia (la historia social es única), no se crea otra ni se
cambia la asignación.

El cambio de referencia lo hace solo supervisión, con motivo
(`AsignacionReferenciaService::cambiarManual()`). La reasignación en masa cuando un
profesional sale del centro es el **reparto por salida** (`RepartoCasosService`,
pantalla «Asignaciones» de Supervisión): el sistema propone, el supervisor revisa y
confirma. Ver `docs/modulo-asignacion.md` §5.

### 1.1.4 Cierre y reapertura de la Historia Social (B19, 3 dic 2026)

La cierra un profesional con `historia.cerrar` y la reabre uno con `historia.reabrir` (los dos, del rol `intervencion`), desde un centro (R1) y con la historia en su ámbito (`HistoriaSocialPolicy::cerrar()` y `reabrir()`). No se cierra con prescripciones en curso (`HistoriaSocial::cerrar()`); no hay más condiciones (DS-2026-12-03-05: más adelante se podrán añadir, como no haber tenido actividad en un tiempo). Al reabrir, vuelve a `abierta`. Lo hace `CierreHistoriaService`, desde la cabecera de la Historia Social («Cerrar historia» / «Reabrir historia»). Al cerrar se retienen los documentos de la historia y al reabrir se levanta la retención (`modulo-documentos.md` §2, «Retención por cierre de la Historia Social»).

---

## 2. Entidad: Registro de contacto SIA

> **El SIA es opcional.** Su presencia en el flujo depende de si el municipio lo tiene implementado como servicio diferenciado. Si no existe SIA, las funciones descritas en esta sección (alta del ciudadano, clasificación de la demanda, determinación de urgencia) recaen en el TSR durante la primera entrevista. El modelo de datos soporta ambos flujos: el campo `sia_contacto_id` en la Historia Social es nullable.

Toda interacción con el SIA queda registrada, independientemente de si genera Historia Social. El auxiliar es el primer actor que opera en VIDA para cada ciudadano.

### 2.1 Responsabilidades del auxiliar en VIDA

- Dar de alta al ciudadano si no existe en el sistema, o actualizar su información si ya existe.
- Registrar la demanda presentada.
- Clasificar la demanda: competencia municipal o competencia de otra administración.
- Si es competencia de otra administración: registrar la información prestada como prestación de tipo *información* (sin abrir Historia Social).
- Si es competencia municipal: determinar el nivel de urgencia y gestionar la cita con el TSR correspondiente.

### 2.2 Niveles de urgencia (determinan el plazo de atención garantizado)

| Nivel | Plazo máximo de atención por el TSR |
|---|---|
| Urgencia | 24 horas |
| Prioritario | 5 días hábiles |
| Ordinario | 15 días hábiles |

### 2.3 Atributos del registro de contacto SIA

- `id`
- `ciudadano_id` (FK a SocialUser)
- `auxiliar_id` (FK al profesional)
- `fecha_hora`
- `canal` (enum: `presencial`, `telefónico`, `digital`)
- `descripcion_demanda` (texto libre)
- `clasificacion` (enum: `competencia_municipal`, `otra_administracion`, `informacion_general`)
- `informacion_prestada` (texto, si clasificacion = `otra_administracion`)
- `urgencia` (enum: `urgencia`, `prioritario`, `ordinario`; nullable si no genera cita)
- `cita_id` (FK, nullable — si genera cita con el TSR)
- `prestaciones_identificadas` (JSON array de IDs del catálogo, provisional, requiere validación del TSR)

### 2.4 Integración con el módulo de citas y agendas

La gestión de citas es competencia de un módulo específico (a desarrollar). El registro SIA genera una cita que se integra con el sistema de citas del Ayuntamiento y con la agenda del TSR. A efectos del modelo de intervención, la cita es una referencia externa que puede o no materializarse en una entrevista.

---

## 3. Entidad: Entrevista

La entrevista es el contenedor de trabajo del profesional durante y después del encuentro con el ciudadano. Es una entidad ligera que actúa como nodo de conexión hacia otras entidades (valoraciones, planes, documentos, seguimientos).

### 3.1 Atributos

- `id`
- `historia_id` (FK — toda entrevista pertenece a una Historia Social)
- `profesional_id` (FK)
- `cita_id` (FK, nullable — las entrevistas no programadas no tienen cita asociada)
- `fecha_hora`
- `modalidad` (enum: `presencial`, `telefónica`, `videollamada`, `domicilio`)
- `tipo` (enum: `inicial`, `seguimiento`, `urgencia`, `informativa`)
- `notas_generales` (texto libre, nullable — observaciones que no corresponden a ninguna ficha concreta: contexto de la sesión, impresiones del profesional, circunstancias relevantes del encuentro)
- `estado` (enum: `programada`, `realizada`, `cancelada`, `no_presentado`)
- `created_at`, `updated_at`

### 3.2 Relaciones

- `hasOne: Valoracion` (opcional — si la entrevista genera valoración)
- `hasOne: SeguimientoPlan` (opcional — si es entrevista de seguimiento de un PISO)
- `belongsTo: PlanDeIntervencion` (opcional, nullable — para entrevistas de seguimiento ya vinculadas a un plan)
- `hasMany: DocumentoAportado`
- `hasMany: DecisionEntrevista`

Las entrevistas sin cita previa son admitidas explícitamente: visitas domiciliarias, contactos urgentes no programados y llamadas telefónicas no tienen cita asociada. El campo `cita_id` es siempre nullable.

**Captura 1.0 (E1).** La entrevista conserva el centro real del acto, validado en el contexto de cita, encargo o centro seleccionado; no se atribuye al centro de Historia Social por defecto. Legado desconocido si no hay evidencia inequívoca. No inventar duración ni fecha efectiva. Véase [contrato](datos-analiticos/atencion-intervencion.md).

### 3.3 Flujo de la UI según tipo de entrevista

El campo `tipo` determina qué propone la interfaz al profesional al finalizar la entrevista:

- **Inicial**: el profesional trabaja directamente sobre las fichas de la valoración durante la entrevista, tomando notas en el campo `notas` de cada ficha. Al terminar, convierte esas notas en los campos estructurados de cada ficha. La entrevista queda vinculada a la Valoración resultante.
- **Seguimiento**: muestra el estado actual del Plan vinculado y propone crear un registro de seguimiento. Las decisiones se registran en `DecisionEntrevista`.
- **Urgencia**: activa un flujo acelerado que puede derivar directamente a propuesta de prestación sin valoración completa.
- **Informativa**: no propone acciones adicionales. Registra el contacto en el historial de la Historia Social.

### 3.4 Notas en fichas vs. notas generales

En las entrevistas de valoración, el espacio principal de captura son los campos `notas` de cada ficha, no el campo `notas_generales` de la entrevista. El profesional conduce la conversación con la estructura de las fichas como guía, anota lo relevante en cada área y después estructura esas notas en los campos de datos de la ficha.

El campo `notas_generales` de la entrevista existe para observaciones transversales que no encajan en ninguna ficha: circunstancias del encuentro, dificultades de comunicación, contexto relevante para interpretar la valoración.

Esta separación refleja el flujo real de trabajo: el TSR no toma notas genéricas y luego las distribuye; piensa y trabaja por áreas desde el inicio de la entrevista.

---

## 4. Entidad: Valoración

La valoración recoge el diagnóstico estructurado de la situación del ciudadano. Es una
entidad separada de la entrevista porque tiene su propio ciclo de vida: puede completarse
en varias sesiones, puede revisarse posteriormente y existe en múltiples instancias a lo
largo del tiempo — una por cada momento de recogida de datos.

**No toda entrevista genera valoración.**

### 4.1 Atributos

- `id`
- `historia_id` (FK)
- `entrevista_id` (FK, nullable — la entrevista que la origina)
- `profesional_id` (FK)
- `tipo_valoracion_id` (FK — referencia a la configuración de backoffice)
- `fecha`
- `estado` (enum: `borrador`, `completada`, `revisada`)
- `resumen` (texto libre, opcional — síntesis profesional de la valoración)
- `created_at`, `updated_at`

### 4.2 Sistema configurable de tipos y fichas

El modelo de valoración es completamente configurable desde el backoffice. No está
hardcodeado. Esto permite adoptar nuevas herramientas metodológicas sin desarrollo,
definir valoraciones específicas por servicio especializado, y pilotar nuevas metodologías
en centros o profesionales concretos sin afectar al resto del sistema.

**Tres niveles de configuración:**

*Nivel 1 — Estructura de fichas y campos* (`tipo_ficha`): define qué fichas existen, qué
campos tiene cada ficha, el tipo de cada campo (numérico, texto, select, escala, fecha,
booleano), cuáles son obligatorios y en qué orden aparecen.

*Nivel 2 — Lógica condicional* (dentro del schema JSON de `tipo_ficha`): reglas simples
del tipo `[campo_origen, valor_condición, acción, campo_destino]` que permiten ocultar
secciones irrelevantes según respuestas anteriores.

*Nivel 3 — Composición de valoraciones* (`tipo_valoracion_fichas`): define qué fichas
componen cada tipo de valoración, en qué orden, y cuáles son obligatorias u optativas en
ese contexto.

**Tablas de configuración en backoffice:**

`tipo_valoracion`: `id`, `nombre`, `contexto` (ASP, especializada_mayores,
especializada_familia...), `descripcion`.

`tipo_ficha`: `id`, `nombre`, `descripcion`, `schema` (JSON con definición completa de
campos), `activo`.

`tipo_valoracion_fichas`: tabla pivote con `tipo_valoracion_id`, `tipo_ficha_id`, `orden`,
`obligatoria`.

**Tabla de datos reales:**

`fichas`: ver sección 4.5.

**Selección múltiple (diciembre 2026).** El tipo `seleccion_multiple` guarda `{"seleccion": [...], "otro": ?string}`; «Otros» se representa por `__otro__`. Sus reglas de configuración y validación se mantienen en `evolucion-planes-fichas-escalas.md` §6.

**Ampliaciones de la ficha sociodemográfica (26 y 27 nov 2026, `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`):**
- **Tipo de campo `catalogo`:** el campo guarda en el schema el grupo de `catalogos_sistema` (`catalogo`) y la ficha guarda la **clave**, nunca la etiqueta. El grupo debe tener al menos dos valores vigentes; con fichas asociadas no se cambia el grupo de un campo. Selector con búsqueda (`App\Livewire\Fichas\SelectorCatalogo`), validación de claves en el servidor (`App\Support\Fichas\ValidadorDatosFicha`) y visualización única con `App\Support\Fichas\ValorCampo::mostrar()` (la etiqueta actual, aunque la clave ya no esté vigente).
- **`tipo_fichas.codigo`:** identificador estable (minúsculas, cifras y guion bajo; único; inmutable con fichas). Es la referencia que usa el código y la analítica (§4.3).
- **`uso = persona`:** fichas de la persona, no de una Historia Social (ver §4.5). Ningún campo puede ser obligatorio. La ficha inicial «Datos sociodemográficos» (`codigo = sociodemografica`) la siembra la migración `2026_11_27_200001` (`FichaSociodemograficaSeeder`, que no pisa un tipo ya existente). No se ofrecen como valoración en ningún centro.
- **La lógica condicional del nivel 2 no está implementada** (ni en el schema ni en el formulario): pendiente en el BACKLOG.

### 4.3 Frontera de la configurabilidad

La configuración de fichas y campos define estructura y presentación. No puede definir
lógica de negocio con consecuencias: qué prestaciones se activan automáticamente, qué
alertas de riesgo se disparan, qué derivaciones son obligatorias. Esa lógica vive en
código, con sus tests, referenciando los tipos de ficha por identificador estable.

### 4.4 Filosofía de captura de datos

El modelo prioriza la calidad de los datos sobre su exhaustividad. Cada ficha tiene un
núcleo estructurado mínimo —los campos verdaderamente necesarios para decisiones o
prestaciones concretas— y un campo `notas` de texto libre para el contexto que no cabe
en estructura.

El profesional trabaja con la estructura de las fichas como guía durante la entrevista y
registra los valores al terminar. El sistema nunca bloquea el avance por campos no
rellenados salvo que sean condición explícita para una prestación.

### 4.5 Entidad: Ficha (instancia de datos de valoración)

La `Ficha` es el registro de datos que un profesional cumplimenta al aplicar un
`TipoFicha` en un momento concreto. Su estructura central es:

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | bigint PK | |
| `valoracion_id` | bigint FK nullable | Valoración a la que pertenece (null si se crea sin valoración formal) |
| `historia_id` | bigint FK | Historia Social — FK directa para facilitar consultas sin pasar por valoración |
| `tipo_ficha_id` | bigint FK | Referencia al tipo (para agrupación y filtrado) |
| `schema_snapshot` | jsonb | **Copia del schema del TipoFicha en el momento de cumplimentación** |
| `datos` | jsonb | Valores recogidos: `{ "campo_id": valor, ... }` |
| `notas` | text nullable | Observaciones libres al pie de la ficha |
| `completada` | boolean | `false` mientras está en borrador |
| `profesional_id` | bigint FK | Quién la cumplimentó |
| `created_at` / `updated_at` | timestamp | |

El modelo `Ficha` usa el trait `Versionable`. Ver sección 4.6.

**Cifrado (27 nov 2026):** `datos` (`encrypted:array`, columna de texto) y `notas` (`encrypted`) se guardan cifrados en todas las fichas; también en sus versiones y en la auditoría. No admiten consultas SQL sobre su contenido.

**Fichas de persona, captura 1.0 (E1).** Registrar el contexto real de cumplimentación (centro validado cuando proceda) y la fecha de referencia si difiere del registro, sin inventar precisión/fecha histórica ni alterar la regla de situación vigente. Cada opción exportable tiene código estable, distinto de etiqueta, o catálogo versionado; no inferir equivalencias de etiquetas antiguas. Solo fichas completadas de uso persona y valores expresamente habilitados en el [contrato analítico](datos-analiticos/fichas-persona.md). Mantener cifrado, snapshot, correcciones y permisos.

**Fichas de la persona (27 nov 2026, SD-7 a SD-10):** una ficha de un tipo de uso `persona` lleva `ciudadano_id` y no lleva `historia_id`, `valoracion_id` ni `derivacion_id` (CHECK `fichas_persona_sin_historia` y guarda del modelo). No genera apunte. Columnas propias:

| Campo | Tipo | Descripción |
|---|---|---|
| `ciudadano_id` | bigint FK nullable | Persona dueña de la ficha (solo uso persona) |
| `no_contesta` | jsonb nullable | Lista de `campo_id` que la persona no ha querido contestar; su valor en `datos` es nulo. Distingue «no contesta» de «no se preguntó» |

La situación vigente es la última ficha completada de cada tipo (`Ficha::vigentePara()`). Actualizarla es una ficha nueva pre-rellenada desde la anterior (las claves de catálogo ya no vigentes se vacían y se avisa, `Ficha::prerellenarConAvisos()`); corregir un error es la corrección `Versionable`. Todo pasa por `FichaPersonaService` (RN-15, validación, auditoría) y `FichaPolicy` (permisos `ciudadano.leer_fichas_persona` y `ciudadano.registrar_fichas_persona`). Interfaz: tarjeta por tipo en la ficha del ciudadano (`FichasPersona`), registro (`RegistrarFichaPersonaPage`, con «No desea contestar» por campo y un solo borrador por tipo) y lectura (`VerFichaPersonaPage`).

#### El campo `schema_snapshot`

**Por qué existe:** el schema de un `TipoFicha` puede evolucionar con el tiempo — se
añaden campos, se cambian etiquetas, se modifican opciones de un select. Si una ficha
cumplimentada en 2024 solo almacenara `tipo_ficha_id`, su visualización en 2026 dependería
del schema *actual*, que puede ser diferente. Campos que existían entonces podrían no
existir ahora; campos nuevos aparecerían sin valor con ambigüedad sobre si estaban en cero
o simplemente no se recogían.

`schema_snapshot` resuelve esto: cada ficha es **autocontenida**. Sabe exactamente qué
significaba cada campo en el momento de su creación. El renderizador usa siempre
`schema_snapshot`, no el schema actual del `TipoFicha`.

**Cómo se puebla:** en el método `guardar()` del componente Livewire (y en cualquier
servicio que cree fichas por código), antes de persistir se copia el schema actual del
`TipoFicha` al campo `schema_snapshot`. Es responsabilidad del punto de escritura, no
del modelo (no se hace en `booted()` para no ocultar el comportamiento).

**Comparación entre versiones:** cuando se muestran dos fichas del mismo tipo en fechas
diferentes, el sistema puede detectar:
- Campos presentes en ambas: comparables directamente.
- Campos en la antigua pero no en la nueva: existían cuando se cumplimentó la antigua,
  se eliminaron del tipo después. Se muestran en la vista histórica con la etiqueta
  original y un indicador «campo retirado».
- Campos en la nueva pero no en la antigua: se añadieron después. Se muestran en la
  vista histórica de la antigua como «campo no disponible en esta versión».

**Efecto sobre la inmutabilidad de `TipoFicha`:** con `schema_snapshot`, la restricción de
no poder eliminar campos de un `TipoFicha` con fichas asociadas se suaviza:
- **Eliminar un campo:** permitido. Las fichas antiguas conservan ese campo en su snapshot
  y siguen siendo coherentes. El sistema lo marcará como «campo retirado» al visualizarlas.
- **Cambiar el tipo de un campo:** prohibido. Un campo `texto` que se convierte en `numero`
  haría que los datos existentes (`"clase media-baja"`) fueran ininterpretables como número.
- **Cambiar la etiqueta o descripción de un campo:** permitido. La vista histórica puede
  mostrar opcionalmente la etiqueta antigua desde el snapshot.

### 4.6 Versionado de la `Ficha`

#### Dos actos profesionales distintos

Es fundamental distinguir dos situaciones que tienen tratamiento diferente:

**Corrección de error** — el TSR detecta un dato mal introducido poco después de guardarlo
(mismo día, días siguientes). Es una enmienda al mismo acto de recogida. Aquí aplica
`Versionable`: se modifica la `Ficha` existente y queda trazabilidad completa del cambio
(quién, cuándo, qué había antes). El `schema_snapshot` no cambia en la corrección — sigue
siendo el schema vigente cuando se creó la ficha.

**Nueva valoración** — el TSR abre una ficha para recoger el estado actual del ciudadano
en un momento posterior (revisión del Plan, cambio de situación, inicio de dependencia...).
Aquí **no se modifica la ficha anterior**: se crea una nueva instancia de `Ficha` con el
schema vigente en ese nuevo momento. El histórico es la lista de instancias ordenadas por
fecha, cada una con su propio `schema_snapshot`.

La distinción es: *¿el TSR está corrigiendo lo que registró, o está recogiendo cómo está
el ciudadano ahora?* El primero es una enmienda; el segundo es un nuevo acto profesional.

#### Lo que versiona `Versionable` en `Ficha`

Cada entrada en la tabla `versiones` para una `Ficha` contiene el snapshot completo del
registro antes del cambio, lo que incluye:
- `datos` — los valores que tenía antes de la corrección.
- `schema_snapshot` — el schema que estaba vigente cuando se creó esa ficha.
- `notas`, `completada`, `profesional_id`.

Esto garantiza que cualquier versión histórica de una ficha sea completamente
reconstruible e interpretable, con independencia de cómo haya evolucionado el `TipoFicha`.

#### Flujo de «nueva valoración basada en la anterior»

Cuando el TSR inicia una revisión, el sistema ofrece pre-rellenar la nueva ficha con los
valores de la más reciente del mismo tipo para ese ciudadano. El mecanismo es:

1. Cargar la última `Ficha` del mismo `tipo_ficha_id` para esa `historia_id`.
2. Extraer sus `datos`.
3. Crear una **nueva** `Ficha` con:
   - `schema_snapshot` = schema *actual* del `TipoFicha` (no el de la ficha anterior).
   - `datos` = valores de la ficha anterior, filtrando los campos que ya no existen en el
     schema actual y dejando vacíos los campos nuevos.
4. La ficha anterior no se toca.

Este pre-relleno es una ayuda al TSR, no una copia automática. El profesional revisa y
ajusta los valores antes de guardar.

### 4.7 Visualización histórica de fichas

Al mostrar el historial de fichas de un tipo para un ciudadano, el renderizador:

1. Usa siempre `ficha.schema_snapshot` para interpretar `ficha.datos` — nunca el schema
   actual del `TipoFicha`.
2. Detecta divergencias entre el snapshot de la ficha y el schema actual del tipo,
   marcando campos retirados y campos nuevos (ver sección 4.5).
3. Muestra las versiones `Versionable` de cada ficha solo en el modo «historial de
   cambios», no en la vista principal del historial clínico.

---

### Tests funcionales — Grupo I: Ficha con schema_snapshot y versionado

> Estos tests se añaden al fichero
> `Modules/Intervencion/tests/Feature/FichaVersionadoTest.php` (fichero nuevo).
> Complementan el Grupo H (`TipoFichaTest.php`).

**Convenciones:** PHPUnit + `#[Test]`. PostgreSQL (`vida_testing`). Patrón Dado/Cuando/Entonces.
Negativo obligatorio en tests de restricciones de dominio.

---

**TF-INT-I01** Al crear una Ficha se guarda schema_snapshot igual al schema del TipoFicha. ✅

**TF-INT-I02** El schema_snapshot no cambia si el TipoFicha se modifica después. ✅

**TF-INT-I03** Actualizar una Ficha genera una versión Versionable. ✅

**TF-INT-I04** La versión Versionable incluye el schema_snapshot de la ficha. ✅

**TF-INT-I05** Una nueva valoración crea una Ficha nueva, no modifica la anterior. ✅

**TF-INT-I06** El schema_snapshot de la nueva valoración usa el schema actual del TipoFicha. ✅

**TF-INT-I07** Pre-relleno copia campos comunes de la ficha anterior. ✅

**TF-INT-I08** Pre-relleno descarta campos retirados del schema actual. ✅

**TF-INT-I09** Pre-relleno deja null los campos nuevos del schema actual. ✅

**TF-INT-I10** Cambiar el tipo de un campo de TipoFicha con fichas asociadas lanza excepción. ✅

**TF-INT-I11** Eliminar un campo de TipoFicha con fichas asociadas está permitido. ✅

**TF-INT-I12** historialPara ordena fichas de más reciente a más antigua. ✅

---

## 5. Entidad: Plan de Intervención (PISO)

El Plan de Intervención es el acuerdo formal entre el profesional y el ciudadano. Recoge los objetivos a alcanzar, las prestaciones comprometidas por el sistema y los compromisos adquiridos por el ciudadano. Requiere firma de ambas partes y es condición necesaria para acceder a determinadas prestaciones.

### 5.1 Tipos de plan

**Plan general (ASP)**: gestionado por el TSR. Tiene visión integral de la situación e incluye todas las derivaciones activas a atención especializada. Es el mapa completo de la intervención con la persona.

**Plan especializado**: gestionado por el profesional de atención especializada. Autónomo en contenido y seguimiento, pero visible para el TSR. El TSR no puede editarlo. Nace como consecuencia de una prestación de derivación en el plan de ASP, lo que crea el vínculo trazable entre ambos niveles.

**Entrada directa (sin plan ASP previo)** — *añadido 2026-09-24*: algunos servicios especializados son una **puerta alternativa de entrada** al sistema, como los CIAM (Centros Integrales de Atención a la Mujer). Sus usuarias pueden tener o no un PISO previo; idealmente se integrarán en ASP, pero no es requisito. Por eso un tipo de plan puede marcarse con `admite_entrada_directa` (en `tipos_plan`, configurable desde `TipoPlanResource`):

- Con `admite_entrada_directa = true` (p. ej. el tipo `pia` del CIAM), un plan `especializado` de ese tipo puede crearse con `plan_asp_id = null`.
- Con `admite_entrada_directa = false` se mantiene la regla general: el plan especializado nace de una derivación y requiere `plan_asp_id`. Un plan `especializado` sin tipo de plan (`tipo_plan_id = null`) tampoco admite entrada directa.
- Si una usuaria con un plan de entrada directa recibe después un PISO, el plan de entrada directa **no** se vincula retroactivamente: ambos conviven como planes independientes de la misma Historia Social.
- La regla la aplica el modelo (`PlanDeIntervencion::verificarOrigenPlanEspecializado()`, en el hook `saving`, lanza `DomainException`) y el invariante INV-02 de `DemoInvariantChecker`, que ignora los tipos con entrada directa. Antes de este cambio la exigencia de `plan_asp_id` solo existía en ese invariante de demo: no había regla en modelo, Policy ni base de datos.

**Tipos de plan por tipo de centro** — *añadido 2026-11-12* (`docs/modulo-tipo-centro.md` §6.2): al abrir un plan solo se ofrecen los tipos de plan del tipo del centro (menos las exclusiones del centro, si el tipo lo permite), y `PlanDeIntervencionService` rechaza cualquier otro. Las fichas de valoración siguen la misma regla (sin fichas en el tipo, están todas). Ambos se leen con `ConfiguracionEfectivaCentro`.

Una Historia Social puede tener varios planes activos simultáneamente, cada uno con su responsable y su ciclo de vida independiente.

**Varios tipos de plan y plan principal** — *añadido 2026-11-14, fase 3 (F3-1)*: en un mismo ámbito y centro puede haber varios tipos de plan (en ASP, el PISO, un plan psicológico, un plan socioeducativo…), cada uno con su responsable; quien abre el plan elige el tipo entre los que ofrece el centro. Uno de los tipos de ASP es el **plan principal** (`tipos_plan.es_principal`, el PISO): como máximo uno activo por historia, lo gestiona el TSR y es el origen de las derivaciones. Una historia tiene como máximo un plan vigente (borrador o activo) de cada tipo: lo comprueba `PlanDeIntervencionService` y lo garantiza el índice único parcial `planes_intervencion_un_vigente_por_tipo`. `tipo` (`general_asp`/`especializado`) se deriva del ámbito del tipo de plan en el modelo y un valor incoherente lanza `DomainException`; **nada decide «es el PISO» por `tipo`**, sino por el tipo principal (`PlanDeIntervencion::esPrincipal()`, scope `principal()`). Un plan nuevo de una persona exige tipo de plan.

**Centro del plan y apertura** — *añadido 2026-11-14, fase 3 (F3-2, A2)*: todo plan tiene `centro_id`, el centro donde se abre, que debe ofrecer su tipo de plan. `PlanDeIntervencionService::crear()` aplica las reglas: el plan principal solo en el centro de la historia y lo abre el profesional de referencia vigente o la supervisión de ese centro (sin referencia vigente, cualquier profesional adscrito); los demás planes de ASP y los especializados con entrada directa, cualquier profesional adscrito al centro que los ofrece, que queda como responsable; un especializado sin entrada directa solo nace de una derivación (§5.7).

**«+ Abrir plan» en la Historia Social** — *añadido 2026-11-27, usabilidad U1*: el botón solo aparece si hay algún tipo de plan que el usuario pueda abrir para esa persona en su centro activo (y nunca en modo lectura). La regla de A1.5 está en un solo sitio, `Modules\Intervencion\Services\Planes\TiposPlanAbribles::para(historia, centro)`: los tipos del centro menos los que ya tienen un plan vigente en la historia, el principal si el centro no es el de la historia y los especializados sin entrada directa. La usan la Historia Social (`CiudadanoPage::puedeAbrirPlan`) y la pantalla de creación (`PlanPage::tiposPlanes()`), que solo ofrece esos tipos; quien llega a la creación sin ninguno ve el aviso y «Volver a la Historia Social».

**Recursos prescritos en la Historia Social** — *añadido 2026-11-27, usabilidad U2*: la banda muestra cada prescripción en curso como «*recurso* · *estado*» (la actividad o la colección de plazas; si no, la prestación). Cada una abre una modal de resumen: prestación, destino y su centro, plaza, estado, posición en la lista de espera, fechas, plan (con enlace si se puede ver), compromiso, quién la prescribió y notas. La cancelación está en la modal, con **motivo obligatorio** (al menos 10 caracteres), y es una actuación: exige `PrescripcionPolicy::cancel` (ver la Historia Social de la persona y poder actuar en el centro activo, RN-15) al mostrar el botón y al ejecutarla; en modo lectura la modal se abre sin el botón. La cancelación la hace `PrescripcionService::cancelar()` en una transacción (plaza, lista de espera, inscripción de la sesión) y queda en la auditoría con su resumen («Canceló la prescripción de “…”»).

**Acceso del equipo del plan** — *añadido 2026-11-14, fase 3 (F3-3, F3-4)*: el personal adscrito al centro de un plan en curso de la persona (y quien tiene rol `intervencion` con ese centro en su ámbito) ve sus planes y lee su Historia Social completa aunque sea de otro centro (`AmbitoUsuario::leePorPlan()`); no gestiona la ficha. Editan un plan su responsable, quien supervisa su centro (con rol `intervencion`) y, en el plan principal, el profesional de referencia vigente: el TSR ve los demás planes y no los edita. Las acciones de escritura de `PlanPage` lo comprueban en el servidor. **`supervision` por sí solo no lee ni edita planes** (decisión del 14 nov 2026; el rol perdió `plan.leer`): la dirección que los necesite tiene además `intervencion`. Personas protegidas: ver RN-17 ampliada en la addenda de Tipo de Centro.

**Documento, seguimiento e instrumentos recomendados (diciembre 2026).** El tipo de plan configura `titulo_documento`, `rotulo_diagnostico`, `valoraciones_en_documento` (`completo`/`referencia`/`ninguno`, por defecto `referencia`), `escalas_en_documento` (`no`/`resultado`) y `periodicidad_defecto`. Las notas de las fichas y la valoración profesional del pase de escala nunca se imprimen. Las fichas de valoración y escalas activas recomendadas se ordenan y auditan mediante `tipo_plan_fichas_recomendadas` y `tipo_plan_escalas_recomendadas`: orientan, no obligan. `InstrumentosPlanService` resuelve los instrumentos visibles junto al diagnóstico y las escalas recomendadas en el seguimiento de entrevista, con los permisos de la Historia Social. La ficha se referencia por su fecha de valoración, o de registro si no consta. Ver `evolucion-planes-fichas-escalas.md` §§3–7 y `modulo-escala.md`.

**Propuesta de protección especial al abrir el plan (DS-2026-12-27-06; implementada el 28 dic 2026).** `propone_proteccion` (desactivado por defecto): mientras el plan es un borrador, propone a quien puede marcar a la persona que valore la protección especial, con motivo. No marca sola ni condiciona el plan (DS-2026-12-27-06). Capacidad configurable por tipo de plan, desactivada por defecto también para tipos existentes. Al abrir un plan de un tipo que la tenga activa, se ofrece al profesional autorizado valorar y marcar la protección de la persona si aún no está protegida. El marcado es una confirmación profesional expresa, individual y con motivo obligatorio, utilizando el circuito y permisos de [Ciudadanía §6.3](modulo-ciudadania.md). No se exige aceptar la propuesta para abrir el plan. No se protege por el mero tipo de plan ni se desprotege al cerrarlo. La capacidad no presupone un municipio, servicio o tipo de plan concreto.

### 5.2 Atributos

- `id`
- `historia_id` (FK)
- `unidad_convivencia_id` (FK nullable — para planes de intervención familiar asignados a la UC. Exactamente uno de `ciudadano_id` (en historia_id→ciudadano) o `unidad_convivencia_id` debe determinar el destinatario del plan)
- `tipo_plan_id` (FK nullable a `tipos_plan` — tipo de plan del catálogo configurable: `piso`, `pia`…)
- `centro_id` (FK nullable a `centros` — centro donde se abre el plan; obligatorio para los planes nuevos, lo exige el servicio de creación. Rellenado el 14 nov 2026 con el centro de la UO de la historia)
- `tipo` (enum: `general_asp`, `especializado`)
- `servicio_especializado_id` (FK, nullable)
- `profesional_responsable_id` (FK)
- `plan_asp_id` (FK, nullable, self-referential — para planes especializados, referencia al plan general del que nacen. Obligatorio en planes `especializado` salvo que su tipo de plan tenga `admite_entrada_directa = true`, ver §5.1)
- `estado` (enum: `borrador`, `activo`, `en_revision`, `cerrado`)
- `fecha_inicio`
- `fecha_firma` (nullable hasta firma)
- `fecha_cierre` (nullable)
- `motivo_cierre` (enum nullable: `negativa_firma` / `consecucion_objetivos` / `cambio_residencia` / `imposibilidad_localizacion` / `fallecimiento` / `fin_intervencion`)
- `objetivos` (texto libre — fase inicial; se prevé evolución a lista estructurada con indicadores medibles en fases posteriores)
- `version` (integer — control de revisiones)
- `created_at`, `updated_at`

**Tipo de plan (`tipos_plan`)** — catálogo configurable desde `TipoPlanResource`: `slug`, `nombre`, `ambito` (`asp` / `especializado`), `admite_entrada_directa` (boolean, default `false`: el plan especializado de este tipo puede existir sin plan ASP previo, ver §5.1), `descripcion`, `activo`, `eliminable`, `es_principal` (boolean: el tipo del plan principal; uno como máximo y de ámbito `asp`, validado en el modelo y por índice único parcial), `sigla` (sigla o nombre corto, opcional). Las pantallas y documentos dicen «{sigla} firmado» o, sin sigla, «{nombre} firmado». «Compromisos de…» usa el nombre de la organización. `TipoPlanSeeder` no escribe `admite_entrada_directa`, para no revertir en una re-ejecución lo configurado en backoffice; marca `asp_general` como principal solo si no hay ya uno (en staging lo es `piso`) y añade los tipos de ASP de ejemplo `asp_psicologico` y `asp_socioeducativo`, ofrecidos por `css_general`.

**Motivos de cierre del plan:**

| Valor | Descripción visible |
|---|---|
| `negativa_firma` | Cerrado por negativa a la firma / falta de colaboración |
| `consecucion_objetivos` | Cerrado por consecución de objetivos |
| `cambio_residencia` | Cerrado por cambio de residencia |
| `imposibilidad_localizacion` | Cerrado por imposibilidad de localizar a la familia |
| `fallecimiento` | Cerrado por fallecimiento |
| `fin_intervencion` | Cerrado por finalización de la intervención |

El cierre del plan siempre requiere seleccionar un motivo. Si el motivo es
`negativa_firma` o `imposibilidad_localizacion`, el sistema muestra un aviso
al TSR indicando que debe quedar constancia en el historial de apuntes.

**Modelo de beneficiarios del plan:**

El plan pertenece a una persona (`historia_id` presente, `unidad_convivencia_id`
null) o a una Unidad de Convivencia (`unidad_convivencia_id` presente,
`historia_id` null). No existe un tercer modelo de "lista de beneficiarios
individuales seleccionados".

Cuando el plan es de una UC, los beneficiarios son implícitamente todos los
miembros activos de la UC en cada momento. Si un miembro entra o sale de la UC
mientras el plan está activo, el TSR actualiza el plan (con motivo si está
firmado) y, si los cambios son sustanciales, genera una nueva versión.

Una persona que sale de la UC pierde el plan de la UC. Si el TSR lo considera
oportuno, puede abrir un plan individual para esa persona.

### 5.3 Firma del plan y condiciones de seguimiento

La sección final del plan agrupa las condiciones de seguimiento y el registro
de firmas. Son las últimas dos subsecciones antes de que el plan pueda activarse.

**Condiciones de seguimiento**

El plan define la periodicidad de revisión acordada entre el TSR y el ciudadano.

| Campo | Tipo | Descripción |
|---|---|---|
| `periodicidad_seguimiento` | enum | `bimensual` / `trimestral` / `cuatrimestral` / `semestral` |
| `observaciones_seguimiento` | text nullable | Acuerdos o matices sobre el seguimiento (ej: "se revisará antes si hay cambio de empleo") |

**Firma**

La firma es presencial y manuscrita. El flujo en la versión actual es:

1. El TSR genera el PDF desde la página del plan y lo imprime.
2. Ambas partes firman en papel durante la entrevista.
3. El TSR marca en el sistema que cada parte ha firmado, registrando la fecha.
4. Cuando ambas firmas están marcadas, el plan puede pasar a estado `activo`.

No se requiere subir el documento escaneado para activar el plan. El módulo [Documentos](modulo-documentos.md) ya ofrece la custodia del PISO firmado escaneado en el plan principal activo, con control de permisos y versiones (sección 4 de esa especificación). No cambia la condición de activación. La extensión de la subida firmada a los demás tipos de plan sigue en BACKLOG.

**Tabla `firmas_plan`**:

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | PK | |
| `plan_id` | FK | |
| `version` | integer | Versión del plan firmada |
| `profesional_firmado` | boolean | El TSR ha firmado en papel |
| `profesional_firmado_en` | timestamp nullable | Fecha en que el TSR marcó su firma |
| `ciudadano_firmado` | boolean | El ciudadano ha firmado en papel |
| `ciudadano_firmado_en` | timestamp nullable | Fecha en que el TSR marcó la firma del ciudadano |
| `metodo_firma` | enum | `manuscrita` (único método activo; `digital_certificada` previsto) |
| `fecha_firma` | date nullable | Fecha de la firma presencial (la registra el TSR) |
| `documento_firmado_id` | FK nullable | Referencia al documento lógico en custodia (véase Módulo Documentos); la subida del PISO firmado utiliza `PisoFirmado` |
| `observaciones_seguimiento` | text nullable | Acuerdos sobre el seguimiento (almacenados aquí por versión) |

El plan no pasa a estado `activo` sin un registro `FirmaPlan` con
`profesional_firmado = true` AND `ciudadano_firmado = true` para la versión
actual (verificado por `PlanDeIntervencion::estaFirmado()`).

### 5.2.1 Objetivos del plan — modelo completo

**Objetivos generales**

Los objetivos generales son comunes a todos los planes del mismo tipo. Se
configuran en el catálogo desde el backoffice (Catálogos → Tipos de plan →
Objetivos) y no están vinculados a ningún área temática. Son el marco de
propósito general del plan.

**Objetivos específicos**

Los objetivos específicos están vinculados a un área temática, que en VIDA360
es exactamente el `TipoFicha` de valoración correspondiente (vivienda, económica,
laboral, jurídica, sanitaria…). La FK `tipo_ficha_id` conecta el objetivo con
la ficha que lo origina.

**Generales y específicos son tipos independientes entre sí.** Un objetivo específico
NO es hijo de un objetivo general: ambos se añaden al plan directamente y se listan
por separado. No existe relación padre-hijo entre ellos.

El flujo de creación de objetivos específicos en el plan es:

1. El TSR incluye una ficha en el diagnóstico del plan (ej: ficha de vivienda).
2. El sistema propone automáticamente los objetivos específicos del catálogo
   vinculados a ese `tipo_ficha_id`.
3. El TSR selecciona cuáles incluir, puede editar su texto, y puede añadir
   objetivos ex-novo escribiendo texto libre.
4. Al incluir un objetivo (del catálogo o ex-novo), se instancia su indicador
   con valoración inicial nula.

**Catálogo de objetivos en backoffice** — tabla `objetivos_catalogo`:

| Campo | Tipo | Descripción |
|---|---|---|
| `tipo_plan_id` | FK | Tipo de plan al que pertenece |
| `nivel` | enum | `general` / `especifico` |
| `tipo_ficha_id` | FK nullable | Solo para específicos: área temática (= tipo de ficha) |
| `texto` | text | Texto del objetivo |
| `activo` | boolean | |
| `orden` | smallint | |

**Indicadores del catálogo** — tabla `indicadores_catalogo`:

| Campo | Tipo | Descripción |
|---|---|---|
| `objetivo_catalogo_id` | FK | Un indicador por objetivo del catálogo |
| `descripcion` | text | Qué se mide |
| `tipo_valoracion` | enum | `conseguido_proceso_no` / `favorable_mantiene_desfavorable` / `si_no` |

**Objetivos en el plan** — tabla `plan_objetivos`:

| Campo | Tipo | Descripción |
|---|---|---|
| `plan_id` | FK | |
| `objetivo_catalogo_id` | FK nullable | Null si el objetivo es ex-novo |
| `nivel` | enum | `general` / `especifico` |
| `tipo_ficha_id` | FK nullable | Área temática (solo para específicos) |
| `texto` | text | Del catálogo (editable) o escrito libremente |
| `estado` | enum | `pendiente` / `en_proceso` / `conseguido` / `abandonado` |
| `orden` | smallint | |

**Indicadores en el plan** — tabla `plan_objetivo_indicadores`:

| Campo | Tipo | Descripción |
|---|---|---|
| `plan_objetivo_id` | FK | |
| `indicador_catalogo_id` | FK nullable | Null si el indicador es ex-novo |
| `descripcion` | text | Del catálogo o escrita libremente |
| `tipo_valoracion` | enum | `conseguido_proceso_no` / `favorable_mantiene_desfavorable` / `si_no` |
| `valoracion_actual` | string nullable | Valor concreto según el tipo |
| `fecha_valoracion` | date nullable | |
| `seguimiento_id` | FK nullable | Si la valoración viene de un seguimiento |

Los valores posibles de `valoracion_actual` según `tipo_valoracion`:
- `conseguido_proceso_no` → `conseguido` / `en_proceso` / `no_conseguido`
- `favorable_mantiene_desfavorable` → `favorable` / `se_mantiene` / `desfavorable`
- `si_no` → `si` / `no`

La distinción entre objetivos del catálogo y ex-novo se resuelve con los campos
nullable: `objetivo_catalogo_id` null + `indicador_catalogo_id` null = creado
libremente por el TSR, sin origen en el catálogo.

**Historial de valoraciones** — *añadido 2026-11-14, fase 3 (F3-7)*: cada valoración de
un indicador, en un seguimiento o al editar el plan, deja una fila en
`plan_indicador_valoraciones` (`plan_objetivo_indicador_id`, `seguimiento_id` nullable,
`valoracion`, `comentario`, `profesional_id`, `fecha`). Es de solo inserción (trigger que
rechaza UPDATE y DELETE): corregir es valorar de nuevo. `valoracion_actual`,
`fecha_valoracion` y `seguimiento_id` del indicador quedan como la última. La escribe
`PlanObjetivoIndicador::registrarValoracion()`; la ficha del plan muestra la evolución.

### 5.4 Versionado y revisiones

El plan no se edita destructivamente. Cuando se modifica, se incrementa `version` y la versión anterior queda archivada. La tabla `RevisionPlan` registra el historial de modificaciones: `plan_id`, `version_anterior`, `version_nueva`, `profesional_id`, `fecha`, `motivo_revision`, `seguimiento_id` (FK nullable — si la revisión tiene origen en un seguimiento concreto).

### 5.5 Modificación del plan como resultado de un seguimiento

Un seguimiento puede concluir con la decisión de modificar el plan. El flujo es:

1. El TSR cierra el seguimiento y marca que requiere revisión del plan.
2. Se crea una nueva versión del plan (`version` incrementa, la anterior queda archivada) con el `seguimiento_id` registrado en `RevisionPlan` como origen trazable.
3. La nueva versión pasa a estado `borrador` hasta obtener la firma de ambas partes.
4. Se genera un nuevo registro `FirmaPlan` para esta versión. El plan no pasa a `activo` hasta que ambas firmas estén recogidas.

### 5.6 Visibilidad entre niveles

Los profesionales con rol de intervención tienen acceso de lectura a los planes de otros profesionales y servicios sobre el mismo ciudadano. Este principio es operativamente crítico: el TSR necesita saber lo acordado con Infancia, y el trabajador social de Infancia necesita ver si el ciudadano percibe una ayuda de comedor gestionada desde ASP. La restricción de acceso como mecanismo de "propiedad" profesional no está soportada por el sistema (ver `principios-vida360.md`, sección 3.4).

### 5.7 Derivación a atención especializada

*Añadido 2026-11-14, fase 3 (F3-5, F3-6).* La derivación es una prestación con vía de acceso
`derivacion` (`prestaciones.via_acceso`), que indica en `tipo_plan_derivacion_id` el tipo de
plan especializado que genera.

1. **Derivar.** El TSR (quien puede editar el plan principal activo) deriva desde el plan
   principal, y si quiere desde un objetivo, eligiendo la prestación de derivación y un centro
   de destino entre los que ofrecen ese tipo de plan. No puede haber otra derivación pendiente
   igual (misma persona, destino y tipo).
2. **Bandeja del destino.** Cae en la bandeja de derivaciones del centro de destino
   (Supervisión → Derivaciones), con persona, centro de origen, TSR, tipo de plan, motivo y
   antigüedad. La identidad de una persona protegida solo la ve la supervisión adscrita al
   destino (RN-19).
3. **Resolver.** La dirección o la supervisión **adscrita** al centro de destino la acepta
   asignando un profesional de intervención del centro (se abre el plan especializado en
   borrador con `plan_asp_id`, centro y responsable) o la rechaza con motivo. Quien derivó o
   la supervisión del centro de origen la anula mientras está pendiente.

Entidad `derivaciones` (`historia_id`, `plan_origen_id`, `plan_objetivo_id`, `prestacion_id`,
`tipo_plan_id` copiado de la prestación, `centro_destino_id`, `motivo` cifrado, `estado`
`pendiente`/`aceptada`/`rechazada`/`anulada`, `derivada_por_id`, `resuelta_por_id`,
`profesional_responsable_id`, `plan_especializado_id`, `motivo_rechazo` y `motivo_anulacion`
cifrados, `resuelta_en`). Historial en `derivacion_eventos` (solo inserción, trigger). Solo
escribe `DerivacionService`, que deja un apunte `derivacion` al derivar y al aceptar y avisa
por `AlertaService` (a la supervisión del destino al derivar; al TSR y al responsable al
aceptar; al TSR al rechazar). La herramienta «Derivación» de la caja de la Historia Social se
retiró: derivar se hace solo desde el plan principal. Los apuntes `derivacion` antiguos se
siguen mostrando. El plan especializado indica «Nace de la derivación del plan principal de
[centro]».

#### 5.7.1 Modalidad encargo profesional

*Añadido 2026-11-25 (`docs/instrucciones-cli/2026-11-encargo-profesional.md`, EP-1 a EP-10;
diseño en `docs/rol-consulta-profesional.md`).* `derivaciones.modalidad` distingue
`plan_especializado` (lo anterior) de `encargo`: un trabajo concreto que el TSR pide a un
profesional de otro centro sin abrir plan especializado, sin prestación ni tipo de plan.

1. **Encargar.** Desde la herramienta «Encargo profesional» de la Historia Social o desde el
   plan principal (opcionalmente desde un objetivo): quien gestiona la historia o edita el plan
   principal, con RN-15. Centro de destino, motivo obligatorio y documentos de la carpeta. Sin
   duplicados pendientes o aceptados al mismo centro.
2. **Asignar.** En la bandeja de derivaciones del destino, la dirección o la supervisión adscrita
   lo acepta asignando un profesional del centro con `derivacion.registrar_resultado` (no abre
   plan) o lo rechaza con motivo.
3. **Trabajar y cerrar.** El profesional lo ve en «Mis derivaciones» (`EncargoPage`): motivo,
   documentos (los del TSR y los que sube él, `AccesoDocumentosEncargo`), cita a la persona en
   sus huecos del centro del encargo (`CitasEncargo`), escribe al TSR con el encargo como
   contexto de mensaje (`TipoContextoMensaje::Encargo`) y cierra con un resultado obligatorio
   (estado `cerrada`, `resultado` cifrado), que queda como apunte `encargo` en la Historia
   Social y avisa al TSR. No lee la Historia ni los apuntes.
   **Actuaciones del encargo** (26 nov 2026, `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`):
   el TSR elige el **área del encargo** (`AreaEncargo`), que decide su caja de herramientas
   (`CajaHerramientasEncargo`). Desde el encargo, el profesional registra anotaciones, fichas de
   valoración, escalas e informes por los servicios compartidos con la Historia
   (`AnotacionService`, `ValoracionService`, `PaseEscalaService`, `InformeService::crearDesdeEncargo`
   con `ContextoActuacion::desdeEncargo()`): quedan con `derivacion_id` y sin plan, y la tarjeta
   del timeline lleva «Encargo · {área} · {centro}». Solo ve lo suyo (`ActuacionesEncargo`); el
   TSR ve las actuaciones de cada encargo en «Encargo profesional» (sin anotaciones privadas
   ajenas) y no recibe aviso por actuación. No se cierra con borradores abiertos (EA-11).
4. **Personas protegidas.** Identidad visible mientras el encargo está aceptado; cerrado, el
   profesional la ve enmascarada con «Solicitar acceso» (EP-7, RN-17 ampliada, RN-18).

Escribe solo `EncargoService` (sobre `DerivacionService`), con eventos en `derivacion_eventos`.

---

## 6. Entidad: SeguimientoPlan

El seguimiento es el registro de una sesión de revisión del Plan de Intervención. Se genera a partir de una entrevista de tipo `seguimiento` y queda vinculado al plan mediante un apunte.

### 6.1 Atributos

- `id`
- `plan_id` (FK)
- `entrevista_id` (FK — la entrevista de seguimiento que lo origina)
- `profesional_id` (FK)
- `fecha`
- `avances` (texto libre — progreso observado respecto a los objetivos del plan)
- `objetivos_cumplidos` (texto libre — objetivos que se consideran alcanzados en este seguimiento)
- `incidencias` (texto libre, nullable — circunstancias relevantes que han afectado al desarrollo del plan)
- `nuevas_prestaciones` (JSON array de IDs del catálogo, nullable — prestaciones iniciadas como resultado de este seguimiento)
- `requiere_revision_plan` (boolean — indica si este seguimiento ha derivado en una modificación del plan)
- `fecha_siguiente_seguimiento` (date, nullable — fijada por el TSR al cerrar el seguimiento)
- `created_at`, `updated_at`

### 6.2 Programación del siguiente seguimiento

Cuando el TSR fija `fecha_siguiente_seguimiento`, el sistema solicita al módulo de Agenda la creación de una cita para esa fecha con el mismo profesional y ciudadano, usando el tipo de slot `entrevista_seguimiento`. La cita se crea en estado `reservado` en el slot correspondiente. Si no existe disponibilidad en esa fecha, el sistema advierte al TSR sin bloquear el guardado del seguimiento.

La integración sigue el mismo mecanismo que cualquier otra cita del sistema: el módulo de Intervención solicita la cita al módulo de Agenda a través de su interfaz interna; no crea registros de agenda directamente.

### 6.2 bis Evaluación de objetivos en el seguimiento

*Añadido 2026-11-14, fase 3 (F3-7).* Al registrar un seguimiento desde la Historia Social
(herramienta Entrevista con «Programar siguiente seguimiento»), se muestran los objetivos
activos del plan en curso con su indicador, la valoración actual y su fecha. El profesional
valora cada indicador (opcional, uno a uno) y, por cada objetivo valorado, se le **propone**
un estado que confirma o cambia: `conseguido` y `si` → conseguido; `en_proceso`,
`se_mantiene` y `favorable` → en proceso; `no_conseguido`, `desfavorable` y `no` → sin
propuesta; `abandonado` siempre a mano. `EvaluacionObjetivosService` guarda el seguimiento,
las valoraciones (con su historial) y los estados en una transacción, junto con la entrevista
y su apunte. Solo registra seguimientos quien puede editar el plan. `objetivos_cumplidos`
sigue como texto libre.

### 6.3 Nuevas prestaciones en el seguimiento

Las prestaciones iniciadas durante un seguimiento se registran como referencias al catálogo (`nuevas_prestaciones`), no como texto libre, para mantener la trazabilidad analítica. Cada prestación referenciada genera el mismo flujo que una prestación iniciada en cualquier otro contexto: se registra en la Historia Social y, si procede, se vincula al expediente administrativo correspondiente.


*Actualizado 2026-11-15 (fase 3 bis, paso 7):* `nuevas_prestaciones` se conserva para los datos existentes, pero la interfaz ya no lo usa. Tras registrar un seguimiento desde la Historia Social aparece «Solicitar prestación» ligado a ese seguimiento: las solicitudes creadas desde él guardan `solicitudes_prestacion.seguimiento_id`. «Solicitar prestación» también está en la caja de herramientas y en cada objetivo del plan, que muestra sus solicitudes y prestaciones de la persona (`docs/modulo-solicitudes-expedientes.md`).
---

## 7. Entidad: Apunte

El apunte es el nodo de conexión de la Historia Social con entidades heterogéneas: entrevistas, documentos, derivaciones, seguimientos o anotaciones sin entidad vinculada. **El apunte pertenece a la Historia Social, no al Plan de Intervención.** Esto permite registrar apuntes desde el primer contacto, antes de que exista un plan. Cuando hay un plan en curso en el momento de crear el apunte, se vincula también a él (campo `plan_id` opcional).

### 7.1 Atributos

- `id`
- `historia_id` (FK — obligatorio; el apunte pertenece a la Historia Social)
- `plan_id` (FK nullable — plan en curso cuando se creó el apunte, si existe)
- `autor_id` (FK al profesional)
- `fecha`
- `tipo` (enum: `entrevista`, `documento`, `derivacion`, `seguimiento`, `anotacion`)
- `apuntable_type` + `apuntable_id` (polimórfico — la entidad concreta vinculada)
- `contenido` (texto, nullable — para anotaciones sin entidad vinculada)
- `visibilidad` (enum: `privada`, `profesionales`, `ciudadano`)
- `cita_id` (FK nullable — cita que atiende el apunte; fase Citas, 2026-09-30)
- `evento_agenda_id` (FK nullable — evento de agenda del que nace, p. ej. una mesa de caso)
- `derivacion_id` (FK nullable — encargo profesional desde el que se registró; con él, `plan_id` es null. También en `fichas`, `pases_escala` e `informes`. Ver §5.7.1)

**Apunte y cita (docs/modulo-citas.md §3.5 y §5):** el primer apunte vinculado completa la cita (una cita puede tener varios). Desde la agenda, *Atender* abre la ficha con la herramienta del tipo de cita y la cita enlazada (`?cita=`); desde la ficha, si la persona tiene cita con el profesional hoy o pendiente de cierre, las herramientas proponen vincularla con la casilla «Vincular a la cita de las HH:MM», marcada por defecto. No se vincula a una cita con incomparecencia o cancelada, salvo supervisión con motivo. El detalle del apunte en el timeline añade la sección *Cita* (origen, solicitud, fecha prevista y real, demora, modo de asignación, reprogramaciones, acompañantes y enlace al historial) o *Coordinación* (evento y convocados); el resumen de la tarjeta no cambia. La herramienta «Solicitar cita» y la casilla «Solicitar cita para ese seguimiento» al programar un seguimiento crean una solicitud en la bandeja de citación del centro.

### 7.2 Tres niveles de visibilidad

**`privada`**: solo visible para el autor. Nunca accesible para otros profesionales, aunque asuman el caso. Es el espacio de trabajo personal del profesional: observaciones preliminares, hipótesis de trabajo, notas de cautela. Siendo esto conocido por todos los profesionales del sistema, cada uno valora conscientemente qué registra como privado y qué registra como visible para quien le suceda. Las anotaciones privadas no se transfieren al cambiar de profesional responsable.

**`profesionales`**: visible para cualquier profesional con acceso a la historia, no para el ciudadano. Es el espacio de trabajo profesional habitual: seguimientos, valoraciones, derivaciones, decisiones técnicas. La mayoría de los apuntes vivirán en este nivel.

**`ciudadano`**: visible también para el ciudadano a través de su carpeta ciudadana (cuando esa integración esté activa). Documentos entregados, acuerdos firmados, prestaciones activas.

### 7.3 Visibilidad ciudadana y derecho de acceso

La visibilidad `profesionales` no equivale a "el ciudadano nunca puede ver esto". Significa que ese contenido no se muestra en la carpeta ciudadana de forma automática. El ciudadano tiene derecho de acceso a su historia social completa si lo solicita formalmente, conforme al RGPD. Ese ejercicio es un proceso administrativo diferente, no una funcionalidad de la plataforma. Esta distinción debe ser conocida por todos los profesionales del sistema.

---

## 8. Decisiones de diseño transversales

### 8.1 Configurabilidad como principio

El modelo de valoración y el modelo de plan no están hardcodeados. Ambos son configurables desde el backoffice para permitir evolución metodológica sin desarrollo. Un sistema hardcodeado para el modelo actual sería deuda técnica desde el primer día.

### 8.2 Coste de la configurabilidad

La configurabilidad tiene un coste real que se asume explícitamente: el frontend debe renderizar formularios dinámicamente a partir de schemas, la validación debe interpretarse en tiempo de ejecución, las migraciones cuando cambia un schema son delicadas, y el backoffice de configuración es en sí mismo una pieza de software no trivial. El retorno —un sistema que sobrevive a cambios metodológicos sin depender del equipo de desarrollo— es positivo en el horizonte temporal de un sistema municipal (10-15 años).

### 8.3 Captura de información: calidad sobre exhaustividad

El sistema prioriza un núcleo mínimo de campos verdaderamente necesarios para decisiones y prestaciones, combinado con notas de texto libre por ficha como espacio de trabajo principal durante la entrevista. El profesional convierte esas notas en estructura al finalizar la sesión. Un JSON con texto rico es recuperable analíticamente; un campo vacío no lo es.

### 8.4 IA como asistente, no como árbitro

Toda funcionalidad de IA en este módulo requiere validación explícita del profesional antes de producir cualquier efecto. El sistema hace siempre visible cuándo una sugerencia proviene de un componente de IA (ver `principios-vida360.md`, sección 3.9).

### 8.5 Integración entre módulos: Intervención y Agenda

El módulo de Intervención no gestiona directamente slots ni citas. Toda solicitud de cita (desde el SIA, desde el cierre de un seguimiento, o desde cualquier otro punto del flujo) se realiza a través de la interfaz del módulo de Agenda. El módulo de Intervención es consumidor de Agenda, nunca escribe en sus tablas directamente. Esto incluye la programación del siguiente seguimiento: `fecha_siguiente_seguimiento` en `SeguimientoPlan` es la intención del profesional; la cita resultante pertenece al módulo de Agenda.

---

## 9. Decisiones pendientes

- **Objetivos ex-novo en UI**: el TSR puede crear objetivos e indicadores fuera
  del catálogo escribiendo texto libre. Al crear un indicador ex-novo, debe
  elegir el tipo de valoración entre los tres definidos. Esta funcionalidad está
  implementada en el modelo (campos nullable) pero la UI del plan debe ofrecer
  el formulario correspondiente. Ver `docs/front/ui-intervencion-plan.md`,
  sección 5 (objetivos).

- **Propuesta automática de objetivos al añadir ficha**: cuando el TSR añade
  una ficha al diagnóstico, el sistema debería proponer automáticamente los
  objetivos específicos del catálogo vinculados a ese `tipo_ficha_id`. Esta
  sugerencia es opcional — el TSR puede ignorarla. Pendiente de implementar
  en el drawer de selección de fichas de `PlanPage`.

- **Modelo de objetivos del plan — evolución futura**: en la fase inicial los objetivos son texto libre. Se prevé incorporar en fases posteriores una lista estructurada de objetivos con indicadores medibles, que permita registrar el progreso de forma cuantitativa y determinar el cierre por objetivos cumplidos de manera más precisa.
- **Pilotaje de la Self-Sufficient Matrix (SSM)**: la arquitectura la soporta como un `tipo_ficha` configurable. La decisión de adopción, pilotaje y formación es organizativa, no técnica.
- **Asistencia de IA durante la entrevista**: se ha evaluado la posibilidad de que la IA analice las notas en tiempo real para sugerir preguntas al profesional y proponer estructura de fichas. Descartado para la fase inicial por complejidad de implementación. Los requisitos de diseño están documentados en el historial de decisiones del proyecto. A retomar cuando el flujo base esté consolidado.
- **Transcripción automática de audio**: evaluada y descartada como flujo estándar. Razones principales: riesgo de inhibición de información sensible por parte del ciudadano al saber que se graba, complejidad del consentimiento informado en contextos de vulnerabilidad, dificultades técnicas con personas con problemas de lenguaje (colectivo frecuente), y coste de mantenimiento de un modelo local con calidad suficiente. Puede reconsiderarse como opción voluntaria para tipos específicos de entrevista en fases posteriores.

---

## 10. Tests funcionales

Los tests de esta sección cubren el comportamiento de modelos, políticas y reglas de negocio implementables en la fase actual. Los tests que dependen de componentes Livewire, de la integración real con Agenda o de decisiones de diseño pendientes están marcados explícitamente con su bloqueo.

Convención de nomenclatura: `TF-INT-XX`. Los tests se ejecutan con:

```bash
php artisan test --filter=Intervencion
```

### Tabla de ejecución — 2026-05-18

| Test | Descripción | Estado |
|---|---|---|
| TF-INT-A01 | Apunte privado invisible para otros en scope | ✅ |
| TF-INT-A02 | Policy deniega view de apunte privado incluso con rol supervisor | ✅ |
| TF-INT-A03 | Apunte de visibilidad profesionales visible para cualquier profesional | ✅ |
| TF-INT-A04 | Solo el autor puede editar su apunte | ✅ |
| TF-INT-A05 | Apunte profesionales no eliminable ni por su autor | ✅ |
| TF-INT-A06 | Apuntes privados no accesibles al reasignar responsable | ✅ |
| TF-INT-A07 | Apunte ciudadano visible para profesionales | ✅ |
| TF-INT-B01 | crearNuevaVersion incrementa version y archiva la anterior | ✅ |
| TF-INT-B02 | crearNuevaVersion crea registro en revisiones_plan | ✅ |
| TF-INT-B03 | crearNuevaVersion registra seguimiento de origen | ✅ |
| TF-INT-B04 | estaFirmado devuelve false sin firmas | ✅ |
| TF-INT-B05 | estaFirmado devuelve false con solo una firma | ✅ |
| TF-INT-B06 | estaFirmado devuelve true con ambas firmas | ✅ |
| TF-INT-B07 | estaFirmado evalúa versión actual, no anteriores | ✅ |
| TF-INT-B08 | Plan borrador no puede activarse sin firma | ✅ |
| TF-INT-B09 | Planes especializados mantienen referencia al plan ASP | ✅ |
| TF-INT-C01 | Seguimiento sin requiere_revision_plan no altera el plan | ✅ |
| TF-INT-C02 | nuevas_prestaciones se almacena y recupera como array | ✅ |
| TF-INT-C03 | solicitarCitaSiguiente existe y no lanza excepción | ✅ |
| TF-INT-C04 | Seguimiento vinculado a su entrevista de origen | ✅ |
| TF-INT-D01 | Ficha almacena y recupera datos como array | ✅ |
| TF-INT-D02 | Ficha con notas y sin datos es válida | ✅ |
| TF-INT-D03 | TipoValoracion devuelve fichas en orden configurado | ✅ |
| TF-INT-D04 | Valoración en borrador puede tener fichas incompletas | ✅ |
| TF-INT-D05 | Entrevista puede existir sin valoración asociada | ✅ |
| TF-INT-E01 | Entrevista sin cita_id es válida | ✅ |
| TF-INT-E02 | Entrevista puede existir sin plan asociado | ✅ |
| TF-INT-E03 | Entrevista de tipo inicial puede generar valoración | ✅ |
| TF-INT-F01 | Registro SIA otra administración no requiere urgencia | ✅ |
| TF-INT-F02 | Scope competenciaMunicipal filtra correctamente | ✅ |
| TF-INT-G01 | TipoFicha con schema JSON inválido no puede guardarse | ✅ |
| TF-INT-G02 | Seeder produce exactamente los registros esperados | ✅ |
| TF-INT-G03 | TipoFicha inactivo no aparece en scope activos | ✅ |

**Estado del módulo:** Implementado (fase 1 — modelos, policies, factories, tests funcionales)
**Tests pasando:** 35/35 · Suite completa: 142 pasando, 0 fallos, 30 incompletos (Agenda)

---

### Grupo A — Visibilidad de apuntes

Estos tests verifican la regla más crítica del módulo: la privacidad estricta de las anotaciones personales. Se verifica tanto a nivel de scope de base de datos como a nivel de política de autorización. Ambos niveles son necesarios; ninguno es suficiente por sí solo.

**TF-INT-A01 ✅ — Apunte privado invisible para otros profesionales en el scope**
- Precondición: profesionales A y B, plan activo
- Acción: A crea apunte con `visibilidad = privada`; se llama a `Apunte::visiblesParaUsuario($idB)`
- Resultado: el apunte no aparece en el resultado; `Apunte::visiblesParaUsuario($idA)` sí lo incluye

**TF-INT-A02 ✅ — La política deniega la visualización de apunte privado a otro profesional**
- Precondición: apunte privado de usuario A
- Acción: `Gate::forUser($usuarioB)->allows('view', $apuntePrivado)`
- Resultado: `false` — incluso si B tiene rol supervisor

**TF-INT-A03 ✅ — Apunte de visibilidad profesionales visible para cualquier profesional**
- Precondición: apunte con `visibilidad = profesionales` creado por A
- Acción: `Apunte::visiblesParaUsuario($idB)`
- Resultado: el apunte aparece

**TF-INT-A04 ✅ — Solo el autor puede editar su apunte**
- Precondición: apunte con `visibilidad = profesionales` de usuario A
- Acción: `Gate::forUser($usuarioB)->allows('update', $apunte)`
- Resultado: `false`; `Gate::forUser($usuarioA)->allows('update', $apunte)` devuelve `true`

**TF-INT-A05 ✅ — Apunte con visibilidad profesionales no es eliminable ni por su autor**
- Precondición: apunte con `visibilidad = profesionales`
- Acción: `Gate::forUser($autor)->allows('delete', $apunte)`
- Resultado: `false`; el mismo apunte con `visibilidad = privada` devuelve `true`

**TF-INT-A06 ✅ — Apuntes privados no se transfieren al reasignar profesional responsable**
- Precondición: plan con profesional responsable A, que tiene dos apuntes: uno privado y uno de visibilidad profesionales
- Acción: se cambia `profesional_responsable_id` del plan a B; se llama a `Apunte::visiblesParaUsuario($idB)` sobre el plan
- Resultado: solo aparece el apunte de visibilidad `profesionales`; el privado no es accesible para B

**TF-INT-A07 ✅ — El scope no filtra apuntes de visibilidad ciudadano para profesionales**
- Precondición: apunte con `visibilidad = ciudadano` en un plan
- Acción: `Apunte::visiblesParaUsuario($idProfesional)`
- Resultado: el apunte aparece — la visibilidad `ciudadano` no restringe el acceso a profesionales, solo amplía el acceso al ciudadano

---

### Grupo B — Versionado e integridad del plan

**TF-INT-B01 ✅ — crearNuevaVersion incrementa version y archiva la anterior**
- Precondición: plan en estado `activo` con `version = 1`
- Acción: `$plan->crearNuevaVersion('Cambio de circunstancias', $profesionalId)`
- Resultado: la instancia devuelta tiene `version = 2` y estado `borrador`; el plan original en BD tiene estado `en_revision`

**TF-INT-B02 ✅ — crearNuevaVersion crea registro en revisiones_plan**
- Precondición: plan activo
- Acción: `$plan->crearNuevaVersion('motivo', $profesionalId)`
- Resultado: existe un registro en `revisiones_plan` con `version_anterior = 1`, `version_nueva = 2`, `profesional_id` y `motivo_revision` correctos

**TF-INT-B03 ✅ — crearNuevaVersion registra el seguimiento de origen cuando se proporciona**
- Precondición: plan activo, seguimiento existente con `requiere_revision_plan = true`
- Acción: `$plan->crearNuevaVersion('motivo', $profesionalId, $seguimientoId)`
- Resultado: el registro en `revisiones_plan` tiene `seguimiento_id` igual al del seguimiento proporcionado

**TF-INT-B04 ✅ — estaFirmado devuelve false sin firmas**
- Precondición: plan con `version = 1`, sin registros en `firmas_plan` para esa versión
- Acción: `$plan->estaFirmado()`
- Resultado: `false`

**TF-INT-B05 ✅ — estaFirmado devuelve false con solo una firma**
- Precondición: `FirmaPlan` con `version = 1`, `firma_ciudadano` rellena, `firma_profesional` nula
- Acción: `$plan->estaFirmado()`
- Resultado: `false`

**TF-INT-B06 ✅ — estaFirmado devuelve true con ambas firmas en la versión correcta**
- Precondición: `FirmaPlan` con `version = 1`, ambos campos de firma rellenos
- Acción: `$plan->estaFirmado()`
- Resultado: `true`

**TF-INT-B07 ✅ — estaFirmado evalúa la versión actual, no versiones anteriores**
- Precondición: plan en `version = 2`; existe `FirmaPlan` con `version = 1` con ambas firmas, pero no hay `FirmaPlan` para `version = 2`
- Acción: `$plan->estaFirmado()`
- Resultado: `false` — la firma de una versión anterior no valida la nueva versión

**TF-INT-B08 ✅ — Un plan borrador no puede tener estado activo sin firma**
- Precondición: plan en estado `borrador`
- Acción: intentar establecer `estado = activo` directamente sin llamar a `crearNuevaVersion` ni registrar firma
- Resultado: el modelo lanza una excepción o la validación impide el cambio de estado (según el mecanismo de protección elegido en la implementación)
- *Nota: este test asume que el modelo implementa protección de estado. Si la protección es solo a nivel de UI, anotar como limitación.*

**TF-INT-B09 ✅ — Planes especializados mantienen referencia al plan ASP de origen**
- Precondición: plan general ASP activo
- Acción: crear un plan especializado con `plan_asp_id` apuntando al plan ASP
- Resultado: `$planEspecializado->planAsp` devuelve el plan ASP; `$planAsp->planesEspecializados` incluye el plan especializado

---

### Grupo C — Seguimiento

**TF-INT-C01 ✅ — Seguimiento sin requiere_revision_plan no altera el estado del plan**
- Precondición: plan activo en `version = 1`
- Acción: crear `SeguimientoPlan` con `requiere_revision_plan = false`
- Resultado: el plan mantiene `version = 1` y estado `activo`; no existe ningún registro nuevo en `revisiones_plan`

**TF-INT-C02 ✅ — nuevas_prestaciones se almacena y recupera como array**
- Precondición: ninguna
- Acción: crear seguimiento con `nuevas_prestaciones = [1, 4, 7]`; recuperar de BD
- Resultado: `$seguimiento->nuevas_prestaciones` es un array PHP `[1, 4, 7]`, no una cadena JSON

**TF-INT-C03 ✅ — solicitarCitaSiguiente existe y es callable sin excepción**
- Precondición: seguimiento con `fecha_siguiente_seguimiento` rellena
- Acción: `$seguimiento->solicitarCitaSiguiente()`
- Resultado: no lanza excepción; el método existe y es un stub documentado

**TF-INT-C04 ✅ — Seguimiento queda vinculado a su entrevista de origen**
- Precondición: entrevista de tipo `seguimiento`, plan activo
- Acción: crear `SeguimientoPlan` con `entrevista_id` de la entrevista
- Resultado: `$seguimiento->entrevista` devuelve la entrevista correcta; `$entrevista->seguimientoPlan` devuelve el seguimiento

---

### Grupo D — Valoración y fichas

**TF-INT-D01 ✅ — Ficha almacena y recupera datos como array**
- Precondición: tipo de ficha con schema válido, valoración existente
- Acción: crear `Ficha` con `datos = ['ingresos_mensuales_hogar' => 850, 'numero_personas_dependientes' => 3]`; recuperar de BD
- Resultado: `$ficha->datos` es un array PHP con esos valores

**TF-INT-D02 ✅ — Ficha con notas y sin datos es válida**
- Precondición: valoración existente
- Acción: crear `Ficha` con `notas = 'El ciudadano comenta que...'` y `datos = null`
- Resultado: la ficha se guarda sin errores; `$ficha->completada` es `false`

**TF-INT-D03 ✅ — TipoValoracion devuelve sus fichas en orden configurado**
- Precondición: tipo de valoración con tres fichas asociadas en orden 2, 0, 1
- Acción: `$tipoValoracion->tipoValoracionFichas()->orderBy('orden')->get()`
- Resultado: las fichas aparecen en orden ascendente de `orden`

**TF-INT-D04 ✅ — Valoración en borrador puede tener fichas incompletas**
- Precondición: tipo de valoración con dos fichas, una obligatoria
- Acción: crear valoración con estado `borrador`; crear solo la ficha no obligatoria
- Resultado: la valoración se guarda sin errores en estado `borrador`

**TF-INT-D05 ✅ — Una entrevista puede existir sin valoración asociada**
- Precondición: ninguna
- Acción: crear entrevista de tipo `informativa` sin crear valoración
- Resultado: `$entrevista->valoracion` devuelve `null`; la entrevista existe correctamente

---

### Grupo E — Entrevista

**TF-INT-E01 ✅ — Entrevista sin cita_id es válida**
- Precondición: historia social existente, profesional
- Acción: crear entrevista con `cita_id = null`
- Resultado: la entrevista se guarda sin errores

**TF-INT-E02 ✅ — Entrevista puede existir sin plan asociado**
- Precondición: ninguna
- Acción: crear entrevista con `plan_intervencion_id = null`
- Resultado: la entrevista se guarda sin errores; `$entrevista->planDeIntervencion` devuelve `null`

**TF-INT-E03 ✅ — Entrevista de tipo inicial puede generar valoración**
- Precondición: entrevista de tipo `inicial`, tipo de valoración existente
- Acción: crear `Valoracion` con `entrevista_id` de la entrevista
- Resultado: `$entrevista->valoracion` devuelve la valoración; `$valoracion->entrevista` devuelve la entrevista

---

### Grupo F — Contacto SIA

**TF-INT-F01 ✅ — Registro SIA con clasificacion otra_administracion no requiere urgencia**
- Precondición: ninguna
- Acción: crear `SiaContacto` con `clasificacion = otra_administracion` y `urgencia = null`
- Resultado: el registro se guarda sin errores

**TF-INT-F02 ✅ — Scope competenciaMunicipal filtra correctamente**
- Precondición: tres registros SIA: dos con `competencia_municipal`, uno con `otra_administracion`
- Acción: `SiaContacto::competenciaMunicipal()->count()`
- Resultado: devuelve 2

---

### Grupo G — Integridad de configuración

**TF-INT-G01 ✅ — TipoFicha con schema JSON inválido no puede guardarse**
- Precondición: ninguna
- Acción: intentar crear `TipoFicha` con `schema = 'esto no es json{'`
- Resultado: falla con error de validación antes de llegar a BD

**TF-INT-G02 ✅ — El seeder produce exactamente los registros esperados**
- Precondición: BD limpia
- La valoración de ejemplo usa las fichas generales.
- Acción: `FichasGeneralesSeeder` y `EjemploValoracionAsp`
- Resultado: 3 fichas de valoración, sin cambiar las existentes, enlazadas en orden, con la primera obligatoria.

**TF-INT-G03 ✅ — TipoFicha inactivo no aparece en scopes de fichas activas**
- Precondición: dos tipos de ficha, uno con `activo = false`
- Acción: `TipoFicha::activos()->get()`
- Resultado: solo aparece el tipo de ficha activo

---

### Tests pendientes de implementación futura

Los siguientes tests están definidos pero no pueden ejecutarse en la fase actual por las razones indicadas.

**TF-INT-PEND-01 — Flujo completo inicial: SIA → cita → entrevista → valoración**
- Bloqueado por: componentes Livewire operativos no implementados en fase actual

**TF-INT-PEND-02 — Flujo de seguimiento desde interfaz: entrevista → seguimiento → programación cita siguiente**
- Bloqueado por: componentes Livewire + integración real con módulo Agenda (`solicitarCitaSiguiente` es stub)

**TF-INT-PEND-03 — Modificación de plan tras seguimiento genera nueva firma requerida**
- Bloqueado por: componentes Livewire + flujo de firma no implementado en fase actual

**TF-INT-PEND-04 — Visibilidad ciudadano en carpeta ciudadana**
- Bloqueado por: módulo de carpeta ciudadana no implementado

**TF-INT-PEND-05 — Objetivos del plan con estructura de indicadores medibles**
- Bloqueado por: decisión de diseño pendiente (sección 9, modelo de objetivos — evolución futura)

**TF-INT-PEND-06 — SSM como tipo de ficha configurable y su integración en el flujo de valoración**
- Bloqueado por: decisión organizativa pendiente (sección 9, pilotaje SSM)

---

*Documento elaborado en fase de diseño conceptual. Versión inicial: marzo 2026.*
