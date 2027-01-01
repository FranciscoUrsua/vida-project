# Principios de Diseño de VIDA 360
## Contexto, marco competencial y decisiones arquitectónicas fundamentales

> Este documento recoge los principios que deben guiar el desarrollo de VIDA 360. No es documentación técnica, sino el marco conceptual que explica *por qué* el sistema está diseñado como está. Debe leerse antes de tomar decisiones de arquitectura o implementación, y actualizarse cuando esas decisiones evolucionen.

---

## 1. Contexto organizativo

El contexto que sigue describe el modelo de referencia de Madrid, no una organización obligatoria para todos los municipios. VIDA es una solución genérica: las estructuras organizativas, centros, tipos, catálogos y datos territoriales propios de cada municipio se incorporan mediante configuración y paquetes municipales; no forman parte del núcleo. Ver §4.2 y `decisiones-tecnicas.md` §20.

### 1.1 La Atención Social Primaria como puerta de entrada universal

El modelo organizativo de los servicios sociales municipales es análogo al sanitario. Toda persona tiene asignado un **centro de servicios sociales** y un **Trabajador Social de Referencia (TSR)** según su dirección postal. El TSR es el gestor global del caso: conoce la situación integral de la persona, coordina las intervenciones activas y decide las derivaciones a atención especializada.

La **Atención Social Primaria (ASP)** es la puerta de entrada universal al sistema. El primer contacto de una persona con los servicios sociales municipales pasa, en la inmensa mayoría de los casos, por ASP.

### 1.2 El Servicio de Información y Asesoramiento (SIA)

Antes de llegar al TSR, la primera recepción la realiza el **SIA**. El profesional del SIA atiende a la persona que llega con una demanda, evalúa su situación de forma preliminar y toma una de dos decisiones:

- **Informar y orientar**: si la demanda corresponde a prestaciones de otra administración o no requiere intervención municipal, proporciona la información necesaria y registra la interacción.
- **Derivar al TSR**: si la persona puede tener derecho a prestaciones municipales, programa una cita con el trabajador social de referencia que le corresponde por domicilio.

El Ayuntamiento de Madrid ha desarrollado un sistema RAG (*Retrieval-Augmented Generation*) que asiste al profesional del SIA en esta primera valoración, consultando la documentación del catálogo de prestaciones. Su uso es optativo y debe integrarse como herramienta de apoyo, no como sustituto del criterio profesional.

### 1.3 Atención Especializada

El TSR de ASP puede derivar a la persona a **atención especializada** cuando detecta necesidades que requieren intervención específica: dependencia, infancia y familia, inserción sociolaboral, salud mental, etc. El profesional especializado trabaja su ámbito de forma autónoma, pero la Historia Social de la persona es única y el TSR mantiene la visión global.

### 1.4 Puertas de entrada alternativas

En Madrid existen, entre otros, tres ámbitos con puerta de entrada propia, por razones de seguridad o por las características específicas de la población atendida:

**Violencia de Género (VG):** Dispone de circuito de acceso independiente para proteger a las víctimas. Una vez estabilizada la situación, se produce integración con ASP cuando procede, aunque el seguimiento especializado continúa en paralelo.

**Personas Sin Hogar (PSH):** También tiene puerta de entrada propia. A diferencia de VG, la atención continuada se mantiene predominantemente en el departamento de PSH dadas las características de esta población, aunque existe conexión con ASP.

**Centros Integrales de Atención a la Mujer (CIAM):** combinan prestaciones asociadas a violencia de género con otras especializadas (empoderamiento, formación, actividades comunitarias, orientación jurídica y psicológica). Sus usuarias pueden llegar sin haber pasado antes por ASP y sin PISO previo. Idealmente se integrarán en ASP, pero no es requisito para ser atendidas. Las urgencias por violencia de género no se atienden en el CIAM: se derivan a los sistemas específicos de atención a víctimas.

En todos los casos, la Historia Social de la persona es única en el sistema. La puerta de entrada alternativa no implica un expediente separado, sino un flujo de acceso diferenciado. Cuando el servicio de entrada alternativa trabaja con plan de intervención propio, ese plan puede nacer sin plan de ASP previo (ver principio 3.8).

---

## 2. Marco competencial

### 2.1 Tres tipos de interacción, no uno solo

VIDA distingue explícitamente entre tres situaciones competenciales, que implican flujos y registros distintos:

**Informar sobre prestaciones ajenas.** Cuando la demanda corresponde a prestaciones de otra administración (Comunidad Autónoma, Estado, Diputación), el profesional proporciona información y orientación. Se registra como prestación de tipo *información* (según el catálogo configurado por el municipio), con una observación sobre la información concreta prestada. No se abre Historia Social, pero queda traza de la interacción vinculada al ciudadano.

**Colaborar en tramitaciones compartidas.** Algunas prestaciones implican que el Ayuntamiento realiza ciertos pasos de la tramitación y otra administración realiza otros, habitualmente en el marco de un convenio de colaboración. Esto requiere un mecanismo de intercambio de información entre administraciones. En la práctica, cuando el otro sistema no dispone de API, este intercambio se realiza mediante ficheros estructurados (Excel). Ambos modos —API e importación/exportación de ficheros— son realidades permanentes del ecosistema administrativo, no soluciones provisionales.

**Gestionar íntegramente una prestación municipal.** Cuando la prestación es propia del Ayuntamiento, prestada con recursos propios o contratados, si requiere intervención profesional, se abre explícitamente una Historia Social y se establece un Plan de Intervención con sus seguimientos. La participación en una actividad o una atención informativa no exige abrirla. Ver `modulo-ciudadania.md` §1.1 y `modulo-atencion.md`.

### 2.2 Prestaciones externalizadas

Muchas prestaciones municipales se prestan a través de empresas o entidades contratadas, que disponen de sus propios sistemas de información. El intercambio de datos con estos proveedores se realiza habitualmente mediante ficheros periódicos (Excel mensual de personas atendidas, para control de facturación). VIDA debe ser capaz de importar estos ficheros, hacer *matching* con ciudadanos existentes en el sistema y registrar la actividad para completar la visión 360.

### 2.3 VIDA no es un gestor de expedientes administrativos

Las prestaciones económicas y algunas prestaciones de servicio con mayor complejidad administrativa se gestionan a través de un sistema de expedientes administrativos propio del Ayuntamiento. VIDA interactúa con ese sistema para tres operaciones concretas: iniciar una solicitud, consultar el estado de tramitación e incorporar la resolución a la Historia Social. La tramitación interna del expediente es responsabilidad del gestor externo, no de VIDA.

---

## 3. Principios de diseño

### 3.1 Sin valores de negocio hardcodeados

Los catálogos, estructuras de valoración, plantillas de planes y clasificaciones son configurables desde backoffice sin necesidad de desarrollo. Este principio no aplica a valores que el código necesita conocer para tomar decisiones de lógica de negocio — esos van como enums PHP (ver principio 4.2).

### 3.2 Diferimiento explícito sobre ambigüedad

Las decisiones no maduras se documentan explícitamente como diferidas con su justificación, en lugar de resolverlas prematuramente o ignorarlas. El registro operativo único es `BACKLOG.md`; se conserva la justificación y la condición de resolución en el registro DS correspondiente o en el contexto de la especificación, con una referencia desde BACKLOG, sin mantener un segundo inventario de pendientes. Ver `AGENTS.md` §1.1.

### 3.3 Separación de dimensiones en permisos

El rol (¿qué puede hacer?) y la UO (¿dónde puede hacerlo?) son dimensiones independientes que se evalúan secuencialmente. Los roles son globales al usuario; la UO determina dónde los ejerce. Un mismo usuario puede tener varios roles y estar adscrito a varias UO. Esta separación estructural no debe colapsarse en una única dimensión.

**Los roles se asignan individualmente, por lo que la persona debe hacer en su servicio.** No se deducen de su cargo ni de su titulación: una abogada puede tener rol `intervencion` en un CIAM y `consulta_profesional` en el Servicio de Orientación Jurídica; una directora de centro tiene `supervision` y, si interviene con casos, también `intervencion`. El cargo puede servir para *sugerir* roles en el alta, nunca para asignarlos. Tampoco el cargo ni el nombramiento (por ejemplo, director de centro) autorizan nada: autoriza la policy de la operación, que verifica los permisos y el ámbito organizativo y aplica las reglas específicas del recurso. Los roles asignan permisos y solo intervienen directamente en las excepciones funcionales expresamente aprobadas.

Resolver una regla organizativa creando roles o perfiles específicos ("intervención sin planes", "rol de psicóloga") o cruzando rol y UO lleva a la proliferación de perfiles que este principio pretende evitar. Qué profesional ejecuta cada acto dentro de lo que su rol permite se rige por el principio 3.15.

### 3.4 El expediente pertenece al ciudadano, no al profesional

