# BACKLOG — VIDA 360

Registro operativo único de ideas, mejoras, decisiones pendientes y deuda técnica. Los detalles de las decisiones de sesión (`DS-…`) y las propuestas documentales (`PD-…`) siguen en sus registros correspondientes; enlazar desde aquí los trabajos o decisiones aún pendientes.
Actualizar con fecha y contexto breve al añadir cada entrada. Lo cerrado se retira (queda en el CHANGELOG y en git).
**Reorganizado el 2026-11-27** en cuatro bloques; las entradas que trataban lo mismo se han fundido. La fecha entre paréntesis es la de la entrada más antigua fundida.

1. **Low hanging fruit** — impacto relevante con poco desarrollo (o sin desarrollo).
2. **Bloqueantes de la 1.0** — decisiones aplazadas y preparación de producción.
3. **Versión 1.x / 2.0** — evolución y funcionalidades nuevas.
4. **Menores** — ni urgentes ni importantes.

---

# 1. 🍒 LOW HANGING FRUIT

## 1.1 Seguridad y privacidad: cambios pequeños

- **Lista de informes del backoffice con personas protegidas** (2026-12-09) · Documentos. P4 del cierre de la 1.0 aplica la regla de la persona más restrictiva a la lista de documentos (`DocumentoResource::getEloquentQuery()` con `CiudadanoPolicy::protegidasNoVisibles()`). `InformeResource` no filtra: `adm_sistema` y la supervisión con `intervencion` ven en la lista el nombre de la persona protegida y la plantilla de sus informes, aunque no puedan abrirlos (`InformePolicy::view`). Aplicarle el mismo filtro por `informes.ciudadano_id` es un cambio pequeño; no se hizo porque P4 solo nombraba la lista de documentos. **Hecho el 2026-12-14** (tarea 1.3 de `docs/instrucciones-cli/grok/2026-12-calidad-informes-09-10-dic.md`): `InformeResource::getEloquentQuery()` filtra con `VisibilidadProtegidas`, TF-AUT-18.

## 1.2 Operación sin código (servidor y staging)

