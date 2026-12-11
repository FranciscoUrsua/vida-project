# Instrucciones CLI — Consentimientos y requisitos de acción

**Diseño funcional:** `docs/modulo-consentimientos.md` (v1 cerrado, revisión 2 del 11 dic 2026). Es el **qué** y el **por qué**; este documento es el **cómo**.
**Tests:** `docs/instrucciones-cli/2026-12-consentimientos-tests.md` (TF-CON-01 a TF-CON-47).
**Tipo de trabajo:** dos módulos nuevos, `Modules/Requisitos` (motor transversal) y `Modules/Consentimientos`; evolución de `Ciudadania` (representación legal) y enganche en servicios de `Intervencion`, `Agenda`, `Atencion` y `Centro`.
**Requisito previo:** custodia v2 de Documentos, Tipo de Centro, centros y servicios, actividades e inscripciones, citas, cabecera de la persona. Están implementados.

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. No improvises decisiones de diseño, y menos aún decisiones jurídicas (edades, quién firma). Lo marcado como *fuera de alcance* no se implementa.

**Antes de empezar**, lee en este orden: `CLAUDE.md`, `SESSION.md`, `docs/principios-vida360.md`, el diseño funcional completo, `docs/modulo-documentos.md` §2.1 y §4, `docs/modulo-ciudadania.md` §3.3, `docs/modulo-centros.md`, `docs/design-system/SKILL.md`. Anota D1–D12 del diseño (§12) en `SESSION.md`.

---

## Principios que no se negocian

- **La verificación vive en el servidor, dentro del servicio de la acción.** La interfaz muestra el resultado antes, pero el servicio vuelve a verificar y rechaza.
- **Indeterminado nunca es cumple** (RN-10). Cualquier excepción, dato ausente o caso no contemplado devuelve *indeterminado*.
- **El código nunca evalúa slugs ni etiquetas de relaciones**, solo `implicacion_funcional`.
- **La capacidad no se deduce** (RN-11): ningún dato de discapacidad, dependencia, valoración ni escala interviene en el cálculo de otorgantes.
- **Bloqueante es bloqueante** (RN-14): no hay rol, permiso, flag ni ruta de administración que lo salte.
- **Reservados** (RN-13): ninguna consulta, mensaje, DTO ni exportación que llegue a un usuario sin acceso a la Historia Social contiene el tipo, el texto ni el documento de un consentimiento reservado.
- **Borrador visible** (RN-18): todo PDF generado con una versión no validada lleva la marca BORRADOR en cabecera y en marca de agua de todas las páginas. No hay forma de imprimir una versión no validada sin la marca.
- **Los consentimientos firmados son inmutables.** Un registro *otorgado* o *denegado* no se edita: se revoca o se anula.
- **Permisos en policies**, comprobados también en las acciones Livewire.

---

## Fuera de alcance

- Consentimientos generales del Área o de una UO superior (solo propietario centro o servicio).
- Requisitos con tipos cuyo propietario es un servicio.
- Firma digital del ciudadano y revocación desde el portal.
- Notificación automática al otro progenitor (art. 156): solo se registra que se informó.
- Tipos de requisito distintos de *consentimiento vigente*.
- Requisitos en la cabecera de la persona, en la bandeja de citación o en las citas externas (estas solo llevan aviso, paso 6.4).
- Tareas guiadas.

---

## Paso 0 — Verificación (informa antes de seguir)

