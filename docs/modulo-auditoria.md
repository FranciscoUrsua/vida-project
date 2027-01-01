# Módulo Auditoría — Diseño Funcional

> **Estado:** implementado el 2026-06-14 (`CHANGELOG-062026.md`, «Módulo Auditoría — implementación completa»); auditoría de lectura de expedientes completada el 2026-10-02 (§3.5, `CHANGELOG-102026.md`).
>
> **Propósito:** registrar de forma fiable y completa todos los accesos a datos de ciudadanos, y exponer esos registros de manera útil para los profesionales y supervisores.

---

## 1. Introducción funcional

Todo acceso a un expediente de ciudadano queda registrado: quién ha accedido, cuándo y qué ha hecho. Este registro no es solo un log técnico interno: el trabajador social de referencia puede consultarlo desde la ficha de la persona. Si detecta un acceso que no reconoce, puede preguntar al profesional que lo realizó.

Este mecanismo convierte la auditoría en un instrumento de *accountability* profesional y de cultura organizativa, no solo de cumplimiento normativo. La transparencia interna es la mejor garantía de un uso responsable de la información.

La auditoría cubre cuatro tipos de operación: **lectura**, **creación**, **edición** y **eliminación**. Los accesos a expedientes de ciudadanos pertenecientes a colectivos especialmente protegidos se registran con la acción `acceso_restringido`, diferenciándolos para facilitar su revisión supervisora.

### Qué se audita y qué no

**Se auditan** todos los accesos intencionales a datos de ciudadanos realizados desde la capa de presentación (Livewire, Filament, API). Un acceso intencional es aquel que responde a una acción deliberada de un usuario: abrir una ficha, editar un campo, generar un documento.

**No se auditan** las cargas de relación automáticas de Eloquent (eager/lazy loading interno), las consultas de tablas de catálogos, ni los propios registros de auditoría. Los registros de auditoría son inmutables — no generan a su vez entradas de auditoría.

---

## 2. Modelo de datos

### Tabla `audits`

```
audits
  id                 bigint PK
  user_id            bigint FK → users (quién realizó la acción)
  accion             enum    → ver | crear | editar | eliminar | borrar | exportar | imprimir | acceso_restringido
  auditable_type     varchar (clase del modelo afectado)
  auditable_id       bigint  (id del registro afectado)
  ciudadano_id       bigint FK nullable → ciudadanos (ciudadano al que pertenece el dato)
  datos_antes        jsonb nullable (snapshot de campos auditables antes del cambio)
  datos_despues      jsonb nullable (snapshot de campos auditables después del cambio)
  ip                 inet
  user_agent         text nullable
  contexto           jsonb nullable (módulo, ruta, canal: web | api, metadatos adicionales)
  created_at         timestamptz
```

**Notas sobre el campo `ciudadano_id`:**
Permite recuperar eficientemente todos los accesos relacionados con un ciudadano concreto, independientemente del modelo consultado (ciudadano, historia social, apunte, valoración, plan, etc.). Sin este campo, reconstruir el historial de accesos a una persona requeriría un JOIN polimórfico costoso y propenso a omisiones.

Cada modelo auditable implementa el método `getCiudadanoId(): ?int` para que el `AuditService` pueda resolverlo automáticamente. En modelos que son directamente el ciudadano, devuelve `$this->id`. En modelos asociados (historia social, apunte, etc.), devuelve la FK correspondiente.

**Índices recomendados:**
- `(ciudadano_id, created_at DESC)` — para la vista contextual en ficha del ciudadano
- `(user_id, created_at DESC)` — para análisis de actividad por profesional
- `(auditable_type, auditable_id)` — para consultas polimórficas
- `(created_at)` — para la purga por retención y filtros temporales del supervisor

**No existe índice único.** Los registros de auditoría son inmutables y no-editables. No hay operación de UPDATE ni DELETE sobre esta tabla (salvo la purga por retención programada).

---

## 3. Componentes de implementación

### 3.1 Trait `Auditable`

El trait se aplica a todos los modelos Eloquent que manejan datos de ciudadanos. Cumple dos funciones:

1. **Declara la relación** `audits()` (morphMany).
2. **Activa el `AuditObserver`** vía `bootAuditable()`, que captura `created`, `updated` y `deleted`.
3. **Expone `camposAuditables()`**: lista de campos incluidos en los snapshots `datos_antes` / `datos_despues`. Por defecto, todos los fillables. Cada modelo puede sobreescribir este método para excluir campos sensibles de los snapshots (por ejemplo, campos cifrados en bruto, tokens internos).
4. **Declara `getCiudadanoId(): ?int`** como método que cada modelo debe implementar si corresponde a datos de un ciudadano.

