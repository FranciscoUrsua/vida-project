# Instrucciones CLI — Cabecera de la persona

**Origen:** propuesta del Delegado Digital del 30 nov 2026. Hoy, al seleccionar a una persona se abre la ficha de datos o la Historia Social; las dos son pantallas complejas. Se crea una **cabecera**: una pantalla común, sencilla, que se muestra por defecto al seleccionar a una persona y desde la que se va a la ficha, a la Historia Social, a los planes o a dar cita.
**Objetivo:** resolver de un vistazo una consulta telefónica rápida, comprobar un dato básico o verificar que es la persona con la que se quiere trabajar. **Mejor simple:** se añadirá información si hace falta; no se trata de rehacer una cuarta pantalla compleja.
**Estado:** decisiones C1–C8 confirmadas por el Delegado Digital el 30 nov 2026. Listo para ejecutar.
**Requisito previo:** `master` en `0daf28c` o posterior. Si el encargo `2026-11-usabilidad-historia-social.md` no está cerrado, termínalo antes (comparte `CiudadanoPage` y el uso de `nombreVisible()`).
**Tests:** TF-CAB-01 a TF-CAB-22 (al final).

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se toca. Sin funcionalidad nueva fuera de lo que se lista.

**Antes de empezar:** `CLAUDE.md` (§3, colectivos protegidos), `SESSION.md`, `docs/modulo-ciudadania.md`, `docs/modulo-usuarios-permisos.md`, `docs/modulo-auditoria.md`, `docs/modulo-asignacion.md`, `docs/instrucciones-cli/2026-11-correcciones-staging-ronda1.md` (R2 y R4, RN-17 y RN-18), `docs/roles-consulta-basica-tramitacion.md`, `docs/design-system/SKILL.md`.

**Código de referencia:**
- Buscador: `Modules/Intervencion/app/Http/Livewire/BuscarCiudadanoPage.php` (`accionDe()`) y su vista.
- Ficha: `Modules/Ciudadania/app/Http/Livewire/FichaCiudadanoPage.php` (ruta `ciudadania.ciudadano.ficha`; autoriza y audita con `AccesoExpediente`).
- Historia Social: `Modules/Intervencion/app/Http/Livewire/CiudadanoPage.php` (ruta `intervencion.ciudadano.show`; `representante()` para el representante legal).
- Persona: `app/Models/Ciudadano.php` (`documentoVigente()`, `tieneResidenciaVerificada()`, `fecha_nacimiento`, `sexo`, `es_vvg`).
- Centros: `Modules/Centro/app/Models/AsignacionCentro.php` (centro asignado por tipo) e `InscripcionCentro.php` (inscripción como socio).
- Profesional de referencia: `AsignacionProfesional`; `Profesional::categoria_profesional`; `User::nombreVisible()`.
- Planes: `PlanDeIntervencion::vigentes()`.
- Dar cita: ruta `agenda.citas.nueva?ciudadano={id}` (`CitaDirectaPage`); atajo existente `ciudadania/ciudadano/{ciudadano}/nueva-cita`.

---

## Decisiones (confirmadas el 30 nov 2026)