El expediente social no es "propiedad" del trabajador social que lo gestiona. Pertenece al ciudadano. Este principio tiene consecuencias concretas sobre el modelo de acceso:

- La consulta de la Historia Social no está limitada al profesional responsable; se concede según los permisos y las reglas de acceso de `modulo-usuarios-permisos.md`, incluida la protección especial (§3.7).
- La edición exige permiso y ámbito de gestión; cada recurso (ficha, Historia Social, plan, prestación, apunte) tiene además sus reglas particulares. Ser responsable de un recurso no convierte al profesional en propietario de los datos.
- Un profesional puede necesitar conocer si existe una intervención activa en otro departamento con la misma persona; la consulta transversal se somete a esas reglas.

La restricción de acceso como mecanismo de "propiedad" del profesional sobre su trabajo es un uso incorrecto del principio de privacidad y no debe estar soportado por el sistema.

### 3.5 Seguridad por responsabilidad, no por obstáculos

El acceso a la información del ciudadano no se protege principalmente mediante barreras de acceso, sino mediante trazabilidad y responsabilidad. El principio rector es: **acceso amplio, auditoría total, visibilidad de la traza**.

**Acceso:** el profesional con los permisos de lectura y acceso pertinentes puede consultar Historias Sociales aun fuera de su ámbito, sin justificación previa para la consulta libre de personas no protegidas. La gestión requiere el ámbito y los permisos de la operación. La consulta por un plan en curso en un centro del equipo no concede edición de la ficha ni de la Historia Social. La supervisión sin intervención no abre la Historia Social (R2). Ver `modulo-usuarios-permisos.md` §§1.5, 2 y 3.

**Trazabilidad:** todas las operaciones sobre datos de ciudadanos quedan registradas, incluidas las de lectura. No existe acceso anónimo ni acceso sin huella en el sistema.

**Visibilidad de la traza con dos niveles:**
- El **TSR responsable** ve proactivamente las operaciones recientes sobre las historias de las que es responsable. El sistema se lo muestra sin que tenga que buscarlo, para que pueda detectar accesos no justificados.
- El **supervisor de UO** puede consultar, bajo demanda, todas las operaciones realizadas sobre ciudadanos relacionados con su UO.

Este modelo convierte la auditoría en un instrumento de *accountability* profesional y cultura organizativa, no solo de cumplimiento normativo. La transparencia interna es la mejor garantía de un uso responsable de la información.

**Excepción — personas especialmente protegidas:** fuera del ámbito y de las vías específicas de acceso autorizadas, la responsabilidad a posteriori no es suficiente: incluso la consulta exige aprobación previa vigente. Ver §3.7.

### 3.6 Auditoría visible, no solo técnica

Todo acceso a un expediente queda registrado: quién ha accedido, cuándo y qué ha hecho (lectura o edición). Este registro no es solo un log técnico interno: el trabajador social de referencia puede consultarlo desde la ficha de la persona. Si detecta un acceso que no comprende, puede preguntar al profesional que lo realizó.

Este mecanismo convierte la auditoría en un instrumento de *accountability* profesional y de cultura organizativa, no solo de cumplimiento normativo. La transparencia interna es la mejor garantía de un uso responsable de la información.

### 3.7 Personas especialmente protegidas

Determinadas personas requieren una protección adicional de su información. La regla de acceso se aplica al indicador de protección de la persona y, cuando corresponda, al de su Historia Social. No se resuelve por el nombre del colectivo. Se mantienen los circuitos específicos de alta (en particular VVG, §4.1).

El acceso se evalúa en las policies mediante los permisos, el ámbito reducido de gestión y las vías específicas previstas en las especificaciones: RN-17 a RN-19 de `modulo-tipo-centro.md`, lectura por equipo de un plan en curso, encargo profesional en sus condiciones y aprobación de acceso vigente. La consulta concedida no habilita la edición de la ficha o de la Historia Social. Fuera de esas vías se enmascaran los datos. Solo donde se solicita acceso (buscador, cabecera enmascarada y su modal) se muestran las iniciales junto a «Persona con protección especial» (DS-2026-12-12-03); no en otros listados.

Las reglas de quién marca y quién retira la protección especial se mantienen exclusivamente en `modulo-ciudadania.md` §6.3; las de acceso en `modulo-usuarios-permisos.md` §3. El diseño no debe hardcodear nombres de colectivos ni de servicios municipales.

El diseño inicial citaba VVG y menores y contemplaba un acceso preautorizado de urgencia. La concreción del alcance de la protección de menores y del eventual régimen de urgencia que no quede cubierto por las reglas vigentes está pendiente de contraste y decisión (BACKLOG). No se deduce una nueva autorización ni un marcado automático de este principio.

