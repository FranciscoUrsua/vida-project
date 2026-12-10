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
| PostgreSQL | la de staging, con la extensión `pg_trgm` | Base de datos (las migraciones crean la extensión) |
| Redis | `redis-server` | Caché, sesiones, cola, latido del planificador y bloqueos |
| Servidor web | nginx con `client_max_body_size 50M` | Debe coincidir con `DOCUMENTOS_MAX_SUBIDA_KB` |
| Node.js y npm | los de staging | `npm ci && npm run build` en cada despliegue |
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
| `APP_ENV` | `production` | Bloquea los mundos demo (`demo:*`, página de Filament) y `auditoria:purgar-en-claro` |
| `APP_DEBUG` | `false` | **Nunca `true`**: mostraría trazas con datos |
| `APP_KEY` | `php artisan key:generate --show`, una vez | Cifra los datos personales (casts `encrypted`). **Si se pierde, los datos son ilegibles.** Guardar copia fuera del servidor. Para rotarla, `APP_PREVIOUS_KEYS` |
| `APP_URL` | URL pública con `https://` | Enlaces y documentos compartidos |
| `APP_PSEUDONYM_KEY` | aleatoria, 64 caracteres | Alias estables de la anonimización y la API |
| `VIDA_INDICE_BUSQUEDA_CLAVE` | aleatoria, 64 caracteres | Índice ciego de búsqueda (B15). Sin ella, crear o editar personas falla. Si cambia, hay que lanzar `busqueda:reindexar` |
| `DOCUMENTOS_CLAVE_MAESTRA_FICHERO` | `/etc/vida/clave-documentos` | Clave maestra de los documentos en un fichero (B20, §3). **No** usar `DOCUMENTOS_CLAVE_MAESTRA` en producción |
| `DOCUMENTOS_CLAVES_ANTERIORES_FICHEROS` | vacía | Solo durante una rotación (`documentos:rotar-clave`) |
| `DOCUMENTOS_ANTIVIRUS` | `clamav` | `fake` solo se admite en tests |
| `DOCUMENTOS_CLAMD_SOCKET` | `/var/run/clamav/clamd.ctl` | El de la instalación de clamd |
| `DOCUMENTOS_MAX_SUBIDA_KB` | `51200` | Igual o menor que nginx y PHP |
| `DB_*` | BD propia de producción | **Nunca** la de staging o desarrollo (B22 solo rige en desarrollo) |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION` | `redis` | La cola y el latido dependen de Redis |
| `QUEUE_FAILED_DRIVER` | `database-uuids` (por defecto) | `sistema:vigilar` lee los fallidos de `failed_jobs` |
| `MAIL_*` | SMTP de IAM | Credenciales SMTP de IAM (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`). Ejemplo comentado en `.env.example` |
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

Con los ficheros de `deploy/` (detalle en `deploy/README.md`):

