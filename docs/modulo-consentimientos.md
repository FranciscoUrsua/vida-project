# Consentimientos y requisitos de acción — Diseño funcional

**Módulos afectados:** `Requisitos` (nuevo, transversal), `Consentimientos` (nuevo), `Ciudadania` (representación legal), `Documentos` (custodia del escaneo, generación del PDF), `Centro` (centros y servicios propietarios; actividades), `Intervencion`, `Agenda` y `Atencion` (puntos de verificación), `Usuarios` (permisos), `Auditoria`.
**Estado:** implementado el 2026-12-12. El motor de requisitos se especifica en `modulo-requisitos.md`. Se incorporan las decisiones DS-2026-12-11-02, DS-2026-12-12-01/02 y DS-2026-12-14-05; la discrepancia pendiente sobre anulación por el autor está en BACKLOG.
**Última revisión:** 27 de diciembre de 2026 (protección especial al revisar la vía del art. 156, aprobada; implementada el 28 dic 2026)

Los cuatro tipos iniciales de consentimiento del CIAM (`tratamiento_datos`, `autorizacion_actividades_menores`, `atencion_psicologica_menores`, `uso_imagen`) son configuración del paquete municipal, no siete tipos independientes (DS-2026-12-12-02). Las vías, soportes y firmas adicionales se configuran dentro de esos tipos; no hay lógica específica de CIAM en el núcleo.

**Documentos relacionados:**
- Origen: `docs/analisis-documentos-ciam-2026-12.md` (A8, B14, B16) y `docs/plan-demo-ciam-2026-12-21.md` (4.1, 4.2, riesgo R1).
- Desarrolla en parte: `docs/propuesta-requisitos-y-tareas-guiadas.md` §1 (los consentimientos son el primer tipo de requisito de acción).
- Reutiliza: `modulo-documentos.md` (custodia v2, vínculos n:M, estilo de informe).
- Modifica: `modulo-ciudadania.md` §3.3 (representación legal, §5 de este documento).
- Instrucciones de implementación: `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md`.
- Tests funcionales: `docs/instrucciones-cli/2026-12-consentimientos-tests.md` (TF-CON-01 a TF-CON-47).

---

## Nota de diseño

Siete ideas vertebran el módulo:

- **El consentimiento es un registro, no un PDF.** Lo que el sistema verifica es un *consentimiento registrado* (quién lo da, para quién, de qué tipo, con qué texto, desde cuándo y hasta cuándo, en qué estado). El escaneo firmado es la **prueba** de ese registro y vive en la custodia, como cualquier documento.
- **Cada consentimiento es de un centro o de un servicio.** En esta versión, cada tipo de consentimiento pertenece a un centro o a un servicio concreto, cuyo nombre encabeza el documento. Es como se trabaja hoy. Los consentimientos generales para toda el Área quedan para más adelante (§11), y el modelo se prepara para ellos con una *clave común* (§3).
- **Quién puede consentir lo decide una regla, no el profesional de memoria.** Cada tipo lleva unas *reglas de otorgamiento* (edad, representación legal, medidas de apoyo) que dicen quién debe firmar. El sistema las aplica igual para todos.
- **Ante la duda, no se da por bueno.** Si faltan datos para saber quién debe consentir (fecha de nacimiento, representante registrado), el resultado es *indeterminado*, nunca *cumple*.
- **El sistema comprueba lo comprobable; el profesional, lo demás.** VIDA comprueba que hay un consentimiento otorgado, vigente, del tipo exigido y por un otorgante válido. Que la firma sea legible y el papel corresponda lo decide el profesional, que lo marca como revisado (queda auditado).
- **Las exigencias son requisitos de acción.** Qué acción exige qué consentimiento, en qué ámbito y con qué nivel se configura en Filament, en un motor de requisitos transversal (`Requisitos`) del que el consentimiento es el primer tipo.
- **Funciona desde el primer día; la validación jurídica llega después.** Mientras se desarrolla y prueba, los textos se usan aunque no estén validados, con la marca **BORRADOR** bien visible en el documento y en la pantalla. Cuando la asesoría jurídica y el DPD validen un texto, se publica como versión validada.

---

## 1. Conceptos

