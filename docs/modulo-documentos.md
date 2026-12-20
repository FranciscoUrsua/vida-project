# Módulo Documentos

**Módulo:** `Documentos`
**Namespace:** `Modules\Documentos\Models`
**Directorio:** `vida/Modules/Documentos/`
**Estado:** Implementado (revisado el 2026-11-16, fase 5). Backend de estilos, plantillas e informes; custodia v2 con la tarjeta «Documentos» de la ficha; **interfaz operativa de informes** (historial, asistente y firma por subida del PDF firmado, con AutoFirma integrada preparada e inactiva) y **PISO firmado** (sección 4); **variables auxiliares** (2.6). Pendientes: validación criptográfica completa de la firma, número de colegiado y activar AutoFirma (BACKLOG). La custodia v2 (`docs/instrucciones-cli/documentos-custodia-implementacion.md`) sustituye a la custodia v1.

> **Revisión 2026-09-25.** Versiones anteriores de este documento daban por implementados las variables auxiliares (TF-DOC-22 a 25), `ParametroInformeResource`, `ConfiguracionTipografiaResource` y los componentes Livewire de la sección 4. No existen en el código ni en el historial de git. Se marcan abajo como ⏳ pendientes.

---

## 1. Introducción funcional

El módulo Documentos cubre dos necesidades diferenciadas que comparten infraestructura pero tienen ciclos de vida y reglas de negocio distintos.

**Custodia de documentos externos:** los profesionales incorporan al expediente documentos generados fuera de VIDA 360 — informes médicos, certificados, documentación de identidad, resoluciones de otras administraciones, etc. Cada documento se clasifica con un tipo documental, se guarda cifrado y se vincula a una o varias personas (un certificado de convivencia se sube una vez y se vincula a cada miembro de la unidad), y según el tipo también a planes de intervención o valoraciones.

Los documentos custodiados están disponibles para cualquier profesional con acceso al expediente y `documento.ver_carpeta`, **con una excepción: `consulta_basica` y `tramitacion`**, que solo ven los documentos que han subido ellos y solo durante el día natural de la subida (fase 4, 15 nov 2026; `docs/roles-consulta-basica-tramitacion.md` §3.3). Tramitación abre además los documentos de las personas cuyas solicitudes tramita (decisión del desarrollador del 15 nov 2026; RN-10 de `docs/modulo-solicitudes-expedientes.md`).

**Generación y firma de informes profesionales:** los profesionales del sistema (trabajadores sociales, psicólogos, abogados u otros perfiles colegiados) generan informes a partir de plantillas configurables. El informe nace como borrador, se completa con datos estructurados extraídos de la Historia Social y contenido libre redactado por el profesional, y finalmente se firma con el Certificado de Empleado Público del autor mediante AutoFirma. Una vez firmado, el informe queda inmutable y puede publicarse en la carpeta ciudadana.

El aspecto formal de los informes (logotipos, cabeceras, pies de página) se gestiona mediante **estilos de informe** vinculados a la jerarquía de Unidades Organizativas. Un supervisor define el estilo de su UO; las UOs descendientes heredan ese estilo campo a campo y pueden sobreescribir campos concretos sin afectar al resto. La tipografía es transversal a toda la organización y la configura el administrador del sistema. Las plantillas de informe (estructura de secciones y contenido) son independientes del estilo y también tienen alcance jerárquico: una plantilla creada en una UO está disponible para todos los profesionales de esa UO y sus descendientes.

El Plan de Intervención (PISO) es un caso especial: requiere firma del profesional **y** conformidad del ciudadano. En v1.0 esta doble firma se resuelve mediante impresión, firma manuscrita de ambas partes y custodia del documento escaneado. Las opciones de firma electrónica del ciudadano (Cl@ve Firma, firma biométrica en tablet) quedan documentadas como evolución futura.

### Principios de diseño

- **Almacenamiento desacoplado.** Los ficheros nunca se sirven desde rutas públicas. Todo acceso pasa por un controlador que verifica permisos y genera URLs firmadas temporales. El disco de almacenamiento es configurable por entorno (local en desarrollo, S3-compatible o SFTP en producción) sin cambios de código.
- **Integridad verificable.** Todo documento custodiado incluye un hash SHA-256 calculado en el momento de la subida. Cualquier alteración posterior del fichero es detectable.
- **Inmutabilidad de lo firmado.** Un informe en estado `firmado` no puede editarse ni eliminarse.

---

## 2. Entidades

### 2.1 Custodia v2 — tipos documentales, documentos, versiones y vínculos

> Implementados el 2026-09-25 los pasos 1 a 5 de `docs/instrucciones-cli/documentos-custodia-implementacion.md` (fuente de verdad del diseño): fases 2a y 2b, y el ciclo de vida de la 2c. Implementados también el paso 6 (acceso y auditoría) y el 7 (UI operativa: tarjeta «Documentos» de la ficha).

| Tabla | Modelo | Contenido |
|---|---|---|
| `tipos_documentales` | `TipoDocumental` | Configuración por tipo (familia, origen ENI, caducidad, política de versiones, conservación, límites, metadatos exigidos, entidades vinculables). Filament: `TipoDocumentalResource` (solo `adm_sistema`). Código, familia y origen son inmutables si hay documentos; un tipo con documentos no se borra, se desactiva |
| `documentos` | `Documento` | Documento lógico: `uuid`, tipo, título, fechas de emisión y validez, órgano emisor, estado, metadatos. «Caducado» se calcula (`caducados()`, `estaCaducado()`) |
| `documento_versiones` | `DocumentoVersion` | Un PDF cifrado por versión: `clave_almacenamiento` (UUID opaco), hash y tamaño del PDF en claro, páginas, `nombre_original` cifrado (cast `encrypted`), canal, clave de datos cifrada e id de clave maestra. Una sola vigente por documento (índice parcial) |
| `documento_vinculos` | `DocumentoVinculo` | Vínculos n:M (morph) a `Ciudadano` y, según el tipo, `PlanDeIntervencion` o `Valoracion`. Nunca a `UnidadConvivencia`. Baja lógica. Un solo vínculo activo por entidad (índice parcial) |
| `documento_retenciones` | `DocumentoRetencion` | Retenciones del documento o de una versión (`intervencion_cerrada`, `manual`). `RetencionService::retener()`; la crea el cierre de la Historia Social (`intervencion_cerrada`, abajo) |
| `actas_eliminacion` | `ActaEliminacion` | Constancia inmutable de lo destruido (solo metadatos; todos los ciudadanos que estuvieron vinculados, también los dados de baja) |
| `propuestas_eliminacion` | `PropuestaEliminacion` | Propuestas de destrucción por plazo vencido: estado (`pendiente`, `aprobada`, `rechazada`), ids de versiones propuestas y de las excluidas al aprobar, quién y cuándo la resolvió, acta. No se borran |

Las tablas `informes.documento_id`, `piso_firmados.documento_id` y `firmas_plan.documento_firmado_id` apuntan al documento lógico.

**Retención por cierre de la Historia Social (B19, 3 dic 2026, DS-2026-12-03-05 y 13).** Al cerrar, `RetencionService::retenerPorCierreDeHistoria()` crea una retención `intervencion_cerrada` (retenedor: la historia) para cada documento no destruido con un vínculo activo con la persona de la historia o con sus planes y valoraciones. Dura, desde el cierre, los `conservacion_anyos` de su tipo documental, o es indefinida si el tipo no tiene plazo. Al reabrir, `levantarPorReaperturaDeHistoria()` pone `hasta` en ese momento; la retención no se borra. Las historias que ya estaban cerradas antes del 3 dic 2026 no tienen retención. Un documento retenido no lo propone `documentos:proponer-destruccion`. Quién cierra y reabre: `modulo-intervencion.md` §1.1.4.

