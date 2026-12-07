# Seeders — VIDA 360

Inventario completo de seeders del proyecto, con descripción de los datos que genera cada uno,
el orden de ejecución y el estado de integración en el flujo principal.

---

## Dos puntos de entrada

Hay dos seeders que orquestan a los demás, con distinto fin:

- **`DatabaseSeeder`** (`database/seeders/DatabaseSeeder.php`) es el de **desarrollo**. Mezcla los datos institucionales con datos de ejemplo (estructura de UO, centros, red, horario y tipos de slot) y usuarios de desarrollo con contraseñas conocidas. Se ejecuta con `php artisan db:seed` desde `vida/`, solo en desarrollo. **No se ejecuta en producción.**
- **`DatosInicialesSeeder`** (`database/seeders/DatosInicialesSeeder.php`) es el de **producción**: carga solo los datos institucionales (tipo a del criterio RB1) y nada más. Se ejecuta con `php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force`. Procedimiento: `docs/puesta-en-produccion.md` §7.

Criterio RB1 (`docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md`): **(a)** datos institucionales comunes a cualquier organización → seeder idempotente (los de tipo a solo crean lo que falta, salvo las cargas desde fuentes oficiales), también en producción; **(b)** configuración de cada organización → backoffice; **(c)** datos de prueba o demo → nunca en producción (`DS-2026-12-07-01` y `DS-2026-12-07-02`).

### `DatabaseSeeder` (desarrollo)

Invoca los seeders en este orden:

```
 1. PermisosSeeder
 2. RolesSeeder
 3. ConfiguracionRolesSeeder
 4. UoSeeder                        →  TiposUnidadOrganizativaSeeder; estructura de UO de ejemplo
 5. OrganizacionSeeder              →  ConfiguracionSeeder
                                    →  ColectivosProtegidosSeeder
                                    →  ServiciosEmergenciaSeeder
                                    →  DistritosSeeder
                                    →  UnidadesTerritorialesSeeder
 6. TipoRelacionSeeder
 7. CargosSeeder
 8. RolesSugeridosCargoSeeder
 9. TitulacionesSeeder
10. TiposRelacionProfesionalSeeder
11. CatalogosSistemaSeeder
12. CatalogosOficialesSeeder
13. CentroSeeder                    →  CatalogosCentroSeeder; tipos de centro; 3 centros y 1 red de ejemplo
14. PrestacionesSeeder
15. AgendaSeeder                    (horario y tipos de slot de ejemplo)
16. DocumentosSeeder                →  TiposDocumentalesSeeder
                                    →  ParametroInformeSeeder; plantilla de informe de ejemplo
17. IntervencionSeeder              →  IntervencionFichaSeeder; valoración ASP inicial de ejemplo
18. EscalaSeeder
19. AreasEncargoSeeder
20. FichaSociodemograficaSeeder
21. PerfilesAnonimizacionSeeder
22. UsuariosSeeder                  (4 usuarios de desarrollo)
```

No crea el usuario admin directamente: los usuarios de desarrollo los crea `UsuariosSeeder` (paso 22).

### `DatosInicialesSeeder` (producción)

Invoca solo seeders de tipo (a), en este orden:

```
 1. PermisosSeeder
 2. RolesSeeder
 3. ConfiguracionRolesSeeder
 4. OrganizacionSeeder              (con sus cinco sub-seeders)
 5. TiposUnidadOrganizativaSeeder
 6. UnidadOrganizativaRaizSeeder    (solo si no hay ninguna UO)
 7. TipoRelacionSeeder
 8. CargosSeeder
 9. RolesSugeridosCargoSeeder
10. TitulacionesSeeder
11. TiposRelacionProfesionalSeeder
12. CatalogosSistemaSeeder          (incluye `centro.tipo`)
13. CatalogosOficialesSeeder
14. CatalogosComunitariaSeeder
15. CatalogosCentroSeeder
16. TiposCentroSeeder               (los 13 tipos de centro base, después de `centro.tipo` y de la UO raíz)
17. TipoPlanSeeder
18. TiposDocumentalesSeeder
19. PrestacionesSeeder              (después de los tipos de centro, a los que enlaza las prestaciones)
20. EscalaSeeder
21. AreasEncargoSeeder
22. FichaSociodemograficaSeeder
23. PerfilesAnonimizacionSeeder
```

