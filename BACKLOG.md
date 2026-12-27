# BACKLOG — VIDA 360

Registro operativo único de ideas, mejoras, decisiones pendientes y deuda técnica. Los detalles de las decisiones de sesión (`DS-…`) y las propuestas documentales (`PD-…`) siguen en sus registros correspondientes; enlazar desde aquí los trabajos o decisiones aún pendientes.
Actualizar con fecha y contexto breve al añadir cada entrada. Lo cerrado se retira (queda en el CHANGELOG y en git).
**Reorganizado el 2026-11-27** en cuatro bloques; las entradas que trataban lo mismo se han fundido. La fecha entre paréntesis es la de la entrada más antigua fundida.

1. **Low hanging fruit** — impacto relevante con poco desarrollo (o sin desarrollo).
2. **Bloqueantes de la 1.0** — desarrollo y documentación del producto pendientes para el cierre.
3. **Versión 1.x / 2.0** — evolución y funcionalidades nuevas.
4. **Menores** — ni urgentes ni importantes.

---

# 1. 🍒 LOW HANGING FRUIT

## 1.1 Seguridad y privacidad: cambios pequeños


## 1.2 Diagnóstico de posibles incidencias (servidor y staging)

Las tareas puramente operativas de preparación y datos de staging se trasladan al [guion de aceptación, ronda 2](docs/pruebas/guion-pruebas-staging-ronda2.md); las de producción de Madrid, al [plan de implantación](docs/referencia/municipios/Madrid/puesta-en-produccion-madrid.md). Aquí solo quedan diagnósticos de posibles defectos del producto.

- **Confirmar en los logs la pantalla en negro del 10 dic** (2026-12-10) · CI/CD: mirar `storage/logs/laravel-2026-12-10.log` y el log de errores de nginx entre las 12:49 y las 12:50 (hora de Madrid). Si confirman que fue el despliegue de `9a18535f`, ya está resuelto (despliegue con mantenimiento y sin despliegue para cambios de documentación). Si es otra cosa, se abre como fallo de la inscripción en actividades.


## 1.3 Funcionalidad pequeña con mucho uso

- **Ajuste del cuadrante pendiente tras reprogramar la cita** (2026-12-03, Agenda): un ajuste de la supervisión no se aplica el día en que choca con una cita confirmada. Cuando esa cita se reprograma o se cancela, el ajuste no se aplica solo: hay que volver a guardar un ajuste o regenerar. Se podría aplicar en `CitacionService` al liberar el hueco. **26 dic (LHF-07):** no hay arreglo pequeño: `citas.slot_id` es único con borrado en cascada y la cita cancelada o reprogramada conserva su hueco, así que borrar ese hueco para aplicar el ajuste borraría la cita histórica. Alternativas en DS-2026-12-26-05; no se implementa sin respuesta.
- **Retirar `horario_centro_tipo_slot`** (2026-12-03, Agenda/Centro): desde la rejilla única (fase 5, paso 2) los tipos de slot están en el tipo de centro (`tipo_centro_tipo_slot`), y la tabla del horario ya no se lee. Hay que borrarla en una migración posterior, cuando staging lleve un tiempo sin ella. **26 dic (LHF-05):** inventariado: solo quedan las relaciones `HorarioCentro::tiposSlot()` y `TipoSlot::horariosCentro()`, sin consumidores, la migración original y un comentario de `HorarioCentroTest`; los datos pasaron al tipo con `2026_12_03_500001`. Puerta de migración en DS-2026-12-26-04.
- **Retirar `horarios_centro.modo_agenda`** (2026-12-09, Agenda): desde P1 del cierre de la 1.0 el modo de agenda lo manda el tipo de centro (`tipos_centro.modo_agenda`) y la columna del horario ya no se lee ni se edita. Borrarla en una migración posterior, junto con su `@property`, el `modo_agenda` de `HorarioCentroFactory`/`AgendaSeeder` y los tests que la siguen rellenando al crear horarios. **26 dic (LHF-06):** inventariado: el cast y el `@property` de `HorarioCentro`, los estados `basico`/`avanzado` de `HorarioCentroFactory`, `AgendaSeeder` y unos 25 fixtures de tests de Agenda; ninguna lectura. Puerta de migración en DS-2026-12-26-04.
- **DNI/NIE en las búsquedas sin tipo** (2026-12-03, Ciudadanía; reducida el 2026-12-26): el alta, su búsqueda tipada y el nuevo documento de la ficha ya comprueban la letra del DNI y del NIE con `App\Rules\DocumentoFiscalEspanol` (LHF-04). Falta decidir qué hacen los buscadores que no eligen tipo (`BuscarCiudadanoPage` y los que deducen un documento por las cifras): pendiente de DS-2026-12-26-02 (búsqueda exacta y aviso no bloqueante). No implementar sin respuesta.


- **Proteger al abrir un PIA de violencia de género** (2026-12-13) · Intervención/Ciudadanía: abrir un PIA del CIAM no marca a la persona como protegida; hay que hacerlo a mano desde la ficha. Decidir si un tipo de plan debe poder «proteger al abrir» (sería código y una decisión de producto).

- **Encabezados de página** (2026-12-17, superficie operativa): unos 30 `h1` llevan la clase de otro encabezado (`h1 class="h4"`, `"h5"`…); en la ficha se cambió a `fs-4` con «Volver a la persona». Decidir el tamaño del título de página (¿`$h1-font-size` en `_bootstrap-overrides.scss`?) y aplicarlo a todos. La Historia Social y el plan no tienen `h1`: el nombre de la persona va en un `div` del resumen compartido.

- **Entorno de demo, segunda versión** (2026-12-17, datos de demo): partir de los seeders comunes y los de Madrid, con la asignación de centro de las personas por ámbito geográfico (domicilio, sección censal) y no a mano como en «Prueba CIAM» (Lucía Moreno al CSS Entrevías), porque los datos territoriales de staging no sirven. **26 dic (LHF-09):** diagnóstico: el paquete Madrid trae centros con barrio y distrito de su dirección, pero ningún ámbito territorial (`AmbitoTerritorial`), y sin ámbito `ResolucionCentroService` devuelve «sin cobertura». Propuesta y preguntas en DS-2026-12-26-06; la asignación manual de Lucía sigue.

## 1.4 Calidad de código, tests y rendimiento

**Aplicación de las decisiones de sesión respondidas el 27 de diciembre** (2026-12-27) · transversal. Francisco respondió el 27 dic 2026 las 13 DS pendientes, anotadas en `decisiones-sesion.md`. Instrucciones para el CLI en `docs/instrucciones-cli/grok/2026-12-aplicacion-ds-pendientes.md`. Ya satisfechas sin cambios: DS-2026-12-14-07 (botón del Padrón en la Historia Social) y DS-2026-12-14-10 (`PrestacionesSeeder` no completa enlaces). Pendientes de aplicar, en nueve bloques: DS-2026-12-15-03 (idioma `es` por defecto, UTC igual), DS-2026-12-14-08 (`matching.umbral_conviviente_padron`, 0.85), DS-2026-12-26-02 (aviso no bloqueante en la búsqueda por documento), DS-2026-12-26-03 (purga semanal del control de mundos y `fecha` + 90 días para resultados antiguos sin `fin`), DS-2026-12-17-01 (retirada de protección especial en los dos casos límite), DS-2026-12-14-11 (fichas generales de las áreas del encargo), DS-2026-12-15-01 (objetivos generales de la Guía en el paquete de Madrid), DS-2026-12-15-02 (etiquetas «Ayuntamiento» y «PISO» desde la configuración; aclaración de las 18:40: campo sigla o nombre corto en todos los tipos de plan, «PISO» para `asp_general`), DS-2026-12-26-04 (publicar las migraciones que retiran `horario_centro_tipo_slot` y `horarios_centro.modo_agenda`), DS-2026-12-26-05 (hueco sustituido, solo días posteriores a hoy) y DS-2026-12-26-06 (ámbitos de los CSS de Madrid; aclaración de las 18:40: criterio provisional por barrios, todos los barrios del distrito si hay un solo CSS y reparto alfabético de los barrios entre los CSS si hay varios). DS-2026-12-17-01, aclaración de las 18:40: si el marcador tiene varios centros, el último centro activo; quien no está adscrito a ningún centro no puede marcar como protegido.