| Concepto | Qué es |
|---|---|
| **Tipo de consentimiento** | Entrada del catálogo (Filament), propia de un centro o de un servicio: «Uso de imagen — CIAM Puente de Vallecas», «Autorización para actividades de menores — CIAM Puente de Vallecas»… Tiene texto versionado, reglas de otorgamiento, vigencia y tipo documental asociado |
| **Propietario** | El centro o el servicio al que pertenece el tipo. Su nombre va en la cabecera del documento |
| **Clave común** | Opcional. Identifica tipos de distintos propietarios que son el mismo consentimiento en sustancia aunque su texto difiera (p. ej. `uso_imagen`). En la v1 solo sirve para agrupar en Filament y en la analítica; prepara la unificación futura |
| **Versión del texto** | Texto explicativo e implicaciones. Una versión publicada no cambia nunca. Puede estar **validada** (revisada por Jurídica y DPD) o no; si no lo está, se usa con la marca BORRADOR |
| **Apartado** | Opcional. Sub-consentimiento con su propia casilla dentro del mismo documento (p. ej. imagen: «uso interno del centro» / «publicación en web y redes») |
| **Regla de otorgamiento** | «Si la persona cumple *esta condición*, debe consentir *este otorgante*» |
| **Consentimiento registrado** | La instancia: titular, tipo, versión, apartados, otorgante(s), resultado, fechas, estado, documento firmado |
| **Requisito de acción** | «Para hacer *esta acción* en *este ámbito*, si la persona cumple *esta condición*, debe cumplirse *este requisito*, con *este nivel*». En la v1 el único tipo de requisito es «consentimiento vigente de un tipo» |
| **Verificación** | La comprobación que hace el sistema antes de una acción. Devuelve *cumple*, *no cumple* (con motivo) o *indeterminado* |

### 1.1 Naturaleza del tipo

No todo lo que hoy se firma como «consentimiento» lo es. El tipo indica su naturaleza, porque cambia el texto, la revocación y lo que se verifica:

| Naturaleza | Ejemplo | Revocable | Lo que se verifica |
|---|---|---|---|
| **Consentimiento** | Uso de imagen, participación en un estudio | Sí | Otorgado y no revocado |
| **Autorización de representante** | Autorización paterna para que una menor participe en actividades | Sí | Otorgada por quien representa |
| **Información recibida** (acuse) | Cláusula informativa de protección de datos (art. 13 RGPD) | No | Que la persona ha sido informada (fecha y versión) |

**Aviso (R1 del plan de la demo):** en la administración, el tratamiento de datos de servicios sociales se basa normalmente en la misión de interés público o en una obligación legal, no en el consentimiento. El actual «consentimiento de tratamiento de datos» del CIAM probablemente deba pasar a ser una **información recibida**. Lo decide el DPD. El módulo admite las tres naturalezas para no forzar esa decisión.

---

## 2. Reglas de negocio

**RN-01 — Catálogo gestionado en Filament.** Los tipos de consentimiento los crea y mantiene `adm_sistema`. Un tipo con consentimientos registrados no se borra: se desactiva.

**RN-02 — Textos versionados.** Cada tipo tiene versiones de texto (borrador → publicada → retirada). Solo una publicada a la vez. Un consentimiento registrado guarda la versión con la que se firmó. Al publicar una versión nueva se elige si **exige renovar** los consentimientos firmados con la anterior (por defecto, no). Si lo exige, los anteriores pasan a *requiere renovación* (RN-07).

**RN-03 — Reglas de otorgamiento por tipo.** Cada tipo tiene una lista ordenada de reglas; se aplica la primera cuya condición cumple la persona en la fecha de la verificación (§4). Un tipo sin regla aplicable a la persona no se puede generar para ella.

**RN-04 — Un registro por titular.** El consentimiento siempre es de una persona (el titular). Si una hoja cubre a varios hermanos con el mismo otorgante, se crea un registro por cada uno, todos vinculados al mismo documento (vínculo n:M de la custodia).

**RN-05 — Ciclo de vida.** Estados: *pendiente de firma* → *pendiente de revisión* → *otorgado* / *denegado*; después, *revocado*, *caducado* o *anulado* (error de registro, con motivo). Solo *otorgado* y vigente cumple un requisito. Un *denegado* también se registra. El modelo valida las transiciones de estado y conserva el registro revisado; las acciones de revocación, caducidad y anulación se gestionan por los servicios.

