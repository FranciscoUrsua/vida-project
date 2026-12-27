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

## PD-2026-12-26-01

- **Fecha y hora:** 2026-12-26 19:00 (Europe/Madrid)
- **Tarea:** LHF-02, corrección del catálogo de objetivos específicos sin objetivos generales.
- **Fichero y sección:** `docs/manual-usuario/intervencion.md`, sección `#abrir-plan`.
- **Texto actual (literal):** «5. Defina los objetivos, actuaciones, compromisos y participantes que correspondan al tipo de plan. Revise el plan con la persona según el proceso del servicio.»
- **Texto propuesto:** ampliar el paso 5 para indicar que los objetivos generales del catálogo y los específicos derivados de las fichas del diagnóstico son independientes; pueden aparecer unos u otros, y un catálogo con solo específicos sigue ofreciendo esos objetivos. Conservar la acción de redactar un objetivo libre. Validar nombres y secuencia en la pantalla vigente antes de incorporar la redacción.
- **Motivo:** la corrección hace visible una opción del catálogo que el manual no describe todavía. El manual está marcado como borrador pendiente de validación en pantalla.
- **Estado:** pendiente

## PD-2026-12-26-02

- **Fecha y hora:** 2026-12-26 20:35 (Europe/Madrid)
- **Tarea:** LHF-03, recursos prescritos en la página del plan.
- **Fichero y sección:** `docs/manual-usuario/intervencion.md`, sección «Abrir un plan de intervención».
- **Texto actual (literal):** «5. Defina los objetivos, actuaciones, compromisos y participantes que correspondan al tipo de plan. Revise el plan con la persona según el proceso del servicio.»
- **Texto propuesto:** añadir tras el paso 5: «El bloque "Recursos prescritos desde este plan" muestra, en lectura, los recursos que se prescribieron desde el plan y su estado, también los finalizados o cancelados. Para prescribir o cancelar un recurso, use la Historia Social.»
- **Motivo:** el plan muestra un bloque nuevo que el manual no describe.
- **Estado:** pendiente

## PD-2026-12-26-03

- **Fecha y hora:** 2026-12-26 20:52 (Europe/Madrid)
- **Tarea:** LHF-10, retención del control de mundos.
- **Fichero y sección:** `docs/mundos.md`, apartado de solicitudes, resultados y registro de control (y, si procede, `docs/manual-administracion/` donde se describa Sistema › Mundos).
- **Texto actual (literal):** no describe la retención del registro de control.
- **Texto propuesto:** «Las solicitudes completadas o fallidas se conservan 30 días y los resultados completados o fallidos, 90, contados desde su fecha de fin (DS-2026-12-25-01). Un resultado antiguo sin fecha de fin cuenta desde su `fecha` (DS-2026-12-26-03). La purga se ejecuta sola los martes a las 4:00, fuera de producción; a mano, `php artisan vida:mundos:purgar-control` previsualiza y `--aplicar` borra. Conserva lo pendiente, en curso o interrumpido, las restauraciones en preparación, en curso, recuperadas, rechazadas o pendientes de recuperación, los estados desconocidos, los registros ilegibles y las solicitudes sin fecha de fin. No toca instantáneas ni puntos de recuperación, y se niega en producción y con una operación en curso o pendiente de verificar.»
- **Motivo:** el comando nuevo y la política aprobada no constan en la especificación de mundos.
- **Estado:** pendiente

## PD-2026-12-26-04

