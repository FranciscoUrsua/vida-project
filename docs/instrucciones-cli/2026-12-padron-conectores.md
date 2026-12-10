# Instrucciones CLI — Padrón: consulta genérica, conectores, mock realista y convivientes

**Origen:** conversación con el Delegado Digital del 10 dic 2026. Manual del servicio de Madrid: «ePob - Conecta WS v5.1» (T-Systems, TAO 2.0), en los ficheros del proyecto.
**Requisito previo:** ninguno. Toca el alta de ciudadanos (`AltaCiudadano`) y el panel de unidad de convivencia (`UnidadConvivenciaPanel`).
**Tests:** TF-PAD-01 a TF-PAD-30 (al final).

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se toca.

**Antes de empezar:** `CLAUDE.md`, `SESSION.md`, `docs/modulo-integraciones.md` (§1 y §4.1), `docs/modulo-ciudadania.md` (§6 y §7.3), `docs/principios-vida360.md` (4.1 y 4.6), `docs/design-system/SKILL.md`. Código: `Modules/Ciudadania/app/Contracts/FuenteIdentidadInterface.php`, `Services/Padron/MockFuenteIdentidad.php`, `Http/Livewire/AltaCiudadano.php`, `Http/Livewire/UnidadConvivenciaPanel.php`, `Services/UnidadConvivenciaService.php`, `Services/RelacionCiudadanoService.php`, `Services/MotorMatching.php`, `app/Services/Geocodificacion/GeocodificadorService.php` (patrón de selección de proveedor).

---

## Qué se quiere y por qué

1. **Pruebas más reales en staging.** Hoy el mock del Padrón responde «no encontrado» a todo. Pasa a responder «encontrado» en el 80 % de los documentos, con un habitante inventado y, a veces, convivientes. El 20 % restante sigue como hoy: «no encontrado» y la lista de excepciones.
2. **VIDA360 se puede desplegar en otros municipios.** La consulta al Padrón es **genérica**; debajo hay **conectores** por municipio. El de Madrid (ePob/Conecta, SOAP) es un conector más. El mock es otro.
3. **Convivientes.** Cuando el Padrón devuelve convivientes, VIDA los **propone** en una lista con casillas para que el ciudadano diga quién vive de verdad con él (el Padrón puede estar desfasado) y, en la misma lista, qué relación tiene cada uno con él.

---

## Decisiones (confirmadas el 10 dic 2026)

- **PAD-1. Una sola llamada por consulta.** La operación genérica devuelve titular **y** convivientes a la vez. En Madrid es `getFamiliaHabitanteByDNI` con `NIVEL=2` (datos personales y dirección). Una llamada en lugar de dos deja menos traza en los registros del Padrón.
- **PAD-2. VVG por encima de los conectores.** La regla «a una ciudadana del circuito VVG no se la consulta» se aplica en el servicio genérico, antes de elegir conector. Ningún conector, actual o futuro, puede saltársela. Se mantiene también la comprobación actual en `AltaCiudadano`.
- **PAD-3. Mock determinista por documento.** El resultado no es aleatorio en cada consulta: depende del documento. El mismo documento da siempre el mismo resultado y el mismo habitante.
- **PAD-4. El mock nunca en producción.** Como el simulador del geocodificador: en `production` el mock no se usa aunque esté configurado; se trata como «sin Padrón configurado» y queda un aviso en el log. En `local`, `testing` y `staging`, sí.
- **PAD-5. Convivientes: solo se guarda lo marcado.** Los convivientes que el ciudadano no confirma **no se guardan en ninguna parte** (ni ciudadano, ni relación, ni log con su nombre). Minimización de datos de terceros.
- **PAD-6. Parentesco del catálogo existente.** La relación de cada conviviente usa `tipos_relacion` (padre, hijo, cónyuge, pareja de hecho, hermano, abuelo, nieto…) más una opción «Sin relación de parentesco», que crea el miembro de la unidad de convivencia sin relación. Obligatoria para cada fila marcada.
- **PAD-7. Lo que viene del Padrón no está verificado.** Miembros con `fuente = padron` y `verificado = false`, como ya dice `modulo-integraciones.md`. Marcar la casilla es la declaración del ciudadano; la verificación sigue siendo el gesto del profesional que ya existe en el panel.
- **PAD-8. Añadir a mano lo que falte.** Debajo de la lista, «Añadir conviviente que no figura en el Padrón», que reutiliza el buscador / alta del panel (`fuente = manual`).