**RN-06 — Prueba en la custodia.** Un consentimiento solo pasa a *otorgado* o *denegado* con su documento firmado subido a la custodia (tipo documental del tipo de consentimiento) y marcado como **revisado** por quien tiene el permiso de revisión y acceso correspondiente (§8). Excepción: la naturaleza *información recibida* puede registrarse sin escaneo si así se configura en el tipo.

**RN-07 — Vigencia y renovación.** El tipo define la vigencia por defecto: indefinida, N meses, o hasta el fin de la Historia Social. También define qué pasa cuando cambia quién debería consentir (la persona cumple la edad umbral, cesa la representación) o cuando se publica una versión que exige renovar:
- *sigue vigente*;
- *requiere renovación* (por defecto): sigue cumpliendo durante un **periodo de gracia** de 30 días con aviso; después, no cumple;
- *caduca*: deja de cumplir ese mismo día.

La publicación de una versión que exige renovar es una decisión expresa del administrador del sistema: los consentimientos de versiones anteriores pasan a aviso durante `dias_gracia` y después no cumplen, con independencia del efecto configurado para un cambio de otorgante. En tipos con vigencia hasta el cierre de la Historia Social, el mantenimiento registra la caducidad al detectarlo (la historia no conserva una fecha específica de cierre; verificar esta limitación si se requiere precisión temporal).

**RN-08 — Revocación.** Un consentimiento o autorización se puede revocar en cualquier momento, con fecha y, si lo hay, documento. Efectos desde la fecha de revocación, nunca hacia atrás. La registra quien puede revisar el consentimiento (§8).

**RN-09 — Verificación en el servidor.** Los requisitos se comprueban en el servidor, dentro del servicio que ejecuta la acción. Toda verificación con resultado distinto de *cumple*, y toda justificación, queda en la auditoría.

**RN-10 — Indeterminado no es cumple.** Si no se puede saber quién debe consentir, el resultado es *indeterminado*, con un mensaje que dice qué dato falta. A efectos del nivel se trata como *no cumple*.

**RN-11 — La capacidad no se deduce.** El sistema nunca deduce que un adulto no puede consentir por un diagnóstico, un grado de discapacidad o una valoración. Un adulto consiente por sí mismo salvo que conste una **medida de apoyo con facultades de representación** registrada para ese ámbito (§5). Es lo que exige la Ley 8/2021.

**RN-12 — Permisos y requisitos son cosas distintas.** Los permisos dicen *quién* puede hacer una acción; los requisitos, *cuándo* se puede. Un requisito nunca da acceso a nada.

**RN-13 — Tipos reservados.** Un tipo puede marcarse como *reservado* cuando su mera existencia revela información sensible. La vía del art. 156 CC (§4.3) marca como reservado el consentimiento aunque el tipo no lo sea. La propuesta de valorar protección especial al revisar la vía del art. 156 (§6.2) no modifica por sí misma el estado de protección ni la reserva del consentimiento. Los consentimientos reservados solo los ve quien puede ver la Historia Social de la persona. A estos efectos se elige la historia vigente y, si no existe, la última cerrada; si no hay historia se exige `historia.leer` y poder ver a la persona (DS-2026-12-11-02 D3 y DS-2026-12-14-05). Es una condición adicional, no sustituye las reglas de ámbito y titularidad de §8. En los mensajes de verificación que ven otros roles, el requisito reservado aparece como «Requisito pendiente: consulte con el profesional de referencia», sin nombrar el tipo.

**RN-14 — Bloqueante es bloqueante.** Nadie, ni adm_sistema, puede saltarse un requisito *bloqueante*. Las urgencias se cubren configurando el requisito como *salvable con justificación*.

**RN-15 — Los requisitos se suman.** Si a una acción le aplican varios requisitos, se exigen todos. El nivel del resultado es el más estricto de los que no se cumplen.

**RN-16 — Propietario: centro o servicio.** Todo tipo de consentimiento pertenece a un centro o a un servicio (uno de los dos, obligatorio e inmutable si hay registros). Lo pueden generar y registrar los profesionales con el permiso correspondiente cuando la UO del centro o servicio propietario pertenece a su ámbito (`AmbitoUsuario`: adscripción directa, jerarquía orgánica o funcional; DS-2026-12-11-02 D2). Un consentimiento registrado vale para el tipo de su propietario, no para los de otros: el uso de imagen firmado en un CIAM no cuenta para otro CIAM aunque compartan clave común.