**Correcciones del informe de calidad del 27 de diciembre** (2026-12-27) · transversal. Instrucciones para Claude CLI en `docs/instrucciones-cli/grok/2026-12-correcciones-informe-27-dic.md`, para aplicar después de «Aplicación de las decisiones de sesión respondidas el 27 de diciembre» (como mínimo, después de su bloque 4, DS-2026-12-26-03). Tres hallazgos menores: reglas de validación del documento repetidas en `AltaCiudadano` y `FichaCiudadanoPage` (enum `TipoDocumento` y helpers en `DocumentoFiscalEspanol`, sin cambiar las reglas de cada formulario); dos listas de estados en la purga del control de mundos (`ESTADOS_PURGABLES` se mantiene en `completada` y `fallida`, documentada como subconjunto de `RegistroOperaciones::ESTADOS_FINALES`, días de la descripción del comando desde las constantes y una sola guarda de producción); `@return` duplicado en `PrescripcionesPlan::prescripciones()`.

**Pendientes pequeños de diciembre:** la configuración automática de escalas de informe permanece bajo D-03. PD-2026-12-26-01 propone aclarar en el manual de usuario el uso independiente de objetivos generales y específicos.

**Informes de calidad del 9 al 26 de diciembre:** las correcciones de seguridad, comentarios, módulos, permisos, Madrid, protección y mundos constan cerradas en CHANGELOG. La nocturna 51918818382 falló TF-QC-32 en `29e37e72`; el PHPDoc fue corregido después y TF-QC-32 pasó en `74a3f272`. Se mantiene la cautela sobre credenciales históricas; los preparativos de staging se consultan en el guion de aceptación (§2.3), sin afirmar que se hayan ejecutado.

**Decisiones abiertas conservadas:** DS-2026-12-14-03, 07, 08; DS-2026-12-17-01; DS-2026-12-14-09 a 12; y D-03. Las PD de la separación municipal y de mundos continúan pendientes según sus registros.

**Mundos, 22–26 dic:** fases 0–5 y las correcciones Grok están publicadas; ver CHANGELOG. La purga del control está hecha (LHF-10, `vida:mundos:purgar-control`, manual); pendientes su programación y el criterio para los resultados antiguos sin fecha de fin (DS-2026-12-26-03) y PD-2026-12-26-03. `composer audit` y `npm audit` de producción están limpios; el aviso agregado que GitHub imprimió al hacer push (1 moderada, 1 baja) sigue sin detalle accesible.

**PHPStan completo en local tumba staging** (2026-12-01) · transversal. El VPS de staging es la máquina de desarrollo (1 CPU, 2 GB RAM): PHPStan sin rutas (`--memory-limit=2G`) llena el swap. Propuesta para `AGENTS.md` §5 en PD-2026-12-26-04 (LHF-11): en esta máquina, análisis por rutas; el completo y el trinquete, en el CI, con una rama y pull request cuando se retire código con entradas en el baseline. (Los otros dos puntos de la entrada original, `concurrency` del despliegue y `flock` del cron, se hicieron el 2026-12-02.)

**Symfony 8 (actualización mayor)** (2026-12-03) · Dependencias PHP. `composer update laravel/framework --with-dependencies` subía los componentes de Symfony de 7.4 a 8.2; se descartó al corregir los avisos de Laravel y solo se subió el framework (12.75.0). Hacerlo aparte, con la suite nocturna a mano.

**Reducir el baseline de PHPStan** (2026-11-29) · transversal
- 29 nov: «Calidad de código» con baseline por módulo y trinquete (`reportUnmatchedIgnoredErrors: true`), regla en `CLAUDE.md`. Quedan **432 entradas**: 236 en código (Centro 57, Intervención 41, Mensajes 31, Agenda 22, `app` 22, Usuarios 17, Prestaciones 16, Documentos 14, Supervisión 11, el resto por debajo de 3) y 196 en tests. Se retiran según se corrigen; nunca se añaden.
- Lo que más pesa: tipos de colecciones en `return.type`/`argument.type` (shapes de `map()`), firmas de Filament con `Model` genérico (`getEloquentQuery()`, `$record->centro`), relaciones sin genéricos y las factories (`method.childReturnType`).
- `nullsafe.neverNull` y `nullCoalesce.*` (unos 25): no se tocan sin revisar cada relación; varias pueden venir nulas en ejecución (clave ajena nullable o registros con baja lógica) aunque PHPStan las tipe como no nulas.
- Guardas de nulo que PHPStan da por imposibles sobre columnas NOT NULL pero con el modelo todavía sin guardar (`HorarioCentro::esLaborable()`, `Centro::exigirTipoActivo()`, `AsignacionProfesional` en `creating`, `ConfiguracionEfectivaCentro::tipo()`) y guardas en policies (`InscripcionSesionPolicy`): se mantienen a propósito; en el baseline.
- Tests: valorar un `phpstan-tests.neon` a nivel más bajo si las 196 entradas estorban (la mayoría, tipos de factories y propiedades dinámicas).

**Tests locales** (2026-06-01)
- Subir `max_locks_per_transaction` (p. ej. 256) o usar 2 procesos de paratest.

**Rendimiento: consultas repetidas en la Historia Social y el plan** (2026-11-29) · Intervención
- Los arreglos rápidos están hechos (fase 6 de low hanging fruit); con el escenario de los tests, la Historia Social hace 48 consultas y un plan 75 (`ConsultasExpedienteTest` fija el techo en 60 y 90). Las que más se repiten vienen de las policies y del ámbito, no de las vistas: en el plan, 10× `ciudadanos.colectivo_extra_protegido`, 7× los centros del usuario, 6× la historia por id y 4× el tipo de plan; en la Historia, 5× los centros del usuario y 4× `colectivo_extra_protegido`. Memorizar por petición en `AmbitoUsuario`/`CentroDeUsuario` y pasar los modelos ya cargados a las policies bajaría bastante. Se mide con `VIDA_INFORME_CONSULTAS=1`. **Medido el 26 dic (LHF-13):** Historia Social 48 y plan 66 (con el bloque de prescripciones de LHF-03). La repetición más clara sigue siendo `colectivo_extra_protegido` (7× y 11×), que sale de `CiudadanoPolicy`, `AmbitoUsuario` y `HistoriaSocial`: quitarla es memorizar en la ruta de autorización, y el encargo exige un diseño aparte (validez dentro de la petición, cambios de protección y de adscripción, workers). Sin cambios.

**Tabla heredada `apuntes`** (2026-12-26, transversal): el modelo `App\Models\Apunte` se retiró en LHF-15, pero la migración `2026_03_11_153336_create_apuntes_table` sigue creando la tabla del stub de marzo; los apuntes reales están en `plan_apuntes`. Retirarla es una migración que borra una tabla: necesita autorización y comprobar antes que está vacía en las instalaciones existentes.
- **Contador de citas por reasignar tras una ausencia** (2026-11-28) · Agenda: lo calculaba el sidebar `agenda.supervisor.sidebar`, retirado porque ninguna vista lo pintaba. Si se quiere en el menú de Supervisión, va a `SupervisionSidebarDataService`.