1. `git pull`; suite completa. Anota los fallos previos.
2. **Relaciones:** cómo guarda una relación `TieneRelacionesReciprocas` (qué fila es la del titular) y qué pasaría con columnas nuevas en `ciudadano_relaciones`. Confirma la dirección que usa `CabeceraPersona::representantes()` (`ciudadano_id` = representado). Las columnas del paso 1 deben vivir en la fila del representado y no duplicarse en la recíproca, salvo que el trait obligue a otra cosa. Informa.
3. **Edad:** `ColectivosCalculados::edad()` y `esMenor()` con fecha de nacimiento vacía o no parseable.
4. **Custodia:** `IngestaDocumentoService::ingerir()` y `DatosIngesta` (vínculos a varios ciudadanos), cómo se crea un `TipoDocumental` y qué `FamiliaDocumental` corresponde a un documento firmado por la persona (previsiblemente `aportado_ciudadano`). Si ninguna encaja, **pregunta**.
5. **PDF y estilo:** `ServicioGeneracionPDF` y `ResolverEstiloInforme`: cómo generar un PDF con estilo institucional y merge tags sin crear un `Informe`, y cómo se resuelve el estilo para la UO de un centro o de un servicio. Cómo añadir una marca de agua con la librería actual. Reutilízala.
6. **Centros y servicios:** cómo se sabe a qué centros y servicios está adscrito un usuario (directamente o por UO superior), con el helper que usen hoy las policies. Confirma que ninguna de las acciones del paso 6 ocurre en un `Servicio` (si alguna sí, **informa**).
7. **Puntos de verificación:** firmas y transacciones de `AperturaHistoriaService::abrir`, `PlanDeIntervencionService::crear`, `InscripcionActividadService::inscribir` / `inscribirPorPrescripcion`, `CitacionService::citar` / `citarDirecto` / `citarEnAgendaPropia` / `recibirExterna`, `RegistroAtencionService::registrar`, `DerivacionService::derivar`. Para cada uno: de dónde sale el centro de la acción y, si aplica, el tipo de plan o la actividad. Informa con fichero y línea.
8. **Auditoría:** cómo registrar un evento de negocio sin modelo (verificaciones fallidas, justificaciones).
9. **Acceso a la Historia Social:** qué policy o helper responde «este usuario puede ver la Historia Social de esta persona» aunque no exista todavía (RN-13). Si no existe, **pregunta**.
10. **Permiso `ciudadano.editar`** y `CiudadanoPolicy::update` para el panel de Relaciones.
11. **CIAM Puente de Vallecas:** cómo identificarlo de forma estable en los entornos (código, nombre) para el seeder del paso 9.
12. Comprueba en `CircuitoTestSetup` qué usuarios, centros, servicios y personas de los tests existen y cuáles hay que crear.

---

## Paso 1 — Ciudadanía: representación legal

1. **`ImplicacionFuncional`**: nuevos casos `CuradorRepresentativo`, `CuradorAsistencial`, `DefensorJudicial`, `GuardadorHecho` (con `etiqueta()`). No toques los existentes.
2. **Enum `AmbitoRepresentacion`** (en Ciudadania): `datos`, `imagen`, `atencion_psicologica`, `actividades`, `intervencion_social`, `economico`.
3. **`TipoRelacionSeeder`**: añade (solo lo que falta) `curador_representativo` / `curatelado_representativo`, `curador_asistencial` / `curatelado_asistencial`, `defensor_judicial` / `defendido`, `guardador_hecho` / `persona_guardada`, con `eliminable = false` y la implicación en el tipo del representante.
4. **Migración en `ciudadano_relaciones`**: `alcance_representacion` json nullable, `patria_potestad_limitada` bool default false, `motivo_limitacion` text nullable, `documento_soporte_id` FK nullable a `documentos`. En la fila del representado.
5. **Tabla `tutelas_entidad_publica`**: `id`, `ciudadano_id`, `organo`, `fecha_inicio`, `fecha_fin` nullable, `documento_id` nullable, `observaciones` nullable, timestamps. Modelo auditado. Una sola vigente por persona (índice parcial).
6. **Servicio `RepresentacionLegal`** (Ciudadania), única fuente para Consentimientos:
   - `titularesPatriaPotestad(Ciudadano, Carbon)` — progenitores vigentes sin `patria_potestad_limitada`, más `TutorLegal`.
   - `representantesPara(Ciudadano, AmbitoRepresentacion, Carbon)` — curador representativo, defensor judicial y guardador de hecho vigentes cuyo alcance incluye el ámbito; `TutorLegal` de un adulto cuenta con alcance total.
   - `curadorAsistencialPara(...)`.
   - `tieneMedidaRepresentativa(Ciudadano, AmbitoRepresentacion, Carbon): ?bool` — `null` si hay una medida representativa vigente sin alcance.
   - `tutelaEntidadPublica(Ciudadano, Carbon)`.
   - Devuelve las relaciones aunque el representante sea protegido; la presentación decide qué se muestra.
