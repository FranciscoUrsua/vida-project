# Instrucciones CLI — Datos de la demo del CIAM y puntos de restauración

**Para qué:** dejar staging listo para las tres sesiones (prueba el 16 dic, demo a colegas el 18, demo a las responsables de los CIAM el 21) y poder **volver al estado inicial después de cada una** en un par de minutos.
**Guion de referencia:** `docs/guion-demo-ciam-2026-12-21.md`. Todo lo que el guion da por hecho tiene que existir y estar en el estado que dice.
**Tipo de trabajo:** datos de staging, tres correcciones pequeñas y dos comandos nuevos. Nada de funcionalidad nueva.

**Regla de trabajo:** si algo del guion no se puede dejar como dice sin tocar funcionalidad, **para e informa**; se cambia el guion, no la aplicación. Nada de esto se ejecuta en producción.

**Antes de empezar**, lee `CLAUDE.md`, `SESSION.md` (tarea del 13 dic y hallazgos del recorrido), `docs/guion-demo-ciam-2026-12-21.md` y `docs/seeders.md`. Ayer se movió la configuración del CIAM al paquete de Madrid: comprueba que los seeders de la demo siguen encontrando lo que usan.

---

## Paso 0 — Verificación (informa antes de seguir)

1. `git pull`; suite completa. Anota fallos previos.
2. Dónde viven ahora `DemoCiamSeeder`, `DemoCiamConsentimientosSeeder`, `EscenasCiam` y la configuración del CIAM tras la separación del municipio, y si `demo_ciam.yaml` sigue cargando.
3. **Estado actual de staging frente al guion.** Tabla, persona por persona y usuario por usuario, con lo que hay y lo que falta:
   - los 8 usuarios del guion §1: existen, roles, centro, contraseña en `credenciales-demo.json`;
   - las personas del guion §2 y su estado (planes, pases con valoración profesional, consentimientos, protección, inscripciones);
   - **Carmen Ruiz Dorado:** confirma que no tiene nada en el CIAM (ni plan, ni cita, ni protección). Si las pruebas de estos días han creado algo, **lista qué**.
4. Base de datos y documentos de staging: nombre de la base, usuario, versión de `pg_dump` y del servidor PostgreSQL, ruta de `DOCUMENTOS_RUTA` y del resto de `storage/app`, espacio libre en disco.
5. Desde dónde se ejecuta Claude CLI respecto a la base de staging (en el propio servidor o en local contra la base compartida). Los comandos del paso 2 se ejecutan **en el servidor**.

---

## Paso 1 — Instantánea de seguridad (antes de tocar nada)

Antes de cambiar ningún dato, una copia de la base y de `storage/app` con `pg_dump -Fc` y `tar`, en `/var/backups/vida/instantaneas/antes-datos-demo-<fecha>.*`. Si los comandos del paso 2 aún no existen, a mano. Anota la ruta en `SESSION.md`.

---

## Paso 2 — Puntos de restauración: `vida:instantanea`

Tres comandos genéricos, que servirán también en los entornos nuevos (`docs/infraestructura-entornos.md`).

### 2.1 `vida:instantanea:crear {nombre}`

- `pg_dump -Fc` de la base de la conexión por defecto y `tar` de `storage/app` (documentos de la custodia y PDF generados incluidos; sin `storage/logs` ni cachés).
- Guarda en `/var/backups/vida/instantaneas/<nombre>/` (configurable con `VIDA_INSTANTANEAS_RUTA`): `base.dump`, `storage.tar.gz` y `manifiesto.json` (fecha, commit de `git`, última migración aplicada, nombre de la base, tamaño, sumas de comprobación).
- Si ya existe una con ese nombre, pide confirmación o `--sobrescribir`.

### 2.2 `vida:instantanea:restaurar {nombre}`

