# Propuestas de cambio en fuentes protegidas — VIDA 360

Codex no edita `AGENTS.md`, `CLAUDE.md` ni nada bajo `docs/`. Cuando detecte que una fuente protegida está desactualizada, es contradictoria o necesita un cambio, escribe aquí una propuesta. El responsable la revisa con ChatGPT y, si la aprueba, puede editar el documento o encargar a ChatGPT la aplicación del cambio. Una PD pendiente no autoriza a apartarse de la versión vigente: si no es posible seguirla, Codex para y consulta al responsable.

Formato de identificador: `PD-AAAA-MM-DD-NN` (hora de Madrid; `NN` correlativo del día). Reglas vigentes: `AGENTS.md` §1.1. Origen histórico: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md`.

Estados: `pendiente` · `aceptada` · `aceptada con cambios` · `rechazada`. El estado lo cambia el responsable, no Codex. Una propuesta resuelta (aplicada o rechazada) se borra de este fichero: su rastro queda en git, en el commit que la aplicó. Aquí solo quedan las pendientes.

---

## Plantilla

## PD-AAAA-MM-DD-NN

- **Fecha y hora:** AAAA-MM-DD HH:MM (Europe/Madrid)
- **Tarea:**
- **Fichero y sección:**
- **Texto actual (literal):**
- **Texto propuesto:**
- **Motivo:**
- **Estado:** pendiente

---

<!-- Las propuestas nuevas se añaden debajo, de la más antigua a la más reciente. Las resueltas se borran (el historial está en git). -->

## PD-2026-12-10-01

- **Fecha y hora:** 2026-12-10 12:22 (Europe/Madrid)
- **Tarea:** Padrón por conectores, decisión D1 del desarrollador (10 dic 2026): `consulta_basica` y `tramitacion` gestionan la unidad de convivencia desde la ficha, como las relaciones.
- **Fichero y sección:** `docs/roles-consulta-basica-tramitacion.md`, §3.1 (tabla), §3.4 (último párrafo) y §7 (tabla de decisiones).
- **Texto actual (literal):**
  - §3.1: «| Unidad de convivencia | Lectura | Convivientes actuales, como ya muestra la ficha en modo solo lectura |»
  - §3.4: «No edita la unidad de convivencia: su composición pertenece a la pantalla de intervención (`modulo-ciudadania.md` §3.4).»
  - §7: «| Unidad de convivencia | `consulta_basica` solo la ve |»
- **Texto propuesto:**
  - §3.1: «| Unidad de convivencia | Lectura y edición | Convivientes actuales; desde la ficha añade y da de baja miembros, verifica la residencia y, con el Padrón, acepta los convivientes que propone (decisión del 10 dic 2026) |»
  - §3.4: «Gestiona la unidad de convivencia desde la ficha y en el alta, con la misma regla que las relaciones (`CiudadanoPolicy::gestionarConvivencia`, permiso `ciudadano.editar_relaciones`, dentro de su ámbito y con RN-15). La Historia Social sigue cerrada para este rol.»
  - §7: «| Unidad de convivencia | `consulta_basica` y `tramitacion` la gestionan desde la ficha, como las relaciones (10 dic 2026) |»
- **Motivo:** el desarrollador decidió el 10 dic que el alta y la ficha reflejen la convivencia real del momento, porque el Padrón puede ir atrasado. Implementado en `UnidadConvivenciaPanel` (superficie `ficha`) y en `ConvivientesPadron`.
- **Estado:** pendiente

## PD-2026-12-10-02

- **Fecha y hora:** 2026-12-10 12:22 (Europe/Madrid)
- **Tarea:** la misma que PD-2026-12-10-01.
- **Fichero y sección:** `docs/modulo-ciudadania.md` §3.4, párrafos «Dónde se gestiona» y el de `UnidadConvivenciaPanel`.
- **Texto actual (literal):** «**Dónde se gestiona:** la creación y edición de unidades de convivencia y su composición pertenece a la **pantalla de intervención** (módulo Intervención, CiudadanoPage). La gestión de UC requiere criterio profesional porque su composición tiene consecuencias directas en el cálculo de prestaciones económicas.» y, en el párrafo siguiente, «La gestión solo se ofrece en la Historia Social, a quien puede actuar en su centro (RN-15/R1; …) y tiene la policy `update` del titular (…).»
- **Texto propuesto:** «**Dónde se gestiona:** en la Historia Social (pantalla de intervención), con la policy `update` del titular, y desde el 10 dic 2026 también en la ficha del ciudadano y en el alta, con `CiudadanoPolicy::gestionarConvivencia` (la regla de `editarRelaciones`: permiso `ciudadano.editar_relaciones`, ámbito y RN-17). En los dos casos hace falta poder actuar en el centro (RN-15/R1). El plan la enseña en solo lectura. Lo que entra desde el Padrón llega con `fuente = padron` y sin verificar (PAD-7); la verificación de residencia sigue siendo un acto aparte.» Y, en el párrafo del componente, sustituir «La gestión solo se ofrece en la Historia Social […] del titular (…)» por «La gestión se ofrece en la Historia Social (`update`) y en la ficha (`gestionarConvivencia`); en el plan, nunca.»
- **Motivo:** decisión D1 del desarrollador (10 dic 2026). La frase «requiere criterio profesional porque su composición tiene consecuencias directas en el cálculo de prestaciones» queda en tensión con la decisión: se propone quitarla o matizarla (por ejemplo, que lo que pesa en las prestaciones es la composición verificada). Lo decide el desarrollador.
- **Estado:** pendiente

## PD-2026-12-10-03

- **Fecha y hora:** 2026-12-10 12:32 (Europe/Madrid)
- **Tarea:** Padrón por conectores, paso 7.2: sección «Padrón» del guion de pruebas de staging.
- **Fichero y sección:** el guion de pruebas de staging vigente (`docs/guion-pruebas-staging-2026-11.md` según la instrucción; no está en el repositorio). Sección nueva «Padrón».
- **Texto actual (literal):** no existe.
- **Texto propuesto:**

  > ### Padrón (simulado)
  >
  > Staging usa el Padrón simulado (`padron.conector = mock`, migración `2026_12_10_100001`). Para cualquier otro documento, el simulado contesta de forma estable: el 80 % de los documentos «figuran», con titular y convivientes inventados, y el resto no.
  >
  > | Documento | Respuesta del Padrón |
  > |---|---|
  > | `11111111H` | Lucía Romero Gallego, con tres convivientes: Andrés Molina Ortega (`77777777B`), Pablo Molina Romero (`88888888Y`) y Sara Molina Romero (sin documento) |
  > | `22222222J` | Ernesto Vidal Campos, sin convivientes |
  > | `33333333P` | Marta Ibáñez Soler, con Irene Soler Navas (`99999999R`) y un conviviente protegido, que no debe aparecer |
  > | `X1111111G` (NIE) | Amina Benali, con Youssef Benali (`X3333333N`) |
  > | `44444444A`, `Y2222222E` | No figura en el Padrón |
  > | `55555555K` | Más de una persona con ese documento |
  > | `66666666Q` | El Padrón no responde |
  >
  > **Recorrido 1. Alta con convivientes (`11111111H`).** Inicio → Alta de ciudadano/a → buscar por NIF `11111111H` → «Consultar padrón». Comprobar que nombre, apellidos, fecha de nacimiento, sexo y domicilio llegan con la etiqueta «padrón». Guardar. En el paso «Convivientes según el Padrón» salen tres filas sin marcar, con los documentos enmascarados (`****7777B`, `****8888Y`, «Sin documento»). Marcar a Andrés como «Cónyuge» y a Pablo como «Hijo/a», y dejar a Sara sin marcar. Intentar confirmar con una fila marcada y sin «¿Qué es para Lucía?»: lo impide. Confirmar. Comprobar que la ficha de Lucía muestra la unidad de convivencia con Andrés y Pablo «sin verificar» y las dos relaciones, y que Sara no existe en el buscador. Repetir el recorrido con un usuario de `consulta_basica`: también ve el paso de convivientes. Con «Añadir conviviente que no figura en el Padrón» se abre el panel de la unidad de convivencia para añadir a alguien que ya esté en VIDA.
  >
  > **Recorrido 2. Alta de una persona no empadronada (`44444444A`).** Buscar por NIF `44444444A` → «Consultar padrón» → aparece «La persona no figura en el Padrón.» con la lista de motivos (PSH y VVG solo para intervención). Elegir «Otra excepción» y completar el alta. El paso de convivientes no aparece. Con `55555555K` sale el aviso de varios resultados y la misma lista.
  >
  > **Recorrido 3. Consulta desde el panel con el Padrón caído (`66666666Q`).** Dar de alta con «Otra excepción» a una persona con NIF `66666666Q` (en el alta, el Padrón tampoco responde y aparece «Reintentar») y abrirle la Historia Social. En la Historia Social → Unidad de convivencia → «Gestionar UC» → «Consultar convivientes en el Padrón»: aparece «El Padrón no responde ahora mismo.» y nada cambia. Después, con la ficha de Marta (`33333333P`, dada de alta antes), «Consultar convivientes en el Padrón» propone solo a Irene. Comprobar que a una persona dada de alta como VVG no le sale el botón.

- **Motivo:** paso 7.2 de `docs/instrucciones-cli/2026-12-padron-conectores.md`. El guion vive fuera del repositorio o bajo `docs/`, que Claude CLI no edita (punto 2 acordado el 10 dic).
- **Estado:** pendiente

## PD-2026-12-10-04

- **Fecha y hora:** 2026-12-10 13:20 (Europe/Madrid)
- **Tarea:** cierre del Padrón por conectores (`docs/instrucciones-cli/2026-12-padron-conectores.md`, cierre 2).
- **Fichero y sección:** `docs/modulo-integraciones.md` §1 (párrafos «Desacoplamiento total» y «Configuración, no código»), §2 y §6. Nota (18 dic 2026): `docs/modulo-integraciones.md` se borró el 18 dic 2026 y lo sustituye `docs/marco-integraciones.md`, todavía en revisión. Lo que trataban esas secciones está ahora en `docs/marco-integraciones.md` §2 (las cuatro capas), §2.3 (conector) y §7 (convenciones, selección del conector). Al revisar esta PD hay que decidir si sigue haciendo falta y, si es así, adaptarla a la estructura de `docs/marco-integraciones.md`; no se ha cambiado el texto propuesto de Claude CLI.
- **Texto actual (literal):**
  - §1: «El módulo `Ciudadania` llama a `FuenteIdentidadInterface::consultar($nif)` sin saber si detrás hay una llamada REST al padrón municipal o un adaptador mock que devuelve datos ficticios.» y «el adaptador activo para cada integración se configura en `config/integraciones.php`. Cambiar de mock a real es una operación de configuración y despliegue, no de desarrollo.»
  - §2: el bloque `// config/integraciones.php` con los adaptadores `Modules\Integraciones\Adapters\Mock\…` y el párrafo del `IntegracionesServiceProvider`.
  - §6: el árbol del módulo `Integraciones` (`FuenteIdentidadInterface.php`, `Ciudadano360MockAdapter.php`…).
- **Texto propuesto:**
  - §1: «El módulo `Ciudadania` llama a `PadronService::consultar()` sin saber si detrás está el conector SOAP del Padrón de Madrid (ePob/Conecta) o el simulado.» y «**Configuración, no código:** el adaptador activo de cada integración se elige con una clave de `organizacion_configuracion` (`configuracion_sistema()`, editable en el backoffice); los parámetros técnicos y las credenciales van en un `config/*.php` propio con variables de entorno. Cambiar de simulado a real es configuración y despliegue, no desarrollo.»
  - §2, en lugar del bloque y del párrafo del provider:

    > Cada integración vive en el módulo que la usa (no hay módulo `Integraciones` ni `config/integraciones.php`). Patrón: un servicio genérico, que es el único punto de entrada y aplica las reglas de dominio, elige un conector por configuración.
    >
    > | Integración | Clave de selección | Valores | Parámetros | Código |
    > |---|---|---|---|---|
    > | Padrón | `padron.conector` | `mock`, `epob_conecta`; vacío = sin Padrón | `config/padron.php` (`PADRON_EPOB_*`, `PADRON_MOCK_PORCENTAJE_ENCONTRADO`) | `Modules/Ciudadania/app/Services/Padron/` |
    > | Geocodificación | `geocoder.proveedor` | `callejero`, `ninguno` | `config/geocodificacion.php` | `app/Services/Geocodificacion/` |
    >
    > Un conector de prueba (`mock`) nunca se usa con `APP_ENV=production`: el servicio lo trata como «sin configurar» y lo anota en el log. Las demás integraciones del inventario (§3) se diseñarán con el mismo patrón cuando se aborden.
  - §6: sustituir el árbol por una nota: «El módulo `Integraciones` descrito en versiones anteriores no se creó. Cada integración está en su módulo (ver §2).»