7. **Panel de Relaciones** (`RelacionesPersona`): alcance y documento de soporte en curador, defensor y guardador; «Patria potestad limitada» con motivo obligatorio en progenitores; bloque «Tutela de entidad pública». Con `ciudadano.editar`; auditado.
8. **Cabecera:** un progenitor con `patria_potestad_limitada` no sale como «Padre, madre o tutor». Ajusta `CabeceraPersona` y su test.

---

## Paso 2 — Módulo `Requisitos` (motor transversal)

### 2.1 Enums

- `AccionRequisito`: `abrir_historia`, `crear_plan`, `inscribir_actividad`, `dar_cita`, `registrar_atencion`, `derivar`, con `etiqueta()` y los ámbitos que admite.
- `AmbitoRequisito`: `global`, `tipo_centro`, `centro`, `tipo_plan`, `actividad`.
- `NivelRequisito`: `bloqueante`, `salvable`, `aviso` (con orden de severidad).
- `EstadoVerificacion`: `cumple`, `cumple_con_aviso`, `no_cumple`, `indeterminado`.

### 2.2 Condiciones

`Condicion` (value object serializable a json): `edad_menor_que{n}`, `edad_entre{desde,hasta}`, `mayor_de_edad`, `medida_apoyo_representativa`, `tutela_entidad_publica`, `siempre`. `EvaluadorCondicion::evaluar(Condicion, Ciudadano, Carbon, ?AmbitoRepresentacion): ?bool` — `null` si falta un dato. Lo comparten Requisitos y Consentimientos.

### 2.3 Tablas y modelos

- **`requisitos_accion`**: `id`, `accion`, `ambito_tipo`, `ambito_id` nullable, `condicion` json nullable, `tipo_requisito`, `parametros` json, `nivel`, `descripcion` nullable, `activo`, timestamps. Auditado.
- **`requisito_justificaciones`**: `id`, `requisito_accion_id`, `accion`, `ciudadano_id`, `sujeto_type` / `sujeto_id` nullable, `texto`, `usuario_id`, `centro_id`, `created_at`. Inmutable.

### 2.4 Contrato de tipo de requisito

```php
interface TipoRequisito {
    public function clave(): string;                                          // 'consentimiento_vigente'
    public function validarParametros(array $p, AmbitoRequisito $a, ?int $ambitoId): void;
    public function aplicaEnContexto(array $p, ContextoAccion $ctx): bool;    // filtro propio del tipo
    public function evaluar(Ciudadano $persona, array $p, ContextoAccion $ctx): ResultadoRequisito;
    public function descripcion(array $p, User $usuario, Ciudadano $persona): string; // respeta reservados
}
```

`aplicaEnContexto` permite al tipo restringir dónde aplica (Consentimientos lo usa para la restricción del propietario, paso 5.5). Registro de tipos en `RegistroTiposRequisito`.

### 2.5 `VerificadorRequisitos`

- `ContextoAccion`: acción, centro de la acción, tipo de centro, tipo de plan (opcional), actividad (opcional), usuario, fecha.
- `requisitosAplicables(ContextoAccion, Ciudadano)` — activos de la acción cuyo ámbito encaja (global; tipo de centro; centro; tipo de plan; actividad), cuyo tipo dice `aplicaEnContexto() = true` y cuya condición se cumple. Condición `null` (falta dato) → aplica.
- `verificar(ContextoAccion, Ciudadano): ResultadoVerificacion` — evalúa todos (RN-15); estado global y nivel más estricto entre los no cumplidos. Excepción dentro de un tipo → `indeterminado` (log técnico sin datos personales).
- `exigir(ContextoAccion, Ciudadano, ?string $justificacion)`:
  - todos cumplen o solo avisos → sigue;
  - algún bloqueante no cumplido o indeterminado → `RequisitoNoCumplidoException`;
  - solo salvables no cumplidos → exige `$justificacion` (≥ 20 caracteres) o `JustificacionRequeridaException`.
  - Audita cada no cumplimiento y devuelve el resultado; `registrarJustificaciones(ResultadoVerificacion, Model $sujeto)` crea las justificaciones en la misma transacción.
- Sin estado ni caché entre peticiones.

### 2.6 Filament (`RequisitoAccionResource`, solo adm_sistema)

