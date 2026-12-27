# VIDA360 — Mundos de prueba, demostración y formación

**Estado:** especificación funcional aprobada por el responsable; operaciones implementadas (carga incremental, reemplazo desde punto limpio e instantáneas).  
**Fecha:** 22 de diciembre de 2026.  
**Ámbito:** capacidad transversal de administración de entornos no productivos. No constituye un módulo funcional de atención social ni presupone un nuevo módulo de código.

## 1. Objeto y alcance

VIDA360 debe permitir preparar entornos reproducibles con datos simulados para desarrollo, pruebas funcionales, demostraciones y formación, sin incorporar esos datos a la instalación general ni a la configuración municipal.

Este documento especifica el ciclo de vida de esos datos. Complementa [Principios de VIDA360](principios-vida360.md), [Decisiones técnicas](decisiones-tecnicas.md), §20, y las especificaciones de los módulos utilizados por los escenarios. No altera las reglas de dominio, acceso, conservación o auditoría de esos módulos.

El responsable ha aprobado el 22 de diciembre de 2026 tres decisiones de partida:

1. Un único motor de carga de mundos, basado en YAML declarativo y capaz de utilizar constructores especializados en PHP.
2. Carga incremental por defecto y reemplazo global mediante una instantánea limpia. La desinstalación selectiva de mundos se aplaza.
3. Administración desde Filament, sin editor gráfico de YAML en la versión 1.0.

La especificación define el comportamiento aprobado. La carga incremental, el reemplazo desde un punto limpio y las instantáneas están implementados.

## 2. Separación de capas

| Capa | Contenido | Mecanismo de instalación |
|---|---|---|
| 1. Base | Esquema, permisos, roles, catálogos comunes y configuración general no municipal; administrador inicial creado expresamente. | Instalación general según el [README](../README.md) y [puesta en producción](puesta-en-produccion.md). |
| 2. Municipio | Organización, territorio, callejero, centros, tipos de centro y de plan, prestaciones, instrumentos y demás configuración propia de la organización. | Paquete municipal explícito o configuración administrativa, conforme a decisiones técnicas §20. |
| 3. Mundos | Datos ficticios: profesionales, usuarios de prueba, personas, historias, citas, planes, actividades, consentimientos y otros registros de ejemplo. | Carga explícita de uno o varios mundos sobre las capas anteriores. |

La capa base puede instalarse sin las otras dos; la instalación municipal no incorpora mundos automáticamente; un entorno de prueba puede incorporar uno o varios mundos. El mecanismo de mundos no es un procedimiento de importación de datos reales ni de puesta en producción. Tampoco sustituye las factories y los fixtures aislados de los tests automatizados: estos siguen rigiéndose por AGENTS.

**RN-MDO-01 — Separación.** Las capas 1 y 2 no dependen de la 3. Instalar o actualizar el núcleo o cargar un paquete municipal no crea datos simulados. Un mundo no instala implícitamente un municipio ni modifica la configuración base o municipal existente.

**RN-MDO-02 — Referencias y datos propios.** Un mundo puede apoyarse en centros, UO, catálogos y otros elementos ya existentes. Puede crear elementos auxiliares exclusivamente ficticios que necesite (por ejemplo, una sala de prácticas), identificados como propios del mundo, siempre que no sobrescriba ni convierta en suyos registros ajenos. Cuando una necesidad de un escenario revele una carencia o un error de configuración general o municipal, se resuelve en la capa correspondiente, no mediante el mundo.

Las personas y los datos operacionales reales quedan fuera del sistema de mundos. En particular, una instalación de producción no dispone de esta funcionalidad aunque todavía esté vacía.

## 3. Conceptos

- **Mundo:** conjunto identificado de datos simulados, diseñado para una finalidad y reproducible a partir de su definición. No equivale a una instalación diferente de VIDA360, ni a un tenant o una partición de seguridad.
- **Escenario:** patrón de generación o caso concreto que el mundo incorpora. Un mundo puede combinar varios escenarios.
- **Entidad propia:** registro originado por la carga de un mundo e identificado de forma estable como suyo.
- **Referencia:** entidad preexistente utilizada por un mundo sin adquirir por ello su propiedad.
- **Instantánea limpia:** punto de restauración completo de un entorno no productivo con sus capas 1 y, cuando corresponda, 2 configuradas, sin mundos ni actividad operacional simulada posterior. Constituye la configuración de referencia para iniciar de nuevo.
- **Instantánea de trabajo:** punto de restauración completo de un entorno ya preparado, con los mundos y el estado de trabajo que tenga en ese momento.