### 3.8 Modelo de planes de intervención

Una Historia Social puede tener varios **Planes de Intervención** activos simultáneamente, cada uno con su responsable y su ciclo de vida independiente:

**Plan de ASP (plan general):** Gestionado por el TSR. Tiene visión global de la situación e incluye todas las derivaciones activas a especializada. Es el mapa completo de la intervención con la persona.

**Plan de especializada (plan específico):** Gestionado por el profesional especializado. Autónomo en contenido y seguimiento, pero visible para el TSR. No editable por el TSR.

Las **derivaciones a especializada son prestaciones**. Se registran en el plan de ASP como una prestación más del catálogo. Esto crea automáticamente el vínculo trazable entre el plan general y el plan específico: el plan de especializada nace como consecuencia de una prestación de derivación en el plan de ASP. Consultando el plan de ASP se puede ver de un vistazo todo lo que está activo con una persona.

**Entrada directa.** Los servicios que son puerta de entrada alternativa (principio 1.4) pueden abrir su plan especializado sin plan de ASP previo. Es una propiedad configurable del tipo de plan (`admite_entrada_directa`), no una excepción ligada a un servicio concreto. Si la persona recibe después un plan de ASP, ambos planes conviven en la misma Historia Social sin vincularse retroactivamente.

### 3.9 Interoperabilidad pragmática

El sistema soporta dos modos de intercambio con sistemas externos —otras administraciones, gestores de expedientes, proveedores de servicios externalizados:

- **API**: cuando el sistema externo está preparado para ello.
- **Importación/exportación de ficheros estructurados**: cuando no lo está.

Ambos modos son realidades permanentes, no soluciones provisionales. El diseño debe tratarlos como ciudadanos de primera clase, no como parches.

La interoperabilidad no condiciona el modelo de captura. VIDA registra la información de la forma más útil para el profesional que la trabaja, y la correspondencia con los catálogos extensos de otras administraciones (HSU, SIUSS, reportes autonómicos y estatales) se resuelve a la salida, en una capa de traducción propia de cada destino: equivalencias, reglas de derivación y, cuando el origen es texto libre, clasificación asistida por IA bajo los principios 3.10 y 3.11. Que otro sistema necesite un dato con un desglose determinado no justifica trasladar ese desglose a la pantalla del profesional; si el dato no existe en VIDA, se valora añadir un campo ligero en una ficha configurable antes que reproducir la tabla externa.

### 3.10 La IA asiste, nunca decide

Ningún componente de inteligencia artificial en VIDA puede tomar decisiones sobre personas. La IA puede analizar situaciones, clasificar demandas, sugerir prestaciones adecuadas, detectar patrones o estructurar información no estructurada, pero toda acción con consecuencias para el ciudadano requiere validación explícita de un profesional. El sistema debe hacer visible cuándo una recomendación o clasificación proviene de un componente de IA, para que el profesional pueda valorarla como tal y no asumirla acríticamente.

Este principio aplica a cualquier funcionalidad de IA presente o futura: el asistente del SIA, la estructuración de notas en fichas, la detección de alertas, la sugerencia de prestaciones en planes de intervención, o cualquier otro componente.

### 3.11 Análisis de sesgo obligatorio antes de cualquier implantación de IA

Toda funcionalidad que incorpore inteligencia artificial debe ir precedida de un **análisis de posibles sesgos**, documentado y revisable. Este análisis debe considerar específicamente el impacto sobre los colectivos atendidos: personas con bajo nivel de alfabetización, hablantes no nativos de español, personas mayores, personas con discapacidad, personas en situación de exclusión social.

Una tecnología que produce peores resultados para parte de la población atendida no puede implantarse aunque mejore los resultados medios. La mejora tecnológica no puede traducirse en peor atención para las personas más vulnerables, que son precisamente el público central de los servicios sociales.

### 3.12 Multicanalidad como derecho, no como ventaja

El ciudadano tiene derecho a elegir el canal de comunicación con los servicios sociales. El sistema debe aspirar a soportar múltiples canales —presencial, telefónico, mensajería instantánea, digital— sin que ninguno de ellos ofrezca mejor atención o tiempos de respuesta más rápidos a quienes tienen más competencias tecnológicas. La multicanalidad es una herramienta de equidad, no de eficiencia selectiva.

