# Módulo Agenda

**Módulo Laravel:** `Modules\Agenda`  
**Estado:** Fase 1 completa (dominio y tests) e interfaz implementada (revisado el 2026-11-10 contra el código). Hay: en Filament, `HorarioCentroResource` (con la sección «Citas»), `TipoSlotResource`, `TipoCitaResource`, `TipoEspacioResource`, `PerfilHorarioProfesionalResource`, `CuadranteMesResource` y `ConfiguracionHorarioLaboralResource`; en Livewire, para supervisión, cuadrante, ausencias, excepciones y eventos (`agenda.supervisor.*`), semana tipo y cuadrante mensual del centro, y el perfil horario desde «Mi equipo»; agenda del profesional en Intervención (`AgendaPage`: atender, incomparecencia, acompañantes, pedir cambio); citación: bandeja, cita directa y detalle de la cita (`agenda.citas.*`, ver `modulo-citas.md`). Falta: citas en los mundos demo (paso 10 de citas), enlace del cuadrante del supervisor con el detalle de la cita, tipo de slot genérico en modo `basico` y el soporte de varias UO con varios centros (ver `BACKLOG.md`).  
**Última revisión:** mayo 2026  
**Dependencias:** Módulo Centro, Módulo Usuarios/Permisos, Módulo Mensajes, Módulo Intervención (consumidor), Módulo Integraciones (canal API externo)

---

## Nota de diseño: adopción progresiva

Los servicios sociales municipales presentan una heterogeneidad real en tamaño, composición de equipo y complejidad operativa. Un centro de atención primaria con veinte profesionales, múltiples tipos de atención y gestión intensa de urgencias necesita herramientas que su equivalente de cinco profesionales con un horario estable no necesita — y que le añadirían fricción innecesaria.

VIDA 360 resuelve esto con un **modelo de complejidad progresiva**: el mismo modelo de datos subyace en todos los casos, pero cada centro opera al nivel que corresponde a su realidad. La complejidad es opcional y se activa cuando el centro está preparado para ella, sin necesidad de migración técnica.

El nivel de agenda de un centro lo fija su tipo de centro (`TipoCentro.modo_agenda`, que gestiona `adm_sistema`; `ConfiguracionEfectivaCentro::modoAgenda()`) y determina qué funcionalidades se activan y qué interfaz se presenta. Un centro puede subir de nivel en cualquier momento; nunca necesita empezar desde cero.

---

## 1. Introducción funcional

El módulo Agenda gestiona la disponibilidad horaria de los profesionales de cada centro, la generación de cuadrantes mensuales y la reserva de citas con ciudadanos. Es el punto de encuentro entre la organización del centro y la atención directa a la persona.

El módulo distingue dos tipos de ocupación del tiempo de un profesional:

- **Citas:** reservas de tiempo con un ciudadano concreto para un tipo de atención determinado. Tienen ciclo de vida propio, pueden venir de canales internos o externos vía API, y generan trazabilidad en la Historia Social.
- **Eventos:** bloqueos de tiempo sin compromiso con el ciudadano (reuniones de equipo, formaciones internas, mesas de coordinación). Pueden referenciar ciudadanos (mesas de caso), que solo ve quien accede a su Historia Social; no generan historia social por sí mismos, solo a través del apunte de coordinación que los enlace. Pueden reservar un espacio físico del centro.

El subdominio **Citas** (tipos de cita, solicitudes y bandeja de citación, historial inmutable, acompañantes, cierre implícito, canal externo) está diseñado en `docs/modulo-citas.md` y resumido en el §2.11.

La disponibilidad efectiva de un profesional es siempre la intersección de tres elementos: el horario del centro, el perfil horario del profesional en ese centro y las excepciones vigentes para ese período.

### Modos de agenda

Cada centro opera en uno de tres modos, el de su tipo de centro (`TipoCentro.modo_agenda`). El modelo de datos es idéntico en los tres; lo que varía es qué funcionalidades se activan y qué interfaz se presenta.

**Modo `basico`**
Para centros pequeños o con gestión sencilla. El cuadrante se genera y publica automáticamente al inicio de cada mes sin intervención del supervisor. No hay tipos de slot configurables (se usa un tipo genérico "Cita" creado por defecto). Las ausencias de profesionales se registran con un formulario mínimo (fechas + motivo de lista corta). Los bloqueos de franja horaria (reuniones, etc.) se crean directamente como eventos simplificados sin gestión de espacios ni convocatoria formal. No hay slots de urgencia ni propuesta IA.

**Modo `estandar`**
El caso normal bien gestionado. El supervisor genera el cuadrante mensual, lo revisa y lo publica. Hay tipos de slot configurables, gestión de excepciones con detalle, slots de urgencia y gestión asistida de reasignaciones por ausencia. Los eventos pueden reservar espacios físicos y convocar profesionales.

**Modo `avanzado`**
Todo lo anterior más propuesta IA del cuadrante, soporte completo para profesionales itinerantes con perfiles en varios centros, múltiples tipos de slot con reglas diferenciadas y estadísticas de uso de urgencias.

Un centro puede subir de nivel en cualquier momento. No hay migración de datos: el modelo subyacente es el mismo desde el inicio.

### Flujo general (modo estándar y avanzado)

```
Configuración del centro (HorarioCentro + TipoSlot)
        ↓
Perfil horario de cada profesional (PerfilHorarioProfesional)
        ↓
Generación del cuadrante mensual (CuadranteMes) — propuesta IA en modo avanzado
        ↓  aprobación supervisor
Materialización de slots (Slot) al publicar el cuadrante
        ↓
Reserva de citas (Cita) — canal interno o API externa
        ↓
Gestión operativa: no-shows, reasignaciones, urgencias, eventos
```

### Flujo simplificado (modo básico)

```
Configuración mínima del centro (horario del centro y su tipo de centro con modo_agenda = basico)
        ↓
Generación y publicación automática del cuadrante al inicio de mes
        ↓
Bloqueos puntuales: días completos (ExcepcionProfesional) o franjas (EventoAgenda simplificado)
        ↓
Reserva de citas (Cita) — canal interno o API externa
```

---

## 2. Entidades

### 2.1 HorarioCentro

**Tabla:** `horarios_centro`  
**Descripción:** Define el marco horario operativo de un centro: días y horas de apertura, horario de atención al público y reglas globales que aplican a todos los profesionales del centro. Es configurado por el supervisor del centro desde Filament.

Un centro puede tener varios registros de horario a lo largo del tiempo (p. ej., horario de verano vs. invierno), pero solo uno puede estar vigente en cada momento.

**Tipo de centro (12 nov 2026, `docs/modulo-tipo-centro.md` §5):** con `hereda_horario_tipo` (por defecto en los horarios nuevos), los días y horas son los del horario vigente del tipo (`horarios_tipo_centro`) y los campos de horario quedan vacíos; sin herencia, el horario propio sustituye entero al del tipo (RN-06). Los cierres de calendario (`cierres_calendario`, del tipo y del centro, acumulables; el del centro prevalece) se aplican al generar cuadrantes y slots, que leen siempre el día efectivo de `ConfiguracionEfectivaCentro::dia()`. Un cierre no cancela citas: avisa de las afectadas.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `centro_id` | int FK | Centro al que pertenece |
| `nombre` | string | Ej: "Horario general", "Horario verano 2025" |
| `dias_laborables` | json | Array de días de la semana activos (ej: `[1,2,3,4,5]` para L-V) |
| `hora_apertura` | time | Hora de apertura del centro |
| `hora_cierre` | time | Hora de cierre del centro |
| `hora_inicio_atencion` | time | Inicio del horario de atención al público |
| `hora_fin_atencion` | time | Fin del horario de atención al público |
| `buffer_inicio_minutos` | int | Minutos sin citas al inicio del turno (revisión pendientes, etc.) |
| `buffer_fin_minutos` | int | Minutos sin citas al final del turno |
| `vigente_desde` | date | Fecha de inicio de vigencia |
| `vigente_hasta` | date nullable | Fecha de fin de vigencia (null = indefinido) |
| `activo` | boolean | |
| `notas` | text nullable | Observaciones del supervisor |

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `centro()` | `BelongsTo<Centro>` | Centro al que pertenece |

**Filament:** `HorarioCentroResource` (grupo *Agenda — Configuración*), sin el antiguo selector «Tipos de slot que ofrece el centro» (retirado el 3 dic 2026, DS-2026-12-03-11).

---

### 2.2 TipoSlot

**Tabla:** `tipos_slot`  
**Descripción:** Catálogo global (desde junio de 2026) de los tipos de atención que pueden reservarse como cita; desde el 3 dic 2026 los elige el tipo de centro (el de la rejilla de citas y los que la supervisión usa al ajustar el cuadrante), no cada horario de centro. Solo `adm_sistema` gestiona el catálogo (B8). Ejemplos: entrevista con TSR, primera atención SIA, reunión de coordinación con familia, sesión grupal, etc. Cada tipo tiene una duración por defecto y reglas de uso.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `nombre` | string | Ej: "Entrevista TSR", "Primera atención SIA" |
| `descripcion` | text nullable | |
| `duracion_minutos` | int | Duración por defecto del slot |
| `requiere_espacio` | boolean | Si `true`, la cita debe reservar un espacio físico |
| `porcentaje_urgencias` | int | % de slots de este tipo reservados para urgencias (0-100) |
| `origen_permitido` | enum | `interno` / `api_externa` / `ambos` |
| `activo` | boolean | |