- **Motivo:** `config/integraciones.php`, el módulo `Integraciones`, `FuenteIdentidadInterface` y `MockFuenteIdentidad` no existen; las dos últimas se retiraron en el paso 1 del Padrón (10 dic). La geocodificación ya seguía el patrón servicio + proveedor por clave de configuración.
- **Estado:** pendiente

## PD-2026-12-10-05

- **Fecha y hora:** 2026-12-10 13:20 (Europe/Madrid)
- **Tarea:** la misma que PD-2026-12-10-04.
- **Fichero y sección:** `docs/modulo-integraciones.md` §4.1 «Padrón municipal» (entera) y §4.2 «Ciudadano360» (línea «Interfaz»). Nota (18 dic 2026): `docs/modulo-integraciones.md` se borró el 18 dic 2026 y lo sustituye `docs/marco-integraciones.md`, todavía en revisión. El Padrón y Ciudadano360 aparecen ahora en el inventario de `docs/marco-integraciones.md` §8, y cada integración tendrá su ficha con el formato de §9. Al revisar esta PD hay que decidir si sigue haciendo falta y, si es así, adaptarla a la estructura de `docs/marco-integraciones.md`; no se ha cambiado el texto propuesto de Claude CLI.
- **Texto actual (literal):** §4.1 desde «**Interfaz:** `FuenteIdentidadInterface`» hasta «…empadronado con convivientes, empadronado sin convivientes, no empadronado.»; §4.2: «**Interfaz:** `FuenteIdentidadInterface` (segunda implementación de la misma interfaz)».
- **Texto propuesto:**
  - §4.1:

    > **Punto de entrada:** `Modules\Ciudadania\Services\Padron\PadronService::consultar($persona, $tipo, $valor)`. Ningún otro código llama a un conector.
    > **Conectores:** `Modules\Ciudadania\Contracts\PadronConectorInterface` (`consultarPorDocumento`, `identificador`). Hoy: `MockPadronConector` (`mock`) y `EpobConectaPadronConector` (`epob_conecta`, Padrón de Madrid).
    > **Dirección:** VIDA consulta al Padrón (solo lectura).
    > **Propósito:** verificar el empadronamiento, precargar los datos del titular en el alta y proponer sus convivientes.
    > **Proveedor en Madrid:** servicio web SOAP ePob/Conecta (IAM): `login` y `getFamiliaHabitanteByDNI` con `NIVEL = 2`, que en una sola llamada devuelve titular y convivientes (PAD-1). No es una API REST.
    > **Estado:** implementado (10 dic 2026). El conector de Madrid está probado con respuestas grabadas del manual «ePob - Conecta WS v5.1» (`docs/referencia/`); faltan endpoint, credenciales y confirmaciones con IAM (BACKLOG 2.2). Staging y desarrollo usan el simulado.
    >
    > **Respuesta:** `ResultadoPadron` con un estado (`EstadoConsultaPadron`: `encontrado`, `no_encontrado`, `varios_resultados`, `no_disponible`, `no_configurado`), el titular y los convivientes (`HabitantePadron`) y un mensaje para el profesional. Un fallo del conector (caída, tiempo agotado, respuesta ilegible) llega como `no_disponible`: el alta sigue por la lista de excepciones.
    >
    > **Restricciones de seguridad:**
    > - VVG (principio 4.1, PAD-2): `PadronService` rechaza con `LogicException` la consulta de una persona con `es_vvg` o `contexto_alta = vvg` antes de elegir conector y sin dejar log. El alta y el panel de unidad de convivencia tienen además su propia guarda.
    > - Log propio (`storage/logs/padron.log`, 90 días): conector, operación, estado, número de convivientes, tiempo y el hash SHA-256 del documento; nunca el documento, nombres ni direcciones.
    > - Convivientes (PAD-5): los propuestos viajan cifrados en el componente y no se guardan en base de datos, sesión ni log; de los no marcados no queda nada.
    > - Lo que entra desde el Padrón llega con `fuente = padron` y `verificado = false`: el identificador del titular, si no se cambiaron sus datos, y los convivientes confirmados en la unidad de convivencia (PAD-7). Los convivientes protegidos en el Padrón no se enseñan.
    >
    > **Simulado:** determinista por documento (PAD-3). Documentos fijos en `config/padron.php` (`11111111H` con tres convivientes, `22222222J` sin convivientes, `33333333P` con un conviviente protegido, `X1111111G` por NIE, `44444444A` y `Y2222222E` no encontrados, `55555555K` varios resultados, `66666666Q` caído). El resto «figura» en el 80 % de los casos, con personas inventadas pero estables.
  - §4.2: «**Interfaz:** por definir (no reutiliza el contrato del Padrón, que es específico de padrón).»
- **Motivo:** §4.1 describía una API REST y una interfaz que no existen; en Madrid el Padrón es SOAP.
- **Estado:** pendiente

## PD-2026-12-10-06

- **Fecha y hora:** 2026-12-10 13:20 (Europe/Madrid)
- **Tarea:** la misma que PD-2026-12-10-04 (cierre 2, tercera viñeta).
- **Fichero y sección:** `docs/modulo-integraciones.md`, sección nueva «4.1 bis Cómo añadir el conector de otro municipio», detrás de §4.1. Nota (18 dic 2026): `docs/modulo-integraciones.md` se borró el 18 dic 2026 y lo sustituye `docs/marco-integraciones.md`, todavía en revisión. `docs/marco-integraciones.md` §6 prevé una guía «Cómo escribir un conector» para desarrolladores de conectores y dice que esta sección del Padrón es su plantilla. Al revisar esta PD hay que decidir si sigue haciendo falta y, si es así, adaptarla a la estructura de `docs/marco-integraciones.md`; no se ha cambiado el texto propuesto de Claude CLI.
- **Texto actual (literal):** no existe.
- **Texto propuesto:**

  > ### 4.1 bis Cómo añadir el conector de otro municipio
  >
  > 1. **Clase:** `Modules/Ciudadania/app/Services/Padron/Conectores/{Nombre}/{Nombre}PadronConector.php`, que implementa `PadronConectorInterface`:
  >    - `consultarPorDocumento(string $tipo, string $valor): ResultadoPadron`. Recibe el documento ya normalizado (`nif`, `nie` o `pasaporte`) y nunca lanza excepciones: una caída o una respuesta ilegible se devuelve como `ResultadoPadron::noDisponible()`, un tipo de documento que el servicio no admite como `noConfigurado()` con su mensaje, y la ausencia de parámetros también como `noConfigurado()`.
  >    - `identificador(): string`, el valor de `padron.conector`.
  >    - Debe devolver `HabitantePadron` con el documento en el formato de VIDA (DNI de 8 cifras y letra), `sexo` con las claves de `ciudadano.sexo` (`M`, `F`, `D`) y `protegido = true` si el Padrón marca a la persona como protegida.
  > 2. **Registro:** añadir el identificador a `PadronService::CONECTORES`.
  > 3. **Configuración:** una sección propia en `config/padron.php`, con credenciales solo en variables de entorno, y `padron.conector = {identificador}` en el backoffice del entorno.
  > 4. **Fixtures:** respuestas reales anonimizadas, o tomadas del manual del servicio, en `Modules/Ciudadania/tests/Fixtures/Padron/{Nombre}/`: encontrado con y sin convivientes, no encontrado, varios resultados, error del servicio y respuesta ilegible.
  > 5. **Tests mínimos** (`Modules/Ciudadania/tests/Unit/Padron/`, con `Http::fake()`, sin red): un test por estado, el mapeo de campos (documento, nombre, fecha, sexo, dirección, protegido), la caída o el tiempo agotado como `no_disponible`, y que no sale ninguna petición sin configuración. Modelo: `EpobConectaPadronConectorTest` (TF-PAD-11 a 18).
  > 6. **Lo que no hace el conector:** la regla VVG, el log y el cifrado de convivientes los pone `PadronService` o la lista de convivientes; el conector no los repite ni registra datos personales.

- **Motivo:** lo pide el cierre de la instrucción del Padrón.
- **Estado:** pendiente

## PD-2026-12-10-07

- **Fecha y hora:** 2026-12-10 13:20 (Europe/Madrid)
- **Tarea:** la misma que PD-2026-12-10-04.
- **Fichero y sección:** `docs/modulo-ciudadania.md` §7.3 «Integración con el módulo de Integraciones».
- **Texto actual (literal):** «El flujo de alta consume las integraciones de padrón y Ciudadano360 a través de sus interfaces, nunca directamente. Ver `docs/modulo-integraciones.md`.» y «En entornos de desarrollo y pruebas, los adaptadores mock devuelven datos ficticios coherentes que permiten ejercitar el flujo completo sin conexión a sistemas externos.»
- **Texto propuesto:** título «7.3 Padrón en el alta y en la unidad de convivencia», y:

  > El alta consulta el Padrón solo a través de `PadronService` (`docs/marco-integraciones.md` §2.1); con la excepción VVG no se consulta (principio 4.1).
  >
  > 1. **Búsqueda previa y «Consultar padrón»:** según el estado:
  >    - `encontrado`: precarga nombre, apellidos, fecha de nacimiento, sexo y domicilio (marcados «padrón») y pasa al formulario. Si el titular está protegido en el Padrón, avisa «Persona con datos protegidos en el Padrón».
  >    - `no_encontrado`, `varios_resultados`, `no_disponible` y `no_configurado`: muestran su mensaje y la lista de excepciones (PSH y VVG solo para intervención, representante, otra). Con `no_disponible`, además, «Reintentar».
  > 2. **Guardar:** el identificador del titular entra con `fuente = padron` si nombre, apellidos, fecha de nacimiento y documento siguen siendo los del Padrón; si no, con `manual`. Siempre sin verificar.
  > 3. **«Convivientes según el Padrón»** (solo si hay alguno que enseñar), con el componente `ConvivientesPadron`:
  >    - cada conviviente sale sin marcar, con su edad, el documento enmascarado y «¿Qué es para [titular]?», obligatorio para los marcados (tipos de relación activos o «Sin relación de parentesco»);
  >    - se reconoce a quien ya está en VIDA («Ya está en VIDA», «Ya es conviviente») y no aparecen los protegidos;
  >    - al confirmar: alta mínima de los nuevos (datos del Padrón, domicilio del titular, identificador `padron`), miembros con `fuente = padron` y sin verificar, y relaciones con su recíproca;
  >    - «Omitir» no guarda nada;
  >    - «Añadir conviviente que no figura en el Padrón» abre el panel de unidad de convivencia (decisión del 10 dic: el Padrón puede ir atrasado).
  > 4. **Confirmación,** como antes.
  >
  > Desde la ficha y la Historia Social, «Consultar convivientes en el Padrón» (modal de gestión de la unidad de convivencia) hace lo mismo para una persona ya dada de alta con NIF o NIE, nunca VVG.
  >
  > **Quién:** `CiudadanoPolicy::create` y `gestionarConvivencia` (permiso `ciudadano.editar_relaciones`) y RN-15, es decir, intervención, tramitación y consulta básica.
  >
  > En desarrollo y staging, `padron.conector = mock` (documentos de prueba en `config/padron.php`).

- **Motivo:** cierre 2 de la instrucción del Padrón; Ciudadano360 no está implementado y el texto actual remite a interfaces que no existen.
- **Estado:** pendiente

