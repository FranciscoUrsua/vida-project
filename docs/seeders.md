# Seeders — VIDA 360

Inventario de seeders del proyecto, con descripción de los datos que genera cada uno,
el orden de ejecución y el estado de integración en el flujo principal.

---

## Dos puntos de entrada

Hay dos seeders que orquestan a los demás, con distinto fin:

- **`DatabaseSeeder`** (`database/seeders/DatabaseSeeder.php`) es el de **desarrollo**. Mezcla datos generales con datos de ejemplo y aún invoca algunos seeders de Madrid redundantes respecto al paquete. No crea usuarios. Se ejecuta con `php artisan db:seed` desde `vida/`, solo en desarrollo. **No se ejecuta en producción.**
- **`DatosInicialesSeeder`** (`database/seeders/DatosInicialesSeeder.php`) es el general, también para **producción**: carga solo datos institucionales comunes (tipo a), nunca UO, tipos de centro, planes ni prestaciones de un municipio. Se ejecuta con `php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force`. Procedimiento: `docs/puesta-en-produccion.md` §7.

Criterio RB1 (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`): **(a)** datos institucionales comunes a cualquier organización → seeder idempotente (los de tipo a solo crean lo que falta, salvo las cargas desde fuentes oficiales), también en producción; **(b)** configuración de cada organización → paquete municipal explícito o backoffice; **(c)** datos de prueba o demo → nunca en producción (`DS-2026-12-07-01` y `DS-2026-12-07-02`).

### `DatabaseSeeder` (desarrollo)

Orden actual, según su implementación: permisos, roles, configuración de roles, UO de ejemplo; Organización; las cuatro piezas municipales `ConfiguracionMadridSeeder`, `ServiciosEmergenciaSeeder`, `DistritosSeeder`, `UnidadesTerritorialesSeeder`; relaciones; cargos, sugerencias de roles, titulaciones y tipos de relación profesional; catálogos de sistema y oficiales; `CentroSeeder` (requiere tipos del paquete), `PrestacionesSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder`, `EscalaSeeder`, `AreasEncargoSeeder`, `FichaSociodemograficaSeeder`, perfiles de anonimización.

No crea usuarios ni llama al cargador de paquetes. En una instalación de desarrollo nueva se ejecutan migraciones, `DatosInicialesSeeder`, se carga el paquete de Madrid y solo después `DatabaseSeeder`. El diseño aprobado exige retirar la duplicación de los seeders municipales (DS-2026-12-14-16, pendiente de implementación); no se presupone que ya esté hecha. No ejecutar `migrate:fresh` sin autorización explícita.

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
AreasEncargoSeeder
FichaSociodemograficaSeeder
PerfilesAnonimizacionSeeder
EncuestaVersionInicialSeeder
```

Después se crea el administrador inicial y se carga explícitamente el paquete del municipio si existe, o se configura la organización en el backoffice. Ver `puesta-en-produccion.md` §§7–8.

---

## Seeders del core (`database/seeders/`)

### `PermisosSeeder`
Crea los **89 permisos atómicos** del sistema en formato `recurso.accion` (contados en el código el 7 dic 2026).
Todos los permisos tienen correspondencia con una verificación en código (Policy, middleware o Gate).
Idempotente: `firstOrCreate`. Solo crea los que faltan.

Permisos por prefijo:

| Prefijo | Permisos |
|---|---|
| `agenda` |  `agenda.ver_centro` · `agenda.ver_propia` · `agenda.tipos_slot_gestionar` · `agenda.cuadrante_gestionar` |
| `alertas` |  `alertas.log_ver` |
| `ambito` |  `ambito.global` |
| `apunte` |  `apunte.crear` · `apunte.leer` · `apunte.leer_propio` · `apunte.leer_ajeno` · `apunte.editar` · `apunte.eliminar` |
| `asignacion_centro` |  `asignacion_centro.resolver` |
| `atencion` |  `atencion.crear` · `atencion.leer` · `atencion.leer_ajeno` |
| `backoffice` |  `backoffice.acceder` · `backoffice.documentos_ver` · `backoffice.estado_ver` |
| `centro` |  `centro.gestionar` · `centro.supervisar` · `centro.configurar` |
| `cita` |  `cita.ver_historial` |
| `citas` |  `citas.solicitar` · `citas.gestionar` · `citas.atender` · `citas.supervisar` |
| `ciudadano` |  `ciudadano.ver_ficha` · `ciudadano.ver_datos_contacto` · `ciudadano.leer` · `ciudadano.crear` · `ciudadano.editar` · `ciudadano.eliminar` · `ciudadano.editar_relaciones` · `ciudadano.buscar` · `ciudadano.leer_por_encargo` · `ciudadano.leer_fichas_persona` · `ciudadano.registrar_fichas_persona` · `ciudadano.alta_sin_padron_protegida` · `ciudadano.abrir_ficha` |
| `colectivo_protegido` |  `colectivo_protegido.solicitar_acceso` · `colectivo_protegido.aprobar_acceso` |
| `comunitaria` |  `comunitaria.ver` · `comunitaria.directorio_editar` · `comunitaria.directorio_baja` · `comunitaria.gestionar` · `comunitaria.vinculos_administrar` |
| `configuracion` |  `configuracion.acceder` |
| `derivacion` |  `derivacion.ver_asignadas` · `derivacion.registrar_resultado` · `derivacion.supervisar` |
| `documento` |  `documento.ver_carpeta` · `documento.subir` · `documento.gestionar_propios` · `documento.resolver_destruccion` |
| `historia` |  `historia.leer` · `historia.abrir` · `historia.crear` · `historia.editar` · `historia.cerrar` · `historia.reabrir` · `historia.eliminar` · `historia.ver_estado` · `historia.acceder` |
| `informe` |  `informe.anular_backoffice` |
| `informes` |  `informes.plantillas_gestionar` |
| `mensajes` |  `mensajes.bandeja` · `mensajes.aviso_uo` |
| `plan` |  `plan.leer` · `plan.crear` · `plan.editar` · `plan.eliminar` |
| `prestacion_persona` |  `prestacion_persona.gestionar` |
| `prestacion` |  `prestacion.asignar` |
| `red` |  `red.ver` |
| `referencia` |  `referencia.cambiar` |
| `rol` |  `rol.aprobar` |
| `solicitud` |  `solicitud.crear` · `solicitud.ver` · `solicitud.tramitar` · `solicitud.registrar_manual` · `solicitud.anular_supervision` |
| `supervision` |  `supervision.panel` |
| `tramitacion` |  `tramitacion.bandeja` |
| `trazabilidad` |  `trazabilidad.consultar` |
| `usuario` |  `usuario.crear` · `usuario.editar` · `usuario.dar_baja` · `usuario.desactivar_equipo` |

---

### `RolesSeeder`
Crea los **7 roles** del sistema y les asigna sus permisos. Es **aditivo**: añade con `givePermissionTo` los permisos que falten y no quita los que se hayan añadido desde el backoffice.
Debe ejecutarse después de `PermisosSeeder`.

| Rol | Descripción |
|---|---|
| `adm_sistema` | Acceso global. Todos los permisos. |
| `supervision` | Lectura de su ámbito, auditoría y aprobación de accesos protegidos. |
| `adm_usuarios` | Gestión de usuarios en su UO. |
| `intervencion` | Gestión completa de Historias Sociales en su UO. |
| `tramitacion` | Gestión administrativa y cierre de Historias. **No abre Historias Sociales** (solo `intervencion`, desde el 25 nov 2026). Sin acceso a contenido clínico. |
| `consulta_profesional` | Acceso acotado a ciudadanos y procesos asignados explícitamente. |
| `consulta_basica` | Ficha del ciudadano y citas. Sin acceso a Historia ni apuntes. |

---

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
Datos de ejemplo (tipo c, solo `DatabaseSeeder`). Crea sobre el primer centro disponible:
- 1 `HorarioCentro` de ejemplo ("Horario general", modo `estandar`, apertura y atención L-V 9:00-19:00).
- 3 `TipoSlot`: Entrevista TSR (45 min) · Primera atención SIA (30 min) · Reunión de coordinación (60 min).
  Los enlaza al **tipo de centro** del primer centro y, si ese tipo aún no tiene tipo de slot de citas,
  le pone el primero con su duración y su reserva de urgencias.
- Si el grupo `tipo_evento_agenda` no existe en `catalogos_sistema`, la clave `reunion_equipo`.

⚠️ Si no existe ningún centro, el seeder no genera datos (no lanza error).

---

## Módulo Prestaciones (`Modules/Prestaciones/`)

`CatalogosSistemaSeeder` entra en ambos seeders principales y crea los catálogos generales; `centro.tipo`, las prestaciones y sus categorías municipales proceden del paquete. `PrestacionesSeeder` permanece en el flujo de desarrollo y usa la guía del paquete de Madrid (`GuiaPrestaciones`); crea lo que falta por código y no sobrescribe prestaciones existentes. No es parte de `DatosInicialesSeeder`. La revisión de la duplicación entre desarrollo y paquete sigue en BACKLOG.

---

## Módulo Documentos (`Modules/Documentos/`)

`TiposDocumentalesSeeder` está en `DatosInicialesSeeder`; `DocumentosSeeder`, solo en `DatabaseSeeder`.

### `TiposDocumentalesSeeder`
Tipos documentales de la custodia v2 (tabla `tipos_documentales`): informe médico · certificado ·
documento de identidad · resolución administrativa · informe externo · informe generado por VIDA
(nace inactivo) · otro · informe profesional. El antiguo grupo `documento.tipo` de `catalogos_sistema`
se retiró el 28 nov 2026. El tipo del PISO firmado lo crea una migración. Solo crea lo que falta, por
código: no cambia ni el nombre de un tipo existente. Tipo (a): entra en `DatosInicialesSeeder`.

### `DocumentosSeeder`
Solo en `DatabaseSeeder` (desarrollo). Llama a `TiposDocumentalesSeeder` y crea una **plantilla de informe social de ejemplo**
en la UO raíz, inactiva.

---

## Módulo Centro (`Modules/Centro/`)

### `CatalogosCentroSeeder`
Catálogos base: tipos de espacio, tipos de actividad y segmentos de población. Salió de `CentroSeeder`
(`DS-2026-12-07-01`). Solo crea lo que falta, por `slug`. Tipo (a): entra en `DatosInicialesSeeder`.

### Tipos de centro y `CentroSeeder`
El antiguo `TiposCentroSeeder` y `MigracionTipoCentro` se retiraron. El paquete municipal o el administrador crean los tipos de centro. `CentroSeeder` (datos de ejemplo, solo desarrollo) exige esos tipos, crea centros de ejemplo y una red; se ejecuta antes de `AgendaSeeder`. No crea tipos ni sustituye la carga del paquete.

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
Datos de ejemplo (tipo c, solo `DatabaseSeeder`). Llama a `IntervencionFichaSeeder`, que crea **o actualiza**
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
`vida:crear-admin` crea el administrador inicial después de los datos generales: pide correo, nombre y contraseña o la genera con `--generar`, asigna `adm_sistema` y exige cambio de contraseña; se niega si el correo existe. Los usuarios de demo/desarrollo salen de los mundos, con credenciales en el fichero local ignorado por Git `database/seeders/worlds/credenciales-demo.json`. No se incluyen contraseñas en el repositorio.

### Seeders de prueba (tipo c, a mano, nunca en producción)
- `HerramientasPruebaAreaJuridicaSeeder`: ficha, escala `prueba_riesgo_vivienda` y plantilla de prueba del área jurídica.
- `Database\Seeders\Demo\AgendaCentroPruebaSeeder`: datos de prueba de la agenda del centro en staging (etiqueta `TEST_CIAM`).
- Mundos demo: `demo:load` y `demo:reset` se niegan con `APP_ENV=production`.
- `Database\Seeders\Demo\Ciam\DemoCiamSeeder`: escenas y datos ficticios de la demo, etiqueta `TEST_CIAM`; requiere paquete de Madrid (módulo `servicios`) y mundo «Prueba CIAM». Idempotente, admite `CIAM_DEMO_DRY_RUN=1`; la contraseña se obtiene de la configuración local del entorno.
- `Database\Seeders\Demo\Ciam\DemoCiamConsentimientosSeeder`: datos de Alba y hoja firmada en la custodia; después del anterior, desde staging como `www-data`.
- `Database\Seeders\Demo\Ciam\DemoCiamGuionSeeder`: completa escenas, roles, objetivos, actividades y accesos de la demo, incluidas las sesiones programadas de Inés y la asignación de Lucía. Idempotente, admite `CIAM_DEMO_DRY_RUN=1`; Alba sigue en el seeder de consentimientos.

**Comprobación y restauración en staging.** `demo:ciam:comprobar` comprueba el guion sin escribir, con salida no cero si falla una comprobación (también contrasta las credenciales locales sin mostrarlas). Los comandos `vida:instantanea:crear {nombre}`, `vida:instantanea:restaurar {nombre}` y `vida:instantanea:listar` gestionan puntos de restauración de base de datos y ficheros de custodia. Consultar el procedimiento y el estado de la instantánea vigente exclusivamente en `SESSION.md` y `guion-demo-ciam-2026-12-21.md`; restaurar es una operación destructiva y se realiza solo por el responsable en staging, nunca producción. No lanzar seeders entre sesiones.

---

## Ejecución

```bash
# Desde vida/

# Desarrollo: una vez aplicadas migraciones, datos iniciales y paquete municipal de Madrid
php artisan db:seed

# Instalación general: solo datos comunes (tipo a)
sudo -u www-data php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force

# Un seeder concreto, si hace falta
# php artisan db:seed --class="Modules\Prestaciones\Database\Seeders\PrestacionesSeeder"
```

Los seeders generales crean lo que falta, salvo los catálogos oficiales que se actualizan desde su fuente. Los paquetes municipales tienen su propia regla de creación sin sobrescritura (DS-2026-12-14-15). Algunos seeders de ejemplo sí sobrescriben; no deben ejecutarse sobre datos de producción o como mecanismo de actualización.