Las finalidades (prueba, demo, formación) sirven para organizar y comprender los mundos; no son mecanismos de autorización ni implican comportamientos de carga distintos.

## 4. Definición de los mundos

### 4.1. Formato y contenido

La definición se mantiene como YAML, legible y versionable, en la ubicación de mundos reconocida por VIDA. En la 1.0 no es necesario un editor gráfico ni un configurador dinámico. Un técnico puede preparar o editar el fichero a mano y dejarlo disponible para su validación y carga desde Filament.

**RN-MDO-03 — Identidad y referencias.** Cada mundo tiene una identidad estable, independiente de su nombre visible, una descripción y una etiqueta única de procedencia. Declara sus requisitos de configuración municipal y los módulos del paquete que necesita. Los mundos se diseñan para ser independientes: no hay declaración formal, resolución automática ni ordenación de dependencias entre ellos. Si excepcionalmente un escenario necesita datos generados por otro mundo, quien prepara el escenario es responsable de garantizar la coherencia y de que esos datos existan antes de la carga. VIDA comprueba las referencias concretas igual que cualquier otra referencia preexistente. Las entidades se identifican mediante claves lógicas y referencias estables, sin depender de identificadores internos de una base de datos concreta.

En la 1.0 deben funcionar los mundos vigentes basados en la configuración general y el paquete municipal. Por DS-2026-12-23-04 se retiraron los cinco mundos de formato reset y las trayectorias obsoletas; se conserva `demo_ciam` y se incorpora `prueba_atencion`, un ejemplo pequeño de atención informativa. Los fixtures automatizados útiles se adaptan al modelo vigente. Cargar y completar usa el motor incremental común; la identidad y etiqueta se conservan junto a su fecha de referencia. El reemplazo desde un punto limpio y las instantáneas están implementados (§5.3 y §5.4). La admisión de mundos sin paquete o sobre un municipio configurado íntegramente a mano queda pendiente de concretar; no es requisito para cerrar la unificación.

**RN-MDO-04 — Contenido declarativo y extensiones.** Una definición puede combinar:

- Referencias a los elementos de configuración existentes.
- Profesionales y cuentas de usuario simulados, con sus adscripciones y roles propios.
- Escenarios que generan conjuntos de personas y trayectorias (por ejemplo, personas sin historia, casos activos, cerrados o urgentes).
- Datos operacionales concretos, como citas, grupos, actividades y sesiones, cuando el motor admita su definición declarativa.
- Casos individuales y escenas complejas, utilizando constructores especializados previamente registrados en el código de VIDA cuando la expresión declarativa no resulte suficiente.

**Mundo «Prueba CIAM» (`demo_ciam`).** Para cargarlo se instalan las capas general y municipal de Madrid. El administrador prepara los horarios vigentes de CIAM Puente de Vallecas y CSS Entrevías, habilita una rejilla de citas compatible con el tipo genérico `cita` y activa las encuestas de satisfacción del tipo CIAM. El paquete `requisitos` incluye autorización de actividades para menores de 18 y consentimiento bloqueante del PIA infantil. `demo:load --world=demo_ciam [--dry-run]` ejecuta la población, escenas, agenda y custodia mediante la extensión registrada `ciam_guion`. Los hechos históricos del guion conservan las fechas explícitas de 2026; sus sesiones futuras y citas se calculan desde la fecha de referencia conservada del mundo. Después de preparar el mundo, se verifica con `demo:ciam:comprobar`. Los mundos geocodifican los domicilios y asignan centro al crear a cada persona; sin cobertura, queda en la bandeja de pendientes. Los seeders de agenda y encuestas de prueba anteriores se retiraron; los de consentimientos y herramientas jurídicas que permanecen son fixtures automatizados.

Las extensiones deben utilizar el mismo ciclo de validación, carga, identificación de entidades y control de efectos que los escenarios declarativos. No se admiten código ejecutable, SQL, nombres arbitrarios de clases, comandos o rutas libres en un YAML. No se pretende construir un lenguaje general capaz de expresar todas las operaciones de VIDA.

La definición de un mundo no autoriza a eliminar otros datos. La operación se elige expresamente al cargarlo.

### 4.2. Validación

**RN-MDO-05.** Antes de efectuar cualquier cambio, VIDA comprueba que la definición es válida y compatible con el formato admitido; que no contiene identificadores duplicados ni referencias ambiguas; que los escenarios y constructores están reconocidos, y que el entorno dispone de sus requisitos municipales y de las entidades referenciadas. Una incompatibilidad debe producir un mensaje concreto y no una carga parcial.