---

# 2. 🚧 BLOQUEANTES DE LA 1.0

**Reorganizado el 2026-12-26.** Objetivo de cierre del producto: 31 de enero de 2027. Este bloque contiene únicamente trabajos de desarrollo y documentación del producto pendientes. Las decisiones funcionales A, B y C han sido aprobadas por el responsable; antes de implementar, incorporar las reglas a las especificaciones afectadas y preparar las instrucciones CLI. No se consideran implementadas por figurar aquí.

## 2.1 Funcionalidad pendiente (decisiones aprobadas)

**A. Política de contraseñas** (2026-11-27; decisión 2026-12-26) · Autenticación / Comunicaciones
- Centralizar una única política de contraseñas configurable desde Filament (longitud mínima y requisitos de complejidad); conservar como valores iniciales los vigentes (12 caracteres con letras y números). Aplicarla en todos los circuitos de alta, asignación, cambio propio, recuperación y alta inicial; preservar el resto de garantías de autenticación. No introducir caducidad periódica ni historial de contraseñas en este encargo.
- El módulo de Comunicaciones ya es neutral: mantener configuración de SMTP y activación de canales mediante `.env`. No incorporar dependencias de IAM ni de ninguna organización a la aplicación. La confirmación de las necesidades de Madrid y las credenciales se gestionan en el plan de implantación.
- Especificaciones afectadas: [Usuarios y permisos, §2.10](docs/modulo-usuarios-permisos.md) y [Comunicaciones](docs/modulo-comunicaciones.md).

**B. Aprobación de roles** (2026-10-02; decisión 2026-12-26) · Usuarios
- Para los roles que requieren aprobación previa según su configuración, separar asignación y aprobación. Nadie puede aprobar ni denegar una asignación hecha por él mismo ni aquella de la que sea destinatario. En la regla ordinaria, el aprobador tiene `supervision` y `adm_usuarios`, competencia sobre el destinatario y adscripción a una UO orgánicamente superior a aquella desde la que se realiza la asignación; no exigir cargos ni niveles administrativos concretos.
- Adscripciones múltiples: identificar la UO desde la que se asigna y los N centros afectados. Como regla general, aprueba un supervisor competente (con ambos roles) de la UO superior común a todos los centros. Si no hay UO superior común competente, cada supervisor competente de centro (con ambos roles) aprueba la asignación a su centro. La resolución es siempre independiente del asignador y del destinatario.
- Respaldo: si no existe el aprobador ordinario correspondiente (incluido el caso de la raíz), resuelve `adm_sistema`, nunca sobre lo que asignó ni sobre su propia solicitud. No utilizar el respaldo para eludir supervisores de centro competentes.
- Mantener la naturaleza global de los roles y la separación con el ámbito por UO: no conceder permisos en centros no aprobados. Concretar en la especificación la activación del rol/adscripciones si hay aprobaciones parciales, denegaciones, reasignaciones o cambios de adscripción, sin introducir roles por UO ni reducir garantías por iniciativa del implementador. Unificar la autorización, los listados y las acciones en la aplicación y Filament, con auditoría y pruebas positivas y negativas. Conservar la alerta supervisada de los roles que no requieren aprobación previa.
- Especificación afectada: [Usuarios y permisos, §§1.2–1.4 y 2.8](docs/modulo-usuarios-permisos.md).

**C. Vía del art. 156 y protección especial** (2026-12-12; decisión 2026-12-26) · Consentimientos / Ciudadanía
- Al revisar un consentimiento registrado por dicha vía, proponer valorar la protección especial del menor y de la mujer involucrada, cuando estén identificados y no estén ya protegidos. Permitir confirmar individualmente la protección con motivo obligatorio y permisos vigentes de Ciudadanía §6.3, utilizando su circuito de marcado y auditoría.
- No marcar automáticamente, no revelar información reservada a perfiles no autorizados y no condicionar el registro o revisión del consentimiento a aceptar la propuesta. Mantener el carácter reservado del consentimiento (RN-13) independientemente de la protección de la persona.
- Especificaciones afectadas: [Consentimientos, §§2, 4.3, 6 y 8](docs/modulo-consentimientos.md) y [Ciudadanía, §6.3](docs/modulo-ciudadania.md).

## 2.2 Cierre de capas, mundos y documentación del producto

- **Capas y mundos:** fases 0–5 y correcciones de diciembre publicadas. Revisar el destino de los ejemplos de configuración de `ParametroInformeSeeder`, `AgendaSeeder`, `DocumentosSeeder` e `IntervencionSeeder` según [mundos.md](docs/mundos.md) §2. Conservar los ejemplos hasta determinar su capa; los cuatro parámetros de informe de Madrid no aparecen en el paquete actual y su necesidad se valida en el plan de implantación. Revisar y resolver PD-2026-12-22-01, 02 y 03 y PD-2026-12-23-01, 02 y 03.
- **Completar los manuales de la 1.0 y el procedimiento de instalación** (2026-12-22): desarrollar y mantener [manual de usuario](docs/manual-usuario/README.md), [manual de administración](docs/manual-administracion/README.md), guías de configuración, entornos/datos y autoría de paquetes municipales. Completar la separación del [runbook genérico](docs/puesta-en-produccion.md) y los detalles propios de Madrid; actualizar las referencias documentales. Mantenerlo coherente con README y la separación de capas. La ayuda contextual y enlaces de portada se analizarán aparte (§3.2).
- Los defectos de producto o de documentación que se detecten en la aceptación de instalación, mundos e instantáneas y demás recorridos deberán registrarse aquí si bloquean la 1.0. La ejecución manual de aceptación no es deuda de desarrollo.

## 2.3 Referencias de implantación y aceptación (fuera del BACKLOG)

Las tareas operativas, configuración municipal, comprobaciones de infraestructura y pruebas manuales de aceptación se gestionan exclusivamente en estos documentos independientes:
- [Puesta en producción en Madrid](docs/referencia/municipios/Madrid/puesta-en-produccion-madrid.md).
- [Guion de pruebas de aceptación en staging, ronda 2](docs/pruebas/guion-pruebas-staging-ronda2.md), incluida la aceptación operativa en destino desechable autorizado de la instalación y de mundos e instantáneas.

La fecha de cierre de la versión 1.0 no fija por sí sola la fecha de puesta en producción de Madrid.

---

# 3. 🚀 VERSIÓN 1.x / 2.0

## 3.1 Versión 1.x — evolución de lo que ya existe

