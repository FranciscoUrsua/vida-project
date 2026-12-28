# Módulo: Ciudadanía — VIDA 360

Ciudadano en VIDA 360 es toda persona que interactúa con el sistema, independientemente de la intensidad de esa interacción. Incluye desde quien se inscribe puntualmente en una actividad de un centro hasta quien tiene un expediente de intervención social activo con TSR asignado. El registro en VIDA genera siempre un identificador único interno, pero no implica necesariamente la apertura de una
situación social ni de una Historia Social — esas capas se activan por decisión profesional explícita en contextos predefinidos.

El ciudadano es la unidad de continuidad del sistema: una misma persona puede ser primero asistente ocasional a actividades de un Centro, después beneficiaria de prestaciones y más delante titular de un expediente de intervención activo. El identificador nunca cambia; las capas de datos que se activan sobre él sí pueden cambiar a lo largo del tiempo.
---

## 1. Principios rectores del módulo

**Identidad única:** cada persona tiene un único registro en VIDA, independientemente de cuántos servicios utilice, cuántos profesionales la atiendan o cuántos sistemas legacy hayan gestionado sus datos anteriormente. El ciudadano es el libro; los servicios, los capítulos escritos por distintos autores.

**El pasado es inmutable:** ningún dato histórico se sobrescribe. Los cambios generan nuevas versiones; los errores se corrigen con trazabilidad explícita. En cualquier momento es posible reconstruir la situación de una persona en una fecha concreta.

**Cifrado en aplicación:** se aplica el principio 4.10 de `principios-vida360.md`. La implementación concreta y la revisión de cobertura pendiente se describen en §7.1.

**Separación de capas de datos:** los datos del ciudadano se organizan en capas con distintos niveles de acceso. Ver sección 2.

**Sin valores hardcodeados:** los tipos de documento, tipos de relación, contextos de alta, requisitos de campos y colectivos de excepción son configurables desde el backoffice.

---

## 1.1 Espectro de registro: del ciudadano ocasional al expediente activo

No todo ciudadano registrado en VIDA tiene el mismo perfil de datos ni el mismo recorrido. El campo `contexto_alta` determina qué datos son obligatorios en el momento del registro, qué capas se activan automáticamente y qué operaciones son posibles sobre ese registro.

Se definen los siguientes contextos de alta, configurables desde el backoffice:

| Contexto | Quién lo usa | Datos mínimos requeridos | Situación social (Capa 2) | Historia social (Capa 3) |
|---|---|---|---|---|
| `actividad_centro` | Supervisor, TSR, auxiliar | Nombre + contacto básico | No se crea | No se crea |
| `representante` | TSR, tramitación | Nombre + documento | No se crea | No se crea |
| `asp_primera_atencion` | TSR, tramitación | Nombre + domicilio + contacto | Se crea al abrir Historia | Se crea por el TSR |
| `equipo_calle_psh` | TSR de calle | Alias + coordenadas | Se crea al abrir Historia | Se crea por el TSR |
| `circuito_vvg` | TSR, tramitación VVG | Nombre + contacto seguro | Se crea al abrir Historia | Se crea por el TSR |

**Reglas estructurales:**

- El registro de un ciudadano **nunca abre una Historia Social de forma automática**. La apertura de Historia es siempre un acto profesional explícito del TSR (solo rol `intervencion`: tramitación y los demás roles dan el alta pero no abren la historia, desde el alta ni desde la ficha; decisión del 25 nov 2026), en los contextos que lo permiten (`asp_primera_atencion`, `equipo_calle_psh`, `circuito_vvg`). Ese acto puede hacerse en la misma confirmación del alta: al profesional con rol `intervencion` se le ofrece abrirla y quedar como profesional de referencia, con la opción marcada por defecto (ver `docs/front/alta-ciudadano-funcional.md` §4.4).
- Un ciudadano registrado en contexto `actividad_centro` **computa en las estadísticas de personas atendidas** del centro, aunque no tenga Historia Social.
- Su actividad en el sistema (inscripciones, asistencias) queda registrada y es accesible si posteriormente se abre una Historia Social, aportando contexto longitudinal al profesional.
- El caso paradigmático es el de una persona mayor que accede a un Centro de Mayores para actividades (contexto `actividad_centro`, sin Historia), y que con el tiempo puede desarrollar necesidades de dependencia que justifican la apertura de Historia. El identificador de ciudadano es el mismo en todo momento; la actividad acumulada —incluyendo inscripciones y asistencias anteriores— es visible para el TSR cuando se abre la Historia.

**Sobre la Capa 2:** la situación social no se crea en el momento del alta en todos los contextos. En `actividad_centro` y `representante`, el ciudadano existe en la Capa 1 (identificación y contacto) sin Capa 2. La situación social se crea cuando un TSR inicia el proceso de valoración, típicamente en el contexto de apertura de Historia.

---

## 2. Capas de datos del ciudadano

Los datos del ciudadano se organizan en tres capas con distintos niveles de acceso y distintas entidades en el modelo:

### Capa 1 — Identificación y contacto (cabecera)
Nombre, fecha de nacimiento, sexo, domicilio, teléfono, email, documentos de identidad. Accesible para un conjunto amplio de roles: `tramitacion`, `consulta_basica`, `intervencion` y superiores. Es la capa que permite citar a una persona, verificar su identidad o localizarla.

Para `consulta_basica` y `tramitacion` la ficha es accesible **sin ámbito de UO**: pueden abrir la de cualquier ciudadano, tenga o no Historia Social en su UO; el ámbito limita solo la operación (citas, documentos, modificaciones). Implementado en la fase 4 (15 nov 2026; `docs/roles-consulta-basica-tramitacion.md` §2). Personas protegidas: solo con datos desde el centro de su historia o de un plan en curso (F4-1, RN-17).

### Capa 2 — Situación social
Situación familiar, económica, laboral, de vivienda, de salud relevante para la intervención. La situación social refleja el estado del mundo en un momento dado. Es versionada: cada cambio genera una nueva versión con fecha de inicio, y la anterior recibe fecha de fin. 

**No existe para todos los ciudadanos registrados:** solo se crea cuando un TSR inicia un proceso de intervención. Accesible exclusivamente en los términos de los permisos y policies aplicables a situación social, sin deducir acceso de una supuesta jerarquía de roles. Ver `modulo-usuarios-permisos.md`.

