# VIDA 360 — Visión Integral de la Persona en Atención Social

[![Laravel](https://img.shields.io/badge/Laravel-12.x-red.svg)](https://laravel.com) [![PHP](https://img.shields.io/badge/PHP-8.5-blue.svg)](https://www.php.net) [![PostgreSQL](https://img.shields.io/badge/PostgreSQL-15+-blue.svg)](https://www.postgresql.org) [![Livewire](https://img.shields.io/badge/Livewire-4.x-blueviolet.svg)](https://livewire.laravel.com) [![Filament](https://img.shields.io/badge/Filament-5.x-orange.svg)](https://filamentphp.com) [![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3-purple.svg)](https://getbootstrap.com) [![License: Apache-2.0](https://img.shields.io/badge/License-Apache%202.0-blue.svg)](LICENSE.md)

## Introducción

**VIDA 360** es una plataforma de gestión de servicios sociales diseñada para Ayuntamientos y Comunidades Autónomas. Centraliza la historia social de los ciudadanos, los planes de intervención, las prestaciones y recursos disponibles, y la coordinación entre profesionales del trabajo social.

### ¿Qué resuelve VIDA 360?

- **Historia social única**: cada ciudadano tiene un expediente central que integra valoraciones, intervenciones activas, prestaciones reconocidas y documentación adjunta.
- **Coordinación por equipos**: los profesionales trabajan desde su centro de servicios sociales con visibilidad restringida a su unidad organizativa, respetando la privacidad de colectivos protegidos.
- **Gestión de prestaciones**: catálogo de prestaciones y recursos con seguimiento del estado de cada solicitud y reconocimiento.
- **Backoffice de configuración**: administración de catálogos, roles, centros, perfiles horarios y cuadrantes a través de un panel Filament.
- **Público objetivo**: servicios sociales municipales y autonómicos que buscan una solución open-source adaptable a la Ley de Servicios Sociales.

### Estado del proyecto

VIDA360 está en desarrollo. Consulta [SESSION.md](SESSION.md) para el punto de continuidad, [BACKLOG.md](BACKLOG.md) para el trabajo pendiente y el [mapa documental](docs/documentacion-proyecto.md) para las especificaciones. No se mantiene aquí un inventario de módulos ni una tabla de estados que pueda divergir de esas fuentes.

---|---|
| Organización (UO, distritos, zonas, redes) | ✅ Completo |
| Usuarios y Permisos | ✅ Completo |
| Prestaciones | ✅ Completo |
| Centro (centros, salas, tipos de actividad) | ✅ Completo |
| Mensajes | ✅ Completo |
| Escalas de valoración | ✅ Fase 1 |
| Documentos e informes | ✅ Completo |
| Agenda | ✅ Dominio completo |
| Ciudadanía (expedientes, fichas) | 🚧 En desarrollo |
| Intervención (planes, objetivos, compromisos) | 🚧 En desarrollo |
| Supervisión | ✅ Completo |
| Auditoría | ✅ Completo |

---

## Stack tecnológico

| Componente | Tecnología |
|---|---|
| Framework | Laravel 12 |
| PHP | 8.5 (versión utilizada en CI y en el servidor) |
| Base de datos | PostgreSQL 15+ |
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

- **PHP** 8.5, como en CI y el runbook. La restricción raíz de Composer no garantiza que las dependencias bloqueadas funcionen en 8.2/8.3.
- **Composer** 2.x
- **Node.js** 22.13+ de la rama 22 o 24+, con npm (versiones compatibles con Vite y ESLint del lock).
- **PostgreSQL** 15 o superior
- **Servidor web** Apache/Nginx o el servidor de desarrollo de Laravel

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

### 3. Configurar el entorno

```bash
cp .env.example .env
php artisan key:generate
```

Edita `.env` con tus credenciales de base de datos:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=vida_desarrollo
DB_USERNAME=tu_usuario
DB_PASSWORD=tu_contraseña
```

En esa instalación aislada, configurar además las claves propias de la aplicación indicadas en `.env.example` y en [el runbook](docs/puesta-en-produccion.md) §2: `APP_PSEUDONYM_KEY`, `VIDA_INDICE_BUSQUEDA_CLAVE` (prefijo `base64:` y al menos 32 bytes aleatorios; distinta de las otras claves) y la clave maestra de documentos separada. Crear el directorio de custodia no público con permisos adecuados; para producción se requiere la clave maestra en fichero. Nunca regenerar claves de un entorno existente ni copiar las credenciales de staging a la base de desarrollo.

### 4. Inicializar una base de desarrollo aislada

Verificar primero la conexión y el nombre de la base. Los catálogos generales, el administrador inicial y la configuración municipal son pasos separados:

```bash
php artisan migrate
php artisan db:seed --class='Database\Seeders\DatosInicialesSeeder'
php artisan vida:crear-admin
```

Si se va a utilizar Madrid, validar su paquete, simular la carga y revisarla antes de cargar:

```bash
php artisan vida:municipio:validar madrid
php artisan vida:municipio:cargar madrid --dry-run
php artisan vida:municipio:cargar madrid
php artisan vida:municipio:estado
```

Para otro municipio, consultar su manifiesto o configurar la organización desde el backoffice. `DatabaseSeeder` es un seeder de ejemplo vinculado todavía a Madrid y **no es necesario para una instalación genérica**. No ejecutarlo en la base compartida ni en producción. Ver [seeders](docs/seeders.md).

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

La primera orden simula la carga; revisar el resultado antes de ejecutar la segunda. Los datos adicionales del guion de la demo se gestionan según [seeders](docs/seeders.md) y [SESSION.md](SESSION.md). Las credenciales de los mundos se leen de un fichero local ignorado por Git; no se versionan.

**No usar `demo:reset` con este mundo ni en la base compartida.** Los mundos de modo reset pueden truncar tablas, incluidos ciudadanos y centros del paquete; el comando rechaza los mundos aditivos, pero eso no hace seguros otros resets.

### 7. Iniciar el servidor de desarrollo

```bash
php artisan serve
```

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

El proyecto usa PostgreSQL para los tests (`vida_testing`). No se usa SQLite. Verificar la conexión de pruebas antes de ejecutar; seguir los límites de ejecución y la suite nocturna descritos en [AGENTS.md](AGENTS.md).

```bash
# Tests de un módulo concreto
php artisan test --filter=Centro
php artisan test Modules/Supervision/tests/

# Suite completa, solo sobre una BD de pruebas aislada; ver AGENTS.md
php artisan test
```

---

## Troubleshooting

- **Error de conexión a BD**: verifica credenciales en `.env` y que PostgreSQL esté activo.
- **Permisos de storage**: `chmod -R 755 storage bootstrap/cache`
- **Assets no cargados**: ejecuta `npm run build` desde `vida/`.
- **Logs**: `storage/logs/laravel.log`

---

## Documentación técnica

En la carpeta `docs/` encontrarás:

- `docs/principios-vida360.md` — decisiones de diseño y restricciones de dominio
- [`docs/documentacion-proyecto.md`](docs/documentacion-proyecto.md) — mapa documental: qué consultar en cada tarea y especificaciones por módulo
- `docs/decisiones-tecnicas.md` — decisiones de arquitectura tomadas
- `docs/design-system/` — sistema de diseño (Bootstrap + tokens VIDA)

---

## Licencia

Este proyecto está bajo la licencia **Apache 2.0**. Ver `LICENSE.md` para los términos completos.

Las dependencias mantienen sus licencias respectivas (Laravel: MIT; PostgreSQL: PostgreSQL License; Livewire, Filament, Bootstrap, librerías Spatie: MIT).
