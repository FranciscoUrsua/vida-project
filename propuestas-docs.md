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

## PD-2026-12-14-04

- **Fecha y hora:** 2026-12-14 22:27 (Europe/Madrid)
- **Tarea:** separación del municipio de Madrid, tarea 1.5.
- **Fichero y sección:** `docs/referencia/prestaciones-guia-2026.json` (el fichero entero, 524.270 bytes, sha256 `7468bafa9b7d7ff01a0acdb23e27b6dbed9ad15566ecf8697693bf1a98d9347d`).
- **Texto actual:** la Guía de Prestaciones 2026 de Madrid, que `PrestacionesSeeder` leía en tiempo de ejecución con la ruta `../docs/referencia/prestaciones-guia-2026.json`.
- **Texto propuesto:** decidir entre (a) borrarlo de `docs/referencia/`, porque la fuente del seeder es ya la copia idéntica `vida/database/municipios/madrid/prestaciones/guia-2026.json` (y desde la tarea 2.1, su conversión a CSV); o (b) mantenerlo como referencia, con una línea en `docs/referencia/` (o donde se listen las referencias) que diga que la fuente de la carga es la copia del paquete y que los cambios se hacen allí.
- **Motivo:** la tarea 1.5 copia el fichero, sin cambiar un byte, al paquete de Madrid y hace que el seeder lea la copia. Quedan dos ejemplares que pueden divergir. La instrucción pide no tocar el original y abrir esta PD.
- **Revisión 20 dic:** master conserva `docs/referencia/prestaciones-guia-2026.json`, pero ya no existe la copia `guia-2026.json` en el paquete. La carga consume `prestaciones/categorias.csv` y `prestaciones/prestaciones.csv` mediante `GuiaPrestaciones`. Ya no hay dos JSON idénticos en el árbol; queda decidir si conservar esta fuente de referencia original o retirarla al reorganizar la documentación. No se borra ahora.
- **Estado:** pendiente