> **Nota terminológica:** esta capa no es "la ficha del ciudadano". Los datos de identificación y contacto (nombre, domicilio, teléfono) viven en la Capa 1, en
> la tabla `ciudadanos`, y no tienen nombre de capa propio en la UI — se muestran directamente sin etiqueta. El término "Ficha Social" se reserva para su acepción
> legal (Decreto 51/2023); ver `docs/glosario.md`.

### Capa 3 — Historia social
El conjunto de sucesos: entrevistas, valoraciones, apuntes, planes, seguimientos, derivaciones. La historia recoge eventos, no estados. Con las restricciones adicionales de colectivos especialmente protegidos definidas en `docs/modulo-usuarios-permisos.md`. Accesible con los permisos de Historia Social y las reglas de ámbito y protección que recoge `modulo-usuarios-permisos.md`; la supervisión sin intervención no la abre (R2).

**Sobre la activación de capas según el contexto de alta:** No todos los ciudadanos registrados tienen las tres capas activas. La Capa 1 (identificación) existe para cualquier ciudadano desde el momento del registro. La Capa 2 (situación social) y la Capa 3 (historia social) solo se crean en contextos de intervención activa. Ver sección 1.1 para los contextos de alta y sus implicaciones.

---

## 3. Modelo de datos

### 3.1 Ciudadano (Capa 1)

Entidad central del sistema. Contiene únicamente los datos de identificación y contacto.

```
ciudadanos
- id (autoincremental — identificador único interno, nunca cambia)
- alias (string nullable — nombre operativo para PSH u otros casos sin identificación formal)
- nombre (string encriptado)
- apellido1 (string encriptado)
- apellido2 (string nullable encriptado)
- fecha_nacimiento (date encriptada)
- sexo (string — configurable, no enum cerrado)
- domicilio (text encriptado nullable)
- latitud (decimal nullable)
- longitud (decimal nullable)
- telefono (string encriptado nullable)
- email (string encriptado nullable)
- nivel_identificacion (string: identificado / probable / no_identificado)
- contexto_alta (string — contexto en el que se creó el registro; determina los datos mínimos requeridos y las capas activables. Valores predefinidos: `actividad_centro` / `representante` / `asp_primera_atencion` / `equipo_calle_psh` / `circuito_vvg`. Catálogo ampliable desde el backoffice)
- activo (boolean default true)
- timestamps
- softDeletes
```

**Sobre el campo `alias`:** para personas sin hogar u otros casos sin identificación formal, el alias es el identificador operativo que usan los profesionales ("Juan que duerme en el cajero de la calle X"). No es el nombre legal. Cuando se obtiene la identidad real, el alias se mantiene como referencia histórica pero el registro se enriquece con los datos formales.

**Sobre `nivel_identificacion`:** refleja la confianza en la identidad del registro. `identificado` significa que se ha verificado al menos un documento oficial. `probable` significa que hay datos suficientes para operar pero sin verificación documental. `no_identificado` es el nivel mínimo para PSH sin documentación.

**Sobre coordenadas:** el domicilio siempre incluye coordenadas geográficas (principio 4.15). Para PSH, las coordenadas del lugar habitual de pernocta sustituyen al domicilio.

### 3.2 Identificadores complementarios

```
ciudadano_identificadores
- id
- ciudadano_id (FK)
- tipo (string — configurable: nif / nie / pasaporte / ni_hsu_cm / id_civis / id_legacy_otro...)
- valor (string encriptado)
- fecha_inicio (date)
- fecha_fin (date nullable)
- verificado (boolean default false)
- fuente (string: manual / padron / ciudadano360 / importacion / interoperabilidad)
- observaciones (text nullable)
- timestamps
```

El catálogo de tipos de identificador es configurable desde el backoffice. Un NIF verificado por un profesional que ha visto el documento físico tiene distinto nivel de confianza que un NIF importado de un Excel de un proveedor externo. El campo `verificado` recoge esta distinción.

El historial completo de documentos de identidad queda preservado: cuando alguien pasa de pasaporte a NIE y después a DNI, los tres registros permanecen con sus fechas de vigencia.

### 3.3 Relaciones entre ciudadanos

3.3 Relaciones entre ciudadanos

```
ciudadano_relaciones
- id
- ciudadano_id (FK)
- ciudadano_relacionado_id (FK)
- tipo_relacion (string — configurable desde backoffice)
- fecha_inicio (date)
- fecha_fin (date nullable)
- observaciones (text nullable)
- timestamps
```

El catálogo de tipos_relacion es configurable desde el backoffice. Cada tipo define su recíproco mediante el campo tipo_reciproco: cuando se crea la relación "A es padre de B", el sistema genera automáticamente "B es hijo de A". Las relaciones simétricas (cónyuge, pareja_de_hecho) se reciprocan con el mismo tipo.

Ejemplos del catálogo inicial: cónyuge, pareja_de_hecho, hijo/a, padre/madre, hermano/a, tutor_legal, tutelado, cuidador_principal, persona_cuidada, acogedor, acogido, representante, representado.

La reciprocidad automática la gestiona el trait TieneRelacionesReciprocas aplicado al modelo CiudadanoRelacion. El trait intercepta la creación de una relación y genera el registro inverso en la misma transacción. Si se elimina o cierra (fecha_fin) una relación, el trait aplica el mismo cambio al registro recíproco.

Esta tabla es la fuente única de verdad sobre el vínculo entre dos ciudadanos. No existe ningún otro lugar en el modelo donde se registre el rol de una persona respecto a otra.

**Representación legal:** para las implicaciones de progenitor, tutor legal, curatela representativa o asistencial, defensor judicial, guarda de hecho y representante voluntario, véase `modulo-consentimientos.md` §5 y RN-11. Las medidas con representación llevan alcance por ámbito; sin alcance no se presume representación. Se registra la posible limitación de patria potestad y, cuando proceda, la tutela de entidad pública con órgano, fechas y documentación.