**Documentos propios del día y retirada lógica** (fase 4, 15 nov 2026; `docs/roles-consulta-basica-tramitacion.md` §3.3):
- **Retirada lógica:** estado `retirado` en `EstadoDocumento` y columnas `retirado_en`, `retirado_por_id` y `motivo_retirada` en `documentos` (migración `2026_11_15_130002`). Se eligió un estado, y no solo columnas, porque «no se lista ni se sirve» ya se decide por el estado (como `destruido`): el scope `Documento::disponibles()` y `estaDisponible()` excluyen los dos. Un retirado conserva sus versiones y sigue sujeto a las retenciones y a la destrucción por plazo. Solo se retira un documento vigente, con motivo (`CicloVidaDocumentoService::retirar()`).
- **Cambio de datos:** `CicloVidaDocumentoService::actualizarDatos()` cambia tipo, descripción, emisión, metadatos y personas vinculadas con las mismas validaciones que el alta; si cambia el tipo, la validez se recalcula desde la fecha de alta. Los vínculos con otras entidades (solicitudes) no se tocan.
- ~~**Vínculo con una solicitud administrativa**~~ Hecho el 15 nov 2026 (fase 3 bis): un documento de la persona se vincula también a su solicitud de prestación (`DocumentoVinculo` polimórfico; `TipoDocumental::permiteVincularA()` acepta la solicitud para los tipos que admite la persona).

**Custodia v1 (sustituida).** La tabla anterior (`documentable` morph, `tipo_documento_id` a `catalogos_sistema`, fichero en claro) se eliminó sin migrar datos porque no había ninguna fila. El grupo `documento.tipo` de `catalogos_sistema` se conserva hasta decidir su retirada.

### 2.2 EstiloInforme

**Tabla:** `estilos_informe`
**Descripción:** Define el aspecto formal de los informes generados desde una UO. Los campos son independientes entre sí: cada UO hija puede sobreescribir campos concretos sin afectar a los demás.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | bigint PK | |
| `unidad_organizativa_id` | bigint FK unique | UO propietaria de este estilo |
| `logo_cabecera` | varchar(500) nullable | **Sin uso desde 2026-09-24** (ver más abajo) |
| `nombre_unidad_cabecera` | varchar(200) nullable | Nombre de la unidad a mostrar en cabecera |
| `direccion_cabecera` | varchar(300) nullable | Dirección postal |
| `telefono_cabecera` | varchar(50) nullable | Teléfono de contacto |
| `html_pie` | text nullable | HTML de pie de página. Admite el marcador `{{ numero_pagina }}` (`EstiloInforme::MARCADOR_NUMERO_PAGINA`), insertable desde un botón en el formulario, que `ServicioGeneracionPDF` sustituye por el número de página real de cada página del PDF (vía `Canvas::page_text()` de dompdf). |
| `creado_por` | bigint FK | Ref. `users` |
| `created_at` / `updated_at` | timestamp | |

**Resolución jerárquica:** `ResolverEstiloInforme` recorre la cadena de ancestros de la UO del autor (vía `laravel-adjacency-list`) hasta encontrar valor para cada campo. Resultado cacheado por UO con TTL configurable.

**Logotipo (decisión 2026-09-24, ver `docs/decisiones-tecnicas.md` Sección 12):** de momento se asume un único logotipo por organización, no uno por UO. `logo_cabecera` ya no se expone en el formulario de `EstiloInformeResource` ni determina el logo del PDF: `ServicioGeneracionPDF` usa siempre `Modules\Organizacion\Models\Configuracion::logoPathAbsoluto()`, que lee el logotipo de identidad visual subido en Sistema → Configuración → «Identidad visual» (el mismo que se muestra en el sidebar operativo). La columna y la resolución jerárquica de `logo_cabecera` se mantienen en el código por si se necesita revertir a un logo por UO.

### 2.3 PlantillaInforme

**Tabla:** `plantillas_informe`
**Descripción:** Plantilla configurable para la generación de informes profesionales. Define la estructura del informe mediante secciones. El aspecto formal lo aporta `EstiloInforme` en el momento de la generación.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | bigint PK | |
| `unidad_organizativa_id` | bigint FK | UO desde la que es visible hacia abajo |
| `nombre` | varchar(200) | Nombre de la plantilla |
| `descripcion` | text nullable | Descripción para el profesional en el selector |
| `tipo_informe` | enum | `informe_social` / `informe_psicologico` / `informe_juridico` / `otro` |
| `secciones` | jsonb | Array ordenado de secciones (cast: `array`) |
| `activa` | boolean | Solo las activas aparecen en el selector operativo |
| `creada_por` | bigint FK | Ref. `users` |
| `created_at` / `updated_at` | timestamp | |

**Estructura del campo `secciones`:**

```json
[
  {
    "id": "datos_ciudadano",
    "titulo": "Datos del ciudadano",
    "tipo": "automatico",
    "fuente": "ciudadano.datos_basicos",
    "editable": false
  },
  {
    "id": "situacion_actual",
    "titulo": "Situación actual",
    "tipo": "texto_libre",
    "instrucciones": "Describa la situación actual de la persona...",
    "contenido_plantilla": "<p>En relación a {{ nombre_ciudadano }}...</p>",
    "obligatorio": true
  }
]
```

Los tipos de sección son `automatico` (datos pre-cargados desde la Historia Social, no editables por el profesional) y `texto_libre` (campo redactable con soporte de merge tags).

El campo `contenido_plantilla` de las secciones de tipo `texto_libre` almacena HTML con nodos de merge tag de TipTap. Se sustituyen en `ResolverFuentesInforme::resolverMergeTags()` al generar el informe.

**Fuentes disponibles para secciones automáticas:**

| Clave | Descripción |
|---|---|
| `ciudadano.datos_basicos` | Nombre, NIF, fecha de nacimiento, dirección |
| `ciudadano.datos_contacto` | Teléfono, email |
| `ciudadano.unidad_convivencia` | Miembros de la unidad de convivencia |
| `historia_social.resumen` | Resumen y motivo de apertura |
| `historia_social.prestaciones_activas` | Prestaciones activas del plan vigente |
| `historia_social.prestaciones_historico` | Historial completo de prestaciones |
| `historia_social.plan_activo` | Objetivos del plan de intervención activo |
| `escalas.barthel_ultimo` | Último pase Barthel (score e interpretación) |
| `escalas.pfeiffer_ultimo` | Último pase Pfeiffer SPMSQ |
| `escalas.lawton_ultimo` | Último pase Lawton-Brody |
| `escalas.historico_barthel` | Histórico de pases Barthel |
| `profesional.datos` | Nombre, cargo, número de colegiado, centro |

**Scopes:** `scopeVisiblesParaUo($uoId)` — plantillas activas cuya UO es la indicada o cualquiera de sus ancestros.

### 2.4 Informe