---

## Fuera de alcance

- Otras operaciones de ePob: búsqueda por nombre, por dirección, volantes en PDF, censo electoral, cotejo por CUD.
- Búsqueda por NIA (menores sin documento): se deja preparada en la interfaz como operación opcional, sin pantalla.
- Sincronización periódica con el Padrón. La consulta es puntual, en el alta o a petición.
- Cambios en las excepciones de padrón (`psh`, `vvg`, `representante`, `otra`) o en sus permisos.
- Ciudadano360 (sigue con su propia integración; ver paso 1.5).

---

## Paso 0 — Verificación

1. `git pull`; suites de Ciudadanía (incluidas `AltaCiudadanoTest`, `UnidadConvivenciaTest`, `ProteccionPersonaTest`). Anota los fallos previos.
2. Informa, con fichero y línea:
   - quién usa hoy `FuenteIdentidadInterface` y `MockFuenteIdentidad` (código y tests), y si algún test enlaza un mock propio;
   - si existe ya algo parecido a `config/integraciones.php`, un registro técnico de llamadas externas o excepciones tipo `IntegracionNoDisponibleException` (la documentación las describe; el código revisado no las tiene);
   - **semántica de `ciudadano_relaciones.tipo_relacion`:** confirma que guarda lo que el relacionado *es* para el titular (en `relaciones-persona.blade.php` se pinta «etiqueta + nombre del relacionado»). La lista de convivientes pregunta «¿qué es esta persona para el titular?» y debe guardar en ese sentido;
   - cómo crea hoy `UnidadConvivenciaPanel` la unidad y añade miembros, y qué policy decide (`puedeGestionar`);
   - cómo se comprueba la visibilidad de personas protegidas en `UnidadConvivenciaService::personaVisible` y `RelacionCiudadanoService::personaVisible`;
   - qué valores tiene el catálogo `ciudadano.sexo`.
3. Anota PAD-1 a PAD-8 en `SESSION.md`.

---

## Paso 1 — Consulta genérica

En `Modules/Ciudadania` (no se crea un módulo Integraciones: no existe y no hace falta para esto).

1. **DTOs inmutables** (`Modules/Ciudadania/app/Services/Padron/Datos/`):
   - `HabitantePadron`: `identificadorPadron` (NIA o el que use el municipio), `tipoDocumento` (`nif` | `nie` | `pasaporte` | `null`), `valorDocumento` (normalizado, con letra), `nombre`, `apellido1`, `apellido2`, `fechaNacimiento` (Y-m-d), `sexo` (valor del catálogo `ciudadano.sexo`), `direccionTexto`, `protegido` (bool).
   - `ResultadoPadron`: `estado` (enum `EstadoConsultaPadron`: `encontrado` | `no_encontrado` | `varios_resultados` | `no_disponible` | `no_configurado`), `titular` (`?HabitantePadron`), `convivientes` (lista de `HabitantePadron`, **sin** el titular), `mensaje` (texto para el profesional, sin trazas).
2. **Contrato del conector** `PadronConectorInterface`:
   - `consultarPorDocumento(string $tipo, string $valor): ResultadoPadron` (titular + convivientes, PAD-1);
   - `identificador(): string` (`mock`, `epob_conecta`…).
   Los conectores **no** lanzan excepciones hacia fuera: un fallo de red, de login o una respuesta ilegible se devuelve como `no_disponible` con su mensaje.