**Dónde se gestionan**: las relaciones se crean y editan en la **ficha del ciudadano** (módulo Ciudadanía, FichaCiudadanoPage), no en la pantalla de intervención. Desde el 30 nov 2026 (páginas grandes, fase 3) el bloque es el componente `Modules\Ciudadania\Http\Livewire\RelacionesPersona` (`ciudadania.relaciones-persona`): en la ficha, con gestión; en la Historia Social, con `soloLectura` (representante, «Ver todas las relaciones» y sus modales, sin alta ni cierre). Las escrituras van a `Modules\Ciudadania\Services\RelacionCiudadanoService` (tipo activo, sin duplicados y rechazo de cualquier escritura sobre un protegido que no se puede ver). Tras cada cambio emite `relaciones-cambiadas`. Las razones:
- Las crea, edita y cierra quien tiene `ciudadano.editar_relaciones` (`intervencion`, `tramitacion` y `consulta_basica`; fase 4), sin necesitar a un trabajador social, con la regla de operación de la Capa 1: en su ámbito o sobre una persona sin historia (`CiudadanoPolicy::editarRelaciones()`). Fuera de él, solo lectura.
- Tienen utilidad administrativa y de comunicación más allá del diagnóstico social (p. ej., saber quién es el representante legal de un ciudadano a efectos de notificaciones). 
- La pantalla de intervención ya tiene suficiente densidad funcional.

#### UI en la ficha — panel Relaciones:

- Lista de relaciones vigentes del ciudadano: [tipo] → [nombre del ciudadano relacionado], con enlace a la ficha del relacionado.
- Las relaciones cerradas (con fecha_fin) se muestran colapsadas bajo "Ver historial".
- Botón "+ Añadir relación" visible solo para usuarios con ciudadano.editar.
- Al añadir: modal con tres campos — tipo de relación (select del catálogo tipos_relacion), ciudadano relacionado (buscador inline), fecha de inicio. Fecha de fin opcional.
- Al hacer clic en una relación vigente: modal de edición con opción "Cerrar relación" (establece fecha_fin = hoy).
- La relación recíproca generada automáticamente aparece en la ficha del otro ciudadano sin ningún marcador especial: el usuario simplemente observa que el sistema ha completado el vínculo por él.

### 3.4 Unidad de convivencia

La unidad de convivencia tiene identidad propia porque es la unidad de referencia para el cálculo de prestaciones económicas y para la intervención familiar. No es simplemente un grupo de relaciones — es una entidad con domicilio, fechas de vigencia y composición propia.

```
unidades_convivencia
- id
- domicilio (text encriptado)
- latitud (decimal nullable)
- longitud (decimal nullable)
- fecha_constitucion (date)
- fecha_disolucion (date nullable)
- observaciones (text nullable)
- timestamps
- softDeletes

unidad_convivencia_miembros
- id
- unidad_convivencia_id (FK)
- ciudadano_id (FK)
- fecha_inicio (date)
- fecha_fin (date nullable)
- fuente (string: manual / padron / importacion)
- verificado (boolean default false)
- timestamps
```

**Sobre cuándo crear una unidad de convivencia:** un ciudadano se da de alta siempre sin unidad de convivencia. La unidad se crea únicamente cuando es relevante modelar la convivencia, en estos casos:
- Al dar de alta a un conviviente para vincularlo al caso del ciudadano.
- Al tramitar una prestación económica que requiere conocer la composición e ingresos del hogar.
- Cuando la intervención es de carácter familiar, no individual.

**Sobre el rol dentro de la unidad:** la unidad de convivencia no registra el rol de cada miembro. Quién es hijo de quién, quién es tutor de quién, se lee de ciudadano_relaciones.

**Sobre la titularidad y los planes:** no existe un "titular de la unidad". Los Planes de Intervención y las prestaciones se asignan siempre a personas concretas, nunca a la unidad.

Un ciudadano puede pertenecer a más de una unidad de convivencia a lo largo del tiempo, y excepcionalmente a más de una simultáneamente (menores con custodia compartida).

Los miembros importados desde el padrón se marcan con fuente: padron y verificado: false hasta confirmación del profesional.

**Dónde se gestiona:** en la Historia Social, con la policy `update` del titular; desde el 10 dic 2026 también en la ficha y el alta, con `CiudadanoPolicy::gestionarConvivencia` (regla de `editarRelaciones`: permiso `ciudadano.editar_relaciones`, ámbito y RN-17). En ambos casos se exige poder actuar en el centro (RN-15/R1). La composición registrada no equivale por sí misma a una residencia verificada: los datos del padrón llegan sin verificar (PAD-7). El plan la muestra en solo lectura.

El bloque común es `Modules\Ciudadania\Http\Livewire\UnidadConvivenciaPanel` (`ciudadania.unidad-convivencia-panel`), con las superficies `historia`, `ficha` y `plan`. La gestión se ofrece en las dos primeras cuando la policy la permite, nunca en el plan. El servidor rechaza las operaciones no autorizadas. Las escrituras van a `UnidadConvivenciaService`; se emite `uc-cambiada` y se escucha `relaciones-cambiadas` para refrescar el tipo de relación.

### 3.5 Situación social (Capa 2)

> **Datos sociodemográficos (27 nov 2026):** no van en `ciudadano_fichas`, sino en las **fichas de la persona** del módulo de Intervención (`TipoFicha` de uso `persona`, `fichas.ciudadano_id`; `modulo-intervencion.md` §4.5). En la ficha del ciudadano aparece una tarjeta por tipo («Datos sociodemográficos» y los que se configuren) con la situación vigente, fecha y autor, «Registrar»/«Actualizar»/«Continuar borrador» e historial (`Modules\Intervencion\Http\Livewire\FichasPersona`). La ven quienes tienen `ciudadano.leer_fichas_persona` (intervención, supervisión, consulta básica) y registran quienes tienen `ciudadano.registrar_fichas_persona` (intervención, consulta básica). Con una persona protegida, la consulta básica no la ve. Todo es voluntario y cada campo admite «No desea contestar».

Los registros de situación social reflejan el estado del mundo en un momento dado. Son versionados: cada cambio genera una nueva versión.

> **Clase PHP:** `CiudadanoSituacion` (renombrada desde `CiudadanoFicha`). La tabla en base de datos mantiene el nombre `ciudadano_fichas` por compatibilidad con migraciones existentes, pero toda referencia en código nuevo debe usar `CiudadanoSituacion`.