**Tabla:** `informes`
**Descripción:** Instancia concreta de un informe profesional. Nace como borrador y culmina con la firma del autor.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | bigint PK | |
| `plantilla_id` | bigint FK | Ref. `plantillas_informe` |
| `historia_social_id` | bigint FK nullable | |
| `ciudadano_id` | bigint FK | |
| `autor_id` | bigint FK | Ref. `users` |
| `estado` | enum | `borrador` / `firmado` / `anulado` |
| `contenido` | jsonb | Mapa `seccion_id → texto` con el contenido del informe |
| `documento_id` | bigint FK nullable | PDF firmado; null hasta firma |
| `firmado_en` | timestamp nullable | |
| `metodo_firma` | enum nullable | `pdf_firmado_externamente` (subida del PDF firmado fuera de VIDA, el activo) o `autofirma_certificado_empleado_publico` (AutoFirma integrada, inactiva por configuración) |
| `firmante_certificado` | text nullable | Titular (nombre común) del certificado de la firma, según `pdfsig` (fase 5, F5-2); desde B18 su DNI o NIE tiene que ser el del autor (ver «Titular del certificado» tras «Transiciones») |
| `numero_colegiado_firmante` | varchar nullable | Sin rellenar: la extracción del número de colegiado está pendiente (BACKLOG) |
| `motivo_anulacion` | text nullable | Obligatorio si estado = `anulado` |
| `anulado_en` | timestamp nullable | |
| `created_at` / `updated_at` | timestamp | |
| `deleted_at` | timestamp nullable | Baja lógica de un borrador eliminado por su autor (fase 5) |

**Identificador:** `Informe::identificador()` = `INF-` + id con 6 dígitos. Se imprime en el pie de cada página del PDF («Ref. INF-000123») y el validador de firma lo busca en el PDF subido.

**Transiciones:** `borrador → firmado` (PDF firmado que supera `ValidadorFirmaPdf`, solo el autor) · `firmado → anulado` (solo el autor, con motivo). Un informe anulado no puede reabrirse. Un borrador puede eliminarlo su autor (baja lógica); un firmado o anulado, no.

**Titular del certificado (B18, 3 dic 2026).** `ValidadorFirmaPdf` lee el DNI o NIE del titular del `serialNumber` del sujeto (`IDCES-12345678Z` en los certificados de la FNMT) o, si no está, del final del nombre común (`APELLIDOS NOMBRE - 12345678Z`), y lo compara en forma canónica (L4) con `profesionales.dni` del autor. Si no coinciden: «El certificado con el que se ha firmado no es el del autor del informe.» Si el certificado no trae DNI, se rechaza (`titular_sin_dni`). Si el autor no tiene DNI en su ficha, se para antes de abrir el PDF y le pide completarlo (`autor_sin_dni`, DS-2026-12-03-04). El PISO firmado (2.5) es un escaneo con firma manuscrita y no se comprueba (DS-2026-12-03-13).

### 2.5 PisoFirmado

**Tabla:** `piso_firmados`
**Descripción:** Custodia del PISO con doble firma manuscrita escaneada. Un `PlanDeIntervencion` puede tener como máximo un `PisoFirmado` activo (índice único parcial sobre `sustituido_en IS NULL`, desde la fase 5). Subir uno nuevo no borra el anterior: el registro queda con `sustituido_en` y el escaneo nuevo es una **versión nueva del mismo documento** (tipo documental `piso_firmado`, vinculado a la persona y al plan). Solo escribe `PisoFirmadoService`.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | bigint PK | |
| `plan_de_intervencion_id` | bigint FK | Ref. `planes_intervencion` (FK desde la fase 5) |
| `documento_id` | bigint FK | PDF escaneado (sin borrado en cascada desde la fase 5) |
| `subido_por` | bigint FK | Ref. `users` |
| `metodo_conformidad_ciudadano` | enum | `manuscrita_escaneada` |
| `observaciones` | text nullable | |
| `sustituido_en` | timestamp nullable | Cuándo lo sustituyó otro; null = activo |
| `created_at` / `updated_at` | timestamp | |

### 2.6 ParametroInforme — ✅ implementado (fase 5, paso 6)

> Implementado el 2026-11-16 según `docs/instrucciones-cli/documentos-variables-auxiliares.md`: tabla, modelo (`comoMapa()`, `comoEtiquetas()`, caché invalidada al guardar o borrar), `ParametroInformeSeeder` (desde `DocumentosSeeder`) y `ParametroInformeResource`.

**Tabla:** `parametros_informe`
**Descripción:** Par clave/valor configurable por el administrador. Permite crear variables auxiliares en plantillas de informe sin modificar código. Los valores se cachean con TTL de 1 hora; la caché se invalida automáticamente al guardar o borrar un parámetro.

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | bigint PK | |
| `clave` | varchar(100) unique | Nombre del merge tag: `ciudad`, `web_municipal`, etc. Solo minúsculas, números y guiones bajos. |
| `etiqueta` | varchar(200) | Texto legible que aparece en el autocompletado del editor |
| `valor` | text | Valor que se sustituye al generar el informe |
| `descripcion` | text nullable | Para qué se usa; solo visible en backoffice |
| `created_at` / `updated_at` | timestamp | |

Los parámetros son **globales** (un único valor por instalación). La variante por UO está documentada en BACKLOG como evolución futura.

**Seeder de parámetros de ejemplo:** `ciudad`, `nombre_sistema`, `web_municipal`, `telefono_atencion`.

---

## 3. Servicios

### Custodia v2 (fases 2a y 2b)