3. **Servicio** `PadronService`, lo único que usa el resto de VIDA:
   - `consultar(Ciudadano|array $persona, string $tipo, string $valor): ResultadoPadron`. Si la persona es VVG (`es_vvg`, protección por alta VVG, o el contexto de alta `vvg`), lanza `LogicException` («consulta al Padrón prohibida para VVG»), **sin** llamar al conector ni registrar el documento. Que el código que llama no llegue nunca ahí; la excepción es la red de seguridad (PAD-2).
   - Normaliza el documento (mayúsculas, sin espacios, guiones ni puntos) antes de llamar.
   - Elige el conector como `GeocodificadorService::proveedorActivo()`: `configuracion_sistema('padron.conector', …)`, con PAD-4 (mock prohibido en `production`) y `no_configurado` si no hay conector válido.
   - Registro técnico de cada llamada (canal de log propio, `padron`): conector, operación, estado, número de convivientes, milisegundos y **hash** del documento. Nunca nombre, documento en claro ni datos de convivientes.
4. **Sustituye** `FuenteIdentidadInterface` / `MockFuenteIdentidad` en `AltaCiudadano` por `PadronService`. Si no lo usa nadie más, retíralos; si sí, **pregunta**.
5. Ciudadano360 no comparte esta interfaz. Si el paso 0 encuentra que la documentación lo pone bajo `FuenteIdentidadInterface`, corrige solo la documentación.
6. Configuración del conector: `configuracion_sistema('padron.conector')` editable en el backoffice donde ya está la del geocodificador. Credenciales y parámetros de cada conector, en `.env` y `config/padron.php` (paso 3.1), nunca en base de datos.

---

## Paso 2 — Conector mock (determinista)

`MockPadronConector`, en `Services/Padron/Conectores/`.

1. **Documentos fijos** (`config/padron.php` → `mock.documentos_fijos`), que mandan sobre el cálculo:

   | Documento | Resultado |
   |---|---|
   | `11111111H` | encontrado, con 3 convivientes (cónyuge, 2 hijos; uno de ellos menor sin documento) |
   | `22222222J` | encontrado, sin convivientes |
   | `33333333P` | encontrado, con 2 convivientes, uno de ellos `protegido = true` |
   | `44444444A` | no encontrado |
   | `55555555K` | varios resultados |
   | `66666666Q` | Padrón no disponible |
   | `X1111111G` | encontrado (NIE), con 1 conviviente |
   | `Y2222222E` | no encontrado (NIE) |

   Los convivientes de los fijos tienen también datos fijos (nombres y documentos escritos en la configuración, con letras de control válidas), para poder usarlos en guiones de prueba.
2. **Resto de documentos:**
   - `h = sha256(documento normalizado)`; `n = hexdec(substr(h, 0, 8)) % 100`.
   - `n < config('padron.mock.porcentaje_encontrado', 80)` → encontrado; si no, no encontrado.
   - Semilla de Faker (`es_ES`) = `hexdec(substr(h, 8, 8))`. Con la misma semilla salen siempre el mismo nombre, apellidos, fecha de nacimiento (18 a 90 años), sexo y dirección (calle inventada de Madrid con número, piso y puerta; código postal 280xx).
   - Número de convivientes, del mismo hash: 0 (40 %), 1 (20 %), 2 (20 %), 3 (12 %), 4 (8 %).
   - Convivientes coherentes: al menos uno comparte primer apellido con el titular cuando hay más de uno; los «hijos» tienen entre 0 y 30 años y menos que el titular menos 16; los menores de 14 van **sin documento**; los demás, con DNI de letra válida generado del hash.
   - Faker se usa con su propia instancia sembrada; no altera la semilla global ni otras pruebas.
3. El documento consultado aparece tal cual como documento del titular.
4. **Sin datos reales:** ningún nombre, documento ni dirección de una persona real. Los documentos fijos son de patrón repetido a propósito.

---

## Paso 3 — Conector ePob/Conecta (Madrid)

`EpobConectaPadronConector`, en `Services/Padron/Conectores/EpobConecta/`. **No se puede probar contra el servicio real** (red interna del Ayuntamiento): se construye con el manual y se prueba con respuestas grabadas.

