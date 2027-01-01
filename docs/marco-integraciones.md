# Marco de integraciones — VIDA 360

> **Estado:** propuesta del 17 de diciembre de 2026, pendiente de revisión. Sustituye a `docs/modulo-integraciones.md` (marzo 2026), que describe un módulo central `Modules/Integraciones` que nunca se construyó.
>
> **Se lee junto a:** `docs/principios-vida360.md` (4.5 API First, 4.6 adaptador por defecto), `docs/api.md` (el API canónico), `docs/anonimizacion.md` y la instrucción de separación de Madrid (`docs/instrucciones-cli/grok/2026-12-separacion-municipio-madrid.md`).
>
> **Tablero:** «VIDA360 — Marco de integraciones» (Whiteboard del proyecto).

---

**Exportación analítica 1.0 (DS-2027-01-01-01):** la [especificación](exportacion-analitica.md) concreta la capacidad saliente de entrega de conjuntos, los conectores y la autorización por perfil. No aplica a esa entrega una interfaz SQL ni un acceso operacional delegado, no se envían identificadores directos a destino. Las reglas generales de clasificación/acceso siguen vigentes para otras integraciones.

## 1. Para qué sirve

VIDA tiene que poder instalarse en cualquier municipio. Cada municipio tiene sus propios sistemas de cita previa, padrón, gestión de expedientes o comunicaciones, y además comparte sistemas regionales con otros municipios (la HSU de la Comunidad de Madrid). Este documento fija cómo se conecta VIDA con todos ellos sin que el núcleo sepa nada de ningún producto concreto.

El patrón ya existe y funciona en el Padrón: `PadronService` es la única puerta, `PadronConectorInterface` es el contrato y el conector de cada municipio lo declara su paquete en `municipio.yaml`. Este marco lo generaliza y lo completa con lo que el Padrón no necesitaba: **que el sistema externo también llame a VIDA**.

---

## 2. Las cuatro capas

### 2.1 Servicio de dominio (núcleo)

Vive en el módulo dueño del dato (`CitacionService` en Agenda, `SolicitudPrestacionService` en Prestaciones, `PadronService` en Ciudadanía, un futuro `HsuService`). Es **la única puerta** entre el resto de VIDA y la integración: ningún otro código llama a un conector.

Aquí, y solo aquí, se aplican las reglas que no dependen del municipio:

- colectivos protegidos y VVG (p. ej., el Padrón no se consulta nunca para una VVG);
- qué datos recibe cada cliente (§5);
- slots de urgencia nunca expuestos fuera, «la persona elige el hueco» (principio 3.10);
- idempotencia y auditoría de cada operación.

**Un conector no decide nada de esto.** Recibe solo lo que el servicio de dominio ya ha decidido enviar.

### 2.2 Contrato por capacidad (núcleo)

Una interfaz por **tipo de sistema externo**, no por producto: `CitaPrevia`, `GestorExpedientes`, `HistoriaSocialRegional`, `Padron`, `Geocodificador`, `Callejero`, `CanalAvisos`, `Identidad`… Cada contrato tiene tres partes:

| Parte | Qué recoge | Ejemplo (Cita Previa) |
|---|---|---|
| **Salida** | Lo que VIDA pide o avisa al sistema externo | Avisar de una reprogramación o cancelación; publicar huecos; pedir las citas de un día para conciliar |
| **Entrada** | Comandos canónicos que el sistema externo dispara, con DTO de VIDA | `CitaExternaRecibida`, `CitaExternaAnulada` |
| **Capacidades** | Lo que sabe hacer el conector concreto, declarado por él | «la agenda la lleva VIDA» o «la lleva el externo»; «avisa por webhook» o «hay que consultarle»; «admite consulta de disponibilidad» |

**Las capacidades sustituyen a las decisiones de diseño que dependen del municipio.** Que la agenda de citas la lleve VIDA o el sistema municipal, o que exista o no un gestor de expedientes, ya no se decide en el núcleo: lo declara el conector, y el servicio de dominio se adapta. «Sin integración» (registro manual) es un conector más, como hoy `GestorManual`.