Acción, ámbito (selector dependiente), condición, tipo de requisito con parámetros, nivel, descripción, activo. Para `consentimiento_vigente`: el selector de tipo muestra solo tipos activos cuyo propietario es un **centro**, con versión publicada; al elegirlo, el ámbito queda limitado a `centro` (ese centro), `tipo_plan` o `actividad` de ese centro (`validarParametros` lo vuelve a comprobar). Listado filtrable por acción, ámbito y centro.

---

## Paso 3 — Módulo `Consentimientos`: modelo

### 3.1 Enums

`NaturalezaConsentimiento`, `EstadoVersion` (`borrador`, `publicada`, `retirada`), `EstadoConsentimiento` (`pendiente_firma`, `pendiente_revision`, `otorgado`, `denegado`, `revocado`, `caducado`, `anulado`), `RolOtorgante` (`persona`, `titular_patria_potestad`, `todos_titulares_patria_potestad`, `representante_ambito`, `persona_con_curador`, `entidad_publica`), `ViaAlternativa` (`art_156`, `imposibilidad_comunicacion`, `resolucion_judicial`), `EfectoCambioOtorgante`, `RolDocumentoConsentimiento`.

### 3.2 Tablas

Las de §10 del diseño, con estas precisiones:

- **`tipos_consentimiento`**: `propietario_type` / `propietario_id` (morph restringido a `Centro` y `Servicio`; usa el morph map del proyecto), obligatorios e inmutables si hay registros; `codigo` único por propietario; `clave_comun` nullable, indexada, `snake_case`; `vigencia_meses` nullable; `vigencia_hasta_cierre_hs` bool; `dias_gracia` int default 30; `tipo_documental_id` obligatorio.
- **`consentimiento_versiones`**: `numero` correlativo por tipo; `validada` bool default false, inmutable una vez publicada; índice único parcial: una `publicada` por tipo.
- **`consentimiento_apartados`**: por versión.
- **`consentimiento_reglas`**, **`consentimiento_vias`**: como el diseño.
- **`consentimientos`**: `uuid` v4; `codigo_hoja` (compartido por la hoja; indexado); `version_id` nullable (null = modelo externo); `via` nullable; `reservado` bool; `vigente_desde` / `vigente_hasta`; `pendiente_hasta`; `revisado_por` / `revisado_at`; `revocado_at` / `revocado_por` / `motivo_revocacion`; `anulado_at` / `anulado_por` / `motivo_anulacion`; `creado_por`; timestamps. Auditado. El propietario se obtiene del tipo (no se duplica).
- **`consentimiento_resultados`**, **`consentimiento_otorgantes`** (con `datos_informado` json nullable para el art. 156), **`consentimiento_documentos`**.

### 3.3 Modelos

`TipoConsentimiento` (`propietario()` morph, scopes `activos()`, `dePropietarios(Collection)`, `versionPublicada()`, `nombrePropietario()`), `VersionConsentimiento` (inmutable si no es borrador; `esBorradorVisible()` = publicada y no validada), `ApartadoConsentimiento`, `ReglaOtorgamiento`, `ViaOtorgamiento`, `Consentimiento` (scopes `vigentesEn()`, `deTipo()`, `noReservados()`), `OtorganteConsentimiento`, `ResultadoApartado`, `DocumentoConsentimiento`.

Solo los servicios cambian `estado` de `Consentimiento` (si no hay patrón para impedirlo en el modelo, **pregunta**).

### 3.4 Código de hoja

Reutiliza `FolioGenerator` de Encuestas; si hace falta, muévelo a `app/Support` y úsalo desde ambos. Formato `XXXX-XXXX-X`, misma normalización.

---

## Paso 4 — Filament (adm_sistema)

`TipoConsentimientoResource`:

- Datos del tipo, con **propietario** (selector Centro / Servicio y buscador) y **clave común** (texto con autocompletado de las claves existentes). Agrupación del listado por clave común y filtro por propietario.
- Al crear, crea su `TipoDocumental` (código `consentimiento_{propietario}_{id}_{codigo}` o el patrón de códigos del proyecto, familia del paso 0.4, vinculable a `Ciudadano`) en la misma transacción.
- Relation manager de **reglas** (repeater ordenable) y de **vías alternativas**, con las validaciones del diseño (al menos una regla; `representante_ambito` y `persona_con_curador` exigen `ambito_representacion`).
- **Versiones**: crear borrador (en blanco o copiando la publicada), editar texto y apartados solo en borrador, **Previsualizar** (PDF con datos de muestra y, si no se marca validada, con la marca BORRADOR), **Publicar** con dos casillas: «Texto validado por Jurídica y DPD» (por defecto **no**) y «Exige renovar los firmados con la versión anterior». La anterior pasa a `retirada`.
- Etiqueta «Borrador» en el listado para los tipos cuya versión publicada no está validada.
- Un tipo con registros no se borra; se desactiva.

---

## Paso 5 — Servicios de Consentimientos

### 5.1 `ResolutorOtorgantes`

- `reglaAplicable(TipoConsentimiento, Ciudadano, Carbon)` → regla, `Indeterminado` o `null`.
- `otorgantesEsperados(TipoConsentimiento, Ciudadano, Carbon, ?ViaAlternativa)` → huecos de firma, cada uno con su rol y las personas que pueden cubrirlo (de `RepresentacionLegal`), o `Indeterminado`:
  - `titular_patria_potestad` → un hueco cubrible por cualquier titular; sin titulares ni entidad pública → indeterminado «Sin padre, madre o tutor registrado».
  - `todos_titulares_patria_potestad` → un hueco por titular.
  - `representante_ambito` → un hueco cubrible por los representantes para el ámbito; sin ninguno → indeterminado.
  - `persona_con_curador` → dos huecos. `firma_persona` → hueco adicional.
  - Tutela de entidad pública vigente: sustituye a los titulares de la patria potestad.
  - Vías: `art_156` e `imposibilidad_comunicacion` → un hueco cubrible por un titular; `resolucion_judicial` → un hueco libre.

### 5.2 `GeneracionConsentimientoService`

- `tiposDisponibles(User): Collection` — tipos activos con versión publicada cuyo propietario es un centro o servicio del usuario (paso 0.6); sin reservados si no ve la HS de la persona.
- `propuesta(TipoConsentimiento, Ciudadano, User, ?ViaAlternativa)`.
- `generar(TipoConsentimiento, array $titulares, OtorgantesElegidos, ?ViaAlternativa, User): PdfGenerado` — valida: tipo disponible para el usuario; cada titular con regla aplicable y los mismos otorgantes esperados; reservados solo con acceso a la HS. Crea un registro `pendiente_firma` por titular con el mismo `codigo_hoja`, `pendiente_hasta = hoy + 30 días`, otorgantes previstos.
- **PDF**: cabecera con el **nombre del propietario** y el estilo institucional de su UO (RN-17); título del tipo; texto con merge tags; titulares listados; casillas por apartado; bloques de firma por hueco con nombre, documento y relación impresos; código de hoja en el pie. Si la versión no está validada: banda **«BORRADOR — texto pendiente de validación»** bajo la cabecera y marca de agua diagonal «BORRADOR» en todas las páginas (RN-18). Sin QR ni URL; legible en blanco y negro.

### 5.3 `RegistroFirmaService`

- `subirFirmado(string $codigoHoja, UploadedFile, DatosFirma, User)` — el usuario debe tener disponible el tipo (5.2); localiza los pendientes de la hoja; valida fecha de firma (no futura, no anterior a la generación), resultados por apartado, quién firmó cada hueco, soporte de la vía y datos de «informado» (art. 156). En una transacción: ingesta en la custodia con el tipo documental del tipo y vínculos a todos los titulares; documentos; resultados; otorgantes con `firmo`; estado `pendiente_revision`. Si falta algún hueco, se guarda igual y la verificación lo dirá.
- `registrarExistente(...)` — sin código; `version_id = null`; `pendiente_revision`.
- `revisar(Consentimiento, User)` — `intervencion` o adm_sistema; pasa a `otorgado` (algún apartado otorgado) o `denegado`; calcula vigencia; aplica a toda la hoja.
- `revocar(...)` — naturaleza consentimiento o autorización; documento opcional (`revocacion`).
- `anular(...)` — supervisión del centro o servicio propietario, adm_sistema, o el autor el mismo día. El documento no se borra.