Se distinguen los errores del fichero de la falta de requisitos en el entorno. Validar no instala ninguna dependencia ni crea registros.

## 5. Operaciones de administración

La misma lógica funcional sirve a Filament y a los comandos CLI. No se mantiene una vía alternativa con reglas de carga distintas para los seeders especializados.

### 5.1. Simular una carga

**RN-MDO-06.** La simulación comprueba una definición contra el estado actual y anticipa su resultado: entidades que se crearían, entidades propias que se reutilizarían, referencias ajenas y errores o conflictos. Si hay un error bloqueante, no se puede confirmar esa carga hasta resolverlo y volver a validar.

La simulación no deja cambios persistentes de dominio, ficheros de custodia, cuentas/credenciales nuevas, comunicaciones ni operaciones en sistemas externos. No muestra contraseñas. La carga efectiva vuelve a comprobar las condiciones, pues el entorno puede haber cambiado desde la simulación.

### 5.2. Añadir o completar un mundo

**RN-MDO-07 — Carga incremental.** Es la operación ordinaria y no destructiva. Si no está cargado el mundo, se añaden sus datos; si ya está cargado, se reutilizan sus entidades y se crean las que faltan. La carga de un mundo no borra los otros.

**RN-MDO-08 — Idempotencia y protección de datos ajenos.** Una segunda carga de la misma definición, sobre el mismo estado, no crea duplicados. La identidad lógica de las entidades propias permite reconocerlas sin depender de su nombre visible. Las modificaciones efectuadas durante prácticas o ensayos se conservan; una recarga no equivale a sincronizar los datos con el YAML ni a reiniciar el escenario. No se pueden adoptar o sobrescribir silenciosamente entidades pertenecientes a otro mundo ni registros de las capas inferiores. Una colisión se informa y bloquea la carga si no puede resolverse mediante una referencia inequívoca y prevista.

Una baja lógica realizada durante un ejercicio se conserva al completar. Las claves nuevas permiten añadir datos; las claves eliminadas del YAML no implican eliminar registros previos, ni un cambio de nombre visible implica cambiar de identidad. Si una clave ya registrada apunta a una entidad físicamente desaparecida o una redefinición incompatible, el sistema informa del conflicto y no recrea, reasigna ni sobrescribe silenciosamente. Para recuperar un estado de partida se restaura una instantánea (§5.4).

**RN-MDO-09 — Ejecución coherente.** La carga abarca el conjunto definido, incluidos los casos especializados. Debe respetar las reglas de dominio aplicables y dejar un estado consistente. Si falla, no se considera cargada y se deshacen los efectos de esa ejecución, incluidos los externos a la transacción de base de datos. Cualquier imposibilidad de completar la recuperación se informa como un error explícito que requiere intervención administrativa; no se presenta como éxito o como una carga inocua deshecha.

### 5.3. Reemplazar todos los mundos

**RN-MDO-10 — Sustitución global.** En un entorno expresamente habilitado para perder su actividad de prueba, el administrador puede elegir una instantánea limpia compatible y cargar un mundo nuevo partiendo de ella. No se truncan tablas de centros, ciudadanos u otras tablas generales para reconstruir los mundos.

La restauración **no conserva automáticamente la configuración municipal actual**: devuelve la base de datos y los ficheros a la configuración que recogía la instantánea limpia. Todo cambio posterior, incluido el administrativo, se pierde. Cuando la configuración municipal de referencia cambie, el administrador del sistema debe preparar y certificar una nueva instantánea limpia que recoja ese cambio sin incorporar datos de los mundos. Puede hacerlo con ayuda de IA y combinar operaciones manuales y automatizadas (por ejemplo, cargas desde CSV mediante los mecanismos de configuración correspondientes). No se exige automatizar íntegramente esa preparación ni se convierte el motor de mundos en un cargador municipal.

La operación requiere:

1. Seleccionar explícitamente el punto limpio y el mundo que se quiere cargar. Identificar el destino real y comprobar compatibilidad de entorno, municipio y requisitos.
2. Mostrar el alcance de la pérdida de datos y la fecha y configuración de la instantánea de referencia; distinguir claramente esta operación de la carga incremental.
3. Confirmación deliberada del responsable autorizado y un punto de recuperación previo verificable antes de modificar el entorno.
4. Restaurar el punto limpio y cargar el mundo mediante el mecanismo ordinario. Las comprobaciones posteriores corresponden a la instantánea y al mundo elegidos, no a todas las demos disponibles.
5. Informar del resultado. Si la restauración o la carga falla, debe existir un procedimiento de recuperación del estado anterior y no debe habilitarse un entorno inconsistente como si la operación hubiera concluido.