Cada contrato declara su **versión**. Es el contrato, no el conector, lo que se compromete a largo plazo (§6).

### 2.3 Conector (fuera del núcleo)

Traduce entre el contrato canónico y el producto real: SOAP, REST, ficheros, colas.

- **Salida:** implementa la interfaz del contrato (como `PadronConectorInterface`).
- **Entrada**, de dos maneras (§3): en modo **nativo** no hace nada, porque el sistema externo llama al API canónico; en modo **traducido** publica sus propios endpoints con el formato que impone el producto, los traduce y llama al comando canónico del servicio de dominio.

**El conector va por sistema externo, no por municipio.** El conector de la HSU-CM lo comparten Madrid, Getafe o Alcalá; el de un producto comercial de cita previa, todos los municipios que lo usen. Por eso un conector puede vivir:

- en el paquete del municipio (`app/Municipios/<slug>/`), si el sistema es solo suyo (ePob de Madrid);
- en un paquete de conectores reutilizable, si lo comparten varios.

El manifiesto del municipio (`municipio.yaml`, apartado `adaptadores`) **elige** qué conector usa cada capacidad. Las credenciales van en `.env` y en `config/`, nunca en la base de datos ni en el manifiesto.

Cada conector declara con qué versión del contrato trabaja. El núcleo se niega a cargar un conector de una versión de contrato que no soporta.

### 2.4 Infraestructura común (núcleo, una vez para todas)

Lo que hoy se reinventaría en cada integración:

- **Clientes de API, credenciales y scopes**, con su ciclo de vida (`docs/api.md` §4 y §5). También los sistemas que entran por un conector traducido son clientes registrados.
- **Usuario actuante**: profesional interno, profesional externo con rol declarado, operador de un servicio de atención (010) o el propio ciudadano (§4).
- **Clasificación de datos por campo y filtro por cliente** (§5).
- **Auditoría y traza**: toda llamada, de entrada o de salida, queda registrada con sistema, usuario actuante, operación, resultado y tiempo, **sin datos personales en el log técnico** (como el log `padron`: hash del documento, nunca el documento).
- **Idempotencia** en toda entrada (`Idempotency-Key` en modo nativo; la referencia externa en modo traducido, como hoy `(origen, referencia_externa)` en citas).
- **Cola de salida con reintentos**: un aviso a un sistema externo caído no se pierde ni bloquea la operación en VIDA; se reintenta con espera creciente y, agotados los intentos, avisa al responsable técnico.
- **Cola de recepción**: lo que entra se acepta con `202` y se procesa de forma asíncrona (`docs/api.md` §9).
- **Conciliación periódica**: comparar lo que tiene VIDA con lo que tiene el externo (p. ej., las citas de mañana de un centro) y avisar de las diferencias. Nunca corrige sola.
- **Estado de cada integración**: configurada, sin configurar, caída, en mock. Visible en `/api-admin`.
- **Mocks** por capacidad, activos por defecto en desarrollo y **prohibidos en producción** (con producción y un mock seleccionado, el resultado es `no_configurado` y queda aviso, como en TF-PAD-03).

---

## 3. Modos de entrada

| Modo | Cuándo | Quién se adapta | Dónde está el contrato |
|---|---|---|---|
| **Nativo** | Integraciones nuevas: el sistema externo se construye o se adapta para hablar con VIDA | El sistema externo | El API canónico (`docs/api.md`), documentado en OpenAPI |
| **Traducido** | Sistemas existentes que no van a cambiar (Cita Previa de Madrid, CIVIS en la migración) | El conector | Los endpoints del conector, con el formato del producto |

Los dos modos pasan por la misma infraestructura (§2.4) y llegan al mismo comando del servicio de dominio. Lo que cambia es solo quién traduce.

**Los endpoints de un conector no dependen del interruptor del API público** (`docs/api.md`, apartado de publicación): dependen de que el conector esté activo. Apagar el API para terceros no rompe la integración con Cita Previa de Madrid.