**Nota sobre `porcentaje_urgencias`:** *Heredada: desde el 3 dic 2026 la reserva de urgencias y la duración de la cita son del tipo de centro (`modulo-tipo-centro.md` §2.1) y la materialización ya no lee estos dos campos del tipo de slot (§3.3).* Hasta entonces, el sistema calculaba cuántos slots de urgencia debían existir por día en función de este porcentaje sobre el total de slots generados de ese tipo. Los slots de urgencia son visibles internamente pero no se exponen al canal externo (API).

**Nota sobre modo básico:** El diseño prevé un tipo genérico "Cita" para los centros en `modo_agenda = basico`, pero no se crea automáticamente: el tipo de centro también debe tener elegido su tipo de slot de citas (pendiente en BACKLOG). Los campos `porcentaje_urgencias` y `requiere_espacio` quedan en sus valores por defecto (0 y false).

**`genera_apunte_automatico` retirado (2026-09-30):** ahora es el apunte el que completa la cita (§4.4), así que la columna se eliminó.

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `horariosCentro()` | `BelongsToMany<HorarioCentro>` | Horarios que ofrecen este tipo |
| `slots()` | `HasMany<Slot>` | Slots generados de este tipo |

**Filament:** `TipoSlotResource` (grupo *Agenda — Configuración*)

---

### 2.3 PerfilHorarioProfesional

**Tabla:** `perfiles_horario_profesional`  
**Descripción:** Define el horario habitual de un profesional en un centro concreto. Un profesional puede tener perfiles en varios centros (profesionales itinerantes). Solo un perfil por profesional y centro puede estar activo en cada momento.

**Constraint de unicidad:** El modelo valida en capa de aplicación (`booted()` → evento `saving`) que no exista otro perfil con `activo = true` para la misma combinación `(usuario_id, centro_id)`. Si la validación falla, lanza `LogicException`. Los perfiles inactivos (histórico) no están sujetos a esta restricción.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `usuario_id` | int FK | Profesional |
| `centro_id` | int FK | Centro al que aplica este perfil |
| `jornada_semanal_horas` | decimal(4,2) | Jornada semanal en horas (p. ej., 35, 17.5) |
| `horario_habitual` | json | Franjas habituales por día de semana. Estructura: `{"1": [{"inicio": "09:00", "fin": "14:00"}], ...}` |
| `vigente_desde` | date | |
| `vigente_hasta` | date nullable | null = vigente indefinidamente |
| `activo` | boolean | |
| `pendiente_verificar` | boolean | `true` en los perfiles creados por defecto con el horario del centro hasta que el supervisor los guarda («horario no personalizado») |
| `notas` | text nullable | Ej: "Reducción por conciliación familiar" |

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `usuario()` | `BelongsTo<Usuario>` | Profesional |
| `centro()` | `BelongsTo<Centro>` | Centro al que pertenece este perfil |
| `lineasCuadrante()` | `HasMany<LineaCuadrante>` | Líneas de cuadrante generadas para este perfil |

**Perfil por defecto (2026-10-01):** ningún profesional queda sin horario en su centro. Al adscribirse una cuenta con ficha de profesional a la UO de un centro (o al vincular la ficha a una cuenta ya adscrita), `PerfilHorarioPorDefectoService` le crea un perfil con el horario vigente del centro: una franja de apertura a cierre en cada día laborable y la jornada que resulta. Rige desde la fecha de adscripción, o desde hoy si es anterior. Queda con `pendiente_verificar = true` («horario no personalizado» en Mi equipo y en el propio perfil) y la supervisión del centro recibe el aviso «Nuevo profesional en el centro: verifica su horario». Guardar el perfil (en Mi equipo o en Filament) lo verifica. Si el centro no tiene horario vigente no se crea nada y Mi equipo muestra «Sin horario en el centro». Para cuentas adscritas antes de esto: `php artisan agenda:horarios-por-defecto --centro=ID` (o `--todos`), que manda un único aviso por centro.

**Filament:** `PerfilHorarioProfesionalResource` (grupo *Agenda — Configuración*)

---

### 2.4 ExcepcionProfesional

**Tabla:** `excepciones_profesional`  
**Descripción:** Registra ausencias, reducciones o modificaciones puntuales del horario de un profesional. VIDA 360 no gestiona la solicitud ni la autorización (eso corresponde al sistema de RRHH); el supervisor introduce el resultado en el sistema. En el futuro, este módulo puede recibir excepciones vía API desde RRHH.

Los tipos de excepción con consecuencias distintas en lógica de negocio se modelan como enum. El campo `afecta_disponibilidad` determina si los slots del período deben cancelarse o simplemente bloquearse.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `usuario_id` | int FK | Profesional afectado |
| `centro_id` | int FK | Centro al que aplica la excepción |
| `tipo` | enum | `baja_medica` / `vacaciones` / `dia_libre` / `formacion` / `reduccion_jornada` / `guardia` / `otros` |
| `fecha_inicio` | date | |
| `fecha_fin` | date | Puede coincidir con `fecha_inicio` para excepciones de un día |
| `afecta_disponibilidad` | boolean | `true` = cancela slots y citas existentes; `false` = bloquea pero mantiene citas |
| `franja_afectada` | json nullable | Si la excepción es parcial (solo mañana, solo una franja). Null = día completo |
| `origen` | enum | `manual` / `api_rrhh` |
| `creado_por_id` | int FK | Usuario supervisor que registró la excepción |
| `notas` | text nullable | |

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `usuario()` | `BelongsTo<Usuario>` | Profesional |
| `centro()` | `BelongsTo<Centro>` | Centro |
| `creadoPor()` | `BelongsTo<Usuario>` | Supervisor que introdujo la excepción |

**Scopes:** `scopeVigentes()`, `scopeQueAfectanDisponibilidad()`

**Nota sobre modo básico:** En centros con `modo_agenda = basico`, el formulario de excepción solo solicita fechas y un motivo de lista corta. Los campos `franja_afectada`, `afecta_disponibilidad` y `origen` se fijan a sus valores por defecto (`null`, `true`, `manual`). El modelo no cambia; solo se simplifica el formulario.

**Filament:** `ExcepcionProfesionalResource` con historial por profesional (grupo *Agenda — Supervisión*)

---

### 2.5 CuadranteMes

**Tabla:** `cuadrantes_mes`  
**Descripción:** Cuadrante mensual de un centro. Representa la planificación de disponibilidad para todos los profesionales del centro en un mes concreto. El cuadrante pasa por un ciclo de estados antes de tener efecto operativo.

El flujo es: el supervisor solicita la generación del cuadrante base (a partir de `HorarioCentro` + `PerfilHorarioProfesional`). El sistema genera una propuesta en estado `borrador`. El supervisor revisa y ajusta. Al publicar, el sistema materializa los slots del mes.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `centro_id` | int FK | Centro al que pertenece |
| `anyo` | int | Año del cuadrante |
| `mes` | int | Mes del cuadrante (1-12) |
| `estado` | enum | `borrador` / `revision` / `publicado` |
| `generado_con_ia` | boolean | Si la propuesta inicial fue generada por IA |
| `generado_automaticamente` | boolean | `true` si lo generó el sistema sin intervención del supervisor (modo básico) |
| `publicado_en` | timestamp nullable | Momento de publicación |
| `publicado_por_id` | int FK nullable | Supervisor que publicó |
| `notas` | text nullable | |

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `centro()` | `BelongsTo<Centro>` | Centro |
| `publicadoPor()` | `BelongsTo<Usuario>` | Supervisor |
| `lineas()` | `HasMany<LineaCuadrante>` | Líneas del cuadrante (una por profesional y día) |
| `slots()` | `HasManyThrough<Slot>` | Slots generados al publicar |

**Scopes:** `scopePublicados()`, `scopeDelMes($anyo, $mes)`

**Filament:** `CuadranteMesResource` con `LineasCuadranteRelationManager` (grupo *Agenda — Supervisión*)

---

### 2.6 LineaCuadrante

**Tabla:** `lineas_cuadrante`  
**Descripción:** Una línea del cuadrante representa la asignación de un profesional en un día concreto dentro del cuadrante mensual. Define la franja horaria real de trabajo de ese profesional ese día, ya incorporando las particularidades de su perfil (reducción, horario especial). Las excepciones sobreescriben o anulan la línea correspondiente.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `cuadrante_mes_id` | int FK | Cuadrante al que pertenece |
| `usuario_id` | int FK | Profesional |
| `centro_id` | int FK | Centro (desnormalizado para consultas directas) |
| `fecha` | date | Día concreto |
| `franjas` | json | Array de franjas de trabajo: `[{"inicio": "09:30", "fin": "14:00", "tipo": "atencion"}, ...]` |
| `anulada` | boolean | `true` si una excepción posterior anuló este día |
| `excepcion_id` | int FK nullable | Excepción que anuló esta línea |

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `cuadranteMes()` | `BelongsTo<CuadranteMes>` | Cuadrante |
| `usuario()` | `BelongsTo<Usuario>` | Profesional |
| `slots()` | `HasMany<Slot>` | Slots generados para esta línea |
| `excepcion()` | `BelongsTo<ExcepcionProfesional>` nullable | Excepción que la anuló |

**Scopes:** `scopeActivas()` — solo líneas no anuladas

---

### 2.7 Slot

**Tabla:** `slots`  
**Descripción:** Hueco concreto disponible para reserva. Se generan al publicar el cuadrante mensual. Un slot corresponde a un profesional, un día, una franja horaria y un tipo de slot. Su estado refleja si está disponible, ocupado por una cita, reservado para urgencias o expirado.