1. **Se niega** si `APP_ENV=production` o si la base del manifiesto no es la de la conexión actual. Pide confirmación escrita (el nombre de la instantánea) salvo con `--confirmar`.
2. `php artisan down` con la página 503 propia.
3. Corta las conexiones abiertas a la base (`pg_terminate_backend`, excepto la propia).
4. `pg_restore --clean --if-exists --no-owner` de `base.dump`.
5. Sustituye `storage/app` por el del tar (primero lo descomprime a una carpeta temporal y solo después intercambia, para no quedarse a medias).
6. `php artisan migrate --force`: si desde la instantánea se ha desplegado alguna migración, se aplica.
7. `optimize:clear`, `queue:restart`, permisos de `storage` como en el despliegue, `up`.
8. Muestra la duración y el resultado de `demo:ciam:comprobar` (paso 5).

### 2.3 `vida:instantanea:listar`

Nombre, fecha, commit, tamaño.

### 2.4 Tests

`InstantaneaTest`: crear y restaurar sobre la base de tests con un dato cambiado entre medias (vuelve el original); negativa con `APP_ENV=production` **[negativo]**; negativa con un manifiesto de otra base **[negativo]**; restauración interrumpida a mitad del tar no deja `storage/app` vacío.

---

## Paso 3 — Correcciones pendientes del recorrido

1. **Domicilio «—» en el documento del plan** (`plan.blade.php:166`): usar el campo de domicilio que existe (`direccion_texto` o el accessor que corresponda; comprueba cuál). Test: el PDF de un plan de una persona con domicilio contiene la calle.
2. **`{{ numero_pagina }}` literal en el pie:** que el marcador se sustituya por el número de página con el mecanismo que use el generador de PDF del proyecto (el de los informes, si ya lo resuelve). Test: el pie no contiene `{{`.
3. **Objetivos con doble número** («1. 1. Restablecer…»): corrección **de datos**. Quita el número del principio del texto de los objetivos del catálogo en la configuración del CIAM (donde viva ahora) y en la base de staging, conservando el resto («Seguridad psicológica — Reducir…»). El documento numera solo.

---

## Paso 4 — Datos de la demo

Seeder idempotente (crea lo que falta, corrige lo que no está como debe, no duplica), con la etiqueta `TEST_CIAM` y en el mundo «Prueba CIAM». **Fechas:** las actuales (julio a diciembre de 2026) valen. Lo que tenga que estar «en el futuro» el día 21, a partir del 22 de diciembre.

### 4.1 Usuarios (guion §1)

Los 8, con sus roles y centro. Si alguno no existe o tiene otro rol, se corrige. Contraseñas en `credenciales-demo.json`, nunca en el código ni en el informe.

### 4.2 Por escena

| Escena | Tiene que estar así |
|---|---|
| 1. Recepción | **Carmen Ruiz Dorado** (NIF 50873142B) y **Mario**: alta en el CSS Entrevías en julio, unidad de convivencia, ficha sociodemográfica, Historia Social del CSS con PISO activo de `ts1.css`. **Nada en el CIAM.** Agenda del CIAM: cuadrante de **Lucía Benítez** (`ts1.ciam`) publicado del 16 al 31 de diciembre, con huecos libres los días 16, 18, 21 y 22. **Lucía Moreno Gil**, protegida: en el buscador de recepción, solo iniciales (comprueba que es lo que hace hoy y anótalo) |
| 2. TS del CIAM | El tipo «PIA · Área social» ofrecido en el CIAM, con instrumentos recomendados y la ficha «Historia de la relación y tipología de la violencia» con un campo de selección múltiple. Objetivos sin doble número |
| 3. TS del CSS | `ts1.css` es profesional de referencia de Carmen. Comprueba con un test o en el servidor **qué ve `ts1.css` de Carmen después de que una profesional del CIAM le abra un PIA y la marque protegida**, y anótalo para el guion. No cambies la regla |
| 4. Psicóloga | Lucía Moreno: plan de seguridad (firmado), PIA social (`ts1.ciam`), PIA psicológico (`psicologa.ciam`); E-EIIM de septiembre y de diciembre, **las dos con valoración profesional** y con ejes que mejoran. El documento del PIA psicológico sale con título propio, referencia a las valoraciones, resultado de la escala, domicilio y número de página. **Rosario Delgado:** PIA de familiares con su valoración |
| 5. Psicóloga infantil | **Alba:** lanza `DemoCiamConsentimientosSeeder` (primero con `CIAM_DEMO_DRY_RUN=1`): consentimiento de atención psicológica otorgado, hoja firmada en la custodia vinculada a Lucía y a Alba, PIA infantil activo. **Nerea (14) y Yolanda:** sin ningún consentimiento; el requisito bloqueante en «crear plan» del PIA infantil sigue activo |
| 6. Recepción | Una actividad **abierta y publicada** del CIAM en la que `aux1.ciam` pueda inscribir a Nerea, con plazas y una sesión después del 22 de diciembre; el requisito salvable de autorización de actividades para menores sigue activo |
| 7. Psicóloga | **Inés Navarro:** PIA de malestares trimestral, grupo «Cuerpo, cuidados y malestar» con seis sesiones y asistencias, E-EIIM pre y post con valoración profesional, una encuesta del taller grabada. La plantilla de encuesta del taller, imprimible |
| 8. Directora | Mesa de Igualdad de Puente de Vallecas con contactos, una reunión cerrada con acuerdos y la actividad de sensibilización con asistentes por sexo. Accesos de varias profesionales a Lucía Moreno en la auditoría |
| 9. Administración | Nada especial: la escena cambia la configuración en directo y la restauración la deshace. La CMGB, configurada e inactiva |