```bash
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

**No se ejecuta `php artisan db:seed` sin `--class`.** `DatabaseSeeder` mezcla catálogos con datos de
ejemplo y crea usuarios de desarrollo con contraseñas conocidas.

Desde el 9 dic 2026 (cierre de la 1.0, fase 3) los seeders de desarrollo o de prueba se niegan con `APP_ENV=production` antes de crear nada, con un mensaje que remite a `DatosInicialesSeeder` (trait `Database\Seeders\Concerns\SoloFueraDeProduccion`): `DatabaseSeeder`, `UsuariosSeeder`, `UoSeeder`, `CentroSeeder`, `AgendaSeeder`, `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder`, `HerramientasPruebaAreaJuridicaSeeder` y `Demo\AgendaCentroPruebaSeeder`. Un seeder nuevo de tipo (c) usa el trait.

**Se ejecuta un solo seeder**, `DatosInicialesSeeder`, que carga los datos institucionales (tipo a) y nada más:

```bash
sudo -u www-data php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder' --force
```

Cada seeder que llama solo crea lo que falta: no sobrescribe lo cambiado en el backoffice ni reactiva lo desactivado. Se puede volver a lanzar después de una actualización para añadir lo nuevo. Las dos cargas desde fuentes oficiales (catálogos oficiales; barrios y secciones censales) sí actualizan desde la fuente.

### 7.1 Datos iniciales

Criterio (RB1): **(a)** datos institucionales comunes a cualquier organización → `DatosInicialesSeeder`; **(b)** configuración de cada organización → backoffice (§8 y §8 bis); **(c)** datos de prueba o demo → nunca en producción.

| Elemento | Tipo | De dónde sale | Quién | Qué falla si falta |
|---|---|---|---|---|
| Permisos, roles y nivel de supervisión de cada rol | a | `PermisosSeeder`, `RolesSeeder`, `ConfiguracionRolesSeeder` | seeder | Nadie puede hacer nada; sin roles no se puede crear el primer `adm_sistema` |
| Configuración global (nombre de la organización, municipio…) | a | `OrganizacionSeeder` → `ConfiguracionSeeder` | seeder; revisar en «Configuración del sistema» | Nombre de la organización vacío en la UO raíz y en la interfaz |
| Colectivos protegidos y SAMUR Social | a | `OrganizacionSeeder` | seeder | No se puede marcar a una persona como protegida, **sin aviso** |
| Distritos, barrios y secciones censales de Madrid | a | `OrganizacionSeeder` (y las migraciones) | seeder | La asignación de centro por domicilio no encuentra centro |
| Tipos de unidad organizativa | a | `TiposUnidadOrganizativaSeeder` | seeder | El formulario de UO no ofrece tipos: no se puede crear la estructura |
| UO raíz, con `nombre_organizacion` | a | `UnidadOrganizativaRaizSeeder` (solo si no hay ninguna UO) | seeder; `adm_sistema` la renombra si hace falta | Sin UO no se crean los tipos de centro |
| Tipos de relación entre personas | a | `TipoRelacionSeeder` | seeder | No se pueden registrar relaciones |
| Cargos, roles sugeridos por cargo, titulaciones, tipos de relación laboral | a | `CargosSeeder`, `RolesSugeridosCargoSeeder`, `TitulacionesSeeder`, `TiposRelacionProfesionalSeeder` | seeder | El alta de profesionales no ofrece opciones |
| Catálogos del sistema (incluido `centro.tipo`) | a | `CatalogosSistemaSeeder` | seeder | Formularios de prestaciones sin opciones; sin `centro.tipo` no hay tipos de centro |
| Países, estudios, situación laboral e idiomas | a | `CatalogosOficialesSeeder` (y una migración) | seeder | Ficha sociodemográfica sin opciones |
| Catálogos de intervención comunitaria | a | `CatalogosComunitariaSeeder` (y una migración) | seeder | Directorio y actividades comunitarias sin opciones |
| Tipos de espacio, tipos de actividad y segmentos de población | a | `CatalogosCentroSeeder` | seeder | Centros, espacios y actividades sin opciones |
| Los 13 tipos de centro base | a | `TiposCentroSeeder`, con la UO raíz como UO funcional si no existe la prevista | seeder; `adm_sistema` ajusta UO funcional, horario y «Citas» en cada tipo (§8 bis) | No se pueden crear centros, y las prestaciones quedan **sin tipos de centro, sin aviso** |
| Tipos de plan (ASP general y especializados) | a | `TipoPlanSeeder` | seeder | «+ Abrir plan» no aparece, **sin aviso** |
| Tipos documentales | a | `TiposDocumentalesSeeder` (el del PISO, una migración) | seeder | No se pueden subir documentos |
| Las 113 prestaciones de la Guía 2026 y sus 22 categorías | a | `PrestacionesSeeder`, después de los tipos de centro | seeder; revisar vías de acceso y tipos de centro (§8) | Catálogo de prestaciones vacío |
| Escalas (Barthel, Pfeiffer, Lawton-Brody) y áreas del encargo | a | `EscalaSeeder`, `AreasEncargoSeeder` | seeder | Sin escalas; encargos profesionales sin áreas |
| Ficha sociodemográfica | a | `FichaSociodemograficaSeeder` | seeder | La tarjeta de la ficha de la persona no tiene ficha |
| Perfiles de anonimización | a | `PerfilesAnonimizacionSeeder` | seeder | No hay exportaciones anonimizadas |
| Tipos de slot y su uso en cada tipo de centro (sección «Citas», B8) | b | Backoffice, «Agenda — Configuración › Tipos de slot» y «Centros y Servicios › Tipos de centro» | `adm_sistema` | El cuadrante se publica **sin huecos**: la publicación manual lo advierte y la automática salta el centro y avisa a la supervisión |
| Tipos de cita y su enlace con los tipos de slot | b | Backoffice, «Agenda — Configuración › Tipos de cita». El genérico «Cita» lo crea una migración y se enlaza solo al tipo de slot «Entrevista» (`DS-2026-12-03-12`); hay que enlazarlo porque, sin enlaces, admite cualquier tipo de slot | `adm_sistema` | Un tipo de cita sin tipos de slot enlazados no encuentra huecos ni se puede dar. Excepción: el genérico «Cita» sin enlaces se da en cualquier tipo de slot (también Descanso o Trabajo propio) desde la búsqueda de huecos, aunque la Agenda del centro no lo ofrece en ningún hueco; por eso se enlaza a «Entrevista» |
| Horario de cada centro | b | Backoffice, «Agenda — Configuración › Horarios de centro» (propio, o heredando el del tipo) | `adm_sistema` o quien configura el centro | Sin huecos de agenda; sin perfil horario al adscribir profesionales |
| UO, centros, unidades tramitadoras | b | Backoffice (§8) | `adm_sistema` | — |
| Profesionales, usuarios y perfiles horarios | b | Backoffice, «Usuarios y Profesionales»; el perfil horario lo crea la adscripción y lo verifica la supervisión | `adm_usuarios`, supervisión | Sin perfil horario el profesional no está en el cuadrante |
| Plantillas de informe, fichas y tipos de valoración, parámetros de informe | b | Backoffice | `adm_sistema` | El asistente de informes y las valoraciones no ofrecen nada; pie de informe sin datos |
| Usuarios de desarrollo | c | `UsuariosSeeder` | nunca | Contraseñas conocidas |
| Estructura de UO, centros, red, horario y tipos de slot de ejemplo | c | `UoSeeder`, `CentroSeeder`, `AgendaSeeder` | nunca | — |
| Plantilla, parámetros, fichas y valoración de ejemplo | c | `DocumentosSeeder`, `ParametroInformeSeeder`, `IntervencionSeeder` | nunca | — |
| Herramientas y agenda de prueba | c | `HerramientasPruebaAreaJuridicaSeeder`, `Demo\AgendaCentroPruebaSeeder` | nunca | — |
| Mundos demo | c | `demo:load`, `demo:reset`, página de Filament | nunca: se niegan con `APP_ENV=production` | — |

## 8. Primer usuario y configuración inicial

1. Crear el primer usuario `adm_sistema` con `php artisan tinker` como `www-data` (el modelo cifra la contraseña con el cast `hashed`), con `debe_cambiar_contrasena = true`.
2. Entrar en `/admin` y configurar la estructura real: renombrar la UO raíz si hace falta y crear debajo el resto de UO; en cada tipo de centro, su UO funcional (los tipos nacen colgados de la UO raíz); centros (tipo, ámbito y modo; todos los del mismo tipo con igual modo, ventana y segmentos), unidades tramitadoras, profesionales y usuarios (con DNI para firmar informes, B18). Para que un centro dé citas, seguir §8 bis.
3. Revisar a mano las vías de acceso y los tipos de centro de las 113 prestaciones.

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

1. Primera importación: `sudo -u www-data php artisan callejero:importar` (descarga el conjunto 200075 del portal de datos abiertos; con `--fichero=` se usa un CSV local). Tarda varios minutos.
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

Y a mano, con un usuario de prueba: entrar, buscar una persona, subir un PDF y una imagen a su
ficha y abrirlos.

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
- [ ] `/etc/cron.d/vida` instalado; sin crontab personal ni PM2.
- [ ] `vida-queue` habilitado y activo; un solo worker.
- [ ] El script de despliegue termina con `queue:restart`.
- [ ] `sistema:vigilar` da «Todo en orden.».

**Datos**
- [ ] Migraciones aplicadas y `DatosInicialesSeeder` ejecutado; ningún otro seeder ni mundo demo.
- [ ] Los 13 tipos de centro con su UO funcional real y las prestaciones con sus tipos de centro.
- [ ] Cada centro que da citas, configurado según §8 bis: su Agenda muestra huecos.
- [ ] Primer `adm_sistema` creado y contraseña cambiada en el primer acceso.
- [ ] Callejero importado y `geocoder.proveedor = callejero`.
- [ ] Estructura real configurada (UO, tipos de centro, centros, unidades tramitadoras).
- [ ] Vías de acceso y tipos de centro de las 113 prestaciones revisados a mano.
- [ ] DNI de los profesionales que firman informes.

**Tareas manuales fuera del CLI** (encargo de los bloqueantes)
- [ ] Credenciales SMTP de IAM en `MAIL_*`, `COMUNICACIONES_CORREO_ACTIVO=true` y `php artisan comunicaciones:probar correo <dirección>` con el envío en `enviado`.
- [ ] Política de contraseñas confirmada con el Ayuntamiento (B2).
- [ ] DPD informada del índice de búsqueda (B15).
- [ ] Ronda 2 de pruebas en staging hecha por personas del Área, con la lista preparada al cerrar la fase 7.

**Comprobación final**
- [ ] Las comprobaciones de §10 en verde.
- [ ] Subida y apertura de un PDF y una imagen.
- [ ] Runbook revisado por el Delegado Digital.