No llama a `UoSeeder`, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `IntervencionSeeder` ni `UsuariosSeeder`, que crean datos de ejemplo o de desarrollo.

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

### `UnidadOrganizativaRaizSeeder`
Crea la **UO raíz** de una instalación nueva, con el nombre de `configuracion.nombre_organizacion`
y tipo `ayuntamiento`, **solo si no existe ninguna UO** (aunque esté dada de baja). Los tipos de
centro necesitan una UO funcional (`DS-2026-12-07-02`, opción A). Tipo (a): solo en `DatosInicialesSeeder`.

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

Orquestado por `OrganizacionSeeder`, que llama a los cinco sub-seeders en orden.

### `ConfiguracionSeeder`
Crea las **claves de configuración global** del sistema en la tabla `configuracion`.
Son `nombre_organizacion`, `municipio` y `provincia`.
Idempotente: `firstOrCreate` por clave.

### `ColectivosProtegidosSeeder`
Crea los **colectivos especialmente protegidos** (tabla `colectivos_protegidos`).
Son dos: menores y víctimas de violencia de género, con
`requiere_aprobacion_previa` según su nivel de protección.
Idempotente: `firstOrCreate` por nombre.

### `ServiciosEmergenciaSeeder`
Crea los **servicios de emergencia social preautorizados** (tabla `servicios_emergencia_preautorizados`).
Es uno: SAMUR Social.
Idempotente: `firstOrCreate` por nombre.

### `DistritosSeeder`
Crea los **21 distritos municipales de Madrid** con su código oficial y coordenadas geográficas centradas.
Idempotente: `firstOrCreate` por código.

Centro · Arganzuela · Retiro · Salamanca · Chamartín · Tetuán · Chamberí ·
Fuencarral-El Pardo · Moncloa-Aravaca · Latina · Carabanchel · Usera ·
Puente de Vallecas · Moratalaz · Ciudad Lineal · Hortaleza · Villaverde ·
Villa de Vallecas · Vicálvaro · San Blas-Canillejas · Barajas.

### `UnidadesTerritorialesSeeder`
Barrios y secciones censales de Madrid, desde los ficheros oficiales. Delega en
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

Integrados en `DatabaseSeeder` y en `DatosInicialesSeeder`. `CatalogosSistemaSeeder` va antes que `PrestacionesSeeder`.

### `CatalogosSistemaSeeder`
Crea los **catálogos del módulo** en `catalogos_sistema` (objetivos generales, nivel de
atención, competencia, forma de gestión, financiación, población) y el grupo `centro.tipo`,
del que salen los tipos de centro. Solo crea lo que falta (`firstOrCreate`) y no reactiva lo
desactivado a mano (`DS-2026-12-07-01`). Las **22 categorías** de la Guía 2026 (`prestacion.categoria`) las
carga `PrestacionesSeeder`, no este seeder.

### `PrestacionesSeeder`
Carga las **113 fichas** de la Guía de Prestaciones 2026
(`docs/referencia/prestaciones-guia-2026.json`, con vía de acceso, unidad tramitadora
y tipos de centro) y las **22 categorías** de la guía (`prestacion.categoria`).
**Solo crea lo que falta**, por código, contando las prestaciones dadas de baja: no
sobrescribe prestaciones ni categorías existentes. Sin datos de prueba ni la
derivación `DER-PIA`.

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
Solo en `DatabaseSeeder` (desarrollo). Llama a `TiposDocumentalesSeeder` y a `ParametroInformeSeeder`
(parámetros configurables de ejemplo de los informes) y crea una **plantilla de informe social de ejemplo**
en la UO raíz, inactiva.

---

## Módulo Centro (`Modules/Centro/`)

### `CatalogosCentroSeeder`
Catálogos base: tipos de espacio, tipos de actividad y segmentos de población. Salió de `CentroSeeder`
(`DS-2026-12-07-01`). Solo crea lo que falta, por `slug`. Tipo (a): entra en `DatosInicialesSeeder`.

### `TiposCentroSeeder`
Los **13 tipos de centro base**, uno por clave del catálogo `centro.tipo`, con `MigracionTipoCentro`.
Los tipos cuya UO funcional prevista no existe quedan colgados de la UO raíz (`UnidadOrganizativaRaizSeeder`);
`adm_sistema` la cambia después. Solo crea los tipos que faltan. Tipo (a): entra en `DatosInicialesSeeder`,
antes de `PrestacionesSeeder`.

