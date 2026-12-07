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

---

## PD-2026-12-07-03

- **Fecha y hora:** 2026-12-07 20:26 (Europe/Madrid)
- **Tarea:** runbook: datos iniciales y configuración mínima (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`, paso 3; TF-RBK-04).
- **Fichero y sección:** `docs/puesta-en-produccion.md` §7 «Primer despliegue: migraciones y seeders» (desde «**Se ejecutan**» hasta el final de la sección), §8 punto 2, sección nueva entre §8 y §9, y §11 «Datos».
- **Texto actual (literal):**
  - §7: desde «**Se ejecutan**, en este orden y uno a uno con `sudo -u www-data php artisan db:seed --class=… --force`:» con su tabla, la lista «**No se ejecutan nunca en producción:**» y el párrafo «Algunas migraciones cargan datos por sí solas (distritos, barrios, tipos de cita, áreas del encargo, catálogos oficiales): no hace falta nada más para ellos.»
  - §8, punto 2: «Entrar en `/admin` y configurar la estructura real: UO, tipos de centro, centros (tipo, ámbito y modo; todos los del mismo tipo con igual modo, ventana y segmentos), unidades tramitadoras, profesionales y usuarios (con DNI para firmar informes, B18).»
  - §11 «Datos», primera línea: «- [ ] Migraciones aplicadas; solo los seeders de §7, ninguno de los prohibidos.»
- **Texto propuesto:**

  **§7**, sustituye desde «**Se ejecutan**» hasta el final de la sección:

  > **Se ejecuta un solo seeder**, `DatosInicialesSeeder`, que carga los datos institucionales (tipo a) y nada más:
  >
  > ```bash
  > sudo -u www-data php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force
  > ```
  >
  > Cada seeder que llama solo crea lo que falta: no sobrescribe lo cambiado en el backoffice ni reactiva lo desactivado. Se puede volver a lanzar después de una actualización para añadir lo nuevo. Las dos cargas desde fuentes oficiales (catálogos oficiales; barrios y secciones censales) sí actualizan desde la fuente.
  >
  > ### 7.1 Datos iniciales
  >
  > Criterio (RB1): **(a)** datos institucionales comunes a cualquier organización → `DatosInicialesSeeder`; **(b)** configuración de cada organización → backoffice (§8 y §8 bis); **(c)** datos de prueba o demo → nunca en producción.
  >
  > | Elemento | Tipo | De dónde sale | Quién | Qué falla si falta |
  > |---|---|---|---|---|
  > | Permisos, roles y nivel de supervisión de cada rol | a | `PermisosSeeder`, `RolesSeeder`, `ConfiguracionRolesSeeder` | seeder | Nadie puede hacer nada; sin roles no se puede crear el primer `adm_sistema` |
  > | Configuración global (nombre de la organización, municipio…) | a | `OrganizacionSeeder` → `ConfiguracionSeeder` | seeder; revisar en «Configuración del sistema» | Nombre de la organización vacío en la UO raíz y en la interfaz |
  > | Colectivos protegidos y SAMUR Social | a | `OrganizacionSeeder` | seeder | No se puede marcar a una persona como protegida, **sin aviso** |
  > | Distritos, barrios y secciones censales de Madrid | a | `OrganizacionSeeder` (y las migraciones) | seeder | La asignación de centro por domicilio no encuentra centro |
  > | Tipos de unidad organizativa | a | `TiposUnidadOrganizativaSeeder` | seeder | El formulario de UO no ofrece tipos: no se puede crear la estructura |
  > | UO raíz, con `nombre_organizacion` | a | `UnidadOrganizativaRaizSeeder` (solo si no hay ninguna UO) | seeder; `adm_sistema` la renombra si hace falta | Sin UO no se crean los tipos de centro |
  > | Tipos de relación entre personas | a | `TipoRelacionSeeder` | seeder | No se pueden registrar relaciones |
  > | Cargos, roles sugeridos por cargo, titulaciones, tipos de relación laboral | a | `CargosSeeder`, `RolesSugeridosCargoSeeder`, `TitulacionesSeeder`, `TiposRelacionProfesionalSeeder` | seeder | El alta de profesionales no ofrece opciones |
  > | Catálogos del sistema (incluido `centro.tipo`) | a | `CatalogosSistemaSeeder` | seeder | Formularios de prestaciones sin opciones; sin `centro.tipo` no hay tipos de centro |
  > | Países, estudios, situación laboral e idiomas | a | `CatalogosOficialesSeeder` (y una migración) | seeder | Ficha sociodemográfica sin opciones |
  > | Catálogos de intervención comunitaria | a | `CatalogosComunitariaSeeder` (y una migración) | seeder | Directorio y actividades comunitarias sin opciones |
  > | Tipos de espacio, tipos de actividad y segmentos de población | a | `CatalogosCentroSeeder` | seeder | Centros, espacios y actividades sin opciones |
  > | Los 13 tipos de centro base | a | `TiposCentroSeeder`, con la UO raíz como UO funcional si no existe la prevista | seeder; `adm_sistema` ajusta UO funcional, horario y «Citas» en cada tipo (§8 bis) | No se pueden crear centros, y las prestaciones quedan **sin tipos de centro, sin aviso** |
  > | Tipos de plan (ASP general y especializados) | a | `TipoPlanSeeder` | seeder | «+ Abrir plan» no aparece, **sin aviso** |
  > | Tipos documentales | a | `TiposDocumentalesSeeder` (el del PISO, una migración) | seeder | No se pueden subir documentos |
  > | Las 113 prestaciones de la Guía 2026 y sus 22 categorías | a | `PrestacionesSeeder`, después de los tipos de centro | seeder; revisar vías de acceso y tipos de centro (§8) | Catálogo de prestaciones vacío |
  > | Escalas (Barthel, Pfeiffer, Lawton-Brody) y áreas del encargo | a | `EscalaSeeder`, `AreasEncargoSeeder` | seeder | Sin escalas; encargos profesionales sin áreas |
  > | Ficha sociodemográfica | a | `FichaSociodemograficaSeeder` | seeder | La tarjeta de la ficha de la persona no tiene ficha |
  > | Perfiles de anonimización | a | `PerfilesAnonimizacionSeeder` | seeder | No hay exportaciones anonimizadas |
  > | Tipos de slot y su uso en cada tipo de centro (pestaña «Citas», B8) | b | Backoffice, «Agenda — Configuración › Tipos de slot» y «Centros y Servicios › Tipos de centro» | `adm_sistema` | El cuadrante se publica **sin huecos**: la publicación manual lo advierte y la automática salta el centro y avisa a la supervisión |
  > | Tipos de cita y su enlace con los tipos de slot | b | Backoffice, «Agenda — Configuración › Tipos de cita». El genérico «Cita» lo crea una migración y, sin enlaces, admite cualquier tipo de slot | `adm_sistema` | Un tipo de cita sin tipos de slot enlazados no tiene huecos |
  > | Horario de cada centro | b | Backoffice, «Agenda — Configuración › Horarios de centro» (propio, o heredando el del tipo) | `adm_sistema` o quien configura el centro | Sin huecos de agenda; sin perfil horario al adscribir profesionales |
  > | UO, centros, unidades tramitadoras | b | Backoffice (§8) | `adm_sistema` | — |
  > | Profesionales, usuarios y perfiles horarios | b | Backoffice, «Usuarios y Profesionales»; el perfil horario lo crea la adscripción y lo verifica la supervisión | `adm_usuarios`, supervisión | Sin perfil horario el profesional no está en el cuadrante |
  > | Plantillas de informe, fichas y tipos de valoración, parámetros de informe | b | Backoffice | `adm_sistema` | El asistente de informes y las valoraciones no ofrecen nada; pie de informe sin datos |
  > | Usuarios de desarrollo | c | `UsuariosSeeder` | nunca | Contraseñas conocidas |
  > | Estructura de UO, centros, red, horario y tipos de slot de ejemplo | c | `UoSeeder`, `CentroSeeder`, `AgendaSeeder` | nunca | — |
  > | Plantilla, parámetros, fichas y valoración de ejemplo | c | `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder` | nunca | — |
  > | Herramientas y agenda de prueba | c | `HerramientasPruebaAreaJuridicaSeeder`, `Demo\AgendaCentroPruebaSeeder` | nunca | — |
  > | Mundos demo | c | `demo:load`, `demo:reset`, página de Filament | nunca: se niegan con `APP_ENV=production` | — |
  >
  > **No se ejecuta nunca `php artisan db:seed` sin `--class`**: `DatabaseSeeder` es el de desarrollo y crea usuarios con contraseñas conocidas y datos de ejemplo.

  **§8, punto 2**, sustituye por:

  > 2. Entrar en `/admin` y configurar la estructura real: renombrar la UO raíz si hace falta y crear debajo el resto de UO; en cada tipo de centro, su UO funcional (los tipos nacen colgados de la UO raíz); centros (tipo, ámbito y modo; todos los del mismo tipo con igual modo, ventana y segmentos), unidades tramitadoras, profesionales y usuarios (con DNI para firmar informes, B18). Para que un centro dé citas, seguir §8 bis.

  **Sección nueva, entre §8 y §9:**

  > ## 8 bis. Configuración mínima para que un centro funcione
  >
  > En este orden. Lo comprueba el test TF-RBK-04 (`tests/Feature/Sistema/CentroMinimoFuncionalTest.php`).
  >
  > | # | Paso | Quién | Dónde | Cómo se comprueba |
  > |---|---|---|---|---|
  > | 1 | Tipo de slot de las citas (p. ej. «Entrevista», 45 min, origen interno y externo) y, en el tipo de centro, pestaña «Citas»: tipos de slot permitidos, tipo de slot de las citas, duración de la cita y reserva de urgencias (B8). Si se quiere, tipo de slot del tiempo sobrante | `adm_sistema` | «Agenda — Configuración › Tipos de slot»; «Centros y Servicios › Tipos de centro › Citas» | El tipo de centro muestra el tipo de slot de las citas |
  > | 2 | UO del centro (tipo «Centro») colgada de su UO padre, y el centro con su tipo y esa UO | `adm_sistema` | «Organización › Unidades Organizativas»; «Centros y Servicios › Centros» | El centro aparece activo con su tipo |
  > | 3 | Tipos de cita del centro, cada uno enlazado a los tipos de slot en que se puede dar. El genérico «Cita» sin enlaces admite cualquiera | `adm_sistema` | «Agenda — Configuración › Tipos de cita» | Cada tipo de cita tiene al menos un tipo de slot |
  > | 4 | Horario del centro, propio o heredando el del tipo, vigente desde el primer día del mes del primer cuadrante | `adm_sistema` o quien configura el centro | «Agenda — Configuración › Horarios de centro» | La ficha del centro muestra el horario |
  > | 5 | Profesionales con usuario, rol y adscripción a la UO del centro. La adscripción les da el perfil horario del centro, que la supervisión verifica (o ajusta) | `adm_usuarios`; supervisión | «Usuarios y Profesionales»; Agenda › Cuadrante (operativa) | Cada profesional tiene perfil horario activo en el centro |
  > | 6 | Generar y publicar el cuadrante del mes. Los siguientes los publica solo `agenda:publicar-cuadrantes` el día 20 | supervisión | Agenda › Cuadrante (operativa) | La publicación no advierte de «ningún hueco» y la Agenda del centro muestra huecos; una solicitud de cita encuentra huecos |

  **§11 «Datos»**, sustituye la primera línea por estas tres:

  > - [ ] Migraciones aplicadas y `DatosInicialesSeeder` ejecutado; ningún otro seeder ni mundo demo.
  > - [ ] Los 13 tipos de centro con su UO funcional real y las prestaciones con sus tipos de centro.
  > - [ ] Cada centro que da citas, configurado según §8 bis: su Agenda muestra huecos.
- **Motivo:** el runbook no tenía un inventario de los datos de una instalación nueva. Con la lista de seeders vigente, en producción no se creaba ningún tipo de centro (lo hacía `MigracionTipoCentro`, que solo llama `CentroSeeder`), las 113 prestaciones quedaban sin tipos de centro, no había tipos de UO ni tipos de plan, y nada decía que sin tipos de slot no se genera ningún hueco. Código: `vida/database/seeders/DatosInicialesSeeder.php` (commit `c11f7db`), `DS-2026-12-07-01` y `DS-2026-12-07-02`. TF-RBK-01, 02 y 04 en verde.
- **Estado:** pendiente

---

## PD-2026-12-07-04

- **Fecha y hora:** 2026-12-07 20:32 (Europe/Madrid)
- **Tarea:** runbook: datos iniciales y configuración mínima (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`, paso 4; TF-RBK-03).
- **Fichero y sección:** `docs/puesta-en-produccion.md`, final de la sección «8 bis» propuesta en `PD-2026-12-07-03`, y `docs/decisiones-tecnicas.md` §18 (lista de comprobaciones de `sistema:vigilar`).
- **Texto actual (literal):** §8 bis no existe aún (`PD-2026-12-07-03`). En §18, la lista de lo que comprueba `sistema:vigilar` no incluye la configuración de los centros.
- **Texto propuesto:**
  - Al final de §8 bis: «`sistema:vigilar` avisa a `adm_sistema` de los centros activos a los que les falta el tipo de slot de citas en su tipo, un horario vigente o algún profesional con perfil horario, con la lista de centros y lo que falta a cada uno. No repite el aviso mientras la lista no cambie.»
  - En §18, añadir a las comprobaciones de `sistema:vigilar`: «centros activos sin la configuración mínima de agenda (tipo de slot de citas en su tipo, horario vigente, algún perfil horario)».
- **Motivo:** comprobación nueva en `vida/app/Services/Sistema/VigilanciaSistema.php` (`configuracionCentros()`), paso 4.1 del encargo. TF-RBK-03 en verde.
- **Estado:** pendiente
