# Módulo: Usuarios y Permisos — VIDA 360

> **Cabecera de la persona (30 nov 2026):** al seleccionar a una persona en el buscador, todos los roles llegan a su cabecera (`ciudadania.ciudadano.cabecera`, `docs/modulo-ciudadania.md` §3.6), que ofrece la ficha, la Historia Social, los planes y «Dar cita» según los permisos de cada pantalla de destino. Sustituye la regla de la ronda 1 de staging (R-02, `EnlacePersona`), que llevaba a la Historia Social o a la ficha según los permisos.


> Este documento describe el modelo conceptual y las decisiones de implementación técnica del sistema de usuarios, roles, permisos, unidades organizativas y perfiles profesionales de VIDA 360. Debe leerse junto a `docs/principios.md` (especialmente los principios 3.4, 3.5, 3.6, 4.2 y 4.15) y `docs/glosario.md` (entradas Rol, Permiso, Profesional, Unidad Organizativa).
>
> **Alcance:** este módulo gestiona los usuarios del sistema (profesionales y personal administrativo) y sus perfiles profesionales. Los ciudadanos tienen un tratamiento diferente y acceden a través de interfaces propias (carpeta ciudadana, canales de comunicación). Ver principio 3.11.

---

## 1. Modelo conceptual

### 1.1 Tres entidades, tres responsabilidades

El módulo de usuarios articula tres entidades con responsabilidades distintas y complementarias:

**Usuario** — identidad de autenticación. La cuenta que tiene credenciales, pertenece a una persona concreta y deja rastro de auditoría en cada operación. Es el "quién ha hecho esto". Todo acceso al sistema pasa por un Usuario.

**Profesional** — perfil organizativo. Los datos que describen a una persona en su dimensión laboral: cargo, titulación, tipo de vínculo con la organización, contacto profesional. Es el "quién es esta persona en la organización". Existe con independencia de si esa persona tiene acceso al sistema.

**Roles y Unidades Organizativas** — marco de autorización. Determinan qué puede hacer un Usuario y sobre qué ámbito de datos puede hacerlo.

La relación entre Usuario y Profesional es **opcional en ambos sentidos**:

- Un Usuario puede no tener Profesional asociado: el administrador técnico del sistema (rol `adm_sistema`) es un caso típico — personal que gestiona la plataforma sin función asistencial directa.
- Un Profesional puede no tener Usuario: monitores de actividades en centros, personal sin necesidad de acceso al sistema. Existen en el sistema porque participan en actividades con ciudadanos, pero no tienen credenciales.

**Profesional es la entidad raíz.** Un profesional existe con independencia de si tiene cuenta de acceso. Un Usuario del sistema, en cambio, casi siempre tiene un Profesional detrás — salvo los perfiles estrictamente técnicos.

La FK vive en `usuarios` como `profesional_id` nullable. Así la relación se navega desde el usuario hacia su perfil cuando existe, y desde el profesional hacia su cuenta cuando existe.

### 1.2 El permiso efectivo como producto de dos dimensiones

El permiso efectivo de un usuario resulta de la intersección de dos dimensiones independientes:

**Rol → responde a ¿qué puede hacer?**
Define las operaciones permitidas con independencia del contexto organizativo. Ejemplo: el rol *Intervención* permite crear y editar apuntes en Historias Sociales.

**Unidad Organizativa (UO) → responde a ¿sobre qué puede hacerlo?**
Delimita el ámbito de datos sobre el que puede ejercer esas operaciones. Ejemplo: un profesional con rol *Intervención* adscrito al Centro de Servicios Sociales de Arganzuela gestiona las Historias de ciudadanos de ese centro, y puede consultar las de otros centros en modo lectura.

Los roles son **globales**: un usuario tiene un rol para todo el sistema, no un rol diferente por UO. La UO determina dónde puede ejercer ese rol. Un usuario puede tener más de un rol y pertenecer a más de una UO. Los permisos efectivos son la unión de todas las combinaciones activas.

Los roles se asignan **individualmente a cada usuario**, según lo que esa persona debe hacer en su servicio. No se deducen de su cargo ni de su titulación: una abogada puede tener rol *Intervención* en un CIAM y *Consulta Profesional Puntual* en el SOJ; una directora de centro tiene *Supervisión* y, si interviene con casos, también *Intervención*. El cargo solo sirve para *sugerir* roles en el alta (ver 2.9).

El permiso efectivo no incluye una tercera dimensión de titulación: dentro de lo que el rol y la UO permiten, qué profesional ejecuta cada acto lo determinan los protocolos del centro y la responsabilidad profesional, y el sistema lo hace visible mediante la auditoría (ver 1.6 y principio 3.15).

La evaluación del permiso efectivo para cualquier acción sigue dos preguntas secuenciales:
1. ¿Tiene el usuario el rol adecuado para realizar esta operación?
2. ¿Pertenece el usuario a la UO adecuada para operar sobre este recurso?

### 1.3 Estructura de las Unidades Organizativas

Las UO son **jerárquicas** (N niveles), **dinámicas** (se crean, eliminan, renombran y reorganizan) y **configurables desde el backoffice** sin necesidad de desarrollo.

Ejemplos de niveles en el Ayuntamiento de Madrid:
```
Ayuntamiento
└── Área de Gobierno de Políticas Sociales
    ├── Dirección General de Servicios Sociales
    │   ├── Departamento de Atención Primaria
    │   │   ├── Centro de Servicios Sociales Arganzuela
    │   │   └── Centro de Servicios Sociales Retiro
    │   └── Departamento de Atención Especializada
    └── Dirección General de Mayores
        └── Centro de Mayores Pradolongo
```

La jerarquía determina el ámbito de supervisión: un responsable adscrito a una DG tiene visibilidad sobre todos los centros bajo esa DG. La comprobación de pertenencia es **descendente**: un usuario adscrito a un nodo tiene acceso a todos los nodos bajo él.

### 1.4 Adscripción de usuarios a UO

La adscripción de un usuario a una UO es responsabilidad del **Administrador de Usuarios** de esa UO, no del administrador del sistema. Al adscribir un usuario a una UO, el usuario puede ejercer en esa UO los roles que tenga asignados globalmente. El administrador de usuarios gestiona personas y su pertenencia territorial, no permisos.

Un usuario puede estar adscrito a más de una UO. La adscripción tiene fechas de vigencia para mantener el historial completo. Una ampliación de adscripciones de un usuario que ya dispone de roles sujetos a aprobación previa queda pendiente y no efectiva hasta la aprobación correspondiente (§2.8; DS-2026-12-27-02). Alargar la fecha de fin de una adscripción o cambiarle la UO también es ampliar: se rechaza y se añade una adscripción nueva.

**Ámbito por UO (Tipo de Centro, 12 y 13 nov 2026; `docs/modulo-tipo-centro.md` RN-13 a RN-23):**

- **Dos jerarquías (RN-13).** El ámbito de un usuario es la unión de la jerarquía orgánica (sus UO de adscripción y sus descendientes) y la funcional (los centros cuyo tipo tiene como UO funcional una de esas UO). Un único punto de cálculo: `App\Services\AmbitoUsuario` (`User::uoSubtreeIds()` delega en él).
- **UO del centro (RN-14).** Cada centro tiene su UO instrumental, 1:1 y sin hijas.
- **Atender exige centro (RN-15).** Abrir una Historia Social, dar o atender citas, registrar atenciones y crear apuntes exige estar adscrito al centro de la operación; se comprueba en el servidor.
- **Multicentro (RN-16).** Quien está adscrito a varios centros trabaja en el centro activo (selector de la barra superior; por defecto, el de su perfil horario de hoy). `CentroDeUsuario` resuelve el centro activo y el supervisado.
- **Personas protegidas (RN-17 a RN-19).** Gestiona el personal adscrito directamente al centro de la historia y `intervencion` de una UO superior que lo tenga en su ámbito, con los permisos de la operación. También hay vías de lectura por plan en curso y por encargo profesional en sus condiciones. Fuera de ellas se requiere acceso concedido por la supervisión adscrita al centro de la historia (RN-18). Ver §3.
- **Bajas (RN-20 a RN-23).** Usuarios y profesionales no se borran: se desactivan (sin acceso, con su historial). Nadie sale de un centro ni se desactiva con casos de referencia o citas confirmadas pendientes en él; los casos son del centro. Ver `docs/decisiones-tecnicas.md` §15.
- **Reactivar (L9, 29 nov 2026).** Lo que se desactiva se puede reactivar desde los mismos sitios: Filament (fila y ficha del usuario o del profesional) y Mi equipo (filtro «Desactivados»). Reactiva quien tenía en su ámbito alguna de las adscripciones que se cerraron al desactivarlo (las que terminan el día de la desactivación), o `adm_sistema`; nunca uno mismo (`SalidaCentroService::puedeReactivar`). Pone `desactivado_en` a `null` y deja una entrada `reactivacion` en `audits`; **no** restaura adscripciones, perfiles horarios ni roles: la confirmación recuerda que hay que adscribirlo de nuevo. Desde Mi equipo se reactivan el profesional y su cuenta; desde la lista de usuarios, solo la cuenta.

### 1.5 Tres niveles de acceso a Historias Sociales

**Nivel 1 — Gestión:** el profesional dispone de los permisos y ámbito de gestión aplicables a la Historia. Cada operación verifica además las reglas particulares de su recurso; no se exige ser el profesional de referencia para toda operación. Ver RN-13 y RN-17.

**Nivel 2 — Consulta libre:** con los permisos pertinentes de lectura y acceso, se permite la consulta de Historias Sociales no protegidas fuera del ámbito sin justificación previa. La consulta por equipo de un plan en curso es otra vía de lectura, no de edición de la ficha ni de la Historia Social (F3-3). La supervisión sin intervención no abre la Historia Social (R2). La consulta se audita (principio 3.5).

**Nivel 3 — Consulta con aprobación:** para personas protegidas fuera del ámbito y de las vías específicas autorizadas, la consulta requiere aprobación previa vigente del supervisor competente. Ver §3.

### 1.6 Actos profesionales y responsabilidad

> *Añadido 2026-09-25.*

El rol *Intervención* reúne perfiles de titulaciones distintas: trabajadoras sociales, psicólogas, educadores, auxiliares de servicios sociales y, en los CIAM, abogadas. Todos pueden, técnicamente, crear planes de intervención, cumplimentar valoraciones, aplicar escalas o redactar informes.

El sistema **no restringe estos actos por titulación ni por colegiación**. Qué profesional hace cada cosa lo determinan su responsabilidad personal y profesional y los protocolos del centro (principio 3.15). El sistema garantiza que cualquier desviación es visible:

- **Autoría:** cada acto queda vinculado a su autor y fecha. Los informes profesionales los firma su autor.
- **Supervisión:** el supervisor del centro consulta en la auditoría quién ha hecho cada acto sobre las personas de su UO y lo contrasta con los protocolos.
- **Perfil del autor en la fecha del acto:** cargo y titulación de `Profesional` son versionados (5.3), así que siempre se puede saber qué perfil tenía el autor cuando ejecutó el acto.

Se analizó un modelo de habilitación por titulación (reglas configurables por tipo de plan, informe, valoración y escala) y se descartó por ahora: los profesionales consultados consideran suficiente la responsabilidad profesional junto con los protocolos y la auditoría. Ver condición de revisión en el principio 3.15 y en la sección 6.