El trait no audita lecturas. Las lecturas se registran explícitamente mediante `AuditService::registrarAcceso()`.

### 3.2 `AuditObserver`

Observador de Eloquent registrado automáticamente por el trait. Captura:

- `created` → acción `crear`, snapshot en `datos_despues`
- `updated` → acción `editar`, diff entre `getOriginal()` y `getChanges()` en `datos_antes` / `datos_despues`
- `deleted` → acción `eliminar`, snapshot en `datos_antes`

El observador resuelve el `user_id` desde `Auth::id()`. Si no hay usuario autenticado (proceso de consola, cola de trabajos), el registro se omite salvo que el contexto de ejecución establezca explícitamente un identificador de actuante.

El observador **no llama directamente** a `Audit::create()` — delega en `AuditService` para centralizar la lógica de resolución de `ciudadano_id` y `contexto`.

### 3.3 `AuditService`

Servicio inyectable que centraliza toda la lógica de registro. Es el único punto desde el que se crea un registro en `audits`.

**Método principal:**

```php
public function registrarAcceso(
    User $user,
    Model $modelo,
    string $accion = 'ver',
    ?int $ciudadanoId = null,
    array $contexto = [],
    ?array $datosAntes = null,
    ?array $datosDespues = null
): void
```

La resolución de `ciudadano_id` sigue este orden de prioridad:
1. El parámetro `$ciudadanoId` si se pasa explícitamente.
2. El resultado de `$modelo->getCiudadanoId()` si el modelo implementa el método.
3. `null` si ninguno de los anteriores está disponible.

El `contexto` se enriquece automáticamente con el canal de acceso (`web` o `api`), la ruta actual y el módulo Laravel activo.

**Contrato arquitectural:** todo componente que acceda a datos de ciudadanos de forma intencional (controladores Livewire, Resources de Filament, controladores API) está obligado a llamar a `AuditService::registrarAcceso()` para las operaciones de lectura. Las escrituras se cubren automáticamente por el Observer, pero la llamada explícita puede añadir contexto adicional.

### 3.4 Middleware `AuditarAccesoCiudadano` (retirado el 28 nov 2026)

Existía como red de seguridad de segunda línea en las rutas de Ciudadanía, pero no registraba nada: solo actuaba sobre respuestas correctas de rutas con `{ciudadano}`, y las rutas donde estaba no tenían ese parámetro o eran una redirección. Se retiró con su alias (L11 de `instrucciones-cli/2026-11-low-hanging-fruit.md`). La lectura intencional de una persona la registra `AccesoExpediente` (§3.5).

### 3.5 `AccesoExpediente` — lectura intencional de una persona

`App\Services\AccesoExpediente` es el punto único por el que las pantallas abren a una persona (cabecera de la persona, ficha, expediente, plan, valoración y ficha de valoración). La apertura de la cabecera se anota como consulta (`ver`) con `contexto['pantalla'] = 'cabecera'` (30 nov 2026; `AccesoExpediente::ciudadano()` admite un contexto extra). Carga el registro sin `AmbitoUoScope` (para responder 403 y no 404), aplica la policy y anota la lectura con `AuditService`, gane o pierda la policy. Desde el 9 dic 2026 (P5 del cierre de la 1.0) también la anotan, con `contexto['pantalla']`, la Agenda del centro al abrir el detalle de una cita (`agenda_centro`, AC-5), la bandeja de citación al abrir una solicitud con «Buscar huecos» (`bandeja_citacion`, con `solicitud_id`) y el detalle de la cita (`cita`, con `cita_id`), solo si el usuario puede ver a la persona. Ver las listas no anota nada:

- Persona de colectivo protegido → `acceso_restringido`; resto → `ver`.
- `contexto.autorizado` (bool) siempre; `contexto.motivo = denegado` si no se autoriza; `contexto.acceso_protegido_id` si hay aprobación vigente.
- Una apertura, una fila: lo ya anotado en la petición no se repite y los computed que recargan pasan `registrar: false`. Las denegaciones se anotan siempre.

Las policies de historia y plan delegan el criterio de colectivo protegido en `CiudadanoPolicy::consultaExternaPermitida()`; el indicador que manda es `ciudadanos.colectivo_extra_protegido`. Tests: `tests/Feature/Acceso/AccesoExpedienteTest.php` (TF-ACC-01 a 12). Los documentos siguen anotando en su controlador.

---

### 3.6 Autenticación, contraseñas y permisos de roles (L5 y L6, 28 nov 2026)

Se guardan en `audits` sin `ciudadano_id`, así que no aparecen en la auditoría de Supervisión (que solo lista filas con persona) ni en la vista del ciudadano: se consultan en el backoffice (`AuditResource`). `auditable_type` y `auditable_id` son opcionales desde la migración `2026_11_28_100004` (un intento fallido con un identificador que no existe no tiene modelo). Las escribe `AuditService::registrarEvento()`, con IP, agente de usuario y fecha; el detalle va en `contexto` y **nunca** lleva una contraseña ni su hash.

