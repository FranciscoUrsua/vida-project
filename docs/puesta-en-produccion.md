# Puesta en producción de VIDA 360 (runbook)

Procedimiento para montar un servidor de producción y desplegar VIDA por primera vez, y
comprobaciones de cada despliegue. Termina con la **checklist de salida** (§11).

Convenciones: la aplicación vive en `/var/www/vida-project/vida`; la web, el cron y la cola
corren como `www-data`; los comandos de artisan que se lanzan a mano van con
`sudo -u www-data php artisan …` (ver `deploy/README.md`, «Usuario de los comandos»).

---

## 1. Requisitos del servidor

| Componente | Versión / paquete (Ubuntu) | Para qué |
|---|---|---|
| PHP | 8.5 con FPM (`php8.5-fpm`) y extensiones `pgsql`, `redis`, `mbstring`, `xml`, `curl`, `zip`, `intl`, `gd`, `bcmath`, `imagick` | Aplicación |
| PostgreSQL | 18 en CI; validar la versión del servidor, con `pg_trgm` | Base de datos (las migraciones crean la extensión) |
| Redis | `redis-server` | Caché, sesiones, cola, latido del planificador y bloqueos |
| Servidor web | nginx con `client_max_body_size 50M` | Debe coincidir con `DOCUMENTOS_MAX_SUBIDA_KB` |
| Node.js y npm | requisitos del [README](../README.md#requisitos-del-sistema) | `npm ci && npm run build` en cada despliegue |
| Composer | 2.x | `composer install --no-dev --optimize-autoloader` |
| cron | `cron` | Planificador y vigilancia (`deploy/cron.d/vida`) |
| systemd | — | Worker de la cola (`deploy/systemd/vida-queue.service`) |

**Dependencias de la custodia de documentos** (`decisiones-tecnicas.md` §14): `qpdf`,
`ghostscript`, `poppler-utils` (`pdfinfo`, `pdfsig`, `pdftotext`), `libreoffice-writer-nogui`,
`php8.5-imagick` con la política de ImageMagick que limita memoria y área, y `clamav-daemon`.

**PHP:** `upload_max_filesize` y `post_max_size` al menos de 50M (igual que nginx y que
`DOCUMENTOS_MAX_SUBIDA_KB`).

## 2. Variables de entorno obligatorias

Se parte de `vida/.env.example`. Las que **no** pueden faltar o quedarse con el valor de ejemplo:

| Variable | Valor en producción | Notas |
|---|---|---|
| `APP_NAME` | `VIDA360` | Identidad de la aplicación |
| `APP_ENV_LABEL` | `Producción` | Etiqueta del entorno |
| `APP_DEMO` | `false` | No presentar el entorno como demo |
| `APP_LOCALE`, `APP_FALLBACK_LOCALE` | `es` | Idioma de la instalación en español |
| `APP_ENV` | `production` | Bloquea los mundos demo (`demo:*`, página de Filament) y `auditoria:purgar-en-claro` |
| `APP_DEBUG` | `false` | **Nunca `true`**: mostraría trazas con datos |
| `APP_KEY` | `php artisan key:generate --show`, una vez | Cifra los datos personales (casts `encrypted`). **Si se pierde, los datos son ilegibles.** Guardar copia fuera del servidor. Para rotarla, `APP_PREVIOUS_KEYS` |
| `APP_URL` | URL pública con `https://` | Enlaces y documentos compartidos |
| `APP_PSEUDONYM_KEY` | aleatoria, 64 caracteres | Alias estables de la anonimización y la API |
| `VIDA_INDICE_BUSQUEDA_CLAVE` | `base64:` seguido de al menos 32 bytes aleatorios codificados en base64, distinta de las claves de cifrado | Índice ciego de búsqueda (B15). Sin ella, crear o editar personas falla. Si cambia, hay que lanzar `busqueda:reindexar` |
| `DOCUMENTOS_CLAVE_MAESTRA_FICHERO` | `/etc/vida/clave-documentos` | Clave maestra de los documentos en un fichero (B20, §3). **No** usar `DOCUMENTOS_CLAVE_MAESTRA` en producción |
| `DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS` | vacía | Solo durante una rotación (`documentos:rotar-clave`) |
| `DOCUMENTOS_RUTA`, `DOCUMENTOS_DISCO` | `/srv/vida/documentos` (ejemplo), `documentos` | Directorio exclusivo del entorno, fuera del proyecto y de la web; propietario `www-data`, 0700 (ficheros 0600) |
| `DOCUMENTOS_ANTIVIRUS` | `clamav` | `fake` solo se admite en tests |
| `DOCUMENTOS_CLAMD_SOCKET` | `/var/run/clamav/clamd.ctl` | El de la instalación de clamd |
| `DOCUMENTOS_MAX_SUBIDA_KB` | `51200` | Igual o menor que nginx y PHP |
| `DB_CONNECTION` | `pgsql` | Crear previamente una BD y un usuario propios, con permisos para las migraciones; instalar `pg_trgm` en esa BD si el usuario no puede crear la extensión |
| `DB_*` | BD propia de producción | **Nunca** la de staging o desarrollo (B22 solo rige en desarrollo) |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `redis` | La cola y el latido dependen de Redis |
| `QUEUE_FAILED_DRIVER` | `database-uuids` (por defecto) | `sistema:vigilar` lee los fallidos de `failed_jobs` |
| `MAIL_*` | SMTP de la organización | Credenciales del servicio de correo (IAM en Madrid) (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`). Ejemplo comentado en `.env.example` |
| `COMUNICACIONES_CORREO_ACTIVO` | `true` cuando haya SMTP | Activa el correo del módulo Comunicaciones (`docs/modulo-comunicaciones.md`): recuperación de contraseña, «contraseña cambiada», vigilancia. Con `false`, la recuperación avisa a la supervisión como antes. Comprobar con `php artisan comunicaciones:probar correo <dirección>` y ver el envío como `enviado` (cola en marcha) |
| `COMUNICACIONES_SMS_ACTIVO`, `COMUNICACIONES_WHATSAPP_ACTIVO` | `false` | Simulados en la 1.0: si se activan, los textos solo van a la bandeja de pruebas |
| `COMUNICACIONES_REMITENTE_DIRECCION`, `COMUNICACIONES_REMITENTE_NOMBRE` | dirección institucional sin respuesta | Remitente de los avisos por correo |

Opcionales de la vigilancia (`config/sistema.php`): `VIGILANCIA_LATIDO_MINUTOS` (60),
`VIGILANCIA_CALLEJERO_DIAS` (40), `VIGILANCIA_DISCO_MINIMO_PORCENTAJE` (10).

Después de cambiar el `.env`: `sudo -u www-data php artisan config:cache`.

## 3. Fichero de la clave maestra de documentos (B20)

Solo lo lee `www-data`. Se crea una vez y se guarda una copia fuera del servidor, con la misma
custodia que `APP_KEY`: sin ella no se puede abrir ningún documento.

```bash
sudo install -d -m 0755 /etc/vida
# Clave nueva (instalación limpia):
openssl rand -base64 32 | sudo install -m 0400 -o www-data -g www-data /dev/stdin /etc/vida/clave-documentos
# Si se migra desde un .env con DOCUMENTOS_CLAVE_MAESTRA, pasar la misma clave, sin cambiarla:
#   grep -m1 '^DOCUMENTOS_CLAVE_MAESTRA=' .env | cut -d= -f2- | sudo install -m 0400 -o www-data -g www-data /dev/stdin /etc/vida/clave-documentos
```

En el `.env`, `DOCUMENTOS_CLAVE_MAESTRA_FICHERO=/etc/vida/clave-documentos` y sin
`DOCUMENTOS_CLAVE_MAESTRA`. Comprobación: `sudo -u www-data php artisan documentos:verificar-integridad`.

## 4. AppArmor: qpdf y gs

Ubuntu confina `qpdf` y `gs`, y sus perfiles no dejan leer la zona temporal de ingesta. Sin
estas reglas **no se puede subir ningún PDF** (`decisiones-tecnicas.md` §14).

```bash
echo '/var/www/vida-project/vida/storage/app/tmp/** rwk,' | sudo tee -a /etc/apparmor.d/local/qpdf
echo '/var/www/vida-project/vida/storage/app/tmp/** rwk,' | sudo tee -a /etc/apparmor.d/local/gs
sudo apparmor_parser -r /etc/apparmor.d/qpdf /etc/apparmor.d/gs
```

**Tras cada `apt upgrade`** o cambio de versión de Ubuntu, de qpdf o de Ghostscript:

1. `grep storage /etc/apparmor.d/local/qpdf /etc/apparmor.d/local/gs`: siguen las dos líneas.
2. `sudo aa-status | grep -E 'qpdf|gs'`: los perfiles cargados.
3. `sudo -u www-data php artisan sistema:vigilar`: la prueba de qpdf y gs con un PDF mínimo en la zona temporal pasa (si no, avisa «qpdf o Ghostscript no pueden leer la zona temporal» con la salida de error).
4. Subir, desde la ficha de una persona de prueba, un PDF y una imagen.

Si falla, buscar `FalloHerramientaExterna` en `storage/logs/laravel.log` (binario, código de salida y salida de error).

## 5. clamd

- `StreamMaxLength` en `/etc/clamav/clamd.conf` **mayor** que el tamaño máximo de subida (p. ej. `StreamMaxLength 60M` con subidas de 50M). Si es menor, clamd responde «INSTREAM size limit exceeded» y la subida se rechaza.
- Tras cambiarlo: `sudo systemctl restart clamav-daemon`.
- Comprobación: `systemctl status clamav-daemon` y `sistema:vigilar` (envía `PING` por el socket y espera `PONG`).
- Las firmas tardan unos minutos en descargarse la primera vez (`clamav-freshclam`): hasta entonces clamd no arranca.

## 6. Planificador, vigilancia y cola

Con los ficheros de `deploy/` (detalle en [deploy/README.md](../deploy/README.md)). **En un primer despliegue, ejecutar la instalación y activación siguientes después de completar las migraciones y datos iniciales (§§7–8), con la configuración definitiva del entorno.** Retirar previamente solo los procesos antiguos de VIDA360, si existen, para no duplicar el planificador ni el worker.

```bash
cd /var/www/vida-project
sudo install -m 0644 -o root -g root deploy/cron.d/vida /etc/cron.d/vida
sudo install -m 0644 -o root -g root deploy/systemd/vida-queue.service /etc/systemd/system/vida-queue.service
sudo systemctl daemon-reload && sudo systemctl enable --now vida-queue
```

- `schedule:run` cada minuto: las tareas de `routes/console.php` (`schedule:list`) y el latido `sistema:latido`.
- `sistema:vigilar` cada hora, **fuera del planificador**: comprueba el latido, los trabajos fallidos, la antigüedad del callejero (más de 40 días), clamd, qpdf/gs en la zona temporal, el disco (menos del 10 % libre), los centros activos sin la configuración mínima de agenda y, desde el 9 dic 2026 (P8), que haya algún colectivo protegido activo, algún tipo de plan principal activo y ninguna prestación activa sin tipo de centro. Avisa a cada `adm_sistema` en VIDA, una vez por fallo mientras siga igual, y deja el fallo en el log. Además, por correo a cada `adm_sistema`, si `COMUNICACIONES_CORREO_ACTIVO=true` (`docs/modulo-comunicaciones.md`).
- El worker se reinicia solo (`Restart=always`); el despliegue termina con `php artisan queue:restart`.
- Tiene que haber **al menos un usuario `adm_sistema` activo**, o los avisos de la vigilancia solo quedan en el log.

## 7. Primer despliegue: migraciones y seeders

```bash
cd /var/www/vida-project/vida
composer install --no-dev --optimize-autoloader --no-interaction
npm ci --no-audit --no-fund && npm run build
sudo -u www-data php artisan migrate --force
sudo -u www-data php artisan storage:link --force
```

**No se ejecuta `php artisan db:seed` sin `--class`, `migrate:fresh`, ni ningún comando de demo o restauración de instantáneas de staging en producción.** `DatabaseSeeder` delega en los datos generales y conserva la restricción de uso fuera de producción. En producción se utiliza explícitamente `DatosInicialesSeeder`. Los datos ficticios requieren una preparación aparte. No crea usuarios. Los mundos demo y sus constructores se niegan en producción; la página Sistema › Mundos de prueba, demo y formación no se ofrece en Filament.

Desde el 9 dic 2026 (cierre de la 1.0, fase 3) los seeders de desarrollo o de prueba se niegan con `APP_ENV=production` antes de crear nada, con un mensaje que remite a `DatosInicialesSeeder` (trait `Database\Seeders\Concerns\SoloFueraDeProduccion`): `DatabaseSeeder`, los seeders de datos de ejemplo y los de demo. `UsuariosSeeder` fue retirado; los usuarios se crean explícitamente. Un seeder nuevo de tipo (c) usa el trait.

**Se ejecuta un solo seeder**, `DatosInicialesSeeder`, que carga los datos institucionales (tipo a) y nada más:

```bash
sudo -u www-data php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force
```

Cada seeder general crea lo que falta, sin sobrescribir ni reactivar lo desactivado, salvo los catálogos oficiales que se actualizan desde su fuente. `DatosInicialesSeeder` no contiene UO, tipos de centro, planes, prestaciones ni territorio de municipio concreto. Tras crear el administrador inicial (§8), cargar el paquete municipal (§7.2) o configurar la organización manualmente. Ver `seeders.md` y `decisiones-tecnicas.md` §20.

### 7.1 Datos iniciales

Criterio (RB1): **(a)** datos institucionales comunes a cualquier organización → `DatosInicialesSeeder`; **(b)** configuración de cada organización → paquete municipal explícito o backoffice (§7.2, §8 y §8 bis); **(c)** datos de prueba o demo → nunca en producción.

| Elemento | Tipo | De dónde sale | Quién | Qué falla si falta |
|---|---|---|---|---|
| Permisos, roles y nivel de supervisión de cada rol | a | `PermisosSeeder`, `RolesSeeder`, `ConfiguracionRolesSeeder` | seeder | Nadie puede hacer nada; sin roles no se puede crear el primer `adm_sistema` |
| Configuración global (nombre de la organización, municipio, código INE) | a / b | `ConfiguracionSeeder` crea claves vacías; el paquete municipal o el administrador les da valores | `adm_sistema` | Identidad de organización incompleta; sin código INE no se construye sección censal |
| Colectivos protegidos | a | `OrganizacionSeeder` | seeder | Catálogo de protección incompleto |
| Servicios de emergencia del municipio (Madrid: SAMUR Social) | b | Paquete municipal | administrador | Configuración municipal incompleta; su existencia no concede acceso por sí sola |
| Distritos, barrios y secciones censales | b | Paquete municipal, módulo `territorio`, o configuración | administrador | La asignación por domicilio no encuentra territorio |
| Tipos de unidad organizativa | a | `TiposUnidadOrganizativaSeeder` | seeder | El formulario de UO no ofrece tipos: no se puede crear la estructura |
| UO raíz y estructura | b | Paquete municipal o backoffice | `adm_sistema` | Sin UO no se crean centros |
| Tipos de relación entre personas | a | `TipoRelacionSeeder` | seeder | No se pueden registrar relaciones |
| Cargos, roles sugeridos por cargo, titulaciones, tipos de relación laboral | a | `CargosSeeder`, `RolesSugeridosCargoSeeder`, `TitulacionesSeeder`, `TiposRelacionProfesionalSeeder` | seeder | El alta de profesionales no ofrece opciones |
| Catálogos del sistema | a | `CatalogosSistemaSeeder` (sin `centro.tipo`) | seeder | Formularios sin opciones |
| Catálogo `centro.tipo` | b | Paquete municipal o configuración | administrador | No hay catálogo de tipos de centro |
| Países, estudios, situación laboral e idiomas | a | `CatalogosOficialesSeeder` (y una migración) | seeder | Ficha sociodemográfica sin opciones |
| Catálogos de intervención comunitaria | a | `CatalogosComunitariaSeeder` (y una migración) | seeder | Directorio y actividades comunitarias sin opciones |
| Tipos de espacio, tipos de actividad y segmentos de población | a | `CatalogosCentroSeeder` | seeder | Centros, espacios y actividades sin opciones |
| Tipos de centro | b | Paquete municipal o backoffice | `adm_sistema` | No se pueden crear centros |
| Tipos de plan | b | Paquete municipal o backoffice | `adm_sistema` | No se pueden abrir planes |
| Tipos documentales | a | `TiposDocumentalesSeeder` (el del PISO, una migración) | seeder | No se pueden subir documentos |
| Prestaciones municipales y sus categorías | b | Paquete municipal o backoffice | `adm_sistema`; revisar vías de acceso y tipos de centro | Catálogo de prestaciones vacío |
| Tipos de consentimiento y configuración de servicios (p. ej. CIAM) | b | Paquete municipal o backoffice | `adm_sistema`; validar contenido con los responsables | Sin tipos, instrumentos y requisitos específicos |
| Escalas (Barthel, Pfeiffer, Lawton-Brody) y áreas del encargo | a | `EscalaSeeder`, `AreasEncargoSeeder` | seeder | Sin escalas; encargos profesionales sin áreas |
| Ficha sociodemográfica | a | `FichaSociodemograficaSeeder` | seeder | La tarjeta de la ficha de la persona no tiene ficha |
| Perfiles de anonimización | a | `PerfilesAnonimizacionSeeder` | seeder | No hay exportaciones anonimizadas |
| Tipos de slot y su uso en cada tipo de centro (sección «Citas», B8) | b | Backoffice, «Agenda — Configuración › Tipos de slot» y «Centros y Servicios › Tipos de centro» | `adm_sistema` | El cuadrante se publica **sin huecos**: la publicación manual lo advierte y la automática salta el centro y avisa a la supervisión |
| Tipos de cita y su enlace con los tipos de slot | b | Backoffice, «Agenda — Configuración › Tipos de cita». El genérico «Cita» lo crea una migración y se enlaza solo al tipo de slot «Entrevista» (`DS-2026-12-03-12`); hay que enlazarlo porque, sin enlaces, admite cualquier tipo de slot | `adm_sistema` | Un tipo de cita sin tipos de slot enlazados no encuentra huecos ni se puede dar. Excepción: el genérico «Cita» sin enlaces se da en cualquier tipo de slot (también Descanso o Trabajo propio) desde la búsqueda de huecos, aunque la Agenda del centro no lo ofrece en ningún hueco; por eso se enlaza a «Entrevista» |
| Horario de cada centro | b | Backoffice, «Agenda — Configuración › Horarios de centro» (propio, o heredando el del tipo) | `adm_sistema` o quien configura el centro | Sin huecos de agenda; sin perfil horario al adscribir profesionales |
| UO, centros, unidades tramitadoras | b | Backoffice (§8) | `adm_sistema` | — |
| Profesionales, usuarios y perfiles horarios | b | Backoffice, «Usuarios y Profesionales»; el perfil horario lo crea la adscripción y lo verifica la supervisión | `adm_usuarios`, supervisión | Sin perfil horario el profesional no está en el cuadrante |
| Plantillas de informe, fichas y tipos de valoración, parámetros de informe | b | Backoffice | `adm_sistema` | El asistente de informes y las valoraciones no ofrecen nada; pie de informe sin datos |
| Usuarios de desarrollo y demo | c | Mundos, fichero local de credenciales | nunca | No hay cuentas de demo en producción |
| Estructura de UO, centros, red, horario y tipos de slot de ejemplo | c | `UoSeeder`, `CentroSeeder`, `AgendaSeeder` | nunca | Seeders históricos conservados para revisión y fixtures, fuera del flujo ordinario de datos generales. |
| Plantilla, parámetros, fichas y valoración de ejemplo | c | `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder` | nunca | Seeders históricos conservados para revisión y fixtures, fuera del flujo ordinario de datos generales. |
| Herramientas y agenda de prueba | c | `HerramientasPruebaAreaJuridicaSeeder`, `Demo\AgendaCentroPruebaSeeder` | nunca | — |
| Mundos demo | c | `demo:load` (carga incremental de `demo_ciam` o `prueba_atencion`), `demo:reset` (reemplazo desde un punto limpio certificado), `vida:instantanea:crear`, `vida:instantanea:restaurar` y `vida:instantanea:listar`, y la página Sistema › Mundos de prueba, demo y formación | nunca: se niegan con `APP_ENV=production`; el reemplazo y la restauración exigen además un destino desechable habilitado | — |

### 7.2 Paquete del municipio

La configuración municipal reside en `vida/database/municipios/<slug>/`; el manifiesto declara los módulos y adaptadores. La carga no la inicia ninguna migración ni el seeder general. Para una instalación de Madrid, después de crear el administrador inicial:

1. `sudo -u www-data php artisan vida:municipio:validar madrid`: comprobar errores y avisos; los errores impiden cargar.
2. `sudo -u www-data php artisan vida:municipio:cargar madrid --dry-run`: revisar creados, existentes, diferencias y omisiones, especialmente nuevas UO y centros.
3. `sudo -u www-data php artisan vida:municipio:cargar madrid`: crea lo que falta, no cambia ni borra lo existente, incluidas las configuraciones de servicios como CIAM (contenidos aún pendientes de validación por sus responsables).
4. `sudo -u www-data php artisan vida:municipio:estado`: comprobar paquete cargado y lo que falta.

En instalaciones existentes se siguen los mismos pasos, revisando detenidamente el informe en seco; no presupone que los datos anteriores coincidan con el paquete ni los reactiva. Los cambios de una versión del paquete sobre registros existentes se revisan manualmente a partir de las diferencias (DS-2026-12-14-15).

El paquete puede traer los ámbitos de sus CSS por barrios (`centros/ambitos.yaml`, módulo `ambitos`). El cargador solo crea: respeta el ámbito definido a mano y no asigna ni reasigna a nadie. Los de Madrid siguen un criterio provisional por barrios, no una fuente oficial de zonas de influencia; antes de producción hay que sustituirlos por los reales, por secciones censales.

**Fuentes y formato.** En Madrid, el material de procedencia de UO y centros se conserva en [docs/referencia/madrid/](referencia/madrid/README.md), no se carga desde ahí. La configuración operativa está en el [paquete de Madrid](../vida/database/municipios/madrid/). Su manifiesto declara la estructura parcial y el orden de módulos; los CSV de prestaciones usan coma con listas separadas por `|`, mientras que los territoriales usan punto y coma. No copiar a ciegas los documentos históricos ni reemplazar registros existentes mediante una nueva carga.

**Formato del territorio y adaptadores.** Los CSV separados por punto y coma (`territorio/distritos.csv`, `barrios.csv`, `secciones_censales.csv`) tienen los códigos tal como se guardan: distrito de dos cifras; barrio hasta 10 caracteres, número dentro del distrito hasta 5; sección INE de diez cifras con prefijo `codigo_ine` y número dentro del distrito de hasta 5. Todo barrio y sección pertenece a distrito; si el municipio no tiene distritos se utiliza `01`. Los adaptadores se declaran en `adaptadores` del manifiesto, con implementación fuera del núcleo en `vida/app/Municipios/<Municipio>/` y configuración en `vida/config/municipios/<nombre>.php`. El adaptador de padrón declara la clase mediante `conector_padron`; se activa por su identificador en `padron.conector` (Madrid: `epob_conecta`). Las credenciales no se ponen en el manifiesto.

El formato de almacenamiento de `callejero_portales` conserva la estructura del callejero madrileño (entre otros `cod_ndp`, `cod_via`, `clase_via`, `particula_via` y `tipo_numero`); cada importador traduce su fuente a esa estructura mediante `ImportadorCallejeroInterface::filas()`. El simulador del geocodificador solo se usa en tests; el del padrón solo fuera de producción si está seleccionado. Los datos inventados no representan geografía real.

## 8. Primer usuario y configuración inicial

1. Crear el administrador inicial con `sudo -u www-data php artisan vida:crear-admin` (pide correo y contraseña, o `--generar`); se exige cambio de contraseña.
2. Cargar el paquete si existe (§7.2); en otro caso crear UO raíz, tipos de centro y de plan manualmente. Entrar en `/admin` y revisar la estructura real, UO funcionales, centros, unidades tramitadoras, profesionales y usuarios. Para que un centro dé citas, seguir §8 bis.
3. Revisar a mano las vías de acceso y los tipos de centro de las prestaciones del municipio.

## 8 bis. Configuración mínima para que un centro funcione

En este orden. Lo comprueba el test TF-RBK-04 (`tests/Feature/Sistema/CentroMinimoFuncionalTest.php`).

| # | Paso | Quién | Dónde | Cómo se comprueba |
|---|---|---|---|---|
| 1 | Tipo de slot de las citas (p. ej. «Entrevista», 45 min, origen interno y externo) y, en el tipo de centro, sección «Citas»: tipos de slot permitidos, tipo de slot de las citas, duración de la cita y reserva de urgencias (B8). Si se quiere, tipo de slot del tiempo sobrante | `adm_sistema` | «Agenda — Configuración › Tipos de slot»; «Centros y Servicios › Tipos de centro › Citas» | El tipo de centro muestra el tipo de slot de las citas |
| 2 | UO del centro (tipo «Centro») colgada de su UO padre, y el centro con su tipo y esa UO | `adm_sistema` | «Organización › Unidades Organizativas»; «Centros y Servicios › Centros» | El centro aparece activo con su tipo |
| 3 | Tipos de cita del centro, cada uno enlazado a los tipos de slot en que se puede dar. El genérico «Cita» se enlaza solo al tipo de slot «Entrevista» (`DS-2026-12-03-12`); hay que enlazarlo porque, sin enlaces, admite cualquier tipo de slot | `adm_sistema` | «Agenda — Configuración › Tipos de cita» | Cada tipo de cita tiene al menos un tipo de slot |
| 4 | Horario del centro, propio o heredando el del tipo, vigente desde el primer día del mes del primer cuadrante | `adm_sistema` o quien configura el centro | «Agenda — Configuración › Horarios de centro» | La ficha del centro muestra el horario |
| 5 | Profesionales con usuario, rol y adscripción a la UO del centro. La adscripción les da el perfil horario del centro, que la supervisión verifica (o ajusta) | `adm_usuarios`; supervisión | «Usuarios y Profesionales»; Agenda › Cuadrante (operativa) | Cada profesional tiene perfil horario activo en el centro |
| 6 | Generar y publicar el cuadrante del mes. Los siguientes los publica solo `agenda:publicar-cuadrantes` el día 20 | supervisión | Agenda › Cuadrante (operativa) | La publicación no advierte de «ningún hueco» y la Agenda del centro muestra huecos; una solicitud de cita encuentra huecos |

`sistema:vigilar` avisa a `adm_sistema` de los centros activos a los que les falta el tipo de slot de citas en su tipo, un horario vigente o algún profesional con perfil horario, con la lista de centros y lo que falta a cada uno. No repite el aviso mientras la lista no cambie.

## 9. Callejero

Este procedimiento solo aplica si el paquete municipal declara un importador de callejero. En Madrid descarga el conjunto 200075 del portal de datos abiertos; otros municipios deben disponer de su adaptador.

1. Primera importación: `sudo -u www-data php artisan callejero:importar` (con `--fichero=` se usa un fichero local en el formato de su importador). Tarda varios minutos.
2. Comprobar que hay fila en `callejero_importaciones` con la versión y los números importados.
3. Activar el geocodificador: en el backoffice, Configuración del sistema, `geocoder.proveedor = callejero`. La migración `2026_11_25_100004` solo lo activa si el callejero ya estaba cargado al migrar.
4. Si ya hay direcciones: `sudo -u www-data php artisan vida:normalizar-direcciones --pendientes`.
5. Después, la importación es semanal (domingo, 04:30) y `sistema:vigilar` avisa si la última tiene más de 40 días.

## 10. Comprobaciones después de cada despliegue

```bash
cd /var/www/vida-project/vida
sudo -u www-data php artisan about | grep -E 'Environment|Debug|Cache|Queue|Session'   # production, OFF, redis
sudo -u www-data php artisan migrate:status | tail -3                                  # sin pendientes
systemctl is-active vida-queue php8.5-fpm clamav-daemon redis-server                   # active ×4
sudo -u www-data php artisan schedule:list                                             # incluye sistema:latido
sudo -u www-data php artisan sistema:vigilar                                           # «Todo en orden.» (2 min tras arrancar cron)
curl -fsS https://<dominio>/up                                                         # 200
```

Y a mano, con un usuario de prueba autorizado: entrar, buscar una persona, subir un PDF y una imagen a su ficha y abrirlos. Si cambia la versión del paquete municipal, revisar primero `vida:municipio:cargar <slug> --dry-run` y cargar solo previa autorización, teniendo presente que no actualiza registros existentes (§7.2).

## 11. Checklist de salida

**Servidor**
- [ ] Paquetes de §1 instalados, incluidas las dependencias de la custodia.
- [ ] nginx `client_max_body_size`, PHP `upload_max_filesize`/`post_max_size` y `DOCUMENTOS_MAX_SUBIDA_KB` coherentes (50M).
- [ ] clamd con `StreamMaxLength` mayor que la subida máxima, firmas descargadas y servicio activo.
- [ ] Reglas AppArmor de qpdf y gs (§4) cargadas.
- [ ] HTTPS con certificado válido.

**Configuración**
- [ ] `.env` con todas las variables de §2; `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] `APP_KEY`, `APP_PSEUDONYM_KEY`, `VIDA_INDICE_BUSQUEDA_CLAVE` y la clave de documentos generadas y con copia custodiada fuera del servidor.
- [ ] `/etc/vida/clave-documentos` de `www-data`, modo 0400; sin `DOCUMENTOS_CLAVE_MAESTRA` en el `.env`.
- [ ] `config:cache`, `route:cache` y `view:cache` hechos.

**Procesos**
- [ ] `/etc/cron.d/vida` instalado; sin entradas de cron ni workers antiguos duplicados de VIDA360.
- [ ] `vida-queue` habilitado y activo; un solo worker.
- [ ] El script de despliegue termina con `queue:restart`.
- [ ] `sistema:vigilar` da «Todo en orden.».

**Datos**
- [ ] Migraciones aplicadas y `DatosInicialesSeeder` ejecutado; ningún otro seeder ni mundo demo.
- [ ] Tipos de centro del municipio con su UO funcional real y prestaciones con sus tipos de centro (§§7.2 y 8).
- [ ] Cada centro que da citas, configurado según §8 bis: su Agenda muestra huecos.
- [ ] Primer `adm_sistema` creado y contraseña cambiada en el primer acceso.
- [ ] Adaptador geográfico del municipio configurado y probado; en Madrid, callejero importado y `geocoder.proveedor = callejero`.
- [ ] Estructura real configurada (UO, tipos de centro, centros, unidades tramitadoras).
- [ ] Vías de acceso y tipos de centro de las prestaciones del municipio revisados a mano.
- [ ] DNI de los profesionales que firman informes.

**Tareas manuales fuera del CLI** (encargo de los bloqueantes)
- [ ] Credenciales SMTP de la organización en `MAIL_*`, `COMUNICACIONES_CORREO_ACTIVO=true` y `php artisan comunicaciones:probar correo <dirección>` con el envío en `enviado`.
- [ ] Política de contraseñas confirmada con el Ayuntamiento (B2).
- [ ] DPD informada del índice de búsqueda (B15).
- [ ] Ronda 2 de pruebas en staging hecha por personas del Área, con la lista preparada al cerrar la fase 7.

**Comprobación final**
- [ ] Las comprobaciones de §10 en verde.
- [ ] Subida y apertura de un PDF y una imagen.
- [ ] Runbook revisado por el Delegado Digital.