---

## 2. Roles del sistema

El sistema define **7 roles** iniciales. Los roles son configurables desde el backoffice: sus permisos atómicos pueden modificarse sin necesidad de desarrollo. Crear un nuevo rol también es una operación de backoffice. Lo que sí requiere código es crear un nuevo permiso atómico, porque implica que alguna parte del sistema lo va a verificar.

Cada rol tiene configurado su **nivel de supervisión** para la asignación (ver sección 2.8).

---

### ROL 1 — Administración del Sistema (`adm_sistema`)

**Perfil:** Administradores de toda la aplicación. Responsables funcionales en Área de Gobierno (general y por Dirección General). Personal técnico sin función asistencial directa — estos usuarios típicamente no tienen Profesional asociado.

**Capacidades:** Configuración global de la aplicación: gestión de centros, tipos de centros, catálogo de prestaciones, tipos de planes de intervención, colectivos protegidos, flujos de trabajo, parámetros del sistema. Acceso a todos los módulos de administración.

**Ámbito por UO:** Global. No está limitado por UO para operaciones de configuración.

**Documentos e informes:** sin `historia.leer` ni `documento.ver_carpeta` (P3 del cierre de la 1.0, 9 dic 2026): no lee la Historia Social ni abre el contenido de documentos e informes; en el backoffice ve las listas con sus metadatos (tipo, estado, fechas, autor), no su detalle, «Ver PDF» ni la descarga.

**Nivel de supervisión:** Requiere aprobación previa antes de que la asignación sea efectiva.

---

### ROL 2 — Supervisión (`supervision`)

**Perfil:** Directivos con responsabilidad de gestión: directores generales, jefes de departamento, concejales y similares.

**Capacidades:**
- **Ficha de la persona en lectura** (R2, decidida el 23 nov 2026; sustituye a la antigua «lectura de Historias Sociales, planes, apuntes»): buscador y ficha con identificación, contacto, unidad de convivencia, relaciones, estado de la Historia Social y profesional de referencia, e historial de citas. No edita, no ve documentos y no abre la Historia Social, los apuntes ni los planes: el rol no tiene `historia.leer`, `apunte.leer`, `apunte.leer_ajeno`, `documento.ver_carpeta` ni `plan.*` (retirados el 14 nov, `plan.leer`, y el 24 nov, los otros cuatro, migración `2026_11_24_100002`). Las personas protegidas fuera de RN-17 aparecen enmascaradas, con «Solicitar acceso» (RN-18). La dirección de un centro o un responsable superior que necesite la Historia Social o los planes tiene además el rol `intervencion`, y entonces edita los planes de los centros que supervisa.
- Actividad de profesionales y gestión del centro en su superficie de Supervisión (`supervision.panel`).
- Consulta de trazabilidad: informes de accesos a expedientes por parte de profesionales.
- Validación de acceso a datos sensibles de ciudadanos especialmente protegidos en su DG.
- Firma o rechazo de propuestas que requieran aprobación de supervisión.
- En el backoffice (25 nov 2026): auditoría de accesos de todo el sistema; plantillas y estilos de informe de su ámbito (crea y edita los de su UO y las que dependen de ella; los demás, en solo lectura); parámetros de informe en solo lectura. Los tipos de slot ya no los gestiona la supervisión: el catálogo es de `adm_sistema` (B8, 3 dic 2026). Los entornos demo son solo de `adm_sistema`.
- No incluye las funcionalidades completas de gestión o intervención, salvo las estrictamente necesarias para sus responsabilidades.

**Cierre del modelo de la supervisión (bloqueantes de la 1.0, fase 2, 3 dic 2026).** La matriz del rol queda sin `atencion.leer`, `atencion.leer_ajeno` ni `agenda.tipos_slot_gestionar` (migración `2026_12_03_100001`). Reglas que se derivan:
- La supervisión **sola** no ve atenciones (B3), ni documentos ni informes del backoffice (B4). Desde el 9 dic 2026 (`DS-2026-12-09-09`) `BackofficePolicy::verDocumentos()` exige `backoffice.acceder` y además `backoffice.documentos_ver` (solo `adm_sistema`) o `documento.ver_carpeta` (lo da `intervencion`): con `intervencion` además, la supervisión sí los ve.
- De las prestaciones de la persona solo ve el resumen de las activas (B3).
- Con otro rol que lo conceda, da de alta y de baja a las personas (B5, `CiudadanoPolicy::create()` y `delete()` igualadas con `update()`); sola, no.
- El plan principal y la referencia los toca solo la supervisión **adscrita** al centro (B6 y B7); las UO superiores no atienden.
- El supervisor de una UO superior avisa a las UO descendientes, recibe sus escaladas si en ellas no hay otro supervisor activo y ve su seguimiento (B10).
- Ninguna ruta usa `role:`: las rutas autorizan con permisos y policies (test de arquitectura TF-BLQ-22).

**Ámbito por UO:** Limitado a su DG / departamento y la estructura bajo ella.

**Nivel de supervisión:** Requiere aprobación previa antes de que la asignación sea efectiva.

---

### ROL 3 — Administración de Usuarios (`adm_usuarios`)

**Perfil:** Personal referente en Área de Gobierno (jefes de departamento, sección, unidad) y en Distritos (jefes de departamento, direcciones, jefaturas de sección).

**Capacidades:**
- Alta, modificación y baja de usuarios en su ámbito funcional.
- Adscripción de usuarios a UO y gestión de su vigencia.
- Gestión de agendas de los usuarios de su UO.
- Gestión de suplencias.
- No tiene acceso a la configuración de permisos por rol (responsabilidad de `adm_sistema`).
- En el backoffice (desde el 25 nov 2026): usuarios, profesionales, historial de asignaciones de rol, perfiles horarios, excepciones y cuadrantes (trait `AutorizaGestionUsuarios`). Ningún catálogo ni configuración (trait `AutorizaGestion`, solo `adm_sistema`), ni documentos o informes de ciudadanos. Edita solo lo de su ámbito, su UO y las que dependen de ella (`App\Support\Ambito\AmbitoGestionUsuarios`): usuarios y profesionales por la adscripción vigente del usuario (o, sin cuenta, por la UO directa del profesional); perfiles horarios, excepciones y cuadrantes por el centro, que además limita el listado y los desplegables.
- Puede asignar cualquier rol existente, pero la asignación de roles con aprobación requerida (`adm_sistema`, `supervision`) genera una solicitud que debe aprobar el supervisor competente antes de ser efectiva.

**Ámbito por UO:** Limitado a su UO y la estructura bajo ella. No puede gestionar usuarios de UO superiores o paralelas.

**Nivel de supervisión:** Alerta supervisada con reconocimiento obligatorio.

---

### ROL 4 — Intervención (`intervencion`)

**Perfil:** Personal técnico con intervención profesional directa: trabajadores sociales, psicólogos, educadores sociales, terapeutas ocupacionales, auxiliares de servicios sociales en ASP, abogadas de los CIAM, direcciones de centro que intervienen con casos, y otros profesionales con responsabilidades equivalentes, tanto en ASP como en atención especializada.

Este rol reúne titulaciones distintas y no distingue entre ellas. Qué actos corresponden a cada profesional lo fijan los protocolos del centro (ver 1.6).

**Capacidades:**
- **Único rol que abre Historias Sociales y puede ser profesional de referencia** (decisión del 25 nov 2026). Lo exigen `HistoriaSocialPolicy::create` (rol más permiso `historia.crear`), el modelo `AsignacionProfesional` al crear cualquier referencia y el reparto (`PoolReferenciaService`), además del cargo elegible para referencia.
- Gestión completa de Historias Sociales asignadas en su UO: valoraciones, apuntes, planes de intervención, seguimientos.
- Consulta de Historias Sociales fuera de su UO (Nivel 2, sujeto a auditoría).
- Derivaciones e inter-consultas entre servicios.
- Agenda propia con gestión de citas individuales y grupales.
- Firma integrada de los informes profesionales de los que es autor.
- Acceso a datos de categoría especial de ciudadanos especialmente protegidos, previa aprobación y con las restricciones del Nivel 3.
- **Anotaciones privadas:** puede crear, leer y eliminar anotaciones de uso estrictamente personal. Ver sección 4.7.

**Ámbito por UO:** Gestión completa en su UO; consulta libre fuera de ella (salvo colectivos protegidos).

**Nivel de supervisión:** Alerta supervisada con reconocimiento obligatorio.

---

### ROL 5 — Tramitación (`tramitacion`)

> Implantado en lo que toca a solicitudes (fase 3 bis, 15 nov 2026) y a la ficha, las citas y los documentos (fase 4, 15 nov 2026): ve la ficha como `consulta_basica`, gestiona citas en su UO y recibe los avisos de solicitud de cita de su centro, y en la ficha solo ve sus documentos del día; los de las personas cuyas solicitudes tramita los abre desde la solicitud. Sigue diferido lo de traslados y fusiones. Ver `docs/roles-consulta-basica-tramitacion.md` §4.

**Perfil:** Auxiliares administrativos, administrativos, jefes de negociado.

**Capacidades:**
- Alta y modificación de ciudadanos en el sistema.
- Gestión de citas y agendas. Gestiona citas con los permisos de `docs/modulo-citas.md` §7 (los mismos que `consulta_basica`).
- **No abre ni cierra Historias Sociales** ni puede ser profesional de referencia: solo `intervencion`. Lo que decía este documento hasta el 25 nov 2026 («Apertura, cierre y reactivación de Historias Sociales») era un error; el rol perdió `historia.abrir` e `historia.crear` (migración `2026_11_25_100005`) y `historia.cerrar` (migración `2026_11_25_100006`). Consulta el estado de la historia (`historia.ver_estado`).
- Puede tener **ciudadanos asignados para su cometido** (las solicitudes de prestación que toma, `responsable_id`), que no es lo mismo que ser profesional de referencia: la persona tiene un único profesional de referencia, siempre de intervención (RN-03 bis, `modulo-asignacion.md`).
- Incorporación de personas a unidades de convivencia.
- Gestión de traslados y fusiones de registros.
- Tramitación de solicitudes de prestaciones: inicio de procesos administrativos, subida de documentos, seguimiento de estado.
- No tiene acceso a apuntes profesionales ni a contenido clínico/social de las Historias. La BD compartida le daba `apunte.leer`, `apunte.leer_propio`, `apunte.leer_ajeno`, `atencion.crear` y `atencion.leer_ajeno` sin que `RolesSeeder` se los diera; los retiró la migración `2026_11_28_100002` (L2, 28 nov 2026). Conserva `atencion.leer`.

**Ámbito por UO:** Limitado a su UO.

**Nivel de supervisión:** Alerta supervisada con reconocimiento obligatorio.

---

### ROL 6 — Consulta Profesional Puntual (`consulta_profesional`)

**Perfil:** Abogados del Servicio de Orientación Jurídica (SOJ), servicios de gestión indirecta de distritos y otros profesionales externos con necesidad de acceso puntual.

El rol depende del servicio, no de la titulación: las abogadas integradas en el equipo de un CIAM trabajan con rol *Intervención*, porque necesitan la Historia completa.

