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