1. **Configuración** (`config/padron.php` → `epob_conecta`, valores de `.env`): `endpoint` (`http://[host:port]/ConectaWeb/services/TAOWebService`), `usuario`, `password`, `oidparins` (institución), `timeout` (5 s), `ttl_token` (minutos, por defecto 20), `tipos_documento` (correspondencia VIDA → `TIPODOC`; por defecto `nif => 1`, `nie` y `pasaporte` **sin valor**, ver «Pendiente con IAM»).
2. **Login:** `login(user, password)` → token SSO. Se guarda en caché con `ttl_token`. Si `doOperationTAO` falla por sesión no válida, un único reintento con login nuevo.
3. **Petición:** `doOperationTAO(xmlIn, token)`, donde `xmlIn` es un `taoServiceRequest` con `application = EPOB`, `businessName = ConectaVolanteePobBC`, `operationName = getFamiliaHabitanteByDNI` y en `data` el XML de `PoblacionServices` **escapado como texto** (manual §3.2.2 y anexo §11): `OIDPARINS`, `TIPODOC`, `IDNUMBER`, `NIVEL = 2`, `PDF = 0`, `INCLUYEBAJA = 0`.
4. **Formato del documento:** en los ejemplos del manual, `IDNUMBER` es el número sin letra con ceros a la izquierda hasta 9 cifras (`004245544`), y la respuesta trae la letra aparte (`HABCONDIG`). Hazlo en una función propia, con test, para cambiarla sin tocar lo demás cuando IAM confirme el formato (sobre todo del NIE).
5. **Respuesta:** `taoServiceResponse`. `resultCode` distinto de `OK` → `no_disponible` con `resultMessage` en el log (no en pantalla). Dentro de `data` (XML escapado), `PoblacionServices/getFamiliaHabitanteByDNI/getFamiliaHabitanteByDNIResponse`, espacio de nombres `ns2 = http://dto.volante.poblacion.conecta.es`:
   - `ERROR/CODE`: `0037` → `no_encontrado`; `0003` → `varios_resultados`; `0036` (inscripción colectiva) → `encontrado` sin convivientes y mensaje «Inscripción colectiva: el Padrón no informa de convivientes»; cualquier otro → `no_disponible`.
   - `HABITANTE/DATOSPERSONALES` → titular. `HABITANTE/DATOSFAMILIARES` (uno o varios) → convivientes. **El ejemplo del manual repite al titular dentro de `DATOSFAMILIARES`:** quítalo comparando `HABCODIND` (NIA).
6. **Correspondencia de campos** (`tDatosPersonales`, manual §6.15): `HABCODIND` → identificador; `HABNOM`, `HABAP1HAB` (con `HABPARAP1` delante si viene, «DE LA»…), `HABAP2HAB` (con `HABPARAP2`); `HABFECNAC` (AAAAMMDD → Y-m-d); `HABELSEXO` (`1` hombre, `6` mujer → valores del catálogo `ciudadano.sexo`; otro valor → sin sexo); `HABTIPDOC` + `HABNUMIDE` + `HABCONDIG` → tipo y documento con letra, quitando ceros a la izquierda del DNI; `DIRECCION/ADDRESS` + `ZIPCODE` → `direccionTexto` (el resto de `tDireccion` se ignora: la dirección del Padrón llega como texto, como hoy); `HABPROTEGIDO = true` → `protegido`. Mayúsculas del Padrón → nombre propio («ANA PÉREZ» → «Ana Pérez») respetando partículas en minúscula.
7. Cliente SOAP con `Http` de Laravel y XML a mano (dos operaciones, envoltorio fijo) o `ext-soap`, lo que ya esté disponible en el servidor; **pregunta** antes de añadir una dependencia nueva.
8. **Fixtures:** respuestas del manual (§3.2.2, §11 nivel 1 y 2, ejemplo con `MOTIVOBAJA`) más las construidas para `0037`, `0003`, `0036`, `resultCode` de error y XML ilegible, en `tests/Fixtures/Padron/EpobConecta/`.

---

## Paso 4 — Alta de ciudadano

En `AltaCiudadano`, fase `padron`:

1. «Consultar Padrón» llama a `PadronService` (la guarda VVG del componente se mantiene).
2. Según `estado`:
   - `encontrado`: precarga como hoy (`fuenteCampos = padron`) y guarda en el estado del componente los convivientes propuestos (solo en memoria, PAD-5). Si el titular viene `protegido`, precarga igual y muestra un aviso «Persona con datos protegidos en el Padrón».
   - `no_encontrado`: como hoy, lista de excepciones.
   - `varios_resultados`: mensaje «El Padrón devuelve más de una persona con ese documento. Revisa el documento o continúa como no empadronada» y lista de excepciones.
   - `no_disponible`: «El Padrón no responde ahora mismo», botón **Reintentar** y lista de excepciones.
   - `no_configurado`: «Este entorno no tiene Padrón configurado» y lista de excepciones.
