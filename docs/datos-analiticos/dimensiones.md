# Dimensiones organizativas, territoriales, personales y de catálogo

Contrato 1.0, ver [convenciones](README.md) y [especificación](../exportacion-analitica.md). Fuentes: [Centros](../modulo-centros.md), [usuarios y permisos](../modulo-usuarios-permisos.md), [Ciudadanía](../modulo-ciudadania.md), [decisiones técnicas](../decisiones-tecnicas.md) §19; modelos Centro, UnidadOrganizativa, CatalogoSistema, Profesional, Ciudadano, TipoFicha. Dimensiones de referencia necesarias para los hechos autorizados; no volcado completo del padrón ni personal.

## centros

Grano: centro y versión. PK centro_version_id; centro_id estable. Un centro retirado puede seguir figurando para hechos históricos. Actualización: versiones autorizadas necesarias para interpretar datos retenidos; reconstruir solo con evidencia.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| centro_version_id, centro_id | ID | R | O | Versión y centro estable |
| nombre | S | R | O | Denominación controlada |
| tipo_centro_codigo, tipo_gestion | C | O | O | Catálogos de centro/gestión |
| uo_id, uo_version_id | ID | O | O | UO responsable y versión contemporánea, no adscripción actual por defecto |
| territorio_id | ID | O | O | Territorio del centro; no residencia personal |
| centro_antecesor_id | ID | O | O | Antecesor explícito |
| vigente_desde, vigente_hasta | D | O | O | Vigencia efectiva conocida, hasta exclusivo |
| historial_fiable, activo | B | R | O | Si vigencia histórica está acreditada; estado al corte/versión |

No dirección, teléfono, protocolo, notas ni coordenadas. Tipo de centro es distinto de UO. Centro Versionable; no equiparar timestamp de una versión con efecto jurídico/funcional.

## unidades_organizativas

Grano: UO y versión. PK uo_version_id. Actualización análoga a centros. Incluir ancestros necesarios autorizados; no exponer ramas fuera del ámbito.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| uo_version_id, uo_id | ID | R | O | Versión, identidad estable |
| nombre | S | R | O | Denominación |
| tipo | C | R | O | Tipo organizativo |
| uo_superior_id, uo_superior_version_id | ID | O | O | Padre y su versión, nulo en raíz o desconocido |
| vigente_desde, vigente_hasta | D | O | O | Vigencia conocida [desde,hasta) |
| historial_fiable, activa | B | R | O | Evidencia histórica, estado |

La UO carece de Versionable en el estado base; E1 completa carencia imprescindible. No construir un árbol histórico a partir del actual. Validar aciclicidad y ausencia de intervalos incompatibles.

## territorios

Grano: unidad territorial/versión disponible; PK territorio_id (versión del código si su significado cambia). No forzar distritos/barrios a instalaciones que no los tengan. Actualizar con catálogos territoriales y versiones necesarias, no a partir de dirección textual.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| territorio_id | ID | R | O | ID territorial del catálogo |
| codigo, tipo | C | R | O | Código real (sección/barrio/distrito/municipio u otro nivel oficial) y clase |
| nombre | S | O | O | Etiqueta oficial/controlada |
| territorio_superior_id | ID | O | O | Jerarquía acreditada |
| vigente_desde, vigente_hasta | D | O | O | Según fuente territorial |

No códigos proxy. Un territorio conocido en catálogo puede estar prohibido para una persona. Resolución geográfica depende del perfil y de combinaciones.

## catalogos

Grano: grupo, entrada y versión; PK catalogo_id. Fuentes: CatalogoSistema y catálogos funcionales (tipo_centro, tipo_cita, tipos de actividad y plan, prestaciones, perfiles profesionales, enums, comunitaria, selección de ficha). Códigos existentes o identificador estable asignado; no derivar de etiqueta que pueda cambiar. Actualizar versiones requeridas, incluyendo entradas retiradas; validación histórica no exige vigencia actual.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| catalogo_id | ID | R | O | Entrada y versión |
| grupo, codigo | C | R | O | Espacio de nombres y código estable |
| etiqueta | S | R | O | Etiqueta controlada |
| familia_codigo, categoria_codigo, codigo_superior | C | O | O/E | Agrupaciones reales aprobadas cuando existan |
| vigente_desde, vigente_hasta | D | O | O | Vigencia conocida (normalizar fin inclusivo de CatalogoSistema) |
| activo | B | R | O | Estado de entrada |

No exportar JSON de atributos, condiciones, proveedores, protocolos o textos de configuración. No unificar familias de prestaciones inexistentes ni revelar etiquetas que el perfil haya generalizado en hechos.

## personas