Los slots **no se versionan** (Principio 3.5 adaptado): no necesitamos saber que un slot estuvo libre antes de ser asignado. La trazabilidad se obtiene del ciclo de vida de la `Cita` y del estado final del slot.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `linea_cuadrante_id` | int FK | Línea del cuadrante que lo generó |
| `usuario_id` | int FK | Profesional asignado |
| `centro_id` | int FK | Centro (desnormalizado) |
| `tipo_slot_id` | int FK | Tipo de atención |
| `fecha` | date | Día del slot |
| `hora_inicio` | time | Hora de inicio |
| `hora_fin` | time | Hora de fin |
| `estado` | enum | `disponible` / `reservado` / `bloqueado_urgencia` / `bloqueado_evento` / `anulado` / `expirado` / `no_ocupado` / `sustituido_ajuste` |
| `espacio_id` | int FK nullable | Espacio físico reservado (si aplica) |

**Notas sobre estados:**
- `disponible`: libre para reserva, visible en canal externo si `tipo_slot.origen_permitido` lo permite.
- `reservado`: tiene una `Cita` activa asociada.
- `bloqueado_urgencia`: reservado para urgencias; invisible en canal externo.
- `bloqueado_evento`: ocupado por un `EventoAgenda`.
- `anulado`: invalidado por una `ExcepcionProfesional` registrada después de la publicación del cuadrante. Distinto de `expirado`: el slot fue activamente invalidado, no simplemente no utilizado.
- `expirado`: la hora de inicio ha pasado sin que se asignara (aplica a `bloqueado_urgencia` no consumido).
- `no_ocupado`: la hora ha pasado y el slot `disponible` no fue reservado, o el slot `reservado` cuya cita se marcó como `no_show_ciudadano` ha expirado.
- `sustituido_ajuste`: hueco con una cita anulada cuyo tiempo ocupa ahora un ajuste del cuadrante; conserva la cita, no se ofrece ni cuenta como ocupado.

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `lineaCuadrante()` | `BelongsTo<LineaCuadrante>` | Línea que lo generó |
| `usuario()` | `BelongsTo<Usuario>` | Profesional |
| `tipoSlot()` | `BelongsTo<TipoSlot>` | Tipo de atención |
| `espacio()` | `BelongsTo<Espacio>` nullable | Espacio físico |
| `cita()` | `HasOne<Cita>` nullable | Cita vinculada |

**Scopes:** `scopeDisponibles()`, `scopeUrgencias()`, `scopeDelDia($fecha)`, `scopeDelProfesional($usuarioId)`

---

### 2.8 Cita

**Tabla:** `citas`  
**Descripción:** Reserva de un slot con un ciudadano concreto. Una cita tiene un origen (quién la creó), un motivo y un ciclo de vida. Las citas pueden llegar desde el sistema interno o desde un canal externo vía API (Atención a la Ciudadanía u otros).

La cita se vincula a un slot, que cambia a estado `reservado` al crearse. Si la cita se cancela, el slot vuelve a `disponible` si aún no ha pasado la hora, o queda en `no_ocupado` si ya expiró. Si la cita impedía un ajuste del cuadrante en un día posterior a hoy, al cancelarla o reprogramarla el ajuste se aplica.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `slot_id` | int FK unique | Slot reservado |
| `ciudadano_id` | int FK nullable | Ciudadano con quien se cita. Null solo en citas externas pendientes de identificar |
| `profesional_id` | int FK | Profesional asignado (desnormalizado del slot para consultas) |
| `tipo_slot_id` | int FK | Tipo de atención (desnormalizado) |
| `centro_id` | int FK | Centro (desnormalizado) |
| `fecha` | date | Fecha de la cita (desnormalizada) |
| `hora_inicio` | time | Hora de inicio (desnormalizada) |
| `hora_fin` | time | Hora de fin (desnormalizada) |
| `estado` | enum | `confirmada` / `cancelada` / `completada` / `no_show_ciudadano` / `no_show_profesional` / `reasignada` / `reprogramada` |
| `motivo` | text nullable | Motivo de la cita, introducido al crear |
| `origen` | enum | `interno` / `api_externa` |
| `referencia_externa` | string nullable | ID de la cita en el sistema externo (para sincronización) |
| `creado_por_id` | int FK nullable | Usuario que creó la cita (null si viene de API) |
| `cancelado_por_id` | int FK nullable | Usuario que canceló (si aplica) |
| `motivo_cancelacion` | text nullable | |
| `completada_en` | timestamp nullable | Momento en que el primer apunte o registro de atención vinculado completó la cita |
| `notas_profesional` | text nullable | Notas post-cita del profesional (no van a Historia Social automáticamente) |
| `solicitud_cita_id` | int FK nullable | Solicitud de la que nace (null en externas) |
| `tipo_cita_id` | int FK | Tipo de cita (`tipos_cita`) |
| `modalidad` | enum | `presencial` / `telefonica` / `videollamada` / `domicilio` (`ModalidadCita`) |
| `modo_asignacion` | enum | Cómo se eligió al profesional: `referencia` / `sustituto` / `profesional_concreto` / `primer_libre` (`ModoAsignacionCita`) |
| `cita_anterior_id` | int FK nullable | Cita que esta reprograma |
| `datos_identificacion_externos` | text cifrado nullable | Datos recibidos del canal externo mientras la persona no está identificada |
| `pendiente_cierre` / `pendiente_cierre_desde` | boolean / timestamp | Hora pasada sin apunte ni incomparecencia (lo marca `CitaCierreJob`; el sistema nunca la cierra) |
| `aviso_cierre_supervisor_en` | timestamp nullable | Cuándo se avisó al supervisor de la cita sin cerrar |
| `pedido_por_cancelacion` | enum nullable | `ciudadano` / `centro` / `profesional` |

**Escritura solo por servicios (fase Citas):** ningún camino crea, mueve o cierra citas fuera de `CitacionService`, `AtencionCitaService` y `SolicitudCitaService` (y el observer de cierre implícito). Todo cambio de estado deja su `CitaEvento` en la misma transacción.

**Reprogramación:** crea una cita nueva enlazada (`cita_anterior_id`) y deja la original en `reprogramada`.

**Nota sobre `no_show_ciudadano`:** El profesional marca la incomparecencia desde su agenda (`AtencionCitaService::registrarNoShow()`), solo en una cita confirmada y sin apunte ni registro de atención. No hay automatismo por tiempo transcurrido, ni aparece en el timeline.

**Nota sobre `no_show_profesional`:** Reservado para situaciones de abandono sin justificación por parte del profesional. Las ausencias sobrevenidas con justificación (baja médica, emergencia) generan citas en estado `cancelada` con `motivo_cancelacion` descriptivo, no `no_show_profesional`. Esta distinción es relevante para las estadísticas de gestión.

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `slot()` | `BelongsTo<Slot>` | Slot reservado |
| `ciudadano()` | `BelongsTo<Ciudadano>` | Ciudadano |
| `profesional()` | `BelongsTo<Usuario>` | Profesional |
| `tipoSlot()` | `BelongsTo<TipoSlot>` | Tipo de atención |
| `creadoPor()` | `BelongsTo<Usuario>` nullable | |
| `reasignacion()` | `HasOne<ReasignacionCita>` nullable | Si fue reasignada |

**Scopes:** `scopeConfirmadas()`, `scopeDelDia($fecha)`, `scopeDelProfesional($usuarioId)`, `scopePendientesReasignacion()`

**Livewire:** Agenda del profesional (`intervencion.agenda.index`: Atender, Incomparecencia, Acompañantes, Pedir cambio), detalle e historial de la cita (`agenda.citas.show`), vista de gestión de ausencias del supervisor.

---

### 2.9 ReasignacionCita

**Tabla:** `reasignaciones_cita`  
**Descripción:** Registra el historial de reasignaciones. Cuando una cita pasa de un profesional a otro (por no-show del profesional, baja sobrevenida u otras causas), se crea un registro de reasignación que vincula la cita original con el nuevo slot asignado.

La reasignación siempre la realiza un supervisor. El sistema asiste al supervisor mostrando los slots de urgencia disponibles en el centro para esa franja horaria; la selección final es siempre humana (Principio 3.9).

**Indicador de pendientes (DS-2026-12-27-07; implementado el 28 dic 2026):** contador visible en Supervisión de las citas pendientes de reasignar por ausencia en el ámbito supervisado, con enlace a su bandeja existente si la hay. Es el número de la entrada «Ausencias» del menú: citas de hoy canceladas por una ausencia, sin reasignar ni descartar, del centro supervisado. No incluye citas resueltas o canceladas, no cambia las reglas de reasignación ni amplía el acceso.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `cita_id` | int FK | Cita original reasignada |
| `slot_original_id` | int FK | Slot original (profesional ausente) |
| `slot_nuevo_id` | int FK | Slot de urgencia asignado |
| `profesional_original_id` | int FK | Profesional que no pudo atender |
| `profesional_nuevo_id` | int FK | Profesional que asume la cita |
| `motivo` | enum | `no_show_profesional` / `baja_sobrevenida` / `redistribucion` / `otros` |
| `notas` | text nullable | |
| `realizada_por_id` | int FK | Supervisor que realizó la reasignación |

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `cita()` | `BelongsTo<Cita>` | |
| `slotOriginal()` | `BelongsTo<Slot>` | |
| `slotNuevo()` | `BelongsTo<Slot>` | |
| `realizadaPor()` | `BelongsTo<Usuario>` | |

---

### 2.10 EventoAgenda

**Tabla:** `eventos_agenda`  
**Descripción:** Bloqueo de tiempo en la agenda de uno o varios profesionales, sin compromiso con un ciudadano (puede referenciar ciudadanos, relación `ciudadanos()` vía `evento_agenda_ciudadano`, que solo ve quien accede a su Historia Social). Representa reuniones internas, formaciones, mesas de coordinación, supervisiones de equipo, etc. Los eventos se muestran en el calendario junto a las citas pero no generan historia social. Pueden reservar un espacio físico del centro.

