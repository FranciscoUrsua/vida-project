# Seeders — VIDA 360

Inventario de seeders del proyecto, con descripción de los datos que genera cada uno,
el orden de ejecución y el estado de integración en el flujo principal.

---

## Dos puntos de entrada

Hay dos seeders que orquestan a los demás, con distinto fin:

- **`DatabaseSeeder`** (`database/seeders/DatabaseSeeder.php`) es la entrada ordinaria en **desarrollo aislado**. Delega exclusivamente en `DatosInicialesSeeder`, fuente única de datos generales, con los eventos de los modelos habilitados. Conserva la negativa en producción. La instalación no requiere paquete municipal ni crea datos ficticios. El paquete se carga explícitamente después de los datos generales cuando proceda. No crea usuarios. Se ejecuta con `php artisan db:seed` desde `vida/`, solo en una base de desarrollo aislada. **No se ejecuta en producción ni desde local sobre la base compartida con staging.**
- **`DatosInicialesSeeder`** (`database/seeders/DatosInicialesSeeder.php`) es el general, también para **producción**: carga solo datos institucionales comunes (tipo a), nunca UO, tipos de centro, planes ni prestaciones de un municipio. Se ejecuta con `php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force`. Procedimiento: `docs/puesta-en-produccion.md` §7.