| Acción (`AccionAuditEnum`) | Cuándo | `user_id` / modelo | `contexto` |
|---|---|---|---|
| `inicio_sesion` | Login correcto (evento `Login`) | el usuario / el usuario | `recordar` |
| `inicio_sesion_fallido` | Login fallido (`Failed`) | el usuario si existe, si no nulo | `identificador` escrito |
| `cierre_sesion` | `Logout` | el usuario / el usuario | — |
| `cambio_contrasena` | El propio usuario guarda su contraseña (`CambiarContrasena`, onboarding) o la restablece (`PasswordReset`) | el usuario / el usuario | — |
| `contrasena_asignada` | Otro usuario guarda la contraseña de alguien (backoffice de `adm_usuarios`, alta incluida) | quien la asigna / a quién | `alta` en un alta |
| `permisos_rol` | Se crea un rol o cambian sus permisos desde `RolResource` | quien lo hace / el rol | `rol`, `anadidos`, `quitados` |

Desactivar y reactivar un usuario o profesional se registran (`desactivacion`, `reactivacion`), con quien lo hace.

Los eventos de autenticación los escucha `App\Services\Auditoria\AuditarAutenticacion` (suscrito en `AppServiceProvider`); las contraseñas, `User` al guardarse (`created` / `updated` con `password` cambiada, solo con usuario autenticado). Los permisos, `EditRol::afterSave()` y `CreateRol::afterCreate()`.

**Comparación con el código:** `php artisan permisos:comparar-seeder` (solo lectura, `ComparadorPermisosSeeder`) lista por rol los permisos de más y de menos en la BD respecto a `RolesSeeder`. La ficha del rol en `RolResource` muestra el aviso cuando ese rol tiene diferencias.

**`TipoFicha`:** desde el 28 nov tiene `Auditable` y `Versionable`: un cambio de schema deja la versión con el schema anterior completo y la entrada de auditoría; restaurar esa versión devuelve el schema intacto (TF-LHF-26; incidencia del 17 nov).

## 4. Retención de registros

El período de retención es configurable desde el backoffice mediante la clave `auditoria.retención_dias` en `organizacion_configuracion`. El valor por defecto es `1825` (5 años).

Una tarea programada (`AuditPurgeCommand`) se ejecuta diariamente y elimina los registros cuya `created_at` supera el período de retención. La purga **sí es la única operación de DELETE** legítima sobre la tabla `audits`, y se ejecuta en proceso de consola, no desde la interfaz.

---

## 5. Vista contextual de los accesos al expediente (Livewire)

**Detalle de un acceso desde Supervisión** (*30 nov 2026*): la auditoría de accesos de Supervisión (`AuditoriaPage`) abre el mismo `DetalleAccesoDrawer` («Ver detalle» en cada fila). El drawer sirve dos contextos: con `historiaId`, la Historia Social, con la visibilidad del expediente (`AccesosExpedienteQuery::paraUsuario`); sin él, el ámbito del supervisor (`supervision.panel`), con la visibilidad del listado (`AccesosExpedienteQuery::delAmbito`, la misma consulta que usa `AuditoriaPage`). En Supervisión muestra además la persona, no ofrece el historial completo y solo enlaza el registro si el usuario puede abrir esa Historia (la supervisión sola no, R2).

El panel «Últimos accesos» está en la **Historia Social**: el componente `Modules\Intervencion\Http\Livewire\AccesosRecientes` (desde el 30 nov de 2026, páginas grandes, fase 2), que monta `CiudadanoPage` junto a su drawer. No registra otra lectura (la apertura la audita la página una vez) y se pone al día con el evento `actuacion-registrada`, que la Historia emite tras cada actuación y al cancelar una prescripción. La ficha del ciudadano (`FichaCiudadanoPage`) no lo muestra ni lo calcula: hasta noviembre de 2026 leía los últimos 10 accesos en cada apertura sin pintarlos, y se retiró (PG-1, `docs/instrucciones-cli/grok/2026-11-paginas-grandes-fase1-consultas-vistas.md`).

### Qué ve cada rol

| Rol | Contenido visible |
|---|---|
| Profesional de referencia (TSR asignado) | Todos los accesos al expediente de ese ciudadano |
| Supervisor de la UO | Todos los accesos al expediente de ese ciudadano |
| Cualquier otro profesional | Solo sus propios accesos al expediente |

La restricción para roles no asignados es deliberada: ver que "otro profesional consultó este expediente hace dos horas" puede revelar información sobre el estado del caso o la existencia de una intervención activa, lo que constituye en sí mismo una filtración de metadatos.