En modo `basico`, los eventos son el mecanismo principal para bloquear franjas horarias: el supervisor selecciona profesionales, marca el rango horario y elige un motivo de lista corta. No hay gestión de espacios ni convocatoria formal. El formulario completo (tipo configurable, espacio, confirmación de asistencia por profesional) solo está disponible en modos `estandar` y `avanzado`.

Cuando un evento se solapa con slots existentes marcados como `disponible`, estos pasan a `bloqueado_evento`. El sistema avisa si hay citas ya confirmadas afectadas por el evento, pero no bloquea su creación.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | int PK | |
| `centro_id` | int FK | Centro donde se celebra |
| `tipo_evento` | string | Valor de catálogo (`catalogos_sistema`, grupo `tipo_evento_agenda`) |
| `titulo` | string | |
| `descripcion` | text nullable | |
| `fecha` | date | |
| `hora_inicio` | time | |
| `hora_fin` | time | |
| `espacio_id` | int FK nullable | Espacio físico reservado |
| `creado_por_id` | int FK | Usuario que creó el evento |
| `notas` | text nullable | |

**Relaciones:**

| Método | Tipo | Descripción |
|---|---|---|
| `centro()` | `BelongsTo<Centro>` | |
| `espacio()` | `BelongsTo<Espacio>` nullable | Espacio reservado |
| `profesionales()` | `BelongsToMany<Usuario>` via `evento_usuario` | Profesionales convocados |
| `creadoPor()` | `BelongsTo<Usuario>` | |
| `BloqueoAgendaEventoService::agregarProfesionales(EventoAgenda $evento, array $ids)` | `array<usuarioId, Collection<Cita>>` | Convoca profesionales: bloquea sus slots `disponible` en la franja del evento (`→ bloqueado_evento`) y devuelve mapa de citas confirmadas afectadas. Los slots `reservado` no se tocan. Usa `syncWithoutDetaching` (idempotente). |
| `detectarConflictoEspacio()` | `bool` | Devuelve `true` si el `espacio_id` del evento solapa con otro evento en la misma fecha. No bloquea la creación; sirve para generar el aviso al supervisor. |

**Pivot `evento_usuario`:** `evento_agenda_id`, `usuario_id`, `confirmado` (boolean), `notas`

**Nota sobre conflictos de espacio:** Si el espacio ya está reservado por otro evento simultáneo, el sistema genera un aviso (`detectarConflictoEspacio()`) pero no bloquea la creación. No hay locking automático de espacios.

**Livewire:** Vista de calendario del centro (citas + eventos unificados).  
**Filament:** Catálogo de tipos de evento (`catalogos_sistema`).


**Agenda dinamizadora (intervención comunitaria, 1 dic 2026).** Columnas nuevas en `eventos_agenda`: `categoria` (`interna` / `dinamizadora`, enum `CategoriaEvento`), `estado` (`programado` / `celebrado` / `cancelado`, `EstadoEvento`), `modalidad` (`centro` / `externa` / `en_linea`, `ModalidadEvento`), `ubicacion_externa` (obligatoria en la externa) y `desplazamiento_ida_min` / `desplazamiento_vuelta_min` (0 salvo en la externa). Los eventos anteriores quedan `interna` / `programado` / 0.

- **Franja de bloqueo** (`franjaBloqueo()`): la hora del evento más el desplazamiento de ida antes y el de vuelta después. Los internos bloquean, como siempre, los slots que **empiezan** dentro de su hora; los dinamizadores, los que **se solapan** con la franja (DS-2026-12-01-16). Las citas afectadas se calculan con el mismo criterio y no se mueven.
- **Bloqueo, liberación y recálculo:** los hace `BloqueoAgendaEventoService` (no el modelo): `agregarProfesionales()`, `citasAfectadas()`, `liberar()`, `liberarTodo()` (al cancelar o borrar) y `recalcular($evento, $franjaAnterior)` (al cambiar fecha, hora, modalidad o desplazamiento). Un slot sigue bloqueado si lo cubre otro evento no cancelado del mismo profesional. Un evento cancelado no bloquea ni cubre. Los eventos internos de la supervisión se crean y se editan con `EventoInternoService` (9 dic 2026), en una transacción: al editar, quien sale de la convocatoria recupera su franja anterior y el resto se recalcula; con citas confirmadas en la franja nueva, lo mismo que al crear (el hueco reservado no se toca).
- **Topes** (2 dic 2026): al guardar, `EventoAgenda` rechaza un desplazamiento de ida o de vuelta por encima del máximo por trayecto del centro y, en los dinamizadores, una duración por encima de la máxima (parámetros del tipo de centro, `docs/modulo-tipo-centro.md` §4). Los eventos internos no tienen tope de duración.
- Un evento dinamizador no admite ciudadanos referenciados (pivote `EventoCiudadano`, RN-14 de comunitaria).
- **Calendario:** la agenda dinamizadora lleva color e icono propios, el desplazamiento se pinta delante y detrás con la etiqueta «Desplazamiento» (entradas aparte, sin rayado en el calendario del profesional; la agenda del centro lo pinta con trama, `docs/modulo-agenda-centro.md`), hay filtro mostrar / ocultar / solo y total de horas del periodo (reunión y desplazamiento por separado). Los cancelados no se pintan. Los dinamizadores enlazan a su reunión o actividad del módulo y no se editan desde el formulario general.

---

### 2.11 Subdominio Citas (fase 2026-09)

Diseño en `docs/modulo-citas.md`; instrucciones en `docs/instrucciones-cli/2026-09-citas-implementacion.md`.

| Tabla | Modelo | Qué guarda |
|---|---|---|
| `tipos_cita` (+ pivote con `tipos_slot`) | `TipoCita` | Tipo de cita: `codigo` inmutable con citas, `nombre` interno, `etiqueta_publica` (lo que ve quien cita y la persona), `herramienta` que abre *Atender*, modalidad por defecto, si requiere Historia Social. Filament: `TipoCitaResource` |
| `solicitudes_cita` | `SolicitudCita` | La demanda: persona, centro, canal, tipo, urgencia, destino (referencia, profesional, servicio, primer libre), ventana `no_antes_de`/`no_despues_de`, motivo y observaciones (cifrados), contexto polimórfico (p. ej. un seguimiento), estado y quién la gestiona |
| `cita_eventos` | `CitaEvento` | Historial de citas y solicitudes. **Solo inserción**: un trigger de PostgreSQL rechaza UPDATE y DELETE; no entra en la purga de `audits` |
| `cita_acompanantes` | `CitaAcompanante` | Quién acompañó a la persona (relación del catálogo `cita.relacion_acompanante` y persona enlazada o nombre cifrado). Solo registro |

`HorarioCentro` suma `plazos_urgencia` (días laborables por urgencia) y `dias_aviso_cierre_supervisor`. `plan_apuntes` y `registros_atencion` suman `cita_id` (y el apunte, `evento_agenda_id`).

**Servicios:** `SolicitudCitaService` (crear, tomar, soltar, desistir, anular, fecha límite), `BusquedaHuecosService` (propone huecos; la persona elige), `CitacionService` (citar, citar directo, reprogramar, cancelar, recibir externa), `AtencionCitaService` (cierre implícito, incomparecencia, acompañantes, identificar, pedir cambio), `AvisosCitas` (alertas). Job diario `CitaCierreJob` (pendientes de cierre y avisos).

**Permisos:** `citas.solicitar`, `citas.gestionar`, `citas.atender`, `citas.supervisar`; políticas `SolicitudCitaPolicy` y `CitaPolicy` (regla de citas propias, RN-05 bis).

**Interfaz:** bandeja de citación (`agenda.citas.bandeja`), cita directa en ventanilla o por teléfono (`agenda.citas.nueva`), detalle e historial (`agenda.citas.show`), «Solicitar cita» en la ficha de Intervención y agenda del profesional.

---

## 3. Servicios de dominio

### 3.1 DisponibilidadService ✅

Calcula los slots disponibles para un profesional, un tipo de slot y un rango de fechas. No genera slots: consulta los ya materializados filtrando por estado. Implementado en `Modules/Agenda/app/Services/DisponibilidadService.php`.

```
DisponibilidadService::obtenerSlots(
    usuarioId: int,
    centroId: int,
    tipoSlotId: int,
    desde: Carbon,
    hasta: Carbon,
    incluirUrgencias: bool = false
): Collection<Slot>
```

- `incluirUrgencias = false` (defecto): solo estados `disponible`. Adecuado para canal externo y consultas ciudadanas.
- `incluirUrgencias = true`: incluye también `bloqueado_urgencia`. Para canal interno, supervisores y reasignaciones asistidas.
- Filtra siempre por `centro_id`, garantizando que los profesionales itinerantes solo tienen disponibilidad en el centro correcto.

### 3.2 CuadranteGeneratorService ✅

Genera el borrador de `LineaCuadrante` para un mes a partir del `HorarioCentro` vigente y los `PerfilHorarioProfesional` activos. Aplica las `ExcepcionProfesional` ya conocidas para el período. Implementado en `Modules/Agenda/app/Services/CuadranteGeneratorService.php`.

- `generarBorrador(CuadranteMes)`: crea `LineaCuadrante` por profesional por día laborable. Usa bulk `insert()` para eficiencia. Las excepciones preexistentes generan líneas con `anulada = true` (no slots).
- `generarYPublicarAutomaticamente(Centro, int $anyo, int $mes)`: crea el `CuadranteMes`, genera borrador, publica y materializa slots. Solo en modo `basico` (`generado_automaticamente = true`).

En modos `estandar` y `avanzado`, la propuesta es siempre un borrador que el supervisor debe revisar y publicar. La integración con IA (modo `avanzado`) está diferida.

### 3.3 SlotMaterializadorService ✅