**RN-17 — Cabecera del documento.** El documento impreso lleva en la cabecera el nombre del centro o servicio propietario, con el estilo institucional que le corresponda por su UO.

**RN-18 — Textos en borrador utilizables.** Una versión se publica **validada** o **no validada**. Las no validadas funcionan igual a todos los efectos, pero el PDF lleva la marca **BORRADOR — texto pendiente de validación** en la cabecera y en marca de agua en todas las páginas, y la pantalla muestra la etiqueta «Borrador» junto al tipo y en cada consentimiento firmado con esa versión. La validación no se cambia sobre una versión publicada: se publica una versión nueva validada, normalmente con «exige renovar».

---

## 3. Tipo de consentimiento (Filament)

| Campo | Notas |
|---|---|
| Propietario | Centro o servicio (RN-16). Inmutable si hay registros |
| Código | Estable, `snake_case`, único por propietario. Inmutable si hay registros |
| Clave común | Opcional, `snake_case`. Agrupa tipos equivalentes de distintos propietarios |
| Nombre | Visible para profesionales |
| Naturaleza | Consentimiento / autorización de representante / información recibida (§1.1) |
| Ámbito de representación | Con qué ámbito del alcance de una curatela se compara (§5): datos, imagen, atención psicológica, actividades, intervención social, económico |
| Versiones del texto | Editor de texto con merge tags (`{{titular_nombre}}`, `{{otorgante_nombre}}`, `{{propietario}}`, `{{fecha}}`…), los mismos de las plantillas de informe. Cada versión publicada, validada o no |
| Apartados | Opcional: código, texto de la casilla, orden. Fijos por versión |
| Reglas de otorgamiento | §4 |
| Vías alternativas | §4.3 |
| Vigencia por defecto y efecto de cambio de otorgante | RN-07 |
| Tipo documental | El de la custodia donde se guarda el escaneo. Se crea automáticamente al crear el tipo |
| Exige escaneo | Sí por defecto; solo puede ser no en *información recibida* |
| Reservado | RN-13 |
| Activo | |

En Filament, el listado se puede agrupar por clave común para ver de un vistazo qué consentimientos equivalentes tiene cada centro o servicio y en qué difieren sus textos y reglas.

---

## 4. Quién debe consentir: reglas de otorgamiento

Se resuelve con **un catálogo cerrado de condiciones y de otorgantes** (en código, porque su lógica es jurídica) y **una combinación configurable** por tipo (en Filament).

### 4.1 Catálogo de condiciones

| Condición | Parámetro |
|---|---|
| Edad menor que | N años |
| Edad entre | N (incluido) y M (excluido) años |
| Mayor de edad | — |
| Tiene medida de apoyo representativa vigente para el ámbito del tipo | — |
| Tutelada por entidad pública | — |
| Siempre | — (regla final por defecto) |

La edad se calcula a la fecha de la verificación, no a la de la firma. El mismo catálogo sirve para la condición de un requisito de acción (§7).

### 4.2 Catálogo de otorgantes

| Otorgante | Qué exige |
|---|---|
| La propia persona | Su firma |
| Un titular de la patria potestad o tutor | La firma de cualquiera de ellos |
| Todos los titulares de la patria potestad | La firma de cada progenitor con relación vigente y patria potestad no limitada (o la de uno con declaración del consentimiento del otro) |
| Curador o defensor con facultad para el ámbito | Su firma |
| La persona con asistencia del curador | La firma de ambos |
| Entidad pública tutora | Documento de la entidad |

Una regla puede añadir **«además, firma la persona»** (menores maduros): el documento lleva entonces dos bloques de firma y se exigen ambos.

### 4.3 Vías alternativas

Situaciones en las que la ley permite un otorgante distinto del general. Se configuran por tipo y **exigen un documento de soporte** registrado, además del consentimiento:

| Vía | Otorgante | Soporte |
|---|---|---|
| Art. 156 CC, violencia contra el otro progenitor o los hijos | El progenitor no agresor | Constancia de sentencia o procedimiento penal; registro de que se **informó previamente** al otro progenitor (fecha y medio) |
| Imposibilidad de comunicar con el otro progenitor | Un progenitor | Declaración responsable |
| Resolución judicial | Quien designe la resolución, registrado como persona en VIDA para identificar el bloque de firma | La resolución |