3. **Identificador:** si los datos vienen del Padrón y el profesional no los cambia, el `CiudadanoIdentificador` se crea con `fuente = padron` (hoy siempre `manual`), `verificado = false`.
4. **Paso nuevo «Convivientes según el Padrón»**, después de guardar al titular y antes de la confirmación, **solo** si hay convivientes propuestos. Usa el componente del paso 5. Botón «Omitir» que no guarda nada.

---

## Paso 5 — Lista de convivientes propuestos

Componente Livewire reutilizable `ConvivientesPadron` (en el alta y en el panel de unidad de convivencia).

1. **Una fila por conviviente:** casilla (desmarcada por defecto), nombre y apellidos, edad, documento enmascarado (`****5544C`; «Sin documento» si no tiene) y desplegable **«¿Qué es para [nombre del titular]?»** con los tipos activos de `tipos_relacion` más «Sin relación de parentesco». El desplegable se habilita al marcar y es obligatorio para las marcadas (PAD-6).
2. **Ya en VIDA:** para cada conviviente, busca si ya existe como ciudadano: primero por hash de documento; si no tiene documento, con `MotorMatching` (nombre, apellidos, fecha de nacimiento) y solo coincidencia alta. Si existe, la fila dice «Ya está en VIDA» y al confirmar se usa esa persona, sin duplicarla ni cambiar sus datos. Si existe pero está protegida y el usuario no puede verla (`personaVisible`), la fila **no se muestra** y no se cuenta. Los convivientes `protegido` del Padrón tampoco se muestran.
3. **Ya en la unidad de convivencia:** quien ya sea miembro activo de la unidad del titular sale marcado y deshabilitado, con «Ya es conviviente».
4. **Añadir conviviente que no figura en el Padrón** (PAD-8): abre el buscador / alta del panel de unidad de convivencia.
5. **Confirmar**, en una transacción:
   - unidad de convivencia del titular: la vigente, o se crea con `UnidadConvivenciaService::crear()`;
   - por cada fila marcada sin ciudadano en VIDA: alta mínima con los datos del Padrón (nombre, apellidos, fecha de nacimiento, sexo, documento con `fuente = padron`, domicilio del titular), `nivel_identificacion` calculado como en el alta;
   - miembro de la unidad con `fuente = padron`, `verificado = false` (PAD-7), por `UnidadConvivenciaService::anadirMiembro()`;
   - relación con `RelacionCiudadanoService::crear()` si el tipo no es «Sin relación de parentesco» (el recíproco lo crea el modelo); si ya existe una relación vigente de ese tipo, no se duplica y no es error;
   - las filas no marcadas se descartan (PAD-5).
6. Resumen al terminar: «Añadidas N personas a la unidad de convivencia» con enlace a cada ficha.
7. **Permisos:** las mismas que hoy para crear ciudadanos (`CiudadanoPolicy::create`) y gestionar la unidad (`puedeGestionar` del panel). Sin permiso, la lista no aparece.

---

## Paso 6 — Panel de unidad de convivencia

En `UnidadConvivenciaPanel`, botón **«Consultar convivientes en el Padrón»** si: el titular tiene documento (`nif` o `nie`), **no** es VVG ni está protegido por alta VVG (el botón no se pinta y el servidor lo rechaza), y el usuario puede gestionar la unidad. Llama a `PadronService` y abre `ConvivientesPadron`. Para `no_encontrado`, `no_disponible`, etc., el mensaje correspondiente en el panel.

---

## Paso 7 — Datos de prueba y guion

1. En staging, `padron.conector = mock`.
2. Añade al guion de pruebas de staging (`docs/guion-pruebas-staging-2026-11.md` o el vigente) una sección «Padrón» con la tabla de documentos fijos y tres recorridos: alta con convivientes (`11111111H`), alta no empadronado (`44444444A`) y consulta desde el panel con Padrón caído (`66666666Q`).

