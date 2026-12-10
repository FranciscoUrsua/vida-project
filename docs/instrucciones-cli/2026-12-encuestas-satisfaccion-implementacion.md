# Instrucciones CLI — Encuestas de satisfacción

**Diseño funcional:** `docs/modulo-encuestas-satisfaccion.md` (v1 cerrado, 10 dic 2026). Es el **qué** y el **por qué**; este documento es el **cómo**.
**Tests:** `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md` (TF-ENC-01 a TF-ENC-32).
**Tipo de trabajo:** módulo nuevo `Modules/Encuestas` y evolución de `Centro` (Tipo de Centro) y `Analitica` (exportación).
**Requisito previo:** Tipo de Centro (fase 2), Prestaciones y Actividades implementados. Lo están.

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. No improvises decisiones de diseño. Lo marcado como *fuera de alcance* no se implementa.

**Antes de empezar**, lee en este orden: `CLAUDE.md`, `SESSION.md`, `docs/principios-vida360.md`, el diseño funcional completo, `docs/modulo-tipo-centro.md` §4 y §10, `docs/design-system/SKILL.md` y `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.

---

## Principios que no se negocian

- **El anonimato es la regla principal del módulo.** Ninguna tabla, log, registro de auditoría, versión, cola ni exportación debe permitir enlazar una respuesta con una persona, con el profesional que la grabó o con el momento exacto de la grabación (RN-05, §5.1 del diseño). Ante la duda, **pregunta**.
- **Las respuestas quedan fuera de la estrategia transversal de `versiones` y auditoría.** Ni `RespuestaEncuesta` ni sus ítems se auditan ni se versionan con el mecanismo general (que guarda usuario y fecha y hora). El registro de actividad de la grabación es un recuento propio (paso 4.3).
- **Sin marcas de tiempo en las respuestas.** Ni `created_at` ni `updated_at`. Solo `periodo` (año y mes).
- **Identificador aleatorio.** UUID v4 en respuestas, no autoincremental ni UUID ordenable (v7, ULID).
- **Ningún camino escribe en las tablas del módulo fuera de los servicios** del paso 4.
- **Las respuestas no se modifican ni se borran** una vez guardadas (RN-12). Ni siquiera adm_sistema, ni en Filament.
- **Nadie ve respuestas individuales en la interfaz.** No hay listado, ficha ni recurso Filament de respuestas.
- **Permisos en el servidor**, en policies, no solo ocultando botones.

---

## Fuera de alcance

- Canal de autorrelleno: el valor existe en el enum, sin pantalla (llegará con el portal).
- Cálculo de indicadores de satisfacción y pantallas de resultados (los hace la analítica).
- Texto libre, QR o enlaces en la hoja impresa.
- Campañas, periodicidad, avisos o sugerencias de cuándo pasar la encuesta.
- Versiones adaptadas (lectura fácil, infancia, discapacidad intelectual).
- Importar encuestas externas o antiguas.
- Opción de encuestas en servicios (solo tipo de centro).

---

## Paso 0 — Verificación (informa antes de seguir)

1. `git pull`; suites de Centro, Prestaciones, Actividades y Analítica. Anota los fallos previos.
2. **Auditoría y versiones:** cómo se engancha hoy la estrategia transversal a un modelo (trait, observer, registro global, listado en config). Confirma cómo **excluir** un modelo y que la exclusión no rompe nada (p. ej. un observer global que audite todos los modelos de un módulo). Informa.
3. **Logs:** comprueba si algún middleware o canal registra el cuerpo de las peticiones (Livewire incluido) o los atributos de los modelos al guardar. Si lo hace, las rutas y componentes del módulo deben quedar excluidos. Informa.
4. **Opciones solo tipo de Tipo de Centro:** dónde se guardan y cómo se editan en `TipoCentroResource`. La nueva opción sigue el mismo patrón.
5. **PDF:** qué librería y qué plantilla base usa hoy el módulo de informes para generar PDF. Reutilízala.
6. **Exportación analítica:** cómo se define hoy una tabla exportable (clase, registro, anonimizador) y si exporta filas o agregados. Informa antes del paso 7.
7. **Ámbito de UO superior:** cómo resuelven las policies que un supervisor de UO superior actúa sobre centros descendientes. Reutilízalo.
8. **Catálogo del centro:** cómo se obtienen las prestaciones efectivas de un centro (tipo menos exclusiones) y sus actividades vigentes.
9. Comprueba en `CircuitoTestSetup` qué usuarios y centros existen de los que piden los tests y cuáles hay que crear.

---

## Paso 1 — Tipo de Centro

1. Nueva opción `usa_encuestas_satisfaccion` (booleano, default `false`), política **solo tipo**, con el patrón verificado en el paso 0.4. Editable en `TipoCentroResource` por adm_sistema.
2. Migración de datos: `false` en todos los tipos.
3. Helper `Centro::usaEncuestasSatisfaccion(): bool` (valor del tipo).
4. Middleware `encuestas.activas`, que comprueba el **centro activo** del usuario. Sin la opción activa: el menú no aparece y las rutas de impresión y grabación responden 403. Desactivar la opción no borra nada; la pantalla de gestión (paso 6.3) sigue mostrando lo registrado.

---

## Paso 2 — Módulo `Encuestas`: modelo

Crea `Modules/Encuestas` con la estructura habitual (ServiceProvider, rutas, policies, Livewire, Filament, tests).

### 2.1 Tablas

**`encuesta_versiones`:** `id`, `numero` (único, correlativo), `estado` (`borrador` / `publicada` / `retirada`), `notas` nullable, `publicada_en` / `publicada_por_id` nullable, `retirada_en` nullable, `creada_por_id`, timestamps. Índice único parcial: una sola fila con `estado = publicada`.

**`encuesta_preguntas`:** `id`, `encuesta_version_id`, `codigo` (snake_case, único por versión), `orden`, `tipo` (`escala_0_10` / `opcion_unica` / `si_no`), `texto`, `ayuda` nullable, `opciones` json nullable (obligatorio y no vacío solo en `opcion_unica`: lista de `{valor, etiqueta}`), timestamps.

**`encuesta_folios`:** `id`, `codigo` (único), `centro_id`, `periodo_impresion` (date, día 1 del mes), `estado` (`pendiente` / `grabado` / `anulado`), `periodo_grabacion` nullable (date, día 1 del mes), `motivo_anulacion` / `anulado_por_id` nullable. **Sin timestamps ni usuario de impresión o grabación**: la impresión se registra aparte (paso 4.2) y la grabación es un recuento (paso 4.3). El folio no guarda versión ni contexto.

**`encuesta_respuestas`:** `id` (uuid v4), `encuesta_version_id`, `centro_id`, `canal` (`autorrelleno` / `papel` / `entrevista`), `responde` (`persona_atendida` / `familiar_cuidador`), `prestacion_id` nullable, `actividad_id` nullable (check: no las dos a la vez), `periodo` (date, día 1 del mes). **Sin timestamps.** Sin ninguna FK a usuarios, personas, citas, folios ni eventos.

**`encuesta_respuesta_items`:** `id` (uuid v4), `encuesta_respuesta_id`, `encuesta_pregunta_id`, `codigo` (copia del código de la pregunta, para la exportación), `valor_escala` smallint nullable (0–10), `valor_opcion` string nullable, `nsnc` bool. Check: exactamente uno de `valor_escala`, `valor_opcion` o `nsnc = true`. Una fila por pregunta de la versión, también las no respondidas (`nsnc = true`). Sin timestamps.

**`encuesta_grabaciones_diarias`:** `fecha` (date), `centro_id`, `usuario_id`, `canal`, `total` (int). Clave primaria compuesta `(fecha, centro_id, usuario_id, canal)`. Se incrementa con upsert.

**`encuesta_impresiones`:** `id`, `centro_id`, `usuario_id`, `cantidad`, `prestacion_id` / `actividad_id` nullable, `created_at`. Registro de cada impresión (quién, cuántas, cuándo). No guarda los códigos de folio impresos.

### 2.2 Enums y modelos

Enums: `EstadoVersion`, `TipoPregunta`, `EstadoFolio`, `CanalEncuesta`, `QuienResponde`.

Modelos: `EncuestaVersion` (`preguntas()` ordenadas, scope `vigente()`), `EncuestaPregunta`, `EncuestaFolio`, `RespuestaEncuesta` (`$timestamps = false`, `HasUuids` con v4, sin `updating`/`deleting` permitidos: lanza excepción), `RespuestaEncuestaItem` (igual), `GrabacionDiaria`, `ImpresionEncuesta`.

Ni `RespuestaEncuesta` ni `RespuestaEncuestaItem` se registran en la auditoría ni en `versiones` (paso 0.2). Los demás modelos sí, salvo `EncuestaFolio`, que solo audita la anulación (paso 4.4) y **no** la transición a `grabado`: si el mecanismo general no permite auditar solo un evento, exclúyelo y registra la anulación a mano.

### 2.3 Código de folio

`FolioGenerator::nuevo(): string` — 8 caracteres en base32 Crockford (sin I, L, O, U), aleatorios con `random_bytes`, más un carácter de control (módulo 37). Se imprime en grupos (`XXXX-XXXX-X`). Al grabar se normaliza: mayúsculas, sin guiones ni espacios, `O→0`, `I/L→1`. Reintento si colisiona.

### 2.4 Seeder de la versión 1

Seeder idempotente que crea la versión 1, `publicada`, con las ocho preguntas de §3.2 del diseño (códigos, textos y tipos literales). `recomienda` es `opcion_unica` con opciones `si` / `no` / `no_lo_se` («Sí», «No», «No lo sé»).

---

## Paso 3 — Filament (adm_sistema)

`EncuestaVersionResource`:

- Listado con número, estado, nº de preguntas, fecha de publicación.
- Crear borrador en blanco o con la acción **Copiar como borrador** desde cualquier versión.
- Editor de preguntas (repeater ordenable) solo en `borrador`. Validaciones: código snake_case, único en la versión; `opciones` obligatorias en `opcion_unica`; al menos una pregunta para publicar.
- Aviso al publicar si algún código de la versión vigente desaparece o si un código existente cambia de tipo (la serie se rompe). Es un aviso, no un bloqueo.
- Acción **Publicar** (con confirmación): en una transacción, la vigente pasa a `retirada` y el borrador a `publicada`.
- Acción **Previsualizar hoja** (PDF de una página con folio de muestra `MUES-TRA0-0`).
- Las versiones `publicada` y `retirada` son de solo lectura y no se borran. Un borrador se puede borrar.
- **No hay recurso de respuestas.**

---

## Paso 4 — Servicios

En `Modules/Encuestas/app/Services`. Cada método comprueba la policy del actor y valida.

### 4.1 `VersionService`

- `crearBorrador(?EncuestaVersion $origen, User)`, `publicar(EncuestaVersion, User)`, `borrarBorrador(...)`, `cambiosRespectoVigente(EncuestaVersion): array` (códigos desaparecidos y cambios de tipo, para el aviso).

### 4.2 `ImpresionService`

- `imprimir(Centro, int $cantidad, ?Prestacion, ?Actividad, User): Pdf` — centro activo del usuario con la opción activa; `cantidad` entre 1 y 50; prestación del catálogo efectivo del centro o actividad vigente del centro (no las dos). En una transacción: genera `cantidad` folios `pendiente` con `periodo_impresion` = mes actual y crea el registro `ImpresionEncuesta`. Devuelve un PDF con una hoja por folio, con la versión vigente.
- Hoja: cabecera con el nombre del centro y, si lo hay, de la prestación o actividad; instrucciones breves («Marque una casilla por pregunta. Si no sabe o no quiere contestar, marque NS/NC. No escriba su nombre.»); cada pregunta con sus casillas (0 a 10 en fila; opciones; NS/NC); casilla «Responde: la persona atendida / un familiar o persona cuidadora»; folio en el pie. Sin QR ni enlaces. Diseño legible en blanco y negro, letra de 12 pt como mínimo.

### 4.3 `GrabacionService`

- `grabar(Centro, DatosGrabacion, User): void`, donde `DatosGrabacion` lleva `canal` (`papel` o `entrevista`; `autorrelleno` se rechaza en la v1), `folio` (obligatorio en papel, prohibido en entrevista), `responde`, `prestacion_id` / `actividad_id` opcionales y las respuestas por código de pregunta.
- Validaciones: centro activo del usuario con la opción activa; versión vigente; contexto del catálogo del centro (no los dos); cada valor coherente con el tipo de pregunta (0–10, una de las opciones, sí/no) o NS/NC; las preguntas sin valor se guardan como NS/NC (RN-10); en papel, el folio existe, es del mismo centro y está `pendiente`.
- En una transacción, con bloqueo de fila sobre el folio (`lockForUpdate`): crea la respuesta (`periodo` = mes actual) y sus ítems, marca el folio `grabado` con `periodo_grabacion`, e incrementa `encuesta_grabaciones_diarias` (fecha de hoy, centro, usuario, canal).
- **No devuelve** el id de la respuesta ni lo expone en eventos, logs, sesión ni respuestas HTTP.
- La grabación usa la versión vigente al grabar, no la de la impresión. Si la vigente ha cambiado desde que se imprimió la hoja y algún código de la hoja no existe, la pregunta se graba como NS/NC; si hay códigos nuevos, también NS/NC. (Caso raro: publicar versiones nuevas es excepcional.)

### 4.4 `FolioService`

- `anular(EncuestaFolio, string $motivo, User)` — supervisor del centro del folio o adm_sistema; solo `pendiente`; motivo obligatorio; se registra quién y por qué.

### 4.5 `GestionRecogidaService`

- `resumenMensual(Centro, CarbonImmutable $desde, CarbonImmutable $hasta): Collection` — por mes: folios impresos (por `periodo_impresion`), grabados (por `periodo_grabacion`), pendientes y anulados; encuestas grabadas por canal (de `encuesta_grabaciones_diarias`).
- `porProfesional(Centro, mes): Collection` — hojas impresas (de `encuesta_impresiones`) y encuestas grabadas por canal (de `encuesta_grabaciones_diarias`), por profesional.
- Ninguno lee `encuesta_respuestas` ni sus ítems.

---

## Paso 5 — Permisos

Policies `EncuestaVersionPolicy`, `EncuestaFolioPolicy` y `GestionRecogidaPolicy` (o abilities en el ServiceProvider), siguiendo §8 del diseño:

- **Versiones y opción del tipo de centro:** solo adm_sistema.
- **Imprimir y grabar:** usuarios adscritos al centro activo con `intervencion`, `consulta_basica` o supervisión del centro, con la opción activa en el tipo de ese centro. Los usuarios de UO superior no imprimen ni graban (no atienden ciudadanos).
- **Anular folios:** supervisión del centro del folio y adm_sistema.
- **Gestión de la recogida:** supervisión del centro (su centro), supervisión de UO superior (centros descendientes, lectura) y adm_sistema.

Comprueba los permisos también en las acciones Livewire.

---

## Paso 6 — Interfaz

Livewire en `Modules/Encuestas`, con el design system. Entrada de menú *Encuestas de satisfacción* solo con la opción activa en el centro activo (o para supervisión de UO superior con algún centro descendiente que la tenga, que solo ve la gestión).

### 6.1 Imprimir

Formulario: número de hojas (1–50, por defecto 10), prestación o actividad opcional (selector con el catálogo del centro). Botón **Imprimir** → descarga del PDF.

### 6.2 Grabar

1. Elegir canal: **Hoja en papel** o **Entrevista**.
2. Papel: campo de folio (normalizado al escribir, validado al salir del campo). Entrevista: recuadro con el recordatorio de §2.3 del diseño.
3. Quién responde y contexto opcional.
4. Preguntas de la versión vigente, en orden: escala con 11 botones (0–10) y NS/NC; opción única y sí/no con botones. Todo operable con teclado (pensado para grabar hojas en serie).
5. **Resumen** con todas las respuestas (las vacías, como NS/NC) y botones **Corregir** y **Confirmar y guardar** (RN-12).
6. Tras guardar: mensaje «Encuesta guardada» sin ningún identificador y formulario limpio con el mismo canal, listo para la siguiente.

El estado del componente no se guarda en sesión ni en caché más allá de la petición en curso.

### 6.3 Gestión de la recogida

Para la supervisión: tabla mensual (últimos 12 meses) y detalle por profesional del mes elegido (paso 4.5); listado de folios pendientes con antigüedad (mes de impresión) y acción **Anular** con motivo. Las UO superiores, con selector de centro descendiente y en lectura.

`npm run build` y `ui:auditar` en verde.

---

## Paso 7 — Exportación analítica

Con el patrón verificado en el paso 0.6:

1. **`encuestas_respuestas`** (una fila por respuesta) y **`encuestas_respuesta_items`** (una fila por ítem, con `codigo`), con los campos de §5.1 del diseño. Orden de las filas: por `centro_id`, `periodo` y `id`; nunca por orden de inserción.
2. **Umbral:** si en un `(centro_id, periodo)` hay menos de N respuestas con la misma `prestacion_id` (o `actividad_id`), en esas filas el contexto se exporta nulo. N en configuración (`encuestas.umbral_minimo`, default 5).
3. **`encuestas_folios_mensual`:** por centro y mes, impresos, grabados, pendientes y anulados. Agregado: no se exportan los códigos.
4. **`encuestas_versiones`** y **`encuestas_preguntas`**.
5. No se exportan `encuesta_grabaciones_diarias` ni `encuesta_impresiones` (son de gestión y llevan usuario).

Si la exportación actual solo admite agregados, **pregunta** antes de continuar.

---

## Paso 8 — Datos de prueba

En staging, mundo demo «Prueba CIAM», datos etiquetados `TEST_CIAM`, sin borrar nada existente: activar la opción en el tipo `ciam` **solo en staging** (seeder de demo, no migración); 20 folios impresos en el CIAM Puente de Vallecas en noviembre y 10 en diciembre; 25 respuestas repartidas entre noviembre y diciembre (papel y entrevista, varias con una actividad del CIAM con 6 o más respuestas y otra con 2, para ver el umbral en la exportación); 2 folios anulados. Los recuentos de `encuesta_grabaciones_diarias` deben cuadrar con las respuestas. Seeder idempotente.

---

## Cierre

1. Suites de Centro, Analítica y Encuestas; después la suite completa. Sin fallos nuevos.
2. Documentación:
   - `docs/modulo-tipo-centro.md` §2.1, §4 y §10: opción *usa las encuestas de satisfacción de VIDA*, solo tipo.
   - Documentación de la exportación analítica: las tablas nuevas y la regla del umbral.
   - `docs/modulo-encuestas-satisfaccion.md`: línea de estado «Implementado» con fecha y desviaciones, si las hay.
3. CHANGELOG, BACKLOG (entrada de prueba en staging con el CIAM; «Canal de autorrelleno (portal)», «Comunicación clara: versión en lectura fácil» y «Revisión del cuestionario tras el despliegue» como pendientes), SESSION, `CLAUDE.md` §6. Push y despliegue en verde.

## Criterios de finalización

1. TF-ENC-01 a 32 en verde, con los negativos comprobados.
2. Ninguna tabla, log, auditoría ni exportación enlaza una respuesta con un usuario, una persona, un folio o una marca de tiempo exacta (TF-ENC-24 a 28).
3. Documentación al día y despliegue en verde.