- **`IngestaDocumentoService::ingerir()`** — tubería de entrada, único camino al almacén. Pasos: directorio de trabajo propio en la zona temporal (`storage/app/tmp/ingesta/{uuid}`, se borra entero al terminar), detección por contenido (`DetectorFormato`), antivirus (`EscanerAntivirus`), conversión a PDF (`ConversorPdf`), rechazo de PDF con contraseña, saneado a PDF/A-2b y verificación de que no queda contenido activo (`SaneadorPdf`), límite de páginas, límite de bytes con un intento de recompresión, hash del PDF normalizado, cifrado, almacenamiento y registro en una transacción. Si algo falla lanza `IngestaRechazadaException` (código de motivo + mensaje en castellano llano) y no queda nada ni en BBDD, ni en disco, ni en el temporal.
  - **Formatos admitidos:** PDF, JPEG, PNG, HEIC, ODT y DOCX. Los zip se abren para distinguir ODT/DOCX de cualquier otro contenedor; un paquete OOXML con proyecto VBA o un ODT con `Basic/` o `Scripts/` se rechaza con `macros_no_admitidas`.
  - **Antivirus:** `EscanerClamAv` envía el contenido a clamd por su socket (`INSTREAM`), porque clamd no puede leer la zona temporal (0600). Si clamd no responde o devuelve un error, el fichero se rechaza (`antivirus_no_disponible`). `EscanerAntivirusFake` solo se registra con `DOCUMENTOS_ANTIVIRUS=fake` y `APP_ENV=testing`.
  - **Conversión:** imágenes con Imagick (una página, ajustada a A4, sin EXIF, con la orientación de la cámara); ODT/DOCX con LibreOffice headless y un perfil propio por conversión. Si falla, `conversion_fallida`.
  - **Saneado:** Ghostscript a PDF/A-2b con `-dPreserveEmbeddedFiles=false -dPreserveDocView=false -dPreserveAnnots=false`. Sin esos tres parámetros, Ghostscript conserva la `OpenAction` con JavaScript y los adjuntos. Después, `qpdf --qdf` expande el resultado y se rechaza si quedan `/JavaScript`, `/JS`, `/EmbeddedFile(s)` o `/Launch`. Los PDF con solo contraseña de propietario se admiten; los que piden contraseña para abrirse, no (`pdf_protegido`).
  - **Fichero vacío (`fichero_vacio`, 2026-11-11):** `ingerir()` lo rechaza justo después de copiarlo a la zona temporal, antes del antivirus. En la pantalla, la regla de `fichero` en `DocumentosCiudadano::guardar()` lo para antes con «El fichero está vacío.» (una regla propia que mira los bytes: `min:1` de Laravel mide en KB con decimales y rechazaría cualquier fichero de menos de 1 KB).
  - **Sin contenido visible (`pdf_sin_contenido`, 2026-11-11):** tras normalizar, `SaneadorPdf::tintaTotal()` mide la tinta con `gs -q -dSAFER -o - -sDEVICE=inkcov` y suma C+M+Y+K de todas las páginas. Si queda por debajo de `documentos.ingesta.umbral_tinta_minimo` (0,00001, la resolución de inkcov; `DOCUMENTOS_UMBRAL_TINTA_MINIMO`), se rechaza. Se mide el documento entero: una página en blanco entre otras con contenido se admite. Atrapa los PDF dañados que Ghostscript «repara» con código 0 dejándolos en blanco, y los PDF en blanco. El aviso de reparación de Ghostscript no sirve de criterio: lo dan PDF reales válidos (los de ReportLab). Los firmados se miden igual (la medición no los reescribe). Un PDF truncado sin trailer no llega aquí: qpdf no puede abrirlo y se rechaza antes con `pdf_no_normalizable`.
  - **Fallos de qpdf, gs, pdfinfo y LibreOffice (2026-11-11):** `qpdf --requires-password` devuelve 2 tanto para «sin cifrar» como cuando no puede abrir el fichero. Por eso el 2 solo se acepta con la salida de error vacía; con errores, el PDF se rechaza con `pdf_no_normalizable`. Todo rechazo por un fallo de proceso de `SaneadorPdf` (código inesperado, salida vacía o timeout) y de `ConversorPdfLocal::desdeOfimatica()` lleva como excepción previa una `FalloHerramientaExterna` con el nombre del binario y sus parámetros, el código de salida y los primeros 2.000 caracteres de la salida de error (los fallos de Imagick llevan su `ImagickException`). `DocumentosCiudadano::guardar()` registra con `report()` esa causa técnica; el mensaje al profesional no cambia y los rechazos sin causa técnica (formato, virus, páginas…) no van al log.
  - **Servidor: AppArmor (⚠️ revisar tras cada actualización del sistema).** Ubuntu confina `qpdf` y `gs` con perfiles AppArmor (`/etc/apparmor.d/qpdf` y `/etc/apparmor.d/gs`) que solo dejan leer ficheros `.pdf` del home, `/tmp`, `/mnt`… El fichero de trabajo (`storage/app/tmp/ingesta/{uuid}/original`, sin extensión) queda fuera. En el servidor hay reglas locales que dan acceso a la zona temporal:
    - `/etc/apparmor.d/local/qpdf` y `/etc/apparmor.d/local/gs`: `/var/www/vida-project/vida/storage/app/tmp/** rwk,`
    - Una actualización del paquete o de AppArmor puede cambiar los perfiles y romper el acceso. Hasta el 2026-11-11 el fallo de qpdf pasaba por «sin cifrar» sin dejar rastro; ahora rechaza todos los PDF con `pdf_no_normalizable` y deja la causa en el log (`Permission denied`). Comprobar con `sudo aa-status` y subiendo un PDF tras cada actualización.
    - Máquina de desarrollo (la misma que el servidor): los tests usan `storage/framework/testing/ingesta` y `DocumentosTest` y la aplicación local usan `storage/app/tmp`, ambos dentro del repositorio del home. Desde el 2026-11-11 las reglas locales incluyen también `/home/jupiter/code/vida-project/vida/storage/framework/testing/** rwk,` y `/home/jupiter/code/vida-project/vida/storage/app/tmp/** rwk,`. Sin ellas, los tests que suben PDF fallan con `pdf_no_normalizable` y `Permission denied`. Tras editar las reglas: `sudo apparmor_parser -r /etc/apparmor.d/qpdf /etc/apparmor.d/gs`.
  - **PDF firmados (canal `generado`):** no se convierten, sanean ni recomprimen, porque reescribirlos invalida la firma PAdES. Sí se comprueba que no pidan contraseña ni contengan contenido activo. **Decisión confirmada por el desarrollador (2026-09-25):** los genera la propia aplicación, así que se dan por buenos sin normalizarlos a PDF/A.
  - **Hash:** es el del PDF normalizado que se custodia, no el del fichero subido. Ghostscript incluye fechas e identificadores en el XMP, así que dos subidas del mismo fichero producen hashes distintos.
- **`CicloVidaDocumentoService`** — `altaDocumento()` (valida tipo activo, al menos un vínculo, entidades permitidas y metadatos exigidos antes de tocar el almacén), `nuevaVersion()`, `desvincular()` y `desvincularEntidad()` (bajas lógicas).
  - **`nuevaVersion()`** bloquea el documento y marca la vigente como sustituida antes de insertar la nueva (el índice parcial solo admite una vigente). Si el tipo caduca, recalcula `fecha_validez` desde hoy. Con `purgar_no_retenidas` y la anterior sin retenciones, la purga. Se rechaza (`DomainException`) si el documento viene de un informe firmado (alguna versión con `informe_id`) o no está vigente.
  - **Baja de ciudadano:** el provider escucha `Ciudadano::deleted` (el soft delete de `CiudadanoService::eliminar()`) y llama a `desvincularEntidad()`. Los documentos, las versiones y los ficheros se conservan.