| Id | Decisión |
|---|---|
| **C1** | **Pantalla común para todos los roles** con acceso a personas (intervención, consulta básica, tramitación, supervisión). Muestra lo mismo a todos, salvo los botones, que dependen de los permisos (C6). **No muestra nada reservado** de la Historia Social ni de los planes: ni apuntes, ni valoraciones, ni objetivos, ni motivos de cita, ni prestaciones |
| **C2** | **Contenido** (persona adulta): nombre y apellidos; fecha de nacimiento y edad; documento de identidad (tipo y número) con «Verificado» / «Sin verificar»; dirección postal con «Verificada» / «Sin verificar» (`tieneResidenciaVerificada()`); teléfono; correo; representante legal, si lo tiene (una línea: nombre y relación); colectivos (C3); centro asignado (uno por tipo de centro, `AsignacionCentro` vigente) y centros en los que está inscrita (`InscripcionCentro` activa), en dos líneas distintas; profesional de referencia (nombre y categoría profesional); estado de la Historia Social («Abierta», «Cerrada» o «Sin Historia Social»); planes vigentes (**solo el tipo de plan**); próxima cita, si la hay (fecha, hora, centro, profesional con nombre y categoría). **No se muestran** relaciones (salvo el representante) ni unidad de convivencia |
| **C3** | **Colectivos calculados**, sin catálogo: «Mujer» (por `sexo`), «Menor» (menos de 18 años) y «Mayor de 65» (65 años o más), a partir de los datos de la persona. **Nunca** se muestra violencia de género como colectivo ni se deduce nada de `es_vvg` en esta pantalla. La gestión completa de colectivos queda para más adelante (BACKLOG) |
| **C4** | **Centros, citas y planes del CIAM se muestran con normalidad.** El CIAM no solo atiende violencia de género (también empoderamiento, formación, talleres), así que estar en el CIAM, tener allí profesional de referencia o una cita no revela nada. No se ocultan por tipo de centro |
| **C5** | **Menores** (menos de 18 años a la fecha de hoy): el nombre se muestra **solo con iniciales** («J. P. G.»); **no se muestran** fecha de nacimiento, edad, documento, dirección, teléfono ni correo del menor. Se muestra el colectivo «Menor». En su lugar, un bloque **«Padre, madre o tutor»** con los datos del representante legal: nombre y apellidos, relación, documento con verificación, dirección con verificación, teléfono y correo. Si tiene más de un representante vigente, se muestran todos. Si no tiene ninguno, aviso «Sin padre, madre o tutor registrado» (el botón de la ficha, si se tiene permiso, permite registrarlo). El resto de bloques (centros, profesional de referencia, Historia Social, planes, próxima cita y botones) se muestran igual que para un adulto. Los datos completos del menor siguen en la ficha para quien tenga permiso |
| **C6** | **Botones**, cada uno solo si el usuario tiene permiso, comprobado con la policy o el permiso de la pantalla de destino (la misma comprobación que hará esa pantalla al abrirse): «Ficha de datos» (`CiudadanoPolicy::view`), «Historia Social» (`HistoriaSocialPolicy::view`, solo si existe), uno por plan vigente, «Plan *tipo*» (`PlanDeIntervencionPolicy::view`), y **«Dar cita»** (el permiso de `CitaDirectaPage`; lleva a `agenda.citas.nueva?ciudadano={id}`). Un botón que no se puede usar no se muestra (ni deshabilitado). Un usuario de solo lectura (p. ej. supervisión, R2) ve los botones que su permiso le da y nada más |
| **C7** | **Destino por defecto.** Al seleccionar a una persona en el buscador se abre la cabecera, para todos los roles. Sustituye la regla del paso 2.1 de la ronda 1 (ir a la Historia Social o a la ficha según permisos). Los enlaces genéricos a «la persona» en otras pantallas (bandeja de citación, alta, citas, Mis casos, Agenda…) también van a la cabecera. Los enlaces con un propósito concreto (atender una cita, abrir un plan, ver una actuación) no cambian. La ficha y la Historia Social tienen un enlace de vuelta a la cabecera |
| **C8** | **Protección y auditoría.** RN-17 y RN-18 se aplican antes que nada: una persona protegida fuera de ámbito se muestra enmascarada con «Solicitar acceso», como hoy en el buscador y la ficha, y sin ningún dato ni botón. Lo mismo para el representante de un menor: si el usuario no puede ver al representante, el bloque dice «Representante con protección especial», sin datos. Abrir la cabecera se registra en la auditoría como consulta (`ver`), con `contexto['pantalla'] = 'cabecera'`, igual que la ficha |

Anota C1–C8 en `SESSION.md` al empezar.

---

## Fuera de alcance

- Catálogo y gestión de colectivos (BACKLOG).
- Cambios en la ficha o en la Historia Social, salvo el enlace de vuelta (C7).
- Acciones en la cabecera distintas de los botones de C6 (editar datos, verificar documento, subir documentos…).
- Mostrar en la cabecera citas pasadas, historial de atenciones o prestaciones.
- Cambiar datos de staging.

