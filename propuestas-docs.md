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

## PD-2026-12-28-01

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Cierre de capas y mundos — seeders históricos retirados.
- **Fichero y sección:** `docs/seeders.md` («`DatabaseSeeder` (desarrollo)», `AgendaSeeder`, Módulo Documentos, `DocumentosSeeder`, `IntervencionSeeder`); `docs/puesta-en-produccion.md` §7, tabla de datos; `docs/modulo-intervencion.md`, TF-INT-G02.
- **Texto actual (literal):** «Los seeders municipales, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder` y `PrestacionesSeeder` son piezas históricas conservadas para fixtures de tests o revisión de su migración a las capas correspondientes.»; en la puesta en producción, las filas «Estructura de UO, centros, red, horario y tipos de slot de ejemplo» y «Plantilla, parámetros, fichas y valoración de ejemplo»; en Intervención, «Acción: ejecutar `IntervencionSeeder`».
- **Texto propuesto:**
  - `seeders.md`: quitar `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder` e `IntervencionSeeder` de esa frase, borrar sus apartados y añadir: «Los ejemplos de agenda, plantilla y parámetros de informe y valoración ASP están en `vida/tests/Fixtures/Ejemplo*.php`, solo para tests. `FichasGeneralesSeeder` contiene las tres fichas generales y solo crea las que faltan.»
  - `puesta-en-produccion.md`: en la primera fila, dejar `UoSeeder` y `CentroSeeder` y quitar «horario y tipos de slot»; borrar la segunda. En «Plantillas de informe, fichas y tipos de valoración, parámetros de informe», quitar «y tipos de valoración»: no hay pantalla para ellos (DS-2026-12-28-01).
  - `modulo-intervencion.md`, TF-INT-G02: «La valoración de ejemplo usa las fichas generales. Acción: `FichasGeneralesSeeder` y `EjemploValoracionAsp`. Resultado: 3 fichas de valoración, sin cambiar las existentes, enlazadas en orden, con la primera obligatoria.»
- **Motivo:** reflejar lo implementado.
- **Estado:** pendiente

---

## PD-2026-12-28-02

- **Fecha y hora:** 2026-12-28 (Europe/Madrid)
- **Tarea:** Cierre de capas y mundos — ejemplos de configuración.
- **Fichero y sección:** `docs/manual-administracion/README.md` (apartado nuevo, «Ejemplos de configuración inicial»); plan de implantación de Madrid.
- **Texto actual (literal):** no existe.
- **Texto propuesto:**
  - Manual: «Estos valores son ejemplos: sustitúyalos por los que apruebe su organización.
    - **Horario de centro:** lunes a viernes, apertura y atención de 9:00 a 19:00.
    - **Tipos de slot:** Entrevista TSR (45 min, 20 % para urgencias, cualquier origen); Primera atención SIA (30 min, 30 %, cualquier origen); Reunión de coordinación (60 min, 0 %, solo interno, requiere espacio). Elija en el tipo de centro cuál se usa para las citas.
    - **Plantilla de informe social:** una sección automática con los datos básicos del ciudadano y otra de texto libre obligatoria, «Valoración». Créela inactiva y actívela cuando el texto esté aprobado.
    - **Parámetros de informe:** `ciudad`, `nombre_sistema`, `web_municipal` y `telefono_atencion`, para usarlos como variables en las plantillas.»
  - Plan de implantación: «Confirmar con el Ayuntamiento si se usan los parámetros de informe `ciudad` (Madrid), `nombre_sistema` (Servicios Sociales Municipales), `web_municipal` (www.madrid.es) y `telefono_atencion` (010), y con qué valor. Se introducen en el backoffice, «Parámetros de informe»; el paquete no los incluye.»
- **Motivo:** conservar la información útil de los seeders retirados donde la usará quien configure una instalación.
- **Estado:** pendiente

---