### 4.4 Ejemplos de configuración

*Orientativos; los textos y reglas se usan en borrador hasta su validación (RN-18).*

| Tipo | Reglas (en orden) | Vías alternativas |
|---|---|---|
| **Uso de imagen** | Menor de 14 → un titular de la patria potestad. 14–18 → la persona + un titular. Medida de apoyo representativa → curador. Siempre → la persona | — |
| **Autorización para actividades (CIAM)** | Menor de 18 → un titular de la patria potestad o tutor | Imposibilidad de comunicación |
| **Atención psicológica a menores** | Menor de 16 → todos los titulares de la patria potestad. 16–18 → todos los titulares + la persona | Art. 156 CC; resolución judicial |
| **Tratamiento de datos** (si el DPD mantiene el consentimiento) | Menor de 14 → un titular de la patria potestad o tutor. Siempre → la persona | — |

### 4.5 Algoritmo de verificación

Para una persona, un tipo (y, si aplica, un apartado) y una fecha:

1. Calcular la regla aplicable (§4.1). Si falta un dato para evaluarla → **indeterminado** («Falta la fecha de nacimiento»).
2. Determinar los otorgantes esperados a partir de las relaciones vigentes (§5). Si la regla exige un representante y no hay ninguno registrado → **indeterminado** («Sin padre, madre o tutor registrado»).
3. Buscar consentimientos de ese tipo y titular en estado *otorgado*, vigentes en la fecha, con el apartado otorgado si se exige.
4. Comprobar que quienes firmaron cubren a los otorgantes esperados por la regla de **hoy**, o que hay una vía alternativa con su soporte. Si no los cubren pero los cubrían cuando se firmó, se aplica el efecto de cambio de otorgante del tipo (RN-07).
5. Resultado: **cumple**; **no cumple** con motivo (*no existe*, *pendiente de firma*, *pendiente de revisión*, *denegado*, *revocado*, *caducado*, *otorgante ya no válido*, *falta la firma de X*); o **indeterminado**. *Cumple en periodo de gracia* se muestra como aviso.

Que la versión esté en borrador **no** afecta al resultado (RN-18); solo se señala.

---

## 5. Representación legal

Hoy `ciudadano_relaciones` distingue `progenitor`, `tutor_legal` y `representante` (por `implicacion_funcional`), pero no con qué título se representa ni para qué actos.

- **Nuevas implicaciones funcionales** y sus tipos de relación en el catálogo: *curador representativo*, *curador asistencial*, *defensor judicial*, *guardador de hecho*. `tutor_legal` se mantiene para la tutela de menores; las tutelas de adultos anteriores a la Ley 8/2021 se tratan como curatela representativa con alcance total mientras no se revisen.
- **Progenitores:** se presumen titulares de la patria potestad mientras la relación no esté marcada como **patria potestad limitada** (privación, suspensión o atribución exclusiva al otro), con motivo y documento opcional.
- **Curatela, defensor judicial y guarda de hecho:** campo **alcance** (ámbitos de §3) y documento de soporte opcional. Sin alcance, el sistema no supone representación (RN-11).
- **Guarda de hecho:** solo cuenta como representante para los ámbitos marcados en su alcance; por defecto, ninguno.
- **Representante voluntario** (`representante`, sin título legal): no otorga consentimientos en nombre de la persona.
- **Entidad pública tutora:** se registra en la ficha de la persona como *tutela de entidad pública* (órgano, fechas, documento).

Estos datos se editan en el panel de Relaciones de la ficha con `CiudadanoPolicy::editarRelaciones` (permiso `ciudadano.editar_relaciones`, DS-2026-12-11-02 D4).

---

## 6. Circuito en papel

### 6.1 Generar el documento

Desde la tarjeta «Consentimientos» de la ficha de la persona (o desde el atajo de una verificación fallida):

1. Elegir el tipo entre los de los centros y servicios del profesional (RN-16). El sistema calcula la regla aplicable y **propone los otorgantes**. El profesional puede elegir una vía alternativa.
2. Opcional: añadir hermanos con el mismo otorgante (RN-04).
3. Generar el PDF. Crea los registros en *pendiente de firma* con un **código de hoja** aleatorio impreso.

