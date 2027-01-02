# VIDA 360 — Visión Integral de la Persona en Atención Social

[![Laravel](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com) [![PHP](https://img.shields.io/badge/PHP-8.5-blue.svg)](https://www.php.net) [![PostgreSQL](https://img.shields.io/badge/PostgreSQL-18-blue.svg)](https://www.postgresql.org) [![Livewire](https://img.shields.io/badge/Livewire-4.x-blueviolet.svg)](https://livewire.laravel.com) [![Filament](https://img.shields.io/badge/Filament-5.x-orange.svg)](https://filamentphp.com) [![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple.svg)](https://getbootstrap.com) [![License: Apache-2.0](https://img.shields.io/badge/License-Apache%202.0-blue.svg)](LICENSE.md)

## Introducción

**VIDA 360** es una plataforma de gestión de servicios sociales diseñada para Ayuntamientos y Comunidades Autónomas. Centraliza la historia social de los ciudadanos, los planes de intervención, las prestaciones y recursos disponibles, y la coordinación entre profesionales del trabajo social.

### ¿Qué resuelve VIDA 360?

- **Historia social única**: cada persona tiene un registro único; cuando procede, su Historia Social reúne la intervención, las valoraciones, las prestaciones y los documentos según los permisos aplicables.
- **Coordinación por equipos**: los profesionales trabajan desde su centro de servicios sociales con acceso a la información y las acciones que les corresponden según sus permisos, el ámbito organizativo y las reglas de protección de las personas.
- **Gestión de prestaciones**: catálogo de prestaciones y recursos con seguimiento del estado de cada solicitud y reconocimiento.
- **Backoffice de configuración**: administración de catálogos, roles, centros, perfiles horarios y cuadrantes a través de un panel Filament.
- **Público objetivo**: servicios sociales municipales y autonómicos que buscan una solución open-source adaptable a la Ley de Servicios Sociales.

### Estado del proyecto

VIDA360 está en desarrollo. Consulta [SESSION.md](SESSION.md) para el punto de continuidad, [BACKLOG.md](BACKLOG.md) para el trabajo pendiente y el [mapa documental](docs/documentacion-proyecto.md) para las especificaciones. No se mantiene aquí un inventario de módulos ni una tabla de estados que pueda divergir de esas fuentes.

---

## Stack tecnológico

| Componente | Tecnología |
|---|---|
| Framework | Laravel 12 |
| PHP | 8.5 (versión utilizada en CI y en el servidor) |
| Base de datos | PostgreSQL 18 (versión utilizada en CI) |
| Frontend operativo | Blade + Livewire 4 + Alpine.js |
| Backoffice | Filament 5.x (tema propio) |
| Estilos | Bootstrap 5.3 en las superficies operativa y pública; tema Filament independiente |
| Módulos | nwidart/laravel-modules v12 |
| Roles y permisos | spatie/laravel-permission |
| Adjuntos | spatie/laravel-medialibrary |
| Jerarquía organizativa | staudenmeir/laravel-adjacency-list |
| PDFs | barryvdh/laravel-dompdf |
| Análisis estático | PHPStan nivel 6 + Rector + Pint |

---

## Requisitos del sistema

- **PHP** 8.5, como en CI y el runbook. La restricción raíz de Composer no garantiza que las dependencias bloqueadas funcionen en 8.2/8.3. Extensiones: PDO PostgreSQL (`pdo_pgsql`), mbstring, XML, curl, zip, intl, GD, EXIF, bcmath e Imagick; también las extensiones habituales requeridas por Composer/Laravel. Comprobar los requisitos de Composer con `composer check-platform-reqs` tras instalar.
- **Composer** 2.x.
- **Node.js** 22.13 o posterior de la rama 22, con npm (compatible con Vite y ESLint del lock; CI usa Node 22).
- **PostgreSQL** 18, con `pg_trgm`. Otras versiones no se dan por verificadas: usar la de CI como referencia.
- **Servidor web** Apache/Nginx con raíz pública en `vida/public/`, o el servidor de desarrollo de Laravel.
- **Custodia de documentos:** qpdf, Ghostscript, poppler-utils, LibreOffice Writer sin interfaz gráfica, Imagick y ClamAV (clamd accesible por socket). Para una instalación funcional completa, seguir los requisitos, límites y permisos de [puesta en producción](docs/puesta-en-produccion.md) §§1, 3–5. El antivirus simulado solo está permitido en tests.
- **Git** para clonar el repositorio. Redis es el servicio de caché, sesiones y cola previsto para producción; esta instalación de desarrollo utiliza los drivers de base de datos.

---

## Instalación de desarrollo aislada

> **Importante:** en el entorno de trabajo de VIDA360, local y staging comparten base de datos. No ejecutar desde local migraciones, seeders ni operaciones de demo sobre esa base. Este procedimiento presupone una base de desarrollo independiente y desechable, para una instalación nueva. Para producción, seguir [el runbook](docs/puesta-en-produccion.md); no seguir este ejemplo en un servidor desplegado.
>
> El código fuente de Laravel está en el subdirectorio `vida/`. Los documentos de proyecto (`docs/`, `CHANGELOG-*.md`, etc.) están en la raíz del repositorio.

### 1. Clonar el repositorio

```bash
git clone https://github.com/FranciscoUrsua/vida-project.git
cd vida-project/vida
```

### 2. Instalar dependencias PHP

```bash
composer install
```

### 3. Preparar la base de datos y el entorno

Antes de inicializar los datos, crear una base PostgreSQL **vacía y exclusiva de desarrollo** (por ejemplo `vida_desarrollo`) y un usuario propio con permisos sobre ella para crear tablas, índices y ejecutar migraciones. Las migraciones crean la extensión `pg_trgm`; si el usuario de la aplicación no tiene autorización para hacerlo, pedir al administrador de PostgreSQL que la instale previamente en esa base. No utilizar un superusuario ni reutilizar credenciales de staging o producción.

En una copia nueva que aún no tiene `.env`:

```bash
cp .env.example .env
php artisan key:generate
```

Editar `.env` (los valores de muestra de `.env.example` no constituyen una configuración de VIDA360 válida). Ejemplo de desarrollo local:

```dotenv
APP_NAME=VIDA360
APP_ENV=local
APP_ENV_LABEL=Desarrollo
APP_DEBUG=true
APP_URL=http://127.0.0.1:8000
APP_LOCALE=es
APP_FALLBACK_LOCALE=es
APP_DEMO=false

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=vida_desarrollo
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contraseña

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

MAIL_MAILER=log
COMUNICACIONES_CORREO_ACTIVO=false
COMUNICACIONES_SMS_ACTIVO=false
COMUNICACIONES_WHATSAPP_ACTIVO=false

DOCUMENTOS_RUTA=/ruta/privada/vida-desarrollo/documentos
DOCUMENTOS_DISCO=documentos
DOCUMENTOS_ANTIVIRUS=clamav
DOCUMENTOS_CLAMD_SOCKET=/var/run/clamav/clamd.ctl
```

Sustituir las rutas y credenciales de ejemplo por las de esta instalación. El directorio de custodia debe existir, estar fuera del proyecto y de las rutas servidas por la web, pertenecer al usuario que ejecuta PHP y tener permisos 0700 (ficheros 0600). Ajustar el socket a la instalación de clamd. No abrir el directorio a otros usuarios ni publicarlo mediante enlaces simbólicos. Mantener el correo y los canales de comunicación sin envíos reales en desarrollo.

En una instalación **nueva**, generar y guardar en `.env` las tres claves propias, distintas entre sí y de `APP_KEY`:

| Variable | Generación |
|---|---|
| `APP_PSEUDONYM_KEY` | `php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'` |
| `VIDA_INDICE_BUSQUEDA_CLAVE` | `php -r 'echo "base64:".base64_encode(random_bytes(32)), PHP_EOL;'` |
| `DOCUMENTOS_CLAVE_MAESTRA` | Repetir el último comando para generar **otra** clave |

En producción la clave maestra de documentos se usa desde un fichero, no desde `DOCUMENTOS_CLAVE_MAESTRA` (ver [runbook](docs/puesta-en-produccion.md) §§2–3). Custodiar las claves necesarias para recuperar las copias de seguridad, por separado de los datos y con acceso restringido. No versionar `.env`, no copiar claves o credenciales de otros entornos ni regenerarlas en una instalación existente. Si la configuración está cacheada en desarrollo, limpiar la caché con `php artisan config:clear` antes de continuar.

**No usar `composer setup`:** el script heredado ejecuta generación de clave y migraciones de forma automática, sin estas comprobaciones. Tampoco ejecutar `migrate:fresh` ni los seeders de ejemplo por defecto.

### 4. Inicializar una base de desarrollo aislada

Verificar primero que `.env` y cualquier variable de entorno externa apuntan a la base **aislada** y que no existe configuración cacheada de otro despliegue. Los catálogos generales, el administrador inicial y la configuración municipal son pasos separados. Con la capa base basta para acceder al backoffice; todavía no hay un centro configurado ni datos de personas de ejemplo:

```bash
php artisan migrate
php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder'
php artisan vida:crear-admin
php artisan storage:link
```

El enlace de almacenamiento sirve únicamente a los ficheros del disco público; no enlazar la custodia privada.

Si se va a utilizar Madrid, validar su paquete, simular la carga y revisarla antes de cargar:

```bash
php artisan vida:municipio:validar madrid
php artisan vida:municipio:cargar madrid --dry-run
php artisan vida:municipio:cargar madrid
php artisan vida:municipio:estado
```

Para otro municipio, consultar su manifiesto o configurar la organización desde el backoffice. La carga crea lo que falta y no modifica los registros existentes; revisar las diferencias mostradas en la simulación antes de cargar. Cargar un paquete no equivale por sí solo a tener un centro listo para trabajar: comprobar los horarios, los tipos de cita y de hueco, los profesionales con roles y adscripciones y los cuadrantes publicados siguiendo [puesta en producción §8 bis](docs/puesta-en-produccion.md#8-bis-configuración-mínima-para-que-un-centro-funcione). El administrador inicial debe cambiar su contraseña al entrar. `DatabaseSeeder` delega en `DatosInicialesSeeder` y conserva la restricción de uso fuera de producción. No carga paquetes municipales ni datos de ejemplo. En producción, utilizar explícitamente `DatosInicialesSeeder`. Ver [seeders](docs/seeders.md).

### 5. Compilar assets (Bootstrap + Vite)

```bash
npm ci
npm run build
```

Para desarrollo con recarga automática:

```bash
npm run dev
```

### 6. Datos de demo (opcional)

Solo en un entorno de desarrollo aislado y no productivo. Los mundos están en `database/seeders/worlds/` y declaran el paquete municipal necesario. «Prueba CIAM» (`demo_ciam`) es un mundo **aditivo**: requiere el paquete de Madrid y se carga con:

```bash
php artisan demo:load --world=demo_ciam --dry-run
php artisan demo:load --world=demo_ciam
```

La primera orden simula la carga; revisar el resultado antes de ejecutar la segunda. `demo_ciam` requiere el paquete Madrid completo. Desde el backoffice, el administrador prepara la agenda del CIAM Puente de Vallecas y el CSS Entrevías (horarios vigentes, rejilla de citas y tipo de cita ordinaria compatible), y habilita las encuestas del tipo CIAM. El mundo integra las escenas del [guion de la demo](docs/guion-demo-ciam-2026-12-21.md), incluidos los consentimientos y documentos, los cuadrantes y citas ficticias y los casos de intervención comunitaria. Los hechos históricos del guion mantienen sus fechas explícitas de 2026; las sesiones futuras y la agenda se preparan según la fecha de referencia del mundo, que se conserva al completar. Las credenciales de los mundos se leen de un fichero local ignorado por Git; no se versionan.

También está disponible `prueba_atencion`, un mundo pequeño de atención informativa en un centro del paquete Madrid. Se carga con `demo:load --world=prueba_atencion` y admite simulación y recarga incremental. Las definiciones históricas y sus generadores obsoletos se retiraron.

Para crear un punto de restauración de trabajo: `php artisan vida:instantanea:crear nombre`. Para crear un punto limpio que permita reemplazar todos los datos del destino, el administrador debe habilitar y certificar primero un entorno desechable aislado, revisar la identidad mostrada por `php artisan vida:mundos:destino`, configurar `VIDA_MUNDOS_DESTRUCTIVOS=true`, `VIDA_MUNDOS_DESTINO` con la huella de ese destino y `VIDA_MUNDOS_CONTROL` en una ruta persistente fuera de las carpetas restauradas. Nunca se habilita así producción ni la base compartida con staging. En el destino habilitado, crear el punto con `php artisan vida:instantanea:crear nombre --limpia --certificar`.

El reemplazo CLI exige declarar el punto y el mundo y confirmar el nombre del punto: `php artisan demo:reset --punto-limpio=nombre --world=demo_ciam`. Desde Sistema › Mundos de prueba, demo y formación, el administrador puede simular/cargar, crear puntos y solicitar restauraciones o reemplazos. Las solicitudes se procesan con el planificador de VIDA y revalidan el permiso del solicitante al ejecutarse. Restaurar o reemplazar detiene nuevas escrituras ordinarias y espera a las solicitudes y trabajos activos; se rechaza si no puede garantizarse la exclusión. Son operaciones globales: la restauración vuelve toda la base y los ficheros respaldados al punto, y el reemplazo carga el mundo seleccionado después. El registro y el resultado quedan fuera de las carpetas restauradas. El destino debe ser desechable y no tener escritores externos a VIDA.

El registro de control no se purga solo. `php artisan vida:mundos:purgar-control` muestra cuántas solicitudes terminadas hace más de 30 días y cuántos resultados terminados hace más de 90 se retirarían; con `--aplicar` los borra. Conserva lo pendiente, en curso o interrumpido, las restauraciones sin verificar, los registros ilegibles y los resultados sin fecha de fin, y no toca las instantáneas ni los puntos de recuperación. Se niega en producción y mientras haya una operación en curso o pendiente de verificar.

### 7. Iniciar el servidor de desarrollo

Ejecutar en terminales separadas, siempre desde `vida/` y después de comprobar el entorno aislado:

```bash
php artisan serve
```

```bash
php artisan queue:work
```

```bash
php artisan schedule:work
```

La cola procesa trabajos asíncronos; el planificador ejecuta tareas periódicas como el cierre de citas, publicación de cuadrantes, mantenimiento de consentimientos y purga de resultados analíticos cifrados vencidos. Algunas tareas pueden modificar datos o consultar servicios: no iniciarlos contra la base compartida ni con integraciones reales activadas. Para producción, utilizar cron y systemd según [deploy/README.md](deploy/README.md) y el runbook, no estos procesos de terminal.

Accede a:
- **Aplicación**: `http://127.0.0.1:8000/login`
- **Backoffice Filament**: `http://127.0.0.1:8000/admin`

---

## Estructura del repositorio

- [vida/](vida/): aplicación Laravel; [Modules/](vida/Modules/), [app/](vida/app/), [resources/](vida/resources/), [tests/](vida/tests/).
- [vida/database/municipios/](vida/database/municipios/): paquetes municipales explícitos; no forman parte del núcleo.
- [docs/](docs/): especificaciones, sistema de diseño e instrucciones históricas.
- [deploy/](deploy/): archivos operativos de despliegue. Consultar el runbook para instalación real.

---

## Tests

El proyecto usa exclusivamente PostgreSQL para los tests (`vida_testing`), nunca SQLite. Crear una base de pruebas desechable y un usuario que solo tenga permisos sobre ella, distintos de los de desarrollo/staging. En `vida/`, copiar `.env.example` a `.env.testing` si no existe; configurar `APP_ENV=testing`, una `APP_KEY` propia (`php artisan key:generate --env=testing --show`, copiar el resultado solo en `.env.testing`), `APP_LOCALE=es`, `DB_CONNECTION=pgsql` y credenciales exclusivas de pruebas según [la plantilla](vida/.env.testing.example). `phpunit.xml` configura otros valores de prueba (BD, custodia, claves de test, antivirus simulado, canales y cola). Verificar que no hay variables externas ni configuración cacheada que apunten a otra base.

Ejemplos de ejecución individual desde `vida/`:

```bash
composer test-acotado -- tests/Feature/Municipios/InstalacionGeneralTest.php
composer test-acotado -- tests/Feature/Sistema/CentroMinimoFuncionalTest.php --filter=nombre
```

`composer test-acotado` rechaza directorios, más de 15 ficheros, otra base de datos y una segunda ejecución a la vez.

Respetar [AGENTS.md](AGENTS.md): máximo 15 ficheros pertinentes por ejecución local, nunca directorios, módulos completos, suites simultáneas ni la suite completa en local (tampoco `composer test`). La suite completa se ejecuta en GitHub Actions.

---

## Hooks de git

Se instalan una vez por copia del repositorio, desde la raíz:

```bash
git config core.hooksPath .githooks
```

- `pre-commit`: la revisión de seguridad completa (`vida/security-check.sh --hook`). Bloquea por problemas del código propio; las vulnerabilidades de dependencias de terceros solo avisan, y quien falla por ellas es el workflow «Security». Sustituye a la copia manual en `.git/hooks`, que git deja de leer al cambiar `core.hooksPath`; si hay otros hooks propios ahí, hay que llevarlos a `.githooks/`.
- `commit-msg`: rechaza los commits que cambian `AGENTS.md`, `CLAUDE.md` o `docs/` sin citar en el mensaje la `PD-AAAA-MM-DD-NN` o `DS-AAAA-MM-DD-NN` que lo autoriza. El flujo «Calidad de código» comprueba lo mismo en cada push.

---

## Troubleshooting

- **Error de conexión a BD**: verifica credenciales en `.env` y que PostgreSQL esté activo.
- **Permisos:** el usuario de PHP debe poder escribir en `storage/` y `bootstrap/cache/`. Revisar propietario y permisos de los directorios concretos; nunca aplicar permisos recursivos generales a la custodia. Mantener los documentos privados (0700/0600).
- **Assets no cargados**: ejecuta `npm run build` desde `vida/`.
- **Trabajos o tareas que no avanzan:** comprobar el worker, el planificador y el backend de cola/caché configurado.
- **Documentos que no se procesan:** comprobar ClamAV, su socket, las herramientas PDF y los permisos de custodia.
- **Logs:** `storage/logs/` (no compartir logs con datos personales o secretos).

---

## Documentación

- [Manual de usuario](docs/manual-usuario/README.md) — borrador vivo por tareas profesionales.
- [Manual de administración funcional](docs/manual-administracion/README.md) — borrador de la guía de configuración.
- [Mapa documental](docs/documentacion-proyecto.md) — qué consultar en cada tarea y especificaciones por módulo.
- [Principios](docs/principios-vida360.md) y [decisiones técnicas](docs/decisiones-tecnicas.md).
- [Puesta en producción](docs/puesta-en-produccion.md), [seeders](docs/seeders.md) y [despliegue](deploy/README.md).
- [Sistema de diseño](docs/design-system/README.md) y [referencia de la API](docs/api.md).

---

## Licencia

Este proyecto está bajo la licencia **Apache 2.0**. Ver `LICENSE.md` para los términos completos.

Las dependencias mantienen sus licencias respectivas (Laravel: MIT; PostgreSQL: PostgreSQL License; Livewire, Filament, Bootstrap, librerías Spatie: MIT).