Si no hay una instantánea limpia válida, no se ofrece el reemplazo mediante un borrado genérico alternativo. Restaurar solo una instantánea limpia permite también volver a un entorno sin mundos.

**Destino desechable y comandos.** Las operaciones globales solo se admiten en un destino PostgreSQL desechable habilitado expresamente. `php artisan vida:mundos:destino` muestra la identidad real del destino (entorno, base de datos, carpetas de ficheros y registro de control) y su huella. El administrador revisa esa identidad y configura `VIDA_MUNDOS_DESTRUCTIVOS=true`, `VIDA_MUNDOS_DESTINO` con la huella mostrada y `VIDA_MUNDOS_CONTROL` en una ruta persistente fuera de las carpetas que se restauran. Nunca se habilitan así producción ni la base compartida con staging.

- Punto de trabajo: `php artisan vida:instantanea:crear nombre`. Punto limpio: `php artisan vida:instantanea:crear nombre --limpia --certificar`, que exige la certificación expresa de que el punto contiene solo la configuración de partida. `vida:instantanea:listar` muestra los puntos guardados.
- Restauración: `php artisan vida:instantanea:restaurar nombre`. En modo interactivo pide escribir el nombre del punto; fuera de él, exige `--confirmar`.
- Reemplazo: `php artisan demo:reset --punto-limpio=nombre --world=mundo`, con la misma confirmación (escribir el nombre del punto o `--confirmar`).

Las solicitudes, los resultados y el estado de la operación se guardan en el registro de control, fuera de las carpetas restauradas, de modo que la evidencia no se pierde al restaurar la base. Desde Filament, las restauraciones y los reemplazos se registran como solicitudes que procesa el planificador (`vida:mundos:procesar`, cada minuto y fuera de producción). El permiso del solicitante se comprueba al solicitar y se vuelve a comprobar al ejecutar. Restaurar o reemplazar detiene las nuevas escrituras ordinarias y espera a que terminen las peticiones y los trabajos activos de VIDA; si no puede garantizar esa exclusión, la operación se rechaza. El destino no debe tener escritores externos a VIDA.

### 5.4. Crear y restaurar instantáneas

**RN-MDO-11.** El administrador puede guardar un punto de restauración de un entorno preparado y posteriormente devolverlo al estado capturado. Sirve, por ejemplo, para empezar cada sesión de formación o demostración con los mismos datos y situaciones de partida, aunque durante sesiones anteriores se hayan creado nuevos registros.

La instantánea incluye la base y los ficheros gestionados necesarios para recuperar coherentemente el estado de VIDA (en particular la custodia documental). Se identifican tipo de punto, fecha, entorno, configuración municipal y compatibilidad con la aplicación. La creación de una instantánea limpia exige que el administrador del sistema compruebe y certifique explícitamente que realmente representa la configuración sin datos de mundos o actividad de prueba; no basta con que su nombre contenga «limpio».

Una restauración es global, no selectiva por mundo: devuelve también los registros y la configuración ajenos a ese mundo al estado capturado. No revierte acciones ya realizadas fuera de VIDA. El procedimiento debe prever las migraciones necesarias, la reapertura segura del entorno y la coherencia de las credenciales de las cuentas ficticias, sin incorporar secretos a la definición YAML ni exponerlos en los informes.

Ejemplos de uso:

| Necesidad | Operación |
|---|---|
| Ampliar el entorno de formación con pruebas de agenda | Añadir el mundo sobre el existente. |
| Incorporar nuevas escenas cuyos identificadores no estaban cargados | Completar el mundo. |
| Preparar otra demo desde una configuración municipal de referencia | Reemplazar todos los mundos mediante un punto limpio. |
| Repetir exactamente una demostración después de haber operado con sus datos | Restaurar su instantánea de trabajo. |

## 6. Gestión desde Filament

**RN-MDO-12 — Pantalla de administración.** La gestión se integra en la página existente de entornos de demo del backoffice, dentro de Sistema («Mundos de prueba, demo y formación»). La interfaz sigue el [sistema de diseño](design-system/README.md).

Debe permitir, en un entorno autorizado:

- Consultar el catálogo de definiciones disponibles: identidad, denominación, descripción, finalidad y requisitos municipales.
- Identificar si una definición es válida, compatible y si el mundo está cargado. La presencia de unos registros por sí sola no certifica que un escenario continúe en su estado inicial.
- Validar y simular; añadir o completar el mundo y consultar el resultado.
- Consultar los puntos de restauración disponibles y distinguir los limpios de los preparados para un uso concreto.
- Crear puntos de restauración, reemplazar globalmente los mundos y restaurar una instantánea válida, con información explícita del impacto y las confirmaciones requeridas.

Las operaciones prolongadas deben seguir siendo controlables y recuperar un resultado comprensible aunque el administrador pierda la conexión. La ausencia de respuesta inmediata no habilita a iniciar simultáneamente otra transformación de datos. El sistema debe mostrar los errores sin publicar contraseñas, datos personales o detalles técnicos sensibles.

Filament no ofrece un editor visual, una API de ejecución arbitraria, ni un editor general de tablas. La edición manual del YAML sigue disponible fuera del panel.

## 7. Seguridad e integridad

**RN-MDO-13 — Entorno autorizado y acceso.** Se mantiene el acceso administrativo vigente y su centralización conforme a [Usuarios y permisos](modulo-usuarios-permisos.md) y [AGENTS.md](../AGENTS.md). No se amplían roles o permisos por esta especificación. La funcionalidad se niega en producción por cualquier vía: navegación, URL directa, acción Filament, CLI y ejecución directa del servicio o constructor.

Las operaciones destructivas requieren además una habilitación explícita del entorno para restauraciones y reemplazos. El nombre del entorno no basta para distinguir destinos: deben comprobarse la base de datos y el almacenamiento afectados, incluidos los entornos que compartan la misma base. Un entorno compartido con datos que se necesite conservar no es un destino válido para reemplazar mundos.

**RN-MDO-14 — Datos y servicios externos.** Los mundos solo contienen datos ficticios. Se preservan el cifrado, reglas de acceso a personas protegidas, integridad documental y demás restricciones de los módulos afectados. Los supuestos de un escenario no justifican desactivar protecciones o ampliar permisos de usuarios ordinarios. Los envíos e integraciones de una carga o simulación no alcanzan sistemas reales; se reutilizan los adaptadores y mecanismos autorizados por los principios generales. Las credenciales de prueba se gestionan por la vía local protegida ya establecida, nunca en el repositorio ni en salidas de registro.

**RN-MDO-15 — Concurrencia y trazabilidad.** No se ejecutan simultáneamente operaciones incompatibles sobre la misma base de datos y ficheros, cualquiera que sea su punto de entrada. Las restauraciones requieren ausencia de actividad concurrente que pueda invalidar la copia o verse afectada durante la recuperación. Se registra quién solicitó la operación, cuándo, qué destino, mundo y punto de restauración se utilizaron y cuál fue el resultado. En las operaciones de restauración global, la evidencia y el estado del proceso no deben perderse al restaurar la base que se está gestionando. Se aplican las reglas generales de [Auditoría](modulo-auditoria.md) sin duplicar registros sensibles.

Los borrados por restauración se limitan a entornos no productivos habilitados. No constituyen una excepción a las reglas de conservación, bajas y pasado inmutable de los entornos de operación real.

**Retención del registro de control.** Las solicitudes completadas o fallidas se conservan 30 días y los resultados completados o fallidos, 90, contados desde su fecha de fin (DS-2026-12-25-01). Un resultado antiguo sin fecha de fin cuenta desde su `fecha` (DS-2026-12-26-03). La purga se ejecuta sola los martes a las 4:00, fuera de producción; a mano, `php artisan vida:mundos:purgar-control` previsualiza y `--aplicar` borra. Conserva lo pendiente, en curso o interrumpido, las restauraciones en preparación, en curso, recuperadas, rechazadas o pendientes de recuperación, los estados desconocidos, los registros ilegibles y las solicitudes sin fecha de fin. No toca instantáneas ni puntos de recuperación, y se niega en producción y con una operación en curso o pendiente de verificar.

## 8. Criterios de aceptación para la 1.0

Estos criterios expresan resultados funcionales. La selección de tests y su implementación se detallarán en el encargo a Codex, reutilizando la cobertura existente.