### Presentación

> *Actualizado el 2026-11-27 (usabilidad de la Historia Social, U3; `docs/instrucciones-cli/2026-11-usabilidad-historia-social.md`).*

- El widget «Últimos accesos» de la Historia Social muestra los **5 accesos más recientes** visibles para el usuario (`AccesosExpedienteQuery::paraUsuario`).
- Cada fila: nombre del profesional (`User::nombreVisible()`), marca «Otra UO» si procede, **resumen legible** de lo que hizo y fecha relativa. Las modificaciones van en negrita; los accesos propios, atenuados; la lectura desde otra UO, en amarillo (sospechosa); la modificación desde otra UO, en rojo (anómala). La clasificación está en un solo sitio: `App\Support\Auditoria\ClasificacionAcceso`.
- No se muestran IP ni user agent en esta vista — son datos para el supervisor.
- **Resumen legible (U3.1).** Toda escritura de un modelo auditable guarda, al escribirse, un resumen en `contexto['resumen']` («Canceló la prescripción de “Taller de memoria”», «Registró una anotación», «Creó el plan PIA (borrador)», «Aplicó la escala Barthel», «Subió el documento DNI»…). Lo compone el propio modelo con `resumenAuditoria(AccionAuditEnum, antes, después)` (contrato `AuditableModel`; el trait `Auditable` da uno genérico, «Registró / Modificó / Eliminó» y el nombre del modelo de `lang/es/auditoria.php`, `modelos`). No se recalcula al leer: el registro es inmutable y el texto tiene que valer aunque el recurso cambie o se borre. Nunca lleva contenido (ni el de un apunte ni el motivo de una cancelación, que va en `datos_despues`). Sin resumen (las lecturas y los registros anteriores al 27 nov), la fila muestra la etiqueta de la acción (tabla siguiente). Un fallo al componer el resumen no impide auditar.
- **Detalle (drawer).** Cada fila abre un panel lateral (`DetalleAccesoDrawer`) con quién (nombre y UO), cuándo (fecha y hora exactas), la acción, el registro afectado (con enlace al plan, la ficha o el apunte si el usuario lo puede ver) y los **cambios campo a campo** (antes → después) con los nombres de `lang/es/auditoria.php` (`campos`, y `valores` para los valores con etiqueta). Repite los avisos de «Otra UO».
- **Reglas de visibilidad del detalle (U3.2).** El drawer vuelve a pasar por `AccesosExpedienteQuery::paraUsuario` en el servidor: quien solo ve sus accesos solo abre los suyos, aunque pase el id directamente (403). Del contenido (`campos_protegidos`: contenido de apuntes, notas, datos de fichas, textos libres, datos personales) y de los atributos cifrados del modelo solo se dice que cambiaron, sin el valor: así nunca se enseña el contenido de un apunte privado de otro profesional ni un dato cifrado. Los identificadores y datos técnicos (`campos_ocultos`) no se enseñan. Un campo sin clasificar no se enseña y deja un aviso en el log fuera de producción, para completar las etiquetas (`App\Support\Auditoria\CambiosAuditoria`).
- **«Ver todo» (U3.3)**, para quien ve todos los accesos: abre el mismo drawer con el historial completo visible para el usuario, paginado (20 por página) y con el filtro «Solo modificaciones»; cada fila abre su detalle con «← Volver a la lista». El filtrado avanzado sigue siendo del visor de supervisión.
- **Modelos auditados** (27 nov): además de los anteriores, la prescripción, la inscripción en sesión, los objetivos, compromisos, participantes, fichas del diagnóstico y seguimientos del plan, el PISO firmado, la unidad de convivencia y sus miembros y las relaciones entre personas. La unidad de convivencia no es de una sola persona: su registro queda sin `ciudadano_id`; las altas y bajas de cada miembro sí lo llevan. Las citas tienen su propio historial inmutable (`cita_eventos`) y las asignaciones de referencia, el suyo; no pasan por `audits`.

### Textos de acción en lenguaje natural

| Valor enum | Texto mostrado |
|---|---|
| `ver` | Consultó el expediente |
| `crear` | Registró nueva información |
| `editar` | Modificó información existente |
| `eliminar` | Eliminó un registro |
| `borrar` | Borró definitivamente un documento (purga o destrucción con acta; irreversible, a diferencia de `eliminar`, que es la baja lógica) |
| `exportar` | Exportó datos |
| `imprimir` | Generó un documento |
| `acceso_restringido` | Accedió a expediente con protección especial |

---

## 6. Visor de supervisión en Filament

### Ubicación y acceso

`AuditResource` en el panel Filament, grupo **Supervisión**. Visible exclusivamente para roles `supervision` y `adm_sistema`.