---

## Paso 0 — Verificación

1. `git pull` y suite completa. Anota los fallos previos.
2. Valores reales de `ciudadanos.sexo` (catálogo o enum) y cómo se descifra y calcula la edad desde `fecha_nacimiento` (cifrada). Si ya hay un helper de edad, úsalo.
3. Cómo se obtiene hoy el profesional de referencia (`AsignacionProfesional`: vigente, por centro o por historia) y qué muestra la ficha. Si la persona puede tener uno por centro asignado, informa y propón: uno por centro asignado, en la línea de ese centro.
4. Cómo se obtienen hoy los representantes legales (`CiudadanoPage::representante()` devuelve solo el primero). Confirma si puede haber varios vigentes.
5. Permiso o policy de `CitaDirectaPage` y si admite `?ciudadano=` con la persona ya elegida.
6. **Inventario de enlaces a una persona** (rutas `ciudadania.ciudadano.ficha` e `intervencion.ciudadano.show` en vistas y componentes). Para cada uno: pantalla, rol que lo usa y si es genérico («ver persona») o con propósito concreto. **Entrégalo y espera confirmación** antes del paso 4 si hay algún caso dudoso.
7. Cómo autoriza y audita `FichaCiudadanoPage` la apertura (`AccesoExpediente`) y cómo enmascara a una persona protegida (para reutilizarlo tal cual).

## Paso 1 — Datos de la cabecera

1. Un servicio de lectura (p. ej. `Modules/Ciudadania/app/Services/CabeceraPersona.php`, `para(Ciudadano, User): CabeceraPersonaDatos`) que reúna todo lo de C2, con eager loading y sin consultas N+1. Devuelve un objeto de datos inmutable (DTO), no modelos, para que la vista no pueda cargar nada más.
2. Colectivos según C3, en un único sitio reutilizable (p. ej. `ColectivosCalculados::de(Ciudadano): array`), con la fecha de hoy inyectable para los tests.
3. Menores según C5: el servicio decide si la persona es menor y, en ese caso, **no incluye en el DTO** los datos del menor que no se muestran (no basta con ocultarlos en la vista). Iniciales: primera letra de nombre y de cada apellido, en mayúsculas, con punto.
4. Representantes: todos los vigentes. Para cada uno, la policy decide si se ven sus datos o el aviso de C8.
5. Próxima cita: la primera cita futura no cancelada ni atendida. Solo fecha, hora, centro y profesional (`nombreVisible()` y categoría). Ni tipo de cita, ni motivo, ni notas.
6. Planes: `vigentes()`, uno por tipo (como «Planes de la persona»), solo el nombre del tipo y, para cada uno, si el usuario puede abrirlo (C6).

## Paso 2 — Pantalla

1. Nuevo componente Livewire `CabeceraPersonaPage` en el módulo Ciudadania, ruta `/persona/{ciudadano}`, nombre `ciudadania.ciudadano.cabecera`, con el middleware de la ficha (`web`, `auth`, `tiene.rol`). Autoriza con `CiudadanoPolicy` y RN-17 y RN-18 como la ficha (C8), y audita la apertura (C8).
2. Composición (maqueta aprobada el 30 nov):
   - **Encabezado:** iniciales en círculo, nombre (o iniciales si es menor), fecha de nacimiento y edad (no en menores) y etiquetas de colectivo a la derecha.
   - **Identificación y contacto** en dos columnas: documento con verificación, teléfono, dirección con verificación, correo y representante legal. En menores, este bloque es «Padre, madre o tutor» (C5).
   - **Tres tarjetas:** «Centros» (asignado, inscrita en, profesional de referencia), «Historia Social y planes» (estado de la Historia Social, planes vigentes) y «Próxima cita».
   - **Pie con los botones** de C6: Ficha de datos, Historia Social, un botón por plan y Dar cita. «Dar cita» es el único botón principal.
