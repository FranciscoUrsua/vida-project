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

## PD-2026-12-27-09

- **Fecha y hora:** 2026-12-28 00:25 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, B (aprobación independiente de roles).
- **Fichero y sección:** `docs/modulo-usuarios-permisos.md` §§1.4, 2.8, 4.2, 4.3, índice de implementación y tabla de tests.
- **Texto actual (literal):** §1.4: «(§2.8; DS-2026-12-27-02, pendiente de implementación)»; §4.3: «La representación de las solicitudes, revisiones y resoluciones por ámbito, así como las ampliaciones de adscripción pendientes, se concretará en el modelo técnico del encargo de cierre de la 1.0; el esquema histórico de §4.2 no autoriza activaciones parciales.»; índice: «solicitudes que puede resolver un supervisor: scope `UsuarioRol::resolublesPor()`»; tabla: «Pendiente de adaptar a §2.8» (TF-USU-33 y 34).
- **Texto propuesto:**
  - §1.4: «(§2.8; DS-2026-12-27-02). Alargar la fecha de fin de una adscripción o cambiarle la UO también es ampliar: se rechaza y se añade una adscripción nueva.»
  - §2.8, al final: «Una solicitud pendiente se reformula si se deniega, si cambian las adscripciones del destinatario o si es anterior a este circuito. Una aprobación parcial solo cuenta mientras quien la dio siga siendo competente. En una ampliación de adscripción se aprueba solo la UO nueva.»
  - §§4.2 y 4.3: «`ampliaciones_adscripcion` guarda las adscripciones pendientes; al aprobarse crean la fila de `usuario_uo`. `aprobacion_revisiones` (número, autor, UO de origen, ámbito y motivo) y `aprobacion_resoluciones` (una por UO, con su base: `conjunto`, `centro` o `respaldo`) son inmutables y sirven a los roles y a las ampliaciones. Denegar no cambia el estado de `usuario_rol`, que sigue en `pendiente_aprobacion`; `denegado` solo queda en registros antiguos.»
  - Índice: «quién resuelve cada solicitud: `RequisitosAprobacion` y `SolicitudAprobablePolicy`; listados: `SolicitudesAprobacion::resolublesPor()`»
  - Tabla de tests: ✅ en TF-USU-33 y 34, y añadir TF-APR-01 a 11, 20 a 26 y 30 a 34.
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-27-10

- **Fecha y hora:** 2026-12-28 00:25 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, B (aprobación independiente de roles).
- **Fichero y sección:** `docs/manual-usuario/supervision.md`, «Resolver aprobaciones»; `docs/manual-administracion/README.md` (apartado nuevo).
- **Texto actual (literal):** «Revise su motivo y ámbito, y apruebe o rechace conforme al procedimiento autorizado.»
- **Texto propuesto:**
  - Supervisión, añadir: «Las solicitudes de rol y de adscripción a otro centro las resuelve quien tiene los roles de supervisión y de administración de usuarios en una unidad superior. Si la persona trabaja en varios centros sin unidad superior común, aprueba cada centro y el rol no se activa hasta que lo hacen todos. No puede resolver lo que ha asignado usted ni lo que le afecta. Rechazar exige un motivo.»
  - Manual de administración, «Roles que necesitan aprobación»: «Al asignar uno, la persona conserva lo que tenía hasta que se apruebe. Si usted está en varias unidades, elija desde cuál lo asigna. Añadir otro centro a quien ya tiene uno de estos roles también queda pendiente. Si se rechaza, use «Reformular o retirar» en la ficha del usuario: explique el motivo y se pedirán de nuevo todas las aprobaciones.»
- **Motivo:** cambia quién aprueba y qué ocurre al rechazar.
- **Estado:** pendiente

---

## PD-2026-12-27-11

- **Fecha y hora:** 2026-12-28 01:15 (Europe/Madrid)
- **Tarea:** Bloqueantes 1.0, C (art. 156 y protección especial).
- **Fichero y sección:** `docs/modulo-consentimientos.md`, «Última revisión» y §6.2, punto 4; `docs/modulo-ciudadania.md` §6.3, «Propuesta tras revisar un consentimiento por la vía del art. 156»; `docs/manual-usuario/documentos.md`, «Gestionar consentimientos».
- **Texto actual (literal):** «pendiente de implementación» en los tres primeros; el manual no lo menciona.
- **Texto propuesto:**
  - Consentimientos y Ciudadanía: «implementada el 28 dic 2026» en lugar de «pendiente de implementación». En §6.2, añadir: «La mujer involucrada es quien firmó por esta vía y consta como mujer en su ficha (`Modules\Consentimientos\Services\PropuestaProteccion`).»
  - Manual: «Al revisar un consentimiento firmado por la vía del art. 156, VIDA360 puede proponerle valorar la protección especial del menor y de su madre. Marque a cada persona por separado, con su motivo, o continúe sin marcar: el consentimiento ya está revisado.»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---