- **`DestructorVersiones`** — purga o destrucción de una versión: primero borra la clave de datos (`clave_cifrada = null`, crypto-shredding) y después el objeto del disco. Si ese borrado fallara, el objeto queda huérfano e ilegible y lo retira `limpiar-huerfanos`.
- **`DestruccionDocumentosService`** — `proponer()` (versiones con contenido, plazo del tipo vencido, sin retenciones y no incluidas ya en otra propuesta pendiente), `aprobar()` (solo `adm_sistema`: revisa cada versión en ese momento, excluye las retenidas, tritura las claves, marca el documento `destruido` si no le quedan versiones con contenido, levanta el acta y borra los objetos después del commit) y `rechazar()`. Sin versiones destruidas no se levanta acta.
- **`LecturaDocumentoService`** — descifra en memoria y verifica el hash; URL firmadas temporales a `documentos.ver` (`urlTemporal`) y `documentos.descargar` (`urlDescarga`); nombre de descarga genérico `{codigo}-{fecha}.pdf`.
- **`DocumentoController`** — única salida de documentos (`auth` + `signed`). Autoriza con `DocumentoPolicy` antes de descifrar, entrega la versión vigente (`ver` en línea, `descargar` como adjunto) y audita con `AuditService`: `ver` o `exportar` sobre el `Documento`, con `ciudadano_id` de la persona por la que se concede el acceso y `documento_id`, `documento_version_id` y `ciudadanos_vinculados` en el contexto. Los servicios se resuelven al atender la petición para que `route:list` no exija la clave maestra.
- **`DocumentoPolicy`** (`view`, `download`) — puede quien pueda ver al menos una persona con vínculo activo según `CiudadanoPolicy::view` y, desde B13 (3 dic 2026), a todas las personas protegidas vinculadas (`vePersonasProtegidas()`). Es la misma regla que la ficha: lectura amplia con `ciudadano.leer`, salvo colectivos protegidos sin acceso aprobado y vigente. Los vínculos a planes o valoraciones no dan acceso. En Filament, «Ver PDF» solo aparece si la policy lo permite.
- **Auditoría de borrados:** la purga y la destrucción se registran con la acción `borrar` (`AccionAuditEnum::Borrar`) y el motivo, no como `editar`.
- **`AlmacenDocumentos` / `AlmacenFlysystem`** — único acceso al disco `documentos` (`DOCUMENTOS_RUTA`, permisos 0700/0600, sin URL). Ruta del objeto: `{2 primeros caracteres del UUID}/{UUID}`. Falla con mensaje claro si el directorio no existe o no se puede escribir.
- **`ProveedorClavesMaestras` / `ProveedorClavesLocal`** — clave maestra (`base64:`, 32 bytes, distinta de `APP_KEY`), de un fichero en servidor (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`) o, solo para local y tests, de `DOCUMENTOS_CLAVE_MAESTRA` (ver «Clave maestra (B20)»). Sin ella la custodia no funciona; no hay modo en claro.
- **Clave maestra (B20, 4 dic 2026).** En servidor, la clave (`base64:` y 32 bytes) está en un fichero fuera del repositorio y del `.env`, propiedad de `www-data` y con permisos `0400` (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`, p. ej. `/etc/vida/clave-documentos`), con copia de seguridad separada de la BD y de los ficheros. Si está configurado, manda sobre `DOCUMENTOS_CLAVE_MAESTRA`, que queda para local y tests: fuera de ellos funciona, pero deja un aviso en el log. Un fichero ilegible para la custodia con un error que no muestra la ruta (la ruta va al log); un fichero legible por otros deja un aviso. **Rotación:** el cifrado es por sobre, así que rotar solo vuelve a envolver las claves de datos. (1) Se crea el fichero de la clave nueva; (2) `DOCUMENTOS_CLAVE_MAESTRA_FICHERO` apunta a la nueva y `DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS` a la anterior (separadas por comas si hay varias), y `php artisan config:cache`; (3) `php artisan documentos:rotar-clave`, que informa de las versiones rotadas y de las que fallan; (4) con cero fallos, se quita la anterior de la configuración y `config:cache`; la copia de la clave anterior se conserva hasta comprobar las copias de seguridad. KMS o HSM, en la 1.x. El runbook de producción (`puesta-en-produccion.md` §3) recoge la creación del fichero.
- **`CifradorDocumentos`** — AES-256-GCM con una clave de datos aleatoria por versión, cifrada con la clave maestra (envelope encryption).
- **Comandos:** `documentos:verificar-integridad [--muestra=N]`, `documentos:limpiar-huerfanos [--ejecutar]` y `documentos:proponer-destruccion` (no destruye nada: crea la propuesta que aprueba `adm_sistema`). Este último está en el scheduler desde el 29 nov 2026, los lunes a las 03:00 y sin solaparse; mientras ningún tipo documental tenga `conservacion_anyos`, no propone nada ni avisa a nadie.

### ServicioGeneracionPDF

Genera el PDF a partir del contenido del informe y la plantilla con `barryvdh/laravel-dompdf`:
- **`generarBorrador()`**: vista previa, con la marca «BORRADOR · sin validez» en cada página. No se persiste.
- **`generarParaFirmar()`**: la misma maquetación sin la marca; es el PDF que el autor descarga para firmarlo.
- **`generarFinal()`**: custodia el PDF firmado ya validado (tipo `informe_profesional`, canal `generado`, sin reescribirlo).
- Secciones automáticas: tabla etiqueta → valor (`ResolverFuentesInforme::resolver()`). Texto libre: HTML saneado (`SaneadorHtmlInforme`: solo `p`, `br`, `div`, `strong`, `b`, `em`, `i`, `u`, `ul`, `ol`, `li`) con los merge tags sustituidos.
- Estilo: el de la primera adscripción vigente del autor (`EstiloInforme` con herencia por campos). Hasta la fase 5 se leía un atributo inexistente de `users` y se aplicaba siempre el de la UO 1, que queda como último recurso.
- En el lienzo de cada página (dompdf `page_text`), siempre: «Ref. INF-000123». Con el marcador del estilo, también «Página X».

### ServicioFirmaInforme

`firmar(Informe, MetodoFirma, string $pdfFirmado, User $actor)`: exige borrador y autor, que el método esté activo y que el PDF supere `ValidadorFirmaPdf` (fuera de la transacción, porque lanza procesos). Después, con el informe bloqueado, lo custodia (`generarFinal`), guarda `metodo_firma`, `firmante_certificado` y `firmado_en`, y deja en la Historia Social un apunte de tipo `documento` que enlaza el informe (`apuntable`). Un rechazo no cambia el estado. `anular()`: solo el autor, con motivo no vacío; el documento sigue en la custodia. `firmador(MetodoFirma)` devuelve el `FirmadorInforme` de cada método.

### Firmadores (`FirmadorInforme`, fase 5, F5-1)

Contrato que traduce lo que llega del navegador al PDF firmado:
- **`FirmaExternaSubida`** (activo): el fichero subido en el paso «Firma» del asistente.
- **`FirmaAutoFirma`** (preparado, inactivo): el PDF en base64 que devuelve AutoFirma (`autoscript.js`, PAdES). Solo con `documentos.firma.autofirma_activa` (`DOCUMENTOS_AUTOFIRMA_ACTIVA`, por defecto `false`); inactivo, ni se ofrece ni admite peticiones. Cómo probarlo: `docs/decisiones-tecnicas.md`, sección 17.
- **`FirmadorSimulado`** (solo tests, `Modules/Documentos/tests/Support`): firma PAdES `adbe.pkcs7.detached` en PHP (actualización incremental y `openssl_cms_sign`) con un certificado autofirmado generado en el propio test.

### ValidadorFirmaPdf (fase 5, F5-2)

Validación mínima con poppler-utils, ejecutados con `LC_ALL=C` y el timeout `documentos.firma.timeout_segundos`:
1. `pdfinfo` abre el PDF (si no, `pdf_ilegible`).
2. `pdfsig`: al menos una firma con «Signature is Valid» (`sin_firma` o `firma_no_integra`). Devuelve el titular («Signer Certificate Common Name»). `pdfsig` sale con 1 tanto si una firma es inválida como si no puede abrir el fichero, así que se interpreta la salida, no el código.
3. Mismo número de páginas que el PDF para firmar generado ahora, el identificador del informe en todas las páginas y sin la marca de borrador (`pdftotext`; `no_corresponde` o `es_borrador`).
4. Desde el 3 dic 2026 (B18), que lo ha firmado el autor: el DNI o NIE del titular del certificado coincide con el de `profesionales.dni` del autor (`titular_distinto`, `titular_sin_dni`, `autor_sin_dni`; ver «Titular del certificado» en §2.4).

Rechaza con `FirmaRechazadaException` (código estable y mensaje llano). Un fallo de binario es `fallo_tecnico` con la causa (`FalloHerramientaExterna`) como excepción previa; el asistente la registra con `report()`. No valida la cadena de confianza (CRL/OCSP) ni extrae el número de colegiado (BACKLOG).

### InformeService y PisoFirmadoService (fase 5)

- **`InformeService`**: `crear()` (plantilla activa; el texto libre parte de `contenido_plantilla`), `crearDesdeEncargo()` (26 nov 2026: profesional que puede actuar en el encargo, plantilla del área sin fuentes ni variables de la Historia; `derivacion_id` en el informe), `guardarSeccion()` (solo secciones de texto libre; una automática o inexistente se ignora), `obligatoriasVacias()` y `eliminarBorrador()`. Cada método autoriza con `InformePolicy`.
- **`PisoFirmadoService`**: `activo()` y `subir()` (ingesta normal por el canal `escaneo`; si ya hay uno activo, versión nueva del mismo documento y nuevo `PisoFirmado`; si el documento anterior ya no está vigente, documento nuevo).

### InformePolicy y PisoFirmadoPolicy (fase 5, paso 5)