### `CentroSeeder`
Datos de ejemplo (tipo c, solo `DatabaseSeeder`). Llama a `CatalogosCentroSeeder`, crea los tipos de centro
con `MigracionTipoCentro`, tres centros de ejemplo (cada uno con su UO instrumental) y una red de ejemplo.
Idempotente: `firstOrCreate`. `DatabaseSeeder` lo ejecuta antes de `AgendaSeeder`, así que `AgendaSeeder`
siempre encuentra un centro.

---

## Módulo Comunitaria (`Modules/Comunitaria/`)

### `CatalogosComunitariaSeeder`
Catálogos de la intervención comunitaria (`comunitaria.publico`, `rol_centro`, `sector`, `tematica`,
`tipo_actividad`, `tipo_entidad`, `tipo_espacio`) y los tipos de evento de la agenda dinamizadora
(`tipo_evento_agenda`). Idempotente por (grupo, clave): no cambia etiquetas ni reactiva valores desactivados.
Lo usa también una migración de datos. Tipo (a): entra en `DatosInicialesSeeder`.

---

## Módulo Intervención (`Modules/Intervencion/`)

### `TipoPlanSeeder`
Los **7 tipos de plan** iniciales (`asp_general`, `asp_psicologico`, `asp_socioeducativo`,
`esp_familia_infancia`, `esp_violencia_genero`, `esp_mayores`, `esp_inclusion`). Solo crea lo que falta, por
`slug`. Marca `asp_general` como principal solo si no hay ya un tipo principal, y ofrece los dos ASP
especializados en `css_general` si ese tipo de centro existe. Tipo (a): entra en `DatosInicialesSeeder`.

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

## Otros seeders del core

### `CatalogosOficialesSeeder`
Países, nivel de estudios, situación laboral e idiomas (`comun.pais`, `comun.nivel_estudios`,
`comun.situacion_laboral`, `comun.idioma`) desde los CSV de las fuentes oficiales. Actualiza por clave sin
duplicar, sin reactivar lo desactivado a mano y sin borrar. En los entornos desplegados los carga también la
migración `2026_11_26_200002_cargar_catalogos_oficiales`. Tipo (a).

### `PerfilesAnonimizacionSeeder`
Los cuatro perfiles de anonimización del sistema (`supervision_interna`, `analitica_interna`,
`datos_abiertos`, `investigacion_externa`), con `es_sistema = true`. `firstOrCreate`. Tipo (a).

### `UsuariosSeeder`
**4 usuarios de desarrollo** con credenciales conocidas: `admin@vida.local` (`adm_sistema`),
`supervisor@vida.local` (`supervision` + `adm_usuarios`), `intervencion@vida.local` (`intervencion`) y
`consulta@vida.local` (`consulta_basica`). Tipo (c). Solo `DatabaseSeeder`; el primer `adm_sistema` de
producción se crea a mano (`docs/puesta-en-produccion.md` §8).

### Seeders de prueba (tipo c, a mano, nunca en producción)
- `HerramientasPruebaAreaJuridicaSeeder`: ficha, escala `prueba_riesgo_vivienda` y plantilla de prueba del área jurídica.
- `Database\Seeders\Demo\AgendaCentroPruebaSeeder`: datos de prueba de la agenda del centro en staging (etiqueta `TEST_CIAM`).
- Mundos demo: `demo:load` y `demo:reset` se niegan con `APP_ENV=production`.

---

## Ejecución

```bash
# Desde vida/

# Desarrollo: catálogos, datos de ejemplo y usuarios de desarrollo
php artisan db:seed

# Producción: solo los datos institucionales (tipo a)
sudo -u www-data php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force

# Un seeder concreto, si hace falta
# php artisan db:seed --class="Modules\Prestaciones\Database\Seeders\PrestacionesSeeder"
```

Todos los seeders son **idempotentes**: se pueden ejecutar varias veces sin generar duplicados. Los de tipo (a)
solo crean lo que falta, salvo las dos cargas desde fuentes oficiales (catálogos oficiales; barrios y secciones
censales), que actualizan desde la fuente. Algunos seeders de ejemplo sí sobrescriben: `IntervencionFichaSeeder`
y `ParametroInformeSeeder` (`updateOrCreate`).