La apertura de canales digitales no puede convertirse en un carril preferente para ciudadanos con mayores capacidades tecnológicas. Cuando se incorpore un nuevo canal, debe acompañarse de vías de interacción equivalentes y accesibles para personas con menos competencias digitales.

### 3.13 Toda interacción asistencial queda registrada, independientemente del canal

Una llamada telefónica, una visita presencial o un mensaje por un canal digital tienen el mismo valor asistencial. El profesional es responsable de registrar en VIDA las interacciones que se producen por canales no integrados técnicamente. El sistema debe facilitar ese registro.

El registro se vincula a la persona sin que ello obligue a abrir una Historia Social: una atención informativa o una actividad puede registrarse sin ella. Cuando procede la intervención, la Historia Social incorpora los sucesos de intervención y permite consultar la actividad anterior según los permisos aplicables. La apertura es un acto profesional explícito (ver `modulo-ciudadania.md` §1.1 y `modulo-atencion.md`).

La integración técnica de canales es incremental: las decisiones sobre cada canal (centralización, identidad, trazabilidad) deben tomarse antes de su implementación. Ningún canal puede implantarse si no garantiza el registro de las interacciones en el lugar que corresponde y el cumplimiento de los principios de privacidad y auditoría.

### 3.14 Separación entre indicadores operativos y analítica de negocio

Los dashboards del sistema (backoffice y front operativo) pueden mostrar indicadores de estado calculados directamente desde la base de datos del sistema mediante consultas simples. Esta práctica es legítima y no constituye una duplicación de la capa analítica.

El criterio que separa ambos dominios es funcional, no técnico:

**Va en el sistema operativo** si el dato responde a una pregunta que requiere una acción inmediata dentro de la propia aplicación: reasignar un caso, aprobar un rol, actuar sobre una lista de espera. El indicador es un acceso rápido, no un fin en sí mismo; debe tener siempre un destino al que lleva dentro de VIDA.

**Va en la capa analítica (por ejemplo, Power BI / datalake en Madrid)** si el dato responde a una pregunta de planificación, evaluación o rendición de cuentas: evolución temporal, comparativas entre UOs, tiempo medio de espera, perfiles de demanda. Estas preguntas no desencadenan ninguna acción dentro de la aplicación; su destino natural es una reunión, un informe o una decisión de política.

**Test de comprobación**: cuando el usuario ve el número, ¿hay algo en VIDA en lo que pueda hacer clic a continuación? Si sí, el indicador pertenece al sistema. Si la respuesta natural es "voy a comentarlo en el comité" o "voy a exportar esto", pertenece a la capa analítica.

Este principio protege el backlog: la petición de añadir un indicador al dashboard se evalúa siempre con este criterio, no con criterios de complejidad técnica.

**La responsabilidad de VIDA360 termina en la entrega de conjuntos de datos de calidad, fiables y seguros. Su explotación analítica corresponde a herramientas externas.** La [exportación para analítica](exportacion-analitica.md) es una capacidad transversal de extracción y transformación, no un módulo de inteligencia de negocio.

### 3.15 Responsabilidad profesional, no control por titulación

Un mismo rol reúne profesionales de titulaciones distintas. El rol `intervencion` lo tienen trabajadoras sociales, psicólogas, educadores, auxiliares de servicios sociales y, en los CIAM, abogadas. Todos pueden técnicamente crear planes, cumplimentar valoraciones o redactar informes.

El sistema **no restringe esos actos por titulación ni por colegiación**. Quién hace qué, y cuándo, lo determinan la responsabilidad personal y profesional de cada persona y los protocolos de cada centro. Una asesora jurídica no hace valoraciones ni informes que corresponden a Psicología o a Trabajo Social, igual que no lo haría fuera del sistema.

El papel del sistema es **hacer visible la desviación, no impedirla**:

- **Autoría inequívoca.** Todo acto profesional (entrevista, apunte, valoración, pase de escala, plan, informe) queda vinculado a su autor y a su fecha. Los actos que requieren firma, como los informes profesionales, los firma su autor.
- **Auditoría consultable por el supervisor.** El supervisor del centro puede consultar quién ha hecho cada acto sobre las personas de su UO (principio 3.5) y verificar que se ajusta a los protocolos.
- **Pasado reconstruible.** El cargo y la titulación del profesional son versionados (principio 4.3), de modo que siempre se puede saber qué perfil tenía el autor en la fecha del acto.

Este principio es coherente con el 3.5, «seguridad por responsabilidad, no por obstáculos», aplicado a los actos profesionales en lugar del acceso a la información.