### Alcance: todo el sistema

La supervisión y `adm_sistema` ven los registros de **todo el sistema**, sin filtro por UO (decisión del desarrollador, 25 nov 2026). Antes la supervisión veía solo los de profesionales de su UO y descendientes; el filtro fallaba por una errata en la consulta y se retiró. La pantalla operativa Supervisión → Accesos sigue limitada a las personas con historia en el ámbito del supervisor. El filtro de fechas abre por defecto con los últimos 30 días.

### Columnas de la tabla

| Columna | Descripción |
|---|---|
| Fecha y hora | Precisión de segundos, ordenable, primario DESC |
| Profesional | Nombre completo + UO |
| Acción | Badge de color por tipo de acción |
| Sobre qué | Descripción legible del modelo afectado (ej: "Ciudadano: García López, Ana") |
| Ciudadano | Nombre del ciudadano si `ciudadano_id` está presente |

### Filtros disponibles

- **Rango de fechas** (obligatorio para evitar cargas masivas — máximo 90 días por consulta)
- **Profesional** — búsqueda por nombre
- **UO** — selector de árbol de UOs dentro del ámbito del supervisor
- **Tipo de acción** — multiselect con las opciones del enum
- **Ciudadano** — búsqueda por nombre o número de documento
- **Fuera de horario laboral** — filtro calculado que marca accesos realizados fuera del horario configurado en `organizacion_configuracion`; útil para detectar anomalías

### Vista de detalle

Al abrir un registro individual se muestra:
- Todos los campos de la tabla principal
- IP de origen
- User agent
- Contexto JSON formateado (módulo, ruta, canal)
- Diff de campos `datos_antes` / `datos_despues` renderizado lado a lado si la acción es `editar`

### Restricciones del Resource

- **Solo lectura.** No hay acciones `CreateAction`, `EditAction` ni `DeleteAction`.
- **Sin exportación masiva sin filtro.** La exportación a CSV/Excel requiere que al menos el filtro de rango de fechas esté activo, para evitar descargas de millones de registros.
- **Exportación registrada.** La acción de exportar logs genera a su vez un registro de auditoría con acción `exportar` sobre el propio `AuditResource` (excepción controlada a la regla de no auditar la auditoría — es la única).

---

## 7. Integración con accesos a colectivos protegidos

Cuando un profesional accede a un expediente de un ciudadano perteneciente a un colectivo protegido, el flujo de autorización (definido en el Módulo Ciudadanía) registra la solicitud, la autorización o denegación, y el acceso final como acción `acceso_restringido`. Toda esa trazabilidad pasa por `AuditService` con el contexto extendido apropiado (`motivo_declarado`, `autorizado_por`, etc.).

---

## 8. Integración con la API

Cuando los módulos de API estén implementados, los controladores API usarán el mismo `AuditService`. El campo `contexto` incluirá `canal: api` y el identificador del sistema cliente (credenciales de sistema). El `user_id` corresponderá al usuario actuante declarado en el token de usuario, no a las credenciales del sistema cliente.

---

## 9. Fuera del alcance de esta fase

- Panel de estadísticas de actividad por UO (análisis agregado, no registro individual) — diferido.
- Alertas automáticas al supervisor cuando se detectan patrones anómalos (accesos masivos, accesos fuera de horario reiterados) — diferido.
- Integración con sistemas externos de SIEM o gestión de logs corporativos — diferido.

---

## 10. Tests funcionales

> Los tests siguen la convención del proyecto: **PHPUnit con atributo `#[Test]`**, sin Pest. Los tests pendientes de implementación de servicio usan `$this->markTestIncomplete()`. Los actores se crean con factories en el `setUp()` de cada clase.
>
> **Actores reutilizados:**
> - `$profesional` — usuario con rol `profesional`, sin asignación de referencia sobre el ciudadano del test.
> - `$tsr` — trabajador social de referencia asignado al ciudadano del test.
> - `$supervisor` — usuario con rol `supervision`, UO jerárquicamente superior a la del profesional.
> - `$supervisor_otra_uo` — supervisor de una UO sin relación jerárquica con el profesional.
> - `$adm` — usuario con rol `adm_sistema`.
> - `$ciudadano` — registro de ciudadano con modelo auditable.
> - `$ciudadano_protegido` — ciudadano perteneciente a un colectivo especialmente protegido.

---

### 10.1 `AuditService` — Registro de accesos

**Clase sugerida:** `AuditServiceTest`