> **Rediseñado el 23 nov 2026; implementado el 25 nov 2026** (bloques A a F de `docs/instrucciones-cli/2026-11-encargo-profesional.md`): rol de quien trabaja por **encargo profesional** del TSR, sin la Historia Social completa. Ver `docs/rol-consulta-profesional.md`.

**Capacidades:**
- Página de inicio «Mis derivaciones» (`derivacion.ver_asignadas`, superficie `Encargos`, después de Agenda en la prioridad): sus encargos en curso y el histórico.
- Detalle del encargo (motivo, TSR, documentos adjuntos) y registro del resultado, que lo cierra (`derivacion.registrar_resultado`); el resultado queda como apunte `encargo` en la Historia Social.
- Ficha en lectura de las personas de sus encargos (`ciudadano.leer_por_encargo`): identificación, contacto, unidad de convivencia y relaciones. Sin centro y referencia, prestaciones, actividades, atenciones ni carpeta.
- Buscador limitado a las personas de sus encargos.
- Sin Historia Social, apuntes, planes ni carpeta completa: no tiene `ciudadano.leer`, `historia.leer`, `apunte.*`, `plan.leer` ni `documento.ver_carpeta` (migración `2026_11_25_200002`).
- Documentos del encargo (bloque D): ve los que el TSR vincula al encargo y los que sube él sobre las personas de sus encargos (`AccesoDocumentosEncargo`); sube desde el encargo, sin el límite del día.
- Agenda y citas (bloque E, 25 nov 2026, migración `2026_11_25_200003`): agenda propia (`agenda.ver_propia`), sin «Mis casos» ni «Recursos», que exigen además `plan.leer`. Cita desde el encargo en sus propios huecos del centro del encargo (`CitaPolicy::citarEnAgendaPropia`, excepción acotada a la matriz de citas: no gestiona citas ni mueve o anula las suyas, RN-05); la ventanilla también le cita (`citas.atender`). «Atender» lleva al encargo. Con agenda, su página de inicio sigue siendo «Mis derivaciones»: la agenda solo es inicio por defecto para quien además tiene `plan.leer` (decisión del 25 nov 2026); puede elegirla como preferencia.
- Mensajes (bloque F, 25 nov 2026): Alertas, Avisos y Mensajes en el menú también por `derivacion.ver_asignadas`; «Escribir al TSR» desde el encargo, con el encargo como contexto y el TSR que encargó como destinatario sugerido.
- Con perfiles horarios en varios centros, el centro activo es el de la franja de la hora actual (`CentroDeUsuario::centroActivo()`).
- Actuaciones del encargo (26 nov 2026, `docs/instrucciones-cli/2026-11-encargo-actuaciones.md`): anotaciones, fichas de valoración, escalas e informes desde el encargo, con las herramientas del área del encargo, sin permisos nuevos (todo por `derivacion.registrar_resultado`, EA-4). Solo ve lo que registra él en sus encargos (`ActuacionesEncargo`, EA-7).

**Permisos:** `ciudadano.ver_ficha`, `ciudadano.leer_por_encargo`, `derivacion.ver_asignadas`, `derivacion.registrar_resultado`, `documento.subir`, `agenda.ver_propia`, `citas.solicitar`, `citas.atender`.

**Ámbito:** las personas de los encargos en los que es o ha sido el profesional asignado (aceptados o cerrados), con histórico (`EncargosDeUsuario`). Una persona protegida, solo mientras el encargo está aceptado (RN-17 ampliada, EP-7); cerrado, aparece enmascarada.

**Nivel de supervisión:** Alerta supervisada con reconocimiento obligatorio.

---

### ROL 7 — Consulta y Gestión Básica (`consulta_basica`)

**Perfil:** Ordenanzas, personal de información y control, personal auxiliar de programas temporales de empleo en servicios de gestión directa, personal auxiliar de gestión indirecta.

**Capacidades** (implementadas en la fase 4, 15 nov 2026; detalle en `docs/roles-consulta-basica-tramitacion.md` §3):
- Buscar ciudadanos y abrir su ficha: identificación y contacto, unidad de convivencia y relaciones (gestión conforme a las reglas de ámbito y permisos de `modulo-ciudadania.md` §3.4), existencia y estado de la Historia Social con su profesional de referencia, e historial de citas. Sin prestaciones, situación social ni contenido de la Historia Social.
- Dar de alta ciudadanos, con el control de duplicados del flujo existente (`AltaCiudadano`).
- Modificar datos de identificación y contacto.
- Crear, editar y cerrar relaciones entre ciudadanos; gestionar la convivencia desde la ficha y el alta según `modulo-ciudadania.md` §3.4 (10 dic 2026).
- Gestionar citas según `docs/modulo-citas.md` §7: bandeja de citación, dar citas, reprogramar y cancelar (no las propias), identificar citas externas pendientes.
- Subir documentos a la carpeta del ciudadano o a una solicitud, y gestionar solo los suyos durante el día de la subida (sustituir, recatalogar, retirar).

**Ámbito por UO:** Limita la operación (citas, documentos, modificaciones), no la consulta: puede abrir la ficha de cualquier ciudadano (ver documento de roles §2). Personas protegidas: solo las ve con datos si está adscrito al centro de su historia o de un plan en curso (F4-1, RN-17); desde otro centro, «Persona con protección especial».

**Inicio:** la bandeja de citación (R4.5, desde el 24 nov 2026; antes, la búsqueda de ciudadanos), con el buscador en el menú.

**Nivel de supervisión:** Alerta supervisada con reconocimiento obligatorio.

---

### 2.7 bis Superficie operativa y página de inicio (R4, 23 nov 2026)

Decidida por el Delegado Digital el 23 nov 2026 e implementada el 24 nov (`docs/instrucciones-cli/2026-11-correcciones-staging-ronda1.md`, R4).

1. **Una sola superficie operativa con el menú combinado.** Con varios roles el usuario no cambia de superficie: ve la unión de las entradas que le dan sus permisos (los roles suman capacidades, principio 3.3).
2. **El menú es del usuario, no de la página.** Un único registro, `App\Support\Menu\RegistroMenu`, pintado por el componente `menu-operativo` en todas las pantallas operativas. Secciones fijas: *Mi trabajo* (Agenda, Mis casos, Alertas, Avisos, Mensajes, Recursos), *Personas* (Buscador, Alta), *Citación*, *Tramitación* y *Supervisión* (Inicio, Control de alertas, Cuadrante, Ausencias, Excepciones, Eventos, Actividades, Plazas, Mi equipo, Asignaciones, Derivaciones, Accesos, Configuración). Cada entrada declara el permiso o la policy que la muestra; las secciones vacías no se pintan y una entrada aparece una sola vez. Las pantallas solo cambian el título de la barra superior.
3. **La administración queda aparte** (`/admin`): quien tiene acceso al panel ve «Administración» en el menú de usuario, nunca en el menú operativo.
4. **Rutas, menú y página de inicio por permisos o policies, no por rol.** Permisos de superficie (creados el 24 nov, migración `2026_11_24_100002`):

   | Permiso | Superficie | Roles que lo reciben |
   |---|---|---|
   | `supervision.panel` | Supervisión (rutas `supervision.*` y `agenda.supervisor.*`) | `supervision` |
   | `agenda.ver_propia` | Mi trabajo: agenda; casos y recursos, además con `plan.leer` | `intervencion`, `consulta_profesional` |
   | `mensajes.bandeja` | Bandeja de alertas, avisos y mensajes (rutas `intervencion.mensajes.index` y `supervision.bandeja`, menú y enlace «Ver todas» de los toasts). Desde el 29 nov 2026 (L8, migración `2026_11_29_200001`); antes la ruta exigía `agenda.ver_propia` o `derivacion.ver_asignadas` y `consulta_basica` recibía avisos sin bandeja | `supervision`, `intervencion`, `tramitacion`, `consulta_profesional`, `consulta_basica` |
   | `tramitacion.bandeja` | Bandeja de tramitación (la ruta admite además `supervision.panel`, como antes) | `tramitacion` |
   | `ciudadano.buscar` | Buscador y alta de personas (rutas `ciudadania.*`) | `intervencion`, `supervision`, `tramitacion`, `consulta_basica` |
   | `citas.gestionar` / `citas.supervisar` | Bandeja de citación (ya existían) | — |

   Lo que depende de una persona (Historia Social, ficha, plan) va por policy. Las rutas de Historia Social y plan requieren `historia.acceder`; las policies comprueban además el acceso a la persona, historia o plan concreto. La autorización no se basa en un menú por rol.
5. **Página de inicio por defecto**, por prioridad: Inicio de Supervisión (`supervision.panel`) → Agenda (`agenda.ver_propia` y `plan.leer`) → Mis derivaciones (`derivacion.ver_asignadas`) → Bandeja de tramitación (`tramitacion.bandeja`) → Bandeja de citación (`citas.gestionar` o `citas.supervisar`) → Administración, solo sin ninguna superficie operativa → página «Tu usuario no tiene un perfil de trabajo configurado. Contacta con la administración de tu centro.» (`/sin-rol`, también para quien no tiene roles).
6. **Preferencia de página de inicio** («Página de inicio» en el menú de usuario): «Automática» (por defecto) o una de las superficies a las que el usuario tiene acceso, entre Inicio de Supervisión, Agenda, Bandeja de tramitación, Bandeja de citación y Buscador. Administración no es elegible. Solo se ofrece con más de una superficie operativa de las del punto 5: el buscador es elegible, pero no cuenta como una más (la ventanilla, con citación y buscador, no ve la opción). Se guarda en `users.pagina_inicio` (`null` = Automática), solo la cambia el propio usuario y el servidor rechaza cualquier valor no accesible. Si la superficie guardada deja de ser accesible se aplica la prioridad sin aviso; la preferencia no se borra. No decide el centro (D1.6).
7. **Un único resolutor**, `App\Support\Superficie\DestinoInicial::para()`: preferencia válida → prioridad → administración → página informativa. Lo usan el login, el primer acceso, la ruta `/` (logo de la barra superior) y «Volver al inicio» de las páginas de error.
8. **Los enlaces directos mandan:** tras el login, si había un destino solicitado (enlace de una alerta o de un correo), se va a él. El primer acceso termina siempre en la página de inicio. El destino solicitado solo vale para el usuario que lo dejó: si en ese navegador entró antes otro usuario (cookie cifrada `vida_ultimo_usuario`, que sobrevive a la sesión), se descarta y se va a la página de inicio. Evita que, tras caducar la sesión de un profesional con una ficha abierta, el siguiente que entra en el mismo equipo aterrice en ella (staging, 25 nov 2026).

---

### 2.8 Niveles de supervisión en la asignación de roles

La asignación de roles por parte de `adm_usuarios` está sujeta a supervisión para prevenir el uso indebido de privilegios. Se definen dos niveles según la criticidad del rol:

**Aprobación previa** (según la configuración de cada rol; inicialmente `adm_sistema` y `supervision`). Se separan asignación y resolución. El rol es global y pendiente hasta que se obtengan todas las aprobaciones exigidas sobre el ámbito real del destinatario. Este circuito es distinto de la aprobación de acceso a personas protegidas (§3).

Reglas aprobadas los días 26 y 27 de diciembre de 2026 (DS-2026-12-27-01, 02 y 04), implementadas el 27 dic 2026:

- Se registra quién asignó, destinatario, rol, UO desde la que se realiza la asignación y conjunto de centros/UO afectados. Nadie puede aprobar **ni denegar** una asignación que haya hecho él mismo ni aquella de la que sea destinatario, incluido `adm_sistema`.
- Regla ordinaria: resuelve quien posee simultáneamente `supervision` y `adm_usuarios`, permiso aplicable, competencia sobre el destinatario y adscripción a una UO orgánicamente superior a la UO desde la que se realizó la asignación. No se exige cargo o nivel administrativo concreto, ni basta la mera intersección del ámbito funcional.
- Adscripciones múltiples: si hay una UO orgánica superior común a todos los centros con un aprobador ordinario competente, la resolución de ese aprobador cubre el conjunto. Si no la hay, cada supervisor competente de centro (con ambos roles) resuelve sobre su centro, con las mismas exclusiones de identidad. Las aprobaciones parciales no activan el rol.
- Si falta un aprobador ordinario competente para un ámbito (incluida la raíz), resuelve `adm_sistema` como respaldo, sin sustituir a un supervisor competente que sí existe y sin actuar sobre lo asignado por él ni sobre su propia solicitud.
- La denegación requiere motivo y se registra. La solicitud queda abierta para reformular su alcance, sin activar el rol. Al reformular se conserva el historial, se emite nueva revisión y se obtienen nuevamente todas las aprobaciones necesarias sobre el ámbito real (DS-2026-12-27-04); no se reutilizan aprobaciones de la revisión anterior. No se cierra una adscripción vigente automáticamente para eludir una denegación: un centro rechazado que siga en ese ámbito debe quedar incluido.
- Si una nueva adscripción ampliaría el alcance efectivo de un rol ya activo sujeto a aprobación previa, la adscripción queda pendiente y no efectiva hasta la aprobación de esa ampliación. Se conservan las adscripciones y roles vigentes ya autorizados; no se revocan por denegar la ampliación. La activación de una solicitud exige comprobar de nuevo que su ámbito real está totalmente aprobado, sin crear roles por UO. No se activan administrativamente adscripciones, cambios o solicitudes que eludan dicha supervisión. Se preserva el historial previo.
- Listados, contadores y acciones de Supervisión → Aprobaciones, Filament (resolución y widget de respaldo), y peticiones directas aplican la misma regla de autorización; el servicio y la policy de resolución constituyen el circuito común. Mostrar los pendientes únicamente a sus resolutores competentes y el estado del trámite a quienes tengan acceso, registrar cada decisión con actor, fecha, ámbito y motivo cuando corresponda, y comunicar el resultado.
- Una solicitud pendiente se reformula si se deniega, si cambian las adscripciones del destinatario o si es anterior a este circuito. Una aprobación parcial solo cuenta mientras quien la dio siga siendo competente. En una ampliación de adscripción se aprueba solo la UO nueva.
- **Cambios del organigrama (aprobado por Francisco el 28 dic 2026, 17:35 CET).** Mover una UO bajo otra (cambiar su `parent_id`) de forma que amplíe el ámbito de usuarios con un rol activo sujeto a aprobación previa se trata como una ampliación pendiente de aprobar para cada usuario afectado, por el mismo circuito de aprobación independiente. Mientras no se apruebe, el ámbito ampliado no da acceso efectivo; se conservan las adscripciones, los roles y el ámbito ya autorizados. Implementado el 28 dic 2026 (`ampliaciones_organigrama`). La solicitud aparece en Aprobaciones y en la edición del usuario. Si la UO sale del ámbito antes de resolverse, queda sin efecto. Lo que la persona ya tenía y se mueve dentro de una UO pendiente sigue siendo suyo. Los movimientos anteriores no se revisan.

**Alerta supervisada** (los roles cuyo nivel configurado no exige aprobación previa): la asignación es efectiva inmediatamente. Se genera una alerta que el supervisor de la UO superior debe reconocer explícitamente como leída. El módulo de alertas gestiona el escalado si la alerta no se reconoce en el plazo configurado.

El nivel de supervisión requerido por cada rol es un atributo configurable desde el backoffice, no un valor hardcodeado. Se almacena en la tabla de configuración de roles (ver §4.2). Se configura en Filament → Usuarios y Profesionales → «Roles y permisos», la misma pantalla que los permisos del rol, solo para `adm_sistema` (2026-10-02).

- Los roles solo se asignan desde los circuitos de gestión de usuarios (`AsignacionRolesService`). El «Historial de roles» (`/admin/usuario-roles`) es de solo lectura: no permite crear, editar ni borrar asignaciones, porque permitiría activar roles sin supervisión y reescribir el historial (principio 4.2).
- Todos los roles tienen el nivel configurado explícitamente en `configuracion_roles` (seeder `ConfiguracionRolesSeeder`, que no sobrescribe niveles ya configurados).

Todo movimiento de roles y sus resoluciones queda registrado en el log de auditoría con asignador, destinatario, rol, fecha y resultado de la supervisión. El cambio no altera las reglas de aprobación de acceso a personas protegidas. La autorización de la aprobación ordinaria en la misma UO del régimen anterior (B9, 3 dic 2026) queda sustituida; la excepción multicentro es la descrita arriba.

### 2.9 Roles sugeridos por cargo

> *Añadido 2026-09-25. Implementado el 2026-09-25 (`docs/instrucciones-cli/2026-09-roles-sugeridos-cargo.md`).*

Cada cargo del catálogo puede tener una lista de **roles sugeridos**. Es una ayuda para el alta, **no una fuente de permisos**:

- Al dar de alta un usuario en el backoffice, el selector de roles se pre-rellena con los roles sugeridos del cargo de su profesional. `adm_usuarios` puede quitar o añadir roles antes de guardar.
- Los roles pre-rellenados siguen el flujo normal de asignación (2.8): historial en `usuario_rol`, aprobación previa para `adm_sistema` y `supervision`, alerta supervisada para el resto.
- Cambiar el cargo de un usuario existente **no modifica sus roles**; su ficha muestra un aviso con los roles sugeridos del nuevo cargo para que se revisen.
- Cambiar las sugerencias de un cargo no altera los roles de los usuarios que ya lo tienen.
- Ningún componente fuera del formulario de alta y de ese aviso consulta las sugerencias. Los roles nunca se deducen del cargo.

Implementación: el selector del alta y el aviso leen las sugerencias a través de `RolesSugeridosService`, el único punto de lectura de `cargo_roles_sugeridos`. El aviso de la ficha compara el cargo actual del profesional con `users.cargo_roles_revisado_id` (el cargo para el que se revisaron por última vez los roles), que se actualiza al dar de alta, al guardar un cambio de roles o con la acción «Descartar aviso de cargo».

Sugerencias iniciales (seeder `RolesSugeridosCargoSeeder`, alineado el 2026-09-25 con las configuradas en la BD compartida; en el catálogo, «Directora de centro» es `Coordinador/a de Centro`, «Administrativa» es `Administrativo/a` y «Abogada» es `Abogado/a`):

| Cargo | Roles sugeridos |
|---|---|
| Directora de centro | `supervision`, `intervencion` |
| Trabajadora social | `intervencion` |
| Psicóloga | `intervencion`, `consulta_profesional` |
| Educadora social | `intervencion`, `consulta_profesional` |
| Terapeuta ocupacional | `consulta_profesional` |
| Auxiliar de servicios sociales | `intervencion`, `consulta_basica` |
| Abogada | `consulta_profesional`, `intervencion` *(en el SOJ suele bastar `consulta_profesional`; `adm_usuarios` desmarca lo que no proceda en cada alta)* |
| Administrativa | `tramitacion` |
| Auxiliar administrativa | `consulta_basica`, `tramitacion` |

`adm_usuarios` no se sugiere para la dirección de centro: se añade expresamente cuando procede.

### 2.10 Contraseñas y acceso (B2, 3 dic 2026)

**Política (B2; decisión del 26–27 dic 2026, implementada el 27 dic 2026).** Una única política de contraseñas, configurable por `adm_sistema` desde Filament (longitud mínima y requisitos de complejidad). Valores iniciales: al menos 12 caracteres, con letras y números. El mínimo configurable no puede ser menor de 12 caracteres (DS-2026-12-27-05); los requisitos de complejidad son configurables. Aplicable a todos los circuitos de alta, asignación, cambio propio, recuperación y alta inicial (incluida generación automática). Mantener contraseña distinta de la actual donde corresponda, cambio obligatorio y garantías vigentes de acceso. Sin caducidad periódica ni historial de contraseñas. La modificación de la política no origina un cambio obligatorio masivo de credenciales. La configuración de comunicaciones y las condiciones particulares de Madrid se mantienen separadas del núcleo; ver `modulo-comunicaciones.md`. Se configura en Filament → Sistema → Configuración → «Política de contraseñas» (longitud mínima de 12 a 64 y requisitos de letras, números, mayúsculas y minúsculas, y símbolos). Se guarda en la clave `politica_contrasenas` de `organizacion_configuracion`; si no existe, rigen los valores iniciales. Único origen: `App\Services\Auth\PoliticaContrasenas`. El cambio queda en la auditoría (`cambio_politica_contrasenas`).

**Cambio obligatorio.** La contraseña que pone `adm_usuarios` en el backoffice, al dar de alta un usuario o al cambiársela, marca `users.debe_cambiar_contrasena`. Mientras esté marcada, el usuario solo puede abrir «Cambiar contraseña» y cerrar la sesión, tanto en la aplicación como en `/admin` (middleware `ExigirCambioContrasena`). Al cambiarla sigue el acceso normal: la bienvenida si es su primer acceso, o su página de inicio. El administrador inicial creado con `vida:crear-admin` queda marcado; las cuentas de desarrollo y demo proceden de mundos, no de un seeder de usuarios con credenciales escritas en el repositorio. Ver `seeders.md`. Recuperar la contraseña por el atajo sin correo (`AvisoContrasenaOlvidada`) termina en una contraseña asignada, así que también obliga a cambiarla.

**Bloqueo por intentos.** Cinco fallos en 15 minutos con el mismo identificador desde la misma IP bloquean ese identificador en esa IP durante 15 minutos, aunque después se escriba la contraseña correcta. El mensaje es el mismo exista o no la cuenta: «Demasiados intentos fallidos. Vuelve a intentarlo dentro de 15 minutos.» El login operativo y el del backoffice comparten la cuenta de fallos (`LimiteIntentosAcceso`). Un acceso correcto antes del bloqueo pone la cuenta a cero. El inicio del bloqueo queda en la auditoría (`acceso_bloqueado`), una sola vez.

**Portada de acceso (13 dic 2026).** Cuatro bandas: cabecera (marca y enlaces Documentación/GitHub), presentación con tarjeta de acceso (en móvil, tarjeta primero), información sobre software libre y documentación técnica, y sobre la demo si `APP_DEMO=true`, más pie. La configuración de enlaces es `portada.repositorio_url` y `portada.documentacion` en `config/vida.php`; sin URL se muestra como texto próximo. La etiqueta de entorno viene de `APP_ENV_LABEL`. El formulario no cambia; ilustración y colores conforme al sistema de diseño y DS-2026-12-13-01.

---

## 3. Acceso a colectivos especialmente protegidos