```
ciudadano_fichas
- id
- ciudadano_id (FK)
- tipo_ficha (string configurable: economica / familiar / vivienda / salud / laboral...)
- datos (jsonb encriptado — estructura variable según tipo de ficha)
- version (integer)
- fecha_inicio (date)
- fecha_fin (date nullable)
- profesional_id (FK — quién registró esta versión)
- tipo_actualizacion (string: modificacion / correccion)
- motivo_correccion (text nullable — obligatorio si tipo_actualizacion = correccion)
- timestamps
```

**Sobre el campo `tipo_actualizacion`:** distingue dos naturalezas de cambio:
- `modificacion`: la situación real ha cambiado. El dato anterior era correcto en su momento y se preserva como versión histórica válida.
- `correccion`: el dato anterior era incorrecto. Se preserva con una marca de error y la referencia a quién lo corrigió, cuándo y por qué, pero no se trata como historial válido de la situación real.

**Sobre la estructura de `datos`:** cada tipo de ficha tiene su esquema propio almacenado en el backoffice. El campo `jsonb` permite flexibilidad sin proliferación de tablas. Los esquemas de ficha son configurables y versionables.

---

## 3.6 Cabecera de la persona

> *Añadido el 2026-11-30. Instrucciones: `docs/instrucciones-cli/2026-11-cabecera-persona.md` (C1–C8, confirmadas por el Delegado Digital el 30 nov 2026).*

Pantalla común y sencilla que se abre por defecto al seleccionar a una persona (`Modules\Ciudadania\Http\Livewire\CabeceraPersonaPage`, ruta `/persona/{ciudadano}`, `ciudadania.ciudadano.cabecera`). Sirve para resolver de un vistazo una consulta rápida, comprobar un dato o verificar que es la persona buscada, y lleva a la ficha, a la Historia Social, a los planes o a dar cita. Los datos los reúne `Modules\Ciudadania\Services\CabeceraPersona::para()` en un DTO inmutable (`CabeceraPersonaDatos`), sin modelos.

- **Para todos los roles con acceso a personas** (C1): muestra lo mismo a todos; solo cambian los botones. Nada reservado de la Historia Social ni de los planes: ni apuntes, ni valoraciones, ni objetivos, ni motivos o tipos de cita, ni prestaciones.
- **Contenido** (C2): nombre, fecha de nacimiento y edad; documento con «Verificado»/«Sin verificar»; dirección con verificación de residencia; teléfono; correo; representante legal (relaciones vigentes de tipo «Representante» o «Tutor/a legal»: nombre y relación); colectivos; centro asignado por tipo y centros en que está inscrita; profesional de referencia (nombre y puesto: el cargo del profesional); estado de la Historia Social; planes vigentes (solo el tipo); próxima cita confirmada (fecha, hora, centro, profesional y su puesto). Sin relaciones ni unidad de convivencia. Los datos que faltan se dicen en gris («Sin teléfono», «Sin planes vigentes»…).
- **Colectivos calculados** (C3, `Modules\Ciudadania\Support\ColectivosCalculados`): «Mujer» (sexo `F`), «Menor» (menos de 18) y «Mayor de 65». Nunca violencia de género: no se lee `es_vvg`.
- **CIAM con normalidad** (C4): sus centros, profesionales, citas y planes se muestran como los demás.
- **Menores** (C5): nombre solo con iniciales («J. P. G.») y nada de su fecha de nacimiento, edad, documento, dirección, teléfono ni correo; el servicio no los mete en el DTO. En su lugar, el bloque «Padre, madre o tutor» con los representantes vigentes (tipos con implicación funcional representante, tutor legal o progenitor —«Padre/Madre», implicación añadida el 30 nov 2026—), con documento, dirección, teléfono y correo; sin ninguno, «Sin padre, madre o tutor registrado».
- **Botones** (C6), cada uno solo si el usuario pasaría la comprobación de la pantalla de destino: «Ficha de datos» (`CiudadanoPolicy::view`), «Historia Social» (rol `intervencion` y `HistoriaSocialPolicy::view`, como la ruta), un botón por plan vigente (rol `intervencion` y `PlanDeIntervencionPolicy::view`) y «Dar cita» (centro activo y `SolicitudCitaPolicy::verBandeja`, como `CitaDirectaPage`; lleva a `agenda.citas.nueva?ciudadano={id}`). El rol `intervencion` no tiene `citas.gestionar`: el TS pide la cita desde la Historia Social y no ve «Dar cita».
- **Destino por defecto** (C7): el buscador, el alta («Ir a la persona»), Mis casos, la bandeja de asignaciones, el encargo, Recursos, el modal de plazas y los nombres de personas relacionadas y convivientes llevan a la cabecera. Los enlaces con propósito concreto (atender una cita, abrir un plan, volver a la Historia, ver un apunte, el contexto de un mensaje) no cambian. La ficha y la Historia Social tienen «Volver a la persona».
- **Protección y auditoría** (C8): una persona protegida que la policy no deja ver (RN-17) se muestra enmascarada, sin ningún dato ni botón, con «Solicitar acceso» (RN-18, `ResolucionAccesoProtegido::solicitar()`); cualquier otra denegación es un 403, como en la ficha. Un representante protegido que no se puede ver sale como «Representante con protección especial». La apertura se audita como la ficha, con `contexto['pantalla'] = 'cabecera'`.

## 4. Flujo de alta de ciudadano

El alta de un ciudadano sigue un flujo estructurado que garantiza la unicidad del registro y la calidad de los datos.

`consulta_basica` también puede dar altas, con el mismo control de duplicados (fase 4: el rol tiene `ciudadano.crear`). `AltaCiudadano` autoriza con `CiudadanoPolicy::create` al abrirse y al guardar, así que supervisión sola ya no da altas.

El contexto se determina conforme a los permisos y las excepciones disponibles; no hay una pantalla inicial separada de selección de servicio. El flujo de la interfaz es:

1. Búsqueda previa en VIDA por documento o datos personales, con normalización y detección de duplicados (§5). Revisar candidatos antes de crear otro registro.
2. Verificación de padrón, cuando procede, o excepción permitida (§7.3 y §6.4). No consultar el padrón en el supuesto VVG; para PSH se aplica el tratamiento previsto cuando hay documento. La precarga de Ciudadano360 es una integración futura, no un paso del alta actual.
3. Datos del ciudadano: completar o revisar los datos precargados, identidad y contacto. Guardar con el control de duplicados correspondiente y origen/verificación de datos según §7.3.
4. Si procede, paso de convivientes del padrón: solo se incorporan los seleccionados con su relación. Los demás no se guardan. Se registra la auditoría.
5. Confirmación: primera demanda si procede y opción desmarcable de abrir la Historia Social para quien puede abrirla, marcada inicialmente en ese caso. Se aplican las reglas de asignación, centro y requisitos; si la apertura no procede, el alta del ciudadano no se deshace. «Ir a la persona» abre la cabecera común (§3.6), «Crear una cita ahora» sigue el circuito autorizado de Citas y «Solo guardar y volver a la búsqueda» finaliza el alta.

La apertura de Historia Social, inscripción y otros actos posteriores son actuaciones diferentes, sujetas a sus propios permisos.

---

## 5. Motor de matching e identidades

### 5.1 Normalización de entrada

Antes de cualquier búsqueda de duplicados, los datos identificativos se normalizan:

- Nombres propios completos, sin abreviaturas ("María", no "Mª"; "José", no "J.")
- Documentos de identidad en forma canónica (L4, 28 nov 2026): mayúsculas, sin espacios, guiones, puntos ni barras, sea cual sea el tipo (`X1234567L`, `12345678Z`). `NormalizadorCiudadano::documentoCanonico()` es el único normalizador: `CiudadanoIdentificador` guarda así el valor (alta, ficha y cualquier otro punto de escritura) y `CiudadanoIdentificador::hashDe()` calcula el hash sobre esa forma en minúsculas, así que las búsquedas exactas (buscador, citas, matching y cita externa) encuentran el documento se escriba como se escriba. Se muestra tal como se guarda. La migración `2026_11_28_100003` llevó los existentes a la forma canónica
- Teléfonos con prefijo internacional, sin espacios ni guiones
- Emails en minúsculas
- Fechas en formato ISO

La normalización la ejecuta la clase `NormalizadorCiudadano` en la capa de aplicación, invocada antes de cualquier inserción o actualización.

### 5.2 Algoritmo de matching

El motor de matching combina campos con distinto peso para calcular un score de similitud:

| Condición | Peso |
|---|---|
| Documento de identidad exacto | Muy alto — bloquea creación |
| Fecha de nacimiento + apellidos similares | Alto |
| Teléfono o email exacto | Alto |
| Nombre similar + fecha de nacimiento | Medio |
| Solo nombre similar | Bajo |

La similitud de cadenas de texto (para nombres con erratas o variaciones) se calcula con algoritmos **Jaro-Winkler** o **Levenshtein**, disponibles en PHP y en PostgreSQL. No se usa IA para este proceso: los algoritmos deterministas son suficientes y más auditables.

**Para ciudadanos PSH sin documentación**, el matching se basa en:
- Proximidad geográfica del lugar de pernocta
- Similitud del alias / descriptor
- Rango de edad compatible
- Fecha aproximada de primer contacto con el sistema

En este caso el score es inevitablemente más subjetivo. El sistema presenta candidatos y el profesional del equipo de calle toma la decisión final.

### 5.3 Umbrales de actuación

Los umbrales son configurables desde el backoffice:

- **Score bajo el umbral mínimo:** no hay duplicados probables. Se continúa el alta.
- **Score entre umbral mínimo y máximo:** coincidencias probables. Se muestra al profesional la lista de candidatos con indicación del motivo de similitud. El profesional decide si es la misma persona o una nueva.
- **Score sobre el umbral máximo** (o documento idéntico): coincidencia casi segura. El sistema bloquea la creación y fuerza la resolución manual antes de continuar.

El profesional siempre ve el motivo de la similitud (qué campos coinciden), no solo el score numérico.

### 5.4 Fusión de registros duplicados

Cuando se detecta que dos registros corresponden a la misma persona — en el alta o posteriormente — el sistema ejecuta una fusión:

1. Se designa el registro canónico (habitualmente el más antiguo o el más completo).
2. Todos los identificadores complementarios del registro secundario se transfieren al canónico.
3. Todas las relaciones (historias, fichas, unidades de convivencia, planes) se reasignan al canónico.
4. El registro secundario se marca como `fusionado`, con referencia al canónico, fecha y responsable. No se elimina.
5. La operación completa queda en la auditoría con justificación obligatoria.

La fusión es reversible en caso de error. Está restringida a usuarios con el permiso `ciudadano.fusionar`, que se asignará a roles de tramitación avanzada o supervisión.

### 5.5 Búsqueda de personas: índice ciego (B15, 4 dic 2026)

**Cómo funciona.** Nombre, apellidos y fecha de nacimiento están cifrados. Para buscarlos, `ciudadano_tokens_busqueda` guarda por persona huellas HMAC-SHA256 (clave `VIDA_INDICE_BUSQUEDA_CLAVE`, distinta de `APP_KEY` y de `DOCUMENTOS_CLAVE_MAESTRA`) de cada palabra normalizada del nombre, el primer y el segundo apellido (minúsculas, sin tildes ni diéresis, ñ → n, sin signos, separadas por espacios y guiones), de sus prefijos de 3 o más letras y de la fecha de nacimiento. El observer de `Ciudadano` rehace las filas al crear, editar, dar de baja o recuperar. La búsqueda convierte cada palabra escrita de 3 letras o más en su huella y devuelve las personas que tienen todas (AND), con la fecha de nacimiento como filtro opcional; ordena primero por palabras completas y después por apellidos descifrados, solo sobre los resultados. Lo usan el buscador, la citación y la agenda del centro, mensajes, unidad de convivencia, relaciones, Mis casos, el detector de duplicados (`MotorMatching`, por la huella de la fecha) y el filtro por ciudadano de la auditoría de Supervisión. El enmascaramiento de protegidas no cambia. Sustituye al filtrado en PHP sobre 500 registros descifrados.

**Qué revela.** Quien lea la tabla sabe que dos personas comparten una palabra o un prefijo, o la fecha de nacimiento (misma huella), y cuántas palabras y de qué longitud tiene cada nombre; no el texto sin la clave. La DPD tiene que estar informada (lo hace el Delegado Digital).

