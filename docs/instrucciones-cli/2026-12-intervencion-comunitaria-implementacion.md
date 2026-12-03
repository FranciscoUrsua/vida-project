# Instrucciones CLI — Intervención comunitaria

**Diseño funcional:** `docs/modulo-intervencion-comunitaria.md` (v1 cerrado, 1 dic 2026). Es el **qué** y el **por qué**; este documento es el **cómo**.
**Tests:** `docs/instrucciones-cli/2026-12-intervencion-comunitaria-tests.md` (TF-COM-01 a TF-COM-52; el 49 a 52 se añadieron el 2 dic).
**Tipo de trabajo:** módulo nuevo `Modules/Comunitaria` y evolución de `Agenda`, `Centro` (Tipo de Centro y configuración del centro) y `Supervision`.
**Requisito previo:** Tipo de Centro (fase 2) y Citas implementados. Ambos lo están.

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. No improvises decisiones de diseño. Lo marcado como *fuera de alcance* no se implementa.

**Antes de empezar**, lee en este orden: `CLAUDE.md`, `SESSION.md`, `docs/principios-vida360.md`, el diseño funcional completo, `docs/modulo-agenda.md` §2.10 (`EventoAgenda`) y §2.11, `docs/modulo-tipo-centro.md` §4 y §9, `docs/design-system/SKILL.md` y `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.

---

## Principios que no se negocian

- **Ningún camino escribe en las tablas del módulo, ni crea o mueve eventos `dinamizadora`, fuera de los servicios** del paso 4. Ni la UI ni los observers.
- **Toda operación que toque agenda va en una transacción**: el registro comunitario, el evento, los convocados y el bloqueo o liberación de slots se guardan juntos o no se guarda nada.
- **Nada se borra** salvo una actividad *acordada* sin sesiones (RN-13). El resto son bajas o cancelaciones con motivo.
- **Sin datos de ciudadanos** en el módulo (RN-14).
- **Permisos en el servidor**, en policies, no solo ocultando botones.
- Los modelos nuevos usan la estrategia transversal de `versiones` y auditoría, como el resto.

---

## Fuera de alcance

- Reuniones periódicas (series o ayuda «repetir»).
- Avisos por reuniones o sesiones sin cerrar (solo se listan como *pendientes de cerrar*).
- Exportación, indicadores y cuadros de mando.
- Cualquier dato de ciudadanos en reuniones o actividades comunitarias.
- Cambios en `Actividad` (la de inscripción): no se toca.

---

## Paso 0 — Verificación (informa antes de seguir)

1. `git pull`; suites de Agenda, Centro y Supervisión. Anota los fallos previos.
2. **`EventoAgenda`:** cómo se crea hoy (servicio o Livewire directo), cómo bloquea slots (`agregarProfesionales`) y **si existe la operación inversa**: quitar un convocado o borrar/cancelar un evento, ¿devuelve sus slots `bloqueado_evento` a `disponible`? ¿Qué pasa si dos eventos cubren el mismo slot? Informa.
3. **Sobrescribibles de Tipo de Centro:** dónde y cómo se guardan (columna en `centros`, tabla de overrides, JSON…) y cómo se resuelve el valor efectivo (`configuracionEfectiva()` o equivalente). La nueva propiedad tiene que seguir el mismo patrón.
4. **Pantalla de configuración del centro** que usa el supervisor: cuál es (Livewire o Filament), qué edita hoy y con qué policy. Recuerda que `modulo-tipo-centro.md` §9 asigna la personalización al *director del centro*; aquí la hace el **supervisor del centro**. Comprueba si en el código «director» y «supervisión del centro» son lo mismo. Si no lo son, **pregunta**.
5. **Ámbito de UO superior:** cómo resuelven hoy las policies que un supervisor de UO superior actúa sobre centros descendientes (scope, helper o servicio). Reutilízalo.
6. **Avisos:** firma de `AlertaService` y si admite enlaces de contexto a un evento.
7. **Catálogo territorial** de Centro (distrito, barrio) que reutilizarán espacios y entidades.
8. Comprueba en `CircuitoTestSetup` qué usuarios existen de los que piden los tests (ver datos en el documento de tests) y cuáles hay que crear.

---

## Paso 1 — Agenda: categoría, estado, modalidad y desplazamiento

### 1.1 Migración sobre `eventos_agenda`

| Columna | Tipo | Notas |
|---|---|---|
| `categoria` | string | `interna` / `dinamizadora`. Default `interna`. Backfill: todos `interna` |
| `estado` | string | `programado` / `celebrado` / `cancelado`. Default `programado`. Backfill: todos `programado` |
| `modalidad` | string nullable | `centro` / `externa` / `en_linea`. Null en los internos existentes |
| `ubicacion_externa` | string nullable | Obligatoria si `modalidad = externa` |
| `desplazamiento_ida_min` | smallint | Default 0 |
| `desplazamiento_vuelta_min` | smallint | Default 0 |

Enums PHP `CategoriaEvento`, `EstadoEvento`, `ModalidadEvento` en `Modules/Agenda`.

Validación de modelo: si `modalidad ≠ externa`, ambos desplazamientos son 0. Si `categoria = dinamizadora`, el evento **no admite ciudadanos referenciados** (`evento_agenda_ciudadano`): rechazo en el modelo y en el servicio (RN-14).

### 1.2 Franja de bloqueo

- `EventoAgenda::franjaBloqueo(): array{inicio: CarbonImmutable, fin: CarbonImmutable}` = (`fecha + hora_inicio − desplazamiento_ida_min`, `fecha + hora_fin + desplazamiento_vuelta_min`).
- `agregarProfesionales()` bloquea los slots `disponible` que solapan con `franjaBloqueo()`, no solo con la hora del evento. Devuelve, como hoy, el mapa de citas confirmadas afectadas, **calculado también sobre la franja ampliada**. Para eventos internos (desplazamiento 0) el comportamiento no cambia.
- **Liberación.** Si el paso 0 muestra que no existe, crea `EventoAgenda::liberarProfesionales(array $ids)` y `liberarTodo()`: los slots `bloqueado_evento` de esos profesionales en la franja vuelven a `disponible` **solo si ningún otro evento no cancelado los cubre** (de ese profesional). Si ya existe, adáptala a la franja ampliada.
- **Recalcular.** `EventoAgenda::recalcularBloqueo(array $franjaAnterior)`: libera lo que quedaba fuera de la franja nueva y bloquea lo nuevo, para cada convocado. Se usa al cambiar hora, fecha, modalidad o desplazamiento.
- Cancelar un evento (`estado = cancelado`) llama a `liberarTodo()`. Un evento cancelado no bloquea ni se tiene en cuenta en la regla «otro evento lo cubre».

Si estos métodos ya tienen otra forma en el código, **respeta la existente** y añade lo que falta; informa.

### 1.3 Calendario

En las vistas de calendario del profesional y del centro:

- Los eventos `dinamizadora` llevan color e icono propios (añade el token al design system si no existe; no uses colores sueltos).
- El desplazamiento se pinta como bandas rayadas delante y detrás, con la etiqueta «Desplazamiento», sin duplicar el título.
- Filtro «Agenda dinamizadora» (mostrar / ocultar / solo).
- Total de horas del periodo visible: horas de reunión o sesión y horas de desplazamiento por separado. Solo eventos `dinamizadora` no cancelados.
- Los eventos cancelados no se pintan.
- Los eventos `dinamizadora` no se editan desde el formulario general de eventos: abren la pantalla del módulo (reunión o sesión).

---

## Paso 2 — Activación del módulo y configuración del centro

1. **Tipo de centro:** nueva propiedad `intervencion_comunitaria` (booleano), política **sobrescribible**, con el mismo patrón que verificaste en el paso 0.3. Valor del tipo editable en Filament (`TipoCentroResource`). Seeder/migración de datos: `true` en el tipo `ciam`, `false` en el resto.
2. **Centro:** override opcional de `intervencion_comunitaria` y nuevos campos `desplazamiento_ida_defecto_min` y `desplazamiento_vuelta_defecto_min` (smallint, default 30 / 30), estos dos **solo centro**.
3. **Pantalla de configuración del centro** (la del paso 0.4): el supervisor del centro ve «Intervención comunitaria» como **Heredado del tipo** / **Personalizado** con **Volver al valor del tipo**, y edita los dos desplazamientos. Solo su centro.
4. **Comprobación de acceso:** helper `Centro::tieneComunitaria(): bool` (valor efectivo) y middleware `comunitaria.activa` que comprueba el **centro activo** del usuario. Sin módulo activo: el menú no aparece, las rutas del módulo responden 403 y el calendario no ofrece el filtro ni el botón de nueva reunión. Los eventos `dinamizadora` ya creados se siguen viendo en el calendario (son agenda real) y no se pueden editar.
5. Desactivar no borra ni cancela nada.

---

## Paso 3 — Módulo `Comunitaria`: modelo

Crea `Modules/Comunitaria` con la estructura habitual (ServiceProvider, rutas, policies, Livewire, tests).

### 3.1 Tablas

**`espacios_comunitarios`:** `id`, `nombre`, `tipo_espacio` (catálogo), `ambito_tipo` + `ambito_id` (según el catálogo territorial del paso 0.7; ciudad = nulo), `convoca_texto` nullable, `convoca_entidad_id` FK nullable → `entidades_comunitarias`, `periodicidad_texto` nullable, `direccion` nullable, `descripcion` nullable, `activo`, `fecha_baja`, `motivo_baja`, `creado_por_id`, timestamps.

**`entidades_comunitarias`:** `id`, `nombre`, `tipo_entidad` (catálogo), `sector` (catálogo), `nif` nullable (normalizado: mayúsculas, sin espacios ni guiones), `direccion`, `telefono`, `email`, `web` nullable, `ambito_tipo` + `ambito_id` nullable, `descripcion` nullable, `activo`, `fecha_baja`, `motivo_baja`, `creado_por_id`, timestamps.

**`espacio_comunitario_tematica`** y **`espacio_entidad`** (pivotes).

**`contactos_comunitarios`:** `id`, `contactable_type` + `contactable_id` (espacio o entidad), `nombre`, `apellidos` nullable, `cargo` nullable, `telefono` nullable, `email` nullable (al menos uno), `es_referencia` bool, `observaciones` nullable, `activo`, `fecha_baja`, `motivo_baja`, timestamps. Índice único parcial: un `es_referencia = true` activo por `(contactable_type, contactable_id)`.

**`vinculos_comunitarios`:** `id`, `centro_id`, `vinculable_type` + `vinculable_id`, `rol_centro` nullable (catálogo; solo si el vinculable es un espacio), `referente_usuario_id` nullable, `desplazamiento_ida_min` / `desplazamiento_vuelta_min` nullable, `desde`, `hasta` nullable, `activo`, `motivo_baja`, `observaciones`, timestamps. Índice único parcial: un vínculo activo por `(centro_id, vinculable_type, vinculable_id)`.

**`reuniones_comunitarias`:** `id`, `evento_agenda_id` (FK única), `vinculo_comunitario_id`, `notas` nullable, `acuerdos` nullable, `cerrada_por_id` / `cerrada_en` nullable, `motivo_cancelacion` / `cancelada_por_id` / `cancelada_en` nullable, timestamps.

**`reunion_contacto_comunitario`** (pivote de contactos asistentes).

**`actividades_comunitarias`:** `id`, `centro_id`, `titulo`, `tipo_actividad` (catálogo), `tematica_principal` (catálogo), `descripcion` nullable, `reunion_origen_id` FK nullable → `reuniones_comunitarias`, `estado` (`acordada` / `programada` / `realizada` / `cancelada`), `valoracion` nullable, `motivo_cancelacion` nullable, `creada_por_id`, timestamps.

**`actividad_comunitaria_tematica`** (secundarias), **`actividad_comunitaria_publico`** (al menos una), **`actividad_comunitaria_vinculo`** (al menos uno).

**`sesiones_actividad_comunitaria`:** `id`, `actividad_comunitaria_id`, `evento_agenda_id` (FK única), `estado` (`programada` / `realizada` / `cancelada`), `asistentes_hombres`, `asistentes_mujeres`, `asistentes_otros` (smallint nullable, ≥ 0; obligatorios al marcar realizada, pueden ser 0), `cerrada_por_id` / `cerrada_en`, `motivo_cancelacion`, timestamps.

La fecha, las horas, la modalidad, la ubicación, la sala, el desplazamiento y los profesionales de reuniones y sesiones **viven en el evento**: no los dupliques.

### 3.2 Modelos y relaciones

`EspacioComunitario`, `EntidadComunitaria`, `ContactoComunitario`, `VinculoComunitario`, `ReunionComunitaria`, `ActividadComunitaria`, `SesionActividadComunitaria`. En `EventoAgenda`: `reunionComunitaria()` (hasOne) y `sesionActividadComunitaria()` (hasOne).

Accesores: `ActividadComunitaria::duracionTotalMinutos()` (sesiones no canceladas), `asistentes()` (suma de las realizadas: hombres, mujeres, otros, total); `SesionActividadComunitaria::totalAsistentes()`.

Registra los tipos polimórficos en el morph map con alias cortos (`espacio_comunitario`, `entidad_comunitaria`).

### 3.3 Catálogos

Seeder idempotente en `catalogos_sistema` con los valores de §2.7 del diseño: `comunitaria.tipo_espacio`, `comunitaria.tipo_entidad`, `comunitaria.sector`, `comunitaria.rol_centro`, `comunitaria.tematica`, `comunitaria.publico`, `comunitaria.tipo_actividad` (`sensibilizacion_ciudadania`, `formacion_profesionales`) y los nuevos valores de `tipo_evento_agenda` asociados a la categoría `dinamizadora` (`reunion_espacio`, `coordinacion_entidad`, `preparacion_actividad`, `otro_comunitario`). Si `catalogos_sistema` no permite asociar un valor a una categoría, **pregunta** antes de añadir columnas.

---

## Paso 4 — Servicios

Todos en `Modules/Comunitaria/app/Services`. Cada método comprueba la policy del actor y valida; los que tocan agenda van en transacción.

### 4.1 `DirectorioService`

- `posiblesDuplicados(string $tipo, array $datos): Collection` — por nombre (normalizado: minúsculas, sin tildes, similitud `pg_trgm` si la extensión está; si no, `ILIKE`), NIF normalizado (entidades) y dirección. Solo informa (RN-02).
- `crearEspacio(array $datos, array $primerContacto, User)` / `crearEntidad(...)` — exige el primer contacto (RN-04), que se guarda como referencia.
- `actualizar(...)`, `darDeBaja(...)` (solo adm. sistema).
- `añadirContacto`, `actualizarContacto`, `marcarReferencia` (desmarca la anterior en la misma transacción), `darDeBajaContacto(Contacto, string $motivo, ?Contacto $nuevaReferencia, User)` — rechaza si es el último activo; si es la referencia, exige `$nuevaReferencia`.

### 4.2 `VinculoService`

- `crear(Centro, Model $vinculable, array $datos, User)` — vinculable activo; un vínculo activo por centro y vinculable; `rol_centro` solo para espacios; referente adscrito al centro.
- `actualizar`, `darDeBaja(Vinculo, string $motivo, User)` — rechaza si tiene reuniones o sesiones futuras programadas y devuelve cuáles.
- `desplazamientoPorDefecto(Vinculo): array{ida:int, vuelta:int}` — el del vínculo si lo tiene; si no, el del centro.

### 4.3 `ReunionComunitariaService`

- `programar(Vinculo, DatosReunion, User): ResultadoAgenda` — vínculo activo y del centro activo del supervisor; tipo de evento de la categoría `dinamizadora`; profesionales ≥ 1, todos adscritos al centro; modalidad y ubicación coherentes (externa exige dirección: por defecto la del vinculable); desplazamiento por defecto si no viene. Crea `EventoAgenda` (`categoria = dinamizadora`) + `ReunionComunitaria`, convoca (`agregarProfesionales`) y devuelve las citas afectadas por profesional (RN-08). Avisa a los convocados.
- `previsualizar(...)` — mismo cálculo sin guardar, para mostrar las citas afectadas antes de confirmar.
- `modificar(Reunion, DatosReunion, User)` — solo `programado`; recalcula el bloqueo (`recalcularBloqueo`), añade y libera convocados, avisa a los que entran, salen y siguen si cambia fecha u hora.
- `cancelar(Reunion, string $motivo, User)` — solo `programado`; libera y avisa.
- `cerrar(Reunion, ?string $notas, ?string $acuerdos, array $contactoIds, User)` — RN-12: supervisor o convocado; el evento debe haber empezado; pasa a `celebrado`. `corregirCierre(...)` con el mismo permiso.

### 4.4 `ActividadComunitariaService`

- `crear(Centro, DatosActividad, User)` — en `acordada`; vínculos activos del centro; reunión de origen del mismo centro.
- `actualizar`, `borrar` (solo `acordada` sin sesiones).
- `añadirSesion(Actividad, DatosSesion, User): ResultadoAgenda` — crea el evento `dinamizadora` (tipo `sesion_actividad`, mismo tratamiento que las reuniones) y la sesión; si la actividad estaba `acordada`, pasa a `programada`. Por defecto propone los profesionales de la última sesión.
- `modificarSesion`, `cancelarSesion` — como las reuniones. Si se cancela la última sesión no cancelada, la actividad vuelve a `acordada`.
- `cerrarSesion(Sesion, int $h, int $m, int $o, User)` — RN-12; las tres cifras obligatorias, ≥ 0; evento a `celebrado`. `corregirRecuento(...)`.
- `marcarRealizada(Actividad, ?string $valoracion, User)` — supervisor; sin sesiones `programada` pendientes y al menos una realizada.
- `cancelar(Actividad, string $motivo, User)` — cancela las sesiones programadas (libera y avisa).

Añade `sesion_actividad` al catálogo `tipo_evento_agenda` (categoría `dinamizadora`) para que las sesiones se distingan de las reuniones en los informes.

---

## Paso 5 — Permisos

Policies `EspacioComunitarioPolicy`, `EntidadComunitariaPolicy`, `ContactoComunitarioPolicy`, `VinculoComunitarioPolicy`, `ReunionComunitariaPolicy`, `ActividadComunitariaPolicy`, siguiendo la tabla de §6 del diseño:

- **Ver directorio y contactos:** cualquier usuario autenticado con el módulo activo en su centro activo, o supervisión de UO superior.
- **Alta y edición del directorio y de contactos, baja de contactos:** usuarios adscritos al centro activo con `intervencion`, `consulta_basica` o supervisión, con el módulo activo en ese centro. Baja de espacios y entidades: solo adm. sistema.
- **Vínculos, programar, cambiar y cancelar reuniones, actividades y sesiones:** supervisión del centro.
- **Ver vínculos, reuniones, actividades del centro:** usuarios adscritos al centro (cualquier rol) y supervisión de UO superior sobre sus descendientes (solo lectura, paso 0.5). Los usuarios de otros centros, no.
- **Cerrar y corregir el cierre:** supervisión del centro o profesional convocado al evento.

El scope de listados (portada, vínculos, reuniones, actividades) filtra por centro con la misma regla. Comprueba los permisos también en las acciones Livewire.

---

## Paso 6 — Interfaz

Livewire en `Modules/Comunitaria`, con el design system. Menú *Comunitaria* solo con el módulo activo (o para supervisión de UO superior con algún centro descendiente que lo tenga).

1. **Portada del centro:** vínculos activos (espacios y entidades), próximas reuniones y sesiones (14 días), pendientes de cerrar (pasadas en `programado`), actividades por estado.
2. **Directorio:** buscador con filtros (tipo, sector, temática, ámbito, «con vínculo de mi centro»), alta en dos pasos (datos + primer contacto) con el aviso de duplicados antes de guardar.
3. **Ficha de espacio o entidad:** datos, contactos (referencia destacada; alta, edición, baja con elección de nueva referencia), entidades participantes (espacios) y sección *Mi centro*: vínculo, reuniones (próximas y celebradas con acuerdos) y actividades. Botones de supervisión: crear o editar vínculo, nueva reunión, nueva actividad.
4. **Reunión:** formulario de alta y edición (supervisor) con previsualización de citas afectadas por profesional antes de confirmar; vista con cierre (notas, acuerdos, contactos asistentes). El campo de notas muestra el aviso de RN-14.
5. **Actividad:** formulario; lista de sesiones con alta, edición, cancelación y cierre con las tres casillas de recuento y el total calculado; marcar realizada; cancelar.
6. **Calendario** (paso 1.3) y botón «Nueva reunión comunitaria» en el calendario del centro para la supervisión.
7. **Supervisión de UO superior:** las mismas vistas en lectura con selector de centro descendiente, y un listado de reuniones y sesiones por periodo (centro, tipo, vinculable, profesionales, horas, asistentes).

`npm run build` y `ui:auditar` en verde.

---

## Paso 7 — Datos de prueba

En staging, mundo demo «Prueba CIAM», con datos etiquetados `TEST_CIAM` y sin borrar nada existente: 2 espacios (una mesa de igualdad y una red de salud comunitaria), 3 entidades (un centro de salud, una asociación y un instituto), cada uno con 1–2 contactos; vínculos con el CIAM Puente de Vallecas; 2 reuniones futuras (una en el centro, una externa con desplazamiento, con dos profesionales), 1 celebrada con acuerdos y 1 actividad de sensibilización con dos sesiones (una realizada con recuento). El seeder debe ser idempotente.

---

## Cierre

1. Suites de Agenda, Centro, Supervisión y Comunitaria; después la suite completa. Sin fallos nuevos.
2. Documentación:
   - `docs/modulo-agenda.md` §2.10: columnas nuevas, franja de bloqueo, liberación y recálculo, categoría dinamizadora en el calendario.
   - `docs/modulo-tipo-centro.md` §2.1, §4, §9 y §10: propiedad *intervención comunitaria* y que la personaliza la supervisión del centro.
   - `docs/modulo-centros.md`: desplazamientos por defecto del centro; diferencia entre `Actividad` y actividad comunitaria.
   - `docs/modulo-citas.md` §2.6: eventos `dinamizadora` sin ciudadanos referenciados.
   - `docs/modulo-intervencion-comunitaria.md`: línea de estado «Implementado» con fecha y desviaciones, si las hay.
3. CHANGELOG, BACKLOG (entrada de prueba en staging con el CIAM; «Reuniones periódicas» y «Avisos de reuniones sin cerrar» como pendientes), SESSION, `CLAUDE.md` §6. Push y despliegue en verde.

## Criterios de finalización

1. TF-COM-01 a 48 en verde, con los negativos comprobados.
2. Ningún evento interno existente cambia de comportamiento (TF-COM-47 y 48).
3. Ningún slot queda bloqueado por un evento cancelado ni liberado mientras otro evento lo cubra.
4. Documentación al día y despliegue en verde.