El indicador de protección de la persona (y, cuando corresponda, el de su Historia Social) exige el ámbito reducido de RN-17 o una de las vías de lectura previstas (equipo de plan en curso, encargo profesional en las condiciones de EP-7). Fuera de ellas se requiere aprobación previa vigente. La consulta aprobada no habilita edición. Ver principio 3.7 y `modulo-tipo-centro.md` RN-17 a RN-19. Quién marca o retira la protección: `modulo-ciudadania.md` §6.3.

El alcance de los colectivos mencionados en el diseño inicial (en particular menores) está pendiente de concreción. No inferir del catálogo un derecho de acceso ni una decisión nueva de marcado. El enmascaramiento solo muestra iniciales al solicitar acceso (DS-2026-12-12-03, principio 3.7).

### Flujo de solicitud de acceso

1. El profesional solicita acceso a la Historia de un ciudadano especialmente protegido fuera de su UO.
2. El sistema muestra un formulario de solicitud con campo de **justificación obligatorio**.
3. El sistema avisa al **resolutor del centro de la historia** (RN-18 de `docs/modulo-tipo-centro.md`, desde el 1 dic 2026): la supervisión con adscripción directa a la UO del centro, toda ella. Nadie resuelve una solicitud propia.
4. El resolutor aprueba (con fecha de caducidad; por defecto `dias_acceso_protegido`, 30 días) o deniega (con motivo) en Aprobaciones, pestaña «Accesos a expedientes». La resolución queda registrada y auditada.
5. Si se aprueba, el acceso se habilita con las condiciones y duración indicadas. Queda registrado en la auditoría visible.
6. Si se deniega, el profesional recibe notificación con la justificación del supervisor.

### Excepción: servicios de atención de urgencia

El diseño inicial contemplaba acceso preautorizado de consulta para servicios de urgencia (SAMUR Social en Madrid), configurable y auditado con indicación del régimen de emergencia. Esta excepción requiere contrastar su alcance y vigencia con RN-17 a RN-19 y las policies actuales; no autoriza a introducir o ampliar un bypass por nombre de servicio. Pendiente en BACKLOG.

### Gestión de suplencias del supervisor

El enrutamiento de solicitudes de aprobación al supervisor competente, incluyendo suplencias por vacaciones o baja, es responsabilidad del módulo de mensajería interna. Ver documentación del módulo de mensajería interna.

---

### Exportación para analítica (1.0)

Aplicar RN-EA-10 y 11 de [Exportación para analítica](exportacion-analitica.md). Las capacidades de solicitar, consultar, descargar, programar, configurar y autorizar perfiles/destinos, y revocar se conceden expresamente; no se heredan del rol de supervisión o adm_sistema ni del acceso a historias o de excepciones operacionales de protección. Intersección de ámbitos actor/cliente, perfil, solicitud, destino y reglas aplicables; autorización antes de publicar y descargar. Separar configuración y autorización. No alterar los permisos de consulta operacional definidos arriba.

Para el histórico mínimo E1, los cambios futuros de centro/UO, perfil profesional y catálogos conservan versiones y vigencia real cuando proceda, reutilizando Versionable y fuentes fiables. No inventar histórico anterior; véanse [dimensiones](datos-analiticos/dimensiones.md).

## 4. Implementación técnica

### 4.1 Paquetes seleccionados

**`spatie/laravel-permission`** para la gestión de roles y permisos atómicos. Es el estándar de facto en el ecosistema Laravel: maduro, bien mantenido, licencia MIT, compatible con Laravel 10. Resuelve la dimensión de roles y la evaluación de permisos en tiempo real mediante `can()`.

**`staudenmeir/laravel-adjacency-list`** para la jerarquía de UO. Añade soporte nativo para consultas recursivas en Eloquent (ancestros, descendientes, profundidad) sobre una estructura de Adjacency List (`parent_id`). Es la opción correcta para una jerarquía dinámica donde los nodos cambian con frecuencia.

El **scoping por UO** no lo resuelve ningún paquete: se construye encima de Spatie mediante Laravel Policies. Las Policies son la capa de autorización por recurso — evalúan si el usuario tiene el permiso requerido Y si está operando dentro de su ámbito de UO o ejerciendo consulta libre.

### 4.2 Modelo de datos

```
usuarios
- id
- profesional_id (FK a profesionales, nullable)
- name
- email                                     — único solo entre cuentas activas (índice parcial, deleted_at IS NULL)
- password
- email_verified_at
- remember_token
- created_at, updated_at
- desactivado_en, desactivado_por_id        — desactivación (RN-20, desde 2026-11-13): sin acceso
- deleted_at                                — solo cuentas borradas antes de 2026-11-13; ya no se borra ninguna (docs/decisiones-tecnicas.md Sección 15)

unidades_organizativas
- id
- nombre
- parent_id (FK a sí misma, nullable para la raíz)
- tipo (ayuntamiento / dg / departamento / centro / ...)
- activa (boolean)
- created_at, updated_at

usuario_uo  (adscripción usuario–UO, con historial)
- id
- usuario_id (FK a usuarios)
- unidad_organizativa_id (FK a unidades_organizativas)
- tipo_vinculo (interno / contratado / externo)
- fecha_inicio
- fecha_fin (nullable)
- created_at, updated_at

usuario_rol  (asignación usuario–rol, con historial)
- id
- usuario_id (FK a usuarios)
- rol_id (FK a roles de Spatie)
- fecha_inicio
- fecha_fin (nullable)
- asignado_por (FK a usuarios)
- estado (pendiente_aprobacion / activo / inactivo)
- created_at, updated_at

configuracion_roles  (extiende roles de Spatie sin modificar sus tablas)
- id
- rol_id (FK a roles de Spatie, unique)
- nivel_supervision (enum: aprobacion_previa / alerta_supervisada)
- created_at, updated_at

cargo_roles_sugeridos  (sección 2.9; Auditable)
- id
- cargo_id (FK a cargos)
- rol                                       — nombre del rol Spatie (debe existir)
- created_at, updated_at
unique (cargo_id, rol)
```

`usuarios` incluye además `cargo_roles_revisado_id` (FK a `cargos`, nullable): el cargo para el que se revisaron por última vez los roles del usuario (aviso de cambio de cargo, sección 2.9).

Los permisos atómicos y los roles los gestiona Spatie en sus tablas propias (`roles`, `permissions`, `model_has_roles`, `model_has_permissions`, `role_has_permissions`).

### 4.3 Sincronización entre usuario_rol y Spatie

`usuario_rol` es la **fuente de verdad** para la asignación de roles. `model_has_roles` de Spatie es un estado derivado optimizado para la evaluación rápida de `can()` en cada request.

La sincronización se mantiene mediante un **Observer** en el modelo `UsuarioRol`:

- Al crear una adscripción con `estado = activo` y fecha vigente → `assignRole()` en Spatie.
- Al establecer `fecha_fin` o cambiar `estado` a `inactivo` → `removeRole()` en Spatie.
- Solo cuando una solicitud pendiente reúne todas las aprobaciones exigidas (§2.8) y puede pasar a `activo` → `assignRole()` en Spatie. Las resoluciones parciales o denegaciones no activan el rol.

`ampliaciones_adscripcion` guarda las adscripciones pendientes; al aprobarse crean la fila de `usuario_uo`. `aprobacion_revisiones` (número, autor, UO de origen, ámbito y motivo) y `aprobacion_resoluciones` (una por UO, con su base: `conjunto`, `centro` o `respaldo`) son inmutables y sirven a los roles y a las ampliaciones. Denegar no cambia el estado de `usuario_rol`, que sigue en `pendiente_aprobacion`; `denegado` solo queda en registros antiguos.

Un comando Artisan de reconciliación (`usuarios:reconciliar-roles`) sincroniza `model_has_roles` con el estado actual de `usuario_rol`. Debe ejecutarse al arrancar el sistema por primera vez y tras migraciones.

### 4.4 Estrategia de permisos: mixta

Los **permisos atómicos** se definen en código mediante seeders. Son contratos del sistema: cada permiso corresponde a una verificación en algún punto del código. Ejemplos:

```
ciudadano.ver_ficha
ciudadano.ver_datos_contacto
historia.leer
historia.editar
historia.abrir
historia.cerrar          # cerrar una Historia Social (`intervencion`)
historia.reabrir         # reabrir una Historia Social cerrada (`intervencion`; B19, 3 dic 2026)
apunte.crear
apunte.leer_propio
apunte.leer_ajeno
plan.crear
plan.editar
prestacion.asignar
usuario.crear
usuario.editar
usuario.dar_baja
centro.gestionar
configuracion.acceder
trazabilidad.consultar
colectivo_protegido.solicitar_acceso
colectivo_protegido.aprobar_acceso
```

Permisos de la atención administrativa (fase 4, 15 nov 2026; `docs/roles-consulta-basica-tramitacion.md` §5). En una BD ya sembrada los añade la migración `2026_11_15_130001`:

```
ciudadano.editar_relaciones  # crear, editar y cerrar relaciones (antes, por rol: intervencion y tramitacion)
historia.ver_estado          # existencia, estado y profesional de referencia de la Historia Social
cita.ver_historial           # historial de citas en la ficha del ciudadano
documento.ver_carpeta        # carpeta completa de documentos de las personas que puede consultar
documento.subir              # subir a la carpeta de la persona o a una solicitud
documento.gestionar_propios  # ver, sustituir, recatalogar y retirar los documentos propios del día
```

| Rol | Permisos añadidos en la fase 4 |
|---|---|
| `consulta_basica` | `ciudadano.crear`, `ciudadano.editar_relaciones`, `historia.ver_estado`, `cita.ver_historial`, `documento.subir`, `documento.gestionar_propios` |
| `tramitacion` | `ciudadano.editar_relaciones`, `historia.ver_estado`, `cita.ver_historial`, `citas.solicitar`, `citas.gestionar`, `documento.subir`, `documento.gestionar_propios` |
| `intervencion` | `ciudadano.editar_relaciones`, `historia.ver_estado`, `cita.ver_historial`, `documento.ver_carpeta`, `documento.subir` |
| `supervision` | `historia.ver_estado`, `cita.ver_historial`, `documento.ver_carpeta` (retirado el 24 nov 2026, R2) |
| `adm_sistema` | `documento.subir` (`documento.ver_carpeta` retirado el 9 dic 2026, P3) |
| `consulta_profesional` | `documento.ver_carpeta` (retirado el 25 nov 2026 con el encargo profesional) |

Permisos de las fichas de la persona (ficha sociodemográfica, 27 nov 2026). En una BD ya sembrada los añade la migración `2026_11_27_100003`:

```
ciudadano.leer_fichas_persona      # ver las fichas de la persona (tarjeta de la ficha y lectura): intervencion, supervision, consulta_basica
ciudadano.registrar_fichas_persona # registrar y corregir fichas de la persona: intervencion, consulta_basica
```

Con una persona protegida, `FichaPolicy` exige además `historia.leer` (o `colectivo_protegido.aprobar_acceso` para leer): la consulta básica no ve ni registra sus fichas.

Permisos de la autorización solo en policies (1 dic 2026, `DS-2026-12-01-09` a `14`). Sustituyen a las comprobaciones por nombre de rol, con los mismos roles que antes (D-0), salvo los tres últimos, que cambian el acceso. En una BD ya sembrada los añade la migración `2026_12_01_100001`:

```
backoffice.acceder                   # panel de administración: adm_sistema, supervision, adm_usuarios
backoffice.documentos_ver            # listados de documentos e informes del backoffice (metadatos): adm_sistema (retirado a supervision el 9 dic 2026, DS-2026-12-09-09)
backoffice.estado_ver                # widgets de estado y actividad de catálogos: adm_sistema, adm_usuarios
informes.plantillas_gestionar        # plantillas, estilos y parámetros de informe: adm_sistema, supervision
red.ver                              # redes de centros: adm_sistema, supervision
alertas.log_ver                      # registro de alertas: adm_sistema, supervision
agenda.tipos_slot_gestionar          # tipos de slot: adm_sistema (la supervisión lo perdió el 3 dic 2026, B8)
agenda.cuadrante_gestionar           # semana tipo y cuadrante (con el ámbito del centro): adm_sistema, supervision
referencia.cambiar                   # cambio de referencia y casos del profesional (adscripción directa): supervision
asignacion_centro.resolver           # bandeja de asignación de centro: supervision
derivacion.supervisar                # resolver y anular derivaciones (adscripción directa): supervision
mensajes.aviso_uo                    # avisos de supervisor a su UO: supervision
usuario.desactivar_equipo            # desactivar y reactivar a su equipo (ámbito): supervision
rol.aprobar                          # resolver asignaciones de rol: reglas de §2.8
solicitud.anular_supervision         # anular solicitudes de prestación que ve: supervision
ciudadano.alta_sin_padron_protegida  # alta sin padrón de PSH y VVG: intervencion, supervision
documento.resolver_destruccion       # propuestas de destrucción de documentos: adm_sistema
informe.anular_backoffice            # anular informes firmados desde el backoffice: adm_sistema
ambito.global                        # ámbito sin límite de UO en la gestión: adm_sistema
centro.supervisar                    # supervisar los centros de su ámbito (D1.8): supervision
centro.configurar                    # D-1: editar su centro (§9 de modulo-tipo-centro) con adscripción directa: supervision
ciudadano.abrir_ficha                # D-2: abrir la ficha y la cabecera de la persona: intervencion, tramitacion, consulta_basica, supervision (no adm_sistema)
historia.acceder                     # D-3: pantallas de Historia Social, plan, informes y documentos: intervencion (no adm_sistema)
```

`adm_sistema` conserva `historia.abrir`, `historia.leer` y `ciudadano.leer` (los usan los seeders), pero sin `ciudadano.abrir_ficha` ni `historia.acceder` no abre la ficha de una persona ni entra en su Historia Social por URL (TF-AUT-14 y 15).

Permiso de la agenda del centro (2 dic 2026; `docs/modulo-agenda-centro.md` §4). En una BD ya sembrada lo añade la migración `2026_12_02_300001`:

```
agenda.ver_centro  # abrir la agenda del centro (/citacion/agenda): consulta_basica, tramitacion, supervision
```

Solo abre la pantalla; dar, reprogramar y cancelar siguen pidiendo `citas.gestionar` y `CitaPolicy`.

`RolesSeeder` es **aditivo** desde la fase 4: añade a cada rol los permisos que le falten y no quita los configurados en el backoffice. Retirar un permiso de un rol se hace con una migración de datos.

Los **roles** son configurables desde el backoffice: el administrador del sistema puede ver qué permisos tiene cada rol, añadir o quitar permisos de un rol, y crear nuevos roles asignándoles permisos existentes. Crear un permiso nuevo sigue requiriendo código porque implica implementar la verificación correspondiente en el sistema.

### 4.5 Laravel Policies para el scoping por UO

Cada recurso sensible (HistoriaSocial, Apunte, PlanDeIntervencion, Ciudadano) tiene su Policy correspondiente. La Policy evalúa en orden:

1. ¿Tiene el usuario el permiso requerido y cumple las reglas particulares del recurso y de la operación?
2. ¿Está en el ámbito de gestión (RN-13 y, para protegidas, RN-17)?
3. Para lectura, ¿procede otra vía específica (plan en curso, encargo) o la consulta libre de una persona no protegida?
4. Para consulta externa de una persona protegida, ¿existe aprobación de acceso vigente para ese usuario y esa persona?

Este esquema es conceptual: no sustituye las condiciones de las policies ni concede permisos a partir de un scope de consulta.

**Lectura de un apunte (`Modules\Intervencion\Policies\ApuntePolicy::view`, L1, 28 nov 2026):** un apunte privado, solo su autor. Uno no privado, su autor, quien pasa `HistoriaSocialPolicy::view` sobre su historia o quien lo ve por un encargo (`ActuacionesEncargo::esVisible()`). La policy no se fía del scope `ambito_uo`: un apunte cargado con `withoutGlobalScopes()` de una historia que el usuario no ve queda denegado, y la supervisión sin `intervencion` no ve apuntes por esta vía (R2). La policy heredada `Modules\Usuarios\Policies\ApuntePolicy` (sobre el modelo antiguo `App\Models\Apunte`) se retiró.

**Prescribir un recurso (`PrescribirRecursoModal`, L3 y L3 bis, 28 nov 2026):** desde un plan (o un objetivo o seguimiento del plan) exige poder editar ese plan (`PlanDeIntervencionPolicy::update`) y la prescripción guarda su `plan_intervencion_id`, que pasa a la prestación de la persona nacida de ella. Desde la Historia Social, si la persona tiene planes activos la prescripción se liga a uno (con uno, a ese; con varios, lo elige el profesional) y exige poder editarlo; si no tiene, se prescribe sin plan (`plan_intervencion_id` nulo) y basta con gestionar la historia: `historia.editar` y ámbito con RN-17 (`AmbitoUsuario::gestionaHistoria()`), sin la exclusión del rol `supervision` de `HistoriaSocialPolicy::update`. En todos los casos, R1. Se comprueba al abrir el modal y al confirmar; el rechazo es una `DomainException` con el motivo. El profesional decide qué prestaciones liga a un plan y cuáles prescribe sin él: las prestaciones no llevan marca de «requiere plan».

**Edición de los datos del ciudadano (`CiudadanoPolicy::update`, 2026-11-12):** solo en el nivel 1 o sobre una persona sin historia. En consulta libre (nivel 2) y con acceso aprobado a un colectivo protegido (nivel 3) la ficha es de solo lectura. La UO de la persona se toma de su historia **sin** el scope de UO (con él, la historia de otra UO pasaba por «sin historia» y se permitía editar). El rol `supervision` no edita, salvo que el usuario tenga además otro rol con `ciudadano.editar`. La ficha (`FichaCiudadanoPage::guardar()` y el botón «Editar datos») autoriza con esta misma policy.

### 4.6 Backoffice de administración

El backoffice de usuarios y permisos debe ofrecer:

- **Gestión de UO:** crear, editar, desactivar UO; cambiar su posición en la jerarquía.
- **Gestión de usuarios:** alta, baja, modificación; adscripción a UO con tipo de vínculo y vigencia; historial de adscripciones y roles.
- **Gestión de roles y permisos:** visualización de la matriz rol × permiso; modificación de permisos por rol (solo `adm_sistema`); configuración del nivel de supervisión por rol.
- **Catálogo de cargos:** incluye los roles sugeridos de cada cargo (2.9).
- **Gestión de colectivos protegidos:** alta y baja de colectivos; configuración de servicios con acceso de emergencia preautorizado.
- **Gestión de suplencias:** delegada al módulo de mensajería interna.

### 4.7 Anotaciones privadas del profesional

Las anotaciones privadas son un caso especial dentro del tipo `Anotacion` del modelo de apuntes. Sus reglas son distintas al resto de apuntes:

- **Solo el autor puede crearlas, leerlas y eliminarlas.** Ningún otro usuario tiene acceso, independientemente de su rol o jerarquía. Esto incluye al supervisor.
- **No forman parte de la Historia Social visible.** No aparecen en ninguna vista de la Historia accesible a otros profesionales ni al ciudadano.
- **No están sujetas a la auditoría visible** del TSR (principio 3.5), aunque sí al log técnico de base de datos (principio 4.3).
- **No son exportables** ni aparecen en informes generados.

**Implicación de implementación:** `visibilidad = privada` en `Modules\Intervencion\Models\Apunte` distingue este tipo. `ApuntePolicy::view` lo comprueba de forma explícita: solo `autor_id` tiene acceso, sin excepción (4.5). Esta regla tiene precedencia sobre cualquier otra regla de acceso.

### 4.8 Referencias de código

*(Se completará a medida que avance la implementación)*

- Modelo de Usuario: `App\Models\Usuario`
- Modelo de Profesional: `Modules\Usuarios\Models\Profesional`
- Modelo de UO: `App\Models\UnidadOrganizativa`
- Pivot de adscripción a UO: `App\Models\UsuarioUo`
- Pivot de roles con historial: `App\Models\UsuarioRol`
- Observer de sincronización con Spatie: `App\Observers\UsuarioRolObserver`
- Seeders de permisos: `Database\Seeders\PermisosSeeder`
- Seeders de roles: `Database\Seeders\RolesSeeder`
- Comando de reconciliación: `App\Console\Commands\ReconciliarRoles`
- Policies: `Modules\Usuarios\Policies\HistoriaSocialPolicy`, `Modules\Intervencion\Policies\ApuntePolicy`, `App\Policies\CiudadanoPolicy`, etc.
- Controladores de backoffice: `App\Http\Controllers\Admin\`
- Asignación supervisada de roles desde el backoffice (2.8): `Modules\Usuarios\Services\AsignacionRolesService`; nivel por rol: `Modules\Usuarios\Models\ConfiguracionRol::nivelPara()`, seeder `Database\Seeders\ConfiguracionRolesSeeder`; quién resuelve cada solicitud: `RequisitosAprobacion` y `SolicitudAprobablePolicy`; listados: `SolicitudesAprobacion::resolublesPor()`; historial de solo lectura: `App\Filament\Resources\UsuarioRolResource`
- Roles sugeridos por cargo (2.9): modelo `Modules\Usuarios\Models\CargoRolSugerido`, relación `Cargo::rolesSugeridos()`, lectura `Modules\Usuarios\Services\RolesSugeridosService`, seeder `Database\Seeders\RolesSugeridosCargoSeeder`
- Formularios: `App\Filament\Resources\CargoResource` (selector «Roles sugeridos»), `App\Filament\Resources\UsuarioResource` y sus páginas `CreateUsuario` / `EditUsuario` (pre-relleno, aviso, acción `descartarAvisoCargo` y alta rápida de profesional desde el selector «Profesional vinculado», que reutiliza `ProfesionalResource::camposFormulario()`)
- Tests: `Modules/Usuarios/tests/Feature/RolesSugeridosCargoTest.php` (TF-USU-RS-01 a 06), `CatalogoCargosSeederTest.php`, `BackofficeRolesSupervisionTest.php`; en Supervisión, `SupervisionTest::supervisor_no_puede_resolver_su_propia_solicitud_de_rol` (TF-SUP-E07)

---

## 5. Modelo de Profesional

### 5.1 Propósito y alcance

La entidad `Profesional` recoge los datos que describen a una persona en su dimensión laboral dentro de la organización. No es la cuenta del sistema (`Usuario`) ni es el perfil de autorización (roles y UO). Es el puesto: quién eres profesionalmente, qué cargo ocupas, qué titulación tienes, cómo contactarte en el trabajo.

`Profesional` está sujeta a versionado (principio 4.2): sus datos cambian a lo largo de la vida laboral de la persona y el sistema debe poder conocer el estado en cualquier fecha pasada.

### 5.2 Modelo de datos

```
profesionales
- id
- nombre
- apellido1
- apellido2
- dni (nullable, cifrado)                    — DNI o NIE en forma canónica (B18)
- sexo (M / F / D)                          — principio 4.14
- cargo_id (FK a cargos)                    — catálogo configurable
- categoria_profesional                     — nivel administrativo: A1, A2, C1...
- titulacion_id (FK a titulaciones, nullable)
- tipo_relacion_id (FK a tipos_relacion_profesional)
- organizacion (nullable)                   — nombre de la org. externa si no es ayuntamiento
- email_profesional (nullable)
- telefono_profesional (nullable)
- extension (nullable)                      — extensión telefónica interna
- fecha_inicio
- fecha_fin (nullable)
- activo (boolean)                          — para consultas rápidas sin filtrar por fecha
- created_at, updated_at
- deleted_at                                — SoftDeletes