**Rotar la clave.** Cambiar `VIDA_INDICE_BUSQUEDA_CLAVE` (la misma en todos los entornos que comparten BD) y lanzar `php artisan busqueda:reindexar`, idempotente; hasta que termina, la búsqueda por nombre no encuentra a quien no se ha reindexado. Una persona: `busqueda:reindexar {id}`.

**Límite.** La ordenación por ciudadano de la auditoría de Supervisión sigue descifrando los nombres del ámbito: una huella no se puede ordenar.

---

## 6. Casos especiales

### 6.1 Personas sin hogar (PSH)

Las PSH pueden carecer de documentación oficial e incluso de nombre conocido. El sistema admite registros con nivel de identificación `no_identificado` cuando el contexto de alta es `equipo_calle_psh` u otro contexto con ese permiso habilitado.

El registro mínimo viable para una PSH:
- Id interno (siempre)
- Alias o descriptor (texto libre)
- Estimación de edad o rango
- Coordenadas del lugar habitual de pernocta (equivalente funcional al domicilio)
- Equipo de calle responsable (derivado de las coordenadas y la zonificación)
- Fecha de primer contacto

Cuando la persona obtiene documentación o se confirma su identidad, el registro existente se enriquece sin crear uno nuevo. Si posteriormente se detecta que ya existía un registro con su identidad real, se ejecuta la fusión.

**Centro y profesional de referencia (v1, 2026-09-30):** a las PSH no se les asigna centro por domicilio. La asignación de centro es manual, por el supervisor, desde la bandeja de asignaciones. Al abrir su historia se mantiene el comportamiento anterior: quien la abre queda de referencia. La asignación por coordenadas de pernocta y la zonificación de los equipos de calle quedan pendientes (`docs/modulo-asignacion.md` §11).

### 6.2 Mujeres víctimas de violencia de género (VVG)

Dos protecciones específicas en el alta:

**No consulta al padrón:** la consulta al API del padrón no se lanza para ciudadanas en contexto VVG o marcadas como pertenecientes a ese colectivo. No es suficiente con ignorar la respuesta — la consulta misma no se realiza para no dejar traza en los logs del padrón.

**Domicilio protegido:** el domicilio registrado en VIDA puede ser diferente al del padrón (por ejemplo, un recurso de acogida). Esta diferencia es intencionada y está protegida. El domicilio real no se comparte con otros sistemas mediante sincronización automática.

**Banner de colectivo protegido:** la ficha de identificación y contacto no muestra el banner de protegido. El banner es solo para `intervencion`, cuando intenta acceder a datos sensibles (situación social, salud, contenido de la Historia Social); mostrarlo en la ficha revelaría por sí mismo la protección. Vale para todos los colectivos especialmente protegidos, no solo VVG (`docs/roles-consulta-basica-tramitacion.md` §3.2). La ficha no tiene banner; TF-CBA-08 comprueba que la respuesta no contiene ningún texto que indique la protección.

**Personas relacionadas protegidas (2026-11-11):** en la ficha y el expediente, un conviviente, una relación o un representante de un colectivo protegido que la policy no deja ver al usuario aparece como «Persona con protección especial»: consta que la relación existe y su tipo, pero no su nombre, documento, fecha de nacimiento, domicilio, alias, contacto ni enlace a su ficha, y no se ofrecen acciones sobre él (editar o cerrar la relación, baja o verificación en la UC); el servidor las rechaza aunque lleguen. Quien puede verla la ve como siempre. Un único presentador decide qué se muestra: `App\Services\PresentacionPersona` (criterio de `CiudadanoPolicy::view()`); lo usan también los buscadores, la bandeja de asignaciones, el PDF y la pantalla del plan, y el alta de documentos (que no ofrece vincular a esa persona).

### 6.3 Quién marca y quién retira la protección especial (B11; DS-2026-12-16-01, DS-2026-12-16-02)

**Marcar.** El indicador `colectivo_extra_protegido` lo marca el alta VVG y, desde la ficha, intervención que gestiona a la persona, intervención con `historia.acceder` adscrita al centro de un plan en curso de la persona aunque su Historia Social sea de otro centro (no le da edición de la ficha), o la dirección del centro (supervisión adscrita al centro de su historia). Motivo obligatorio (`CiudadanoPolicy::marcarProtegida()`).

**Propuesta tras revisar un consentimiento por la vía del art. 156 (decisión del 26 dic 2026; implementada el 28 dic 2026).** La mujer involucrada es quien firmó por esta vía y consta como mujer en su ficha (`Modules\Consentimientos\Services\PropuestaProteccion`). Ver [Consentimientos §6.2 y §8](modulo-consentimientos.md): cada persona identificada y autorizada se puede marcar mediante confirmación profesional individual y motivo, utilizando las reglas de marcado anteriores. La propuesta no cambia los permisos, no marca automáticamente ni condiciona la revisión.

**Propuesta al abrir un plan (DS-2026-12-27-06; implementada el 28 dic 2026).** El tipo de plan puede configurar que al abrirlo se ofrezca marcar la protección especial (§5.1 de [Intervención](modulo-intervencion.md)). Es un acto individual, explícito, con motivo y sujeto a las reglas de marcado anteriores, no una consecuencia automática de abrir o cerrar un plan. No concede permisos adicionales.

**Retirar.** Con motivo obligatorio, puede retirarlo la dirección (supervisión adscrita) del centro desde el que se marcó, registrado en `protecciones_ciudadano.centro_id`. Quien hizo la última marca también puede retirarla, pero solo mientras mantenga `historia.acceder`, siga adscrita al centro desde el que marcó y sea responsable o participante activa del plan más reciente de la persona en ese centro, abierto o cerrado. Cuenta solo la fila más reciente por creación, no por `fecha_inicio`; la participación cerrada no cuenta (precisión de DS-2026-12-16-02 del 17 dic).

