# Propuestas de cambio en fuentes protegidas — VIDA 360

Claude CLI no edita `CLAUDE.md` ni nada bajo `docs/`. Cuando cree que uno de esos ficheros está desactualizado, es contradictorio o necesita un cambio, escribe aquí una propuesta. El desarrollador la revisa, la discute con Claude Web y, si procede, edita él el documento. Hasta entonces, el código sigue la versión vigente del documento.

Formato de identificador: `PD-AAAA-MM-DD-NN` (hora de Madrid; `NN` correlativo del día). Reglas: `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md` y `CLAUDE.md` §1.2.

Estados: `pendiente` · `aceptada` · `aceptada con cambios` · `rechazada`. El estado lo cambia el desarrollador, no Claude CLI. Una propuesta resuelta (aplicada o rechazada) se borra de este fichero: su rastro queda en git, en el commit que la aplicó. Aquí solo quedan las pendientes.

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