---

## Pendiente con IAM (no bloquea)

Anótalo en `BACKLOG.md` como «Padrón Madrid: confirmar con IAM»:
- endpoint, usuario de Buroweb y `OIDPARINS` de VIDA360 en preproducción y producción;
- códigos `TIPODOC` de NIE y pasaporte (operación `getTipoDocumento`);
- formato de `IDNUMBER` para NIE (¿con letra inicial, con letra de control, con ceros?);
- si `getFamiliaHabitanteByDNI` incluye siempre al titular en `DATOSFAMILIARES`;
- permisos del usuario para ver `HABPROTEGIDO`;
- conectividad del servidor de VIDA360 con la red del servicio (el ejemplo de WSDL apunta a una IP interna).

---

## Cierre

1. Suites de Ciudadanía; después la suite completa. Sin fallos nuevos. Pint, PHPStan (sin entradas nuevas en el baseline), `npm run build` y `ui:auditar` en verde.
2. Documentación:
   - `docs/modulo-integraciones.md` §2 y §4.1: el Padrón es SOAP en Madrid, no «API REST interna»; arquitectura servicio genérico + conectores; dónde vive el código de verdad (`Modules/Ciudadania`); corrige `config/integraciones.php` si no existe;
   - `docs/modulo-ciudadania.md` §7.3: flujo de alta con convivientes;
   - nueva sección «Cómo añadir el conector de otro municipio» (qué interfaz implementar, configuración, fixtures, tests mínimos).
3. CHANGELOG, BACKLOG (con «Probar en staging: Padrón mock y convivientes») y SESSION. Push y despliegue en verde.

## Criterios de finalización

1. TF-PAD-01 a 30 en verde, con los negativos comprobados.
2. Ningún código fuera de `PadronService` llama a un conector.
3. Ningún dato de un conviviente no confirmado queda en base de datos ni en logs.
4. Documentación al día y despliegue en verde.

---