- **Ámbitos territoriales de staging** (2026-11-25): CSS Arganzuela y CSS Entrevías tienen adscripción por domicilio sin ámbito, y `ambitos_territoriales` está vacía. Configurarlos en `CentroResource` y reevaluar a las 74 personas con domicilio normalizado. Sin esto no se puede probar la asignación por domicilio.
- **Casos de `abogada.ciam`** (2026-11-25): la supervisión del CIAM Puente de Vallecas reparte HS 941–944 desde Supervisión → Asignaciones (si la abogada debe seguir, el TSR que los reciba le hace un encargo).
- **Activar el correo en staging** (2026-12-09) · Comunicaciones: rellenar `MAIL_*` con un SMTP de pruebas y `COMUNICACIONES_CORREO_ACTIVO=true` en el `.env` de staging, y comprobarlo con `php artisan comunicaciones:probar correo <dirección>`. Hasta entonces, la recuperación de contraseña sigue avisando a la supervisión y los avisos de correo quedan como `sin_canal`.
- **DNI de los profesionales de staging** (2026-12-03) · Documentos: rellenar el DNI de los 18 profesionales (Profesionales en el backoffice, o «Mi equipo»). Sin él, nadie puede subir un informe firmado (`DS-2026-12-03-04`).
- **Clave de documentos en fichero en staging** (2026-12-03) · Documentos: crear `/etc/vida/clave-documentos` (necesita `sudo`).
- **Guion y resultados de staging al repositorio** (2026-12-09): subir `docs/guion-pruebas-staging-2026-11.md` y `docs/resultados-staging-ronda1-2026-11-23.md` para completar la lista de la ronda 2 (2.3).
- **Segundo `adm_sistema`** (2026-12-09) · Usuarios: nombrarlo, para que alguien resuelva las asignaciones del primero (caso #41) y la vigilancia no dependa de una sola persona.
- **Confirmar en los logs la pantalla en negro del 10 dic** (2026-12-10) · CI/CD: mirar `storage/logs/laravel-2026-12-10.log` y el log de errores de nginx entre las 12:49 y las 12:50 (hora de Madrid). Si confirman que fue el despliegue de `9a18535f`, ya está resuelto (despliegue con mantenimiento y sin despliegue para cambios de documentación). Si es otra cosa, se abre como fallo de la inscripción en actividades.
- **Prestación de derivación al PIA** (2026-11-18): `DER-PIA` no existe en staging (confirmado el 28 nov: no hay ninguna prestación de derivación, ni retirada); configurar una en Filament para probar la derivación.


## 1.3 Funcionalidad pequeña con mucho uso

- **Ajuste del cuadrante pendiente tras reprogramar la cita** (2026-12-03, Agenda): un ajuste de la supervisión no se aplica el día en que choca con una cita confirmada. Cuando esa cita se reprograma o se cancela, el ajuste no se aplica solo: hay que volver a guardar un ajuste o regenerar. Se podría aplicar en `CitacionService` al liberar el hueco.
- **Retirar `horario_centro_tipo_slot`** (2026-12-03, Agenda/Centro): desde la rejilla única (fase 5, paso 2) los tipos de slot están en el tipo de centro (`tipo_centro_tipo_slot`), y la tabla del horario ya no se lee. Hay que borrarla en una migración posterior, cuando staging lleve un tiempo sin ella.
- **Retirar `horarios_centro.modo_agenda`** (2026-12-09, Agenda): desde P1 del cierre de la 1.0 el modo de agenda lo manda el tipo de centro (`tipos_centro.modo_agenda`) y la columna del horario ya no se lee ni se edita. Borrarla en una migración posterior, junto con su `@property`, el `modo_agenda` de `HorarioCentroFactory`/`AgendaSeeder` y los tests que la siguen rellenando al crear horarios.
- **Comprobar el DNI o NIE tecleado** (2026-12-03, Ciudadanía): hoy `NormalizadorCiudadano::documento()` solo normaliza el formato (mayúsculas, sin espacios ni guiones) y no comprueba nada. Validar la letra de control del DNI (número módulo 23) y del NIE (X/Y/Z → 0/1/2 y la misma letra) en el alta y la edición de la persona y en la búsqueda por documento, con un mensaje claro si no cuadra. Una sola regla de validación reutilizable para Livewire, Filament y los servicios; el pasaporte no se comprueba. **Ya existe la regla:** `Modules\Usuarios\Rules\DniNie` (fase 6, B18, para el DNI del profesional), que se puede reutilizar o mover a un sitio común.

- **Objetivos específicos sin generales en el catálogo** (2026-12-13, Intervención): el modal «Añadir objetivo» del plan (`plan/objetivos*.blade.php`) solo lista los específicos derivados de las fichas del diagnóstico si el tipo tiene también objetivos generales en el catálogo; si solo tiene específicos, enseña el mensaje de catálogo vacío. Visto al escribir TF-PFE-08. Afecta a los tipos de plan del CIAM si se configuran solo con específicos.

- **Proteger al abrir un PIA de violencia de género** (2026-12-13) · Intervención/Ciudadanía: abrir un PIA del CIAM no marca a la persona como protegida; hay que hacerlo a mano desde la ficha. Decidir si un tipo de plan debe poder «proteger al abrir» (sería código y una decisión de producto).

- **Recursos prescritos desde el plan, en la página del plan** (2026-12-17, Intervención): `PlanPage` no muestra lo prescrito desde ese plan (`prescripciones.plan_intervencion_id`); solo se ve en la banda «Recursos prescritos» de la Historia Social y, las sesiones, en el bloque «Actividades» de la ficha. En el ensayo de la demo del CIAM no se encontraba el grupo de Inés desde su PIA. Un bloque de solo lectura con lo prescrito y su estado, reutilizando el resumen de `PrescripcionesHistoria`.

- **Encabezados de página** (2026-12-17, superficie operativa): unos 30 `h1` llevan la clase de otro encabezado (`h1 class="h4"`, `"h5"`…); en la ficha se cambió a `fs-4` con «Volver a la persona». Decidir el tamaño del título de página (¿`$h1-font-size` en `_bootstrap-overrides.scss`?) y aplicarlo a todos. La Historia Social y el plan no tienen `h1`: el nombre de la persona va en un `div` del resumen compartido.

- **Entorno de demo, segunda versión** (2026-12-17, datos de demo): partir de los seeders comunes y los de Madrid, con la asignación de centro de las personas por ámbito geográfico (domicilio, sección censal) y no a mano como en «Prueba CIAM» (Lucía Moreno al CSS Entrevías), porque los datos territoriales de staging no sirven.

## 1.4 Calidad de código, tests y rendimiento

**Hallazgos de calidad del 9 y 10 de diciembre** (2026-12-10) · transversal. Instrucciones para Claude CLI en `docs/instrucciones-cli/grok/2026-12-calidad-informes-09-10-dic.md`, de mayor a menor gravedad: (1) la regla de personas protegidas en un solo sitio, con test de paridad con `CiudadanoPolicy::view()`, aplicada a `InformeResource` y a los listados que el inventario encuentre (alta); (2) docblocks huérfanos y comentarios obsoletos, con `TF-QC-32` y `TF-QC-33` que no dependen de frases (media); (3) `VigilanciaSistema` en una clase por comprobación, con la de centros sobre `MotivoCuadranteVacio` (media-baja); (4) canales de la cita desde `CanalCitaEvento` (baja); (5) tres asperezas de Comunicaciones (baja); (6) los scripts de la limpieza de comentarios, si existen (baja). Fuera: `DS-2026-12-08-01`, decidida por Francisco el 10 dic 2026 («OK a todas»); va en la instrucción `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md` (entrada siguiente). **Hecho el 2026-12-14**: (1) de `b1acccbe` a `36ba8694`; (2) `536c90bf` y `65889cf9`; (3) de `fec14758` a `a1aca29e` (con la corrección `ad355018`; DS-2026-12-14-03, la fecha de hoy en la vigilancia de centros, aplicada y pendiente de que Francisco la confirme); (4) `bdbd2ab9` y `a23603b1`; (5) `9c197406`, `f623812b`, `815ffad3` y `5cb01d67`; (6) los scripts se perdieron, anotado en el CHANGELOG (`51bbfb88`).

**Comentarios pendientes de las DS del 8 y 9 de diciembre** (2026-12-10) · transversal. Francisco contestó «OK a todas» a `DS-2026-12-08-01` y `DS-2026-12-09-01` a `06`. Instrucciones para Claude CLI en `docs/instrucciones-cli/grok/2026-12-comentarios-ds-08-09.md`: reescribir los comentarios que ya no dicen lo que hace el código (motivos falsos de los merge tags a «—», comentarios que hablan de roles en vez de la policy y el ámbito, «primera UO del supervisor»…) y el mensaje de `UnauthorizedException::noEsSupervisor()`. Solo comentarios y ese texto, sin cambio de conducta. Se hace después de los hallazgos de calidad del 9 y 10 de diciembre. **Hecho el 2026-12-14**, de `2cd626e6` a `23126863` (un commit por DS; también el mensaje de `uoAjena()`, y la cabecera de `InformeResource` por la DS-2026-12-14-04). Siguen aquí los dos pendientes de abajo.

**Pendientes que salen de esas DS** (2026-12-10):
- **Código muerto: `RegistroAtencion::crearDesdeOrigen()`** (`vida/Modules/Atencion/app/Models/RegistroAtencion.php`) · Atención. Fuera de su test (`TF-AT-05`, `vida/Modules/Atencion/tests/Feature/RegistroAtencionTest.php`) no lo llama nadie (`DS-2026-12-09-05`). Confirmar que es código muerto y retirarlo con su test. Tarea aparte de la instrucción de comentarios, que solo corrige su docblock.
- **Texto de pantalla «hasta que el módulo de Agenda esté disponible»** (`vida/app/Filament/Resources/ConfiguracionHorarioLaboralResource.php:48`, descripción de la sección «Horario laboral por defecto») · backoffice. Agenda existe; corregir el texto que ve el usuario (`DS-2026-12-09-06`). No es un comentario, así que no entra en la instrucción de comentarios.

**Variables automáticas de los informes atadas a las escalas de mayores** (2026-12-14) · Documentos. `ResolverFuentesInforme` (`Modules/Documentos/app/Services/ResolverFuentesInforme.php` L218–220) lee el último pase de `barthel`, `pfeiffer_spmsq` y `lawton_brody` por su código para las variables del informe. Es lógica atada a tipos concretos (RN-PFE-01). La ha encontrado el nuevo recorrido de `SinLogicaEspecificaTest` (tarea 8 de las correcciones 11-14) y está en su lista de excepciones con fecha. Propuesta: que las variables de escala salgan de la configuración, por ejemplo de las escalas que marque la plantilla o el tipo de plan. Al arreglarlo, quitar la excepción.

**Correcciones de los informes de calidad del 11 al 14 de diciembre** (2026-12-14) · transversal. Francisco pidió instrucciones para corregir lo detectado desde el 9 dic; las encuestas empezaron el 10 dic, y los informes del 9 y 10 ya tienen la suya, así que esta cubre del 11 al 14 dic. Instrucciones para Claude CLI en `docs/instrucciones-cli/grok/2026-12-correcciones-informes-11-14.md`, de mayor a menor gravedad: (1) **contraseñas de usuarios fuera del repositorio (alta, va la primera)**, rehecha el 14 dic con la decisión de Francisco: las contraseñas viven en un fichero local que git ignora (`credenciales-demo.json`, con plantilla `credenciales-demo.example.json`); los constructores de mundos las leen de ahí y, si falta alguna, la generan y la guardan; ninguna contraseña por defecto en el código (la de los constructores de mundos, las de `UsuariosSeeder` y el patrón de `demo_ciam.yaml`); `UsuariosSeeder` se sustituye por el comando `vida:crear-admin`; los constructores de mundos se niegan en producción y la página de Filament `DemoWorldsPage` queda oculta e inaccesible allí; test de arquitectura que lo vigila. Francisco hará una **recarga limpia de los datos**: después, las contraseñas antiguas del historial dejan de servir. El historial de git no se reescribe; (2) «historia vigente» y bypass de ámbito de Consentimientos en un solo sitio (media); (3) el enganche de requisitos de los siete servicios en `VerificadorRequisitos::ejecutar()`, y una persona dada de baja ya no supera la verificación (media); (4) pendientes de consentimientos filtrados antes del límite de 200 (media); (5) documento del plan con domicilio y número de página (media); (6) a (8) el componente de requisitos sin consultas, `ConsentimientosPersona` partida y `SinLogicaEspecificaTest` sobre todo el código (media-baja); (9) coste de consultas de la ficha, la custodia y los instrumentos del plan (baja-media); (10) a (14) lógica en vistas, Padrón, Encuestas, `generarAlguno` y `RelacionesPersona` (baja). Va **después** de las dos instrucciones del 10 dic (calidad 9 y 10, comentarios de las DS), salvo la tarea 1, que va la primera. **Tarea 1 hecha el 14 dic** (commits 1.1 a 1.6). Queda de ella: `Demo\EncuestasPruebaSeeder` busca `admin@vida.local`, que tras la recarga limpia hay que crear con `vida:crear-admin` antes de lanzarlo; las PD-2026-12-14-01 y 02 se consolidaron el 20 dic (la cautela sobre credenciales históricas sigue registrada más abajo). **Tareas 2 a 14 hechas el 2026-12-14**, de `42fba769` a `4e78cdd2`, con «Calidad de código» en verde (run 49377025077 sobre `4e78cdd2`):
  - (2) `42fba769` y `d89455cb` (DS-2026-12-14-05);
  - (3) de `d26a7fd8` a `30b28541`. Siguen sin `ejecutar()`, anotados, `CitacionService::marcarRequisitosPendientes` y los `withoutGlobalScopes()` de `FichaPolicy`, `DerivacionesPlan`, `DetalleAccesoDrawer` y `AccesosRecientes`;
  - (4) `cc540a74`;
  - (5) de `cdd85dc3` a `f1630d15`;
  - (6) `61d8482e` y `20180e9b`;
  - (7) de `ec63a778` a `29a8e73e` (DS-2026-12-14-06);
  - (8) `1901fb24`, con la excepción de `ResolverFuentesInforme.php` anotada abajo;
  - (9) `879d0f9f`, `c77ce858`, `537c761e` y `34f9a165`;
  - (10) `538c6267` y `ac0b4cfd`;
  - (11) de `fd2c105d` a `5ab227c1`;
  - (12) `01f0363e` y `324f7551`;
  - (13) `2d6ef194`;
  - (14) `4e78cdd2`.

  Abiertas y pendientes de Francisco: **DS-2026-12-14-07** (en la Historia Social, ¿el botón del Padrón exige además `gestionarConvivencia`?; se dejan las dos reglas, como hoy) y **DS-2026-12-14-08** (qué umbral sustituye al 0.85 del conviviente del Padrón; sigue como constante con nombre).

**Separar lo de Madrid del núcleo** (2026-12-14) · transversal. Francisco decidió el 14 dic la instalación en tres pasos: seeders generales sin datos municipales y un único `adm_sistema` (`vida:crear-admin`); paquete municipal en `vida/database/municipios/<slug>/` (manifiesto `municipio.yaml`, YAML para la estructura y CSV para los datos oficiales) con `vida:municipio:validar` y `vida:municipio:cargar`, explícitos e idempotentes; mundos solo fuera de producción que declaran su paquete y se niegan sin él. Todo lo municipal, por configuración. Sale de la auditoría de dependencias de Madrid del 14 dic (46 hallazgos: 9 bloquean otro municipio). Instrucciones para Claude CLI en `docs/instrucciones-cli/grok/2026-12-separacion-municipio-madrid.md`, por fases, y cada una deja `master` funcionando: (1) los datos de Madrid fuera de las migraciones (TER-1: la migración `2026_09_30_100003` queda vacía, sin borrarla) y de `DatosInicialesSeeder` (7 seeders mixtos y 2 municipales a un `MadridSeeder` provisional y explícito; la Guía de prestaciones fuera de `docs/`; fallos silenciosos que avisan o fallan); (2) el paquete `municipios/madrid/`, sus comandos, `vida:municipio:estado`, la identidad del municipio en configuración con el merge tag `{{municipio}}`, los mundos que declaran su paquete y un test de equivalencia con la instalación de hoy; (3) fuera el `28079` del código (`SeccionCensal`, `CargaUnidadesTerritoriales`, importador del callejero), geocodificador y código postal por municipio, `callejero:importar` solo con importador, y test de arquitectura; (4) molestos y cosméticos (configuración del CIAM, conector ePob, esquema de barrios…). Tests `TF-MUN-01` a `27`. **Decisiones de Francisco del 14 dic 2026**, ya recogidas en la instrucción: (D1) los centros concretos y todas las UO de Madrid van en el paquete (YAML o CSV) y el paquete crea los centros, incluido «CIAM Puente de Vallecas»; Claude CLI prepara la estructura con los centros y UO que ya hay en el repositorio, sin inventar ninguno, el validador acepta un paquete parcial, y el dataset (97 UO y 290 centros, con un tipo de centro nuevo para los Centros Municipales de Mayores, tarea 2.10, y dos tipos de UO nuevos, Coordinación General y Servicio, tarea 2.11) lo preparó ZXBot, lo revisó Francisco y está en `docs/referencia/madrid/` (CIAM Puente de Vallecas abre el 15 dic 2026 y el resto de CIAM en abril; los Espacios de Igualdad y los 3 Puntos Municipales del Observatorio Regional de VG quedan fuera, a extinguir según Francisco); (D2) el responsable del tratamiento está pendiente de resolver en el Ayuntamiento; mientras dure el desarrollo, las pruebas y la demo, claves de configuración del paquete con los textos genéricos «Dirección General responsable del tratamiento» y «Delegado de Protección de Datos», cambiables sin tocar código; (D3) la configuración del CIAM es dato de producción de Madrid y va al paquete (tarea 2.9, antes 4.1), sin tratar el CIAM como un servicio especial. **15 dic 2026 (D5):** Francisco dio la RPT del Área y sus reglas: la estructura completa del Área (Coordinación, 6 DG, 9 SG, 7 Servicios y 30 Departamentos; eran 34 antes de que Francisco confirmara que salen 4 Departamentos de apoyo a la gestión) entra en el dataset con el **código numérico de la RPT como identificador** (la UO se reconoce por código, no por nombre; el nombre solo es transitorio para lo que ya existe en staging), los Servicios de Coordinación Jurídico Administrativa quedan fuera, el Departamento de Atención Primaria es el 10002059 y los CIAM cuelgan de la DG de Igualdad (cambio previsible en la RPT); hay que volver a copiar el dataset a `vida/database/municipios/madrid/` (tarea 2.11, `TF-MUN-27`). Va **después** de la tarea 1 de `2026-12-correcciones-informes-11-14.md` (contraseñas, `vida:crear-admin`, `DemoWorldsPage` oculta en producción), que presupone, y corrige su punto 1, que daba los datos de Madrid por seeders base. Nada se ejecuta contra staging: allí Francisco lanzará una vez `vida:municipio:cargar madrid`, que no cambia nada.
- **Fase 1 hecha (14 dic 2026)**: `3c042068` (instantánea, paso 0), `130a047b` (1.1), `e1b45d6c` (1.2), `c3802e35` (1.3), `13afee52` (1.4), `112a3618` (1.5). Abiertas: DS-2026-12-14-09 a 12. La PD-2026-12-14-04 se resolvió el 20 dic conservando el JSON original como referencia no operativa (DS-2026-12-20-04; mapa documental). La PD-2026-12-14-03 del runbook y sus posteriores se consolidaron el 20 dic. El estado actual y el diseño aprobado se documentan en `decisiones-tecnicas.md` §20.

**Retirada de la protección especial por quien la marcó** (2026-12-17) · Ciudadanía (autorización, B11). El informe de calidad del 17 dic (hallazgo 1, gravedad alta) detectó que, desde `48437d73` (DS-2026-12-16-02), quien hizo la última marca puede retirarla sin más comprobación. Francisco decidió el 17 dic que quien la marcó solo la retira si sigue con el rol de intervención (`historia.acceder`), sigue adscrita al centro guardado en la marca y es responsable o participante del plan más reciente de la persona en ese centro, abierto o cerrado; si no, solo la supervisión adscrita a ese centro. Instrucciones para Claude CLI en `docs/instrucciones-cli/grok/2026-12-retirada-proteccion.md`: la regla en `CiudadanoPolicy::desmarcarProtegida()`, tests `TF-BLQ-65` a `TF-BLQ-71`, ajuste de `TF-BLQ-27 bis`, PD para `docs/modulo-ciudadania.md` §6.3 y nota en DS-2026-12-16-02.
- **Hecho (17 dic 2026)**: `6452a457` (policy) y `1d47e7fb` (TF-BLQ-65 a 72, también el 72 de los participantes retirados, y TF-BLQ-27 bis ajustado); PD-2026-12-17-01 y nota en DS-2026-12-16-02. Abierta DS-2026-12-17-01 (marca sin centro de una persona sin historia, y planes antiguos sin `centro_id`).

**Correcciones del informe de calidad del 25 de diciembre** (2026-12-25) · Mundos de demo e instantáneas. Instrucciones Grok en `docs/instrucciones-cli/grok/2026-12-correcciones-informe-25-dic.md`. Hecho y publicado en `0f80bba2` (registro seguro de excepciones, `/up`, vista limitada a 50 y TF-MDO-10–17), `8f998f4b` (colaboradores inyectados para instantáneas, identidad de conexión y escritura JSON compartidas, limpieza de `$preparadas`, PHPDoc) y `e4f1b338` (DS-2026-12-25-01). Pasaron las pruebas indicadas en CHANGELOG, Pint, PHPStan acotado, Calidad 51862518802 y CI/CD 51862518692. Seguridad 51862518806 falla solo en composer audit por avisos de dependencias de terceros; los demás jobs pasan. PD-2026-12-23-03 continúa abierta para la documentación protegida. La purga no pertenece a esta instrucción y queda como trabajo posterior conforme a DS-2026-12-25-01.

- **Retención de control de mundos** (DS-2026-12-25-01): implementar una tarea explícita de purga que conserve resultados terminales 90 días y solicitudes terminales 30 días; no purgar solicitudes `pendiente`/`en_curso` ni puntos de recuperación. No está implementada.

**Correcciones del informe de calidad del 26 de diciembre** (2026-12-26) · Mundos de demo e instantáneas. El informe de calidad del 26 dic revisó `b4b095a0`, `0f80bba2` y `8f998f4b` (correcciones de la suite nocturna y del informe del 25 dic). Instrucciones para Codex en `docs/instrucciones-cli/grok/2026-12-correcciones-informe-26-dic.md`, de mayor a menor gravedad: (1) `SolicitudesMundos::esRechazoPrevisible()` clasifica por 40 prefijos de texto y, junto con la exclusión de toda `InstantaneaException`, deja sin registrar en el log fallos operativos y técnicos (compensación de la carga o de la custodia, pérdida de la exclusión, `pg_dump`, `psql`, `tar`…): sustituirla por una excepción de dominio para los rechazos previsibles y separar los fallos técnicos de instantáneas (media); (2) `DemoWorldsPage::$estadoOperaciones` no se invalida tras `solicitar()`, así que la respuesta de la acción no muestra la solicitud nueva ni la página ocupada: invalidarla en `finally` y probarlo con una acción real de Filament (media); (3) `mensajeSeguro()` duplicado en `DemoWorldsPage` y `SolicitudesMundos`, con textos de sustitución distintos que hay que conservar: dejarlo en un solo sitio (baja); (4) 9 métodos privados pasamanos en `GestorInstantaneas`, conservando sus comentarios útiles en los colaboradores y sin tocar los métodos públicos que delegan (baja). Tests `TF-MDO-18` a `TF-MDO-21`.

Implementación completada y publicada el 26 dic en `92068c8e`, `ea328812` y `74a3f272`: excepciones tipadas y clasificación por cadena de causas, registro de fallos inesperados, saneo central, invalidación de caché, nueve pasamanos retirados y comentarios transferidos. DS-2026-12-26-01 aplicada con OpenSpout 4.33.1, `eloquent-power-joins` 4.4.1 y Carbon 3.17.0 en `composer.lock`; `composer audit` limpio. Seguridad 51946094363, Calidad 51946094368 y CI/CD 51946094329 en verde. GitHub mostró en el push 2 alertas agregadas (1 moderada, 1 baja), no inspeccionables con la conexión disponible; queda pendiente identificar su origen si reaparece. Tests, negativos y validaciones constan en CHANGELOG.

**DS-2026-12-26-01:** aplicada; las actualizaciones compatibles resolvieron los advisories del hook y `composer audit` está limpio. Se preservó Symfony 7.4.

**PHPStan completo en local tumba staging** (2026-12-01) · transversal. El VPS de staging es la máquina de desarrollo (1 CPU, 2 GB RAM): PHPStan sin rutas (`--memory-limit=2G`) llena el swap. Proponer en `CLAUDE.md` (otra `PD-…`) que en esta máquina manda el CI; `PD-2026-12-01-01` y la instrucción del baseline piden lo contrario. (Los otros dos puntos de la entrada original, `concurrency` del despliegue y `flock` del cron, se hicieron el 2026-12-02.)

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
- Los arreglos rápidos están hechos (fase 6 de low hanging fruit); con el escenario de los tests, la Historia Social hace 48 consultas y un plan 75 (`ConsultasExpedienteTest` fija el techo en 60 y 90). Las que más se repiten vienen de las policies y del ámbito, no de las vistas: en el plan, 10× `ciudadanos.colectivo_extra_protegido`, 7× los centros del usuario, 6× la historia por id y 4× el tipo de plan; en la Historia, 5× los centros del usuario y 4× `colectivo_extra_protegido`. Memorizar por petición en `AmbitoUsuario`/`CentroDeUsuario` y pasar los modelos ya cargados a las policies bajaría bastante. Se mide con `VIDA_INFORME_CONSULTAS=1`.

**Código muerto** — clave `configuracion.nombre_plan_asp` de `catalogos_sistema` (desde el 27 nov «Mis casos» nombra los planes por su tipo de plan y ya nadie la lee). El modelo heredado `App\Models\Apunte` (columnas que no existen; su policy se retiró el 28 nov) sigue referenciado en `AmbitoUoScope`.
- **Contador de citas por reasignar tras una ausencia** (2026-11-28) · Agenda: lo calculaba el sidebar `agenda.supervisor.sidebar`, retirado porque ninguna vista lo pintaba. Si se quiere en el menú de Supervisión, va a `SupervisionSidebarDataService`.

---

# 2. 🚧 BLOQUEANTES DE LA 1.0

## 2.1 Decisiones aplazadas

Reordenado el 2026-12-09 (cierre de la 1.0, fase 5): aquí solo queda lo que impide de verdad cerrar la 1.0. Lo hecho está en el CHANGELOG; el resto, en su bloque.

**A. Correo electrónico y contraseñas** (2026-11-27) · Autenticación / Comunicaciones
- Sustituido por el módulo `Comunicaciones` (cierre de la 1.0, fase 4): recuperación de contraseña por enlace, aviso de contraseña cambiada y correo de la vigilancia. Queda solo lo manual:
  - credenciales SMTP de IAM y activación (`COMUNICACIONES_CORREO_ACTIVO=true`; en staging, ver 1.2);
  - confirmar la política de contraseñas con el Ayuntamiento (hoy provisional: 12 caracteres con letras y números). Es tarea del Delegado Digital.

**C. Vía del art. 156 y protección especial** (2026-12-12) · Consentimientos / Ciudadanía
- La vía del art. 156 CC supone violencia contra el otro progenitor o los hijos, pero registrar un consentimiento por esa vía no marca a nadie como protegido: lo reservado es el consentimiento, no la persona (RN-13). Decidir si al usarla VIDA debe proponer (o exigir) la protección especial de la madre y del menor. En las pruebas del 12 dic, Diego y Sara se marcaron a mano.

**B. Aprobación de roles** (2026-10-02) · Usuarios
- Un supervisor que es `adm_usuarios` puede aprobar lo que asignó él (solo `adm_sistema` tiene esa restricción). Decidir si se extiende la restricción o se cambia el reparto. (Con un solo `adm_sistema`, nadie resuelve sus asignaciones, caso #41: nombrar un segundo, 1.2.)

## 2.2 Preparación de producción

- **Terminar la separación de capas y unificar mundos** (2026-12-22): especificación aprobada [mundos.md](docs/mundos.md) y encargo por fases [2026-12-unificacion-mundos.md](docs/instrucciones-cli/2026-12-unificacion-mundos.md). Fases 0–5 publicadas en `7bcb0c2b` y `fa95b5ab`; correcciones posteriores a la nocturna publicadas en `0f80bba2`, `8f998f4b` y `e4f1b338`. Calidad y CI/CD verdes; Seguridad conserva el fallo de audit por dependencias de terceros. Falta aceptación operativa en un destino desechable autorizado por su administrador. `ParametroInformeSeeder`, `AgendaSeeder`, `DocumentosSeeder` e `IntervencionSeeder` contienen ejemplos de configuración; revisar su destino según `mundos.md` §2. Los cuatro parámetros de informe de Madrid no aparecen en el paquete actual: conservar el seeder de ejemplo y consultar si se requieren en la capa municipal antes de modificarla. PD-2026-12-22-01, 02 y 03 y PD-2026-12-23-01, 02 y 03 siguen abiertas.

- **Decisiones de mundos aplicadas:** DS-2026-12-23-01, 02, 03, 04, 05, 06 y 07 aplicadas en fases 2–5.
- **Avisos de dependencias de terceros (24–25 dic):** `composer audit` informa PKSA-fzw3-cjhk-3239 en OpenSpout 4.33.0; Filament 5.12.1–5.12.7 requiere `^4.23`, sin versión no afectada disponible. El 24 dic se publicó PKSA-tkkk-wfhx-zrgy en `eloquent-power-joins`. Ambos son ajenos al código del encargo; no se actualizan dependencias. Conforme a AGENTS §5, se informan y no bloquean la publicación ordinaria.
- **Ejecución de mundos e instantáneas:** fases 4 y 5 implementadas y corregidas conforme al informe del 25 dic. Validar en el entorno desechable que habilite su administrador. No habilitar ni operar staging.

- **Completar y validar el manual de la 1.0 y el procedimiento de instalación** (2026-12-22): primer borrador en [manual de usuario](docs/manual-usuario/README.md) y [manual de administración](docs/manual-administracion/README.md). Revisar recorridos con perfiles y centros representativos, usando datos ficticios; actualizar al modificar funcionalidad. Completar la guía de configuración, y verificar una instalación nueva aislada siguiendo README y runbook sin conocimientos previos; no usar la BD compartida. Las guías de entornos/datos y de autoría de paquetes municipales se desarrollarán con la separación de capas. La ayuda contextual y los enlaces de portada se analizarán aparte (ver «Página de documentación técnica» en §3.2).

Hecho el 2026-12-07 (fase 7 de los bloqueantes): cron.d y systemd en `deploy/`, `sistema:vigilar` y el runbook en `docs/puesta-en-produccion.md` (`PD-2026-12-07-01` y `02` aplicadas). Lo que queda son tareas del montaje del servidor, recogidas en la checklist del runbook:

- **Revisar el runbook con el Delegado Digital** (criterio de finalización 4).
- **Validación jurídica y DPD de los textos de consentimiento** (2026-12-12, Consentimientos, paso 9) · **no bloqueante** (D9): los cuatro tipos del CIAM Puente de Vallecas están publicados en versión 1 sin validar y sus PDF llevan la marca BORRADOR. Cuando Jurídica y el DPD validen los textos, se publica una versión validada desde la administración. El DPD decide además si el tratamiento de datos se queda como información recibida (§2 del diseño).
- **Staging:** añadir `sistema:vigilar` al crontab de `jupiter` (`17 * * * * cd /var/www/vida-project/vida && php artisan sistema:vigilar >> /dev/null 2>&1`). Decidir si staging pasa también a cron.d y systemd, o sigue con crontab y PM2 hasta producción.
- **UO funcional de los tipos de centro en producción** (2026-12-07; actualizado 20 dic) · Centro: los antiguos `TiposCentroSeeder` y `MigracionTipoCentro` se retiraron. El paquete configura los tipos; el de Madrid documenta que si no encuentra la UO funcional prevista deja el tipo en la UO raíz y avisa. Tras crear la estructura real, `adm_sistema` tiene que asignar la UO funcional a cada tipo (checklist del runbook, §11 «Datos»).
- **Callejero:** primera importación en producción y luego `geocoder.proveedor = callejero` (la migración `2026_11_25_100004` solo lo activa si ya está cargado).
- **Servidor:** `StreamMaxLength` de clamd mayor que el tamaño máximo de subida; reglas AppArmor de qpdf y gs en `/etc/apparmor.d/local/` (comprobarlas tras cada `apt upgrade` o cambio de versión; detalle en `modulo-documentos.md` §3); `APP_DEBUG=false`.
- **Catálogos y configuración real:** revisar a mano las vías de acceso y los tipos de centro de las 113 prestaciones; unidades tramitadoras reales de las prestaciones de expediente externo (hoy «centro de solicitud»), con formularios y documentos exigidos; centros reales con tipo, ámbito y modo (todos los del mismo tipo con igual modo, ventana y segmentos, o el paso 3 de tipo-centro aborta).
- **ENS** (2025-05-13) · transversal: aplazado mientras VIDA esté en desarrollo (B21, 3 dic). Antes de producción: determinar con IAM la categoría del sistema (RD 311/2022) y revisar las medidas; sirven de base la auditoría de autenticación, la clave maestra y las auditorías en claro. La ENI puede esperar a que haya adopción por otros ayuntamientos.
- **Entornos** (2026-09-24) · Infraestructura: local y staging siguen compartiendo la BD `vida` por decisión (B22, 3 dic). Se mantienen las precauciones: nada de `demo:reset`, `migrate:fresh` ni `db:seed` desde local, y las migraciones de datos registran las filas que tocan.
- **Configuración documental en producción** (2026-12-20, cuestiones abiertas del análisis de septiembre): acordar con archivo municipal y DPD los calendarios de conservación por tipo documental; revisar los límites definitivos de tamaño y páginas de cada tipo. No activar destrucción sin los acuerdos correspondientes; no se fijan nuevos plazos ni límites en esta revisión.
- **Proveedor de la clave maestra en producción** (KMS o HSM): en la 1.x (B20); hasta entonces, el fichero (`DOCUMENTOS_CLAVE_MAESTRA_FICHERO`).
- **Padrón Madrid: confirmar con IAM** (2026-12-10) · Ciudadanía: el conector `epob_conecta` está construido con el manual «ePob - Conecta WS v5.1» y probado solo con respuestas grabadas. Falta confirmar:
  - endpoint, usuario de Buroweb y `OIDPARINS` de VIDA360 en preproducción y producción (`PADRON_EPOB_*`);
  - los códigos `TIPODOC` de NIE y pasaporte (operación `getTipoDocumento`). Hasta entonces, la consulta por NIE o pasaporte responde «el Padrón todavía no admite consultas por este tipo de documento»;
  - el formato de `IDNUMBER` para el NIE (hoy, sin la letra de control) y si el DNI va siempre a 9 cifras;
  - si `getFamiliaHabitanteByDNI` incluye siempre al titular en `DATOSFAMILIARES` (se descarta por NIA);
  - los permisos del usuario para ver `HABPROTEGIDO`;
  - cómo se distingue una sesión SSO caducada (hoy, cualquier fallo de integración se reintenta una vez con un login nuevo) y en qué espacio de nombres llega `ERROR`;
  - la conectividad del servidor de VIDA360 con la red del servicio (el WSDL de ejemplo apunta a una IP interna).
- **Retirar las herramientas de prueba del área jurídica** (`HerramientasPruebaAreaJuridicaSeeder`: ficha, escala `prueba_riesgo_vivienda` y plantilla) o sustituirlas por las reales.

## 2.3 Pruebas en staging, ronda 2

**Propuesta de la fase 7 de los bloqueantes (2026-12-07), pendiente de confirmación.** No se ha añadido nada al guion: el guion de 90 casos (`docs/guion-pruebas-staging-2026-11.md`) y los resultados de la ronda 1 no están en el repositorio, así que la lista de casos que se repiten sale de lo que consta aquí y en `2026-11-correcciones-staging-ronda1.md`. Hay que completarla con el guion a mano.
- **Repetir:** INF-01, INF-08, EST-02 a EST-09, EST-12, VEN-01 a VEN-05, CBA-01 y CBA-21, y los de abajo de la ronda 1 (preferencia de inicio, fases 4 a 6).
- **Probar en staging: Padrón mock y convivientes** (2026-12-10) · Ciudadanía: los tres recorridos de PD-2026-12-10-03 (alta con convivientes `11111111H`, no empadronado `44444444A`, panel con el Padrón caído `66666666Q`), con `intervencion` y con `consulta_basica` (alta, ficha, «Gestionar UC», verificar residencia), y «Añadir conviviente que no figura en el Padrón» en el alta. El primer recorrido lo hizo el desarrollador el 10 dic con una TS del CIAM y fue bien (la pantalla en negro al inscribir en una actividad, en 1.2).
- **Probar en staging: consentimientos** (2026-12-12) · Consentimientos: con `psicologa.ciam`, la tarjeta «Consentimientos» de Lucía (autorización otorgada, «Borrador»), de Mateo (requisito de actividades sin cumplir, con su atajo) y de Diego (art. 156; `aux1.ciam` no lo ve); generar e imprimir una hoja para Mateo, subirla firmada y revisarla; inscribir a Mateo en una actividad (salvable: pide justificación) y crear un «Plan Psicológico» a Diego y a otro menor sin consentimiento (bloqueante); «Consentimientos pendientes» en el menú. Datos cargados el 12 dic (`Demo\ConsentimientosPruebaSeeder`, como `www-data` desde la copia de staging).
- **Casos nuevos propuestos, por fase de los bloqueantes:**
  - *Contraseñas (fase 1, B2):* contraseña asignada por `adm.usuarios` → al entrar solo se abre «Cambiar contraseña»; 5 contraseñas erróneas seguidas → «Demasiados intentos fallidos…», también en `/admin`. Con el correo activo en staging (1.2): «¿Olvidaste tu contraseña?» → llega el enlace, se cambia la contraseña y llega «Tu contraseña se ha cambiado»; con un correo que no existe, el mismo mensaje y nada enviado. `adm.sistema` ve en «Bandeja de pruebas de avisos» los SMS simulados de `comunicaciones:probar sms`.
  - *Permisos (fase 2):* `coo.ciam` solo ve «Prestaciones activas», sin «Historial de atenciones», y en `/admin` no tiene Documentos, Informes ni Tipos de slot; `dir.ciam` tiene «Alta de ciudadano/a» y la ficha completa.
  - *Protegidas (fase 3):* `ts1.ciam` marca la protección especial con motivo; `dir.ciam` la retira; `aux1.ciam` ve en la bandeja de citación a una protegida de otro centro sin nombre, documento ni teléfono; el nombre en la agenda sigue `nombreEnAgenda()`; un documento compartido por dos personas sigue a la más restrictiva.
  - *Búsqueda (fase 4):* «garc» y «garc lop» encuentran por el principio de las palabras; con menos de 3 letras, aviso; la fecha de nacimiento filtra.
  - *Agenda (fase 5):* la duración de la cita sale del tipo de centro; un ajuste del cuadrante («Descanso», martes 10:15, 15 min) cambia la agenda desde el día siguiente y, con una cita en esa hora, el aviso la lista; al verificar el perfil horario, el profesional entra en el cuadrante publicado.
  - *Documentos y firma (fase 6):* «DNI o NIE» en Profesionales; firmar sin DNI → «Para firmar informes hace falta tu DNI o NIE…»; un PDF firmado con el certificado de otra persona se rechaza; «Cerrar historia» con prescripciones en curso avisa, retiene los documentos y «Reabrir historia» levanta la retención.
  - *Vigilancia (fase 7):* tras añadir la línea al crontab de staging, `php artisan sistema:vigilar` da «Todo en orden.»; con el planificador parado más de una hora, `adm_sistema` recibe un solo aviso «Vigilancia del sistema: el planificador no se ejecuta».

- **De la ronda 1, además:**
- Preferencia de página de inicio con `dir.ciam` y `dir.css`; `coo.ciam` ve la ficha en lectura sin documentos ni enlace a la HS.
- Fase 4: `consulta_basica` y `tramitacion` adscritos a un centro (buscador, ficha, alta, relaciones, citación, retirada de documento).
- Fase 5: informe desde la HS (vista previa, PDF, firma con AutoFirma de escritorio, subida, anulación); PISO firmado desde el plan principal.
- Fase 6: vincular prestación a actividad, inscritos, cancelar sesión, baja de actividad; «Inscribir en actividad»; «Prescribir recurso» → sesión.
- **Probar en staging: intervención comunitaria** (2026-12-01) · Comunitaria. Circuito completo en el CIAM Puente de Vallecas (datos `TEST_CIAM` cargados) con `dir.ciam`, `psicologa.ciam`, `abogada.ciam` y `aux1.ciam`.
- **Probar en staging: agenda del centro, perfil ventanilla** (2026-12-02) · Agenda. Con `aux1.ciam` (`consulta_basica`), menú Citación → «Agenda del centro» (`/citacion/agenda`), semana del 7 y del 14 de diciembre en el CIAM Puente de Vallecas (datos `TEST_CIAM` del paso 4): el evento del 10 sale como «Reunión de equipo», sin título; la cita de «Lucía Prueba Protegida» del 11 con nombre (su centro, F4-1); «No disponible hasta 16/12» para `ts2.ciam` del 14 al 16; `aux1.ciam` (solo `consulta_basica`) no sale en la rejilla ni tiene huecos, porque no tiene cita (`DS-2026-12-02-12`). Dar cita en un hueco libre (canal teléfono), reprogramar en modo mover con motivo, cancelar con «Abrir solicitud nueva», buscar la cita de una persona y «Ver en la agenda»; reserva de urgencias solo con «Urgente». Con la supervisión del CSS Entrevías (`dir.css`), la cita de «Elena Prueba Protegida» del 15 con nombre, y el CIAM por URL (`?centro=13`) da 403. Con `dir.ciam` (supervisión), lo mismo y elegir la agenda como página de inicio. Con `ts1.ciam` solo (`intervencion`), la entrada no aparece. **Semana resumida** (2026-12-03): en la semana del centro, cada celda con «N libres», la barra de ocupación, «N citas» y «Primer hueco»; en el modo mover, «N propuestos»; sin leyenda ni interruptores. **Ventana del día** (2026-12-03): clic en una celda → ventana con el día de ese profesional; una cita abre su detalle y un hueco libre, dar cita; Esc o la X la cierran. **Día del centro** (2026-12-03): sin columna de horas; el hueco libre solo con hora e icono, la cita con hora y nombre; el título de un bloque sin partes repetidas; la reserva de urgencias en rojo suave sin rayas. Cabeceras de columna en azul con texto blanco. **Roles con cita** (2026-12-02): en Filament, Tipos de centro → CIAM → «Citas», quitar `intervencion` y comprobar que la agenda del CIAM se queda sin profesionales y que la bandeja no ofrece huecos; volver a marcarlo.

---

# 3. 🚀 VERSIÓN 1.x / 2.0

## 3.1 Versión 1.x — evolución de lo que ya existe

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
- Aprobar roles desde Filament (29 nov): `UsuarioResource` solo se abre a `adm_sistema` y `adm_usuarios`, así que la supervisión sola sigue en Supervisión → Aprobaciones. Abrirle la ficha en lectura si lo piden.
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

**Limpieza de datos de staging**
- Ficha 14 huérfana (valoración de `tec.ciam` sin apunte); `adm1.css` con `consulta_basica` en Spatie pero no en `usuario_rol`; ciudadano con `sexo = 'H'` (corregirlo desde la ficha, no con `UPDATE`).
- Campos añadidos después a la ficha #2 «Situación de vivienda», a mano en Filament.
- 96 direcciones de texto libre sin normalizar (58 sin número, 38 fuera del callejero).
- Tras la limpieza de @demo.es: borrar `~/backups/vida-20261117-1111-antes-limpieza-demo-es.dump` cuando se confirme; 2 profesionales sin usuario; 58 historias sin los planes de los @demo.es.
- `[Demo]` `historias_sociales` sin `fecha_apertura`, `fecha_cierre` ni `sia_contacto_id`: actualizar los escenarios si se añaden.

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