### 4.3 Lo que no se toca

Las demás personas y datos de «Prueba CIAM» y de staging. Nada fuera de `TEST_CIAM`.

---

## Paso 5 — `demo:ciam:comprobar`

Comando **de solo lectura** que recorre la tabla del paso 4.2 y responde ✔ o ✘ con el motivo, por escena. Es lo que se ejecuta después de cada restauración y la mañana de cada demo. Debe detectar, como mínimo:

- usuarios y roles del guion;
- Carmen sin nada en el CIAM y no protegida;
- huecos libres de `ts1.ciam` en los próximos días hábiles;
- Lucía Moreno protegida, con sus tres planes y dos pases con valoración;
- Alba con consentimiento otorgado y PIA infantil; Nerea sin consentimiento y con los dos requisitos activos;
- actividad abierta con plazas para Nerea;
- Inés con encuesta, asistencias y dos pases;
- la reunión y la actividad comunitarias;
- que el PDF del PIA psicológico de Lucía contiene el domicilio y no contiene `{{` ni «1. 1.».

Sin credenciales en la salida. Si cualquier línea sale ✘, el comando termina con código distinto de cero.

---

## Paso 6 — Instantánea de la demo

Cuando `demo:ciam:comprobar` salga todo ✔: `php artisan vida:instantanea:crear demo-ciam`. Anota en `SESSION.md` la fecha, el commit y el tamaño.

---

## Cierre

1. Suites afectadas y suite completa sin fallos nuevos; `npm run build` y `ui:auditar` si se ha tocado Blade.
2. `docs/seeders.md`: el seeder de la demo y `demo:ciam:comprobar`. `docs/puesta-en-produccion.md` no se toca (las instantáneas no son para producción).
3. En el guion (`docs/guion-demo-ciam-2026-12-21.md`), solo si algo ha cambiado: lo que ve `ts1.css` (escena 3), lo que ve recepción de una persona protegida (escena 1) y la checklist del §0 marcada.
4. CHANGELOG, SESSION (con el procedimiento de restauración de la sección siguiente), BACKLOG: quita lo resuelto (Alba, domicilio, pie, doble número). Push y despliegue en verde.

---

## Procedimiento después de cada sesión (para `SESSION.md`)

En el servidor de staging, en la carpeta de la aplicación, con el usuario del despliegue:

```bash
php artisan vida:instantanea:restaurar demo-ciam   # pide escribir «demo-ciam»
php artisan demo:ciam:comprobar                     # todo ✔
```

- **Entre sesiones, no cargues datos ni lances seeders en staging.** Si se despliega código con migraciones, la restauración las aplica sola. Si cambian los datos de la demo, se vuelve a crear la instantánea.
- La restauración devuelve **toda** la base de staging al momento de la instantánea: lo que se haga en staging entre medias se pierde. También en la base local si apunta a la de staging.