cargos  (catálogo configurable desde backoffice)
- id
- nombre                                    — "Trabajador/a Social", "Técnico/a de Acogida"...
- descripcion (nullable)
- activo (boolean)
- created_at, updated_at

tipos_relacion_profesional  (catálogo configurable)
- id
- nombre                                    — funcionario, interino, contratado laboral, externo, voluntario...
- es_externo (boolean)                      — determina si el campo organizacion es relevante
- activo (boolean)
- created_at, updated_at

titulaciones  (catálogo configurable)
- id
- nombre
- activo (boolean)
- created_at, updated_at
```

**DNI del profesional (B18, 3 dic 2026).** `dni` (texto, cifrado con el cast `encrypted`, forma canónica de L4, regla `DniNie` con letra de control). Lo rellena quien da el alta: `ProfesionalResource` en el backoffice y «Añadir profesional» en «Mi equipo». Opcional; sin él no se firman informes (el validador de la firma lo compara con el titular del certificado, `modulo-documentos.md` §2.4).

### 5.3 Versionado de Profesional

El versionado de `Profesional` se implementa mediante la tabla polimórfica `versiones` (Opción A, decisión transversal a todo el sistema). Ver sección 5.4.

Los campos más susceptibles de cambio a lo largo de la vida laboral son `cargo_id`, `categoria_profesional`, `tipo_relacion_id` y `titulacion_id`. El snapshot completo del registro garantiza que cualquier consulta histórica ("¿qué cargo tenía este profesional en enero de 2024?") se resuelve con una sola consulta sin reconstrucción de diffs.

### 5.4 Versionado transversal del sistema

El versionado aplica a todas las entidades relevantes del sistema: `Profesional`, `Ciudadano`, `Centro`, y cualquier entidad no auxiliar que pueda cambiar a lo largo del tiempo. La implementación es un trait `Versionable` que se aplica a cada modelo con una línea.

```
versiones
- id
- versionable_type                          — nombre de la clase ('Profesional', 'Ciudadano'...)
- versionable_id                            — id del registro
- datos                                     — JSON con el estado completo del registro
- usuario_id (FK a usuarios)               — quién hizo el cambio
- motivo (nullable)                         — texto libre para cambios que lo requieran
- created_at                               — el timestamp ES la fecha de la versión
```

Índice compuesto sobre `(versionable_type, versionable_id, created_at)`.

El trait `Versionable` escucha el evento `updating` de Eloquent y antes de guardar el cambio crea una versión con el estado completo actual. La versión registra el estado **anterior** al cambio; el registro principal tiene siempre el estado actual. Para conocer el estado en una fecha X: si X es posterior al último cambio, el registro actual es la respuesta; si no, se busca la versión más reciente anterior a X.

El campo `datos` guarda siempre el snapshot completo, no el diff. Guardar solo los campos modificados complicaría la reconstrucción del estado histórico, que requeriría reproducir todos los diffs desde el origen.

---

## 6. Decisiones pendientes

- **Definición exhaustiva del catálogo de permisos atómicos:** la lista de la sección 4.4 es orientativa. Debe revisarse y completarse antes de iniciar la implementación de cada módulo.
- **Módulo de mensajería interna y alertas:** gestión de suplencias, enrutamiento de solicitudes de aprobación de acceso a colectivos protegidos, alertas de supervisión de roles y reconocimiento de lectura.
- **Rol 0 para ciudadanos:** cuando se implemente el acceso ciudadano, se definirá un rol específico con permisos de consulta sobre la propia Historia Social y operaciones básicas de autogestión.
- **Integración con directorio corporativo:** en despliegues municipales, los usuarios pueden estar ya en un directorio LDAP/Active Directory. La estrategia de sincronización o federación de identidades se definirá en fase de implantación.
- **Profesionales de servicios externalizados:** el personal de servicios de ayuda a domicilio y otros proveedores complejos se contempla en fases futuras. La estructura de `tipos_relacion_profesional` y el campo `organizacion` están preparados para absorberlos cuando llegue el momento.
- **Número de empleado:** si se confirma la integración con el sistema de RRHH del ayuntamiento, añadir `numero_empleado` a `profesionales` para facilitar la sincronización con LDAP/AD.
- **Control preventivo de actos por titulación (descartado por ahora):** se analizó un modelo de habilitación por titulación y colegiación, configurable por tipo de plan, informe, valoración y escala. Se descarta en favor de la responsabilidad profesional, los protocolos del centro y la auditoría (1.6, principio 3.15). Se reconsiderará si la auditoría no basta para corregir desviaciones o si una norma exige una reserva profesional verificable por el sistema.


## 7. Tests funcionales — Módulo Usuarios (fase 2)

### TF-USU-19 a TF-USU-42

> Este fichero especifica los tests funcionales derivados de las decisiones de diseño
> del hilo de usuarios (marzo 2026). Complementa `docs/instrucciones-cli/usuarios-tests.md`
> (TF-USU-01 a TF-USU-18). La implementación la realiza Claude CLI.
>
> Añadir estos tests a `docs/instrucciones-cli/usuarios-tests.md` y actualizar
> `docs/modulo-usuarios-permisos.md` con la tabla de estado una vez implementados.

---

### Convenciones

- **Framework:** PHPUnit con atributo `#[Test]`. No usar Pest.
- **Base de datos:** PostgreSQL (`vida_testing`). No usar SQLite.
- **Ubicación:** `Modules/Usuarios/tests/Feature/`
- **Patrón:** Dado / Cuando / Entonces.
- **Negativo obligatorio:** los tests de restricciones de dominio deben verificarse también
  en negativo (el test debe fallar si se elimina la validación que protege).

---

### Actores reutilizados

Definir en un `setUp()` base o trait compartido:

- `$admin` — usuario con rol `adm_sistema`.
- `$adm_usuarios` — usuario con rol `adm_usuarios`, adscrito a una UO concreta.
- `$profesional` — usuario con rol `intervencion`, adscrito a la misma UO que `$adm_usuarios`.
- `$supervisor` — usuario con rol `supervision`, adscrito a la UO padre de la anterior.
- `$uo_raiz` — UO sin parent_id (nodo raíz).
- `$uo_hija` — UO con `parent_id = $uo_raiz->id`.
- `$uo_nieta` — UO con `parent_id = $uo_hija->id`.

---

### Grupo A — Historial de roles (`UsuarioRol`)

Estos tests verifican que la asignación de roles mantiene historial completo y que
la tabla `usuario_rol` es la fuente de verdad.

---

**TF-USU-19 — Asignar un rol crea un registro en usuario_rol con fecha_inicio y estado activo**

- **Dado** `$profesional` sin roles asignados.
- **Cuando** se crea un registro en `usuario_rol` con `usuario_id = $profesional->id`,
  `rol_id` del rol `intervencion`, `fecha_inicio = hoy`, `fecha_fin = null`,
  `estado = activo`.
- **Entonces** existe exactamente un registro en `usuario_rol` con esos valores
  y `$profesional->hasRole('intervencion')` devuelve `true`.

---

**TF-USU-20 — Cerrar un rol establece fecha_fin y lo elimina de Spatie**

- **Dado** `$profesional` con rol `intervencion` activo en `usuario_rol`.
- **Cuando** se actualiza el registro con `fecha_fin = hoy`.
- **Entonces** `$profesional->fresh()->hasRole('intervencion')` devuelve `false`
  y el registro en `usuario_rol` conserva `fecha_inicio` original con `fecha_fin = hoy`.

---

**TF-USU-21 — El historial de roles se preserva al reasignar el mismo rol**

- **Dado** `$profesional` con un registro en `usuario_rol` con `fecha_fin` pasada (rol anterior).
- **Cuando** se crea un nuevo registro en `usuario_rol` para el mismo rol con nueva `fecha_inicio`.
- **Entonces** existen dos registros en `usuario_rol` para ese usuario y ese rol.
  El primero tiene `fecha_fin` pasada. El segundo tiene `fecha_fin = null` y estado activo.
  `$profesional->fresh()->hasRole('intervencion')` devuelve `true`.

---

**TF-USU-22 — Un usuario puede tener varios roles activos simultáneamente**

- **Dado** `$profesional` sin roles.
- **Cuando** se crean dos registros activos en `usuario_rol`: uno para `intervencion`
  y otro para `adm_usuarios`.
- **Entonces** `$profesional->fresh()->hasRole('intervencion')` devuelve `true`
  y `$profesional->fresh()->hasRole('adm_usuarios')` devuelve `true`.

---

**TF-USU-23 — El comando de reconciliación sincroniza model_has_roles con usuario_rol**

- **Dado** `$profesional` con rol `intervencion` activo en `usuario_rol`
  pero sin entrada en `model_has_roles` (simulando desincronización).
- **Cuando** se ejecuta `Artisan::call('usuarios:reconciliar-roles')`.
- **Entonces** `$profesional->fresh()->hasRole('intervencion')` devuelve `true`.

---

### Grupo B — Jerarquía de Unidades Organizativas

Estos tests verifican el modelo de árbol y las consultas de descendencia.

---

**TF-USU-24 — Una UO puede tener UO hijas**

- **Dado** `$uo_raiz` y `$uo_hija` con `parent_id = $uo_raiz->id`.
- **Cuando** se consulta `$uo_raiz->children`.
- **Entonces** la colección contiene `$uo_hija` y solo ella.

---

**TF-USU-25 — Los descendientes de una UO incluyen todos los niveles inferiores**

- **Dado** `$uo_raiz`, `$uo_hija` y `$uo_nieta` encadenadas.
- **Cuando** se consulta `$uo_raiz->descendants`.
- **Entonces** la colección contiene tanto `$uo_hija` como `$uo_nieta`.

---

**TF-USU-26 — Un usuario adscrito a una UO padre tiene visibilidad sobre UO hijas**

- **Dado** `$supervisor` adscrito a `$uo_raiz` con rol `supervision`.
  `$profesional` adscrito a `$uo_nieta` con rol `intervencion`.
- **Cuando** se evalúa si `$supervisor` tiene acceso al ámbito de `$uo_nieta`.
- **Entonces** el resultado es `true` porque `$uo_nieta` es descendiente de `$uo_raiz`.

---

**TF-USU-27 — Un usuario no tiene visibilidad sobre UO que no son descendientes suyas**