---

## 4. Usuario actuante

El modelo de dos capas de `docs/api.md` §3 se mantiene y se amplía:

| Quién actúa | Cómo se identifica | Ejemplo |
|---|---|---|
| Profesional interno | Su `User` de VIDA | Un TS de Madrid desde otra aplicación municipal |
| Profesional externo | El sistema cliente declara su rol; los scopes acotan qué roles puede declarar | Un TS de Getafe a través de la HSU-CM |
| Operador de un servicio de atención | El sistema cliente lo declara como operador, con su identificador | Un operador del 010 que da una cita |
| El propio ciudadano | El sistema cliente da fe de la persona y de cómo se ha acreditado (Cl@ve, certificado, sin acreditar) | Una cita pedida en la web municipal |
| Solo el sistema | Sin persona detrás, para operaciones sin datos de ciudadanos o procesos automáticos acordados | Un aviso de resolución del gestor de expedientes; una extracción programada |

El nivel de acreditación del ciudadano condiciona lo que puede hacer: pedir una cita no exige lo mismo que consultar sus datos.

---

## 5. Datos sensibles: se declaran y se filtran, no se prohíben

Hay integraciones que **necesitan** enviar o recibir datos sensibles: la HSU (situación social, profesional de referencia), la migración desde CIVIS (todo), VIOMAD (violencia de género). El marco no los prohíbe en el contrato. Hace tres cosas:

1. **Cada contrato clasifica sus campos** por nivel: identificación, contacto, existencia de Historia Social y profesional de referencia, situación social, colectivo protegido, violencia de género.
2. **Cada cliente tiene autorizados unos niveles** por sus scopes. Los niveles más altos exigen además que conste en el alta del cliente la **base legal y la EIPD** (o el convenio que las cubra).
3. **El servicio de dominio filtra** antes de entregar al conector o de responder: un campo de un nivel no autorizado no sale, aunque el contrato lo prevea. **Por defecto sale el mínimo.**

El filtro y su resultado quedan en la auditoría (qué niveles se enviaron a qué cliente), de modo que el supervisor pueda revisarlo.

---

## 6. Versionado y documentación

- **El contrato canónico es lo que se compromete** (mínimo 10 años la v1, `docs/api.md` §6). Si un municipio cambia de producto, cambia el conector y nada más.
- **Dos documentaciones, para dos públicos:**
  - **Integradores** (modo nativo): especificación OpenAPI, tutoriales de flujos completos y sandbox (`docs/api.md` §14).
  - **Desarrolladores de conectores**: las interfaces PHP de cada capacidad, sus DTO, sus capacidades declarables, y una guía «Cómo escribir un conector» con configuración, fixtures, mock y tests mínimos. La sección de Padrón de `modulo-ciudadania.md` §7.3 recoge el patrón vigente para esa capacidad y sirve de referencia para esta guía, sin anticipar la aprobación de este marco.
- **La especificación OpenAPI es la referencia oficial**, versionada en el repositorio. Un test en el CI la compara con la versión publicada y falla ante un cambio incompatible.

---

## 7. Convenciones

- **Nombres.** Hoy conviven `AdaptadorCitaPrevia`, `AdaptadorGestorExpedientes`, `PadronConectorInterface` y `GeocodificadorInterface`. Propuesta: el contrato se llama por la capacidad con el sufijo `Conector` (`CitaPreviaConector`, `GestorExpedientesConector`, `PadronConector`…) y vive en `Modules/<Módulo>/app/Contracts/`; cada implementación, `<Producto>Conector` (`EpobPadronConector`, `MockCitaPreviaConector`). Se renombra al tocar cada uno, no de golpe.
- **Selección del conector.** Hoy se hace de tres maneras: manifiesto más configuración del sistema (Padrón), `config('prestaciones.gestor_expedientes')` (gestor) y el provider del módulo (Cita Previa). Propuesta: **el manifiesto declara los conectores disponibles y la configuración del sistema activa uno**, igual para todas las capacidades.
- **Errores.** Un conector no lanza excepciones hacia fuera: devuelve un resultado con estado (`ok`, `no_disponible`, `no_configurado`, `rechazado`), como `ResultadoPadron`.
- **Tests mínimos de un conector:** con fixtures del producto real y sin red (`Http::fake()`); mock prohibido en producción; ningún dato personal en el log; y, en los servicios de dominio, que las reglas (VVG, filtro de datos) se aplican aunque el conector «pida» más.