- **Proveedor de la clave maestra de documentos (KMS o HSM)** (B20, 3 dic): evolución de la 1.x; hasta entonces, el fichero (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`).

**Planes, fichas y escalas configurables** (2026-12-13, Intervención / Escalas, fuera de alcance del diseño §2, «después de la demo»). Las instrucciones piden la referencia B del análisis del CIAM de cada punto, pero `docs/analisis-documentos-ciam-2026-12.md` no está en el repositorio (origen histórico PD-2026-12-13-02, ya consolidada): se añaden cuando esté.
- **Lógica condicional en las fichas** (ya estaba aplazada: ficha sociodemográfica): campos que aparecen según la respuesta de otro.
- **Encabezados de sección en las fichas**: agrupar campos bajo un título dentro de la ficha.
- **Objetivos agrupados por bloque y con plazo** en el plan.
- **Respuestas de escala que no puntúan y secciones opcionales**: hoy toda opción tiene valor y todas las secciones cuentan para el total y para completar el pase.
- **Fuentes genéricas de las plantillas de informe** (variables de escalas y fichas por configuración, sin código por instrumento: hoy `ResolverFuentesInforme` conoce Barthel, Pfeiffer y Lawton).
- **Subida del plan firmado para tipos distintos del principal**: hoy el PISO firmado escaneado solo existe para el plan principal.
- **Restricción de escalas por tipo de centro**: hoy cualquier escala activa se ofrece en todos los centros.

**Consentimientos y requisitos** (2026-12-12, fuera de alcance de la implementación)
- **Consentimientos generales del Área** (unificación por clave común): un tipo propiedad del Área que valga para todos sus centros, en vez de un tipo por centro con la misma clave común (RN-16).
- **Requisitos con tipos de servicio**: hoy los ámbitos son global, tipo de centro, centro, tipo de plan y actividad; los consentimientos de un servicio (RMI) no se pueden exigir en una acción.
- **Firma digital del ciudadano**: hoy se firma en papel y se sube el escaneo (§6 del diseño).
- **Notificación al otro progenitor (art. 156)**: hoy solo se registra que se le informó (fecha y medio); VIDA no envía la notificación.
- **Otros tipos de requisito**: el motor admite cualquier `TipoRequisito`; solo existe `consentimiento_vigente`.
- **Bandeja de citación sin previa de requisitos** (paso 6): dar cita desde la bandeja no enseña el resultado ni pide la justificación antes; el servicio rechaza y la bandeja enseña el motivo.

**Ciudadanía**
- **Evolución del matching y las fusiones** (2026-12-20, procedente de T-01 del inventario histórico retirado). El motor de matching y los identificadores historizados existen; no reabrir su diseño general. Calibrar los umbrales con datos de prueba representativos y concretar el tratamiento de cambios de identidad, las fusiones de duplicados y su reversión, con autorización y trazabilidad (`docs/modulo-ciudadania.md` §5 y §8; traslados y fusiones siguen diferidos en el diseño de tramitación).
- **Fecha de cierre de la Historia Social** (2026-12-12, Intervención / Consentimientos, paso 5): `historias_sociales` no guarda cuándo se cerró. `consentimientos:mantenimiento` caduca los consentimientos de tipos «hasta el cierre de la HS» con `vigente_hasta` = el día en que corre (como mucho un día después del cierre). Si se añade `cerrada_at` a la historia, usarla ahí y en los informes.
- **Cabecera de un adulto con medida de apoyo** (2026-12-11, Ciudadanía, consentimientos paso 1): la cabecera de un adulto muestra como representantes las relaciones `representante` y `tutor_legal`, no el curador representativo, el defensor judicial ni el guardador de hecho. Decidir si se muestran (y con qué alcance) o si el representante voluntario debe dejar de salir, porque no representa legalmente (modulo-consentimientos §5).
- **Alta de un conviviente nuevo sin salir del alta** (2026-12-10, Ciudadanía, padrón D2): en el paso «Convivientes» del alta, «Añadir conviviente que no figura en el Padrón» abre el panel de unidad de convivencia, pero si la persona no está en VIDA el panel solo ofrece «Dar de alta ciudadano nuevo», que abre otra alta y deja a medias el paso de convivientes (el titular ya está guardado). Mejora: un alta mínima del conviviente dentro del modal (nombre, apellidos, fecha, documento opcional, con el control de duplicados).

**Historia Social**
- **Gestión de colectivos** (2026-11-30, Ciudadanía): catálogo de colectivos más allá de los calculados de la cabecera de la persona (C3: «Mujer», «Menor», «Mayor de 65»), con reglas de asignación y su uso en filtros, estadísticas y la cabecera. Cuidado con los que sean datos de salud (discapacidad, dependencia) o especialmente protegidos. Origen: cabecera de la persona, 30 nov 2026.
- **Valores de `ciudadanos.sexo` fuera del catálogo** (2026-11-30, Ciudadanía): el catálogo `ciudadano.sexo` es `M` (Masculino), `F` (Femenino) y `D` (No especificado), pero en la BD compartida hay una fila con `H` y `CiudadanoFactory` genera `hombre`/`mujer`/`otro`. La cabecera solo trata `F` como «Mujer». Normalizar los datos y la factory.

**Supervisión**
- Pantalla «Ciudadanos del centro» (EST-08): listado filtrable con cita pendiente, última atención, plan activo y colectivo; sin acceso a la HS salvo con `intervencion`.

**Intervención comunitaria** (pendientes de la v1, 2026-12-01)
- Reuniones periódicas (series o «repetir»).
- Avisos por reuniones o sesiones sin cerrar (hoy solo se listan como pendientes de cerrar).
- Los tests de mundos demo no ejercitan la sección `comunitaria` (en la BD de test el CIAM no tiene el módulo y se omite); se probó con la carga real.
- Editar las entidades participantes de un espacio (hoy solo se muestran).
- «Nueva reunión comunitaria» del cuadrante lleva a la portada: valorar un selector de vínculo en la propia pantalla de reunión.
- Adjuntar documentos a las reuniones (orden del día, acta firmada, materiales) con la custodia de `Documentos`: aplazado al añadir objetivos, orden del día y acta en texto libre (DS-2026-12-01-19).
- Los datos «Prueba CIAM» no rellenan objetivos, orden del día ni acta.

**Encargo profesional**
- Anular un informe firmado desde el encargo (misma regla que `InformesHistorial`).
- Reasignar un encargo aceptado (hoy se anula y se encarga de nuevo).
- Pre-relleno de fichas y serie temporal de escalas en la valoración y el encargo; desde un encargo, solo lo del propio profesional (EA-8).

**Fichas**
- Mínimo y máximo en campos `numero` (`anio_llegada_espana`, `numero_pagas`): schema de `TipoFicha`, `TipoFichaResource`, `<x-ficha.campos>` y `ValidadorDatosFicha::validarTipos()`.
- Visibilidad condicional de campos (citada en el docblock de `TipoFicha`, sin implementar).

**Solicitudes, prestaciones y recursos**
- **Prestaciones en planes históricos** (2026-12-20, P-02 del inventario retirado). Revisar si la cobertura de catálogo y solicitudes garantiza que el plan histórico conserva la versión de la prestación que se prescribió, también tras modificaciones o bajas (`docs/modulo-prestaciones.md`, «Versionado histórico» y «Consumo desde otros módulos»). El antiguo identificador TF-PRE-13 y su stub no son la referencia vigente; no recuperar el test antiguo sin comprobar primero la cobertura existente.
- Listas de espera: por sesión en actividades (F6-3) y de prestaciones con plaza (`modulo-solicitudes-expedientes.md` §8), diseñadas juntas.
- Reasignar una solicitud tomada (TF-SOL-12).
- Prescripciones de plaza abiertas desde Recursos: sin prestación, no crean prestación de la persona.
- Aviso cuando la persona se queda sin inscripciones en una actividad (F6-10).
- Auto-asignar la primera plaza libre al prescribir (hoy `plaza_id` queda nulo).
- Retirar documentos subidos por error fuera del día (`CicloVidaDocumentoService::retirar()` ya existe).
- **Objetivos generales del seeder distintos de la guía** (2026-12-04): `CatalogosSistemaSeeder` carga `prestacion.objetivo_general` con etiquetas propias (p. ej. «02 Inclusión social y empleo», donde la guía dice «Inclusión. Atención de necesidades básicas»). Valorar cargarlos de la guía, como las categorías. Desde el 7 dic el seeder solo crea lo que falta (`DS-2026-12-07-01`).

**Informes**
- Fuentes automáticas sin resolver (`ciudadano.unidad_convivencia`, `historia_social.prestaciones_historico`, `historia_social.plan_activo`, `escalas.historico_barthel`) y merge tags a «—» (expediente, plan, centro, colegiado) en `construirMapaValores()`.
- Parámetros por UO con resolución jerárquica, como `EstiloInforme`.
- Modelos de informe por tipo de centro.

**Agenda y citas**
- Onboarding de un centro nuevo: configuración mínima, comportamiento sin `HorarioCentro`, tipo de slot «Cita» automático en `modo_agenda = basico` (`tipos_slot` no tiene código).
- Enlazar las citas del cuadrante del supervisor con su detalle.
- Perfil horario por defecto con pausa (hoy, de apertura a cierre: 45 h/semana en el CIAM).
- **Guía de adopción: paso de agenda básica a estándar** (2026-12-20, A-05 del inventario retirado): documentar el procedimiento y comprobar la compatibilidad con los cuadrantes y eventos existentes bajo el modelo actual de configuración por tipo de centro, junto con el onboarding.
- **Alcance del cuadrante para el profesional** (2026-12-20, parte de A-02 del inventario retirado). La agenda propia y la petición de cambio de cita ya existen. Queda por decidir, si hay necesidad operativa, si debe poder proponer otros cambios en su cuadrante y qué disponibilidad de compañeros puede consultar sin permiso de agenda del centro; no ampliar acceso sin decisión de producto.

**Mensajes**
- **Vencimiento de alertas conforme al calendario laboral efectivo** (2026-12-20, M-01 del inventario retirado). `HorarioLaboralService` aún usa el horario laboral general configurable. Definir qué calendario y horario se aplican según destinatario y centro, usando la infraestructura existente de Agenda y respetando el plazo definido en `modulo-mensajes.md`.
- **Avisos externos de mensajes internos** (2026-12-20, M-02): valorar un aviso genérico sin contenido sensible a profesionales que no consultan VIDA habitualmente; reutilizar Comunicaciones y confirmar condiciones de envío antes de implementar.
- **Delegación de mensajes por ausencia** (2026-12-20, M-03): diseñar el tratamiento de mensajes directos cuando el destinatario esté de baja o vacaciones, en coordinación con Agenda y sin cambiar las reglas actuales de escalado de alertas.
- Alertas «a cualquiera del colectivo» (el primer reconocimiento cierra las demás) y avisos por cargo (nuevo `destinatario_type`).
- Destinatarios que dejan la UO: ¿se traspasan o cierran sus alertas pendientes?

**Atención y Ciudadanía**
- `RegistroAtencion`: tipo actividad (¿genera registro la asistencia a una sesión?), tipo contacto (llamadas de seguimiento) y código visible de Primera Atención («PA-2026-001234»).
- Alta rápida desde el modal UC con contexto prerrelleno y vuelta al modal.
- Menú ⋯ contextual del expediente.
- Al restaurar un ciudadano dado de baja, ¿se reactivan sus vínculos a documentos?

**Documentos**
- Abrir versiones anteriores sustituidas; panel de documentos en planes y valoraciones.
- Accesos a documentos compartidos en la traza de cada TSR.
- PDF/A validado con veraPDF y OutputIntent explícito.
- Firma (después de la 1.0, B18): cadena de confianza (FNMT/@firma, CRL/OCSP; valorar el servicio @firma de la AGE), número de colegiado (`informes.numero_colegiado_firmante`) y AutoFirma integrada (preparada, `DOCUMENTOS_AUTOFIRMA_ACTIVA=false`, `decisiones-tecnicas.md` §17).
- **PISO con firma digital** (2026-12-03): hoy es un escaneo manuscrito y no se le comprueba el titular (`DS-2026-12-03-13`). Si llega a firmarse con certificado, aplicarle la comprobación de B18 sin normalizarlo a PDF/A (rompería la firma).
- Historias cerradas antes del 3 dic sin retención `intervencion_cerrada`: 20 en la BD compartida, no se retienen por decisión (`DS-2026-12-03-13`); si alguna se reabre y se vuelve a cerrar, sí.
- Valorar si necesitan retención documental automática otros hitos además del cierre de la Historia Social, que ya crea `intervencion_cerrada` (cuestión del análisis de septiembre); no aprobar eventos de retención nuevos en esta revisión.
- Condiciones para cerrar una historia (p. ej. sin actividad en X tiempo): «más adelante seguramente» (`DS-2026-12-03-05`). Hoy solo se exige no tener prescripciones en curso.

**Tipo de centro**
- Traslado en bloque de personas y casos al crear un tipo o mover prestaciones.
- Vista pública del centro (denominación vigente, tipo, UO funcional).
- Cargos habituales por tipo como ayuda al alta de profesionales.

**Frontend**
- **Deuda menor tras las páginas grandes** (2026-11-30; encargo cerrado: fases 1 a 6 en `master`, ver `CHANGELOG-112026.md`). `PlanPage` (927 líneas) conserva las fichas del diagnóstico y las firmas porque la creación del plan y la activación dependen de ellas; `FichaCiudadanoPage` sigue en 732. Hechos el 2026-12-01: quitar participante (cierra la participación con `fecha_fin`) y la autorización de `DerivacionesPlan` (trait `SeccionDePlan`). También el 2026-12-01, `EncargosProfesionales` autoriza historia y plan en cada petición. Con el plan activo, objetivos, compromisos, participantes y firmas no piden motivo (alcance decidido el 30 nov; revisar con el Delegado Digital si se quiere ampliar).
- **Inventario de plazas en Supervisión** (2026-12-20, contraste UI). La ruta `supervision.plazas` está en el menú condicional pero `PlazasPage` y su vista muestran un esqueleto, con estado vacío y botón «Nueva plaza» sin accionamiento. El diseño histórico de `docs/front/ui-plazas-recursos.md` y `ui-supervision.md` prevé altas, bajas, ocupación y previsión. Clarificar alcance y reutilizar el backoffice/gestión de recursos existentes antes de implementar; no anunciar la gestión de inventario operativa como terminada. Después de la demo.
- Revisar si sigue siendo necesaria la consulta del historial de versiones de la UC y una vista ampliada de prestaciones (propuestas del diseño inicial de ficha); comprobar lo que ofrecen los componentes actuales y evitar duplicación antes de plantear cambios.
- Polling más ligero para los toasts (solo el contador; no volver a Alpine con `wire:ignore`).
- Tests de navegador (Dusk o Playwright): morph de Livewire con Alpine, panel de redacción, pantallas estrechas.
- Customizador de marca: color primario, secundario y tipografía en Filament y Livewire (el logotipo ya existe).

**Deuda técnica**
- Fusionar `App\Services\HistoriaSocialService` en `Modules\Intervencion\Services`.
- Revisar, cuando haya una necesidad concreta, la duplicidad de modelos `Apunte` y la ubicación de entidades y servicios de dominio que permanecen en `app/` (origen: `docs/plan-refactorizacion.md`). No asumir que las fases del plan histórico siguen pendientes ni aprobar mudanzas globales de namespaces; las páginas grandes ya tuvieron su refactorización de noviembre.
- `Ficha` con doble vínculo (`historia_id` y `valoracion_id`): dejar una sola fuente.
- Centro obligatorio en el modelo de plan cuando factorías y demo lo den; `PlanPage::asignarTipoPlan()` al servicio.
- Symfony fijado a `^7.4`: quitar las restricciones al migrar a Laravel 13.
- **Autorización solo en policies, lo que queda** (2026-12-01; fases 1 y 2 hechas, `DS-2026-12-01-09` a `14`): `AmbitoUsuario::uoIdsProtegidos()` decide el ámbito ampliado de RN-17 por el rol `intervencion`, sin permiso propio (punto único y excepción de TF-AUT-01): decidir si pasa a un permiso. Los roles dentro de policies de la categoría P (`CiudadanoPolicy`, `HistoriaSocialPolicy`, `InscripcionSesionPolicy`) quedaron fuera.

**Demo**
- `demo:load` crea prescripciones sin inscripción ni aforo: pasar por `PrescripcionService::crear()`.
- Purga por etiqueta (`TEST_CIAM`): orden de borrado, soft/hard delete, pivotes no registrados, `inscripciones_sesion`.
- **Prescripciones históricas de `aux1.ciam` en «Prueba CIAM»** (2026-12-01): las 10 ciudadanas de participantes en actividades conservan en la BD compartida las prescripciones que hizo `aux1.ciam` cuando tenía `intervencion`; el YAML ya las asigna a `ts3.ciam`, pero la carga es idempotente y no las rehace. Para igualarlas habría que retirarlas y volver a cargar el mundo (DS-2026-12-01-20).

**Encuestas**
- **Revisión del cuestionario tras el despliegue** (2026-12-11) · Encuestas. Con las primeras recogidas reales, revisar con los centros las preguntas y la escala de la versión 1, y publicar una versión 2 si hace falta (romper la serie se avisa al publicar).
- **Comunicación clara: versión en lectura fácil** (2026-12-11) · Encuestas. Una hoja en lectura fácil de la misma versión, sin cambiar las preguntas para no romper la serie.

**Otros**
- **Pilotaje de la SSM (matriz de autosuficiencia)** (2026-12-20, I-02 del inventario retirado): decisión organizativa sobre adopción, pilotaje y formación; utilizar la configuración de fichas existente si se aprueba.
- **Tareas guiadas y evolución de requisitos de acción:** diseñar las tareas guiadas (§2 de `docs/propuesta-requisitos-y-tareas-guiadas.md`, incluidos pasos, versionado y relación con el contexto); evaluar extensiones de requisitos de acción sobre la v1 ya implementada según `docs/modulo-requisitos.md`. No reabrir decisiones ya especificadas por la v1.
- Licencias de las escalas Zarit ZBI y GDS de Yesavage (`modulo-escala.md` §8).
- Adaptador real de la BDC: decidir si hace falta ahora que el callejero da los códigos en Madrid.

- **Configuración del CIAM, lo que queda** (2026-12-13) · CIAM:
  - la CMGB-Interseccional está cargada **inactiva**: falta decidir sus módulos opcionales y activarla, y recomendarla en el PIA de malestares (el seeder la salta mientras esté inactiva);
  - la RVD-BCN no se siembra (instrucción);
  - faltan en el repositorio `docs/analisis-documentos-ciam-2026-12.md` y `docs/plan-demo-ciam-2026-12-21.md` (DS-2026-12-13-03, 4): el guion operativo ya existe (`docs/guion-demo-ciam-2026-12-21.md`), pero no se ha podido contrastar con el §4.2 del plan original;
  - la aplicación no registra asistencia a las sesiones (F6-6): la demo la sustituye por la inscripción en sesiones celebradas.

- **Paquete municipal: actualizar lo ya cargado** (2026-12-15) · Municipios (DS-2026-12-14-15). Hoy `vida:municipio:cargar` solo crea lo que falta y lista como «distinto del paquete» lo que no coincide, sin tocarlo. Cuando haga falta llevar a una instalación los cambios de una versión nueva del paquete en registros existentes: guardar el hash de cada registro al cargarlo (en `municipio_paquete_codigos` o en una tabla parecida) y, en la carga siguiente, actualizar solo los registros cuyo hash no ha cambiado, es decir, los que el administrador no ha tocado; los tocados siguen saliendo como «distintos». Francisco decidió el 15 dic quedarse de momento con «solo crear»: lo que viene (los CIAM de abril) son altas.

- **Tarjeta del profesional al mostrar su nombre** (2026-12-17) · UI, «después de la demo» (la de la semana del 21 dic). Un componente Livewire reutilizable que, donde la pantalla muestra el nombre de un profesional, lo pinte con información sobre él. La idea de Francisco es un tooltip con el nombre, la categoría profesional y el centro en el que trabaja. Antes de aplicarlo hay que revisar todo el código de UI (vistas Blade, componentes Livewire, Filament) para decidir dónde tiene sentido y dónde no: por ejemplo, no hace falta cuando el director de un centro está eligiendo a sus profesionales para que participen en una actividad. El resultado de la revisión (la lista de pantallas donde sí y donde no) va con la propuesta antes de implementar.

- **Anonimización: sustituir el «distrito proxy» por el distrito o barrio reales** (2026-12-18) · Anonimización (Francisco, 18 dic). Hoy `distrito_proxy` son los tres primeros dígitos del código postal, que valen "280" en toda la ciudad de Madrid y no generalizan nada. `docs/anonimizacion.md` ya dice que hay que usar el distrito o el barrio reales, obtenidos por geocodificación o a partir de la sección censal (`distrito_codigo`, `barrio_codigo`, `seccion_censal_codigo`). Falta llevarlo al código: `app/Services/Api/AnonimizadorService.php` (`generalizarDistritoProxy`), `app/Services/Api/ValidadorKAnonimato.php`, los seeders, factories y tests de anonimización, y actualizar `docs/tests-anonimizacion.md` §2.5.

## 3.2 Versión 2.0 — funcionalidades nuevas

- **Página de documentación técnica** (2026-12-13; notas de UI del 20 dic) · Portada: [manual de usuario](docs/manual-usuario/README.md) y [manual de administración](docs/manual-administracion/README.md) (borradores vivos ya iniciados; las guías rápidas podrán enlazar a los capítulos sin duplicarlos), referencia de la API, sistema de diseño y arquitectura y despliegue, enlazados desde la portada mediante `vida.portada.documentacion` (`config/vida.php`). Puede llevar ilustraciones (P10). Origen: rediseño de la portada, 13 dic 2026.
- **Tipografía servida en local** (2026-12-13) · UI: Source Sans 3 está declarada en el CSS pero no se sirve (se ve la fuente del sistema) y Source Serif 4 tampoco existe; la portada usa la del cuerpo en negrita (DS-2026-12-13-01). Decidir si se sirven en local (sin CDN) para toda la aplicación.

- **Integraciones:** Cita Previa (contrato, mapeo de servicios, reconciliación, canales de cita por tipo de centro; `modulo-citas.md` §11); gestor de expedientes (endpoint de avisos sobre `SolicitudPrestacionService::procesarAviso()`); proveedores para el inicio efectivo; directorio corporativo si no entra en la 1.0.
  - **Importación periódica de ficheros de proveedores externos** (2026-12-20, principios §§2.2 y 5 anteriores): definir el contrato de importación, matching con ciudadanos, resolución manual de conflictos y registro de actividad. Es distinta de la integración con proveedores para inicio efectivo de prestaciones; reutilizar el motor de matching existente.
  - **RRHH** (2026-12-20, A-03 del inventario retirado): integrar las excepciones horarias una vez identificado el sistema de RRHH del municipio adoptante (`ExcepcionProfesional.origen = api_rrhh`).
  - **Videollamada** (2026-12-20, INT-02): decidir proveedor e integración al abordar ese canal de atención.
  - **HSU de la Comunidad de Madrid** (2026-12-20, INT-03): integración condicionada al convenio; definir capacidades, ámbitos de acceso y usuario actuante siguiendo el marco de integraciones cuando se apruebe.
  - **Autenticación para otros municipios** (2026-12-20, INT-04): concretar las opciones de autenticación y directorio de cada administración, diferenciando las capacidades generales de VIDA de los conectores específicos.
  - **VIOMAD** (2026-12-20, INT-05): no abordar su integración sin la base legal y la EIPD o el instrumento que las cubra; es un requisito previo de esa integración, no un bloqueante de la 1.0.
  - **Scopes de API** (2026-12-20, INT-06): concretar los permisos y niveles de acceso por cliente y capacidad cuando se identifiquen los primeros integradores, en el marco de `docs/api.md` y `docs/marco-integraciones.md` (este último pendiente de aprobar).
- **Comunicaciones con el ciudadano:** canal oficial bidireccional (carpeta ciudadana, SMS, correo), avisos y recordatorios de cita con la etiqueta pública del tipo; portal del ciudadano (CSV, representantes); remisión a otras administraciones. Se apoya en el módulo `Comunicaciones` (cierre de la 1.0, fase 4). Además (2026-12-09): preferencias de canal y consentimiento del ciudadano, al llegar el primer envío real (P9e); adaptador real de SMS (preguntar a IAM por la plataforma corporativa); adaptador real de WhatsApp (exige plantillas aprobadas por Meta y la aceptación de la persona; consultar antes a la DPD).
- **Notificaciones formales (Ley 39/2015)** (2026-12-09) · Comunicaciones / Prestaciones. VIDA no gestiona expedientes administrativos, pero algunas comunicaciones al ciudadano deberían ser notificaciones formales, con acuse y efectos jurídicos (arts. 40 a 46 de la Ley 39/2015): por ejemplo, la concesión o denegación de una prestación. Hoy en Madrid no se hace así y lo comunica el trabajador social a mano; hacerlo daría fiabilidad y le quitaría trabajo. Valorar la integración con la plataforma de notificaciones del Ayuntamiento (sede electrónica, Carpeta Ciudadana) o de la AGE (Notific@), a través del gestor de expedientes o directamente mientras no exista. El módulo `Comunicaciones` solo envía avisos (P9f): una notificación formal sería un tipo distinto, con su propio circuito.
- **Analítica y cuadro de mandos:** carga por UO, demanda, prestaciones, indicadores de citas (`cita_eventos`) y de prestaciones, cofinanciación e HSU. BigQuery tendrá que descifrar en la aplicación (`fichas.datos` va cifrado).
  - **Exportación de las encuestas de satisfacción** (2026-12-10) · Encuestas. Pendiente de la exportación al datalake de analítica (DS-2026-12-10-01, D1): respuestas e ítems (una fila por respuesta y por ítem, ordenadas por centro, periodo e id), contexto vacío si un centro y mes tiene menos de N respuestas con la misma prestación o actividad (`encuestas.umbral_minimo`, 5), folios por centro y mes sin códigos, versiones y preguntas. Nunca `encuesta_grabaciones_diarias` ni `encuesta_impresiones`. Es el paso 7 y el grupo G de la instrucción de encuestas.
- **Canal de autorrelleno de las encuestas de satisfacción (portal)** (2026-12-11) · Encuestas. La persona responde ella misma desde el portal del ciudadano o un enlace, sin papel ni grabación; mantiene el anonimato (sin vínculo con la persona ni con el folio). Depende del portal del ciudadano.
- **Datos abiertos y extracciones anonimizadas:** valor K por perfil, exclusión de colectivos protegidos (VVG, PSH), generalización de la ubicación de las PSH y validación formal del k-anonimato por el DPD (bloqueante solo para activar `datos_abiertos`). Sandbox de API cuando haya un integrador real.
- **Asignación avanzada** (`modulo-asignacion.md` §11): PSH por coordenadas de pernocta y equipos de calle, zonas por profesional, cambio a petición y cupos, fórmulas mixtas, revisión de secciones censales y reasignación por NDP.
- **Seguridad avanzada:** alertas por patrones anómalos de acceso; exportación a SIEM.
- **Precisar alcance de protección especial y urgencias** (2026-12-20) · Ciudadanía / Autorización. La especificación inicial mencionaba menores y preautorización de servicios de urgencia; la política de consulta externa consultada (`CiudadanoPolicy::consultaExternaPermitida`) exige indicador de protección y aprobación vigente si procede. Revisar los criterios de marcado y el régimen de urgencias frente a RN-17 a RN-19, sin asumir que todos los menores se marcan automáticamente ni que exista un bypass por servicio; decisión explícita antes de cambiar permisos. Ver `docs/principios-vida360.md` §3.7 y `docs/modulo-usuarios-permisos.md` §3. No cambiar durante la congelación.
- **Consentimientos: anulación por el autor el mismo día** (2026-12-20) · Autorización. DS-2026-12-12-01 y DS-2026-12-20-02 mantienen la regla de anulación por el autor el mismo día sin permiso adicional de revisión. La policy actual exige `revisar()`, por lo que consulta básica, que puede generar, no puede anular lo suyo. Tras la demo, acotar la corrección a esa discrepancia, preservando ámbito, acceso y restricciones de reservados; verificar positivos y negativos (autor, mismo día, persona fuera de ámbito/protegida, consentimiento reservado, otros autores). No cambiar código durante la congelación.
- **Credenciales históricas de demo** (2026-12-20) · seguridad. Se retiró la columna de contraseñas de la copia vigente de la instrucción histórica (PD-2026-12-14-01; DS-2026-12-20-03). Esto no borra el historial Git ni invalida cuentas. El responsable debe comprobar la recarga limpia/rotación de cualquier credencial que siga vigente y decidir si requiere saneamiento del historial. No cambiar cuentas ni historial durante esta revisión.
- **Cobertura de cifrado de datos personales** (2026-12-20) · Ciudadanía / seguridad. Contrastar el requisito de cifrado de `AGENTS.md` y principio 4.10 con los datos persistidos, incluidos atributos de dirección estructurada, coordenadas, alias, sexo e indicadores de protección y sus copias/índices. Identificar qué se cifra y qué no, justificar las necesidades funcionales de búsqueda y ámbito, y aprobar expresamente cualquier excepción o medida alternativa antes de implementar. La descripción de los casts actuales no acredita la cobertura completa. No cambiar durante la congelación.
- **IA** (principio 3.10: asiste, nunca decide; principio 3.11: análisis de sesgo): asistente conversacional con los permisos del profesional y log de consultas; propuesta de cuadrantes a partir de la demanda histórica (A-07 del inventario retirado: cuando haya datos históricos suficientes; se contemplaba al menos un año de producción).
  - **RAG para el SIA** (2026-12-20, T-04): evaluar la incorporación opcional del asistente de consulta al catálogo de prestaciones.
  - **Asistencia durante la entrevista** (2026-12-20, I-03): valorar sugerencias de preguntas y estructura de fichas cuando el flujo base esté consolidado, sin sustituir el criterio profesional.
  - **Transcripción de audio** (2026-12-20, I-04): se descartó como flujo estándar por el posible efecto inhibidor, la dificultad del consentimiento en contextos de vulnerabilidad, las diferencias de lenguaje y el coste de mantenimiento. Solo reconsiderar como opción voluntaria en tipos específicos de entrevista, tras la evaluación correspondiente.
  - **Metodología de evaluación de sesgo** (2026-12-20, T-05): definir criterios y procedimientos antes de introducir componentes de IA, conforme al principio 3.11.
- **Publicación de actividades y creación de sesiones en serie** (idea histórica de `docs/front/ui-guia-general.md` §9): comprobar la cobertura actual y valorar por separado la exportación a canales externos cuando exista acuerdo y un flujo de creación de varias sesiones si aún se necesita. No diseñar ni aprobar implementaciones en esta revisión.
- **Espacios:** conflictos de sala con bloqueo real y aforo de sala frente a inscritos.
- **Genograma** (bloqueado por `tipo_dinamica`, `fecha_fallecimiento` y nodos ligeros; `modulo-ciudadania.md` §8).
- **Protocolos estructurados** por tipo de centro.
- **Gestión presupuestaria de centros privados puros** (2026-12-20, C-03 del inventario retirado): coste por plaza contratada y distribución presupuestaria anual, condicionada a los procesos administrativos externos.
- **Editor de texto enriquecido** empaquetado con Vite (tablas, variables), sustituyendo el `contenteditable` con `execCommand`.

---

# 4. 🧹 MENORES

**Interfaz y textos**
- Fecha abreviada «14 mar. 2026» frente a «14 abr 2026» del design system: helper común o actualizar el design system.
- `ui:auditar` no detecta ternarios en `class="{{ }}"`; queda uno en `recursos-page.blade.php` (pasarlo a `Tono`).
- `abort(403, 'mensaje')` en informes, documentos, configuración de UO y equipo: pasar a `ActuacionNoPermitida` si alguno debe enseñar su motivo.
- Fichas de valoración del tipo: el formulario no distingue «todas» de «ninguna elegida».
- Colores por tipo de centro en la barra superior.
- Toasts en el backoffice Filament.
- «Aprobaciones» fuera del menú de Supervisión (decidido el 11 nov; reconsiderar si no la encuentran).

**Auditoría («Últimos accesos», usabilidad del 27 nov)**
- Una escritura puede dar varias filas (una valoración crea `Valoracion` y `Ficha`; cancelar una prescripción de sesión da de baja también la inscripción): el widget no las agrupa, igual que las consultas repetidas.
- En el detalle, los identificadores (plaza, plan, prestación…) no se traducen a nombres (`campos_ocultos`); resolverlos en `CambiosAuditoria` si hace falta.
- La unidad de convivencia se audita sin `ciudadano_id` (es de varias personas): sus cambios no salen en «Últimos accesos» de ningún miembro, solo en el visor de supervisión. Las citas y las asignaciones de referencia no pasan por `audits` (tienen historial propio); las cancelaciones anteriores al 27 nov no se reconstruyen.

**Lógica de borde**
- Bajas: la adscripción cerrada hoy sigue vigente hasta el final del día; las citas que bloquean la salida se cuentan desde hoy sin mirar la hora; «Repartir casos» puede llevar a otro centro si el supervisor tiene varios.
- Desactivar no deja entrada en `audits` (solo `desactivado_en`/`desactivado_por_id`); reactivar sí (`reactivacion`, 29 nov). Igualarlo si la auditoría de usuarios lo pide.
- Alerta a «supervisión de la UO» sin destinatarios si la persona con plaza no tiene historia.
- Vías con cifras («Cañada Real Sector 6») mal analizadas en texto libre (con el autocompletado van bien).
- Haversine en PHP en `PrescribirRecursoModal::opcionesDestino()`: PostGIS si hay más de 100 colecciones.
- R5 de bootstrap da por usada una clase que coincide con un nombre de vista o ruta.

**Catálogos a la espera de ficheros**
- `comun.pais` sin `equivalencias.ine` (con el fichero de IDA-Padrón entra Taiwán) y sin claves especiales OACI (`XXA`, `XXB`, `XXC`, `XXX`, `XKX`; falta el PDF del Doc 9303).
- `comun.idioma` sin lenguas de signos (`ssp` solo tiene código ISO 639-3).

**Documentos: vigilar**
- Coste de `inkcov` (6–14 s por PDF grande en 1 CPU): medir con uso real; opciones `-r36` o parar en la primera página con tinta.
- TF-DOC-ING-01 (fichero de 0 bytes): no se reproduce; anotar navegador si vuelve.

**Documentación**
- **Fuentes protegidas y límites de tests: automatización para Codex** (2026-12-20) · metodología. Las reglas de protección documental, DS/PD, staging selectivo de Git y tests acotados ya están incorporadas en `AGENTS.md` (fase 1 de la revisión documental). Pendiente evaluar cómo reforzarlas en Codex; los hooks `.claude/hooks/` no se presuponen efectivos allí. No alterar hooks ni workflows durante la congelación de código.
- `instrucciones-cli-mensajes.md`: «17:30 → 09:00 del día siguiente» es incorrecto; con 4 horas laborales son las 12:00 (T-HLS-04).

## 2026-12-14 — Municipios: `tipo_numeracion` de los centros del paquete de Madrid

El dataset de centros (`docs/referencia/madrid/centros/centros.yaml`) trae en `tipo_numeracion` los códigos del callejero del Ayuntamiento (`V` en 274 centros, `NUM` en 10, `T` en 3), y el enum `TipoNumeracion` solo admite `numero`, `sin_numero` y `km`. El cargador los deja fuera y los lista (tarea 2.3: no se traduce un valor del dataset). Está por decidir si se traducen en la conversión a columnas del proyecto (tarea 3.2) o si el enum gana esos valores.

## 2026-12-14 — Demo: reemplazo global de mundos pendiente

Fase 1 (22 dic): eliminado el truncado de `demo:reset` y retirada la acción en Filament. Los cinco mundos de formato histórico no se pueden cargar hasta la fase 2. Falta el reemplazo mediante una instantánea limpia conforme a [mundos.md](docs/mundos.md) §5.3 (fase 4) y la integración del backoffice (fase 5). Ver encargo de §2.2. Las UO propias de los mundos deberán quedar bajo la organización municipal según sus requisitos, sin crear raíces competidoras.

## 2026-12-15 — Demo: seeders de prueba del CIAM atados a Madrid

`AgendaCentroPruebaSeeder` y `ConsentimientosPruebaSeeder` (`database/seeders/Demo/`) son seeders sueltos de datos de prueba de staging. Buscan el «CIAM Puente de Vallecas» y el «Centro de Servicios Sociales Entrevías» por nombre, usan los correos `*.ciam@vida.local` y crean personas con `municipio = 'Madrid'`. La tarea 4.8 (CIAM-6) solo sacó al YAML lo del mundo «Prueba CIAM», que ya leía un YAML. Si se quiere que funcionen en otro municipio, habría que llevarlos a un mundo aditivo o darles un YAML propio. Integrar los seeders de prueba que correspondan en el motor de mundos en el encargo de §2.2; quedan pendientes de implementación.

## 2026-12-15 — Organización: cargos casados por nombre

`RolesSugeridosCargoSeeder` busca los cargos por nombre (`Cargo::where('nombre', …)`), y `DemoWorldBuilder` (L195 a L206) busca cargos y el tipo de relación con `LIKE` («%Trabajador%», «%Coordinador%», «%Auxiliar%Servicios%», «%Funcionario%»). Un municipio con otros nombres de cargo se queda sin sugerencias de rol y sin esos datos de demo. Anotado en la tarea 4.6 de la separación del municipio, sin cambiarlo. Una opción es casar por `slug`, que los cargos ya tienen.