## PD-2026-12-10-08

- **Fecha y hora:** 2026-12-10 13:20 (Europe/Madrid)
- **Tarea:** la misma que PD-2026-12-10-04.
- **Fichero y sección:**
  - `CLAUDE.md` §6 (tabla de instrucciones);
  - `docs/instrucciones-cli/2026-12-padron-conectores.md`, «Tabla de estado»;
  - `docs/codigo-phpdoc.md`.
- **Texto actual (literal):**
  - `CLAUDE.md` §6: no hay fila para la instrucción del Padrón;
  - «Tabla de estado»: la columna «Estado» está vacía;
  - `codigo-phpdoc.md`: «Generado el 2026-06-19 14:03:54 UTC…», con entradas de `FuenteIdentidadInterface` y `MockFuenteIdentidad`.
- **Texto propuesto:**
  - `CLAUDE.md`, nueva fila: «| `2026-12-padron-conectores.md` | Padrón por conectores: `PadronService` genérico con conectores por municipio (`mock` determinista, `epob_conecta` SOAP de Madrid), regla VVG antes de cualquier conector, log sin datos personales, convivientes propuestos en el alta y en la unidad de convivencia (cifrados, solo se guardan los confirmados; decisiones D1 y D2 del 10 dic); 32 tests (TF-PAD-01 a 32). Hecha el 2026-12-10 (pasos 0 a 7; pendiente de confirmar con IAM, BACKLOG 2.2) |»;
  - «Tabla de estado»: «Hecho (10 dic)» en los grupos A a F, y añadir «TF-PAD-31 y 32 (decisiones D1 y D2)» al grupo F;
  - `codigo-phpdoc.md`: regenerarlo o retirarlo. Está desfasado desde junio (387 símbolos) y describe clases que ya no existen.
- **Motivo:** cierre de la instrucción.
- **Estado:** pendiente

## PD-2026-12-10-09

- **Fecha y hora:** 2026-12-10 23:20 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción, paso 0 (DS-2026-12-10-01, D2 y D3).
- **Fichero y sección:** `docs/modulo-encuestas-satisfaccion.md` §8 (tabla de permisos).
- **Texto actual (literal):** columnas «adm_sistema | Supervisión / dirección del centro | Intervención | consulta_basica»; filas «Imprimir hojas | Sí | Sí | Sí | Sí» y «Grabar respuestas (papel o entrevista) | Sí | Sí | Sí | Sí».
- **Texto propuesto:** añadir la columna `tramitacion` (igual que `consulta_basica`); en «Imprimir hojas» y «Grabar respuestas», `adm_sistema` = «No» y `tramitacion` = «Sí». Tras la tabla: «adm_sistema diseña la encuesta; no imprime ni graba.»
- **Motivo:** decisiones D2 y D3 del 10 dic.
- **Estado:** pendiente

## PD-2026-12-10-10

- **Fecha y hora:** 2026-12-10 23:20 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción, paso 0 (DS-2026-12-10-01, punto 0).
- **Fichero y sección:** `docs/modulo-encuestas-satisfaccion.md` (cabecera), `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md` (cabecera y criterios de finalización) y `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md` (todo).
- **Texto actual (literal):** «TF-ENC-01 a TF-ENC-32» y cada «TF-ENC-NN».
- **Texto propuesto:** «TF-ESA-01 a TF-ESA-32» y «TF-ESA-NN».
- **Motivo:** TF-ENC-01 a 40 ya son los tests del encargo profesional (`2026-11-encargo-profesional.md`).
- **Estado:** pendiente

## PD-2026-12-10-11

- **Fecha y hora:** 2026-12-10 23:20 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción, paso 0 (DS-2026-12-10-01, D1 a D3).
- **Fichero y sección:** `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md` pasos 0.1, 5 y 7; `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md` grupo G y TF-ENC-32.
- **Texto actual (literal):** paso 0.1 «suites de Centro, Prestaciones, Actividades y Analítica»; paso 5 «usuarios adscritos al centro activo con `intervencion`, `consulta_basica` o supervisión del centro»; paso 7 «Exportación analítica»; grupo G «TF-ENC-29 a 31».
- **Texto propuesto:** paso 0.1: «revisar la última suite nocturna» (CLAUDE.md, Tests). Paso 5: permisos `encuestas.grabar` (intervencion, consulta_basica, tramitacion, supervision) y `encuestas.gestionar_recogida` (supervision, adm_sistema); adm_sistema no imprime ni graba. Paso 7 y grupo G: «Fuera de alcance: pendiente de la exportación al datalake de analítica» (BACKLOG). En TF-ENC-32, añadir que un usuario de `tramitacion` del centro imprime y graba y que `$admin` no imprime ni graba **[negativo]**.
- **Motivo:** no existe módulo de analítica ni exportación (D1); D2 y D3; CLAUDE.md prohíbe lanzar módulos enteros durante el día.
- **Estado:** pendiente

## PD-2026-12-11-01

- **Fecha y hora:** 2026-12-11 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción, paso 6.
- **Fichero y sección:** `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md`, «Ubicación», y `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md` paso 6.
- **Texto actual (literal):** «`Modules/Centro/tests/Feature/Encuestas/ActivacionTest`» para todo el grupo A; paso 6: «Entrada de menú *Encuestas de satisfacción* solo con la opción activa en el centro activo (o para supervisión de UO superior con algún centro descendiente que la tenga, que solo ve la gestión)».
- **Texto propuesto:** grupo A: «TF-ESA-01 en `Modules/Centro/tests/Feature/Encuestas/ActivacionTest`; TF-ESA-02 y 03 en `Modules/Encuestas/tests/Feature/ActivacionTest`». Paso 6: «… que solo ve la gestión). La supervisión conserva la entrada, que lleva a la gestión, en los centros que tuvieron la opción y conservan folios o grabaciones (TF-ESA-03)».
- **Motivo:** TF-ESA-02 y 03 usan rutas y servicios del módulo Encuestas, y Centro no debe depender de él. Sin la entrada de menú, la gestión que TF-ESA-03 exige tras desactivar la opción solo se alcanzaría escribiendo la URL.
- **Estado:** pendiente


## PD-2026-12-11-02

- **Fecha y hora:** 2026-12-11 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción, revisión tras el recorrido en staging (DS-2026-12-11-01).
- **Fichero y sección:** `docs/modulo-encuestas-satisfaccion.md` RN-10; `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-implementacion.md` paso 4.3 (validaciones); `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md` TF-ENC-14, 20 y 21.
- **Texto actual (literal):**
  - RN-10: «Toda pregunta admite "No sabe / No contesta". Una encuesta se puede grabar aunque tenga preguntas sin responder.»
  - Paso 4.3: «las preguntas sin valor se guardan como NS/NC (RN-10)».
  - TF-ENC-14: «grabar solo `global` → los otros 7 ítems se guardan con `nsnc = true`».
  - TF-ENC-21: «`limpieza` queda NS/NC».
- **Texto propuesto:**
  - RN-10: «… Una encuesta se puede grabar aunque tenga preguntas sin responder, pero al grabarla cada pregunta lleva un valor o NS/NC marcado: una pregunta en blanco en la hoja se graba marcando NS/NC.»
  - Paso 4.3: «cada pregunta de la versión vigente lleva un valor o NS/NC; si falta alguna, se rechaza indicando qué preguntas faltan (DS-2026-12-11-01). En la pantalla, **Continuar** señala cada pregunta sin marcar y no pasa al resumen».
  - TF-ENC-14: «grabar solo `global` → rechazada, con las preguntas que faltan, y el folio sigue pendiente; con NS/NC marcado en las otras 7, se guarda con `nsnc = true` [negativo]».
  - TF-ENC-20: añadir «Con preguntas sin marcar, **Continuar** no pasa al resumen y señala cada una».
  - TF-ENC-21: «`limpieza` hay que marcarla NS/NC (sin marcar se rechaza) y queda NS/NC».
- **Motivo:** en el recorrido de staging, el desarrollador vio que una pregunta sin marcar no distingue «no contestó» de «se olvidó al grabar». Marcar NS/NC explícitamente quita la ambigüedad sin hacer obligatoria ninguna respuesta (NS/NC siempre vale).
- **Estado:** pendiente

## PD-2026-12-11-03

- **Fecha y hora:** 2026-12-11 23:07 (Europe/Madrid)
- **Tarea:** encuestas de satisfacción, cierre (punto 2 de «Cierre» de la instrucción).
- **Fichero y sección:**
  - `docs/modulo-tipo-centro.md`: §2.1 (tabla «Qué contiene»), §4 (tabla de herencia) y §10 (tabla «Configuración»);
  - `docs/modulo-encuestas-satisfaccion.md`: cabecera;
  - `docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md`: «Tabla de estado»;
  - `CLAUDE.md` §6: tabla de instrucciones.
- **Texto actual (literal):**
  - `modulo-tipo-centro.md` §2.1, §4 y §10: no hay fila de encuestas.
  - `modulo-encuestas-satisfaccion.md`: «**Estado:** diseño funcional v1 cerrado. Sin implementar.»
  - Tabla de estado de los tests: la columna «Estado» está vacía en los grupos A a H.
  - `CLAUDE.md` §6: no hay fila de encuestas.
- **Texto propuesto:**
  - §2.1, fila nueva tras «Intervención comunitaria»: «| Encuestas de satisfacción | Si los centros del tipo imprimen y graban la encuesta de satisfacción de VIDA (`usa_encuestas_satisfaccion`; desactivada en todos los tipos al crearla, la activa `adm_sistema`). Se edita en Filament, sección «Encuestas de satisfacción». Desactivarla no borra nada de lo registrado | Sí, por defecto no |».
  - §4, fila nueva tras la de «Roles con cita»: «| Encuestas de satisfacción | Solo tipo | El centro no la cambia (RN-04 de `modulo-encuestas-satisfaccion.md`). Se lee con `ConfiguracionEfectivaCentro` / `Centro::usaEncuestasSatisfaccion()`. Con la opción activa, el menú «Encuestas de satisfacción» aparece y el middleware `encuestas.activas` deja imprimir y grabar; la supervisión conserva la gestión en los centros que tuvieron la opción y guardan folios o grabaciones |».
  - §10, fila nueva tras «Parámetros de la intervención comunitaria»: «| Tipo | Usa las encuestas de satisfacción de VIDA | No (en staging, activa en `ciam` por el seeder de prueba) |».
  - `modulo-encuestas-satisfaccion.md`: «**Estado:** implementado el 2026-12-11 (pasos 0 a 6 y 8). Desviaciones: tests con el prefijo TF-ESA (PD-2026-12-10-10); sin exportación analítica, porque no existe el módulo `Analitica` (paso 7 y grupo G al BACKLOG 3.2, DS-2026-12-10-01 D1); permisos `encuestas.grabar` y `encuestas.gestionar_recogida`, con `tramitacion` y sin que `adm_sistema` imprima ni grabe (PD-2026-12-10-09 y 11); cada pregunta se graba con un valor o NS/NC marcado (DS-2026-12-11-01, PD-2026-12-11-02).» En «Módulos afectados», quitar «`Analitica` (exportación)» o añadir «(aplazado)».
  - Tabla de estado: «Hecho (10-11 dic)» en A a F y en H; en G, «Fuera de alcance: BACKLOG 3.2 (exportación al datalake)».
  - `CLAUDE.md` §6, fila nueva: «| `2026-12-encuestas-satisfaccion-implementacion.md` / `-tests.md` | Encuestas de satisfacción: opción del tipo de centro (`usa_encuestas_satisfaccion`), módulo `Encuestas` con versiones del cuestionario en Filament, hoja impresa con folio, grabación anónima (papel o entrevista; cada pregunta con valor o NS/NC), anulación de folios y gestión de la recogida, permisos `encuestas.grabar` y `encuestas.gestionar_recogida`; tests TF-ESA-01 a 32. Hecha el 2026-12-11 (pasos 0 a 6 y 8; la exportación, paso 7 y grupo G, al BACKLOG 3.2) |».