Criterio RB1 (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`): **(a)** datos institucionales comunes a cualquier organización → seeder idempotente (los de tipo a solo crean lo que falta, salvo las cargas desde fuentes oficiales), también en producción; **(b)** configuración de cada organización → paquete municipal explícito o backoffice; **(c)** datos de prueba o demo → nunca en producción (`DS-2026-12-07-01` y `DS-2026-12-07-02`).

### `DatabaseSeeder` (desarrollo)

Invoca únicamente `DatosInicialesSeeder`, en el orden que se indica a continuación. Los seeders municipales, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder` y `PrestacionesSeeder` son piezas históricas conservadas para fixtures de tests o revisión de su migración a las capas correspondientes. No forman parte del seeding ordinario.

No crea usuarios ni llama al cargador de paquetes, y no carga mundos de prueba. En una instalación de desarrollo nueva se ejecutan las migraciones y `DatabaseSeeder` (o `DatosInicialesSeeder`); después, si procede, se carga el paquete municipal y se cargan los mundos autorizados. La duplicación de los seeders municipales en el seeding ordinario quedó retirada (DS-2026-12-14-16). No ejecutar `migrate:fresh` sin autorización explícita.

### `DatosInicialesSeeder` (producción)

Invoca en este orden, exclusivamente datos comunes:

```
PermisosSeeder
RolesSeeder
ConfiguracionRolesSeeder
OrganizacionSeeder (claves vacías y colectivos protegidos)
TiposUnidadOrganizativaSeeder
TipoRelacionSeeder
CargosSeeder
RolesSugeridosCargoSeeder
TitulacionesSeeder
TiposRelacionProfesionalSeeder
CatalogosSistemaSeeder
CatalogosOficialesSeeder
CatalogosComunitariaSeeder
CatalogosCentroSeeder
TiposDocumentalesSeeder
EscalaSeeder
FichasGeneralesSeeder
AreasEncargoSeeder
FichaSociodemograficaSeeder
PerfilesAnonimizacionSeeder
EncuestaVersionInicialSeeder
```

`DatosInicialesSeeder` crea, si faltan, las fichas «Situación de vivienda», «Situación económica» y «Valoración social libre», que enlazan las áreas del encargo.

Después se crea el administrador inicial y se carga explícitamente el paquete del municipio si existe, o se configura la organización en el backoffice. Ver `puesta-en-produccion.md` §§7–8.

---

## Seeders del core (`database/seeders/`)

### `PermisosSeeder`

Crea los permisos atómicos declarados en [`PermisosSeeder.php`](../vida/database/seeders/PermisosSeeder.php) con `firstOrCreate`. La lista vigente y sus descripciones se consultan allí; no se mantiene una segunda lista ni un recuento en Markdown. El alcance funcional lo definen [Usuarios y permisos](modulo-usuarios-permisos.md) y las especificaciones de cada módulo.

### `RolesSeeder`

Crea los roles iniciales descritos en [Usuarios y permisos](modulo-usuarios-permisos.md) y les asigna sus permisos según [`RolesSeeder.php`](../vida/database/seeders/RolesSeeder.php). Es aditivo: agrega permisos que falten, sin quitar los que se hayan añadido desde el backoffice. Debe ejecutarse después de `PermisosSeeder`. El seeder no define por sí mismo el ámbito de acceso: rigen las policies y las decisiones funcionales.

### `UoSeeder`
Datos de ejemplo (tipo c, nunca en producción). Llama a `TiposUnidadOrganizativaSeeder` y crea una
**jerarquía de ejemplo** de 10 nodos basada en el Ayuntamiento de Madrid.
Idempotente: `firstOrCreate`.

```
Ayuntamiento de Madrid
├── Área de Gobierno de Políticas Sociales, Familia e Igualdad
│   ├── Dirección General de Servicios Sociales
│   │   └── Departamento de Atención Primaria
│   ├── Dirección General de Igualdad
│   └── Dirección General de Mayores
├── Arganzuela (distrito)
│   └── Centro de Servicios Sociales Arganzuela
└── Retiro (distrito)
    └── Centro de Servicios Sociales Retiro
```

### `TiposUnidadOrganizativaSeeder`
Catálogo de los **7 tipos de unidad organizativa**: `ayuntamiento`, `area_gobierno`, `distrito`,
`dg`, `sg`, `departamento` y `centro`. Dato institucional de tipo (a): entra en `DatosInicialesSeeder`
(`DS-2026-12-07-02`). Sin él, el formulario de UO del backoffice no ofrece ningún tipo.
Solo crea lo que falta, por código.

### UO raíz
El antiguo `UnidadOrganizativaRaizSeeder` se retiró al separar los datos municipales. Se configura por el paquete o en backoffice, no es parte de los datos generales.

### `ConfiguracionRolesSeeder`
Nivel de supervisión de cada rol (aprobación previa para `adm_sistema` y `supervision`; alerta
supervisada para el resto). No toca los roles que ya tienen nivel configurado ni crea roles.
Tipo (a).

### `RolesSugeridosCargoSeeder`
Sugerencias iniciales de roles por cargo. Un cargo que ya tiene alguna sugerencia no se toca; no crea
cargos ni roles. Tipo (a).

---

### `CargosSeeder`
Crea el **catálogo de 9 cargos profesionales** habituales en servicios sociales municipales
(revisado el 2026-09-25 para coincidir con la BD compartida).
Idempotente: `firstOrCreate` por `slug`; no sobrescribe los cargos existentes.

`ts` Trabajador/a Social · `psicologo` Psicólogo/a · `educadorsocial` Educador/a Social ·
`terapeutaocupacional` Terapeuta Ocupacional · `auxss` Auxiliar de Servicios Sociales ·
`abogado` Abogado/a · `coordinador` Coordinador/a de Centro · `administrativo` Administrativo/a ·
`auxadmin` Auxiliar Administrativo/a.

---

### `TitulacionesSeeder`
Crea el **catálogo de 14 titulaciones académicas** relevantes para el sector.
Idempotente: `firstOrCreate` por `slug`.

Grado / Diplomatura en Trabajo Social · Grado / Licenciatura en Psicología · Grado en Educación Social ·
Grado / Licenciatura en Pedagogía · Grado / Licenciatura en Derecho · Grado en Terapia Ocupacional ·
Grado / Licenciatura en Sociología · Grado en Integración Social · CFGS Integración Social ·
CFGM Atención Sociosanitaria · CFGM Auxiliar de Enfermería ·
Bachillerato · Graduado en Educación Secundaria (ESO) · Certificado de Escolaridad.

---

### `TiposRelacionProfesionalSeeder`
Crea el **catálogo de 7 tipos de relación laboral** (campo `es_externo` distingue
personal propio de externa).
Idempotente: `firstOrCreate` por `slug`.

Funcionario/a de carrera · Personal laboral fijo/a · Personal interino/a ·
Personal eventual · Contratado/a laboral temporal ·
Empresa externa (contrata pública) · Voluntario/a.

---

## Módulo Organización (`Modules/Organizacion/`)

Orquestado por `OrganizacionSeeder`, que llama a `ConfiguracionSeeder` y `ColectivosProtegidosSeeder`. Los datos territoriales y servicios de emergencia específicos pertenecen al paquete municipal.

### `ConfiguracionSeeder`
Crea las **claves de configuración global** del sistema en la tabla `configuracion`.
Crea, entre otras, las claves `nombre_organizacion`, `municipio` y `codigo_ine` sin valores municipales; `provincia` ya no se crea en una instalación nueva.
Idempotente: `firstOrCreate` por clave.

### `ColectivosProtegidosSeeder`
Crea los **colectivos especialmente protegidos** (tabla `colectivos_protegidos`).
Son dos: menores y víctimas de violencia de género, con
`requiere_aprobacion_previa` según su nivel de protección.
Idempotente: `firstOrCreate` por nombre.

### `ServiciosEmergenciaSeeder` (Madrid; desarrollo transitorio)
Crea la entrada de SAMUR Social. El paquete municipal incorpora estos datos; la decisión de retirar el seeder redundante está pendiente (DS-2026-12-14-16). Su existencia no acredita un permiso de acceso especial; véase `modulo-usuarios-permisos.md` §3.

### `DistritosSeeder` (Madrid; desarrollo transitorio)
Crea los **21 distritos municipales de Madrid** con su código oficial y coordenadas geográficas centradas.
Idempotente: `firstOrCreate` por código.

Centro · Arganzuela · Retiro · Salamanca · Chamartín · Tetuán · Chamberí ·
Fuencarral-El Pardo · Moncloa-Aravaca · Latina · Carabanchel · Usera ·
Puente de Vallecas · Moratalaz · Ciudad Lineal · Hortaleza · Villaverde ·
Villa de Vallecas · Vicálvaro · San Blas-Canillejas · Barajas.

### `UnidadesTerritorialesSeeder` (Madrid; desarrollo transitorio)
Barrios y secciones censales de Madrid, desde el paquete; la carga municipal ordinaria se rige por `puesta-en-produccion.md` §7.2. Delega en
`CargaUnidadesTerritoriales`, que **actualiza** por código (carga desde fuente oficial, `DS-2026-12-07-01`).
Necesita los distritos ya sembrados.

---

## Módulo Ciudadanía (`Modules/Ciudadania/`)

### `TipoRelacionSeeder`
Catálogo inicial de tipos de relación entre personas (15). Solo crea lo que falta, por `slug`.
Los tipos del seeder tienen `eliminable = false`. Tipo (a).

---

## Módulo Agenda (`Modules/Agenda/`)

### `AgendaSeeder`
Datos de ejemplo (tipo c). Pieza histórica conservada para fixtures de tests o revisión de su migración a las capas correspondientes; no forma parte del seeding ordinario. Crea sobre el primer centro disponible:
- 1 `HorarioCentro` de ejemplo ("Horario general", modo `estandar`, apertura y atención L-V 9:00-19:00).
- 3 `TipoSlot`: Entrevista TSR (45 min) · Primera atención SIA (30 min) · Reunión de coordinación (60 min).
  Los enlaza al **tipo de centro** del primer centro y, si ese tipo aún no tiene tipo de slot de citas,
  le pone el primero con su duración y su reserva de urgencias.
- Si el grupo `tipo_evento_agenda` no existe en `catalogos_sistema`, la clave `reunion_equipo`.

⚠️ Si no existe ningún centro, el seeder no genera datos (no lanza error).

---

## Módulo Prestaciones (`Modules/Prestaciones/`)

`CatalogosSistemaSeeder` entra en ambos seeders principales y crea los catálogos generales; `centro.tipo`, las prestaciones y sus categorías municipales proceden del paquete. `PrestacionesSeeder` es una pieza histórica conservada para fixtures de tests o revisión de su migración a las capas correspondientes; no forma parte del seeding ordinario. Usa la guía del paquete de Madrid (`GuiaPrestaciones`); crea lo que falta por código y no sobrescribe prestaciones existentes. No es parte de `DatosInicialesSeeder`. La revisión de la duplicación entre desarrollo y paquete sigue en BACKLOG.

---

## Módulo Documentos (`Modules/Documentos/`)

`TiposDocumentalesSeeder` está en `DatosInicialesSeeder`. `DocumentosSeeder` es una pieza histórica conservada para fixtures de tests o revisión de su migración a las capas correspondientes; no forma parte del seeding ordinario.

### `TiposDocumentalesSeeder`
Tipos documentales de la custodia v2 (tabla `tipos_documentales`): informe médico · certificado ·
documento de identidad · resolución administrativa · informe externo · informe generado por VIDA
(nace inactivo) · otro · informe profesional. El antiguo grupo `documento.tipo` de `catalogos_sistema`
se retiró el 28 nov 2026. El tipo del PISO firmado lo crea una migración. Solo crea lo que falta, por
código: no cambia ni el nombre de un tipo existente. Tipo (a): entra en `DatosInicialesSeeder`.

### `DocumentosSeeder`
Pieza histórica de desarrollo. Llama a `TiposDocumentalesSeeder` y crea una **plantilla de informe social de ejemplo**
en la UO raíz, inactiva.

---

## Módulo Centro (`Modules/Centro/`)

### `CatalogosCentroSeeder`
Catálogos base: tipos de espacio, tipos de actividad y segmentos de población. Salió de `CentroSeeder`
(`DS-2026-12-07-01`). Solo crea lo que falta, por `slug`. Tipo (a): entra en `DatosInicialesSeeder`.

### Tipos de centro y `CentroSeeder`
El antiguo `TiposCentroSeeder` y `MigracionTipoCentro` se retiraron. El paquete municipal o el administrador crean los tipos de centro. `CentroSeeder` (datos de ejemplo) es una pieza histórica conservada para fixtures de tests o revisión de su migración a las capas correspondientes; no forma parte del seeding ordinario. Exige esos tipos, crea centros de ejemplo y una red. No crea tipos ni sustituye la carga del paquete.

---

## Módulo Comunitaria (`Modules/Comunitaria/`)

### `CatalogosComunitariaSeeder`
Catálogos de la intervención comunitaria (`comunitaria.publico`, `rol_centro`, `sector`, `tematica`,
`tipo_actividad`, `tipo_entidad`, `tipo_espacio`) y los tipos de evento de la agenda dinamizadora
(`tipo_evento_agenda`). Idempotente por (grupo, clave): no cambia etiquetas ni reactiva valores desactivados.
Lo usa también una migración de datos. Tipo (a): entra en `DatosInicialesSeeder`.

---

## Módulo Intervención (`Modules/Intervencion/`)

### Tipos de plan
`TipoPlanSeeder` se retiró; los tipos de plan se incorporan por paquete municipal o configuración de administración. No forman parte de los datos iniciales generales.

### `AreasEncargoSeeder`
Las tres áreas del encargo profesional (Jurídica, Psicológica, Formativa) y sus enlaces con fichas y
escalas. El área se crea solo si falta. Los enlaces se **añaden** (`syncWithoutDetaching`) a las fichas y
escalas que existan: no quita enlaces hechos en el backoffice, pero si un enlace se quitó a mano, volver a
lanzarlo lo repone. Las fichas de valoración son configuración de cada organización (tipo b,
`DS-2026-12-07-01`). Tipo (a) para las áreas: entra en `DatosInicialesSeeder`.

### `FichaSociodemograficaSeeder`
La ficha inicial de la persona «Datos sociodemográficos» (`codigo = sociodemografica`). Si el tipo ya
existe, aunque esté desactivado, no lo toca. Tipo (a).

### `IntervencionSeeder`
Datos de ejemplo (tipo c). Pieza histórica conservada para fixtures de tests o revisión de su migración a las capas correspondientes; no forma parte del seeding ordinario. Llama a `IntervencionFichaSeeder`, que crea **o actualiza**
(`updateOrCreate`) las tres fichas base («Situación económica», «Situación de vivienda», «Valoración
social libre»), y crea el tipo de valoración «Valoración ASP inicial» con esas tres fichas.

---

## Módulo Escalas (`Modules/Escalas/`)

### `EscalaSeeder`
Instrumentos de uso libre: Barthel, Pfeiffer SPMSQ y Lawton-Brody AIVD. Solo crea lo que falta, por `codigo`.
Tipo (a).

---

## Configuración municipal del CIAM

La configuración del CIAM es dato de producción del paquete de Madrid (`vida/database/municipios/madrid/servicios/ciam/`, módulo `servicios`): prestaciones, escalas, fichas, tipos de plan, objetivos, indicadores e instrumentos recomendados. No existe ya `ConfiguracionCiamSeeder` (DS-2026-12-13-03 y separación municipal). `vida:municipio:cargar madrid` crea lo que falta y lista diferencias sin sobrescribir; el manifiesto del servicio advierte `validacion_pendiente` de sus responsables. Los datos ficticios de la demo son independientes y nunca se cargan en producción.

## Otros seeders del core

### `CatalogosOficialesSeeder`
Países, nivel de estudios, situación laboral e idiomas (`comun.pais`, `comun.nivel_estudios`,
`comun.situacion_laboral`, `comun.idioma`) desde los CSV de las fuentes oficiales. Actualiza por clave sin
duplicar, sin reactivar lo desactivado a mano y sin borrar. En los entornos desplegados los carga también la
migración `2026_11_26_200002_cargar_catalogos_oficiales`. Tipo (a).

### `PerfilesAnonimizacionSeeder`
Los cuatro perfiles de anonimización del sistema (`supervision_interna`, `analitica_interna`,
`datos_abiertos`, `investigacion_externa`), con `es_sistema = true`. `firstOrCreate`. Tipo (a).

### Usuarios (sin seeder de usuarios con credenciales)
`vida:crear-admin` crea el administrador inicial después de los datos generales: pide correo y contraseña o la genera con `--generar`, asigna `adm_sistema` y exige cambio de contraseña; se niega si el correo existe. Los usuarios de demo/desarrollo salen de los mundos, con credenciales en el fichero local ignorado por Git `database/seeders/worlds/credenciales-demo.json`. No se incluyen contraseñas en el repositorio.

### Seeders de prueba (tipo c, a mano, nunca en producción)
- `HerramientasPruebaAreaJuridicaSeeder` y `ConsentimientosPruebaSeeder` (`vida/tests/Fixtures/`): fixtures automatizados de prueba; no forman parte del seeding ordinario.
- Mundos vigentes, en `database/seeders/worlds/`: `demo_ciam` («Prueba CIAM») y `prueba_atencion` (un ejemplo pequeño de atención informativa). Los cinco mundos de formato reset y sus trayectorias obsoletas se retiraron (DS-2026-12-23-04). `demo:load` y `demo:reset` se niegan con `APP_ENV=production`.
- Carga incremental: `demo:load --world=demo_ciam --dry-run` (o `--world=prueba_atencion`) simula; `demo:load --world=…` añade o completa el mundo, sin borrar nada, exclusivamente donde se autorice.
- Para cargar `demo_ciam`, instalar las capas general y municipal de Madrid. El administrador prepara los horarios vigentes de CIAM Puente de Vallecas y CSS Entrevías, habilita una rejilla de citas compatible con el tipo genérico `cita` y activa las encuestas de satisfacción del tipo CIAM. La carga ejecuta la población, escenas, agenda y custodia mediante la extensión registrada `ciam_guion`. Los hechos históricos del guion conservan las fechas explícitas de 2026; sus sesiones futuras y citas se calculan desde la fecha de referencia conservada del mundo. Después, verificar con `demo:ciam:comprobar`.
- Reemplazo e instantáneas: en un destino PostgreSQL desechable habilitado (`vida:mundos:destino`, `VIDA_MUNDOS_DESTRUCTIVOS`, `VIDA_MUNDOS_DESTINO` y `VIDA_MUNDOS_CONTROL`), `vida:instantanea:crear nombre --limpia --certificar` guarda el punto limpio y `demo:reset --punto-limpio=nombre --world=demo_ciam` reemplaza todos los mundos restaurando ese punto y cargando el mundo elegido, con confirmación del nombre del punto. `vida:instantanea:restaurar nombre` restaura un punto. Nunca sobre producción ni sobre la base compartida con staging. Detalle: [mundos.md](mundos.md) §5.

**Comprobación.** `demo:ciam:comprobar` comprueba el guion sin escribir, con salida no cero si falla una comprobación (también contrasta las credenciales locales sin mostrarlas). Los comandos `vida:instantanea:crear {nombre}`, `vida:instantanea:restaurar {nombre}` y `vida:instantanea:listar` gestionan puntos de restauración de base de datos y ficheros de custodia. El estado de la instantánea vigente se consulta en `SESSION.md` y `guion-demo-ciam-2026-12-21.md`; restaurar es una operación destructiva, reservada al responsable y solo en un destino desechable habilitado, nunca en producción ni en la base compartida con staging.

---

## Ejecución

```bash
# Desde vida/

# Solo desarrollo aislado: carga general, sin requerir paquete ni mundo; nunca sobre staging
php artisan db:seed

# Instalación general: solo datos comunes (tipo a)
sudo -u www-data php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force

# Un seeder concreto, si hace falta
# php artisan db:seed --class="Modules\Prestaciones\Database\Seeders\PrestacionesSeeder"
```

Los seeders generales crean lo que falta, salvo los catálogos oficiales que se actualizan desde su fuente. Los paquetes municipales tienen su propia regla de creación sin sobrescritura (DS-2026-12-14-15). Algunos seeders de ejemplo sí sobrescriben; no deben ejecutarse sobre datos de producción o como mecanismo de actualización.
