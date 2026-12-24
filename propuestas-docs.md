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