- **Motivo:** cierre de la instrucción. Lo que pedía su punto 2 sobre la «documentación de la exportación analítica» no se aplica, porque la exportación no se ha hecho.
- **Estado:** pendiente

## PD-2026-12-11-04

- **Fecha y hora:** 2026-12-11 23:20 (Europe/Madrid)
- **Tarea:** consentimientos, paso 0 (DS-2026-12-11-02, decisiones 2, 3, 4, 6 y 7).
- **Fichero y sección:** `docs/modulo-consentimientos.md` §5 (último párrafo), §8 y RN-16; `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md` pasos 0.2, 1.7 y 6.
- **Texto actual (literal):**
  - §5: «Estos datos se editan en el panel de Relaciones de la ficha, con el permiso `ciudadano.editar`.»
  - §8, fila «Editar representación legal»: «Según `ciudadano.editar`».
  - Paso 0.2: «cómo guarda una relación `TieneRelacionesReciprocas`».
  - Paso 1.7: «Con `ciudadano.editar`; auditado.»
  - RN-16: «Lo pueden generar y registrar los profesionales adscritos a ese centro o servicio, y los de UO superiores de las que desciende.»
- **Texto propuesto:**
  - §5 y §8: «… con la regla de las relaciones (`CiudadanoPolicy::editarRelaciones`, permiso `ciudadano.editar_relaciones`).»
  - Paso 0.2: «cómo guarda una relación `CiudadanoRelacion` (la recíproca la crean los hooks del modelo; el trait no existe)».
  - Paso 1.7: «Con `CiudadanoPolicy::editarRelaciones`; auditado.»
  - RN-16, añadir: «Un profesional es de un centro o un servicio cuando la UO de este está en su ámbito (`AmbitoUsuario`: adscripción directa, UO superiores y jerarquía funcional).»
  - Paso 6, añadir: «Abrir HS no se verifica si la historia ya existe (no se crea nada). Los planes de unidad de convivencia no se verifican (no tienen persona titular).»
  - RN-13, añadir: «"Puede ver la Historia Social": `HistoriaSocialPolicy::view` si la persona tiene historia; si no, `historia.leer` y además poder ver a la persona.»
- **Motivo:** decisiones del desarrollador del 11 dic (DS-2026-12-11-02). El panel ya usa `editarRelaciones` y los dos permisos los tienen los mismos roles.
- **Estado:** pendiente

## PD-2026-12-12-01

- **Fecha y hora:** 2026-12-12 00:28 (Europe/Madrid)
- **Tarea:** consentimientos, paso 3 (modelo).
- **Fichero y sección:** `docs/modulo-consentimientos.md` §10; `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md` paso 3.2 y 3.3.
- **Texto actual (literal):**
  - §10: «tipos_consentimiento         id, propietario_type (centro|servicio), propietario_id, …» y «consentimiento_vias          id, tipo_id, via, otorgante».
  - Paso 3.2: «`propietario_type` / `propietario_id` (morph restringido a `Centro` y `Servicio`; usa el morph map del proyecto)».
  - Paso 3.3: «Solo los servicios cambian `estado` de `Consentimiento` (si no hay patrón para impedirlo en el modelo, **pregunta**).»
- **Texto propuesto:**
  - §10 y paso 3.2: «`propietario_type` guarda la clase del modelo (`Modules\Centro\Models\Centro` o `…\Servicio`), como el resto de relaciones polimórficas del proyecto: no hay alias de morph map para centros y servicios, y añadirlos cambiaría lo que ya está guardado en otras tablas (vínculos de documentos, auditoría). El modelo solo admite esas dos clases.»
  - §10: «consentimiento_vias          id, tipo_id, via, otorgante (lo fija la vía: titular de la patria potestad en art. 156 e imposibilidad de comunicación; vacío en la resolución judicial, donde firma quien ella designe)».
  - Paso 3.3: «El modelo valida las transiciones de estado (`EstadoConsentimiento::puedePasarA()`, el patrón de `SolicitudCita`) e impide editar un consentimiento revisado salvo para revocarlo, caducarlo o anularlo; los servicios son los únicos que lo escriben.»
- **Motivo:** el proyecto no tiene morph map para centros y servicios (solo Comunitaria define alias, para sus modelos). Para el estado sí hay patrón: el de `SolicitudCita`.
- **Estado:** pendiente


## PD-2026-12-12-02

- **Fecha y hora:** 2026-12-12 01:49 (Europe/Madrid)
- **Tarea:** consentimientos, paso 5 (servicios).
- **Fichero y sección:** `docs/modulo-consentimientos.md` §4.3, §4.5, §6.3 y §8; `docs/instrucciones-cli/2026-12-consentimientos-implementacion.md` pasos 5.3, 5.4 y 8.
- **Texto actual (literal):**
  - §8, fila «Ver consentimientos de la persona»: «Sí, su ámbito» (intervención); y bajo la tabla: «Ver los consentimientos de una persona no depende del propietario: un profesional con acceso a la persona ve los de todos los centros y servicios (salvo reservados)».
  - Paso 8: «Permisos nuevos: los que necesite la tabla de §8 del diseño».
  - §4.3, resolución judicial: «Quien designe la resolución».
  - §6.3: «"Registrar consentimiento existente": sin código».
  - Paso 5.4: «HS cerrada en tipos `vigencia_hasta_cierre_hs` → `caducado`».
  - Paso 5.5.3: «`requiere_renovacion` → `cumple_con_aviso` dentro de `dias_gracia` desde la fecha del cambio (cumpleaños umbral, fin de la relación o publicación de una versión que exige renovar)».
- **Texto propuesto:**
  - §8, bajo la tabla: «Ve los consentimientos de una persona quien la tiene en su ámbito (la UO de su Historia Social o la de un plan en curso), sea o no el propietario, y el personal del centro o servicio propietario. La consulta libre de una persona de fuera del ámbito no basta. Revisar, revocar y anular siguen la misma regla además de su permiso. Para generar basta con poder ver a la persona (el propietario puede atender a alguien cuya Historia Social está en otro centro).»
  - Paso 8: «Permisos `consentimientos.generar` (adm_sistema, intervencion, consulta_basica), `consentimientos.revisar` (adm_sistema, intervencion) y `consentimientos.anular` (adm_sistema, supervision); tramitacion no genera (DS-2026-12-12-01). El autor anula el mismo día si además puede revisar: consulta_basica genera, pero no anula.»
  - §4.3: «Resolución judicial: firma quien designe la resolución, que tiene que estar registrado en VIDA como persona (el bloque de firma se imprime con su nombre y documento). No se guarda texto libre con el nombre de quien firma.»
  - §6.3: «sin código impreso: VIDA asigna uno interno para agrupar la hoja (varios hermanos) y revisarla de una vez. Los resultados se registran con los apartados de la versión publicada.»
  - Paso 5.4: «… → `caducado`, con `vigente_hasta` el día en que corre el mantenimiento (la Historia Social no guarda la fecha de cierre).»
  - Paso 5.5.3: «Una versión que exige renovar deja los firmados con versiones anteriores en `cumple_con_aviso` durante `dias_gracia` y después en `no_cumple`, sea cual sea el efecto del cambio de otorgante del tipo: es una decisión expresa de adm_sistema al publicar.»
- **Motivo:** con «acceso a la persona» por `CiudadanoPolicy::view`, la consulta libre daría acceso a cualquier profesional de otro distrito, en contra de «su ámbito» de la tabla y de TF-CON-42 (`$tsNorte`). Lo demás son huecos del diseño resueltos al implementar; la PD los deja escritos.
- **Estado:** pendiente


## PD-2026-12-12-03

- **Fecha y hora:** 2026-12-12 22:22 (Europe/Madrid)
- **Tarea:** consentimientos, cierre (documentación).
- **Fichero y sección:** `docs/modulo-ciudadania.md` §3.3; `docs/modulo-documentos.md`; `docs/modulo-centros.md`; `docs/modulo-requisitos.md` (nuevo); `docs/modulo-consentimientos.md` (línea de estado); `CLAUDE.md` §6.
- **Texto actual (literal):** — (el cierre de la instrucción pide estos cambios; Claude CLI no edita esos ficheros).
- **Texto propuesto:**
  - `modulo-ciudadania.md` §3.3: «Implicaciones funcionales de representación: `progenitor`, `tutor_legal`, `curador_representativo`, `curador_asistencial`, `defensor_judicial` y `guardador_hecho`; el `representante` voluntario no otorga consentimientos. Curatela, defensor judicial y guarda de hecho llevan `alcance_representacion` (ámbitos: datos, imagen, atención psicológica, actividades, intervención social, económico): sin alcance no hay representación (RN-11). Un progenitor se presume titular de la patria potestad salvo que la relación tenga la patria potestad limitada (motivo y documento opcional). La tutela de entidad pública se registra en la ficha (órgano, fechas, documento).»
  - `modulo-documentos.md`: «Cada tipo de consentimiento crea su tipo documental (`consentimiento_{centro|servicio}_{id}_{codigo}`, familia «aportado por el ciudadano», versiones conservadas) para el escaneo firmado, el soporte de la vía y el documento de la revocación. Otros módulos pueden **quitar** acceso a un documento con una `RestriccionDocumento` (etiqueta `documentos.restricciones`), el reverso de `AccesoDocumentoAdicional`: así se cierra el escaneo de un consentimiento reservado a quien no ve la Historia Social del titular.»
  - `modulo-centros.md`: «Los centros y los servicios pueden ser propietarios de tipos de consentimiento (RN-16 de consentimientos): los generan y registran sus profesionales y los de las UO superiores.»
  - `modulo-requisitos.md` (nuevo, breve): «Motor transversal de requisitos de acción. Acciones: abrir historia, crear plan, inscribir en actividad, dar cita, registrar atención, derivar. Ámbitos: global, tipo de centro, centro, tipo de plan, actividad; condición opcional (edad, medida de apoyo…). Niveles: bloqueante, salvable (con justificación, guardada y vinculada a lo creado) y aviso. Cada servicio verifica dentro de su transacción y antes de crear nada (`VerificadorRequisitos::exigir`); las pantallas enseñan antes el resultado con `<x-requisitos::resultado>` y el trait `VerificaRequisitos`. Un tipo de requisito implementa `TipoRequisito` (clave, `aplicaEnContexto`, `evaluar`, `descripcion`) y se registra en `RegistroTiposRequisito`; hoy existe `consentimiento_vigente`. `RequisitosDePersona` da los requisitos de una persona en sus centros (tarjeta de la ficha). Configuración: `RequisitoAccionResource`, solo adm_sistema.»
  - `modulo-consentimientos.md`, línea de estado: «Implementado el 2026-12-12 (pasos 0 a 9). Desviaciones: PD-2026-12-12-01 y 02; cuatro tipos del CIAM y no siete (DS-2026-12-12-02); el requisito de crear plan de la demo va sobre «Plan Psicológico» (no hay «PIA infantil»); la bandeja de citación no enseña la previa (BACKLOG).»
  - `CLAUDE.md` §6, filas nuevas: «`2026-12-consentimientos-implementacion.md` / `-tests.md` | Consentimientos y motor de requisitos: representación legal, módulo `Requisitos`, tipos por centro o servicio con texto versionado, generación de la hoja con código, registro de lo firmado, revisión, revocación y anulación, enganche en seis acciones, tarjeta de la ficha, pendientes, reservados y datos del CIAM; TF-CON-01 a 47. Hecha el 2026-12-12».
- **Motivo:** el cierre de la instrucción pide actualizar estos documentos; son fuentes protegidas.
- **Estado:** pendiente


## PD-2026-12-12-04

- **Fecha y hora:** 2026-12-12 23:50 (Europe/Madrid)
- **Tarea:** iniciales de la persona protegida al pedir acceso (DS-2026-12-12-03).
- **Fichero y sección:** `CLAUDE.md` §3 («Colectivos protegidos»); `docs/principios-vida360.md` (principio de los colectivos protegidos).
- **Texto actual (literal):** «**Colectivos protegidos:** no son accesibles fuera de la Unidad Orgánica responsable salvo aprobación explícita de un responsable de la UO.»
- **Texto propuesto:** añadir: «Donde se pide el acceso (buscador, cabecera enmascarada y su modal) se muestran las iniciales de la persona junto a «Persona con protección especial», para confirmar a quién se pide (DS-2026-12-12-03). En los listados de otras personas (relaciones, convivientes, agenda, bandejas) no se muestra nada de ella.»
- **Motivo:** es una excepción acotada a una restricción de dominio crítica; tiene que constar en la fuente.
- **Estado:** pendiente