**Condición de revisión:** si la experiencia muestra desviaciones que la auditoría no basta para corregir, o si una norma exige una reserva profesional verificable por el sistema, se reconsiderará un control preventivo. Se ha analizado y descartado por ahora un modelo de habilitación por titulación configurable por tipo de plan, informe, valoración y escala (septiembre 2026).

---

## 4. Principios técnicos

### 4.1 Colectivos con necesidades específicas de modelado

**PSH:** las personas sin hogar no tienen domicilio fijo. El sistema permite registro sin domicilio y asignación por criterios alternativos (coordenadas del lugar habitual de pernocta, zona de intervención del equipo de calle). Es una excepción estructural al modelo de ciudadano, no un subtipo: el mismo modelo admite ambas situaciones mediante campos opcionales y nivel de identificación configurable.

**VVG:** las víctimas de violencia de género tienen circuito de acceso independiente. La consulta al padrón **no se lanza** para este colectivo (no basta con ignorar la respuesta — la consulta misma no debe realizarse para no dejar traza en los logs del padrón). El domicilio registrado en VIDA puede diferir intencionadamente del padrón. La Historia Social es única; el circuito diferenciado afecta al flujo de acceso, no a la estructura del expediente.

### 4.2 Sin valores de negocio hardcodeados (técnico)

Complementa el principio 3.1 con la distinción técnica concreta: usar **enum PHP** cuando el código toma decisiones basándose en el valor (`match`, `if`). Usar **`catalogos_sistema`** cuando el valor es puramente descriptivo o clasificatorio y el código no lo referencia directamente. Los valores de `catalogos_sistema` **nunca** pueden referenciarse por nombre en lógica de negocio — si eso ocurre, el valor debe convertirse en enum.

### 4.3 Pasado inmutable

Ningún dato histórico se sobrescribe. Las entidades versionadas preservan el estado anterior, mediante nuevas filas temporales o instantáneas de la versión precedente y actualización del registro vigente (`Versionable`), según la especificación del recurso. Los hechos históricos y registros de auditoría conservan su propia inmutabilidad. Los errores se corrigen con trazabilidad explícita; cuando la entidad lo contempla se distingue `modificacion` de `correccion`. El objetivo es poder reconstruir lo registrado en una fecha pasada.

El pasado inmutable se extiende a la interpretación de los datos: VIDA guarda hechos con fecha, y toda interpretación posterior —deflactores, umbrales de referencia, tramos de clasificación, equivalencias con catálogos externos, codificaciones oficiales— es una capa derivada y versionada que nunca se escribe sobre el dato. Así, un cambio de criterio (una nueva definición de «nivel de ingresos», una nueva versión de un catálogo, otra codificación exigida por la Comunidad) puede aplicarse hacia atrás sin tocar lo registrado, y cualquier cifra calculada en el pasado puede reproducirse con el criterio que estaba vigente entonces. Ver decisiones-tecnicas.md, sección 19.

### 4.4 Todo logado

Toda operación sobre datos de ciudadanos queda registrada con usuario, timestamp, operación y resultado. Esto incluye operaciones de lectura. El log técnico (`audits`) es la fuente de verdad para la auditoría; la traza visible para el TSR y el supervisor es una proyección de ese log orientada al uso profesional.

### 4.5 API First

VIDA se diseña para la interoperabilidad mediante contratos de API explícitos, estables y diferenciados por capacidad y audiencia (DS-2026-12-20-01). La API permite a sistemas externos autorizados consultar o actuar sobre las capacidades que se hayan previsto para ellos; no obliga a exponer cada entidad interna ni todas sus operaciones CRUD. La interfaz externa no es un reflejo automático del esquema de base de datos. Cada contrato define su finalidad, operaciones, datos, autorización, trazabilidad y compatibilidad; su implementación y publicación se deciden según necesidades reales.

La API se estructura en cuatro facetas con contratos diferenciados por audiencia: operacional (proveedores, otras administraciones, sistemas municipales), analítica (datalake, inteligencia de negocio), pública (portal de datos abiertos) y ciudadano (carpeta social ciudadana).

La autorización de sistemas externos distingue la autenticación y alcance del sistema cliente de la identidad y autorización del usuario actuante, cuando corresponda. En operaciones con datos de ciudadanos se exige identificar al usuario actuante conforme al contrato aplicable. El diseño concreto se mantiene en `api.md`; el marco de integraciones (`marco-integraciones.md`) está pendiente de revisión y aprobación, no constituye por sí solo autorización para implementar conectores.