El PDF lleva: **nombre del centro o servicio propietario en la cabecera** (RN-17) con el estilo institucional, título, texto de la versión vigente con los datos rellenos, una casilla **«Sí, otorgo» / «No otorgo»** por apartado, un bloque de firma por otorgante esperado (nombre, documento, relación, fecha, firma) y, si la regla lo pide, el de la propia persona. Si la versión no está validada, la marca **BORRADOR** (RN-18). Sin firma del profesional. Sin QR ni enlace.

### 6.2 Registrar el firmado

1. «Subir firmado»: se introduce el código (o se elige el pendiente de la lista) y se sube el escaneo. Va a la custodia con el tipo documental del tipo, vinculado a todos los titulares de la hoja.
2. Se registra lo que figura en la hoja: resultado por apartado, quién firmó, fecha de firma y, si hay vía alternativa, su documento de soporte.
3. Un profesional autorizado marca **revisado**. El registro pasa a *otorgado* o *denegado*.
4. **Vía del art. 156 y protección especial (decisión del 26 dic 2026; implementada el 28 dic 2026):** al revisar un consentimiento registrado por esta vía, se propone valorar la protección especial del menor titular y de la mujer involucrada, cuando estén identificados en el consentimiento y no estén ya protegidos. En hojas de varios titulares se consideran las personas correspondientes sin duplicarlas. La mujer involucrada es quien firmó por esta vía y consta como mujer en su ficha (`Modules\Consentimientos\Services\PropuestaProteccion`). No se presume la identidad de nadie ni se deduce una condición de víctima de relaciones o sexo por sí solos. Cada protección se confirma individualmente, exige motivo y aplica los permisos y el circuito de marcado de [Ciudadanía §6.3](modulo-ciudadania.md). No se marca automáticamente. Si no se acepta la propuesta, no hay permisos o no se dispone de identidad inequívoca, el registro y la revisión siguen su curso normal. La reserva RN-13 no depende de la protección de la persona; la propuesta no revela información a quien no está autorizado.

### 6.3 Firmados fuera de VIDA

«Registrar consentimiento existente»: sin código impreso, con los mismos datos y el escaneo. VIDA asigna un código interno para agrupar la hoja y revisar los registros de varios titulares; los apartados corresponden a la versión publicada. Se conserva el carácter de documento firmado fuera de VIDA.

### 6.4 Pendientes

Un *pendiente de firma* caduca a los 30 días si no se sube. La tarjeta muestra los pendientes de la persona; una lista del centro o servicio muestra los pendientes de firma y de revisión.

---

## 7. Requisitos de acción

### 7.1 Requisito (Filament)

**Acción + ámbito + condición + tipo de requisito con sus parámetros + nivel.**

| Campo | Valores |
|---|---|
| Acción | Catálogo cerrado (§7.2) |
| Ámbito | Global, tipo de centro, centro, tipo de plan, actividad |
| Condición | Opcional, del catálogo de §4.1 (p. ej. «menor de 18») |
| Tipo de requisito | v1: *consentimiento vigente*, con parámetros tipo de consentimiento y apartado opcional |
| Nivel | **Bloqueante**, **salvable con justificación** (texto obligatorio, mínimo 20 caracteres, auditado y visible en la Historia Social si existe) o **aviso** |

**Restricción del propietario.** Un requisito de *consentimiento vigente* solo aplica a acciones cuyo centro de la acción es el centro propietario del tipo. El ámbito lo acota más (un tipo de plan, una actividad), nunca lo amplía: Filament solo ofrece ámbitos compatibles (el propio centro, tipos de plan, actividades de ese centro). Los tipos cuyo propietario es un servicio no se pueden usar como requisito en la v1, porque ninguna acción del catálogo ocurre en un servicio; se generan, registran y consultan igual.

Los requisitos se suman (RN-15). El centro que cuenta es el de la acción (el de la actividad, el del plan, el de la cita), no el de la UO del profesional. Véase `modulo-requisitos.md` para el motor transversal.

### 7.2 Catálogo de acciones v1

