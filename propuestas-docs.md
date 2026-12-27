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

## PD-2026-12-27-07

- **Fecha y hora:** 2026-12-27 23:55 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, A (política de contraseñas).
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md` §2.10, primer párrafo.
- **Texto actual (literal):** «**Política (B2; decisión del 26–27 dic 2026, pendiente de implementación).**»
- **Texto propuesto:** «**Política (B2; decisión del 26–27 dic 2026, implementada el 27 dic 2026).**» y, al final del párrafo: «Se configura en Filament → Sistema → Configuración → «Política de contraseñas» (longitud mínima de 12 a 64 y requisitos de letras, números, mayúsculas y minúsculas, y símbolos). Se guarda en la clave `politica_contrasenas` de `organizacion_configuracion`; si no existe, rigen los valores iniciales. Único origen: `App\Services\Auth\PoliticaContrasenas`. El cambio queda en la auditoría (`cambio_politica_contrasenas`).»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-27-08

- **Fecha y hora:** 2026-12-27 23:55 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, A (política de contraseñas).
- **Fichero y sección:** `docs/manual-administracion/README.md` (apartado nuevo); `docs/manual-usuario/introduccion.md`, paso 3 del acceso; `docs/puesta-en-produccion.md`, lista de comprobación.
- **Texto actual (literal):** en la introducción, «Si es su primer acceso y se le pide cambiar la contraseña, hágalo antes de continuar.»; en la puesta en producción, «Política de contraseñas confirmada con el Ayuntamiento (B2).»
- **Texto propuesto:**
  - Manual de administración, «Política de contraseñas»: «La administración del sistema la configura en Sistema → Configuración → «Política de contraseñas». Puede fijar la longitud mínima (nunca menos de 12 caracteres) y exigir letras, números, mayúsculas y minúsculas, y símbolos. Se aplica a las contraseñas que se establezcan desde ese momento, también a las que asigna la administración de usuarios; nadie tiene que cambiar la que ya usa.»
  - Introducción, añadir: «La pantalla indica los requisitos que ha fijado su organización.»
  - Puesta en producción: «Política de contraseñas confirmada con el Ayuntamiento y configurada en Sistema → Configuración → «Política de contraseñas» (inicial: 12 caracteres, con letras y números).»
- **Motivo:** función nueva de administración, con efecto visible al cambiar la contraseña.
- **Estado:** pendiente

---