Al publicar un `CuadranteMes`, genera los registros `Slot` a partir de las `LineaCuadrante`. Implementado en `Modules/Agenda/app/Services/SlotMaterializadorService.php`.

- Aplica los buffers del `HorarioCentro` (inicio y fin de jornada).
- Genera la **rejilla única** descrita abajo: la duración, la reserva de urgencias y el tipo de slot son los del tipo de centro. Los huecos de urgencia (`floor` del porcentaje) se crean como `bloqueado_urgencia`; el resto como `disponible`.
- Excluye líneas con `anulada = true`.

**Cuadrantes sin huecos** (29 nov 2026): `MotivoCuadranteVacio` dice por qué un cuadrante se queda sin huecos: sin horario vigente ese mes, tipo de centro sin tipo de slot de citas o sin perfiles horarios (líneas). La publicación automática (`agenda:publicar-cuadrantes`, `PublicacionAutomaticaCuadrantes`) salta el centro y avisa a la supervisión de su UO con el motivo, una vez por centro y mes y solo a centros activos (un centro que ya tiene cuadrante se salta sin aviso). La publicación manual (`CuadrantePublicadorService::publicar`, que ahora devuelve la advertencia) la muestra en la pantalla del cuadrante del supervisor, en el cuadrante mensual y en Filament, en vez de terminar en silencio.

**Rejilla única (DS-2026-12-03-07 y 11, 3 dic 2026).** Cada franja de la jornada se divide en huecos de la duración de cita del tipo de centro (`duracion_cita_min`), todos del tipo de slot de las citas (`tipo_slot_citas_id`). El último `porcentaje_urgencias` % de cada franja queda en reserva de urgencias. No se crea un hueco que se solape con otro del profesional. Sin tipo de slot de citas no se genera nada, y la publicación lo avisa. El horario del centro ya no tiene tipos de slot. `agenda:regenerar-rejilla [--simular]` pasa los cuadrantes publicados a la rejilla única: borra desde mañana los huecos libres sin cita, los vuelve a generar, vuelve a bloquear los eventos y aplica los ajustes.

**Ajustes de la supervisión.** En el cuadrante, la supervisión del centro (`CuadranteMesPolicy::ajustar`) cambia una hora por otro de los tipos de slot del tipo de centro, para un profesional y unos días de la semana del mes (`ajustes_cuadrante`). Se aplica desde mañana. La parte de un hueco de cita que el ajuste no cubre pasa al tipo del tiempo sobrante (`tipo_slot_resto_id`). Una cita confirmada se queda: ese día el ajuste no se aplica y se lista para reprogramarla. Quitar el ajuste devuelve, desde mañana, la rejilla de citas. Los ajustes pasan al cuadrante del mes siguiente.

**Personal nuevo (B16, DS-2026-12-03-08).** Al verificar la supervisión el perfil horario, el profesional se añade al cuadrante publicado del mes (y del siguiente si está publicado) desde ese día, sin tocar lo existente, y la supervisión recibe un aviso. Con el perfil pendiente no se añade nada, y el aviso de adscripción lo dice. En el cuadrante, «Añadir al cuadrante publicado» hace lo mismo a mano, y repetirlo no duplica.

**Tipo de cita genérico.** «cita» solo se da en huecos de Entrevista (DS-2026-12-03-12).

### 3.4 GestionAusenciaService ✅

Servicio operativo que gestiona el flujo cuando un profesional no se presenta. Implementado en `Modules/Agenda/app/Services/GestionAusenciaService.php`.

- `procesarAusencia(int $usuarioId, int $centroId, Carbon $fecha)`: cancela las citas `confirmada` del profesional con `motivo_cancelacion = 'Ausencia del profesional'` y devuelve candidatos de reasignación. En modos `estandar`/`avanzado`: candidatos = slots `bloqueado_urgencia` de otros profesionales. En modo `basico`: candidatos = slots `disponible` de otros profesionales.
- `reasignar(Cita, Slot $destino, int $supervisorId, string $motivo)`: crea `ReasignacionCita`, actualiza la cita con el nuevo profesional/slot y marca el slot destino como `reservado`. El slot original permanece en su estado.

**Nota sobre el estado de las citas canceladas:** las ausencias sobrevenidas generan citas en estado `cancelada` (no `no_show_profesional`). El estado `no_show_profesional` queda reservado para incumplimientos injustificados; la distinción es relevante para estadísticas de gestión.

### 3.5 SlotExpirationJob ✅

Job programado que se ejecuta al final de cada día laboral. Implementado en `Modules/Agenda/app/Jobs/SlotExpirationJob.php`.

- `bloqueado_urgencia` + fecha pasada → `expirado`.
- `disponible` + fecha pasada → `no_ocupado`.
- `reservado` + fecha pasada + sin cita en estado `confirmada` o `completada` → `no_ocupado` (no-shows de ciudadano cuyo slot no fue liberado manualmente).

No realiza ninguna acción sobre profesionales ni sobre citas.

---

## 4. Integraciones

### 4.1 Canal API externo (citas entrantes)

> **Fase Citas:** la entrada pasa por `CitacionService::recibirExterna()` con el adaptador `AdaptadorCitaPrevia` (mock `MockCitaPrevia` activo por defecto, principio 4.6). Si la persona no se puede identificar, la cita queda *pendiente de identificar* (`ciudadano_id` null) y aparece en la bandeja de citación. El contrato real con Cita Previa está pendiente (BACKLOG).

Las citas pueden llegar desde sistemas externos (p. ej., el sistema centralizado de Cita Previa del Ayuntamiento de Madrid). El módulo expone un endpoint para recepción de citas que sigue el patrón adaptador (Principio 4.6).

```
POST /api/v1/operacional/citas
```

El adaptador valida que el slot existe, está disponible y que el tipo de slot admite `origen_permitido = api_externa` o `ambos`. Crea la `Cita` con `origen = api_externa` y guarda la `referencia_externa` para trazabilidad y sincronización.

Los slots de urgencia (`bloqueado_urgencia`) nunca se exponen al canal externo.

El mock adapter (activo por defecto en desarrollo) simula la recepción de citas externas sin conexión real.

### 4.2 Canal API externo (citas salientes)

Cuando se cancela o modifica una cita con `origen = api_externa`, el sistema notifica al sistema externo mediante el adaptador correspondiente. El mock adapter registra la notificación sin enviarla.

### 4.3 Integración con Módulo Mensajes

Las siguientes situaciones generan alertas (Módulo Mensajes):

- Slot de urgencia consumido: aviso al supervisor del centro.
- Cita reasignada: alerta al ciudadano afectado (si hay canal disponible) y al profesional nuevo.
- Conflicto de espacio al crear un evento: aviso al creador.
- Cuadrante publicado: aviso a todos los profesionales del centro.
- Citas (`AvisosCitas`): solicitud creada (a `consulta_basica` del centro), solicitud fuera de plazo (supervisor), cita pendiente de cierre (profesional) y pendiente de cierre prolongada (supervisor).

La cita y el slot son elementos enlazables de un mensaje (`TipoContextoMensaje::Cita` y `Slot`); *Pedir cambio* abre un hilo con el supervisor enlazado a la cita.

### 4.4 Integración con Módulo Intervención

La integración se invierte (fase Citas): ya no hay apunte automático. Es el **apunte** (o, sin Historia Social, el **registro de atención**) vinculado por `cita_id` el que completa la cita (`CierreCitaObserver` → `AtencionCitaService`). *Atender* abre la ficha con la herramienta del tipo de cita y la cita enlazada; desde la ficha, si hay cita con el profesional hoy o pendiente de cierre, se propone vincularla (marcado por defecto). No se vincula un apunte a una cita con incomparecencia o cancelada, salvo supervisión con motivo. El detalle del apunte en el timeline muestra las secciones *Cita* y *Coordinación*.

### 4.5 Nombre de la persona citada y personas protegidas (B12, 3 dic 2026)

El nombre de la persona citada sigue la regla de la ficha para el rol del usuario (`PresentacionPersona::nombreEnAgenda()`): la persona protegida que el usuario no puede ver sale como «Persona con protección especial», sin documento ni teléfono. Vale en la agenda del profesional, el detalle de la cita, la bandeja de citación, las ausencias y la reasignación, y también para el profesional de encargo con el encargo cerrado. En la agenda del centro, la protegida sale como «Cita» (RN-AC-04 de `modulo-agenda-centro.md`).

---

## 5. Interfaz: separación Filament / Livewire

Siguiendo el Principio 4.12. El `modo_agenda` del centro determina qué elementos de la interfaz se muestran activos.

**Filament (configuración):**
- `HorarioCentroResource` — gestión del horario del centro
- `TipoCentroResource` («Tipos de centro») — configuración del tipo de centro, incluido el modo de agenda (P1, 9 dic 2026; `adm_sistema`)
- `TipoSlotResource` — tipos de slot y sus reglas *(modos estandar y avanzado)*
- `PerfilHorarioProfesionalResource` — perfiles horarios de los profesionales
- `ExcepcionProfesionalResource` — introducción de excepciones por el supervisor (formulario adaptado al modo)
- `CuadranteMesResource` — generación, revisión y publicación del cuadrante *(modos estandar y avanzado; en básico solo visualización)*

**Livewire (operación):**
- Vista de agenda del profesional — calendario personal con citas y eventos (todos los modos)
- Vista de agenda del ciudadano — citas activas e historial (todos los modos)
- Vista de gestión de ausencias — pantalla simplificada en modo básico; asistida con slots de urgencia en modos estandar y avanzado
- Vista de cuadrante del centro — visión agregada del equipo para el supervisor *(modos estandar y avanzado)*
- Agenda del centro (`AgendaCentroPage`, `/citacion/agenda`) — gestor de agenda para recepción: semana y día del centro y semana de un profesional, con huecos, citas, eventos y ausencias de todos los profesionales del centro; dar, reprogramar y cancelar citas (todos los modos; en básico, sin tipos de hueco ni urgencias). Permiso `agenda.ver_centro`. Ver `docs/modulo-agenda-centro.md`.