### 5.4 Tareas programadas

Comando diario `consentimientos:mantenimiento`: pendientes vencidos → `caducado`; `otorgado` con `vigente_hasta` pasado → `caducado`; HS cerrada en tipos `vigencia_hasta_cierre_hs` → `caducado`. El cambio de otorgante no se materializa: lo calcula la verificación.

### 5.5 `VerificadorConsentimiento` (`TipoRequisito`, clave `consentimiento_vigente`)

- `validarParametros`: tipo activo con propietario **centro**; ámbito `centro` igual al propietario, o `tipo_plan`, o `actividad` de ese centro; apartado de la versión publicada.
- `aplicaEnContexto`: el centro de la acción es el centro propietario del tipo.
- `evaluar` sigue §4.5 del diseño:
  1. `otorgantesEsperados` a la fecha. Indeterminado → `indeterminado`.
  2. Candidatos `otorgado` vigentes del tipo y titular, con el apartado otorgado si se exige.
  3. ¿Cubren sus firmantes los huecos de hoy? Sí → `cumple`. Si cubrían los de la fecha de firma: `sigue_vigente` → `cumple`; `requiere_renovacion` → `cumple_con_aviso` dentro de `dias_gracia` desde la fecha del cambio (cumpleaños umbral, fin de la relación o publicación de una versión que exige renovar), después `no_cumple`; `caduca` → `no_cumple`.
  4. Sin candidatos: motivo según el registro más reciente del tipo, o «no existe».
  - La versión en borrador no cambia el resultado; el `ResultadoRequisito` lleva `borrador = true` para mostrarlo.
- `descripcion`: reservado sin acceso a la HS → «Requisito pendiente: consulte con el profesional de referencia».

---

## Paso 6 — Enganche en las acciones

Para cada servicio del paso 0.7, **dentro de su transacción y antes de crear nada**:

```php
$resultado = $this->requisitos->exigir($contexto, $persona, $justificacion);
// ... crear el sujeto ...
$this->requisitos->registrarJustificaciones($resultado, $sujeto);
```

1. Parámetro opcional `?string $justificacionRequisitos = null` al final de cada método. No cambies el orden de los existentes.
2. Contexto: centro de la acción según el paso 0.7; `crear_plan` con el tipo de plan; `inscribir_actividad` con la actividad.
3. Derivar: la persona del plan principal.
4. Citas: en `citar`, `citarDirecto` y `citarEnAgendaPropia` (sin persona identificada, no se verifica). En `recibirExterna` no se bloquea: si no cumple, evento de cita «requisitos pendientes» y aviso en la cita.
5. Livewire: cada pantalla muestra antes el resultado con el componente del paso 7.3, recoge la justificación y captura las excepciones mostrando el mensaje (nunca un 500).
6. Sin requisitos configurados, el comportamiento no cambia y la suite existente sigue en verde sin tocar sus aserciones.

---

## Paso 7 — Interfaz

Con el design system. `npm run build` y `ui:auditar` en verde.

### 7.1 Tarjeta «Consentimientos» en la ficha

En `FichaCiudadanoPage`, debajo de «Documentos»:
- Lista con tipo, **propietario**, estado, vigencia, otorgantes, etiqueta **«Borrador»** si se firmó con una versión no validada, y enlace al documento. Se ven los de todos los propietarios (salvo reservados sin acceso a la HS).
- «Requisitos en sus centros»: por cada requisito que aplica a la persona en los centros donde está asignada o inscrita, su resultado con el atajo.
- Acciones según §8 del diseño.

### 7.2 Modales

- **Generar:** tipo (solo `tiposDisponibles`, agrupados por propietario, con etiqueta «Borrador»); propuesta de regla y otorgantes (protegidos no visibles sin datos, como en la cabecera); vía alternativa; hermanos con los mismos otorgantes; **Generar e imprimir**.
- **Subir firmado**, **Revisar**: como el diseño (§6.2).

### 7.3 Componente de verificación

`<x-requisitos::resultado>`: verde, ámbar (aviso o salvable con textarea), rojo (bloqueante), gris (indeterminado con el dato que falta y el atajo). Se usa en abrir HS, crear plan, inscribir (individual y por prescripción), dar cita (tres flujos), registrar atención y derivar.