Grano: persona referenciada, al corte; PK persona_id. Solo población vinculada a hechos/fichas autorizados del ámbito, no todos los ciudadanos ni todas sus adscripciones. Si se retienen otros periodos, reconciliar persona_id y retirar huérfanos que no requiera ningún hecho autorizado. Esta dimensión describe la información vigente conocida al corte, **no** el perfil histórico en cada actuación; los datos históricos se obtienen de fichas de persona cuando existe evidencia. No usarla como padrón.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| persona_id | ID | R | P | Seudónimo del ciudadano |
| sexo_codigo | C | O | Q | Sexo registrado, precisión autorizada |
| tramo_edad_codigo | C | O | Q | Tramo, calculado a fecha de corte con fecha nacimiento conocida; no fecha real |
| territorio_residencia_id | ID | O | Q | Territorio real vigente generalizado |
| T(referencia_perfil) | temporal | O | Q | Referencia conocida de atributos de la dimensión; si no se acredita, corte en manifiesto no equivale a vigencia desde |

Prohibidos nombre, alias operacional, documentos, domicilio, coordenadas, hashes, marcas de protección, primera demanda libre, estado de identificación y pertenencia a colectivo. Ningún nulo especial delata protección. Si el perfil permite atributos demográficos al hecho histórico, solo cuando se disponga de fecha o versión fiable y contrato lo contemple; no añadirlos automáticamente.

## profesionales

Grano: profesional y versión de perfil; PK profesional_version_id; profesional_id seudónimo estable. Origen Profesional, User.profesional_id y versiones. No usar User.id como identidad profesional si existe correspondencia canónica. Actualizar versiones necesarias, conservar hechos de personas que cambien de centro o de perfil. No atribuir una actuación al centro vigente del profesional.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| profesional_version_id, profesional_id | ID | R | P | Referencia de versión y profesional |
| perfil_codigo, cargo_codigo, titulacion_codigo | C | O | Q | Valores controlados de categoría, cargo, titulación; generalizar si singular |
| uo_id, uo_version_id | ID | O | Q | UO de perfil cuando exista evidencia |
| T(vigente_desde), T(vigente_hasta) | temporal | O | Q | Vigencia real conocida, fin exclusivo |
| historial_fiable | B | R | O | Evidencia de versión, no protección personal |

No nombre, DNI, contacto, sexo, cuenta, relación laboral ni lista completa de adscripciones. Si la categoría profesional es un texto sin código controlado, no exportar como código sin mapping estable aprobado. Si el perfil solo permite categoría, proyectarla sin ID de profesional; en hechos usar categoría autorizada como variante sin clave de profesional. Esta variante respeta D4.

## tipos_ficha y campos_ficha

PK tipo_ficha_version_id y campo_version_id respectivamente; grano = tipo y versión de esquema / campo estable y versión de ese esquema. Fuentes TipoFicha y schema_snapshot de Ficha. Actualizar esquemas de fichas autorizadas y no redefinir los retirados.

| Conjunto | Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|---|
| tipos_ficha | tipo_ficha_id, tipo_ficha_version_id | ID | R | O | Tipo y versión identificable por snapshot |
| tipos_ficha | codigo, uso | C | R | O | Solo uso persona en 1.0 |
| tipos_ficha | denominacion | S | R | O | Tipo controlado |
| campos_ficha | campo_version_id, tipo_ficha_version_id | ID | R | O | Clave y relación a tipos_ficha |
| campos_ficha | campo_codigo | C | R | O | ID estable de campo dentro del tipo |
| campos_ficha | etiqueta | S | R | O/E | Campo autorizado, nunca etiqueta que revele valor/situación individual |
| campos_ficha | tipo_logico | C | R | O | Tipo lógico de campo |
| campos_ficha | grupo_catalogo, unidad_medida | C | O | O | Catálogo y unidad cuando aplicable |
| campos_ficha | multiple, retirado | B | R | O | Selección múltiple; retirado en definición vigente |

No exportar schema_snapshot crudo, expresiones arbitrarias ni configuraciones ajenas. Solo definiciones de campos autorizados por perfil, incluso al representar esquemas antiguos; no mostrar ramas sensibles ocultas. Si opción local carece de código estable, resolver en origen o dejar fuera hasta decisión, no usar etiqueta como código ni inventar equivalencias.

## Aceptación

- Cambio de UO de centro y cambio de perfil profesional: versiones correctas de hechos anteriores y posteriores, sin reatribución por adscripción actual.
- Dimensión histórica incompleta: marcar limitación, referencia versionada nula si no hay evidencia.
- Mismo código en dos grupos no colisiona; código territorial con cero conserva cero; valor retirado sigue interpretable.
- Persona no presente en hechos autorizados no sale; una reexportación parcial no elimina dimensiones que siguen siendo necesarias para registros conservados.
- Perfil de menor precisión: no revelar por dimensión lo que quedó suprimido en el hecho. No filtrar etiquetas de catálogo sensibles no autorizadas ni indicadores de protección.