---

## 6. Paquetes de soporte

- **`spatie/laravel-period`** — manejo de períodos de tiempo con operaciones de intersección y diferencia. Clave para `DisponibilidadService` al cruzar franjas del cuadrante con excepciones.
- **`recurr/recurr`** — generación de secuencias de fechas a partir de reglas de recurrencia (RRULE). Útil en `CuadranteGeneratorService` para proyectar el horario habitual del profesional sobre el mes.

---

## 7. Decisiones pendientes

- **Generación IA de cuadrantes:** diseño del componente IA (modelo, inputs, outputs, criterios de calidad de la propuesta). Requiere definir qué métricas de demanda histórica se usan como input. Decisión diferida: pendiente de datos históricos suficientes en el sistema.

- **Notificación al ciudadano por cambio de cita:** depende del canal de comunicación disponible (carpeta ciudadana, SMS, email). Diferido a la definición del módulo de comunicaciones ciudadanas.

- **Integración RRHH vía API:** el campo `origen = api_rrhh` en `ExcepcionProfesional` está preparado para la integración futura. El adaptador mock está activo por defecto. La definición del contrato API se diferiere hasta que se identifique el sistema de RRHH del municipio que adopte VIDA 360.

- **Visibilidad del cuadrante para el profesional:** definir qué parte del cuadrante puede ver y editar el profesional sobre el suyo propio (solicitud de cambio de franja, visualización de compañeros...). Diferido al diseño de la interfaz Livewire.

- **Gestión de conflictos de espacio:** actualmente solo genera aviso. Evaluar en fases posteriores si se justifica un sistema de reserva de espacios con bloqueo efectivo.

- **Estrategia de adopción por modos:** definir el proceso de activación del módulo Agenda en un centro nuevo (qué configuración mínima es necesaria para cada modo, qué hace el sistema si un centro no tiene `HorarioCentro` configurado). Diferido al diseño de la interfaz de onboarding.

- **Migración entre modos:** cuando un centro sube de `basico` a `estandar`, los cuadrantes generados automáticamente y los eventos simplificados existentes son compatibles con el modelo completo sin transformación. Conviene documentar esto explícitamente en la guía de adopción para evitar resistencias.

---

## 8. Pruebas Funcionales

Las pruebas están organizadas por área funcional. Para cada prueba se indica el **contexto** necesario, los **pasos** y el **resultado esperado**. Las pruebas marcadas con ⚠️ han revelado durante su redacción aspectos a aclarar o posibles huecos en las especificaciones — se documentan al final de esta sección.

**Última ejecución:** 2026-05-20 — `php vendor/bin/phpunit --filter="Modules\\\\Agenda"`
**Resultado:** 45 tests — 45 pasan ✅ — 0 pendientes — 0 fallos ❌

| Área | Tests | Estado | Implementado con |
|---|---|---|---|
| PF-01 Configuración horario | 4/4 | ✅ | `HorarioCentro`, `SlotMaterializadorService` |
| PF-02 Perfil horario | 4/4 | ✅ | `PerfilHorarioProfesional::booted()`, `SlotMaterializadorService` |
| PF-03 Cuadrante mensual | 5/5 | ✅ | `CuadranteGeneratorService`, `SlotMaterializadorService` |
| PF-04 Slots y disponibilidad | 5/5 | ✅ | `DisponibilidadService`, `SlotExpirationJob`, `EventoAgenda::agregarProfesionales()` |
| PF-05 Ciclo de vida cita | 8/8 | ✅ | `CitaObserver`, `Cita::completar/cancelar/noShowCiudadano()` |
| PF-06 No-show ciudadano | 3/3 | ✅ | `Cita::noShowCiudadano()` |
| PF-07 No-show profesional | 5/5 | ✅ | `GestionAusenciaService`, `ExcepcionProfesionalObserver` |
| PF-08 Eventos de agenda | 4/4 | ✅ | `BloqueoAgendaEventoService::agregarProfesionales()`, `EventoAgenda::detectarConflictoEspacio()` |
| PF-09 Profesionales itinerantes | 2/2 | ✅ | `DisponibilidadService`, `ExcepcionProfesionalObserver` |
| PF-10 Integridad y casos límite | 5/5 | ✅ | `CuadranteGeneratorService`, `SlotMaterializadorService` |

---

### PF-01 — Configuración de horario de centro

**PF-01.1 ✅ — Horario con buffer de inicio**
Contexto: centro en modo `estandar`, horario de atención al público de 9:00 a 14:00, buffer de inicio de 30 minutos.
Pasos: publicar cuadrante y materializar slots para un día laborable.
Esperado: el primer slot disponible comienza a las 9:30, no a las 9:00. No existen slots entre 9:00 y 9:30.

**PF-01.2 ✅ — Solo un horario vigente por centro**
Contexto: centro con horario A vigente hasta el 31 de agosto y horario B vigente desde el 1 de septiembre.
Pasos: consultar el horario vigente el 1 de septiembre.
Esperado: el sistema devuelve el horario B. El horario A no aparece como vigente.

**PF-01.3 ✅ — Horario de verano sin fecha de fin**
Contexto: centro con un único horario sin `vigente_hasta` (null).
Pasos: consultar el horario vigente para cualquier fecha futura.
Esperado: el sistema devuelve ese horario indefinidamente. No hay error por `vigente_hasta` null.

**PF-01.4 ✅ — Día no laborable**
Contexto: horario con `dias_laborables = [1,2,3,4,5]` (L-V).
Pasos: materializar slots para un sábado.
Esperado: no se generan slots para ese día.

---

### PF-02 — Perfil horario del profesional

**PF-02.1 ✅ — Profesional con horario reducido**
Contexto: centro con atención de 8:30 a 15:00. Profesional con perfil horario de 9:30 a 14:00 (conciliación familiar).
Pasos: materializar slots para ese profesional en un día laborable.
Esperado: los slots del profesional comienzan a las 9:30 (más el buffer si aplica). No existen slots para ese profesional entre 8:30 y 9:30.

**PF-02.2 ✅ — Profesional itinerante en dos centros**
Contexto: profesional con perfil en Centro A (L-X, 9:00-14:00) y perfil en Centro B (J-V, 9:00-14:00).
Pasos: materializar cuadrantes de ambos centros para el mismo mes.
Esperado: el profesional tiene slots en Centro A los lunes, martes y miércoles, y slots en Centro B los jueves y viernes. No hay solapamiento.

**PF-02.3 ✅ — Solapamiento de perfiles en el mismo centro**
Contexto: se intenta crear un segundo perfil activo para el mismo profesional y centro.
Pasos: intentar guardar el segundo perfil con `activo = true`.
Esperado: el sistema lanza `LogicException` (validación en `PerfilHorarioProfesional::booted()` → evento `saving`). Los perfiles con `activo = false` para el mismo combo no están sujetos a esta restricción.

**PF-02.3b ✅ — Perfil inactivo no bloquea la creación de un activo**
Contexto: existe un perfil histórico con `activo = false` para el mismo profesional y centro.
Pasos: crear un nuevo perfil con `activo = true`.
Esperado: el sistema lo acepta sin error. El perfil inactivo no impide la creación del activo.

---

### PF-03 — Cuadrante mensual

**PF-03.1 ✅ — Generación de borrador en modo estándar**
Contexto: centro en modo `estandar` con tres profesionales con perfiles activos.
Pasos: solicitar generación del cuadrante para el mes siguiente.
Esperado: se crea un `CuadranteMes` en estado `borrador` con `generado_automaticamente = false`. Se generan `LineaCuadrante` para cada profesional en cada día laborable del mes. El cuadrante no tiene efecto sobre los slots (aún no publicado).

**PF-03.2 ✅ — Publicación del cuadrante**
Contexto: cuadrante en estado `borrador`.
Pasos: el supervisor publica el cuadrante.
Esperado: el estado cambia a `publicado`. Se registran `publicado_en` y `publicado_por_id`. Se materializan los slots del mes.

**PF-03.3 ✅ — No se puede publicar un cuadrante si ya existe uno publicado para ese centro y mes**
Contexto: ya existe un `CuadranteMes` en estado `publicado` para el Centro A en enero 2026.
Pasos: intentar publicar un segundo cuadrante para el mismo centro y mes.
Esperado: el sistema rechaza la operación. ⚠️ *Este caso no está explícitamente cubierto en las especificaciones. El índice unique sobre `(centro_id, anyo, mes)` en la tabla impide duplicados en base de datos, pero la capa de aplicación debería dar un mensaje comprensible al supervisor.*

**PF-03.4 ✅ — Generación automática en modo básico**
Contexto: centro en modo `basico`.
Pasos: el job de inicio de mes se ejecuta.
Esperado: se crea y publica automáticamente un `CuadranteMes` con `generado_automaticamente = true`. El supervisor no ha tenido que hacer nada. El cuadrante refleja el horario estándar del centro para todos los profesionales activos.

**PF-03.5 ✅ — Excepción conocida incorporada en el borrador**
Contexto: profesional con una `ExcepcionProfesional` de tipo `vacaciones` del día 10 al 20 del mes que se va a generar.
Pasos: generar el cuadrante del mes.
Esperado: las `LineaCuadrante` del profesional para los días 10 al 20 aparecen con `anulada = true` y `excepcion_id` referenciando la excepción. No se generan slots para esas fechas.