# Tests — TF-PAD-01 a TF-PAD-30

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`), Dado / Cuando / Entonces. Ubicación: `Modules/Ciudadania/tests/Unit/Padron/` (mock, conector ePob, DTOs) y `Modules/Ciudadania/tests/Feature/Padron/` (servicio, alta, convivientes, panel). **[negativo]** = debe fallar sin la protección. Ningún test sale a la red: el conector ePob se prueba con `Http::fake()` y las fixtures.

## Grupo A — Servicio genérico

**TF-PAD-01 — VVG nunca consulta** **[negativo]**: con un conector espía, consultar a una persona VVG lanza la excepción y el espía no recibe ninguna llamada; el log `padron` no tiene ninguna entrada.
**TF-PAD-02 — Selección de conector**: `padron.conector = mock` usa el mock; un valor desconocido da `no_configurado`.
**TF-PAD-03 — Mock prohibido en producción** **[negativo]**: con entorno `production` y `padron.conector = mock`, el resultado es `no_configurado` y hay aviso en el log.
**TF-PAD-04 — Normalización**: `11111111-h`, ` 11111111 H ` y `11111111H` dan el mismo resultado.
**TF-PAD-05 — Log sin datos personales** **[negativo]**: tras una consulta con convivientes, el log contiene el hash del documento y no contiene el documento, ni nombres, ni apellidos.

## Grupo B — Mock

**TF-PAD-06 — Documentos fijos**: cada documento de la tabla devuelve su estado y su número de convivientes.
**TF-PAD-07 — Determinismo**: el mismo documento consultado dos veces (y en dos procesos, con la caché vaciada) devuelve exactamente el mismo titular y convivientes.
**TF-PAD-08 — Proporción**: de 2.000 documentos válidos generados, entre el 77 % y el 83 % salen encontrados; con `porcentaje_encontrado = 50`, entre el 47 % y el 53 %.
**TF-PAD-09 — Coherencia de convivientes**: en 500 encontrados, ningún «hijo» es mayor que el titular menos 16 años, los menores de 14 no tienen documento y los documentos generados tienen letra válida.
**TF-PAD-10 — Sin efecto en la semilla global**: una llamada al mock no cambia la secuencia de `fake()` del test.

## Grupo C — Conector ePob/Conecta

**TF-PAD-11 — Petición bien formada**: el cuerpo de `doOperationTAO` lleva `EPOB`, `ConectaVolanteePobBC`, `getFamiliaHabitanteByDNI`, `OIDPARINS` de la configuración, `NIVEL 2`, `PDF 0` y el `data` escapado; el token es el del login.
**TF-PAD-12 — Token en caché**: dos consultas seguidas hacen un solo login.
**TF-PAD-13 — Reintento de sesión**: con sesión caducada, un login nuevo y un solo reintento; si vuelve a fallar, `no_disponible`.
**TF-PAD-14 — Respuesta nivel 2**: la fixture del anexo devuelve el titular con nombre en formato propio, fecha Y-m-d, sexo del catálogo, documento con letra sin ceros a la izquierda y dirección en texto.
**TF-PAD-15 — Titular repetido**: el titular que viene en `DATOSFAMILIARES` no aparece entre los convivientes.
**TF-PAD-16 — Códigos de error**: `0037` → `no_encontrado`; `0003` → `varios_resultados`; `0036` → `encontrado` sin convivientes con su mensaje; `0001` → `no_disponible`.
**TF-PAD-17 — Fallos de integración**: `resultCode` distinto de `OK`, tiempo agotado y XML ilegible → `no_disponible`, sin excepción hacia fuera y sin trazas en el mensaje.
**TF-PAD-18 — Protegido**: `HABPROTEGIDO = true` en un conviviente → `protegido = true` en su DTO.

## Grupo D — Alta

**TF-PAD-19 — Encontrado**: con `11111111H`, el formulario sale precargado con `fuenteCampos = padron` y, tras guardar, aparece el paso de convivientes con 3 filas.
**TF-PAD-20 — No encontrado**: con `44444444A`, lista de excepciones como hoy.
**TF-PAD-21 — Varios y no disponible**: `55555555K` y `66666666Q` muestran su mensaje, la lista de excepciones y (en el segundo) «Reintentar».
**TF-PAD-22 — Identificador con fuente Padrón**: el alta con datos del Padrón sin cambios crea el identificador con `fuente = padron`; si el profesional cambia el documento, `manual`.
**TF-PAD-23 — Omitir convivientes** **[negativo]**: «Omitir» deja la base de datos sin ciudadanos, miembros ni relaciones nuevos aparte del titular.

## Grupo E — Lista de convivientes

**TF-PAD-24 — Confirmar con parentesco**: marcar cónyuge e hijo y dejar el tercero sin marcar crea 2 ciudadanos, 2 miembros (`fuente = padron`, `verificado = false`) y 2 relaciones con sus recíprocas; del tercero no queda nada en base de datos **[negativo]**.
**TF-PAD-25 — Parentesco obligatorio** **[negativo]**: una fila marcada sin relación no se puede confirmar (validación en servidor).
**TF-PAD-26 — Sin relación de parentesco**: crea el miembro y ninguna relación.
**TF-PAD-27 — Ya en VIDA**: un conviviente que ya es ciudadano se enlaza sin duplicarlo ni cambiar sus datos; uno que ya es miembro activo sale deshabilitado y no se duplica.
**TF-PAD-28 — Protegidos fuera** **[negativo]**: un conviviente `protegido` del Padrón y un ciudadano protegido que el usuario no puede ver no aparecen en la lista ni en el HTML.

## Grupo F — Panel de unidad de convivencia

**TF-PAD-29 — Botón y permisos**: el botón aparece con documento y permiso de gestión; no aparece sin documento ni para VVG, y la acción directa al componente para una VVG se rechaza sin llamar al conector **[negativo]**.
**TF-PAD-30 — Consulta desde el panel**: con `33333333P`, la lista muestra 1 conviviente (el protegido no) y al confirmar se añade a la unidad existente.

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Servicio genérico | TF-PAD-01..05 | |
| B — Mock | TF-PAD-06..10 | |
| C — Conector ePob/Conecta | TF-PAD-11..18 | |
| D — Alta | TF-PAD-19..23 | |
| E — Lista de convivientes | TF-PAD-24..28 | |
| F — Panel de unidad de convivencia | TF-PAD-29..30 | |