```php
#[Test]
public function registra_un_acceso_de_lectura_con_todos_los_campos_obligatorios_rellenos(): void
```
- **Dado** `$profesional` autenticado y `$ciudadano`.
- **Cuando** se llama a `AuditService::registrarAcceso($profesional, $ciudadano, 'ver')`.
- **Entonces** existe exactamente un registro en `audits` con `user_id = $profesional->id`, `accion = 'ver'`, `auditable_type = Ciudadano::class`, `auditable_id = $ciudadano->id`, `ciudadano_id = $ciudadano->id`, `ip` no nulo y `created_at` con timestamp reciente.

---

```php
#[Test]
public function resuelve_ciudadano_id_desde_el_modelo_cuando_no_se_pasa_explicitamente(): void
```
- **Dado** un `$apunte` asociado a `$ciudadano` cuyo `getCiudadanoId()` devuelve `$ciudadano->id`.
- **Cuando** se llama a `AuditService::registrarAcceso($profesional, $apunte, 'ver')` sin pasar `$ciudadanoId`.
- **Entonces** el registro tiene `ciudadano_id = $ciudadano->id`.

---

```php
#[Test]
public function usa_el_ciudadano_id_explicito_con_prioridad_sobre_el_resuelto_por_el_modelo(): void
```
- **Dado** un `$apunte` cuyo `getCiudadanoId()` devuelve `$ciudadano->id`.
- **Cuando** se llama pasando `ciudadanoId: 9999` explícitamente.
- **Entonces** el registro tiene `ciudadano_id = 9999`.

---

```php
#[Test]
public function enriquece_el_contexto_con_canal_web_y_ruta_actual_automaticamente(): void
```
- **Dado** una petición HTTP activa a una ruta conocida.
- **Cuando** se registra cualquier acceso.
- **Entonces** el campo `contexto` del registro contiene `canal = 'web'` y la ruta de la petición actual.

---

```php
#[Test]
public function omite_el_registro_si_no_hay_usuario_autenticado_y_no_se_fuerza_actuante(): void
```
- **Dado** que no hay sesión autenticada (contexto de consola).
- **Cuando** el `AuditObserver` intenta registrar un evento `created` en un modelo auditable.
- **Entonces** no se crea ningún registro en `audits`.

---

```php
#[Test]
public function no_genera_registro_de_auditoria_al_leer_registros_de_la_tabla_audits(): void
```
- **Dado** `$supervisor` autenticado con registros existentes en `audits`.
- **Cuando** se consultan registros de `audits` (p.ej. listado en `AuditResource`).
- **Entonces** el conteo de `audits` no aumenta como consecuencia de esa lectura.

---

### 10.2 `AuditObserver` — Escrituras automáticas

**Clase sugerida:** `AuditObserverTest`

```php
#[Test]
public function registra_accion_crear_con_snapshot_en_datos_despues(): void
```
- **Dado** `$profesional` autenticado.
- **Cuando** se crea un nuevo `$apunte` (modelo con trait `Auditable`).
- **Entonces** existe un registro con `accion = 'crear'`, `datos_antes = null` y `datos_despues` conteniendo los campos auditables del apunte recién creado.

---

```php
#[Test]
public function registra_accion_editar_con_diff_correcto_en_datos_antes_y_datos_despues(): void
```
- **Dado** `$apunte` existente con `observacion = 'texto original'`.
- **Cuando** `$profesional` actualiza `observacion` a `'texto modificado'`.
- **Entonces** el registro tiene `accion = 'editar'`, `datos_antes` con `observacion = 'texto original'` y `datos_despues` con `observacion = 'texto modificado'`. Los campos no modificados no aparecen en el diff.

---

```php
#[Test]
public function registra_accion_eliminar_con_snapshot_en_datos_antes(): void
```
- **Dado** `$apunte` existente.
- **Cuando** `$profesional` lo elimina.
- **Entonces** existe un registro con `accion = 'eliminar'`, `datos_antes` con el snapshot del apunte y `datos_despues = null`.

---

```php
#[Test]
public function excluye_los_campos_no_auditables_del_snapshot(): void
```
- **Dado** un modelo que sobreescribe `camposAuditables()` excluyendo el campo `token_interno`.
- **Cuando** se crea o edita ese modelo.
- **Entonces** `datos_despues` no contiene la clave `token_interno`.

---

```php
#[Test]
public function no_genera_registros_por_eager_loading_interno_de_eloquent(): void
```
- **Dado** un modelo con relaciones cargadas automáticamente al acceder a una propiedad.
- **Cuando** se accede a esa relación sin interacción explícita de usuario.
- **Entonces** no se crea ningún registro adicional en `audits`.

---

### 10.3 Vista contextual en la ficha del ciudadano