3. Estados vacíos en una línea, en gris: «Sin documento registrado», «Sin teléfono», «Sin centro asignado», «Sin planes vigentes», «Sin citas programadas»… No se ocultan los bloques: que falte un dato también informa.
4. Diseño del sistema (`docs/design-system/SKILL.md`): mismo layout operativo y menú único (R4), accesible (estructura de encabezados, etiquetas en los iconos, contraste), sin estilos sueltos. `ui:auditar` en verde.
5. Persona protegida fuera de ámbito: la misma vista enmascarada que la ficha, con «Solicitar acceso» (RN-18).

## Paso 3 — Navegación

1. Buscador: la acción de cada resultado es «Ver persona» → cabecera, para todos los roles (C7). La persona protegida fuera de ámbito, como hoy. Ajusta `accionDe()` y quita la rama que decidía entre ficha e Historia Social.
2. Ficha y Historia Social: en su cabecera, el nombre de la persona enlaza a la cabecera («← Volver a la persona», o el patrón de miga de pan del sistema de diseño).
3. Tras dar de alta a una persona (`AltaCiudadano`), se va a su cabecera.

## Paso 4 — Resto de enlaces

1. Con el inventario del paso 0.6 confirmado: los enlaces genéricos van a la cabecera; los de propósito concreto no se tocan.

---

## Cierre

1. Suites tocadas y suite completa sin fallos nuevos. `npm run build` y `ui:auditar` en verde.
2. Documentación:
   - `modulo-ciudadania.md`: nueva sección «Cabecera de la persona» con C1–C8 (contenido, colectivos calculados, menores, botones, protección).
   - `modulo-usuarios-permisos.md`: la cabecera como punto de entrada a la persona para todos los roles; sustituye la regla de destino del buscador de la ronda 1.
   - `modulo-auditoria.md`: apertura de la cabecera como consulta.
   - `docs/decisiones-pendientes.md`: C1–C8 como decididas.
3. BACKLOG, entradas nuevas:
   - **Gestión de colectivos.** Catálogo de colectivos más allá de los calculados (C3), con reglas de asignación y su uso en filtros, estadísticas y la cabecera. Cuidado con los que sean datos de salud (discapacidad, dependencia) o especialmente protegidos. Origen: cabecera de la persona, 30 nov 2026.
   - Elimina, si existe, la entrada «Pantalla “Resumen de la persona”» que añadió el encargo de usabilidad de la Historia Social: queda resuelta con este encargo.
4. CHANGELOG y SESSION (con C1–C8). Push y despliegue en verde.
5. Informa de qué hay que probar en staging: un adulto con plan y cita (`ts1.css`), la misma persona con `aux1.ciam` (consulta básica) y con `coo.ciam` (solo supervisión), un menor con y sin tutor registrado, y una persona protegida fuera de ámbito.

## Criterios de finalización

1. TF-CAB-01 a 22 en verde, con los negativos comprobados.
2. En staging, desde el buscador, todos los roles llegan a la cabecera; cada uno ve solo los botones que puede usar, y todos lo hacen sin errores.
3. Documentación al día y despliegue en verde.

---