### 7.4 Pendientes

Pantalla de pendientes de firma (días restantes) y de revisión de los centros y servicios del usuario; filtro por tipo y propietario; sin reservados para quien no ve la HS de cada persona.

---

## Paso 8 — Permisos

Policies `TipoConsentimientoPolicy`, `ConsentimientoPolicy`, `RequisitoAccionPolicy`, según §8 del diseño:
- Generar, subir y registrar: solo tipos de los centros o servicios del usuario (paso 0.6).
- Ver: según el acceso a la persona, sin depender del propietario; reservados solo con acceso a la HS.
- `consulta_basica`: no reservados; sus registros visibles el día de la subida.
Todo también en las acciones Livewire.

---

## Paso 9 — Datos iniciales

1. **Seeder idempotente (todos los entornos)**: si existe el CIAM Puente de Vallecas (paso 0.11), crea como propiedad suya los seis tipos de D9 con **versión 1 publicada y no validada** (texto de trabajo a partir de los documentos del CIAM y los ejemplos de §4.4; sin texto real disponible, uno breve y claro), reglas, vías y tipos documentales: `tratamiento_datos` (naturaleza `informacion`, clave común `tratamiento_datos`), `autorizacion_actividades_menores` (clave `autorizacion_actividades_menores`), `atencion_psicologica_menores` (clave `atencion_psicologica_menores`, vías art. 156 y resolución judicial), `uso_imagen` (clave `uso_imagen`, apartados `uso_interno` y `publicacion`). La declaración responsable materna, el consentimiento del mayor de 16 y la imposibilidad de comunicación probablemente sean **soportes de vía o firmas adicionales** de esos tipos, no tipos propios: **propón el reparto e informa** antes de sembrar. Si el centro no existe, el seeder no hace nada y lo dice.
2. **Ningún requisito de acción en producción.**
3. **Staging («Prueba CIAM», etiqueta `TEST_CIAM`)**, seeder de demo: requisito *inscribir en actividad* en el centro CIAM Puente de Vallecas, condición menor de 18, `autorizacion_actividades_menores`, salvable; requisito *crear plan* del tipo PIA infantil en ese centro, `atencion_psicologica_menores`, bloqueante; dos menores de prueba (uno con autorización otorgada, otro sin ella) y una madre con hijo en vía art. 156. Un segundo tipo `uso_imagen` propiedad de otro centro (p. ej. un CSS de prueba), con la misma clave común y texto distinto, para enseñar la agrupación.

---

## Cierre

1. Suites de Ciudadania, Documentos, Intervencion, Agenda, Atencion, Centro, Requisitos y Consentimientos; después la suite completa. Sin fallos nuevos.
2. Documentación:
   - `docs/modulo-ciudadania.md` §3.3: implicaciones nuevas, alcance, patria potestad limitada, tutela de entidad pública.
   - `docs/modulo-documentos.md`: tipos documentales de consentimientos.
   - `docs/modulo-centros.md`: los centros y servicios pueden ser propietarios de tipos de consentimiento.
   - Crea `docs/modulo-requisitos.md` (breve: motor, acciones, ámbitos, niveles, contrato `TipoRequisito`).
   - `docs/modulo-consentimientos.md` (copia en el repo): línea de estado «Implementado» con fecha y desviaciones.
3. CHANGELOG, BACKLOG («Validación jurídica y DPD de los textos de consentimiento», **no bloqueante**; «Consentimientos generales del Área (unificación por clave común)»; «Requisitos con tipos de servicio»; «Firma digital del ciudadano»; «Notificación al otro progenitor (art. 156)»; «Otros tipos de requisito»), SESSION, `CLAUDE.md` §6. Push y despliegue en verde.

## Criterios de finalización

1. TF-CON-01 a 47 en verde, con los negativos comprobados.
2. Ningún camino crea historia, plan, inscripción, cita interna, atención o derivación saltándose un requisito bloqueante (TF-CON-30 a 33).
3. Ningún usuario sin acceso a la HS ve un consentimiento reservado ni su tipo (TF-CON-38 a 40).
4. Ningún PDF de una versión no validada sale sin la marca BORRADOR (TF-CON-43).
5. Documentación al día y despliegue en verde.