> *Actualizado el 2026-11-30 (páginas grandes, fase 1, PG-1).* El panel está en la Historia Social: las reglas de visibilidad y el límite de 5 se prueban sobre `CiudadanoPage` en `Modules/Intervencion/tests/Feature/Livewire/AccesosExpedienteTest.php` (TF-AUD-INT-01 a 09). En `PanelAccesosRecentesTest`, TF-AUD-12 a 15 se prueban ahora sobre la Historia Social (TF-PG-05, con el drawer) y **TF-PG-04 fija que abrir la ficha no lee la tabla `audits`** (la apertura sí se registra); quedan TF-AUD-16 y 17. Los casos de abajo se conservan como especificación histórica.

**Clase sugerida:** `PanelAccesosRecentesTest`

```php
#[Test]
public function el_tsr_asignado_ve_todos_los_accesos_al_expediente(): void
```
- **Dado** tres registros en `audits` para `$ciudadano`: uno de `$tsr`, uno de `$profesional` y uno de `$supervisor`.
- **Cuando** `$tsr` abre la ficha de `$ciudadano`.
- **Entonces** el panel muestra los tres registros.

---

```php
#[Test]
public function el_supervisor_de_la_uo_ve_todos_los_accesos_al_expediente(): void
```
- **Dado** los mismos tres registros anteriores.
- **Cuando** `$supervisor` abre la ficha de `$ciudadano`.
- **Entonces** el panel muestra los tres registros.

---

```php
#[Test]
public function un_profesional_no_asignado_solo_ve_sus_propios_accesos(): void
```
- **Dado** un registro de `$tsr` y otro de `$profesional` para `$ciudadano`.
- **Cuando** `$profesional` (no es el TSR) abre la ficha de `$ciudadano`.
- **Entonces** el panel muestra únicamente el registro de `$profesional`; el de `$tsr` no es visible.

---

```php
#[Test]
public function el_panel_muestra_como_maximo_diez_accesos_recientes_por_defecto(): void
```
- **Dado** 15 registros en `audits` para `$ciudadano`.
- **Cuando** `$tsr` abre la ficha.
- **Entonces** el panel renderiza exactamente 10 filas, correspondientes a los 10 más recientes.

---

```php
#[Test]
public function el_panel_no_expone_ip_ni_user_agent(): void
```
- **Dado** registros con `ip` y `user_agent` rellenos.
- **Cuando** `$tsr` consulta el panel de accesos recientes.
- **Entonces** el HTML renderizado no contiene ninguna dirección IP ni cadena de user_agent.

---

```php
#[Test]
public function los_accesos_propios_se_presentan_con_marcador_visual_diferenciado(): void
```
- **Dado** un registro de `$tsr` y otro de `$profesional` para `$ciudadano`.
- **Cuando** `$tsr` abre la ficha.
- **Entonces** la fila del propio `$tsr` contiene el atributo o clase CSS que identifica el acceso propio; la fila de `$profesional` no lo contiene.

---

### 10.4 Visor de supervisión (`AuditResource`)

**Clase sugerida:** `AuditResourceTest`

```php
#[Test]
public function un_profesional_sin_rol_supervision_no_puede_acceder_al_audit_resource(): void
```
- **Dado** `$profesional` autenticado.
- **Cuando** intenta acceder a la URL del `AuditResource` en Filament.
- **Entonces** recibe respuesta 403 o es redirigido sin ver registros.

---

```php
#[Test]
public function la_supervision_ve_la_auditoria_de_todo_el_sistema(): void
```
> Sustituye el 25 nov 2026 a «el supervisor solo ve registros de su UO y descendientes» (no implementado): la supervisión ve la auditoría de todo el sistema. Implementado en `tests/Feature/BackofficeAmbitoTest.php`.
- **Dado** un registro de un profesional de una UO sin relación jerárquica con la del supervisor.
- **Cuando** `$supervisor` lista el `AuditResource`.
- **Entonces** la página se abre y el registro aparece.

---

```php
#[Test]
public function adm_sistema_ve_registros_de_todas_las_uos_sin_restriccion(): void
```
- **Dado** registros de profesionales de tres UOs distintas sin relación jerárquica entre sí.
- **Cuando** `$adm` lista el `AuditResource`.
- **Entonces** los tres registros son visibles.

---

```php
#[Test]
public function el_audit_resource_no_expone_acciones_de_creacion_edicion_ni_eliminacion(): void
```
- **Dado** `$supervisor` autenticado con acceso al visor.
- **Cuando** se inspecciona el `AuditResource`.
- **Entonces** no existen `CreateAction`, `EditAction` ni `DeleteAction` registradas en el resource.

---

```php
#[Test]
public function la_consulta_sin_filtro_de_fechas_no_devuelve_resultados(): void
```
- **Dado** `$supervisor` en el visor sin aplicar ningún filtro.
- **Cuando** se ejecuta la consulta.
- **Entonces** la tabla no devuelve registros y se muestra un aviso indicando que el filtro de rango de fechas es obligatorio.