---

## 8. Inventario

Estado al 17 de diciembre de 2026. Cada integración tendrá su ficha con el formato de §9.

| Capacidad | Contrato en el código | Conectores | Entrada | Estado |
|---|---|---|---|---|
| Padrón | `PadronConectorInterface` (Ciudadanía) | Mock; ePob de Madrid (paquete de Madrid) | — | En uso con mock; ePob pendiente de datos de IAM |
| Cita previa | `AdaptadorCitaPrevia` (Agenda) | Mock | Traducida (Madrid, previsible) o nativa | Contrato mínimo; sin endpoint; falta decidir quién lleva la agenda |
| Gestor de expedientes | `AdaptadorGestorExpedientes` (Prestaciones) | `GestorManual` (defecto), `GestorSimulado` | Aviso de resolución (`procesarAviso()`) | Sin gestor real; sin endpoint |
| Geocodificación | `GeocodificadorInterface` | `ninguno`, mock (solo tests), callejero local según configuración | — | Infraestructura vigente; usar `geocodificacion.md` (no mock en otros entornos) |
| Callejero | `ImportadorCallejeroInterface` | Madrid | — | En uso |
| Canales de aviso | Módulo Comunicaciones (`Comunicaciones::avisar`) | Correo real; SMS y WhatsApp simulados | — | Fuera de este marco por ahora; conviene alinearlo |
| HSU de la Comunidad | — | — | Consulta entre administraciones | Pendiente del convenio |
| CIVIS (migración) | — | — | Previsiblemente traducida | Por definir; datos sensibles (§5) |
| VIOMAD | — | — | Alerta externa al buzón de revisión | Requiere base legal y EIPD; datos de VG (§5) |
| Ciudadano360 | — | — | — | Precarga de contacto prevista, no implementada; sin contrato aprobado |
| Carpeta ciudadana | — | — | — | Pendiente |
| Directorio corporativo | — | — | — | Pendiente; puede no existir fuera de Madrid |
| Proveedores externos | — | — | Ficheros | Pendiente |
| INSS, AEAT | — | — | — | Pendiente de diseño |

---

## 9. Formato de ficha de integración

Cada integración se documenta con esta ficha, en este documento o en el del módulo dueño:

- **Capacidad y contrato:** interfaz, versión, servicio de dominio.
- **Salida:** operaciones, con sus DTO.
- **Entrada:** comandos canónicos, modo (nativo o traducido), scope.
- **Capacidades declarables** y qué hace el dominio con cada una.
- **Datos:** campos por nivel (§5) y niveles que exige cada operación.
- **Usuario actuante:** qué tipos admite (§4).
- **Conectores existentes** y dónde viven.
- **Mock:** qué simula y con qué fixtures.
- **Reglas del dominio** que afectan a la integración (VVG, urgencias…).
- **Pendiente.**

---

## 10. Decisiones pendientes

- Cita previa: quién lleva la agenda en Madrid y cómo integra hoy CIVIS (preguntas abiertas del tablero).
- Acreditación del ciudadano en la web: qué niveles se aceptan y qué permite cada uno.
- Niveles de clasificación de datos: lista cerrada y su relación con los perfiles de anonimización.
- Dónde viven los conectores compartidos entre municipios (paquete propio, repositorio aparte).
- Si el módulo Comunicaciones entra en este marco como capacidad `CanalAvisos`.
- Renombrado de los contratos existentes (§7): cuándo y en qué orden.