El compromiso de compatibilidad hacia atrás de la v1 es de mínimo 10 años. Una nueva versión de la API solo se crea si existe una nueva versión de VIDA que la justifique.
Ver docs/api.md para el diseño completo.

### 4.6 Adaptador como patrón por defecto para integraciones

Toda integración con sistemas externos se implementa mediante adaptadores, con mock activo por defecto salvo excepciones expresamente aprobadas. Ningún módulo funcional conoce la implementación concreta, solo la interfaz. El adaptador activo se selecciona por configuración, sin presentar datos simulados como reales. La geocodificación es una infraestructura interna: fuera de tests solo admite `ninguno` o un proveedor real configurado (§4.14).

### 4.7 Español por defecto

El código y la documentación propios se escriben en español. La regla, las excepciones por contratos externos y la prohibición de renombrados masivos se concretan en `AGENTS.md` §2.

### 4.8 Código autoexplicativo y documentación útil

Los comentarios y PHPDoc explican reglas de negocio, decisiones, efectos secundarios o restricciones no evidentes. No reiteran la firma ni el código. Ver `AGENTS.md` §2.

### 4.9 Tests automatizados como parte del desarrollo

Los tests no son una fase posterior. La especificación del módulo identifica los comportamientos observables que deben verificarse antes de la implementación. Se cubren las reglas críticas de autorización, incluidos casos negativos, y se reutilizan los tests existentes. Se aplican los criterios y límites de ejecución de `AGENTS.md` §5.

### 4.10 Cifrado en aplicación para datos sensibles

Se mantiene la exigencia de cifrado en la capa de aplicación de los datos personales del ciudadano, con claves fuera de la base de datos. Los campos cifrados no se consultan directamente por su texto; para búsquedas se emplean índices auxiliares según `decisiones-tecnicas.md` §4.3 y `modulo-ciudadania.md` §5.5. La existencia de campos estructurados o metadatos no cifrados en el modelo actual no equivale a una excepción aprobada: queda pendiente revisar y delimitar por campo la cobertura del principio, sin reducirla por vía documental (BACKLOG).

### 4.11 Abstracción y configuración sobre proliferación de módulos

Un módulo genérico configurable es preferible a múltiples módulos específicos. El módulo de centros gestiona los 15+ tipos de centros municipales mediante configuración, no mediante código separado por tipo. El módulo de planes de intervención gestiona tanto el plan de ASP como los planes de especializada mediante configuración del tipo de plan.

### 4.12 Filament para configuración, Livewire para operación

**Filament** gestiona la capa de configuración y backoffice: catálogos, plantillas, parámetros del sistema, usuarios y permisos. **Livewire** gestiona las capas operativas: el trabajo diario de los profesionales con ciudadanos, planes, apuntes y agenda. Esta separación es estructural y no debe mezclarse.

La separación funcional no implica dos sistemas visuales distintos. Filament y Livewire deben compartir el mismo lenguaje de interfaz, los mismos tokens de diseño y los mismos criterios de interacción. La diferencia entre ambas superficies debe ser de propósito, no de identidad visual ni de calidad de implementación.

### 4.13 Variable sexo en todas las entidades personales

El campo `sexo` se recoge en todas las entidades que representen personas físicas, desde el momento de su alta en el sistema.

### 4.14 Geoposicionamiento en todas las entidades con expresión física

Las coordenadas geográficas (latitud, longitud) se incluyen en todas las entidades que tienen expresión física: ciudadanos (domicilio), unidades de convivencia, centros, servicios. La geocodificación a partir de dirección postal se realiza mediante el adaptador `GeocodificadorInterface`. El proveedor es configurable; el valor por defecto es `ninguno` fuera de tests y `mock` en tests. Ver `decisiones-tecnicas.md` §9 y `geocodificacion.md`.

### 4.15 Preferir paquetes consolidados para funcionalidades transversales

Para funcionalidades transversales (roles/permisos, jerarquías, adjuntos, auditoría), se prefieren paquetes consolidados del ecosistema Laravel sobre implementaciones propias. La lógica de dominio específica de VIDA sí se implementa en código propio.

### 4.16 La IA propone, el equipo valida

Las herramientas de IA asisten al equipo, pero las decisiones arquitectónicas, de modelado y de comportamiento pertenecen al responsable del proyecto. El reparto de funciones, las fuentes protegidas y el procedimiento de decisiones, propuestas, instrucciones históricas y CHANGELOG mensual se rigen por `AGENTS.md` §1.1 y `decisiones-tecnicas.md` §6.

### 4.17 Anonimización como capacidad transversal