## PD-2026-12-13-01

- **Fecha y hora:** 2026-12-13 00:55 (Europe/Madrid)
- **Tarea:** rediseño de la portada, paso 4 y cierre (P10, P6, P8).
- **Fichero y sección:** `docs/design-system/README.md` (§ Backgrounds & textures, § Imagery); `docs/design-system/SKILL.md` (regla «No gradients… no decorative SVGs…»); `docs/modulo-usuarios-permisos.md` (pantalla de acceso); `docs/decisiones-pendientes.md`.
- **Texto actual (literal):** — (la instrucción pide estos cambios; Claude CLI no edita esos ficheros).
- **Texto propuesto:**
  - README § Backgrounds & textures: mantener «no illustrations behind text» y añadir: «The login page and pages outside the application (technical documentation, design system, architecture) may carry one flat illustration in its own block.»
  - README § Imagery, párrafo nuevo «Illustrations»: «Flat illustrations are allowed only on the login page and on pages outside the application, never on the operational surface or in Filament. Own SVG, token colours only, flat shapes with no gradients or shadows, never behind text, appropriate `alt` (empty when decorative). Reference: `public/images/portada/barrio.svg`.»
  - SKILL.md, en la regla «No gradients… no decorative SVGs…»: «Exception: flat illustrations on the login page and on pages outside the application, with the conditions above. Still forbidden on the operational surface and in Filament.» Y, en los colores de tema: «`accent` (terracota) es color de tema: `bg-accent-subtle` y `text-accent-emphasis` para etiquetas de acento.»
  - `modulo-usuarios-permisos.md`, pantalla de acceso: «Portada en cuatro bandas: cabecera (marca, «Documentación», «GitHub»), presentación con la tarjeta de acceso (en móvil, la tarjeta primero), banda con «Software libre», «Documentación técnica» y, con `APP_DEMO=true`, «Sobre esta demo», y pie. El repositorio y las cuatro entradas de documentación están en `config/vida.php` (`portada.repositorio_url`, `portada.documentacion`): una entrada sin URL sale como texto con «Próximamente». La etiqueta de entorno sale de `APP_ENV_LABEL` (en la demo, «Demo»). El formulario no cambia.»
  - `decisiones-pendientes.md`: P1–P11 de la portada, decididas el 13 dic 2026 (Delegado Digital); DS-2026-12-13-01 para la fuente, los colores de la ilustración y el color `accent`.
  - **Nota de revisión documental (20 dic 2026):** `docs/decisiones-pendientes.md` se retira. Esta parte de la propuesta no se aplica a ningún nuevo inventario: son decisiones ya tomadas, registradas en las fuentes de la portada y en DS; las demás partes de la PD siguen pendientes.
- **Motivo:** el paso 4 y el cierre de la instrucción piden actualizar estos documentos; son fuentes protegidas.
- **Estado:** pendiente


## PD-2026-12-13-02

- **Fecha y hora:** 2026-12-13 17:10 (Europe/Madrid)
- **Tarea:** planes, fichas y escalas configurables, paso 0.
- **Fichero y sección:** `docs/evolucion-planes-fichas-escalas.md` §3.1 (tabla), §7 y §9 (D2, D9, D10); `docs/instrucciones-cli/2026-12-configuracion-ciam-demo.md` («Contexto»).
- **Texto actual (literal):**
  - §3.1: «`completo` para los tipos que ya existen; `referencia` para los nuevos»; §9 D2: «Los tipos de plan existentes conservan `completo`; los nuevos nacen con `referencia`».
  - §9 llega a D9 («La interpretación del total es opcional si hay interpretación por sección»); §7 no tiene §7.3. Las instrucciones citan «diseño §7.3, D9» para la valoración profesional y «D4, D10» en el paso 2.4.
  - Las dos instrucciones citan `docs/analisis-documentos-ciam-2026-12.md` y `docs/plan-demo-ciam-2026-12-21.md`, que no están en el repositorio.
- **Texto propuesto:**
  - §3.1: «`referencia` para todos, también los que ya existen»; D2: «Todos los tipos de plan, también los existentes, imprimen solo la referencia de las valoraciones (los existentes son de prueba)».
  - §7.3 nuevo, «Valoración profesional del pase»: obligatoria para completar un pase de cualquier escala (al menos 20 caracteres), inmutable una vez completado, distinta de las notas, se muestra antes que las puntuaciones y nunca se imprime en el documento del plan. La escala sustenta la valoración, no la sustituye. D10: «El documento del plan no imprime la valoración profesional del pase». La interpretación del total opcional pasa a llamarse como corresponda sin chocar con la D9 que citan las instrucciones.
  - Subir los dos documentos citados o quitar la referencia.
- **Motivo:** DS-2026-12-13-02 (respuestas 1 y 2): se siguen las instrucciones. Además, el registro real del pase (`vida/Modules/Intervencion/app/Services/Actuaciones/PaseEscalaService.php:35`) no calculaba secciones ni interpretación; pasa a hacerlo (DS-2026-12-13-02, respuesta 3), y el formulario donde se completa es `RegistrarEscalaPage`, no `HerramientaEscala` (respuesta 4). `docs/modulo-escala.md` debería decirlo.
- **Estado:** pendiente

## PD-2026-12-13-03

- **Fecha y hora:** 2026-12-13 (Europe/Madrid)
- **Tarea:** planes, fichas y escalas configurables, paso 4.
- **Fichero y sección:** `docs/modulo-escala.md` §2.3, §3.1, §5 y §6 («Subescalas con interpretación independiente»).
- **Texto actual (literal):**
  - §6: «**Subescalas con interpretación independiente.** No se implementa en esta fase. […] Si en el futuro surge la necesidad, el campo podría extenderse con un subobjeto `por_seccion`.»
  - §5: «Tabla editable de rangos: `desde`, `hasta`, `etiqueta`, `codigo`.»
  - §2.3: «Los rangos deben cubrir sin huecos el rango completo de scores posibles del instrumento.»
- **Texto propuesto:**
  - §2.3: formato con `tono` opcional (favorable, neutro, atención, alerta) y `por_seccion` `{sección: {modo: absoluto|porcentaje, rangos}}`; los rangos del total son opcionales si hay interpretación por sección; en porcentaje, de 0 a 100 sobre la puntuación máxima de la sección (suma del valor máximo de cada ítem por su peso), redondeo al entero con medios hacia arriba.
  - §3.1: columnas `interpretaciones_seccion` (json, foto por sección al completar: código, etiqueta, tono y porcentaje) y `valoracion_profesional` (text cifrado, obligatoria para completar, al menos 20 caracteres, inmutable).
  - §5: tono en los rangos y bloque «Interpretación por sección».
  - §6: «Subescalas con interpretación independiente: implementado (diciembre 2026, `por_seccion`)».
- **Motivo:** paso 4 de `2026-12-planes-fichas-escalas-implementacion.md`, hecho; el documento del módulo describe todavía el formato anterior.
- **Estado:** pendiente

## PD-2026-12-13-04

- **Fecha y hora:** 2026-12-13 (Europe/Madrid)
- **Tarea:** planes, fichas y escalas configurables, cierre (pasos 1 a 5 hechos).
- **Fichero y sección:** `docs/modulo-intervencion.md` (tipo de plan y fichas), `docs/evolucion-planes-fichas-escalas.md` (cabecera de estado), `CLAUDE.md` §6 (tabla de instrucciones). `docs/modulo-escala.md`, en PD-2026-12-13-03.
- **Texto actual:** `modulo-intervencion.md` no describe la configuración del documento, la periodicidad por defecto ni los instrumentos del tipo de plan, ni el tipo de campo `seleccion_multiple`; el diseño no tiene estado; `CLAUDE.md` §6 no tiene fila para esta instrucción.
- **Texto propuesto:**
  - `modulo-intervencion.md`, tipo de plan: «Documento y seguimiento» (`titulo_documento`, `rotulo_diagnostico`, `valoraciones_en_documento` completo/referencia/ninguno, `escalas_en_documento` no/resultado, `periodicidad_defecto`) e «Instrumentos de valoración» (`tipo_plan_fichas_recomendadas` y `tipo_plan_escalas_recomendadas`, ordenadas y auditadas; solo fichas de valoración y escalas activas; recomiendan, no obligan). En el plan, bloque «Instrumentos recomendados para este plan» junto al diagnóstico (`InstrumentosPlanService`, policy de la Historia Social) y escalas recomendadas en el seguimiento de la entrevista. Las notas de las fichas no se imprimen nunca.
  - `modulo-intervencion.md`, fichas: tipo de campo `seleccion_multiple` (valor `{"seleccion": [...], "otro": ?string}`, «Otros» = `__otro__`).
  - Diseño: «Estado: implementado el 2026-12-13. Desviaciones: D2 para todos los tipos (DS-2026-12-13-02); la valoración profesional (D9 y D10 de las instrucciones) también se exige en el modelo y va cifrada; la fecha de la ficha en el bloque es la de su valoración o, sin ella, la de registro.»
  - `CLAUDE.md` §6: fila «`2026-12-planes-fichas-escalas-implementacion.md` / `-tests.md` — Planes, fichas y escalas configurables: documento y periodicidad del tipo de plan, selección múltiple, interpretación por sección con tono, valoración profesional del pase e instrumentos recomendados; 35 tests (TF-PFE-01 a 35). Hecha el 2026-12-13».
- **Motivo:** cierre de la instrucción (apartado «Cierre», 2).
- **Estado:** pendiente


## PD-2026-12-13-05

- **Fecha y hora:** 2026-12-13 22:40 (Europe/Madrid)
- **Tarea:** `2026-12-configuracion-ciam-demo.md`, cierre, punto 2.
- **Fichero y sección:** `docs/seeders.md`. Hay dos cambios:
  - una sección nueva, «Configuración del CIAM (`database/seeders/Ciam/`)», antes de «Otros seeders del core»;
  - dos líneas más en «Seeders de prueba (tipo c, a mano, nunca en producción)».
- **Texto actual (literal):** en «Seeders de prueba», la línea `` - `Database\Seeders\Demo\AgendaCentroPruebaSeeder`: datos de prueba de la agenda del centro en staging (etiqueta `TEST_CIAM`). ``
- **Texto propuesto:**

  > ## Configuración del CIAM (`database/seeders/Ciam/`)
  >
  > ### `ConfiguracionCiamSeeder`
  > Configuración del tipo de centro `ciam`, solo datos:
  > - 11 prestaciones (`PrestacionesCiam`);
  > - las escalas E-EIIM (activa) y CMGB-Interseccional (inactiva), en `EscalasCiam`;
  > - 26 fichas de valoración (`FichasCiam`, con los campos de `CamposFicha`);
  > - 8 tipos de plan (`TiposPlanCiam`), con objetivos, indicadores e instrumentos recomendados.
  >
  > Todo se ofrece en el tipo CIAM. Sin el tipo `ciam`, avisa y no hace nada.
  >
  > Es idempotente: busca por código (prestaciones, escalas, fichas) o por `slug` (tipos de plan) y no toca lo que ya existe. Los objetivos y los instrumentos se añaden solo si el tipo no tiene ninguno. El `pia` existente se renombra a «PIA · Área social» solo mientras siga llamándose «PIA» (DS-2026-12-13-03).
  >
  > No corre en producción (`SoloFueraDeProduccion`). Se lanza a mano: `php artisan db:seed --class='Database\Seeders\Ciam\ConfiguracionCiamSeeder'`. Tipo (b).
  >
  > En «Seeders de prueba», debajo de `AgendaCentroPruebaSeeder`:
  > - `Database\Seeders\Demo\Ciam\DemoCiamSeeder`: datos de la demo del CIAM (etiqueta `TEST_CIAM`, claves `ciam_demo.*`). Crea la psicóloga infantil y las escenas de Carmen y Mario, Lucía, Inés, Rosario y Nerea.
  >   - Cada paso se da en su fecha y con los servicios de la aplicación.
  >   - Es idempotente y no corre en producción. `CIAM_DEMO_DRY_RUN=1` simula y deshace.
  >   - La contraseña de la usuaria nueva sale de `DEMO_CIAM_PASSWORD`.
  >   - Necesita antes `ConfiguracionCiamSeeder` y el mundo «Prueba CIAM».
  > - `Database\Seeders\Demo\Ciam\DemoCiamConsentimientosSeeder`: Alba, con la autorización de su madre y su PIA infantil.
  >   - Se lanza después de `DemoCiamSeeder`, **desde la copia de staging y como www-data**, porque guarda la hoja en la custodia de documentos (igual que `ConsentimientosPruebaSeeder`).