---

### PF-04 — Slots y disponibilidad

**PF-04.1 ✅ — Materialización correcta de slots**
Contexto: horario de atención de 9:00 a 14:00, buffer de inicio 30 minutos, tipo de slot "Entrevista TSR" de 45 minutos, porcentaje de urgencias 20%. La franja útil es de 9:30 a 14:00 = 270 minutos → 6 slots de 45 minutos.
Pasos: materializar slots para un día con un profesional con jornada completa.
Esperado: se generan 6 slots de 45 minutos entre 9:30 y 14:00. El 20% de 6 = 1,2 → **redondeo hacia abajo = 1 slot** en estado `bloqueado_urgencia`. Los 5 restantes en estado `disponible`. La regla de redondeo es siempre hacia el entero inferior (`floor`).

**PF-04.2 ✅ — Slots de urgencia no visibles en canal externo**
Contexto: slot en estado `bloqueado_urgencia`.
Pasos: consultar disponibilidad a través del canal API externo.
Esperado: el slot no aparece en la respuesta. Solo aparecen slots en estado `disponible` cuyo `tipo_slot.origen_permitido` es `api_externa` o `ambos`.

**PF-04.3 ✅ — Slot bloqueado por evento**
Contexto: slot en estado `disponible` a las 10:00. Se crea un `EventoAgenda` que cubre las 10:00-11:00 para ese profesional.
Pasos: crear el evento.
Esperado: el slot de las 10:00 cambia a estado `bloqueado_evento`. El slot ya no aparece como disponible para reserva.

**PF-04.4 ✅ — Expiración de slot de urgencia no consumido**
Contexto: slot en estado `bloqueado_urgencia` para las 10:00 de hoy. La hora ha pasado sin que se haya asignado.
Pasos: el `SlotExpirationJob` se ejecuta.
Esperado: el slot pasa a estado `expirado`. No se realiza ninguna acción sobre el profesional ni sobre otras entidades.

**PF-04.5 ✅ — Expiración de slot disponible no reservado**
Contexto: slot en estado `disponible` para las 11:00 de hoy. La hora ha pasado sin reserva.
Pasos: el `SlotExpirationJob` se ejecuta.
Esperado: el slot pasa a estado `no_ocupado`.

---

### PF-05 — Ciclo de vida de una cita

**PF-05.1 ✅ — Creación de cita desde canal interno**
Contexto: slot en estado `disponible`.
Pasos: quien da citas (`consulta_basica`) o el supervisor crea la cita a través de `CitacionService`.
Esperado: se crea la `Cita` en estado `confirmada` con `origen = interno` y su solicitud. El slot asociado cambia a estado `reservado`. Un usuario solo con `intervencion` recibe 403 (también TF-CIT-25). *Reescrito en la fase Citas: `Citas/RevisionAgendaTest`.*

**PF-05.2 ✅ — Creación de cita desde API externa**
Contexto: slot disponible cuyo `tipo_slot.origen_permitido = ambos`.
Pasos: el sistema externo envía una petición `POST /api/v1/operacional/citas` con los datos del slot y un `referencia_externa`.
Esperado: se crea la `Cita` con `origen = api_externa` y `referencia_externa` registrada. El slot pasa a `reservado`.

**PF-05.3 ✅ — Intento de cita sobre slot no disponible desde API externa**
Contexto: slot en estado `reservado` (ya tiene cita).
Pasos: la API externa intenta crear una segunda cita sobre el mismo slot.
Esperado: el sistema rechaza la petición con error apropiado (HTTP 409 o similar). No se crea ninguna cita. El slot permanece en `reservado`.

**PF-05.4 ✅ — Intento de cita sobre slot de urgencia desde API externa**
Contexto: slot en estado `bloqueado_urgencia`.
Pasos: la API externa intenta crear una cita sobre ese slot.
Esperado: el sistema rechaza la petición. Los slots de urgencia no son visibles ni reservables desde el canal externo.

**PF-05.5 ✅ — Marcado de cita como completada**
Contexto: cita en estado `confirmada`, la hora ha llegado.
Pasos: el profesional registra un apunte vinculado a la cita.
Esperado: la cita pasa a estado `completada` con `completada_en` (TF-CIT-29). No hay acción manual de completar ni apunte automático (`genera_apunte_automatico` se ha retirado). *Reescrito en la fase Citas: `Citas/RevisionAgendaTest`.*

**PF-05.6 ✅ — Cancelación de cita activa**
Contexto: cita en estado `confirmada`, la hora aún no ha llegado.
Pasos: el supervisor cancela la cita indicando un motivo.
Esperado: la cita pasa a estado `cancelada`. Se registran `cancelado_por_id` y `motivo_cancelacion`. El slot vuelve a estado `disponible`. Si la cita tenía `origen = api_externa`, se notifica al sistema externo.

**PF-05.7 ✅ — Cancelación de cita cuya hora ya ha pasado**
Contexto: cita en estado `confirmada` para las 10:00 de hoy. Son las 11:00.
Pasos: el supervisor cancela la cita.
Esperado: el sistema permite la cancelación retroactiva. Antes de ejecutarla, comprueba si existen apuntes en Historia Social o actividades asociadas a esa cita. Si los hay, los muestra al supervisor en una pantalla de confirmación para que tome una decisión informada. Si el supervisor confirma, la cita pasa a `cancelada`. El slot, cuya hora ya ha pasado, permanece en estado `no_ocupado` (no vuelve a `disponible`). Si la cita tenía `origen = api_externa`, se notifica al sistema externo.

**PF-05.8 ✅ — Cancelación retroactiva con apuntes asociados**
Contexto: cita completada hace dos días con un apunte en Historia Social generado automáticamente.
Pasos: el supervisor intenta cancelar la cita.
Esperado: el sistema muestra al supervisor los apuntes y actividades vinculadas a la cita antes de permitir la cancelación. El aviso es explícito: "Esta cita tiene 1 apunte asociado en Historia Social. ¿Desea continuar con la cancelación?" El supervisor puede cancelar la acción o confirmar. Si confirma, la cita pasa a `cancelada` pero los apuntes ya existentes en Historia Social **no se eliminan** — su existencia queda registrada como contexto. Esta cautela previene errores como cancelar la cita equivocada o anular registros clínicos por error.

---

### PF-06 — No-show del ciudadano

**PF-06.1 ✅ — Registro de no-show**
Contexto: cita en estado `confirmada` para las 10:00. El ciudadano no se presenta.
Pasos: el profesional marca manualmente la cita como no-show.
Esperado: la cita pasa a estado `no_show_ciudadano`. El slot permanece como estaba (no vuelve a `disponible` — la franja ya ha pasado o está en curso). Se registra la incidencia para estadísticas.

**PF-06.2 ✅ — No-show con cancelación anticipada: reasignación del slot**
Contexto: el ciudadano llama con unas horas de antelación para cancelar su cita de las 16:00. El slot está en estado `reservado`.
Pasos: quien da citas (`consulta_basica`) o el supervisor registra la cancelación con `pedido_por = ciudadano`; el profesional de la cita no puede hacerlo (TF-CIT-26). *Reescrito en la fase Citas: `Citas/RevisionAgendaTest`.*
Esperado: la cita pasa a estado `cancelada` con `motivo_cancelacion` indicando cancelación por el ciudadano. El slot vuelve a estado `disponible`. Puede asignarse a un ciudadano que acuda sin cita previa o gestionarse como disponibilidad ordinaria. Este caso se diferencia del no-show puro en que hay margen de actuación.

**PF-06.3 ✅ — No-show en el momento: el profesional dedica el hueco a otras tareas**
Contexto: el ciudadano no se presenta a su cita de las 10:00. El profesional espera el tiempo razonable y lo registra como no-show.
Pasos: el profesional marca la cita como `no_show_ciudadano`.
Esperado: la cita pasa a estado `no_show_ciudadano`. El slot permanece en `reservado` — no se libera porque la franja ya está en curso o ha pasado y el profesional la ha dedicado a otras tareas. No se requiere ninguna acción adicional del sistema. El slot expirará a `no_ocupado` cuando el job de expiración lo procese al final del día.

---

### PF-07 — No-show del profesional y reasignación

**PF-07.1 ✅ — Registro de ausencia sobrevenida**
Contexto: profesional con citas confirmadas para hoy.
Pasos: el supervisor llama a `GestionAusenciaService::procesarAusencia()` para el profesional y fecha.
Esperado: las citas confirmadas pasan a estado `cancelada` con `motivo_cancelacion = 'Ausencia del profesional'`. El servicio devuelve las citas canceladas y los candidatos de reasignación (slots `bloqueado_urgencia` de otros profesionales en modo estándar/avanzado).

*Nota sobre el estado:* una ausencia sobrevenida no es un no-show en el sentido de incumplimiento del profesional, sino una circunstancia que genera cancelaciones que deben reagendarse. El estado `cancelada` con un `motivo_cancelacion` descriptivo ("ausencia del profesional") refleja mejor la realidad que `no_show_profesional`, que queda reservado para situaciones de abandono sin justificación. Esta distinción es relevante para las estadísticas.

**PF-07.2 ✅ — Reasignación de cita a slot de urgencia**
Contexto: cita en estado `no_show_profesional`. Existe un slot de urgencia disponible en otro profesional para una franja compatible.
Pasos: el supervisor selecciona el slot de urgencia y confirma la reasignación.
Esperado: se crea un registro `ReasignacionCita` vinculando la cita original con el nuevo slot. La cita vuelve a estado `confirmada` con el nuevo profesional. El slot de urgencia pasa a estado `reservado`. El slot original permanece en su estado (el profesional estuvo ausente). Se genera alerta al profesional nuevo y, si hay canal disponible, al ciudadano.