# Tests — TF-CAB-01 a TF-CAB-22

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`), Dado / Cuando / Entonces. Datos: `CircuitoTestSetup` y `TipoCentroTestSetup`. Fecha fija con `Carbon::setTestNow()`. Ubicación junto a los tests del módulo Ciudadania. **[negativo]** = debe fallar sin la protección.

## Grupo A — Contenido (C2, C3, C4)

**TF-CAB-01 — Adulto completo**: una persona adulta con documento verificado, dirección verificada, teléfono, correo, centro asignado, inscripción, profesional de referencia, Historia Social abierta, plan vigente y cita futura → se ven todos los datos de C2.

**TF-CAB-02 — Nada reservado** **[negativo]**: con apuntes, valoraciones, objetivos de plan, prestaciones y motivo de cita registrados, el HTML no contiene ninguno de sus textos.

**TF-CAB-03 — Solo el tipo de plan**: con un plan vigente se ve su tipo; no se ven estado, objetivos ni responsable del plan.

**TF-CAB-04 — Colectivos calculados** (data provider): mujer de 40 → «Mujer»; hombre de 70 → «Mayor de 65»; mujer de 65 cumplidos hoy → «Mujer» y «Mayor de 65»; niña de 10 → «Mujer» y «Menor»; persona que cumple 18 hoy → sin «Menor».

**TF-CAB-05 — Nunca violencia de género** **[negativo]**: una persona con `es_vvg = true` visible para el usuario → ninguna etiqueta ni texto alude a violencia de género.

**TF-CAB-06 — CIAM con normalidad**: una persona asignada al CIAM, con profesional de referencia y cita allí → se ven el centro, el profesional y la cita.

**TF-CAB-07 — Estados vacíos**: una persona sin documento, sin centro, sin planes ni citas → se ven los textos de estado vacío y no hay errores.

**TF-CAB-08 — Próxima cita**: con una cita pasada, una cancelada y dos futuras, se muestra la futura más próxima no cancelada, con el profesional por su nombre (no por su email).

## Grupo B — Menores (C5)

**TF-CAB-09 — Iniciales y sin datos del menor** **[negativo]**: un menor con todos sus datos registrados → se ven las iniciales y «Menor»; el HTML no contiene su nombre completo, fecha de nacimiento, edad, documento, dirección, teléfono ni correo.

**TF-CAB-10 — El DTO no los lleva** **[negativo]**: `CabeceraPersona::para()` de un menor devuelve un DTO sin esos campos (no solo ocultos en la vista).

**TF-CAB-11 — Datos del tutor**: un menor con madre como representante → bloque «Padre, madre o tutor» con los datos de la madre.

**TF-CAB-12 — Dos representantes**: un menor con padre y madre vigentes → se muestran los dos.

**TF-CAB-13 — Sin tutor**: un menor sin representante → aviso «Sin padre, madre o tutor registrado».

**TF-CAB-14 — Tutor protegido** **[negativo]**: el representante es una persona protegida que el usuario no puede ver → «Representante con protección especial», sin sus datos.

## Grupo C — Botones y permisos (C6)

**TF-CAB-15 — Intervención**: `$tsNorte` con una persona de su ámbito → Ficha de datos, Historia Social, Plan *tipo* y Dar cita.

**TF-CAB-16 — Consulta básica**: `$ventanillaNorte` → Ficha de datos y Dar cita; **no** Historia Social ni planes.

**TF-CAB-17 — Solo supervisión**: `$coordIgualdad` con una persona no protegida → Ficha de datos (lectura); ni Historia Social, ni planes, ni Dar cita (salvo que su permiso lo dé).

**TF-CAB-18 — Botón = permiso de destino** **[negativo]**: para cada botón visible, la pantalla de destino responde 200; para cada botón oculto, responde 403 (data provider con los roles de TF-CAB-15 a 17).

**TF-CAB-19 — Dar cita con la persona elegida**: el botón lleva a `CitaDirectaPage` con la persona ya seleccionada.

## Grupo D — Protección, navegación y auditoría (C7, C8)

**TF-CAB-20 — Protegida fuera de ámbito** **[negativo]**: `$coordIgualdad` abre la cabecera de `$marta` → vista enmascarada con «Solicitar acceso», sin datos ni botones.

**TF-CAB-21 — El buscador lleva a la cabecera**: para intervención, consulta básica, tramitación y supervisión, el resultado del buscador enlaza a `ciudadania.ciudadano.cabecera`; la ficha y la Historia Social tienen enlace de vuelta.

**TF-CAB-22 — Apertura auditada**: abrir la cabecera crea un registro `ver` con `ciudadano_id` y `contexto['pantalla'] = 'cabecera'`.

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Contenido | TF-CAB-01..08 | |
| B — Menores | TF-CAB-09..14 | |
| C — Botones y permisos | TF-CAB-15..19 | |
| D — Protección, navegación y auditoría | TF-CAB-20..22 | |