| ID | Comprobación |
|---|---|
| TF-MDO-01 | Instalación base sin configuración municipal ni mundos; carga municipal sin datos simulados. Carga explícita de un mundo sin alterar las capas anteriores. |
| TF-MDO-02 | Validación de YAML inválido, requisito municipal ausente o referencia ambigua: mensaje comprensible y ausencia de cambios. |
| TF-MDO-03 | Carga incremental de dos mundos compatibles, segunda carga sin duplicados ni sobrescritura de cambios de uso; colisión ajena rechazada. |
| TF-MDO-04 | Simulación y fallo de carga de un caso con documentos: no quedan efectos persistentes ni se envían comunicaciones reales. |
| TF-MDO-05 | Reemplazo desde una instantánea limpia conserva la configuración de referencia y elimina la actividad posterior, incluidas las creadas durante ejercicios. La carga del nuevo mundo se completa sin restos incoherentes. |
| TF-MDO-06 | Restauración de un punto de trabajo recupera el estado operacional y documental; un fallo no se presenta como éxito, ni deja disponible un entorno inconsistente. |
| TF-MDO-07 | Operaciones inaccesibles en producción por todas las entradas relevantes; reemplazo y restauración bloqueados sin habilitación expresa, incluso desde CLI. Exclusión de ejecuciones incompatibles simultáneas. |
| TF-MDO-08 | Desde Filament es posible validar, simular, cargar y restaurar según las mismas reglas que desde CLI. |
| TF-MDO-09 | Un único mundo o definición de carga reproduce la demo CIAM conforme a su guion y comprobaciones, sin lanzar seeders complementarios a mano. |

La referencia de aceptación de CIAM es el [guion de demostración del 21 de diciembre](guion-demo-ciam-2026-12-21.md). No se exige reproducir las incidencias o errores de configuración acumulados durante los ensayos: deberán estar resueltos en la capa correspondiente. El mundo debe seguir siendo utilizable para su propósito cuando se prepare de nuevo; se aplica el criterio de fechas de §9.

## 9. Límites y criterios aprobados

Quedan fuera de la versión 1.0:

- Desinstalar selectivamente un mundo sin afectar a los restantes. La identificación de las entidades inicialmente creadas no garantiza identificar todo lo que usuarios y servicios generen después sobre ellas.
- Sincronización destructiva de los cambios en el YAML, reconciliación automática de definiciones incompatibles o migración de mundos entre municipios.
- Editor gráfico de mundos y lenguaje declarativo universal de operaciones.
- Exportar o importar datos operacionales reales como mundos, restauración parcial de producción o aislamiento multiusuario mediante mundos.

**Fechas de los escenarios (decisión del 22 de diciembre de 2026).** Se prefiere generar las fechas a partir de la fecha de creación del mundo, de modo que no sea necesario editar sucesivamente los ficheros para repetir las sesiones. Si se usa este criterio, la fecha de referencia se mantiene al completar el mismo mundo; la recarga incremental no mueve los hechos ya registrados. La restauración devuelve las fechas del punto capturado. Para la 1.0 se admiten fechas explícitas en las definiciones o constructores específicos cuando la generación relativa suponga una complejidad desproporcionada. No se requiere un lenguaje general de expresiones temporales. En tal caso, se documentará cómo preparar el escenario para las nuevas fechas de uso.

El contrato detallado del formato YAML se concretará en la implementación, conservando las capacidades existentes y evitando una expansión innecesaria del formato.

## 10. Relación con la documentación y la transición

[Seeders](seeders.md) describe los mecanismos actuales de inicialización y generación. No es una especificación alternativa de mundos. El [README](../README.md) y [puesta en producción](puesta-en-produccion.md) documentan el procedimiento de instalación y despliegue. El [manual de administración funcional](manual-administracion/README.md) resume las operaciones de uso de Sistema › Mundos de prueba, demo y formación.

El diseño aplicado reutiliza los mundos YAML aditivos y su registro de procedencia, incorpora la demo CIAM mediante la extensión `ciam_guion` y sustituye el antiguo reset, que podía borrar configuración municipal, por el reemplazo desde una instantánea limpia. La recuperación de una configuración limpia se apoya en el sistema de instantáneas, revisado para cumplir las garantías de esta especificación. `DatabaseSeeder` delega ya solo en `DatosInicialesSeeder`, lo que completa la separación de las tres capas aprobada en decisiones técnicas §20.

Este documento se incorpora al [mapa de documentación](documentacion-proyecto.md) como especificación transversal. Las modificaciones normativas o de procedimiento de otros documentos se harán en sus propias fuentes, sin duplicarlas. Los cambios de documentación viva durante la implementación siguen AGENTS §6.1; el BACKLOG conserva los pendientes operativos y las instrucciones CLI se redactarán por separado.