**PF-07.3 ✅ — No hay slots de urgencia disponibles**
Contexto: cita en estado `no_show_profesional`. No hay slots de urgencia disponibles en el centro para esa franja.
Pasos: el supervisor intenta gestionar la reasignación.
Esperado: el sistema informa de que no hay slots de urgencia disponibles. El supervisor puede buscar slots ordinarios disponibles de otros profesionales o dejar la cita en estado `no_show_profesional` para gestionarla después.

**PF-07.4 ✅ — Reasignación en modo básico**
Contexto: centro en modo `basico`. Profesional ausente con citas.
Pasos: el supervisor gestiona la ausencia.
Esperado: el sistema muestra las citas afectadas. El supervisor puede reasignar cada una manualmente a un slot disponible de cualquier otro profesional. No hay filtro de urgencias porque el modo básico no tiene slots de urgencia.

**PF-07.5 ✅ — Excepción registrada tras publicación del cuadrante**
Contexto: cuadrante publicado para el mes actual. El día 15 se registra una baja médica para un profesional a partir del día 20.
Pasos: el supervisor crea una `ExcepcionProfesional` con `afecta_disponibilidad = true` para los días 20-31.
Esperado: las `LineaCuadrante` del profesional para los días 20-31 se marcan como `anulada = true`. Los slots ya materializados para esas fechas que estaban en estado `disponible` o `bloqueado_urgencia` pasan al nuevo estado `anulado`. Las citas ya confirmadas en esas fechas pasan a estado `cancelada` con motivo "excepción del profesional". Se genera una alerta al supervisor listando las citas canceladas y pendientes de reagendización. Los slots en estado `reservado` (con cita) no se anulan automáticamente hasta que la cita sea cancelada o reasignada.

*Implicación en el modelo:* esto requiere añadir el estado `anulado` al enum `EstadoSlot`. Un slot `anulado` no es `expirado` (que implica que el tiempo pasó sin usarse) sino que fue activamente invalidado por una excepción. Mantener esta distinción es útil para las estadísticas de gestión de agendas.

---

### PF-08 — Eventos de agenda

**PF-08.1 ✅ — Creación de evento sin conflicto**
Contexto: profesional con slots disponibles en la franja 10:00-11:00. Se crea un evento de reunión de equipo para esa franja.
Pasos: el supervisor crea el evento con ese profesional convocado.
Esperado: los slots de la franja 10:00-11:00 de ese profesional pasan a `bloqueado_evento`. El evento aparece en el calendario del profesional.

**PF-08.2 ✅ — Creación de evento con cita ya confirmada**
Contexto: profesional con una cita confirmada a las 10:30. Se intenta crear un evento que cubre 10:00-11:00.
Pasos: el supervisor crea el evento.
Esperado: el sistema crea el evento pero genera un aviso indicando que existe una cita confirmada afectada. No bloquea la creación. El supervisor decide si cancela la cita manualmente. Los slots disponibles de la franja (los que no tenían cita) pasan a `bloqueado_evento`; el slot con cita permanece en `reservado`.

**PF-08.3 ✅ — Conflicto de espacio físico**
Contexto: sala A del centro reservada por un evento de 10:00 a 11:00. Se intenta crear un segundo evento en la misma sala y franja.
Pasos: el supervisor crea el segundo evento con sala A.
Esperado: el sistema genera un aviso de conflicto de espacio pero no bloquea la creación. El segundo evento queda registrado con sala A. Ambos eventos tienen el mismo espacio asignado y el sistema lo registra con el aviso correspondiente.

**PF-08.4 ✅ — Evento en modo básico**
Contexto: centro en modo `basico`. El supervisor quiere bloquear a dos profesionales de 11:00 a 12:00 por una reunión.
Pasos: el supervisor usa el formulario simplificado de evento: selecciona profesionales, franja horaria y motivo de lista corta.
Esperado: se crea el evento. Los slots de esa franja para esos profesionales pasan a `bloqueado_evento`. No se solicita espacio ni confirmación de asistencia.

---

### PF-09 — Profesionales itinerantes

**PF-09.1 ✅ — Disponibilidad solo en el centro correcto**
Contexto: profesional itinerante con perfil en Centro A (lunes) y Centro B (martes).
Pasos: consultar disponibilidad del profesional en Centro A un martes.
Esperado: no hay slots disponibles en Centro A ese martes — el profesional está asignado al Centro B ese día.

**PF-09.2 ✅ — Excepción que afecta a un centro, no al otro**
Contexto: profesional itinerante. Se registra una excepción de formación para el Centro A el día 15.
Pasos: consultar disponibilidad del profesional en Centro B el día 15.
Esperado: la disponibilidad en Centro B no se ve afectada. La excepción tiene `centro_id` de Centro A y solo afecta a ese centro. ⚠️ *Hay que verificar que `GestionAusenciaService` y `DisponibilidadService` siempre filtran por `centro_id` y no solo por `usuario_id` al gestionar excepciones.*

---

### PF-10 — Integridad y casos límite

**PF-10.1 ✅ — Cuadrante sin profesionales**
Contexto: centro sin ningún `PerfilHorarioProfesional` activo.
Pasos: intentar generar el cuadrante del mes.
Esperado: el sistema genera un cuadrante vacío (sin líneas) o informa de que no hay profesionales con perfil activo. No produce error.

**PF-10.2 ✅ — Tipo de slot con duración mayor que la franja de atención**
Contexto: horario de atención de 9:30 a 10:00 (30 minutos). Tipo de slot de 45 minutos.
Pasos: materializar slots.
Esperado: no se genera ningún slot para ese tipo de slot en esa franja — no cabe. El sistema registra internamente la incoherencia. La validación visual y el aviso al supervisor se implementarán en la fase de diseño del frontend: el formulario de configuración verificará en tiempo real que la duración de cada tipo de slot es compatible con la franja de atención y el buffer definidos, mostrando un aviso antes de guardar. También se incluirá el caso análogo de un slot cuya hora de inicio queda fuera del horario de atención (ej. tipo de slot configurado para las 17:00 cuando la jornada termina a las 15:00).

**PF-10.3 ✅ — Cambio de modo de agenda de básico a estándar**
Contexto: centro que lleva tres meses en modo `basico` con cuadrantes generados automáticamente, citas registradas y eventos simplificados.
Pasos: `adm_sistema` cambia el modo de agenda del tipo de centro a `estandar`.
Esperado: todos los datos históricos permanecen intactos. El próximo cuadrante deberá generarse y publicarse manualmente. Los eventos simplificados del pasado siguen visibles en el histórico. No se produce ningún error de integridad de datos.

**PF-10.4 ✅ — Slot asociado a una cita eliminada por soft delete**
Contexto: cita en estado `cancelada`, eliminada por soft delete.
Pasos: consultar el slot asociado.
Esperado: el slot existe y su estado refleja el último estado coherente (debería haber vuelto a `disponible` en el momento de la cancelación, o a `no_ocupado` si la hora ya había pasado). La cita es recuperable desde el histórico con soft delete.

**PF-10.5 ✅⚠️ — Dos cuadrantes en el mismo centro y mes**
Contexto: existe un cuadrante publicado. Se intenta crear un segundo cuadrante para el mismo centro y mes.
Pasos: crear el segundo cuadrante.
Esperado: el índice unique sobre `(centro_id, anyo, mes)` impide la creación a nivel de base de datos. La capa de aplicación debe capturar esta excepción y mostrar un mensaje comprensible.

---

### Huecos en las especificaciones identificados y resueltos durante la redacción de pruebas

| ID | Descripción | Decisión | Prueba relacionada |
|---|---|---|---|
| H-01 | Regla de redondeo para slots de urgencia cuando el porcentaje resulta en decimal | Redondeo hacia el entero inferior (`floor`) | PF-04.1 |
| H-02 | Cancelación retroactiva de cita pasada | Permitida, con pantalla de confirmación que muestra apuntes y actividades asociadas. Los apuntes existentes no se eliminan. | PF-05.7, PF-05.8 |
| H-03 | Comportamiento del hueco tras no-show del ciudadano | Dos casos distintos: cancelación anticipada (con margen) libera el slot; no-show en el momento el profesional dedica el tiempo a otras tareas y el slot expira normalmente | PF-06.2, PF-06.3 |
| H-04 | Estado de slots materializados cuando llega una excepción posterior | Nuevo estado `anulado` en `EstadoSlot`. Las citas confirmadas en esas fechas se cancelan con alerta al supervisor para reagendización | PF-07.1, PF-07.5 |
| H-05 | Aviso por configuración incoherente (duración de slot > franja disponible) | Validación en frontend en fase de diseño de interfaz. El backend no genera slots si no caben; el frontend previene la incoherencia antes de guardar | PF-10.2 |

**Implicación en el modelo derivada de H-04:** el enum `EstadoSlot` debe incluir el valor `anulado`. Actualizar la sección 2.7 y las instrucciones CLI en consecuencia.

---

## 9. Diagrama de entidades

```
HorarioCentro ──────────── Centro
    │
    └── TipoSlot

PerfilHorarioProfesional ── Usuario
                        └── Centro

ExcepcionProfesional ────── Usuario
                        └── Centro

CuadranteMes ───────────── Centro
    │
    └── LineaCuadrante ──── Usuario (profesional)
            │           └── ExcepcionProfesional (si anulada)
            │
            └── Slot ────── TipoSlot
                    │   └── Espacio (opcional)
                    │
                    └── Cita ──── Ciudadano
                            │ └── ReasignacionCita
                            └── [origen: interno | api_externa]

EventoAgenda ───────────── Centro
    │                   └── Espacio (opcional)
    └── [BelongsToMany] Usuario (profesionales convocados)
```