---

```php
#[Test]
public function el_filtro_de_fechas_rechaza_rangos_superiores_a_90_dias(): void
```
- **Dado** `$supervisor` aplica un rango de 91 días.
- **Cuando** se ejecuta la consulta.
- **Entonces** se muestra un error de validación y no se devuelven resultados.

---

```php
#[Test]
public function la_exportacion_sin_filtro_de_fechas_activo_queda_bloqueada(): void
```
- **Dado** `$supervisor` sin filtro de fechas activo.
- **Cuando** intenta exportar.
- **Entonces** la acción de exportar no está disponible o devuelve error de validación.

---

```php
#[Test]
public function exportar_registros_genera_a_su_vez_un_registro_de_auditoria(): void
```
- **Dado** `$supervisor` con filtro de fechas válido.
- **Cuando** ejecuta la exportación.
- **Entonces** se crea un nuevo registro en `audits` con `accion = 'exportar'`, `user_id = $supervisor->id` y `auditable_type` referenciando `AuditResource`.

---

```php
#[Test]
public function la_vista_de_detalle_muestra_diff_lado_a_lado_para_accion_editar(): void
```
- **Dado** un registro con `accion = 'editar'`, `datos_antes` y `datos_despues` rellenos.
- **Cuando** `$supervisor` abre el detalle de ese registro.
- **Entonces** la vista renderiza los dos snapshots en columnas comparables con los campos modificados identificados.

---

### 10.5 `AuditPurgeCommand` — Retención

**Clase sugerida:** `AuditPurgeCommandTest`

```php
#[Test]
public function elimina_registros_que_superan_el_periodo_de_retencion(): void
```
- **Dado** retención configurada a 30 días y un registro con `created_at = now()->subDays(31)`.
- **Cuando** se ejecuta `AuditPurgeCommand`.
- **Entonces** ese registro ya no existe en `audits`.

---

```php
#[Test]
public function preserva_registros_dentro_del_periodo_de_retencion(): void
```
- **Dado** retención configurada a 30 días y un registro con `created_at = now()->subDays(29)`.
- **Cuando** se ejecuta `AuditPurgeCommand`.
- **Entonces** ese registro sigue existiendo en `audits`.

---

```php
#[Test]
public function la_purga_es_la_unica_via_legitima_de_delete_sobre_audits(): void
```
- Verificación arquitectural: ningún controlador, servicio ni resource contiene una llamada directa a `Audit::destroy()`, `Audit::delete()` o equivalente fuera de `AuditPurgeCommand`.
- **Entonces** la búsqueda estática en el código fuente de esas llamadas (excluyendo `AuditPurgeCommand`) no produce resultados.

---

### 10.6 Colectivos protegidos

**Clase sugerida:** `AuditAccesoRestringidoTest`

```php
#[Test]
public function el_acceso_autorizado_a_ciudadano_protegido_se_registra_con_accion_acceso_restringido(): void
```
- **Dado** `$ciudadano_protegido` y `$profesional` con permiso de acceso a colectivos protegidos.
- **Cuando** el flujo de autorización del Módulo Ciudadanía concede el acceso.
- **Entonces** el registro tiene `accion = 'acceso_restringido'` y el `contexto` incluye `motivo_declarado` y `autorizado_por`.

---

```php
#[Test]
public function el_acceso_denegado_a_ciudadano_protegido_tambien_queda_registrado(): void
```
- **Dado** `$ciudadano_protegido` y `$profesional` sin permiso suficiente.
- **Cuando** el flujo de autorización deniega el acceso.
- **Entonces** existe un registro con `accion = 'acceso_restringido'` y el `contexto` refleja que el acceso fue denegado, sin que el profesional haya podido ver datos del ciudadano.

---

```php
#[Test]
public function el_servicio_de_urgencia_preautorizado_genera_registro_con_indicacion_de_emergencia(): void
```
- **Dado** un servicio configurado con acceso de urgencia preautorizado.
- **Cuando** un profesional de ese servicio accede a `$ciudadano_protegido`.
- **Entonces** el registro tiene `accion = 'acceso_restringido'` y el `contexto` incluye la indicación del régimen de emergencia.

### Auditoría de la exportación para analítica (1.0)

La capacidad transversal [Exportación para analítica](exportacion-analitica.md) reutiliza AuditService y separa el registro de ejecuciones de la evidencia de auditoría. RN-EA-18–21 regulan solicitud, versiones, ámbito, resultado, entrega/descarga, reintento, revocación y retirada. No registrar microdatos, claves, valores suprimidos ni secretos. La autorización de acceso a los registros no autoriza el acceso al contenido de los conjuntos. No confundir con la exportación de los propios logs de auditoría.