| Acción | Dónde se comprueba |
|---|---|
| Abrir Historia Social | `AperturaHistoriaService::abrir`; no verifica si la historia ya existe y no se crea nada (DS-2026-12-11-02 D6) |
| Crear plan | `PlanDeIntervencionService::crear` (ámbito: tipo de plan); los planes de unidad de convivencia sin titular individual no se verifican (DS-2026-12-11-02 D7) |
| Inscribir en actividad | `InscripcionActividadService::inscribir` e `inscribirPorPrescripcion` |
| Dar cita | `CitacionService::citar`, `citarDirecto`, `citarEnAgendaPropia` (las citas externas recibidas no se bloquean: se marcan con aviso) |
| Registrar atención | `RegistroAtencionService::registrar` |
| Derivar | `DerivacionService::derivar` (sobre la persona del plan) |

### 7.3 Experiencia

- Antes de confirmar la acción, la pantalla muestra el resultado de la verificación: verde (cumple), ámbar (aviso o salvable, con campo de justificación), rojo (bloqueante), gris (indeterminado, con el dato que falta).
- La tarjeta «Consentimientos» de la ficha muestra los consentimientos de la persona y, por cada requisito que le aplica en los centros donde está asignada o inscrita, si lo cumple.

---

## 8. Permisos

| Acción | adm_sistema | Supervisión (sin intervención) | Intervención | consulta_basica | tramitacion |
|---|---|---|---|---|---|
| Catálogo de tipos, textos y reglas | Sí | No | No | No | No |
| Requisitos de acción | Sí | No | No | No | No |
| Ver consentimientos de la persona | Según ámbito, propietario y acceso definidos abajo | No reservados, según ámbito | Según ámbito | No reservados, según ámbito | Según acceso a persona y ámbito; sin permiso de generación |
| Generar documento y registrar firmado | Sí, tipos en ámbito | No | Sí, tipos en ámbito | Sí, no reservados de tipos en ámbito | No |
| Marcar revisado y revocar | Sí, sujeto a acceso | No | Sí, sujeto a acceso | No | No |
| Anular (error) | Sí, conforme a la policy | Sí, su centro o servicio | El autor, el mismo día | El autor, el mismo día | No genera |
| Justificar un requisito salvable | — | — | Sí | Sí, en las acciones que puede hacer (dar cita) | Según la acción autorizada |
| Editar representación legal | Según `editarRelaciones` | Según `editarRelaciones` | Según `editarRelaciones` | Según `editarRelaciones` | Según `editarRelaciones` |

Los permisos específicos son `consentimientos.generar` (adm_sistema, intervencion, consulta_basica), `consentimientos.revisar` (adm_sistema, intervencion) y `consentimientos.anular` (adm_sistema, supervision), DS-2026-12-12-01. Para ver, revisar o revocar hace falta poder ver a la persona y que esté en el ámbito de gestión de su Historia Social vigente (o se lea por equipo de plan en curso), o que el tipo sea de un centro o servicio del ámbito del usuario. La consulta libre desde fuera del ámbito no basta. La historia cerrada no amplía el ámbito (DS-2026-12-14-05); los reservados exigen además RN-13. Generar exige el tipo de su centro o servicio y poder ver a la persona, además de RN-13 si es reservado.

**Propuesta de protección (§6.2).** La autorización de revisión del consentimiento no concede permiso de marcado de la persona; la confirmación verifica el acceso y la autorización de Ciudadanía de forma independiente para cada candidato. No se muestran personas, estado de protección ni datos reservados fuera del acceso permitido.

**Anulación por error.** El permiso de anulación permite actuar sobre un tipo de su centro o servicio con acceso al consentimiento. El autor puede anular el mismo día sin permiso adicional de revisión (DS-2026-12-12-01, confirmada por DS-2026-12-20-02). La implementación actual exige además poder revisar para esta vía; la discrepancia está en BACKLOG y se corregirá solo tras autorización posterior a la demo. Se mantienen los requisitos de acceso al consentimiento y la auditoría.

---

## 9. Auditoría

- Creación, registro de lo firmado, revisión, revocación y anulación de consentimientos.
- Toda verificación con resultado distinto de *cumple*: acción, persona, requisito, motivo, nivel.
- Toda justificación de un requisito salvable, con su texto.
- Publicación de versiones de texto (validadas o no) y cambios en reglas, tipos y requisitos.
- Cambios en la representación legal.

---

## 10. Modelo de datos (orientativo)