En marcas anteriores sin centro y personas protegidas sin registro se aplican las mismas reglas con el centro de su Historia Social. Para marcar hay que estar adscrito a un centro activo. Una marca sin centro, de una persona sin centro de historia, la retira la supervisión adscrita al último centro activo de quien marcó. Un plan antiguo sin centro cuenta como del centro de su historia (DS-2026-12-17-01). Cada cambio queda en `protecciones_ciudadano` (inmutable, motivo cifrado) y en la auditoría; la Historia Social hereda la protección de la persona. Lo escribe `ProteccionCiudadanoService`; la retirada se autoriza en `CiudadanoPolicy::desmarcarProtegida()`.

### 6.4 Ciudadanos sin empadronamiento

Para ciudadanos que no aparecen en el padrón por razones distintas a las anteriores (ciudadanos de otros municipios en urgencia, solicitantes de asilo en proceso, menores en acogida), el alta sin padrón requiere autorización explícita del usuario con permisos suficientes y justificación que queda en la auditoría. No es una excepción estructural como PSH o VVG — es una excepción puntual gestionada caso a caso.

---

## 7. Implementación técnica

### 7.1 Cifrado en aplicación

El patrón vigente es el cifrado nativo de Laravel (`encrypted`), ver `decisiones-tecnicas.md` §2.3. La búsqueda de nombres y fecha de nacimiento se realiza mediante el índice ciego HMAC-SHA256 (§5.5); las búsquedas de matching siguen las reglas de §5. Las claves de cifrado e indexación residen fuera de la BD. Los índices ciegos revelan coincidencias y no son datos anónimos.

La exigencia de cifrado de datos personales sigue vigente (`principios-vida360.md` §4.10). El modelo actual tiene datos estructurados y metadatos sin cast de cifrado: su cobertura debe revisarse por campo; no se aprueba ninguna excepción por el hecho de que exista código que los persista así.

### 7.2 Versionado

El versionado de la situación social sigue el patrón de filas con `fecha_inicio` /`fecha_fin`. La versión activa es la que tiene `fecha_fin` null. Las consultas históricas filtran por fecha.

Para los datos de la tabla `ciudadanos` (Capa 1), los cambios se registran en una tabla de auditoría `ciudadanos_auditoria` con el valor anterior, el nuevo valor, el tipo de cambio (modificacion / correccion), el usuario y el timestamp.

### 7.3 Padrón en el alta y en la unidad de convivencia

El único punto de entrada es `Modules\Ciudadania\Services\Padron\PadronService::consultar($persona, $tipo, $valor)`; nunca se llama directamente al conector. No se consulta el padrón para VVG (principio 4.1).

**Flujo funcional** (PAD-1 a PAD-7):
- Tras la búsqueda previa, «Consultar padrón» precarga nombre, apellidos, fecha de nacimiento, sexo y domicilio del titular, con fuente padrón, si se encuentra. Si el titular está protegido en el padrón, se avisa. Si no se encuentra, hay varios resultados o no está disponible/configurado, se muestra el mensaje y las excepciones habilitadas; si no está disponible, se permite reintentar.
- Al guardar, el identificador del titular tiene fuente `padron` si se conservan documento, nombre, apellidos y fecha de nacimiento procedentes de la consulta; si se modifican, `manual`. Siempre sin verificar.
- El paso «Convivientes según el Padrón» propone convivientes no protegidos sin marcar, con documento enmascarado y relación obligatoria para los seleccionados (incluida «Sin relación de parentesco»). Se reconoce a quienes ya están en VIDA o ya pertenecen a la UC. Al confirmar se da de alta mínimamente a los nuevos y se crean los vínculos y relaciones recíprocas que procedan. Los miembros llegan con fuente `padron` y sin verificar; omitir o no seleccionar no persiste dato alguno del conviviente. La convivencia real puede diferir del padrón: se ofrece el panel de UC para añadir personas que ya estén en VIDA.
- Desde el modal de gestión de UC de la ficha y la Historia Social se pueden consultar convivientes en el padrón para una persona con NIF o NIE, nunca VVG. Se aplican las policies de alta y convivencia y RN-15 (§3.4). En Historia Social el panel comprueba `update` y la consulta al padrón exige además `create` y `gestionarConvivencia` (`CiudadanoPolicy::gestionarUnidadConvivencia`, superficies `historia` y `padron`); esa conducta es la aprobada (DS-2026-12-14-07). El umbral de matching de convivientes sin documento es `matching.umbral_conviviente_padron`, 0.85 por defecto (DS-2026-12-14-08).

**Contrato de consulta vigente.** `PadronConectorInterface` define `consultarPorDocumento(string $tipo, string $valor): ResultadoPadron` e `identificador(): string`. Los documentos llegan normalizados; los conectores solo leen. `ResultadoPadron` distingue encontrado, no encontrado, varios resultados, no disponible y no configurado; incluye titular y convivientes cuando procede. El conector debe devolver el estado correspondiente en vez de propagar fallos de red o respuesta inválida. El servicio aplica la regla VVG antes de elegir conector (sin log de esa consulta), registra metadatos técnicos sin nombres, documentos en claro ni direcciones y no duplica el control de dominio en el conector. El log de consulta incluye una huella del documento, que no debe tratarse como dato anónimo. Los convivientes propuestos se manejan cifrados hasta la confirmación.

**Selección y estado.** `padron.conector` selecciona el conector disponible; el mock determinista está en el núcleo, y el de Madrid, `epob_conecta`, en `vida/app/Municipios/Madrid/Padron/` (servicio SOAP ePob/Conecta). Se declara mediante el adaptador del manifiesto municipal y `conector_padron` en la configuración de su adaptador. Las credenciales y parámetros técnicos van en variables de entorno y configuración, nunca en el manifiesto. El mock no funciona en producción; sin selección explícita solo los tests lo usan por defecto. El conector de Madrid está implementado con fixtures; la comprobación real con IAM y sus parámetros sigue pendiente (BACKLOG). Ciudadano360 sigue sin contrato implementado. El marco general de integraciones está en revisión (`marco-integraciones.md`), no se aprueba con esta descripción del padrón.

**Añadir un conector de padrón.** Implementar el contrato anterior fuera del núcleo en el adaptador correspondiente, declarar su clase en la configuración municipal y seleccionarlo en `padron.conector`. Mapear documento, nombre, nacimiento, sexo, dirección e indicador de protección al DTO `HabitantePadron`; no repetir reglas VVG ni registrar datos personales en el log. Preparar fixtures anonimizados o del manual del proveedor, tests sin red de estados, mapeo, errores y ausencia de configuración. Tomar como referencia `EpobConectaPadronConectorTest`. No añadir conectores municipales a la constante de conectores del núcleo.

