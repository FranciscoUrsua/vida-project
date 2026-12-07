# Puesta en producción de VIDA 360 (runbook)

> **Borrador** de `docs/puesta-en-produccion.md` (bloqueantes de la 1.0, fase 7, propuesta `PD-2026-12-07-01`).
> Claude CLI no escribe en `docs/`: el desarrollador lo revisa, lo mueve allí y borra esta copia.
> Lo revisa el Delegado Digital (criterio de finalización 4 del encargo).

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
| `MAIL_*` | sin configurar | El correo está aplazado (B1, `DS-2026-12-03-10`). Cuando se active, las credenciales SMTP de IAM y la prueba van en este apartado |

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
- `sistema:vigilar` cada hora, **fuera del planificador**: comprueba el latido, los trabajos fallidos, la antigüedad del callejero (más de 40 días), clamd, qpdf/gs en la zona temporal y el disco (menos del 10 % libre). Avisa a cada `adm_sistema` en VIDA, una vez por fallo mientras siga igual, y deja el fallo en el log. Sin correo hasta que se active (B1).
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

**Se ejecutan**, en este orden y uno a uno con `sudo -u www-data php artisan db:seed --class=… --force`:

| Seeder | Qué carga |
|---|---|
| `PermisosSeeder` | Permisos (contratos del sistema) |
| `RolesSeeder` | Roles y sus permisos (aditivo) |
| `ConfiguracionRolesSeeder` | Nivel de supervisión de cada rol |
| `OrganizacionSeeder` | Configuración inicial del sistema, colectivos protegidos, SAMUR Social, los 21 distritos, barrios y secciones censales de Madrid. Revisar después la configuración en el backoffice |
| `TipoRelacionSeeder` | Tipos de relación entre personas |
| `CargosSeeder`, `RolesSugeridosCargoSeeder`, `TitulacionesSeeder`, `TiposRelacionProfesionalSeeder` | Catálogos de profesionales |
| `CatalogosSistemaSeeder` | Catálogos del sistema (`catalogos_sistema`) |
| `CatalogosOficialesSeeder` | Países, estudios, situación laboral e idiomas (fuentes oficiales) |
| `TiposDocumentalesSeeder` | Tipos documentales de la custodia |
| `PrestacionesSeeder` | Las 113 prestaciones de la Guía 2026 y sus 22 categorías; solo crea lo que falta (B23) |
| `IntervencionSeeder`, `EscalaSeeder`, `AreasEncargoSeeder`, `FichaSociodemograficaSeeder` | Tipos de ficha, valoración, escalas libres, áreas del encargo y ficha sociodemográfica |
| `PerfilesAnonimizacionSeeder` | Perfiles de anonimización del sistema |

**No se ejecutan nunca en producción:**

- `UsuariosSeeder`: usuarios de desarrollo con contraseñas conocidas. El primer `adm_sistema` se crea a mano (§8).
- `UoSeeder` y `AgendaSeeder`: estructura de UO y horario **de ejemplo**. La estructura real (UO, centros con su tipo, ámbito y modo) se configura en el backoffice.
- `CentroSeeder`: mezcla catálogos base (tipos de espacio, tipos de actividad, segmentos de población) con tres centros y una red **de ejemplo**. **Pendiente** (BACKLOG): separar los catálogos en un seeder propio; hasta entonces, esos tres catálogos se cargan desde el backoffice.
- `DocumentosSeeder`: llama a `TiposDocumentalesSeeder` (que sí se ejecuta, arriba), a `ParametroInformeSeeder` (parámetros de informe **de ejemplo**: se configuran en el backoffice) y crea una plantilla de informe de ejemplo.
- `HerramientasPruebaAreaJuridicaSeeder`: ficha, escala `prueba_riesgo_vivienda` y plantilla de prueba del área jurídica.
- Mundos demo: `demo:load`, `demo:reset` y la página de Filament se niegan con `APP_ENV=production`.

Algunas migraciones cargan datos por sí solas (distritos, barrios, tipos de cita, áreas del encargo, catálogos oficiales): no hace falta nada más para ellos.

## 8. Primer usuario y configuración inicial

1. Crear el primer usuario `adm_sistema` con `php artisan tinker` como `www-data` (el modelo cifra la contraseña con el cast `hashed`), con `debe_cambiar_contrasena = true`.
2. Entrar en `/admin` y configurar la estructura real: UO, tipos de centro, centros (tipo, ámbito y modo; todos los del mismo tipo con igual modo, ventana y segmentos), unidades tramitadoras, profesionales y usuarios (con DNI para firmar informes, B18).
3. Revisar a mano las vías de acceso y los tipos de centro de las 113 prestaciones.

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
- [ ] Migraciones aplicadas; solo los seeders de §7, ninguno de los prohibidos.
- [ ] Primer `adm_sistema` creado y contraseña cambiada en el primer acceso.
- [ ] Callejero importado y `geocoder.proveedor = callejero`.
- [ ] Estructura real configurada (UO, tipos de centro, centros, unidades tramitadoras).
- [ ] Vías de acceso y tipos de centro de las 113 prestaciones revisados a mano.
- [ ] DNI de los profesionales que firman informes.

**Tareas manuales fuera del CLI** (encargo de los bloqueantes)
- [ ] Credenciales SMTP de IAM y prueba del correo (cuando se active B1).
- [ ] Política de contraseñas confirmada con el Ayuntamiento (B2).
- [ ] DPD informada del índice de búsqueda (B15).
- [ ] Ronda 2 de pruebas en staging hecha por personas del Área, con la lista preparada al cerrar la fase 7.

**Comprobación final**
- [ ] Las comprobaciones de §10 en verde.
- [ ] Subida y apertura de un PDF y una imagen.
- [ ] Runbook revisado por el Delegado Digital.