```
-- Requisitos (transversal)
requisitos_accion            id, accion, ambito_tipo, ambito_id, condicion (json), tipo_requisito,
                             parametros (json), nivel, activo
requisito_justificaciones    id, requisito_id, accion, ciudadano_id, sujeto_type, sujeto_id, texto, usuario_id, created_at

-- Consentimientos
tipos_consentimiento         id, propietario_type (clase del modelo Centro o Servicio), propietario_id, codigo, clave_comun, nombre,
                             naturaleza, ambito_representacion, tipo_documental_id, vigencia_meses,
                             vigencia_hasta_cierre_hs, efecto_cambio_otorgante, dias_gracia,
                             exige_escaneo, reservado, activo
consentimiento_versiones     id, tipo_id, numero, texto, estado, validada, publicada_at, exige_renovar
consentimiento_apartados     id, version_id, codigo, texto, orden
consentimiento_reglas        id, tipo_id, orden, condicion (json), otorgante, firma_persona
consentimiento_vias          id, tipo_id, via, otorgante (determinado por la vía; vacío en resolución judicial)
consentimientos              id, uuid, codigo_hoja, tipo_id, version_id, titular_id, estado, via,
                             reservado, fecha_firma, vigente_desde, vigente_hasta, revisado_por, revisado_at,
                             revocado_at, anulado_motivo, creado_por, timestamps
consentimiento_resultados    consentimiento_id, apartado_id (nullable), otorgado
consentimiento_otorgantes    consentimiento_id, rol_otorgante, ciudadano_id (nullable), entidad (nullable),
                             relacion_id (nullable), firmo
consentimiento_documentos    consentimiento_id, documento_id, rol (firmado / soporte_via / revocacion)

-- Ciudadania (representación)
ciudadano_relaciones         + alcance_representacion (json), patria_potestad_limitada (bool),
                               motivo_limitacion, documento_soporte_id
tutelas_entidad_publica      id, ciudadano_id, organo, fecha_inicio, fecha_fin, documento_id
```

---

## 11. Fuera de la v1

- **Consentimientos generales para todo el Área** (o para una UO superior), válidos en todos sus centros y servicios. La clave común permitirá identificar qué tipos unificar y migrar los registros. Se decidirá, como en las encuestas, si unificar es opcional por centro.
- **Consentimiento digital**: firma en tableta, Cl@ve, OTP o aceptación en el portal del ciudadano.
- **Revocación por la persona desde el portal.**
- **Notificación automática al otro progenitor** en la vía del art. 156.
- **Requisitos con tipos propiedad de un servicio** (cuando haya acciones del catálogo que ocurran en servicios, como la tramitación de prestaciones).
- **Lectura fácil** de los textos.
- **Otros tipos de requisito** (historia social abierta, documento aportado, colectivo…).

---

## 12. Decisiones tomadas

| # | Tema | Decisión |
|---|---|---|
| D1 | Encaje con requisitos de acción | Los consentimientos son el **primer tipo de requisito de acción**, sobre un motor transversal (`Requisitos`) |
| D2 | Representación legal | Se implementa en la misma entrega (§5) |
| D3 | Precedencia | Los requisitos se suman (RN-15) |
| D4 | Cambio de otorgante | Configurable por tipo; por defecto *requiere renovación* con 30 días de gracia y aviso |
| D5 | Hojas con varios hermanos | Sí, mismo otorgante; un registro por titular |
| D6 | Apartados | Sí, en la v1 |
| D7 | Saltarse un bloqueante | Nunca (RN-14). Urgencias: nivel *salvable* |
| D8 | `consulta_basica` | Genera y sube consentimientos de tipos no reservados; la revisión la hace intervención |
| D9 | Textos | **Se usan desde el primer día sin validar**, con la marca BORRADOR visible (RN-18). La validación de Jurídica y DPD no bloquea; cuando llegue, se publica una versión validada |
| D10 | Caducidad de pendientes de firma | 30 días |
| D11 | Propietario | Cada tipo pertenece a **un centro o un servicio**, cuyo nombre encabeza el documento (RN-16, RN-17). Sin consentimientos generales en la v1 |
| D12 | Consentimientos equivalentes entre departamentos | **Clave común** opcional desde la v1, solo para agrupar; la unificación, más adelante (§11) |