- **Fecha y hora:** 2026-12-26 21:05 (Europe/Madrid)
- **Tarea:** LHF-11, PHPStan global y límites del VPS.
- **Fichero y sección:** `AGENTS.md` §5 «Pint y PHPStan», tercera viñeta.
- **Texto actual (literal):** «Analizar por módulo en local. Tras eliminar código con entradas en el baseline, ejecutar el análisis completo y retirar las entradas sobrantes.»
- **Texto propuesto:** «Analizar en local por módulo o por rutas (`vendor/bin/phpstan analyse --memory-limit=750M --no-progress <rutas>`). No ejecutar el análisis completo en el VPS de staging (1 CPU, 2 GB de RAM: llena el swap). El análisis completo y el trinquete del baseline (`reportUnmatchedIgnoredErrors`) los hace el CI «Calidad de código» (`composer analyse-ci`). Tras eliminar o mover código con entradas en el baseline: retirar en local las entradas de los ficheros tocados que se sepa que sobran; publicar en una rama con pull request a `master`, que lanza «Calidad de código» sin desplegar; retirar las entradas que señale como "was not matched in reported errors" y fusionar. Si no se usa la rama, corregirlas en el commit siguiente al push. Una tarea no se cierra con «Calidad de código» en rojo. Solo se analiza todo en local en una máquina aislada con memoria suficiente.»
- **Motivo:** la regla vigente exige un análisis completo que en esta máquina deja sin memoria a staging (BACKLOG, 2026-12-01), y el análisis por rutas no informa de las entradas sobrantes. El CI ya hace el análisis completo, también en los pull requests a `master` (`quality.yml`), sin desplegar.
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
- **Revisión 20 dic:** se conserva abierta: el fichero de guion de pruebas de staging citado no está en master. El recorrido sigue registrado en BACKLOG §2.2. No se ha ejecutado ni se ha creado un segundo guion sin decidir su ubicación.
- **Estado:** pendiente


## PD-2026-12-22-01