La anonimización y seudonimización no son funcionalidades de un módulo concreto: son una capacidad del sistema que se aplica en cualquier contexto donde el acceso a datos personales completos no sea necesario ni apropiado. Esto incluye la supervisión interna, la extracción analítica, la publicación en portales de datos abiertos y cualquier otro escenario de acceso restringido.

El sistema combina seudonimización, supresión, generalización y evaluación del riesgo (incluido k-anonimato) según finalidad y perfil versionado. La revelación controlada de identidad solo corresponde a usos operacionales autorizados. Para [exportación analítica](exportacion-analitica.md) se preserva el grano individual cuando sea seguro, minimizando antes la precisión; los microdatos longitudinales seudonimizados se tratan como personales. La configuración no autoriza técnicas, campos o usos nuevos por sí sola ni garantiza anonimato.

La anonimización es parte del cumplimiento del RGPD por diseño (privacy by design): ofrecer el nivel mínimo de datos necesario para cada finalidad no es una restricción, es un principio de diseño. Ver docs/anonimizacion.md.

### 4.18 Sistema unificado de frontend

La superficie operativa de VIDA (Blade/Livewire) usa **Bootstrap 5.3 como capa base de primitives**, instalado localmente vía npm + Vite. Los tokens VIDA se aplican como variables Bootstrap para que los componentes estándar hablen el lenguaje visual del producto. Por encima existe una biblioteca corta de componentes de producto compartidos (`op-*`). Ver `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.

La arquitectura objetivo tiene cuatro capas:

1. **Tokens VIDA** — color, tipografía, radios, spacing y sombras como variables Sass compiladas en Bootstrap (`_bootstrap-overrides.scss` y `_vida-sass-tokens.scss`). No se usan variables CSS propias (`var(--color-*)`) fuera de Filament.
2. **Bootstrap como primitive layer** — botones (`btn`), formularios (`form-control`, `form-select`), tablas (`table`), modales (`modal`), alerts, grid y spacing utilitario. Se usan las clases estándar sin reinventarlas.
3. **Componentes compartidos VIDA (`op-*`)** — piezas de producto reutilizables que Bootstrap no modela (`op-page`, `op-empty`, `op-avatar`…). La lista cerrada está en `config/ui-catalogo.php`.
4. **Clases específicas de pantalla** — solo cuando existe una necesidad estructural genuina. No se crean clases tipo `xxx-btn`, `xxx-input` o `xxx-modal` si Bootstrap ya lo resuelve.

**Filament** mantiene su propio sistema de componentes y tema VIDA. No se usa Bootstrap en la superficie Filament. Los overrides sobre clases internas (`.fi-*`) se centralizan en el tema y son excepcionales.

La aplicación es **desktop-first**: el uso mayoritario se produce en PC y la interfaz debe priorizar densidad, escaneabilidad y eficiencia para trabajo profesional continuado. Esto no exime de soporte responsive: en tablet los layouts deben conservar funcionalidad completa con reorganización razonable, y en móvil deben permitir consulta y operaciones básicas sin roturas visuales ni pérdida de accesibilidad.

**Iconos:** Heroicons en Blade/Livewire y en Filament, via `blade-ui-kit/blade-heroicons`. Bootstrap Icons y Tabler Icons no son el sistema de iconos del producto y no deben añadirse como dependencias nuevas. No cargar iconos por CDN en layouts de la aplicación principal.

Bootstrap es el **único** sistema de estilos de las superficies operativa y pública: sin Tailwind, sin estilos inline estructurales y sin clases propias fuera del catálogo `config/ui-catalogo.php`. Ver `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.

Regla de implementación: **primero Bootstrap; si hace falta un componente de producto reutilizable, `op-*`; solo al final, una clase específica de pantalla. No se usan estilos inline estructurales en Blade. Filament usa su tema VIDA y componentes nativos.**

---

## 5. Decisiones pendientes de desarrollo

El registro único de trabajos y decisiones pendientes es `BACKLOG.md` en la raíz del repositorio. Los ámbitos anteriormente enumerados aquí se conservan allí: integración, matching e identidades, comunicaciones y evaluación de IA. No mantener un inventario paralelo.

---

*Documento elaborado en fase de diseño del proyecto. Versión inicial: marzo 2026. Actualizado: septiembre 2026 (CIAM como puerta de entrada alternativa, entrada directa de planes, asignación individual de roles y responsabilidad profesional de los actos); diciembre 2026 (revisión de coherencia normativa y DS-2026-12-20-01).*