- **Motivo:** el cierre de la instrucción pide documentar los dos seeders: entornos, idempotencia y que no corren en producción.
- **Estado:** pendiente

## PD-2026-12-13-06

- **Fecha y hora:** 2026-12-13 22:40 (Europe/Madrid)
- **Tarea:** `2026-12-configuracion-ciam-demo.md`, cierre, punto 3.
- **Fichero y sección:** `docs/guion-demo-ciam-2026-12-21.md` (nuevo).
- **Texto actual (literal):** no existe.
- **Texto propuesto:** este guion no sale de `docs/plan-demo-ciam-2026-12-21.md` §4.2, porque ese documento no está en el repositorio (DS-2026-12-13-03, 4). Está hecho a partir de las escenas cargadas, con Carmen primero. Conviene revisarlo contra el §4.2.

  > # Guion de la demo del CIAM — 21 de diciembre de 2026
  >
  > Staging (https://vida.kansa.app). Las contraseñas están en `SESSION.md`. Todas las personas son ficticias.
  >
  > **1. Carmen llega al CIAM** (en directo). Personas: Carmen Ruiz Dorado y su hijo Mario.
  > - **aux1.ciam** (recepción) busca a Carmen por nombre o por NIF: ya existe. La ficha básica es suya y no ve la Historia Social.
  > - **ts1.ciam** abre la Historia Social, que es la misma del CSS Entrevías:
  >   - ve el PISO de ts1.css, el seguimiento de octubre (miedo a la expareja, información sobre el CIAM), la unidad de convivencia con Mario y la ficha sociodemográfica: no hay que repetir datos;
  >   - abre el **PIA · Área social** desde el CIAM.
  > - Qué enseñar: una sola historia por persona, y que cada centro trabaja con su plan.
  >
  > **2. Lucía y Alba, el recorrido completo** (sin teclear).
  > - **psicologa.ciam**, en la Historia Social de Lucía:
  >   - valoraciones social, de la relación y emocional;
  >   - E-EIIM del 2 de septiembre y del 9 de diciembre: los ejes A, C y D suben, cada pase con su valoración profesional;
  >   - plan de seguridad firmado; PIA social (ts1.ciam) y psicológico (psicóloga) con equipo.
  > - El documento del PIA psicológico muestra las valoraciones por referencia y el resultado de la escala.
  > - **psicologa.infantil.ciam**, en la historia de Alba: la autorización de atención psicológica firmada por su madre y el PIA infantil activo.
  > - Qué enseñar: el equipo multidisciplinar, los instrumentos, los consentimientos y la protección (desde el CSS no se ve a Lucía).
  >
  > **3. Nerea, el consentimiento que falta.** Usuaria: **psicologa.infantil.ciam**.
  > - Intenta abrir el PIA infantil de Nerea (14 años): el requisito lo impide porque falta la autorización de los progenitores.
  > - Si se quiere, se intenta inscribirla en una actividad: ahí el requisito es salvable con justificación.
  > - Qué enseñar: los requisitos de acción.
  >
  > **4. Inés, medir para acompañar.** Usuaria: **psicologa.ciam**.
  > - E-EIIM pre (agosto) y post (diciembre).
  > - PIA de malestares trimestral con su seguimiento de noviembre.
  > - Grupo «Cuerpo, cuidados y malestar», con seis sesiones celebradas.
  > - En Encuestas, la hoja del grupo grabada.
  > - Qué enseñar: escalas, actividades y encuestas de satisfacción.
  >
  > **5. Rosario, variedad de PIA.** Usuaria: **psicologa.ciam**.
  > - Valoración de duelo y PIA de familiares, con la trabajadora social en el equipo.
  > - Qué enseñar: los tipos de plan del CIAM sin lógica específica.
- **Motivo:** el cierre de la instrucción pide el guion.
- **Estado:** pendiente


## PD-2026-12-14-01

- **Fecha y hora:** 2026-12-14 11:58 (Europe/Madrid)
- **Tarea:** correcciones de los informes de calidad del 11 al 14 dic (`docs/instrucciones-cli/grok/2026-12-correcciones-informes-11-14.md`), tarea 1, commit 1.1.
- **Fichero y sección:** `docs/instrucciones-cli/2026-09-demo-ciam-aditivo.md` § «5.2 Personal (10 personas, todas mujeres, adscritas a la UO del CIAM)», tabla de usuarios (L266 a L277).
- **Texto actual (literal):** la cabecera es `| Puesto | Cargo (crear si no existe) | Roles | Usuario / correo | Contraseña |`, y cada fila lleva en la última columna la contraseña de la cuenta. No se copian aquí las filas para no volver a escribir las contraseñas en el repositorio.
- **Texto propuesto:** quitar la columna «Contraseña» (cabecera, separador y la última celda de las diez filas) y añadir debajo de la tabla: «Las contraseñas no van en el repositorio: el constructor del mundo las lee del fichero local `vida/database/seeders/worlds/credenciales-demo.json` (ignorado por git) y, si a un usuario le falta, la genera, la guarda allí y la muestra una vez.»
- **Motivo:** el repositorio es público y la tabla publica las contraseñas de las cuentas del mundo «Prueba CIAM» de staging. Desde la tarea 1, los mundos YAML no admiten `password` (`DemoWorldLoader`) y las contraseñas salen del fichero local (`Database\Seeders\Demo\CredencialesDemo`). Hasta la recarga limpia de los datos que hará Francisco, esas contraseñas siguen sirviendo en staging. La instrucción dice que Francisco no ha decidido qué hacer con la tabla.
- **Estado:** pendiente


## PD-2026-12-14-02

- **Fecha y hora:** 2026-12-14 11:58 (Europe/Madrid)
- **Tarea:** correcciones de los informes de calidad del 11 al 14 dic (`docs/instrucciones-cli/grok/2026-12-correcciones-informes-11-14.md`), tarea 1, commits 1.1 y 1.4.
- **Fichero y sección:** `docs/seeders.md` (orden de `DatabaseSeeder`, L48 y L51; L83; § «`UsuariosSeeder`», L396 a L399) y `docs/puesta-en-produccion.md` (§7, L133 y la fila «Usuarios de desarrollo» de la tabla, L174; §8, punto 1, L182).
- **Texto actual (literal):**
  - `docs/seeders.md` L48: «22. UsuariosSeeder                  (4 usuarios de desarrollo)»; L51: «No crea el usuario admin directamente: los usuarios de desarrollo los crea `UsuariosSeeder` (paso 22).»; L83: «No llama a `UoSeeder`, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `IntervencionSeeder` ni `UsuariosSeeder`, que crean datos de ejemplo o de desarrollo.»; § «`UsuariosSeeder`»: «**4 usuarios de desarrollo** con credenciales conocidas: `admin@vida.local` (`adm_sistema`), `supervisor@vida.local` (`supervision` + `adm_usuarios`), `intervencion@vida.local` (`intervencion`) y `consulta@vida.local` (`consulta_basica`). Tipo (c). Solo `DatabaseSeeder`; el primer `adm_sistema` de producción se crea a mano (`docs/puesta-en-produccion.md` §8).»
  - `docs/puesta-en-produccion.md` L133: «… `DatabaseSeeder`, `UsuariosSeeder`, `UoSeeder`, …»; L174: «| Usuarios de desarrollo | c | `UsuariosSeeder` | nunca | Contraseñas conocidas |»; L182: «1. Crear el primer usuario `adm_sistema` con `php artisan tinker` como `www-data` (el modelo cifra la contraseña con el cast `hashed`), con `debe_cambiar_contrasena = true`.»
- **Texto propuesto:**
  - `docs/seeders.md`: quitar el paso 22 y la línea de L51; en L83, quitar «ni `UsuariosSeeder`» (dejar «… `DocumentosSeeder` ni `IntervencionSeeder`, …»); sustituir § «`UsuariosSeeder`» por: «### Usuarios (sin seeder) — Ningún seeder crea usuarios con contraseña. El administrador inicial de cualquier entorno se crea con `php artisan vida:crear-admin` (pide correo, nombre y contraseña, o la genera con `--generar` y la muestra una vez; asigna `adm_sistema`; se niega si el correo ya existe). Los usuarios de desarrollo y de demo salen de los mundos (`demo:reset`, `demo:load`), con las contraseñas del fichero local `database/seeders/worlds/credenciales-demo.json`, ignorado por git.»
  - `docs/puesta-en-produccion.md`: en L133, quitar `UsuariosSeeder` de la lista y añadir al final «Los constructores de mundos de demo (`demo:reset`, `demo:load`, `DemoCiamSeeder`) también se niegan, y la página «Entornos Demo» de Filament no aparece.»; quitar la fila L174; L182: «1. Crear el primer usuario `adm_sistema` con `sudo -u www-data php artisan vida:crear-admin` (pide correo, nombre y contraseña, o `--generar`); queda con `debe_cambiar_contrasena = true`.»
- **Motivo:** la tarea 1 retira `UsuariosSeeder` (sus contraseñas estaban escritas en el código de un repositorio público) y crea el comando `vida:crear-admin` (`vida/app/Console/Commands/CrearAdminCommand.php`), que funciona también en producción.
- **Estado:** pendiente

## PD-2026-12-14-03

- **Fecha y hora:** 2026-12-14 21:56 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid (`grok/2026-12-separacion-municipio-madrid.md`), tarea 1.3.
- **Fichero y sección:** `docs/puesta-en-produccion.md`, §7 (L135 a L141), §7.1 (tabla, filas L150 a L152, L154, L157, L161, L162 y L164) y §8, puntos 2 y 3 (L183 y L184).
- **Texto actual (literal):**
  - L141: «Las dos cargas desde fuentes oficiales (catálogos oficiales; barrios y secciones censales) sí actualizan desde la fuente.»
  - L150: «| Configuración global (nombre de la organización, municipio…) | a | `OrganizacionSeeder` → `ConfiguracionSeeder` | seeder; revisar en «Configuración del sistema» | …»
  - L151: «| Colectivos protegidos y SAMUR Social | a | `OrganizacionSeeder` | …»
  - L152: «| Distritos, barrios y secciones censales de Madrid | a | `OrganizacionSeeder` (y las migraciones) | …»
  - L154: «| UO raíz, con `nombre_organizacion` | a | `UnidadOrganizativaRaizSeeder` (solo si no hay ninguna UO) | …»
  - L157: «| Catálogos del sistema (incluido `centro.tipo`) | a | `CatalogosSistemaSeeder` | …»
  - L161, L162 y L164: los 13 tipos de centro base, los tipos de plan y las 113 prestaciones, de tipo (a), con `TiposCentroSeeder`, `TipoPlanSeeder` y `PrestacionesSeeder`.
- **Texto propuesto:**
  - §7, tras el bloque de L138, añadir: «`DatosInicialesSeeder` no trae nada de un municipio concreto. Con solo él **no hay UO, tipos de centro, tipos de plan ni prestaciones**: no se pueden crear centros ni abrir planes hasta cargar el paquete del municipio o configurarlos en el backoffice. Para Madrid, después de `vida:crear-admin`: `sudo -u www-data php artisan db:seed --class='Database\Seeders\Municipios\MadridSeeder' --force` (provisional; desde la fase 2 de la separación, `vida:municipio:cargar madrid`).» En L141, «barrios y secciones censales» pasa a ser parte del paquete del municipio.
  - §7.1: nueva columna o nota «municipal» para las filas de Madrid, que pasan a tipo (b) con origen «paquete del municipio (hoy `MadridSeeder`)»: SAMUR Social (separado de los colectivos protegidos, que siguen en `OrganizacionSeeder`); distritos, barrios y secciones (ya sin «y las migraciones»); UO raíz; el grupo `centro.tipo` (fuera de la fila de catálogos del sistema); tipos de centro; tipos de plan; prestaciones y sus categorías; tipos de consentimiento del CIAM. En L150: «`ConfiguracionSeeder` crea las claves `nombre_organizacion`, `municipio` y `codigo_ine` vacías; los valores los trae el paquete o se rellenan en «Configuración del sistema».»
  - §8, punto 2: empezar por «Si el municipio no tiene paquete, crear la UO raíz, los tipos de centro y los tipos de plan; si lo tiene, cargarlo (§7).» Punto 3: «Revisar a mano las vías de acceso y los tipos de centro de las prestaciones del paquete.»
- **Motivo:** la tarea 1.3 saca de `DatosInicialesSeeder` todo lo de Madrid y lo lleva a `Database\Seeders\Municipios\MadridSeeder`. La instrucción pide que la consecuencia (una instalación general sin tipos de centro, planes, prestaciones ni UO) quede dicha en el runbook.
- **Estado:** pendiente

## PD-2026-12-14-04

- **Fecha y hora:** 2026-12-14 22:27 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 1.5.
- **Fichero y sección:** `docs/referencia/prestaciones-guia-2026.json` (el fichero entero, 524.270 bytes, sha256 `7468bafa9b7d7ff01a0acdb23e27b6dbed9ad15566ecf8697693bf1a98d9347d`).
- **Texto actual:** la Guía de Prestaciones 2026 de Madrid, que `PrestacionesSeeder` leía en tiempo de ejecución con la ruta `../docs/referencia/prestaciones-guia-2026.json`.
- **Texto propuesto:** decidir entre (a) borrarlo de `docs/referencia/`, porque la fuente del seeder es ya la copia idéntica `vida/database/municipios/madrid/prestaciones/guia-2026.json` (y desde la tarea 2.1, su conversión a CSV); o (b) mantenerlo como referencia, con una línea en `docs/referencia/` (o donde se listen las referencias) que diga que la fuente de la carga es la copia del paquete y que los cambios se hacen allí.
- **Motivo:** la tarea 1.5 copia el fichero, sin cambiar un byte, al paquete de Madrid y hace que el seeder lea la copia. Quedan dos ejemplares que pueden divergir. La instrucción pide no tocar el original y abrir esta PD.
- **Estado:** pendiente

## PD-2026-12-14-05

- **Fecha y hora:** 2026-12-15 00:12 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid (`grok/2026-12-separacion-municipio-madrid.md`), tareas 2.3 a 2.5.
- **Fichero y sección:** `docs/puesta-en-produccion.md`: una sección nueva «7.2 Paquete del municipio», entre §7.1 (L143) y §8 (L180), y un punto nuevo en §10 (L209). Sustituye la parte provisional de PD-2026-12-14-03 que nombra `MadridSeeder`, retirado en la tarea 2.4.
- **Texto actual:** no hay. PD-03 proponía `db:seed --class='Database\Seeders\Municipios\MadridSeeder' --force`.
- **Texto propuesto:**
  - §7.2: «Lo de cada municipio (UO, territorio, tipos de centro y de plan, prestaciones, centros y consentimientos) está en `vida/database/municipios/<slug>/` y no lo carga ningún seeder ni ninguna migración. Después de `vida:crear-admin`:
    1. `sudo -u www-data php artisan vida:municipio:validar madrid`: los errores impiden la carga; los avisos de paquete parcial, no.
    2. `sudo -u www-data php artisan vida:municipio:cargar madrid --dry-run`: revisar el informe (creados, ya existentes, distintos del paquete, omitidos y avisos). No escribe nada.
    3. `sudo -u www-data php artisan vida:municipio:cargar madrid`: crea lo que falta y no modifica nada de lo que existe. Se puede relanzar.
    4. `sudo -u www-data php artisan vida:municipio:estado`: qué paquete hay y qué falta (tipos de centro, planes, territorio, consentimientos omitidos y registros pendientes de verificar).»
  - §7.2, «Transición de una instalación que ya tenía los datos de Madrid (staging)»: «Los mismos cuatro pasos. La carga reconoce lo que hay por su código o su nombre (las UO también por su nombre en el repositorio) y no lo cambia: lo que difiere sale como "distinto del paquete". Crea las UO y los centros del paquete que no existían (D1), con una UO propia por centro (RN-14), o la UO que ya tenga el nombre del centro y no tenga centro. Hay que revisar en el `--dry-run` cuántos centros y UO va a crear antes de lanzar la carga real.»
  - §10, punto nuevo: «Si ha cambiado el paquete del municipio (`version` de `municipio.yaml`), `vida:municipio:cargar <slug>` (después de `--dry-run`). Hoy solo crea lo nuevo: lo que el paquete cambia en registros existentes se aplica a mano a partir de la lista de "distintos" (DS-2026-12-14-15).»
- **Motivo:** la tarea 2.5 pide que la carga en staging, que no se lanza desde aquí, vaya en el runbook. TF-MUN-12 prueba que en una base como staging, con ediciones del administrador, la carga no modifica ni borra ninguna fila, no reactiva lo desactivado y no duplica nada.
- **Estado:** pendiente

## PD-2026-12-15-01

- **Fecha y hora:** 2026-12-15 01:11 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid (`grok/2026-12-separacion-municipio-madrid.md`), tarea 2.9 (D3).
- **Fichero y sección:** `docs/seeders.md`, la sección que proponía PD-2026-12-13-05 («Configuración del CIAM (`database/seeders/Ciam/`)»), y la línea de `DemoCiamSeeder` «Necesita antes `ConfiguracionCiamSeeder`…». También `docs/puesta-en-produccion.md` §7.2, que propone PD-2026-12-14-05.
- **Texto actual:** el propuesto en PD-2026-12-13-05: `ConfiguracionCiamSeeder` y sus clases, «No corre en producción (`SoloFueraDeProduccion`). Se lanza a mano…».
- **Texto propuesto:**
  - En lugar de la sección de PD-2026-12-13-05: «La configuración del CIAM (11 prestaciones, las escalas E-EIIM y CMGB-Interseccional, 26 fichas de valoración y 8 tipos de plan con objetivos, indicadores y recomendaciones, ofrecido todo por el tipo `ciam`) es dato de producción del paquete de Madrid (D3): `vida/database/municipios/madrid/servicios/ciam/`, módulo `servicios`. La carga `vida:municipio:cargar madrid` en cualquier entorno, también en producción. Crea lo que falta, no toca lo que existe y dice lo que difiere. Cada carga avisa de que los contenidos están pendientes de validar por las responsables de los CIAM (`validacion_pendiente` en `servicio.yaml`). Ya no hay seeder.»
  - En la línea de `DemoCiamSeeder`: «Necesita antes el paquete de Madrid (con el módulo `servicios`) y el mundo «Prueba CIAM».»
  - En `docs/puesta-en-produccion.md` §7.2 (PD-2026-12-14-05), en el paso 3: «… también los servicios (`servicios/<servicio>/`), como la configuración del CIAM.»
- **Motivo:** la tarea 2.9 lleva la configuración del CIAM al paquete y retira `database/seeders/Ciam/`. La parte de PD-2026-12-13-05 sobre `ConfiguracionCiamSeeder` queda superada; la de `DemoCiamConsentimientosSeeder` sigue valiendo.
- **Estado:** pendiente

## PD-2026-12-15-02

- **Fecha y hora:** 2026-12-15 11:37 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid (`grok/2026-12-separacion-municipio-madrid.md`), tareas 3.1 y 3.2 (TER-3, TER-4); punto 4 de «Documentación».
- **Fichero y sección:** `docs/modulo-asignacion.md` §2.1, la fila «Sección censal» de la tabla y el párrafo que la sigue.
- **Texto actual (literal):**
  - «| Sección censal | 2807921028 | Código INE de 10 dígitos: provincia (28), municipio (079), distrito (21), sección (028). El número de sección solo es único dentro de su distrito |»
  - «Se cargan de los datos oficiales y se gestionan como catálogo. No se editan a mano salvo corrección.»
- **Texto propuesto:**
  - «| Sección censal | 2807921028 (en Madrid) | Código INE de 10 dígitos: el código del municipio (5: provincia y municipio; en Madrid, 28 y 079), distrito (21) y sección (028). El código del municipio es el de la configuración (`codigo_ine`, que pone el paquete municipal): sin él, VIDA no construye el código de una sección. El número de sección solo es único dentro de su distrito |»
  - «Las carga el paquete del municipio (`vida:municipio:cargar <slug>`, módulo `territorio`), no una migración. Los CSV del paquete (`territorio/distritos.csv`, `barrios.csv` y `secciones_censales.csv`) llevan columnas del proyecto y los códigos tal cual se guardan: el cargador no sabe de qué municipio son. Cada municipio traduce a esa forma los ficheros de su ayuntamiento; en Madrid lo hace `php artisan madrid:territorio:traducir` desde `territorio/fuentes/`. Se gestionan como catálogo. No se editan a mano salvo corrección.»
- **Motivo:** desde la tarea 1.2 la migración territorial no carga nada en una instalación nueva; desde la 3.1 el prefijo INE sale de la configuración (antes, la constante `SeccionCensal::PREFIJO_MUNICIPIO = '28079'`), y desde la 3.2 el cargador lee columnas del proyecto en lugar de las del fichero del Ayuntamiento.
- **Estado:** pendiente

## PD-2026-12-15-03

- **Fecha y hora:** 2026-12-15 16:25 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid (`grok/2026-12-separacion-municipio-madrid.md`), tareas 4.2 y 4.3 (TER-12, TER-5).
- **Fichero y sección:** `docs/puesta-en-produccion.md`, la sección «7.2 Paquete del municipio» que propone PD-2026-12-14-05, con un apartado nuevo «Formato del territorio y adaptadores».
- **Texto actual:** no hay.
- **Texto propuesto:** «El territorio del paquete (`territorio/distritos.csv`, `barrios.csv` y `secciones_censales.csv`, separados por `;`) lleva los códigos tal cual se guardan. El distrito, 2 cifras. El código de barrio, hasta 10 caracteres, y su número dentro del distrito, hasta 5. La sección, el código INE de 10 cifras, que empieza por el `codigo_ine` del manifiesto, y su número dentro del distrito, hasta 5. Todo barrio y toda sección pertenecen a un distrito: un municipio sin distritos usa el distrito `01`, como hace el INE en sus códigos de sección. Los adaptadores del municipio se declaran por nombre en `adaptadores` del manifiesto y viven en `vida/app/Municipios/<Municipio>/`, con su configuración en `vida/config/municipios/<nombre>.php`. Son `geocodificador`, `importador_callejero` y `padron`, cuya clave `conector_padron` da la clase. El conector del Padrón se elige después en la configuración (`padron.conector`) por su identificador; en Madrid, `epob_conecta`, y solo existe con el paquete cargado.»
- **Motivo:** la tarea 4.3 amplía las columnas (`barrios.codigo` de 3 a 10, `codigo_en_distrito` de 2 a 5 en barrios y de 3 a 5 en secciones), y pide decir en la documentación del paquete que un municipio sin distritos usa el `01`. La 4.2 lleva el conector ePob al paquete de Madrid.
- **Estado:** pendiente

## PD-2026-12-15-04

- **Fecha y hora:** 2026-12-15 16:30 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid (`grok/2026-12-separacion-municipio-madrid.md`), tarea 4.5 (lo que se deja como está).
- **Fichero y sección:** `docs/puesta-en-produccion.md`, el apartado «Formato del territorio y adaptadores» de §7.2 que propone PD-2026-12-15-03, con un párrafo más al final.
- **Texto actual:** no hay.
- **Texto propuesto:** «La copia local del callejero (`callejero_portales`) tiene la forma del fichero de numeraciones de Madrid (`cod_ndp`, `cod_via`, `clase_via`, `particula_via`, `tipo_numero`). Otro municipio traduce su callejero a esa forma en su importador (`ImportadorCallejeroInterface::filas()`), y no se cambia la tabla. Los simuladores del geocodificador y del Padrón (`MockGeocodificador`, `HabitantesInventados`, los domicilios de `config/padron.php`) inventan direcciones de Madrid: son solo de tests y de demo, y nunca corren en producción.»
- **Motivo:** la tarea 4.5 deja sin cambio de código TER-10 y TER-13 y pide decirlo en la documentación del paquete.
- **Estado:** pendiente

## PD-2026-12-16-01

- **Fecha y hora:** 2026-12-16 17:05 (Europe/Madrid)
- **Tarea:** `2026-12-datos-demo-ciam.md`, cierre, punto 2.
- **Fichero y sección:** `docs/seeders.md`, «Seeders de prueba (tipo c, a mano, nunca en producción)», detrás de la línea de `AgendaCentroPruebaSeeder` (y de las de `DemoCiamSeeder` y `DemoCiamConsentimientosSeeder` que propone PD-2026-12-13-05).
- **Texto actual (literal):** `` - `Database\Seeders\Demo\AgendaCentroPruebaSeeder`: datos de prueba de la agenda del centro en staging (etiqueta `TEST_CIAM`). ``
- **Texto propuesto:** tres líneas más:
  - «`Database\Seeders\Demo\Ciam\DemoCiamGuionSeeder`: completa lo que el guion de la demo del CIAM (`docs/guion-demo-ciam-2026-12-21.md`) da por hecho y `DemoCiamSeeder` no deja así (roles de `abogada.ciam`, objetivos sin «N. », taller para adolescentes de la escena 6, contactos de la Mesa y accesos a Lucía de la escena 8). Etiqueta `TEST_CIAM`, idempotente, admite `CIAM_DEMO_DRY_RUN=1`. Después de `DemoCiamSeeder`; Alba sigue en `DemoCiamConsentimientosSeeder`.»
  - «`php artisan demo:ciam:comprobar` (paquete de Madrid): de solo lectura; recorre el guion escena por escena y responde ✔ o ✘ con el motivo, también si la contraseña de cada usuario del guion es la de `credenciales-demo.json` (sin mostrarla). Termina con código 1 si hay algún ✘. Se lanza tras cada restauración y la mañana de cada demo.»
  - «Puntos de restauración: `vida:instantanea:crear {nombre}`, `vida:instantanea:restaurar {nombre}` y `vida:instantanea:listar` (`pg_dump` de la base y `tar` de `storage/app`, en `/var/backups/vida/instantaneas/<nombre>/`). En staging, como `www-data`. La de la demo es `demo-ciam` (16 dic 2026, commit `2a15663e`): después de cada sesión, `vida:instantanea:restaurar demo-ciam` y `demo:ciam:comprobar`. Entre sesiones no se lanzan seeders en staging. Se niegan en producción.»
- **Motivo:** la instrucción pide documentar el seeder de la demo y `demo:ciam:comprobar` en `docs/seeders.md`.
- **Estado:** pendiente

## PD-2026-12-16-02

- **Fecha y hora:** 2026-12-16 17:05 (Europe/Madrid)
- **Tarea:** `2026-12-datos-demo-ciam.md`, cierre, punto 3.
- **Fichero y sección:** `docs/guion-demo-ciam-2026-12-21.md`: §0 (filas 1 a 4), escena 1 (paso 5), escena 2 (paso 7) y escena 3 (paso 1).
- **Texto actual (literal):**
  - §0, columna «Estado» de las filas 1 a 4: «Pendiente».
  - Escena 1, paso 5: «| 5 | Busca «Moreno Gil» | **Denegación por protección:** Lucía es persona protegida. Recepción no ve sus datos (solo iniciales) |»
  - Escena 2, paso 7: «| 7 | Marca a Carmen como **persona protegida**, con motivo | **Acceso:** desde ahora, recepción y otros centros solo ven datos objetivos. (Hoy se hace a mano; ver «Lo que no está») |»
  - Escena 3, paso 1: «| 1 | Abre a Carmen | **Acceso:** como profesional de referencia ve que hay un PIA del CIAM en curso y quién lo lleva. *(Comprobar en el ensayo qué ve exactamente tras marcarla protegida.)* |»
- **Texto propuesto:**
  - §0, filas 1 a 4: «Hecho (16 dic)». Añadir una fila: «| 9 | Después de cada sesión (16, 18 y 21): `vida:instantanea:restaurar demo-ciam` como `www-data` y `demo:ciam:comprobar` todo ✔ | Desarrollador | Tras cada sesión |».
  - Escena 1, paso 5: «| 5 | Busca «Moreno Gil» | **Acceso por centro:** Lucía es persona protegida del CIAM. Recepción del propio CIAM ve su ficha, porque es de su centro (F4-1), pero no su Historia Social. Recepción de otro centro solo vería las iniciales |».
  - Escena 2, paso 7: se queda como está. Desde DS-2026-12-16-01, `ts1.ciam` puede marcar a Carmen en cuanto le abre el PIA en el CIAM (PD-2026-12-16-03). Si se quiere precisar el comentario: «**Acceso:** quien trabaja con ella desde un plan de su centro puede protegerla, aunque su historia sea del CSS. Desde ahora, recepción y otros centros solo ven datos objetivos. La protección solo la quita quien la puso o la dirección del CIAM» (DS-2026-12-16-02).
  - Escena 3, paso 1: lo que ve `ts1.css` es lo mismo, la marque quien la marque.
  - Escena 3, paso 1: «| 1 | Abre a Carmen | **Acceso:** como profesional de referencia sigue viendo su ficha, su Historia Social, el PISO y el PIA del CIAM con quién lo lleva, también después de marcarla protegida |».
- **Motivo:** el punto 3 del cierre pide anotar en el guion lo que ve recepción de una protegida, lo que ve `ts1.css` y la checklist. Lo comprobado está en el CHANGELOG del 15 dic (paso 4). La regla de trabajo dice que se cambia el guion, no la aplicación.
- **Estado:** pendiente

## PD-2026-12-16-03

- **Fecha y hora:** 2026-12-16 18:00 (Europe/Madrid)
- **Tarea:** DS-2026-12-16-01 (quién marca la protección especial).
- **Fichero y sección:** `docs/modulo-ciudadania.md`, §6.3 «Quién marca y quién retira la protección especial (B11, 3 dic 2026)», las dos primeras frases.
- **Texto actual (literal):** «El indicador `colectivo_extra_protegido` lo marca el alta VVG y, desde la ficha, intervención que gestiona a la persona o la dirección del centro (la supervisión adscrita al centro de su historia), con motivo obligatorio (`CiudadanoPolicy::marcarProtegida()`). Lo retira solo la dirección del centro, también con motivo (`desmarcarProtegida()`).»
- **Texto propuesto:** «El indicador `colectivo_extra_protegido` lo marca el alta VVG y, desde la ficha, intervención que gestiona a la persona, intervención adscrita al centro de un plan en curso de la persona aunque su historia sea de otro centro (DS-2026-12-16-01: una víctima puede llegar a un centro especializado antes que a su CSS; no le da la edición de la ficha), o la dirección del centro (la supervisión adscrita al centro de su historia), con motivo obligatorio (`CiudadanoPolicy::marcarProtegida()`). Lo retira, también con motivo, quien hizo la última marca o la dirección del centro desde el que se marcó, que queda guardado en la marca (`protecciones_ciudadano.centro_id`; DS-2026-12-16-02). En las marcas anteriores al 16 dic 2026, que no tienen centro, y en las protegidas sin registro, la retira quien la marcó o la dirección del centro de su historia (`desmarcarProtegida()`).»
- **Motivo:** DS-2026-12-16-01 y DS-2026-12-16-02. TF-BLQ-27 bis prueba la retirada, con los negativos (ni la dirección del centro de la historia ni su referencia retiran lo que marcó otro centro). TF-BLQ-26 bis lo prueba, con los negativos: sin plan en su centro, con el plan cerrado o sin intervención no se marca, y retirarla sigue siendo de la dirección del centro de la historia.
- **Estado:** pendiente

## PD-2026-12-17-01

- **Fecha y hora:** 2026-12-17 09:55 (Europe/Madrid)
- **Tarea:** retirada de la protección especial por quien la marcó (decisión de Francisco del 17 dic 2026, que precisa DS-2026-12-16-02).
- **Fichero y sección:** `docs/modulo-ciudadania.md`, §6.3 «Quién marca y quién retira la protección especial (B11, 3 dic 2026)», la frase de la retirada (la segunda del texto propuesto en PD-2026-12-16-03).
- **Texto actual (literal, el propuesto en PD-2026-12-16-03, aún sin aplicar):** «Lo retira, también con motivo, quien hizo la última marca o la dirección del centro desde el que se marcó, que queda guardado en la marca (`protecciones_ciudadano.centro_id`; DS-2026-12-16-02). En las marcas anteriores al 16 dic 2026, que no tienen centro, y en las protegidas sin registro, la retira quien la marcó o la dirección del centro de su historia (`desmarcarProtegida()`).»
- **Texto propuesto:** «Lo retira, también con motivo, la dirección (supervisión adscrita) del centro desde el que se marcó, que queda guardado en la marca (`protecciones_ciudadano.centro_id`; DS-2026-12-16-02). Quien hizo la última marca también la retira, pero solo mientras siga actuando con la persona: tiene `historia.acceder`, sigue adscrita al centro de la marca y es responsable o participante activa del plan más reciente de la persona en ese centro, esté abierto o cerrado, porque la protección se retira a menudo al cerrar el episodio (decisión del 17 dic 2026). Cuenta solo la fila más reciente del plan (por creación, no por `fecha_inicio`), y no la participación ya cerrada. En las marcas anteriores al 16 dic 2026, que no tienen centro, y en las protegidas sin registro, rige lo mismo con el centro de su historia: quien la marcó, con esas condiciones, o la dirección de ese centro (`desmarcarProtegida()`).»
- **Motivo:** decisión de Francisco del 17 dic 2026 (nota en DS-2026-12-16-02), tras el hallazgo 1 del informe de calidad del 17 dic. Completa PD-2026-12-16-03 en lo que toca a la retirada; la parte de quién marca de esa PD no cambia. TF-BLQ-65 a 72 lo prueban, con los negativos.
- **Estado:** pendiente

## PD-2026-12-17-02

- **Fecha y hora:** 2026-12-17 15:17 (Europe/Madrid)
- **Tarea:** ensayo de la demo del CIAM: prescribir el grupo de Inés en directo (decisión del desarrollador del 17 dic 2026).
- **Fichero y sección:** `docs/guion-demo-ciam-2026-12-21.md`, §3, escena 7, paso 2.
- **Texto actual (literal):** «| 2 | El grupo «Cuerpo, cuidados y malestar»: prescrito desde el plan, seis sesiones | **Flujo:** de lo individual a lo grupal sin salir de la historia |»
- **Texto propuesto:** «| 2 | En la Historia Social de Inés, la banda «Recursos prescritos»: el grupo «Cuerpo, cuidados y malestar», seis sesiones ya celebradas, prescritas desde su PIA (al abrir una se ve el plan). Después, «Prescribir recurso» → actividad → el grupo → sesión del 22 o 23 de diciembre, ligada al PIA | **Flujo:** de lo individual a lo grupal sin salir de la historia |»
- **Motivo:** la página del plan no lista lo prescrito desde él (BACKLOG, 1.3) y las seis sesiones están celebradas, así que «Prescribir recurso» no ofrecía ninguna. `DemoCiamGuionSeeder` añade dos sesiones programadas del grupo, el 22 y el 23 de diciembre, sin inscritas.
- **Estado:** pendiente