- **Fecha y hora:** 2026-12-22 23:30 (Europe/Madrid)
- **Tarea:** separación de capas y mundos, fase 1 (RN-MDO-01, 10).
- **Fichero y sección:** `docs/seeders.md`, «Dos puntos de entrada», apartados de seeders de ejemplo, «Seeders de prueba» y «Ejecución».
- **Texto actual (literal):** «Mezcla datos generales con datos de ejemplo y aún invoca algunos seeders de Madrid redundantes respecto al paquete.»; «En una instalación de desarrollo nueva se ejecutan migraciones, `DatosInicialesSeeder`, se carga el paquete de Madrid y solo después `DatabaseSeeder`.»; «`demo:reset` rechaza ese mundo y puede truncar ciudadanos y centros de otros mundos; no utilizarlo en la base compartida.»; «# Solo desarrollo aislado, después de datos iniciales y paquete de Madrid; nunca sobre staging».
- **Texto propuesto:** sustituir la descripción de `DatabaseSeeder` y su lista de invocaciones por «`DatabaseSeeder` es la entrada ordinaria en desarrollo aislado. Delega exclusivamente en `DatosInicialesSeeder`, fuente única de datos generales, con los eventos de los modelos habilitados. Conserva la negativa en producción. La instalación no requiere paquete municipal ni crea datos ficticios. El paquete se carga explícitamente después de los datos generales cuando proceda». Sustituir las referencias a seeders municipales, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder` y `PrestacionesSeeder` como parte de `DatabaseSeeder` por «Piezas históricas conservadas para fixtures de tests o revisión de su migración a las capas correspondientes. No forman parte del seeding ordinario». En «Seeders de prueba» sustituir la frase relativa a reset por «`demo:reset` está temporalmente deshabilitado. Los cinco mundos históricos se podrán cargar tras su migración a carga incremental. La sustitución global desde una instantánea limpia está pendiente de la fase 4. La carga aditiva existente sigue disponible». En «Ejecución», sustituir el comentario anterior a `php artisan db:seed` por «Solo desarrollo aislado: carga general, sin requerir paquete ni mundo; nunca sobre staging».
- **Motivo:** separación aprobada en `mundos.md` y DS-2026-12-14-16. Documentar la fase 1 efectivamente implementada sin anticipar el motor unificado.
- **Estado:** pendiente

## PD-2026-12-22-02

- **Fecha y hora:** 2026-12-22 23:30 (Europe/Madrid)
- **Tarea:** separación de capas y mundos, fase 1.
- **Fichero y sección:** `docs/puesta-en-produccion.md` §§7 y 7.1.
- **Texto actual (literal):** «`DatabaseSeeder` mezcla datos generales y de ejemplo; no crea usuarios.»; «| Mundos demo | c | `demo:load`, `demo:reset`, página de Filament | nunca: se niegan con `APP_ENV=production` | — |».
- **Texto propuesto:** «`DatabaseSeeder` delega en los datos generales y conserva la restricción de uso fuera de producción. En producción se utiliza explícitamente `DatosInicialesSeeder`. Los datos ficticios requieren una preparación aparte.»; en la fila de mundos demo, sustituir la columna de mecanismos por «`demo:load`, página de Filament (carga aditiva). `demo:reset` temporalmente deshabilitado». Añadir una nota a las filas de ejemplos de UO/centros/agenda, documentos e intervención: «Seeders históricos conservados para revisión y fixtures, fuera del flujo ordinario de datos generales».
- **Motivo:** coherencia del procedimiento de instalación y restricciones con la fase 1; la configuración de producción y la preparación de un centro conservan su procedimiento.
- **Estado:** pendiente

## PD-2026-12-22-03

- **Fecha y hora:** 2026-12-22 23:30 (Europe/Madrid)
- **Tarea:** separación de capas y mundos, fase 1.
- **Fichero y sección:** `docs/manual-administracion/README.md`, antes de «Esquema de capítulos por desarrollar».
- **Texto actual (literal):** no existe una nota sobre la disponibilidad de los mundos históricos.
- **Texto propuesto:** «### Entornos de prueba y demostración (transición)

En un entorno no productivo autorizado, la página Sistema › Entornos Demo permite consultar los mundos YAML y cargar los que admiten la carga aditiva. El reset antiguo está deshabilitado y los mundos históricos muestran un aviso de indisponibilidad hasta completar su migración. La sustitución desde un punto limpio se documentará cuando esté implementada y verificada. Consulte el [README del proyecto](../../README.md#6-datos-de-demo-opcional) para la preparación de un entorno aislado.»
- **Motivo:** reflejar las acciones disponibles para la administración, sin ofrecer el reset antiguo ni dar por implementadas las fases siguientes. El manual de usuario y la ayuda contextual de la operación profesional no requieren cambios.
- **Estado:** pendiente


## PD-2026-12-23-01

- **Fecha y hora:** 2026-12-23 00:34 (Europe/Madrid)
- **Tarea:** fase 2 de mundos; DS-2026-12-23-04.
- **Fichero y sección:** `docs/mundos.md` §§4.1 y 10; `docs/seeders.md` «Seeders de prueba»; manual de administración funcional (en relación con las PD-2026-12-22-01 y 03).
- **Texto actual (literal):** «En la 1.0 deben funcionar los mundos existentes que declaran un paquete municipal.» y «El diseño objetivo reutiliza los mundos YAML aditivos y su registro de procedencia, incorpora los casos especializados de CIAM y demás seeders de prueba que correspondan y sustituye el reset que hoy puede borrar configuración municipal.»
- **Texto propuesto:** «En la 1.0 deben funcionar los mundos vigentes basados en la configuración general y el paquete municipal. Por DS-2026-12-23-04 se retiran los cinco mundos de formato reset y las trayectorias obsoletas; se conserva `demo_ciam` y se incorpora `prueba_atencion`, un ejemplo pequeño de atención informativa. Los fixtures automatizados útiles se adaptan al modelo vigente. Cargar y completar usa el motor incremental común; la identidad y etiqueta se conservan junto a su fecha de referencia. El reemplazo desde punto limpio se documentará tras verificar la fase correspondiente.» En PD-2026-12-22-01 y 03, sustituir la promesa de migrar los cinco mundos por esta retirada aprobada.
- **Motivo:** el responsable ha decidido retirar datos de prueba históricos de baja calidad; conservar el carácter normativo de la especificación y documentar el alcance aprobado actual. Las instrucciones históricas permanecen en su versión de origen.
- **Estado:** pendiente

## PD-2026-12-23-02

- **Fecha y hora:** 2026-12-23 18:07 (Europe/Madrid)
- **Tarea:** fase 3, DS-2026-12-23-03, 05 y 06.
- **Fichero y sección:** `docs/mundos.md` §4 (requisitos), `docs/seeders.md` (mundos y seeders de prueba), `docs/puesta-en-produccion.md` y manual de administración funcional (preparación de entorno de demo).
- **Texto actual (literal):** «En la 1.0 deben funcionar los mundos existentes que declaran un paquete municipal.» La preparación administrativa de agenda y encuestas y la extensión `ciam_guion` no figuran todavía en las fuentes.
- **Texto propuesto:** «Para cargar `demo_ciam`, instalar las capas general y municipal de Madrid. El administrador prepara los horarios vigentes de CIAM Puente de Vallecas y CSS Entrevías, habilita una rejilla de citas compatible con el tipo genérico `cita` y activa las encuestas de satisfacción del tipo CIAM. El paquete `requisitos` incluye autorización de actividades para menores de 18 y consentimiento bloqueante del PIA infantil. `demo:load --world=demo_ciam [--dry-run]` ejecuta la población, escenas, agenda y custodia mediante la extensión registrada `ciam_guion`. Los hechos históricos del guion conservan las fechas explícitas de 2026; sus sesiones futuras y citas se calculan desde la fecha de referencia conservada del mundo. Después de preparar el mundo, verificar con `demo:ciam:comprobar`. Los seeders de agenda y encuestas de prueba anteriores se retiran; los de consentimientos y herramientas jurídicas que permanecen son fixtures automatizados.»

## PD-2026-12-23-03

- **Fecha y hora:** 2026-12-24 13:34 (Europe/Madrid)
- **Tarea:** fases 4 y 5 de mundos, DS-2026-12-23-01 y 07.
- **Fichero y sección:** `docs/mundos.md` §§5, 6, 8 y 10; `docs/instrucciones-cli/2026-12-unificacion-mundos.md` fases 4–5; manual de administración funcional; manual de usuario, si describe la nueva página.
- **Texto actual (literal):** las fuentes describen instantáneas y reemplazo como tareas futuras, y no especifican el destino desechable opt-in, el registro de solicitudes fuera de las carpetas restauradas, la revalidación de autorización ni la barrera común para solicitudes web y trabajos.
- **Texto propuesto:** documentar `vida:mundos:destino`, la huella y habilitación explícita del destino PostgreSQL desechable, los comandos de creación/restauración/reemplazo y sus confirmaciones, la conservación de registros fuera de las carpetas restauradas, el procesamiento por el planificador y la revalidación del permiso al solicitar y ejecutar. Explicar en el manual de administración que restaurar o reemplazar afecta toda la base y los ficheros respaldados, exige excluir escritores externos y se rechaza si VIDA no puede drenar las peticiones y trabajos activos. Actualizar el manual de usuario solo para el acceso y acciones visibles de la página Sistema › Mundos de prueba, demo y formación, sin presentar la restauración como operación profesional ordinaria.
- **Motivo:** reflejar las decisiones de preparación administrativa y el recorrido verificado del guion sin mezclar capas. No se modifican las instrucciones históricas; el manual de usuario profesional no cambia.
- **Estado:** pendiente

## PD-2026-12-27-01

- **Fecha y hora:** 2026-12-27 19:35 (Europe/Madrid)
- **Tarea:** DS-2026-12-14-07 y 08, DS-2026-12-17-01.
- **Fichero y sección:** `docs/modulo-ciudadania.md`, consulta de convivientes en el padrón (línea 410) y protección especial.
- **Texto actual (literal):** «se conserva esa conducta hasta resolver DS-2026-12-14-07. El umbral de matching de convivientes sin documento sigue pendiente (DS-2026-12-14-08).»
- **Texto propuesto:** «esa conducta es la aprobada (DS-2026-12-14-07). El umbral de matching de convivientes sin documento es `matching.umbral_conviviente_padron`, 0.85 por defecto (DS-2026-12-14-08).» En la protección especial: «Para marcar hay que estar adscrito a un centro activo. Una marca sin centro, de una persona sin centro de historia, la retira la supervisión adscrita al último centro activo de quien marcó. Un plan antiguo sin centro cuenta como del centro de su historia (DS-2026-12-17-01).»
- **Motivo:** cita como pendientes dos decisiones respondidas y no recoge los casos límite de la protección.
- **Estado:** pendiente

## PD-2026-12-27-02

- **Fecha y hora:** 2026-12-27 19:35 (Europe/Madrid)
- **Tarea:** DS-2026-12-26-04 y 05.
- **Fichero y sección:** `docs/modulo-agenda.md`, relaciones de `HorarioCentro` (línea 111), estados del slot (302 a 312) y citas (333); `docs/modulo-tipo-centro.md` (171).
- **Texto actual (literal):** «| `tiposSlot()` | `BelongsToMany<TipoSlot>` | Heredada (pivote `horario_centro_tipo_slot`)…», la lista de estados sin `sustituido_ajuste` y «la columna `horarios_centro.modo_agenda` ya no se lee (su retirada, en el BACKLOG)».
- **Texto propuesto:** quitar la fila de `tiposSlot()`; añadir el estado «`sustituido_ajuste`: hueco con una cita anulada cuyo tiempo ocupa ahora un ajuste del cuadrante; conserva la cita, no se ofrece ni cuenta como ocupado»; en citas, «si la cita impedía un ajuste del cuadrante en un día posterior a hoy, al cancelarla o reprogramarla el ajuste se aplica»; en tipo de centro, «la columna `horarios_centro.modo_agenda` se retiró el 27 dic 2026».
- **Motivo:** la tabla y la columna ya no existen y hay un estado de hueco nuevo.
- **Estado:** pendiente

## PD-2026-12-27-03

- **Fecha y hora:** 2026-12-27 19:35 (Europe/Madrid)
- **Tarea:** DS-2026-12-15-01.
- **Fichero y sección:** `docs/modulo-prestaciones.md`, catálogo `prestacion.objetivo_general` (línea 140) y prueba de `CatalogosSistemaSeeder` (394 a 397).
- **Texto actual (literal):** «Requisito: § 8 — `CatalogosSistemaSeeder` carga el grupo `prestacion.objetivo_general`.»
- **Texto propuesto:** «Requisito: § 8 — el paquete municipal carga el grupo `prestacion.objetivo_general` (`prestaciones/objetivos_generales.csv`); en Madrid, con las etiquetas de la Guía. El seeder general no lo crea.»
- **Motivo:** los objetivos generales son de cada municipio.
- **Estado:** pendiente

## PD-2026-12-27-04

- **Fecha y hora:** 2026-12-27 19:35 (Europe/Madrid)
- **Tarea:** DS-2026-12-15-02.
- **Fichero y sección:** `docs/modulo-intervencion.md`, tipos de plan, y manuales de usuario y de administración donde se citen «Compromisos del Ayuntamiento» o «PISO firmado».
- **Texto actual (literal):** no describe el campo `sigla` ni el origen de las etiquetas.
- **Texto propuesto:** «Cada tipo de plan puede tener una sigla o nombre corto (`sigla`, opcional). Las pantallas y documentos dicen «{sigla} firmado» o, sin sigla, «{nombre} firmado». «Compromisos de…» usa el nombre de la organización.»
- **Motivo:** campo y etiquetas nuevos, visibles para profesionales y administración.
- **Estado:** pendiente

## PD-2026-12-27-05

- **Fecha y hora:** 2026-12-27 19:35 (Europe/Madrid)
- **Tarea:** DS-2026-12-26-06.
- **Fichero y sección:** `docs/modulo-asignacion.md` §3.1, `docs/mundos.md` (mundo CIAM) y `docs/puesta-en-produccion.md` §7.2 (carga del paquete).
- **Texto actual (literal):** no describe los ámbitos que trae el paquete municipal ni la asignación por domicilio en los mundos.
- **Texto propuesto:** «El paquete puede traer los ámbitos de sus CSS por barrios (`centros/ambitos.yaml`, módulo `ambitos`). El cargador solo crea: respeta el ámbito definido a mano y no asigna ni reasigna a nadie. Los de Madrid siguen un criterio provisional por barrios, no una fuente oficial de zonas de influencia; antes de producción hay que sustituirlos por los reales, por secciones censales. Los mundos geocodifican los domicilios y asignan centro al crear a cada persona; sin cobertura, queda en la bandeja de pendientes.»
- **Motivo:** módulo nuevo del paquete y un criterio que no debe llegar a producción como definitivo.
- **Estado:** pendiente

## PD-2026-12-27-06

- **Fecha y hora:** 2026-12-27 19:35 (Europe/Madrid)
- **Tarea:** DS-2026-12-26-02 y DS-2026-12-14-11.
- **Fichero y sección:** `docs/manual-usuario/`, búsqueda de personas, y `docs/seeders.md`, `DatosInicialesSeeder`.
- **Texto actual (literal):** no describe el aviso de la búsqueda ni las fichas generales.
- **Texto propuesto:** en el manual: «Si lo escrito parece un DNI o un NIE y la letra no corresponde, VIDA avisa y busca igualmente.» En seeders: «`DatosInicialesSeeder` crea, si faltan, las fichas «Situación de vivienda», «Situación económica» y «Valoración social libre», que enlazan las áreas del encargo.»
- **Motivo:** conducta visible y datos generales nuevos.
- **Estado:** pendiente