- **`InformePolicy`**: `view` = `HistoriaSocialPolicy::view` de la historia del informe (incluye el equipo de un plan en curso y RN-17 ampliada; sin `historia.leer` no se ven informes). `crear` = escritura en la historia o `plan.editar` y ser responsable o equipo (adscrito a la UO del centro) de un plan **activo** de la persona (F5-3). `update`, `firmar` y `delete`: autor y borrador (`update` y `firmar`, si el informe es de un encargo, además poder actuar en él). `anular`: autor y firmado. Vía del encargo en `view`: el autor, en un encargo suyo cuya persona sigue viendo (`ActuacionesEncargo`).
- **Informes del encargo** (26 nov 2026, `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`, EA-9): el asistente en modo encargo (rutas `intervencion.encargos.informe.*`) ofrece las plantillas del área. A la inversa, el asistente de la Historia Social y del plan **no ofrece las plantillas de encargo** (L10, 29 nov 2026): las que tienen alguna sección automática con fuente `encargo.*` (`InformeEncargo::usaFuentesDeEncargo()`), que fuera de un encargo saldría vacía. Se deduce del contenido de la plantilla, sin campo propio. El PDF firmado se vincula a la persona y al encargo, y el apunte `documento` lleva `derivacion_id`.
- **`PisoFirmadoPolicy`**: `subir` solo en el plan principal activo, por su responsable o la supervisión de su centro, y con RN-17 si la persona está protegida. `ver` = ver el plan.
- **`DocumentoPolicy`**: el PDF de un informe solo lo ve quien supera `InformePolicy::view`, aunque otra vía (carpeta, tramitación) diera acceso al documento.

### ResolverFuentesInforme

Resuelve todas las variables que pueden aparecer en las plantillas de informe. Opera con tres categorías de variables, en orden de prioridad decreciente:

**1. Tags contextuales** (mayor prioridad) — dependen del ciudadano, profesional y fecha del informe concreto. Se construyen en `construirMapaValores()` a partir de las entidades del expediente. Incluyen: datos del ciudadano, del expediente, de las escalas de valoración (último pase de Barthel, Pfeiffer y Lawton-Brody), del plan de intervención activo, del profesional autor y del centro.

**2. Variables dinámicas de sistema** (✅ fase 5) — calculadas en tiempo de ejecución, iguales para todos los informes. Implementadas en `VariablesDinamicas::resolver()`. Variables disponibles: `fecha_hoy` (dd/mm/aaaa), `año_actual`, `mes_actual` (nombre del mes en español).

**3. Parámetros configurables** (✅ fase 5; menor prioridad) — leídos de `parametros_informe` vía `ParametroInforme::comoMapa()` con caché de 1 hora. Ejemplos: `ciudad`, `web_municipal`, `telefono_atencion`.

En caso de colisión de clave, los tags contextuales siempre ganan frente a los parámetros configurables. Esto garantiza que ningún administrador puede romper un informe creando un parámetro `nombre_ciudadano`.

El método `resolverMergeTags(string $html, int $ciudadanoId, int $profesionalId, Carbon $fechaInforme): string` sustituye todos los tags en el HTML de una sección y devuelve el HTML con los valores reales.

**`resolver(string $fuente, int $ciudadanoId, ?int $profesionalId)`** (fase 5; hasta entonces devolvía `[]`): pares etiqueta → valor de una fuente automática, a partir del mismo mapa de los merge tags. Resueltas: `ciudadano.datos_basicos`, `ciudadano.datos_contacto`, `historia_social.resumen`, `historia_social.prestaciones_activas` (prestaciones concedidas o activas de la persona), `escalas.barthel_ultimo`, `escalas.pfeiffer_ultimo`, `escalas.lawton_ultimo` y `profesional.datos`. El resto (`ciudadano.unidad_convivencia`, `historia_social.prestaciones_historico`, `historia_social.plan_activo`, `escalas.historico_barthel`) devuelve `[]` («Sin datos disponibles», BACKLOG).

**Contexto de encargo** (26 nov 2026): `resolver()` y `resolverMergeTags()` reciben el encargo del informe (`?Derivacion $encargo`). Con él, solo se admiten las fuentes de `InformeEncargo::FUENTES_PERMITIDAS` (el resto lanza `DomainException`), se resuelve `encargo.datos` (área, centro, motivo, quién encarga, fechas del encargo y de asignación) y los merge tags que leen la Historia salen como «—». La persona se carga sin el scope de ámbito: el informe ya está autorizado.

**Variables auxiliares.** Además de los tags contextuales (ciudadano, profesional, escalas), el resolver incluye dos categorías adicionales con menor prioridad: variables dinámicas de sistema (fecha_hoy, año_actual, mes_actual — calculadas en tiempo de ejecución mediante `VariablesDinamicas::resolver()`) y parámetros configurables almacenados en `parametros_informe` y gestionados desde el backoffice (`ParametroInformeResource`). En caso de colisión de clave, los tags contextuales siempre tienen prioridad.

### MergeTagsCatalogo

Clase de soporte que centraliza el catálogo de variables disponibles en el editor de plantillas. `todos()` devuelve el array `['clave' => 'etiqueta']` que consume `RichEditor::mergeTags()` en Filament y la lista de variables del asistente operativo. Incluye las tres categorías: contextuales, dinámicas de sistema y parámetros configurables (con el prefijo «Parámetro — »).

### VariablesDinamicas — ✅ implementado (fase 5)

Clase de soporte sin estado. `etiquetas()` devuelve el mapa de claves y descripciones para el editor. `resolver()` devuelve el mapa de claves y valores calculados en tiempo de ejecución.

---

## 4. Interfaces de usuario

### Filament (backoffice)

Grupo de navegación **«Informes y Plantillas»** (accesible a supervisores y administradores):

- **`EstiloInformeResource`** — gestión del estilo formal por UO (cabecera de texto y pie de página). El supervisor ve y edita solo los estilos de su UO y sus descendientes. El logotipo no se gestiona aquí (ver 2.2) — el formulario enlaza a Sistema → Configuración → «Identidad visual».
- **`PlantillaInformeResource`** — CRUD de plantillas. Editor de secciones con `Builder` de Filament v5: secciones colapsables con drag-and-drop, campo `RichEditor` con merge tags nativos para secciones de tipo `texto_libre`, `Select` de fuentes para secciones de tipo `automatico`. Layout: datos generales en dos columnas, bloque de secciones a ancho completo.
- **`InformeResource`** — listado de informes con filtros por estado y autor.
- **`DocumentoResource`** — listado de documentos custodiados, sin los vinculados a una persona protegida que el usuario no puede ver (P4, 9 dic 2026: `getEloquentQuery()` con `CiudadanoPolicy::protegidasNoVisibles()`, la regla de `CiudadanoPolicy::view()` en SQL; unos 25 ms con 5.000 documentos).
- **`TipoEscalaResource`** — ver módulo Escalas.
- ✅ **`ParametroInformeResource`** (fase 5) — gestión de parámetros configurables de plantillas. Crear, editar y borrar solo `adm_sistema`; la supervisión los consulta. Formulario con validación de formato de clave (`/^[a-z][a-z0-9_]*$/`).
- **`InformeResource`**: desde la fase 5 «Ver» pasa por `InformePolicy::view` (registrada): también `adm_sistema` necesita poder leer la historia de la persona.

Grupo **«Sistema»** (solo administradores):

- **`PropuestaEliminacionResource`** (orden 7, solo `adm_sistema`) — listado y detalle de las propuestas de destrucción, con las acciones «Aprobar y destruir» (pide el motivo del acta) y «Rechazar». No permite crear, editar ni borrar.