- **Dado** `$uo_paralela` con el mismo `parent_id` que `$uo_hija` (hermana, no descendiente).
  `$adm_usuarios` adscrito a `$uo_hija`.
- **Cuando** se evalúa si `$adm_usuarios` tiene acceso al ámbito de `$uo_paralela`.
- **Entonces** el resultado es `false`.

---

**TF-USU-28 — Desactivar una UO no elimina las adscripciones existentes**

- **Dado** `$uo_hija` activa con `$profesional` adscrito.
- **Cuando** se actualiza `$uo_hija` con `activa = false`.
- **Entonces** el registro en `usuario_uo` sigue existiendo.
  La UO aparece como inactiva pero el historial no se borra.

---

### Grupo C — Adscripción a Unidades Organizativas (`UsuarioUo`)

---

**TF-USU-29 — Un usuario puede estar adscrito a más de una UO simultáneamente**

- **Dado** `$profesional` sin adscripciones.
- **Cuando** se crean dos registros en `usuario_uo`: uno para `$uo_hija`
  y otro para `$uo_nieta`, ambos con `fecha_fin = null`.
- **Entonces** `$profesional->unidadesOrganizativas()->count()` devuelve 2.

---

**TF-USU-30 — La adscripción tiene fechas de vigencia y mantiene historial**

- **Dado** `$profesional` con una adscripción a `$uo_hija` con `fecha_fin` pasada.
- **Cuando** se crea una nueva adscripción a `$uo_hija` con nueva `fecha_inicio`.
- **Entonces** existen dos registros en `usuario_uo` para ese usuario y esa UO.
  Solo el más reciente tiene `fecha_fin = null`.

---

**TF-USU-31 — adm_usuarios no puede adscribir usuarios a UO fuera de su ámbito**

- **Dado** `$adm_usuarios` adscrito a `$uo_hija`. `$uo_raiz` es la UO padre (fuera de su ámbito).
- **Cuando** `$adm_usuarios` intenta crear una adscripción de `$profesional` a `$uo_raiz`.
- **Entonces** la operación lanza una excepción de autorización o devuelve error 403.

---

### Grupo D — Supervisión en asignación de roles

Estos tests verifican el mecanismo de control de privilegios en la asignación de roles.

---

**TF-USU-32 — Asignar un rol de aprobación requerida crea una solicitud pendiente**

- **Dado** rol `supervision` con `nivel_supervision = aprobacion_previa` en `configuracion_roles`.
  `$adm_usuarios` intenta asignar ese rol a `$profesional`.
- **Cuando** se crea el registro en `usuario_rol` con `estado = pendiente_aprobacion`.
- **Entonces** `$profesional->fresh()->hasRole('supervision')` devuelve `false`
  (el rol no está activo en Spatie hasta la aprobación).
  Existe un registro en `usuario_rol` con `estado = pendiente_aprobacion`.

---

**TF-USU-33 — Completar todas las aprobaciones de una solicitud pendiente activa el rol en Spatie**

- **Dado** un registro en `usuario_rol` con `estado = pendiente_aprobacion` para el rol `supervision`.
- **Cuando** se reúnen todas las aprobaciones competentes, independientes y vigentes del ámbito requerido (§2.8). No basta una aprobación parcial.
- **Entonces** `$profesional->fresh()->hasRole('supervision')` devuelve `true`.

---

**TF-USU-34 — Denegar una solicitud pendiente no activa el rol**

- **Dado** un registro en `usuario_rol` con `estado = pendiente_aprobacion` para el rol `supervision`.
- **Cuando** un resolutor competente deniega motivadamente la solicitud.
- **Entonces** `$profesional->fresh()->hasRole('supervision')` devuelve `false`.
  La denegación queda registrada para trazabilidad y la solicitud no activa el rol, permanece abierta para reformular su alcance.

---

**TF-USU-35 — Asignar un rol de alerta supervisada lo activa inmediatamente**

- **Dado** rol `intervencion` con `nivel_supervision = alerta_supervisada` en `configuracion_roles`.
- **Cuando** se crea el registro en `usuario_rol` con `estado = activo`.
- **Entonces** `$profesional->fresh()->hasRole('intervencion')` devuelve `true` de inmediato,
  sin necesidad de aprobación previa.

---

### Grupo E — Modelo Profesional

Estos tests verifican la entidad `Profesional` y su relación con `Usuario`.

---

**TF-USU-36 — Un profesional puede existir sin usuario asociado**

- **Dado** ningún usuario creado.
- **Cuando** se crea un `Profesional` con `usuario_id = null` y todos los campos obligatorios.
- **Entonces** el registro se guarda sin error. `Profesional::find($id)->usuario` devuelve `null`.

---

**TF-USU-37 — Un usuario puede existir sin profesional asociado**

- **Dado** ningún profesional creado.
- **Cuando** se crea un `Usuario` con `profesional_id = null`.
- **Entonces** el registro se guarda sin error. `Usuario::find($id)->profesional` devuelve `null`.

---

**TF-USU-38 — La relación usuario–profesional es navegable en ambos sentidos**

- **Dado** `$profesional` y `$usuario` con `profesional_id = $profesional->id`.
- **Cuando** se navega `$usuario->profesional` y `$profesional->usuario`.
- **Entonces** `$usuario->profesional->id === $profesional->id`
  y `$profesional->usuario->id === $usuario->id`.

---

**TF-USU-39 — El cargo de un profesional referencia el catálogo y es obligatorio**

- **Dado** ningún `Cargo` creado.
- **Cuando** se intenta crear un `Profesional` con `cargo_id = null`.
- **Entonces** se lanza una excepción de validación o constraint de base de datos.

---

**TF-USU-40 — El campo organizacion es relevante solo para profesionales externos**

- **Dado** un `TipoRelacionProfesional` con `es_externo = true` y otro con `es_externo = false`.
- **Cuando** se crea un `Profesional` con el tipo externo y `organizacion = 'Cruz Roja'`.
- **Entonces** `$profesional->organizacion === 'Cruz Roja'`.
- **Y cuando** se crea un `Profesional` con el tipo interno y `organizacion = null`.
- **Entonces** el registro se guarda sin error (el campo es nullable para internos).

---

### Grupo F — Versionado de Profesional

Estos tests verifican que el trait `Versionable` genera snapshots correctos.

---

**TF-USU-41 — Modificar un profesional crea una versión con el estado anterior**

- **Dado** `$profesional` con `cargo_id = $cargo_a->id`.
- **Cuando** se actualiza `cargo_id = $cargo_b->id`.
- **Entonces** existe un registro en `versiones` con `versionable_type = 'Profesional'`,
  `versionable_id = $profesional->id`, y `datos` (JSON) con `cargo_id = $cargo_a->id`
  (el estado anterior al cambio).
  El registro principal tiene `cargo_id = $cargo_b->id`.

---

**TF-USU-42 — El snapshot de versión contiene el estado completo del registro, no solo el diff**

- **Dado** `$profesional` con varios campos rellenos (`nombre`, `cargo_id`, `tipo_relacion_id`, etc.).
- **Cuando** se actualiza únicamente `cargo_id`.
- **Entonces** el registro en `versiones` tiene en `datos` todos los campos del profesional
  en su estado anterior, no solo `cargo_id`.

---

### Tabla de estado inicial

| Test | Descripción | Estado |
|---|---|---|
| TF-USU-19 | Asignar rol crea registro en usuario_rol con estado activo | ✅ |
| TF-USU-20 | Cerrar rol establece fecha_fin y lo elimina de Spatie | ✅ |
| TF-USU-21 | Historial de roles se preserva al reasignar el mismo rol | ✅ |
| TF-USU-22 | Usuario puede tener varios roles activos simultáneamente | ✅ |
| TF-USU-23 | Comando de reconciliación sincroniza model_has_roles | ✅ |
| TF-USU-24 | UO puede tener UO hijas | ✅ |
| TF-USU-25 | Descendientes de UO incluyen todos los niveles | ✅ |
| TF-USU-26 | Usuario adscrito a UO padre tiene visibilidad sobre UO hijas | ✅ |
| TF-USU-27 | Usuario no tiene visibilidad sobre UO paralelas | ✅ |
| TF-USU-28 | Desactivar UO no elimina adscripciones existentes | ✅ |
| TF-USU-29 | Usuario puede estar adscrito a más de una UO | ✅ |
| TF-USU-30 | Adscripción mantiene historial con fechas de vigencia | ✅ |
| TF-USU-31 | adm_usuarios no puede adscribir fuera de su ámbito | _(pendiente)_ No existe Policy/Service para autorización de adscripción. |
| TF-USU-32 | Rol con aprobación requerida crea solicitud pendiente | ✅ |
| TF-USU-33 | Aprobar todo el alcance requerido activa rol en Spatie | ✅ |
| TF-USU-34 | Denegar solicitud no activa el rol; permite reformular | ✅ |
| TF-APR-01 | Aprueba el superior con ambos roles | ✅ |
| TF-APR-02 | Nadie más resuelve | ✅ |
| TF-APR-03 | El asignador no resuelve | ✅ |
| TF-APR-04 | Respaldo de adm_sistema | ✅ |
| TF-APR-05 | El respaldo también es independiente | ✅ |
| TF-APR-06 | Asignación desde la raíz | ✅ |
| TF-APR-07 | Denegar deja la solicitud abierta | ✅ |
| TF-APR-08 | Solicitud antigua | ✅ |
| TF-APR-09 | Escritorio de adm_usuarios | ✅ |
| TF-APR-10 | Unidad de origen | ✅ |
| TF-APR-11 | Alerta supervisada intacta | ✅ |
| TF-APR-20 | Superior común | ✅ |
| TF-APR-21 | Cada centro aprueba lo suyo | ✅ |
| TF-APR-22 | Respaldo solo del centro sin supervisor | ✅ |
| TF-APR-23 | Reformular tras denegar | ✅ |
| TF-APR-24 | Quién reformula | ✅ |
| TF-APR-25 | Cambio de ámbito a mitad | ✅ |
| TF-APR-26 | Aprobador que deja de serlo | ✅ |
| TF-APR-30 | Ampliación pendiente hasta aprobarla | ✅ |
| TF-APR-31 | Denegar, reformular y retirar la ampliación | ✅ |
| TF-APR-32 | Ampliación sin atajos | ✅ |
| TF-APR-33 | Sin rol previo, la adscripción es inmediata | ✅ |
| TF-APR-34 | Usuario desactivado | ✅ |
| TF-USU-35 | Rol con alerta supervisada se activa inmediatamente | ✅ |
| TF-USU-36 | Profesional puede existir sin usuario | ✅ |
| TF-USU-37 | Usuario puede existir sin profesional | ✅ |
| TF-USU-38 | Relación usuario–profesional es navegable en ambos sentidos | ✅ |
| TF-USU-39 | Cargo de profesional es obligatorio | ✅ |
| TF-USU-40 | Campo organizacion relevante solo para externos | ✅ |
| TF-USU-41 | Modificar profesional crea versión con estado anterior | ✅ |
| TF-USU-42 | Snapshot de versión contiene estado completo, no solo diff | ✅ |
| **Total** | | **23 ✅, 1 pendiente** |

---

*Documento elaborado en fase de diseño del proyecto. Actualizado en marzo 2026 con las decisiones del hilo de diseño del módulo de usuarios.*
