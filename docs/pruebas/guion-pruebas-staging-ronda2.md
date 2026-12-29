# VIDA360 1.0 — Guion de pruebas de aceptación en staging (ronda 2)

**Estado:** guion aprobado como base de la ronda 2; pendiente de recuperar los casos originales y de ejecutar la ronda.  
**Fecha:** 26 de diciembre de 2026. **Revisión de preparación y casos afectados:** 29 de diciembre de 2026.

## 1. Objetivo y alcance

Comprobar el funcionamiento de la versión candidata de VIDA360 1.0 desde los perfiles operativos y de administración, repetir los casos afectados por las correcciones de la ronda 1 y comprobar los cambios posteriores. El guion es un artefacto de aceptación manual, independiente del BACKLOG y de los tests automatizados definidos en las especificaciones.

No sustituye a los tests funcionales automatizados ni valida por sí mismo la infraestructura, la integración real de Madrid o los textos municipales. La especificación funcional vigente determina el resultado esperado ante cualquier discrepancia. Las decisiones funcionales A, B y C de 26–27 de diciembre y los cambios de 28 de diciembre están implementados en el repositorio y documentados. Comprobar la versión efectivamente desplegada antes de ejecutar sus recorridos; la aceptación manual sigue pendiente.

### Referencias
- `docs/instrucciones-cli/2026-11-correcciones-staging-ronda1.md`: correcciones R-01 a R-08 y TF-STG-01 a 31.
- `docs/principios-vida360.md`, `docs/decisiones-tecnicas.md`, `docs/design-system/README.md` y especificaciones de los módulos afectados.
- `docs/mundos.md`, `docs/seeders.md` y `docs/puesta-en-produccion.md`: preparación segura y comprobaciones técnicas.

**Limitación:** el guion original de 90 casos, identificado en BACKLOG como `docs/guion-pruebas-staging-2026-11.md`, y el resultado detallado de la ronda 1 no aparecen en el repositorio consultado. El apartado 3 preserva sus identificadores y las pruebas adicionales inventariadas. Antes de aprobar este guion, recuperar ambos documentos, identificar los pasos y resultados exactos y completar los casos que falten. No se inventan los enunciados de los casos históricos.

## 2. Preparación y registro

1. Registrar versión/commit, entorno, paquete municipal, mundo o escenario ficticio autorizado, fecha, navegadores y participantes. Confirmar CI y disponibilidad de los perfiles de prueba.
2. Cargar o preparar únicamente datos ficticios en un entorno autorizado conforme a `mundos.md`. Usar el escenario vigente de CIAM y CSS o uno equivalente; los seeders históricos ya no constituyen una instrucción de carga. Los alias, personas y días de diciembre citados abajo son referencias de la ronda anterior: comprobar su correspondencia con los escenarios actuales y adaptar las fechas al cuadrante disponible.
3. Identificar cuentas de administración del sistema, administración de usuarios, supervisión de centro y superior, intervención (TS, psicología, abogacía), consulta básica y tramitación; incluir perfiles con varios roles y centros, alguien fuera del ámbito y un caso sin centro.
4. Verificar entorno y aislamiento antes de cambiar permisos, detener procesos o restaurar datos. Local y staging compartían la base según el acuerdo histórico y el plan de implantación; no emplear esa base para cambios destructivos, pruebas de instantáneas o instalación desde cero. Realizar esas pruebas en destino desechable aprobado. No enviar avisos reales a ciudadanos ni usar datos reales.
5. Cada caso empieza con sus precondiciones comprobadas; registrar por ID: ejecutor, resultado (OK / fallo / bloqueado / no aplicable), evidencia anonimizada, incidencia y repetición. Restituir únicamente la configuración temporal autorizada. En caso de fallo comprobar también accesos por URL cuando la interfaz no muestra una acción.

### 2.1 Preparativos específicos del entorno de staging

Comprobar estos pendientes históricos antes de la ejecución y acordar las actuaciones con la administración del entorno. No presuponer que sigan pendientes ni modificar datos reales.

