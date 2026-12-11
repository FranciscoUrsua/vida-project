# Tests — Consentimientos y requisitos de acción (TF-CON-01 a TF-CON-47)

**Diseño funcional:** `docs/modulo-consentimientos.md` (revisión 2).
**Instrucciones:** `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`.

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`). `Carbon::setTestNow('2026-12-15 10:00')` salvo que se indique otra fecha. **[negativo]** = debe fallar sin la protección; compruébalo quitándola. Las comprobaciones de permisos y requisitos se hacen en el servicio **y** en la acción Livewire.

**Ubicación:**
- `Modules/Ciudadania/tests/Feature/Representacion/` — `RepresentacionLegalTest`, `PanelRelacionesTest`
- `Modules/Requisitos/tests/Feature/` — `CondicionesTest`, `VerificadorRequisitosTest`, `FilamentRequisitosTest`
- `Modules/Consentimientos/tests/Feature/` — `CatalogoTest`, `PropietarioTest`, `BorradorTest`, `ResolutorOtorgantesTest`, `GeneracionTest`, `RegistroFirmaTest`, `VerificacionTest`, `MantenimientoTest`, `ReservadosTest`, `PermisosTest`
- `Modules/Consentimientos/tests/Feature/Enganches/` — `AccionesTest`

## Datos

Parte de `CircuitoTestSetup` (verifica en el paso 0 qué existe y crea lo que falte):

- Centros y servicios: `$ciamVallecas` y `$ciamUsera` (tipo `ciam`), `$cssNorte` (tipo `css_general`), `$centroJovenes` (tipo `jovenes`); `$servicioRmi` (servicio de tramitación).
- Usuarios: `$psicologaVallecas` (`intervencion`, `$ciamVallecas`), `$auxVallecas` (`consulta_basica`, `$ciamVallecas`), `$directoraVallecas` (supervisión de `$ciamVallecas`, sin `intervencion`), `$psicologaUsera` (`intervencion`, `$ciamUsera`), `$tsNorte` (`intervencion`, `$cssNorte`), `$tramitadoraRmi` (adscrita a `$servicioRmi`), `$coordIgualdad` (supervisión de una UO superior de la que descienden los dos CIAM), `$admin`.
- Personas:
  - `$ana` (adulta, 40 años) y sus hijos `$lucas` (10 años) y `$sara` (15 años, cumple 16 el **2026-12-20**). `$pedro`, padre de ambos.
  - `$marta` (adulta) con `$hugo` (8 años), vía art. 156; `$javier`, padre de `$hugo`.
  - `$elena` (adulta, 50) con curador representativo `$tomas`, alcance `imagen` y `datos`.
  - `$sinFecha`: persona sin fecha de nacimiento.
  - `$nina` (12 años) sin relaciones.
  - `$iker` (9 años) con tutela de entidad pública «Comisión de Tutela del Menor».
- Tipos de consentimiento, propiedad de `$ciamVallecas` salvo que se diga otra cosa, con versión publicada **validada** salvo `$tipoImagenCss`:
  - `$tipoImagen`: reglas de §4.4 del diseño (menor de 14 → titular; 14–18 → persona + titular; medida representativa → representante del ámbito; siempre → persona); ámbito `imagen`; clave común `uso_imagen`; apartados `uso_interno` y `publicacion`; efecto `requiere_renovacion`, 30 días.
  - `$tipoActividades`: menor de 18 → titular; vía imposibilidad de comunicación.
  - `$tipoPsico`: menor de 16 → todos los titulares; 16–18 → todos + persona; vías art. 156 y resolución judicial; efecto `caduca`.
  - `$tipoDatos`: naturaleza `informacion`, menor de 14 → titular; siempre → persona.
  - `$tipoImagenCss`: propiedad de `$cssNorte`, clave común `uso_imagen`, texto distinto, versión publicada **no validada**.
  - `$tipoRmi`: propiedad de `$servicioRmi`, naturaleza `informacion`.

---

## Grupo A — Representación legal

**TF-CON-01 — Titulares de la patria potestad:** `RepresentacionLegal::titularesPatriaPotestad($lucas)` devuelve `$ana` y `$pedro`. Con `$pedro` marcado con patria potestad limitada (motivo obligatorio), solo `$ana`; la cabecera de `$lucas` ya no muestra a `$pedro` como «Padre, madre o tutor» **[negativo]**.

**TF-CON-02 — Alcance de la curatela:** `representantesPara($elena, imagen)` devuelve `$tomas`; para `atencion_psicologica`, nada. Un curador representativo sin alcance → `tieneMedidaRepresentativa()` devuelve `null`.

**TF-CON-03 — Guarda de hecho y representante voluntario** **[negativo]:** un guardador de hecho sin alcance y una relación `representante` no aparecen en `representantesPara()` para ningún ámbito.

**TF-CON-04 — Tutela de entidad pública:** `$iker` → `tutelaEntidadPublica()` vigente; no puede haber dos vigentes (índice); cerrarla la deja sin efecto desde su `fecha_fin`.

**TF-CON-05 — Panel de Relaciones:** con `ciudadano.editar` se marcan alcance, documento de soporte y patria potestad limitada; las columnas se guardan en la fila del representado y no en la recíproca; todo queda en la auditoría. Sin `ciudadano.editar` → rechazado **[negativo]**.

**TF-CON-06 — Sin deducción de capacidad** **[negativo]:** `$elena` con un grado de discapacidad registrado y sin curador → la regla aplicable de `$tipoImagen` es «siempre → la persona». Ningún dato de discapacidad, dependencia ni escala cambia el resultado.

## Grupo B — Condiciones y motor de requisitos

**TF-CON-07 — Condiciones de edad** (data provider): `edad_menor_que{14}` con 13 años y 364 días → true; el día del 14 cumpleaños → false; `edad_entre{14,18}` con 17 → true, con 18 → false; `mayor_de_edad` con 18 hoy → true.

**TF-CON-08 — Falta de datos:** cualquier condición de edad con `$sinFecha` → `null`; `medida_apoyo_representativa` con curatela sin alcance → `null`.

**TF-CON-09 — Ámbitos del motor:** con un `TipoRequisito` de prueba sin restricción propia y requisitos de `inscribir_actividad` global, del tipo de centro `ciam`, del centro `$ciamVallecas` y de una actividad concreta, al inscribir en esa actividad aplican los cuatro; en una actividad de `$ciamUsera`, el global y el del tipo; en `$cssNorte`, solo el global. El centro que cuenta es el de la actividad aunque el profesional sea de una UO superior.

**TF-CON-10 — Suma y nivel más estricto:** dos requisitos no cumplidos, uno salvable y otro bloqueante → resultado bloqueante; ambos aparecen en el detalle.

**TF-CON-11 — Condición con dato ausente aplica:** requisito con condición «menor de 18» y persona `$sinFecha` → el requisito aplica y su resultado es indeterminado.

**TF-CON-12 — Excepción en un tipo de requisito** **[negativo]:** un `TipoRequisito` de prueba que lanza una excepción → `indeterminado`, nunca `cumple`; el log técnico no contiene el nombre ni el documento de la persona.

**TF-CON-13 — Justificación:** requisito salvable no cumplido → sin justificación, `JustificacionRequeridaException`; con 19 caracteres, rechazado; con 20 o más, sigue y crea `RequisitoJustificacion` vinculada al sujeto creado, inmutable **[negativo]**.

**TF-CON-14 — Bloqueante sin excepción** **[negativo]:** requisito bloqueante no cumplido → `RequisitoNoCumplidoException` para `$psicologaVallecas`, `$directoraVallecas` y `$admin`, con y sin justificación.

**TF-CON-15 — Filament de requisitos:** solo `$admin` crea requisitos. Para `consentimiento_vigente` con `$tipoImagen`, los ámbitos ofrecidos son `$ciamVallecas`, tipos de plan y actividades de `$ciamVallecas`; guardar con ámbito global, tipo de centro `ciam`, centro `$ciamUsera` o una actividad de `$ciamUsera` → rechazado; `$tipoRmi` (propietario servicio) no se ofrece y se rechaza; un apartado que no es de la versión publicada → rechazado **[negativo]**.

## Grupo C — Catálogo

**TF-CON-16 — Tipo, propietario y tipo documental:** crear un tipo exige propietario (centro o servicio) y crea su `TipoDocumental` vinculable a `Ciudadano` en la misma transacción. El código es único por propietario (el mismo código en `$ciamVallecas` y `$cssNorte` se admite). Código y propietario son inmutables con registros; un tipo con registros no se borra, se desactiva; desactivado, no se puede generar **[negativo]**.

**TF-CON-17 — Versiones:** publicar la versión 2 de `$tipoImagen` retira la 1; nunca hay dos publicadas (también el índice); el texto, los apartados y `validada` de una publicada o retirada no se modifican **[negativo]**.

**TF-CON-18 — Validación de reglas** **[negativo]:** un tipo sin reglas, o con `representante_ambito` sin `ambito_representacion`, no se guarda.

## Grupo D — Quién debe consentir

**TF-CON-19 — Por edad** (`$tipoImagen`): `$lucas` → un hueco cubrible por `$ana` o `$pedro`; `$sara` → dos huecos (`$sara` y un titular); `$ana` → un hueco (`$ana`).

**TF-CON-20 — Todos los titulares** (`$tipoPsico`): `$lucas` → dos huecos (`$ana` y `$pedro`). Con `$pedro` con patria potestad limitada → un hueco (`$ana`).

**TF-CON-21 — Medida de apoyo:** `$tipoImagen` con `$elena` → un hueco cubrible por `$tomas`. `$tipoPsico` no tiene regla para adultos → no se puede generar para `$elena`.

**TF-CON-22 — Indeterminados:** `$nina` con `$tipoActividades` → indeterminado «Sin padre, madre o tutor registrado»; `$sinFecha` → «Falta la fecha de nacimiento»; `$elena` con curatela sin alcance → indeterminado.

**TF-CON-23 — Entidad pública y vías:** `$iker` → un hueco de entidad pública. `$hugo` por vía art. 156 → un hueco cubrible por `$marta`, sin hueco para `$javier`.

## Grupo E — Generar y registrar

**TF-CON-24 — Generar con hermanos:** `$psicologaVallecas` genera `$tipoActividades` para `$lucas` y `$sara` con `$ana` → dos registros `pendiente_firma` con el mismo código de hoja y `pendiente_hasta = 2027-01-14`; un PDF con los dos titulares, el texto con los datos rellenos, las casillas y el bloque de firma de `$ana` con su documento; sin QR, URL ni marca BORRADOR (versión validada).

**TF-CON-25 — Hermanos con otorgantes distintos** **[negativo]:** generar `$tipoImagen` para `$lucas` (10) y `$sara` (15) en la misma hoja → rechazado.

**TF-CON-26 — Subir firmado:** con el código en minúsculas y con guiones, subir el escaneo, `uso_interno` sí y `publicacion` no, firmado por `$ana` → documento en la custodia con el tipo documental del tipo y vínculos a los titulares; resultados por apartado; estado `pendiente_revision`; la verificación aún no cumple.

**TF-CON-27 — Revisar:** `$psicologaVallecas` revisa → los registros de la hoja pasan a `otorgado` con `vigente_desde` = fecha de firma. `$auxVallecas` no puede revisar **[negativo]**. Una hoja con todo «No otorgo» → `denegado`.

**TF-CON-28 — Validaciones de la subida** **[negativo]:** fecha de firma futura o anterior a la generación, código inexistente, código de una hoja ya subida, o firmante que no es ninguno de los propuestos → rechazado.

**TF-CON-29 — Registrar existente:** sin código, con escaneo → registro con `version_id = null` («modelo externo») en `pendiente_revision`; tras revisar, cumple igual que uno generado.

## Grupo F — Verificación y enganches

**TF-CON-30 — Abrir HS y crear plan:** requisito bloqueante en `crear_plan` del tipo PIA infantil en `$ciamVallecas` con `$tipoPsico`: crear el plan de `$lucas` sin consentimiento → rechazado y sin plan; con el de `$ana` y `$pedro` otorgado → creado. Lo mismo con un requisito en `abrir_historia` **[negativo]**.

**TF-CON-31 — Inscribir en actividad:** requisito salvable en `$ciamVallecas`, menor de 18, `$tipoActividades`: inscribir a `$nina` sin justificación → rechazado; con justificación → inscrita, justificación vinculada a la inscripción y visible en su HS. Por prescripción, igual. En `$centroJovenes` no aplica **[negativo]**.

**TF-CON-32 — Dar cita, atención y derivar:** requisito bloqueante en `dar_cita` para menores en `$ciamVallecas`: `citar`, `citarDirecto` y `citarEnAgendaPropia` rechazan a `$nina`; `recibirExterna` crea la cita y registra el evento «requisitos pendientes». `registrar_atencion` y `derivar` se comportan como los demás **[negativo]**.

**TF-CON-33 — Llamada directa** **[negativo]:** invocar la acción Livewire de crear plan, inscribir y dar cita saltándose la previsualización → el servicio rechaza igual; la pantalla muestra el mensaje, nunca un 500.

**TF-CON-34 — Sin requisitos, sin cambios:** sin requisitos configurados, las seis acciones funcionan como antes y la suite existente sigue en verde sin tocar sus aserciones.

**TF-CON-35 — Cambio de otorgante por edad:** para esta prueba, `$tipoImagen` con reglas «menor de 16 → un titular» y «16–18 → la persona + un titular». `$sara` con consentimiento otorgado solo por `$ana` el 2026-12-01. El 2026-12-19 → `cumple`; el 2027-01-10 → `cumple_con_aviso` (gracia hasta el 2027-01-19); el 2027-01-20 → `no_cumple` «Requiere renovación». Con efecto `caduca`, el 2026-12-20 ya no cumple.

**TF-CON-36 — Estados que no cumplen:** pendiente de firma, pendiente de revisión, denegado, revocado (desde la fecha de revocación), caducado y anulado → `no_cumple` con su motivo. Un consentimiento revocado el 2026-12-10 cumplía para una verificación con fecha 2026-12-09.

**TF-CON-37 — Vía art. 156:** `$hugo` con `$tipoPsico` por vía art. 156, firmado por `$marta`, con soporte y datos de «informado» → `cumple`. Sin documento de soporte → `no_cumple` **[negativo]**. La vía marca el consentimiento como reservado aunque el tipo no lo sea.

## Grupo G — Reservados

**TF-CON-38 — Ficha** **[negativo]:** el consentimiento de `$hugo` (vía art. 156) lo ve `$psicologaVallecas`; no lo ven `$auxVallecas` ni `$directoraVallecas`: ni en la tarjeta, ni en pendientes, ni el documento por URL directa (403).

**TF-CON-39 — Mensajes de verificación** **[negativo]:** un requisito con un tipo reservado no cumplido, visto por `$auxVallecas` al dar cita → «Requisito pendiente: consulte con el profesional de referencia»; el HTML no contiene el nombre del tipo.

**TF-CON-40 — Generar reservados** **[negativo]:** `$auxVallecas` no ve tipos reservados en el selector y el servicio rechaza generarlos o subirlos.

## Grupo H — Mantenimiento y permisos

**TF-CON-41 — Mantenimiento:** `consentimientos:mantenimiento` el 2027-01-15 caduca los pendientes de TF-CON-24 no subidos; caduca un `otorgado` con `vigente_hasta` pasado; caduca uno de un tipo `vigencia_hasta_cierre_hs` tras cerrar la HS; no toca el caso de edad de TF-CON-35. Ejecutarlo dos veces no cambia nada más.

**TF-CON-42 — Matriz de permisos:**
- Solo `$admin` gestiona tipos, versiones, reglas y requisitos **[negativo]**.
- `$auxVallecas` genera, sube y registra existentes de no reservados de `$ciamVallecas`; ve sus registros el día de la subida; no revisa, no revoca, no anula **[negativo]**.
- `$psicologaVallecas` hace todo sobre personas de su ámbito con tipos de `$ciamVallecas`; el autor anula el mismo día, no al día siguiente **[negativo]**.
- `$directoraVallecas` ve no reservados en lectura y anula en su centro; no genera ni revisa.
- `$tsNorte` no ve los consentimientos de personas fuera de su ámbito **[negativo]**.
- Las acciones Livewire rechazan en el servidor a quien no tiene permiso aunque se invoquen directamente.

## Grupo I — Borrador y propietario

**TF-CON-43 — Marca BORRADOR:** generar `$tipoImagenCss` (versión no validada) → el PDF contiene en todas las páginas el texto «BORRADOR» (marca de agua) y la banda «BORRADOR — texto pendiente de validación» bajo la cabecera; la previsualización de Filament, también. El consentimiento firmado con esa versión **cumple** igual que uno validado y la tarjeta y el resultado de verificación muestran la etiqueta «Borrador». Con `$tipoImagen` (validada) no aparece ninguna de las dos marcas. No hay parámetro ni ruta que genere el PDF de una versión no validada sin la marca **[negativo]**.

**TF-CON-44 — Validar es publicar una versión nueva:** sobre la versión publicada no validada de `$tipoImagenCss` no se puede marcar `validada` **[negativo]**; copiarla, marcar «Texto validado» y «Exige renovar» y publicarla → la anterior se retira, los consentimientos firmados con ella pasan a `cumple_con_aviso` 30 días y después a `no_cumple` «Requiere renovación».

**TF-CON-45 — Cabecera con el propietario:** el PDF de `$tipoImagen` lleva en la cabecera el nombre de `$ciamVallecas` con el estilo de su UO; el de `$tipoRmi`, el nombre de `$servicioRmi`.

**TF-CON-46 — Tipos disponibles por propietario:** `$psicologaVallecas` ve y genera los tipos de `$ciamVallecas`, no los de `$ciamUsera`, `$cssNorte` ni `$servicioRmi` (selector y servicio) **[negativo]**; `$tramitadoraRmi` genera `$tipoRmi` y no los de los centros; `$coordIgualdad` (UO superior) tiene disponibles los de ambos CIAM. Ver consentimientos no depende del propietario: `$psicologaUsera`, con acceso a `$ana`, ve en su tarjeta los firmados en `$ciamVallecas` (no reservados).

**TF-CON-47 — Un consentimiento vale para su propietario:** requisito en `$ciamUsera` con su propio tipo de uso de imagen (clave común `uso_imagen`). `$lucas` con `$tipoImagen` de `$ciamVallecas` otorgado → en `$ciamUsera` **no cumple** **[negativo]**. El requisito de `$ciamVallecas` no aplica a acciones de `$ciamUsera`. En Filament, el listado agrupado por clave común muestra juntos `$tipoImagen`, `$tipoImagenCss` y el de `$ciamUsera`.

---

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Representación legal | TF-CON-01..06 | |
| B — Condiciones y motor | TF-CON-07..15 | |
| C — Catálogo | TF-CON-16..18 | |
| D — Quién debe consentir | TF-CON-19..23 | |
| E — Generar y registrar | TF-CON-24..29 | |
| F — Verificación y enganches | TF-CON-30..37 | |
| G — Reservados | TF-CON-38..40 | |
| H — Mantenimiento y permisos | TF-CON-41..42 | |
| I — Borrador y propietario | TF-CON-43..47 | |