### 7.4 Referencias de código

*(Se completará a medida que avance la implementación)*

- `Modules\Ciudadania\Models\Ciudadano`
- `Modules\Ciudadania\Models\CiudadanoIdentificador`
- `Modules\Ciudadania\Models\CiudadanoRelacion`
- `Modules\Ciudadania\Models\TipoRelacion`
- `Modules\Ciudadania\Models\UnidadConvivencia`
- `Modules\Ciudadania\Models\UnidadConvivenciaMiembro`
- `Modules\Ciudadania\Models\CiudadanoSituacion`  ← renombrada desde CiudadanoFicha
- `Modules\Ciudadania\Enums\ImplicacionFuncional`
- `Modules\Ciudadania\Services\NormalizadorCiudadano`
- `Modules\Ciudadania\Services\MotorMatching`
- `Modules\Ciudadania\Services\FusionCiudadanos`
- `Modules\Ciudadania\Livewire\AltaCiudadano`
- `Modules\Ciudadania\Traits\TieneRelacionesReciprocas`
- `App\Filament\Resources\TipoRelacionResource`
- `Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder`
- `Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage` — ficha del ciudadano. **Bloques por permiso** (fase 4, 15 nov 2026; `docs/roles-consulta-basica-tramitacion.md` §3.1). Cada bloque lo decide un permiso o una policy, no el nombre del rol:

  | Bloque | Lo decide |
  |---|---|
  | Edición de la Capa 1 y documentos de identidad | `CiudadanoPolicy::update` |
  | Relaciones (alta, edición, cierre) | `CiudadanoPolicy::editarRelaciones` (`ciudadano.editar_relaciones` y ámbito) |
  | **Historia Social** (`#ficha-estado-historia`): estado y profesional de referencia, nada más | `historia.ver_estado` |
  | Referencia con origen, fechas e historial; cambio de referencia | `historia.leer` |
  | **Citas** (`agenda.historial-citas-ficha`, `docs/modulo-citas.md` §6 bis) | `cita.ver_historial` |
  | Documentos: carpeta completa o solo los propios del día; sin ninguno de los dos ni `documento.subir`, el bloque no se pinta | `documento.ver_carpeta` / `documento.gestionar_propios` (`puedeVerDocumentos()`) |
  | Prestaciones de la persona (fase 3 bis) y «Otras prestaciones» | `solicitud.ver` |
  | Accesos recientes | `historia.leer` |

  Con los permisos de los roles, `consulta_basica` y `tramitacion` ven identificación y contacto, unidad de convivencia (lectura), relaciones, el estado de la historia, las citas y sus documentos del día; no ven prestaciones, situación social ni accesos recientes. El enlace «Ir a HS» sigue mirando el rol `intervencion` porque reproduce el middleware de las rutas de Intervención.

  **Supervisión sola (R2, 23 nov 2026; implementada el 24 nov):** buscador y ficha en lectura con identificación, contacto, unidad de convivencia, relaciones, estado de la Historia Social y profesional de referencia, e historial de citas. No edita (sin `ciudadano.editar` ni `ciudadano.editar_relaciones`), no ve documentos (el rol ya no tiene `documento.ver_carpeta`) ni abre la Historia Social o los planes (sin `historia.leer`, `apunte.leer`, `apunte.leer_ajeno` ni `plan.*`): el buscador le lleva a la ficha. Desde el 3 dic 2026 (B3) ve solo el bloque «Prestaciones activas» (nombre y estado), sin «Otras prestaciones», solicitudes ni atenciones: el rol ya no tiene `atencion.leer` (hasta entonces veía prestaciones y atenciones, permisos que R2 no mencionaba). Con `intervencion` además, ve la ficha completa y «Alta de ciudadano/a» (B5). Las personas protegidas fuera de RN-17 aparecen enmascaradas, con «Solicitar acceso» (RN-18). TF-STG-20 y 21; TF-BLQ-12, 13 y 15.

---

## 8. Decisiones pendientes

- **Esquemas de situación social por tipo:** definir la estructura de datos de cada tipo de situación (económica, familiar, de vivienda, de salud, laboral) antes de implementar el módulo de intervención.
- **Umbrales del motor de matching:** calibrar los umbrales de score una vez disponibles datos reales de prueba.
- **Reversión de fusiones:** definir el proceso de reversión de una fusión errónea y quién puede autorizarla.
- **Acceso ciudadano a sus propios datos:** cuando se implemente la carpeta ciudadana y el rol 0, revisar qué datos de Capa 1 y Capa 2 son visibles para el propio ciudadano.
- **Sincronización con HSU-CM:** definir qué datos se sincronizan con la Historia Social Única de la Comunidad de Madrid y con qué frecuencia, cuando esa integración esté disponible.
- **Genograma:** se prevé incorporar en el futuro una representación gráfica 
  de las relaciones entre ciudadanos a partir de `ciudadano_relaciones` y 
  `unidad_convivencia_miembros`. El modelo actual es compatible con esta 
  funcionalidad. Decisiones pendientes antes de implementar:
  - Añadir `tipo_dinamica` (opcional) en `ciudadano_relaciones` para representar 
    la calidad del vínculo (conflictivo, distante, fusionado…).
  - Añadir `fecha_fallecimiento` en `ciudadanos`.
  - Valorar nodos "ligeros" para personas significativas no registradas como 
    ciudadanos activos (fallecidos, no residentes…).
  - Definir si se implementa un genograma clásico (solo personas y relaciones) 
    o un ecomapa que incluya nodos no personales como prestaciones, centros o 
    recursos comunitarios, y en ese caso qué entidades se representan y con qué 
    propósito.
- **Panel de relaciones en la ficha — buscador de ciudadano:** el modal de creación de relación necesita un buscador de ciudadanos. Decidir si reutiliza el componente AltaCiudadano en modo búsqueda o se implementa un buscador más ligero ad-hoc. La segunda opción es preferible para no arrastrar la lógica de alta al contexto de una relación.
---

*Documento elaborado en fase de diseño del proyecto. Versión inicial: marzo 2026.*