- ⏳ **`ConfiguracionTipografiaResource`** (no implementado) — tipografía base para todos los informes generados. Hoy la tipografía sale de `config/documentos.php`.

### Livewire (operativo)

- ✅ **`DocumentosCiudadano`** (`documentos.documentos-ciudadano`, 2026-09-25): tarjeta «Documentos» en la columna principal de la ficha del ciudadano, debajo de «Unidad de convivencia».
  - **Dos vistas (fase 4):** con `documento.ver_carpeta`, la carpeta completa; sin ella (`consulta_basica`, `tramitacion`), solo los documentos que el usuario subió hoy (`DocumentoPolicy::gestionarPropio`), con «Sustituir fichero» (versión nueva), «Cambiar datos» (tipo, descripción, emisión, metadatos y miembros de la unidad de convivencia; cualquier otra persona se rechaza) y «Retirar» (con motivo). Pasado el día dejan de aparecer. **Varios roles (R-08, 23 nov 2026):** la vista restringida solo se aplica si ningún rol del usuario da `documento.ver_carpeta`; los permisos de sus roles se suman, así que `intervencion` + `consulta_basica` ve la carpeta completa de las personas de su ámbito (TF-STG-23 y 24).
  - **Acceso (`DocumentoPolicy::view`):** carpeta completa si `documento.ver_carpeta` y puede ver a alguna persona vinculada; propios del día con `documento.gestionar_propios`; y las vías que aportan otros módulos con el contrato `AccesoDocumentoAdicional` (etiqueta `DocumentoPolicy::ETIQUETA_ACCESOS`): Prestaciones registra `AccesoDocumentosTramitacion` (tramitación ve los documentos de las personas cuyas solicitudes tramita). Intervención registra `AccesoDocumentosEncargo` (25 nov 2026): el profesional de encargo ve los documentos vinculados a sus encargos y los que subió él sobre las personas de sus encargos, sin límite de día, nunca de una persona protegida con el encargo cerrado (EP-7). Desde el encargo sube a la carpeta de la persona con vínculo al encargo (`documento_vinculos` admite `Derivacion` para los tipos vinculables a persona). Ningún retirado o destruido se sirve.
  - **Lista:** documentos con vínculo activo que el usuario puede ver, sin los destruidos ni los retirados. Muestra tipo, descripción, versión vigente, fechas y órgano emisor, una etiqueta «Caducado el…» o «Válido hasta…», y el historial desplegable de versiones anteriores con su estado. Las versiones anteriores no se pueden abrir: el controlador sirve solo la vigente.
  - **Acciones:** «Ver» y «Descargar» (URL firmadas al controlador). Además, «Subir documento», «Nueva versión» (no en documentos de informes firmados) y «Desvincular» (con confirmación), «Subir documento» exige `documento.subir`, poder editar al ciudadano (`CiudadanoPolicy::update`: ámbito de UO; supervisión nunca) y estar adscrito al centro activo (R1, RN-15 ampliada; al abrir el formulario y al guardar); «Nueva versión» y «Desvincular», `documento.ver_carpeta` y poder editarlo. El servidor lo vuelve a comprobar (403).
  - **Modal de subida** (Bootstrap, controlado por Livewire, como «Nueva atención»): tipo documental (activos y vinculables a personas), fichero, cómo se ha recibido (presencial o escaneo), descripción, fecha de emisión, órgano emisor, metadatos adicionales que exige el tipo y casillas para asociar a otros miembros activos de la unidad de convivencia (solo se aceptan miembros reales). Los rechazos de la ingesta se muestran en el modal con su mensaje.
  - **Límite de subida:** `DOCUMENTOS_MAX_SUBIDA_KB` (50 MB por defecto, como `client_max_body_size` de nginx). El provider sube a ese valor el límite temporal de Livewire (12 MB por defecto); el tipo documental aplica después su propio límite.

- ✅ **`InformesHistorial`** (`documentos.informes-historial`, fase 5): informes de la persona en la caja de herramientas «Informes» de la Historia Social (`CiudadanoPage`) y en `PlanPage`. Plantilla, tipo, referencia, autor, estado (tono de `EstadoInforme`) y fechas. Acciones: «Continuar» y «Eliminar borrador» (autor, borrador), «Ver PDF» (URL firmada a `documentos.ver`, quien puede ver el informe) y «Anular» (autor, firmado; modal con motivo de al menos 10 caracteres). «+ Nuevo informe» con `InformePolicy::crear`. Sin `historia.leer` se pinta vacío.
- ✅ **`NuevoInformeWizard`** (página completa, rutas `intervencion.informes.nuevo` y `intervencion.informes.editar`, fase 5): (1) plantillas activas visibles para las UO del profesional (las de sus adscripciones y sus ancestros), filtrables por tipo; (2) redacción: secciones automáticas en lectura, texto libre en un editor `contenteditable` (negrita, cursiva, lista) con guardado automático (a los 1,5 s sin escribir y al salir del campo) y la lista de variables; (3) vista previa en un `iframe` (`documentos.informes.vista-previa`); no se pasa a la firma con secciones obligatorias vacías; (4) firma: «Descargar PDF para firmar» (`documentos.informes.para-firmar`) y subida del firmado; con AutoFirma activa, además el botón de AutoFirma (carga `public/vendor/autofirma/autoscript.js`). Los PDF del borrador los sirve `InformePdfController` (solo el autor, auditado como «exportar» sobre el informe). Tras firmar vuelve a la Historia Social con la herramienta «Informes» abierta.
- ✅ **`PisoFirmadoUpload`** (`documentos.piso-firmado-upload`, fase 5): en «Seguimiento y firmas» de `PlanPage`, solo en el plan principal. «PISO firmado el [fecha], subido por [usuario]» con enlace al documento, y «Subir» o «Sustituir PISO firmado» (modal con fichero y observaciones) para el responsable o la supervisión del centro en un PISO activo.

---

## 5. Decisiones de diseño

**Estilo con herencia jerárquica por campos independientes.** Para cada campo del estilo, el sistema busca valor en la UO del autor y sube por la jerarquía hasta encontrarlo. Esto permite que una Dirección General defina el logo y un centro defina solo su nombre, sin conflicto.

**Parámetros configurables globales en v1.0.** Los parámetros de `parametros_informe` tienen un único valor por instalación. Variables como `{{ distrito }}` que podrían necesitar valores distintos por UO quedan documentadas en BACKLOG como evolución futura: añadir `unidad_organizativa_id nullable` con resolución jerárquica idéntica a `EstiloInforme`.

**Prioridad de resolución de merge tags.** Tags contextuales > variables dinámicas de sistema > parámetros configurables. Los tags contextuales siempre ganan.

**Campo `secciones` con cast `array`.** El modelo `PlantillaInforme` tiene `'secciones' => 'array'` en `$casts`. Sin este cast, Eloquent devuelve el campo como string JSON y el Repeater/Builder de Filament explota con `foreach() argument must be of type array|object, string given`.

**Versiones de `PlantillaInforme`.** No se implementa versionado. Si una plantilla cambia, los informes ya generados conservan el contenido con el que fueron creados (campo `contenido` en `Informe`).

**Firma del ciudadano en el PISO.** En v1.0, solo firma manuscrita escaneada. Opciones futuras documentadas: Cl@ve Firma (requiere Nivel Avanzado y despliegue limitado actualmente), firma biométrica en tablet (dependencia de hardware), OTP como evidencia de consentimiento (menor fricción, no es firma cualificada).