- [ ] Ámbitos territoriales: el indicio del 25 nov (CSS Arganzuela/Entrevías sin ámbito) es histórico. Desde el 27 dic el paquete Madrid declara ámbitos provisionales por barrios y los mundos geocodifican y asignan al crear a las personas. Verificar paquete/callejero y dominios de prueba efectivamente cargados. Contrastar la adscripción por domicilio y casos sin cobertura; no presumir ámbitos oficiales ni reasignar automáticamente personas ya existentes. La fuente oficial de zonas por secciones censales se gestiona en el plan de implantación.
- [ ] Preparación posterior a los cambios del 27–28 dic: en el entorno de demo autorizado o en destino desechable si hay que recrearlo, comprobar fichas de áreas del encargo y sus enlaces de datos iniciales, sigla PISO, etiquetas de objetivos generales del paquete y `APP_LOCALE`/`APP_FALLBACK_LOCALE` de acuerdo con la configuración aprobada. El paquete no actualiza la configuración ya existente; preparar datos solo por el circuito autorizado. Verificar que las prescripciones históricas de participantes del mundo CIAM ya no se atribuyen al usuario auxiliar que perdió intervención (DS-2026-12-01-20; el YAML las atribuye a un profesional de intervención). No se acredita la preparación por la publicación del código.
- [ ] Cuentas de demo: comprobar que la recreación o rotación autorizada no conserva credenciales históricas activas. La supresión de credenciales de un documento no altera cuentas ni el historial Git; cualquier actuación sobre cuentas o historial exige autorización específica.
- [ ] En una copia con solicitudes de aprobación de roles anteriores al cambio, verificar que las pendientes sin origen/alcance registrado requieren reformulación desde la edición del usuario. Preparar un caso ficticio para esa aceptación, sin activar roles por vías alternativas.
- [ ] Casos de `abogada.ciam` (25 nov): revisar las HS de prueba 941–944 y repartirlas según el circuito de supervisión vigente; si sigue interviniendo la abogada, el TSR le hará el encargo correspondiente. Verificar los IDs en el escenario actual.
- [ ] Correo de pruebas: configurar `MAIL_*` y `COMUNICACIONES_CORREO_ACTIVO=true` con remitente/destino controlados; comprobar `comunicaciones:probar correo <dirección>`. Sin canal habilitado, recuperación por vía alternativa y envíos `sin_canal`.
- [ ] DNI/NIE de firmantes: preparar identificadores ficticios de los profesionales (18 en el inventario del 3 dic, DS-2026-12-03-04); comprobar la custodia documental y el fichero de clave maestra conforme al runbook, por el administrador.
- [ ] Segundo administrador de sistema (caso #41): preparar cuentas de prueba independientes para aprobación de roles y vigilancia.
- [ ] Prestación de derivación al PIA (`DER-PIA`, ausente en la comprobación del 28 nov): preparar una prestación de derivación ficticia conforme a la especificación para probar el recorrido.
- [ ] Recuperar `docs/guion-pruebas-staging-2026-11.md` y `docs/resultados-staging-ronda1-2026-11-23.md`; completar §3.
- [ ] Verificar la vigilancia horaria externa y el modo de ejecución de cron/cola conforme al runbook y al plan de implantación, antes de R2-31.

### 2.2 Inventario histórico de datos de prueba por revisar

Antes de usar la copia de staging, contrastar los siguientes indicios del BACKLOG anterior con el estado actual. No son instrucciones para modificar la base compartida ni eliminar copias. Si revelan un defecto reproducible del producto, registrar una incidencia de desarrollo.

- Ficha 14 huérfana (valoración de `tec.ciam` sin apunte); `adm1.css` con `consulta_basica` en Spatie pero no en `usuario_rol`; dato de sexo `H` (corregir por el circuito autorizado de ficha, no con SQL directo).
- Campos añadidos manualmente a la ficha #2 «Situación de vivienda».
- 96 direcciones de texto libre no normalizadas (58 sin número, 38 fuera de callejero).
- Tras la limpieza de cuentas de demo: copia histórica de 17 nov pendiente de decisión de conservación, dos profesionales sin usuario y 58 historias sin los planes de esas cuentas.
- Historias de demo sin `fecha_apertura`, `fecha_cierre` ni `sia_contacto_id`: revisar si procede adaptar los escenarios.

## 3. Regresión de la primera ronda

Recuperar los enunciados originales y repetir como mínimo estos identificadores: **INF-01, INF-08, EST-02 a EST-09, EST-12, VEN-01 a VEN-05, CBA-01, CBA-21**. Contrastar con las ocho correcciones de noviembre y añadir cualquier caso afectado que falte. No validar un caso solo porque haya un test automatizado equivalente.

| ID nuevo | Recorrido de regresión complementario | Resultado esperado |
|---|---|---|
| R2-01 | Primer acceso, preferencia de inicio de dirección CIAM y CSS; cambiarla y volver a entrar. | Bienvenida cuando corresponde, una única superficie operativa, preferencia persistida y páginas disponibles según permisos. |
| R2-02 | Coordinación CIAM: abrir una ficha. Comparar con dirección CIAM. | Coordinación sin permisos extra ve los elementos de lectura permitidos (prestaciones activas), no historial de atenciones, documentos ni enlace a HS; no gestiona Documentos, Informes ni Tipos de slot en backoffice. Dirección con los roles previstos accede al alta y a las acciones autorizadas. |
| R2-03 | Consulta básica y tramitación adscritas: buscador, ficha, alta, relaciones, citación y retirada de documento; repetir con acceso directo. | Solo acciones previstas en sus especificaciones, sin ampliar el ámbito o revelar datos restringidos. Errores comprensibles. |
| R2-04 | Informe de HS: vista previa, PDF, firma con AutoFirma de escritorio, subida y anulación; PISO firmado desde plan principal. | Documento correcto, firma y versión verificadas, anulación y auditoría según especificación. |
| R2-05 | Actividades: vincular una prestación; inscritos, cancelar sesión, baja; «Inscribir en actividad» y «Prescribir recurso» → sesión. | Los estados, vínculos y resultado de cada acción son coherentes y visibles a los roles competentes. |
| R2-06 | Usuario sin centro y acceso a una HS; baja de profesional con y sin impedimentos; documentos con varios roles. | Ámbito y lectura conforme a R1/R3; no se omiten casos o citas de referencia ni se conceden permisos por error. |

## 4. Autenticación, comunicaciones y aprobación de roles

| ID | Recorrido | Resultado esperado |
|---|---|---|
| R2-07 | Administración crea usuario o asigna contraseña temporal; entrar por aplicación y /admin. | Solo cambio de contraseña y cierre de sesión hasta el cambio; después, acceso normal. Comprobar la política centralizada vigente y el cambio tras configurar una regla más estricta en Filament, tanto en el alta y cambio por administración como en el cambio propio, restablecimiento y alta inicial; no basta con validar solo la interfaz. |
| R2-08 | Cinco fallos consecutivos, mismo identificador e IP; alternar portales, intentar luego la correcta; repetir con cuenta inexistente controlada. | Bloqueo compartido, mensaje indistinguible, una sola entrada de auditoría de bloqueo; tras el plazo previsto, circuito normal. |
| R2-09 | Correo activo en staging y envío controlado: recuperar contraseña por enlace, cambiarla y recibir aviso. Solicitar para una dirección inexistente de prueba. | Enlace válido y cambio efectivo, aviso de cambio, mismo mensaje al solicitante y ningún envío para cuenta inexistente. |
| R2-10 | Correo desactivado; solicitar recuperación. Probar SMS simulado con `comunicaciones:probar sms` en entorno habilitado. | Circuito alternativo documentado; SMS en bandeja de pruebas, no envío real. |
| R2-11 | Una asignación de rol sujeto a aprobación genera pendiente; probar aprobador competente distinto con `supervision` y `adm_usuarios`, asignador, destinatario y actor fuera de rama. En adscripción a un único centro, comprobar la UO superior al asignador. Repetir desde operativa y Filament. | No autoaprobación ni resolución por el destinatario, no concesión de privilegios sin aprobación; misma autorización en ambas interfaces, listados y acciones directas. |
| R2-12 | Denegar una asignación con motivo; verificar caso sin aprobador ordinario y cambio sobrevenido de adscripción/permiso. | Motivo y auditoría; ningún privilegio derivado de una aprobación denegada. Respaldo mediante `adm_sistema` distinto del asignador y destinatario solo cuando no exista el aprobador ordinario correspondiente. |
| R2-35 | Probar adscripciones a N centros con UO superior común competente; repetir sin UO superior común competente, con aprobación de cada supervisor de centro, una pendiente o denegada. | Un único supervisor competente de la UO común con ambos roles puede aprobar el conjunto; sin ese superior común, cada supervisor de centro con ambos roles aprueba su centro. Nadie resuelve una asignación propia ni la propia solicitud. No se activa el rol global hasta reunir todas las aprobaciones exigidas. Una denegación conserva la solicitud abierta, sin activar el rol; al reformular hay nueva revisión y nuevas aprobaciones, sin cerrar adscripciones existentes automáticamente. Comprobar también la ampliación por nueva adscripción y por movimiento de una UO: no concede ámbito adicional hasta aprobarse y no pierde el previamente autorizado. |

## 5. Ciudadanía, búsqueda y protección

| ID | Recorrido | Resultado esperado |
|---|---|---|
| R2-13 | Padrón simulado: alta con convivientes (caso histórico `11111111H`); intervención y consulta básica, ficha, gestionar UC y verificar residencia. | Titular sin duplicar, convivientes y residencia coherentes; acciones autorizadas por perfil. |
| R2-14 | Padrón simulado: no empadronado (`44444444A`); caída del Padrón (`66666666Q`); repetir perfiles del caso anterior; añadir conviviente que no figura en Padrón desde alta. | Distinguir no empadronamiento de fallo técnico y respetar las vías documentadas de alta y convivencia con sus justificaciones. |
| R2-15 | Profesional de intervención autorizado marca la protección de una persona con motivo; dirección competente la retira con motivo. | Protección y retirada expresas, trazables y según permisos de ciudadanía §6.3; controles negativos con roles no competentes. |
| R2-16 | Consulta básica ve cita de persona protegida de otro centro; comparar vista en centro competente, agenda y documento compartido entre dos personas. | No nombre, documento ni teléfono donde no procede; nombre conforme a `nombreEnAgenda()`; el documento compartido sigue la restricción más fuerte. |
| R2-36 | Con los ámbitos de prueba preparados, comprobar asignación por domicilio y derivación al PIA con prestación configurada. | Adscripción territorial y derivación conforme al ámbito y a la especificación aplicable. |
| R2-17 | Buscar prefijos «garc», «garc lop», entrada de menos de tres letras y filtro de nacimiento con datos ficticios equivalentes. | Búsqueda por principio de palabra, aviso para entrada insuficiente, filtro correcto; resultados dentro de las reglas de protección. |

## 6. Consentimientos

Preparar los casos ficticios equivalentes a Lucía, Mateo y Diego; utilizar perfil psicología CIAM y consulta básica de ventanilla.

| ID | Recorrido | Resultado esperado |
|---|---|---|
| R2-18 | Abrir tarjetas: autorización otorgada de Lucía, Mateo con requisito de actividad pendiente, Diego con consentimiento reservado (vía art. 156). Comparar perfiles autorizados y no autorizados. | Estado y marca BORRADOR si la versión no está validada; atajo de requisito pendiente; consentimiento reservado no visible a consulta básica sin autorización, ni revelado por mensajes. |
| R2-19 | Generar e imprimir hoja para Mateo, subir escaneo ficticio firmado, revisar; consultar «Consentimientos pendientes». | Estados y documentos del circuito conforme a §6; la lista cambia tras la revisión y respeta permisos. |
| R2-20 | Inscribir a Mateo en actividad con requisito salvable no satisfecho (antes de completar R2-19 o con un caso equivalente); preparar plan psicológico de Diego y de otro menor que carece del requisito. | La inscripción exige justificación si se salva; el plan con requisito bloqueante no satisfecho no se crea; con requisito satisfecho procede conforme al permiso. |
| R2-21 | Registrar y revisar consentimiento por vía art. 156, con menor y mujer identificada en el caso, ninguno protegido; repetir con una persona ya protegida, rechazo de propuesta y usuario no autorizado. | Según decisión C aprobada: propuesta no automática, elección individual explícita y motivada al revisar el consentimiento; no se cambia a nadie sin autorización; no se repite el marcado de una persona protegida ni se revela información a quien no puede verla. Registrar/revisar consentimiento no equivale a marcar protección. |

## 7. Agenda y citación

Usar semanas con citas, huecos, reuniones, ausencias y urgencias equivalentes a los escenarios de diciembre, conforme a las especificaciones de agenda y agenda de centro.

| ID | Recorrido | Resultado esperado |
|---|---|---|
| R2-22 | Crear cita ordinaria; ajustar cuadrante desde el día siguiente (descanso/ausencia de 15 minutos, con cita coincidente); verificar perfil horario. | Duración según tipo de centro, ajuste efectivo en fecha prevista, aviso con cita afectada y profesional verificado en cuadrante publicado. |
| R2-23 | Ventanilla CIAM: Citación → Agenda del centro, días y semanas. Incluir reunión, cita protegida de su centro, ausencia prolongada de profesional y cuenta con solo consulta básica. | Reunión identificada sin título sensible, cita protegida de su centro según reglas de nombre, ausencia visible, cuenta sin rol con cita no figura ni ofrece huecos. |
| R2-24 | Dar cita en hueco libre por teléfono, reprogramar en modo mover con motivo, cancelar abriendo nueva solicitud, buscar cita y «Ver en la agenda»; probar reserva urgente en modos ordinario y urgente. | Estados, motivo y nueva solicitud correctos; selección/visualización de la cita; reserva urgente solo disponible cuando procede. |
| R2-25 | Dirección CSS ve su agenda y trata de abrir agenda CIAM mediante URL; dirección CIAM accede y la elige como inicio; TS solo intervención. | Ámbitos respetados (fuera de ámbito, 403); preferencia según permisos; TS sin entrada de agenda de centro. |
| R2-26 | Semana resumida, modo mover, ventana del día y vista de día del centro; pulsar celda, cita y hueco, cerrar con Esc/X. | Semana: libres, ocupación, citas, primer hueco y propuestos en modo mover; ventana de día navegable; día sin columna de horas, huecos/citas legibles, bloques sin texto repetido, urgencias y cabeceras según design system y especificación. |
| R2-27 | Solo entorno aislado/restaurable: quitar temporalmente `intervencion` de roles con cita del tipo CIAM y repetir agenda/bandeja; restaurar configuración autorizada. | Profesionales y huecos dejan de ofrecerse según rol con cita, recuperación al restablecerlo. |

## 8. Documentos y firma

| ID | Recorrido | Resultado esperado |
|---|---|---|
| R2-28 | Perfil de profesional: comprobar DNI/NIE; intentar firma sin identificador y subir PDF firmado con certificado de otra persona (identidades de prueba). | Mensaje claro y rechazo previsto; no validar firma ajena. |
| R2-29 | Cerrar HS con prescripciones en curso; consultar retención documental y reabrir HS. | Advertencia sobre prescripciones; documentos retenidos al cierre y levantamiento de retención al reabrir según especificación. |
| R2-37 | Subir un fichero ficticio de cero bytes o reproducir la incidencia histórica TF-DOC-ING-01 con la interfaz y navegador de la ronda. | Rechazo conforme a la validación del módulo, sin incorporar un documento vacío ni dejar custodia incoherente. Si reaparece la incidencia, anotar navegador, versión, pasos y abrir defecto de producto; el fallo histórico no se había reproducido. |

## 9. Intervención comunitaria

| ID | Recorrido | Resultado esperado |
|---|---|---|
| R2-30 | Circuito completo comunitario en CIAM Puente de Vallecas o escenario equivalente: dirección, psicología, abogacía y ventanilla, desde la configuración de las actividades hasta sesiones, participación y gestión cotidiana. | Resultados de `docs/modulo-intervencion-comunitaria.md`, acciones limitadas por perfil, trazabilidad; repetir los flujos de inscripción, prescripción y baja de R2-05 donde proceda. |

## 10. Operación, instalación y mundos: aceptación en destino autorizado

Estos casos requieren operación por el administrador; no ejecutar comandos destructivos en staging compartido.

| ID | Recorrido | Resultado esperado |
|---|---|---|
| R2-31 | Con vigilancia configurada por el administrador y entorno saludable, ejecutar `sistema:vigilar`; en destino aislado autorizado simular latido del planificador ausente más de una hora y repetir vigilancia. | «Todo en orden» en destino sano; aviso único a `adm_sistema` mientras persista el fallo, correo si habilitado. Restablecer el entorno y comprobar recuperación. |
| R2-32 | Instalación desde cero siguiendo README y runbook, sin conocimiento previo, en destino desechable; verificar capa base y paquete municipal. | Instalación reproducible, configuración explícita, sin datos ficticios de mundos en el núcleo/paquete; incidencias documentales o de código registradas. |
| R2-33 | En destino autorizado desechable: cargar mundo, simular, verificar idempotencia/procedencia, sustituir mundos y crear/restaurar instantánea según §8 de `docs/mundos.md`. | Conservación de la base y configuración municipal, controles de seguridad y consistencia según especificación. No tocar staging compartido ni producción. |
| R2-34 | Recorrer los manuales de usuario y administración con perfiles y centros representativos, usando datos ficticios. | Instrucciones reproducibles, navegación y permisos correctos; lagunas trasladadas a la documentación del producto. |

## 11. Cierre de la ronda

Completar los IDs históricos de §3 y registrar el resultado individual de cada caso. Resumen de ejecución: versión, fecha, casos OK, fallidos, no ejecutados/bloqueados y no aplicables con justificación; incidencias enlazadas; responsable de aceptación y decisión.

Un defecto de software, seguridad o documentación del producto detectado en esta ronda se incorpora al BACKLOG con evidencia, impacto y criterio de reproducción. La aceptación no se da por cerrada por el mero hecho de disponer de tests automáticos ni por haber generado este guion. Separar los pendientes municipales (checklist de implantación) y los impedimentos del entorno de los defectos de desarrollo.