**Publicación en carpeta ciudadana.** Pendiente de diseño de integración con `CarpetaCiudadanaInterface` (Módulo Integraciones).

**Cuotas de almacenamiento.** Límites por tipo documental (por defecto 20 MB y 50 páginas, `config/documentos.php`). Cuotas globales no definidas.

**Acceso a documentos compartidos (B13, 3 dic 2026; sustituye a la regla provisional del 2026-09-25, «basta con poder ver a una persona vinculada»).** Un documento compartido manda por la persona más restrictiva: si el usuario no puede ver a alguna persona protegida vinculada, no lo abre, no lo descarga y no le aparece en la carpeta, el encargo ni la solicitud de prestación (`DocumentoPolicy::vePersonasProtegidas()`), ni en la lista de documentos del backoffice (P4). Además de esa comprobación, sigue valiendo la regla de acceso de arriba (poder ver al menos una de las personas vinculadas con `CiudadanoPolicy::view`).

---

## 6. Tests funcionales

Ficheros: `Modules/Documentos/tests/Feature/DocumentosTest.php` (TF-DOC-01 a 21 y 79 a 81) y un fichero por grupo de la custodia v2. Fixtures en `Modules/Documentos/tests/fixtures/` (`generar-fixtures.sh`).

### Estado de ejecución — revisado 2026-11-16

| Área | Tests | Estado |
|---|---|---|
| Custodia de documentos (TF-DOC-01 a 05) | 5 | ✅ reescritos contra la custodia v2 (02 usa un ZIP) |
| Estilos e herencia jerárquica (TF-DOC-06 a 08) | 3 | ✅ |
| Plantillas de informe (TF-DOC-09, 10) | 2 | ✅ |
| Ciclo de vida del informe (TF-DOC-11 a 16) | 6 | ✅ |
| PISO firmado (TF-DOC-17, 18) | 2 | ✅ |
| Configuración y visibilidad (TF-DOC-19, 20) | 2 | ✅ |
| Merge tags contextuales (TF-DOC-21) | 1 | ✅ |
| Variables auxiliares (TF-DOC-22 a 25) | 4 | ✅ `VariablesAuxiliaresTest` (fase 5) |
| Custodia v2 — tipos documentales (TF-DOC-26 a 31) | 6 | ✅ `TiposDocumentalesTest` |
| Custodia v2 — modelo y vínculos n:M (TF-DOC-32 a 38) | 7 | ✅ `VinculosDocumentoTest` |
| Custodia v2 — almacenamiento y cifrado (TF-DOC-39 a 45) | 7 | ✅ `AlmacenamientoCifradoTest` |
| Custodia v2 — tubería de entrada (TF-DOC-46 a 58) | 13 | ✅ `IngestaDocumentoTest` (51 a 53 y 55 en `#[Group('binarios')]`) |
| Custodia v2 — ciclo de vida (TF-DOC-59 a 66) | 8 | ✅ `CicloVidaDocumentoTest` |
| Custodia v2 — retenciones, informes y destrucción (TF-DOC-67 a 73) | 7 | ✅ `RetencionDestruccionTest` |
| Custodia v2 — acceso y auditoría (TF-DOC-74 a 78) | 5 | ✅ `AccesoDocumentoTest` (TF-DOC-75 adaptado a la regla de acceso amplio) |
| Pie con número de página y logo único (TF-DOC-79 a 81) | 3 | ✅ |
| UI operativa: tarjeta «Documentos» de la ficha (sin numerar) | 10 | ✅ `DocumentosCiudadanoTest` |
| Informes operativos y PISO firmado (TF-INF-01 a 28, fase 5) | 36 | ✅ `tests/Feature/Informes/` (28 TF-INF más 8 casos base del validador; 21 negativos comprobados) |
| **Total de esta tabla** | **127** | **127 ✅** |

TF-DOC-79 a 81 se llamaban TF-DOC-26, 27 y 29 (2026-09-24); se renumeraron el 2026-09-25 para no chocar con la numeración de la custodia v2.

### TF-DOC-01 a TF-DOC-20

*(Tests de la implementación inicial — sin cambios respecto a la versión anterior del documento.)*

### ✅ TF-DOC-21 — Merge tags contextuales se sustituyen al generar contenido

Dado un ciudadano «María López» con expediente «EXP-2026-001» y un `PaseEscala` Barthel completado con `score_total=75`; una sección `texto_libre` con `contenido_plantilla` que contiene `{{ nombre_ciudadano }}`, `{{ numero_expediente }}` y `{{ score_barthel }}`. Cuando se llama a `ResolverFuentesInforme::resolverMergeTags()`. Entonces el HTML resultante contiene «María López», «EXP-2026-001» y «75»; no contiene ningún tag sin sustituir.

### ✅ TF-DOC-22 — Variables dinámicas de sistema se resuelven correctamente

Dado ningún parámetro en BD; HTML con `{{ fecha_hoy }}` y `{{ año_actual }}`. Cuando se llama a `resolverMergeTags()`. Entonces `{{ fecha_hoy }}` se sustituye por la fecha de hoy en formato dd/mm/aaaa; `{{ año_actual }}` por el año actual como string de 4 dígitos.

### ✅ TF-DOC-23 — Parámetro configurable se resuelve en el informe

Dado un `ParametroInforme` con `clave='ciudad'` y `valor='Madrid'`; HTML con `{{ ciudad }}`. Cuando se llama a `resolverMergeTags()`. Entonces `{{ ciudad }}` se sustituye por «Madrid».

### ✅ TF-DOC-24 — Tag contextual tiene prioridad sobre parámetro configurable

Dado un `ParametroInforme` con `clave='nombre_ciudadano'` y `valor='VALOR_TRAMPA'`; ciudadano con nombre «María López». Cuando se llama a `resolverMergeTags()` con HTML que contiene `{{ nombre_ciudadano }}`. Entonces el resultado contiene «María López», no «VALOR_TRAMPA».

### ✅ TF-DOC-25 — Clave de parámetro con formato inválido no puede guardarse

Dado ningún parámetro existente. Cuando se intenta crear un `ParametroInforme` con `clave='Mi Ciudad'` (contiene espacio). Entonces falla la validación; no se crea ningún registro.

---

## 7. Dependencias con otros módulos

| Módulo | Dependencia |
|---|---|
| Organización | `UnidadOrganizativa` — jerarquía para resolución de estilos y alcance de plantillas. `Configuracion::logoPathAbsoluto()` — logotipo único de organización usado en la cabecera del PDF (ver 2.2) |
| Ciudadanía | `Ciudadano`, `UnidadConvivencia` — entidades documentables |
| Intervención | `HistoriaSocial`, `PlanDeIntervencion` — fuentes de datos para informes |
| Escalas | `PaseEscala`, `TipoEscala` — scores de valoración disponibles como merge tags |
| Usuarios y Permisos | `User` — autor, firmante, control de acceso |
| Integraciones | `CarpetaCiudadanaInterface` — publicación futura de informes firmados (pendiente) |

---

## Consentimientos y restricciones de acceso documental (diciembre 2026)

Cada tipo de consentimiento tiene asociado su tipo documental de la familia «aportado por el ciudadano»; la custodia conserva el escaneo firmado, el soporte de la vía y el documento de revocación conforme a `modulo-consentimientos.md`. Además de los accesos adicionales de otros módulos, estos pueden restringir el acceso mediante `RestriccionDocumento` (etiqueta `documentos.restricciones`). Un escaneo asociado a un consentimiento reservado no puede abrirse por una vía documental que eluda RN-13 de consentimientos. La restricción resta acceso, no lo concede; se mantienen las policies y las reglas de persona más restrictiva.
