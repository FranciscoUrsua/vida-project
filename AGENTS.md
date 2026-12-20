# AGENTS.md — VIDA 360

Instrucciones permanentes para Codex en VIDA 360. Se aplican a todo el repositorio. Los `AGENTS.md` de subdirectorios pueden concretarlas dentro de su ámbito.

**Última actualización:** 2026-12-20

## Reglas críticas (nunca violar)

- Toda autorización fuera de `*/Policies/*` está prohibida (`hasRole`, `@role`, decisiones por cargo, etc.).
- Soft deletes obligatorios en entidades sensibles. Nunca hard delete en producción.
- Datos personales de ciudadanos siempre cifrados en base de datos.
- Tests solo con PostgreSQL (`vida_testing`). Máximo 15 ficheros por ejecución local.
- Antes de tocar UI (Blade, Livewire, SCSS): leer `docs/design-system/SKILL.md`.
- No modificar permisos o roles sin decisión de producto explícita (`DS-…`).
- La IA asiste, nunca decide: ninguna acción con consecuencias sobre personas sin validación de un profesional.

## 0. Elección del modelo de Codex

- Modelo habitual: **GPT-6.2-Sol** con esfuerzo `medium`.
- Mantenerlo para tareas acotadas, implementación rutinaria, tests específicos y documentación.
- Recomendar un modelo o esfuerzo superior solo cuando aporte una ventaja clara: refactors transversales, cambios de arquitectura, migraciones delicadas, problemas difíciles de reproducir, concurrencia, seguridad o reglas de dominio complejas.
- Comunicar la recomendación y el motivo de forma breve antes de implementar (o en cuanto se descubra complejidad inesperada). La decisión final es siempre del desarrollador.
- No afirmar haber cambiado el modelo si el cambio no se ha realizado.

## 1. Antes de modificar ficheros

1. Comprobar `git status --short --branch` y el remoto. En `master`, sincronizar con `git pull --ff-only origin master` si es posible. Preservar cambios locales del usuario.
2. Consultar la última ejecución de `nightly-tests.yml` (`gh run list --workflow nightly-tests.yml --limit 1`). Si ha fallado, revisar logs y corregir lo atribuible al desarrollo previo dentro del alcance autorizado. Si no es posible consultar GitHub, indicarlo explícitamente.
3. Leer `SESSION.md` y respetar las decisiones y restricciones vigentes.
4. Leer `docs/principios-vida360.md`, `docs/decisiones-tecnicas.md` y `docs/documentacion-proyecto.md`.
5. Antes de cualquier tarea de UI: leer `docs/design-system/SKILL.md`. Antes de modificar Blade o SCSS, leer también `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.
6. Leer `docs/modulo-{nombre}.md` de los módulos afectados y las instrucciones aplicables de `docs/instrucciones-cli/`.

La aplicación Laravel está en `vida/`. Ejecutar allí los comandos Artisan, Composer, PHPStan, Pint y npm.

## 2. Convenciones de código y arquitectura

- PHP según PSR-12 y Pint del proyecto. Nombres de variables, métodos y clases en inglés. Comentarios y PHPDoc en español.
- Comentarios y PHPDoc solo cuando aporten una regla de negocio, decisión, efecto secundario o restricción no evidente.
- Usar el cast `hashed` para contraseñas. No llamar manualmente a `bcrypt()`.
- Soft deletes en entidades sensibles. No hard deletes en producción.
- Usar enums PHP únicamente si el código toma decisiones a partir de sus valores. Los campos puramente clasificatorios pertenecen a `catalogos_sistema`.
- Aplicar el trait `Versionable` a las entidades no auxiliares.
- Módulos nwidart v12: código bajo `vida/Modules/NombreModulo/app/` y providers en `vida/bootstrap/providers.php`.
- Filament Resources centralizados en `vida/app/Filament/Resources/`.
- Filament para backoffice. Livewire para la operación diaria.
- Integrar sistemas externos mediante adaptadores con mock activo por defecto.
- Reutilizar servicios, modelos, policies y componentes existentes. Mantener los cambios acotados.

## 3. Frontend y sistema de diseño

- Bootstrap 5.3 es el único sistema de estilos fuera de Filament (instalado localmente con npm + Vite). No usar Tailwind fuera de Filament ni Bootstrap por CDN.
- Usar exclusivamente tokens de `_bootstrap-overrides.scss`, `_vida-sass-tokens.scss` o variables `--bs-*`.
- Toda clase propia nueva debe incluirse en `vida/config/ui-catalogo.php` en el mismo cambio.
- Usar `App\Support\Ui\Tono` para colores de estados. No concatenar clases en Blade.
- Iconos exclusivamente con `blade-ui-kit/blade-heroicons`.
- Toda tarea que modifique Blade o SCSS debe pasar `npm run build` y `php artisan ui:auditar`.

## 4. Autorización y restricciones de dominio

- Centralizar la autorización en policies. Fuera de `*/Policies/*` está prohibido usar `hasRole`, `@role`, comparaciones de roles o decisiones basadas en cargos.
- Livewire, servicios, vistas y Filament deben delegar en las policies.
- Un permiso nuevo o cambio en permisos de un rol requiere decisión de producto explícita (`DS-…`).

Restricciones que requieren decisión explícita y documentada para cualquier modificación:

- Colectivos protegidos: acceso fuera de la UO responsable solo con aprobación explícita. No admiten baja lógica.
- Anotaciones privadas: exclusivamente accesibles por su autor.
- Nunca consultar el padrón para VVG.
- La IA asiste y nunca decide.
- El pasado es inmutable: los cambios de estado generan nuevos registros.
- Datos personales de ciudadanos siempre cifrados.

## 5. Calidad, análisis estático y tests

### Pint y PHPStan

- El CI exige Pint `--test` y PHPStan nivel 6 en verde.
- La deuda de los baselines solo puede disminuir. No añadir entradas por código nuevo.
- Analizar por módulo en local. Tras eliminar código con entradas en el baseline, ejecutar el análisis completo y retirar las entradas sobrantes.

### Tests

- Usar siempre PostgreSQL (`vida_testing`).
- Escribir tests antes o en paralelo a la implementación.
- Durante el día: ejecutar solo los ficheros nuevos o directamente relacionados con el cambio (máximo 15 ficheros por ejecución).
- Nunca ejecutar dos suites locales simultáneas (comparten la base de datos).
- Nunca ejecutar `php artisan migrate:fresh` salvo petición explícita.
- La suite completa corre cada noche en GitHub Actions (`nightly-tests.yml`).

## 6. Documentación y cierre

Al terminar cada tarea significativa:

1. Añadir entrada al CHANGELOG vigente.
2. Registrar en `BACKLOG.md` las decisiones aplazadas o trabajos pendientes.
3. Actualizar `SESSION.md` con el estado y el siguiente paso.
4. Revisar `git diff` y `git status`.
5. Si el usuario autoriza commits: usar Conventional Commits. Un commit por tarea o paso lógico.
6. Si se autoriza el push: publicar y comprobar el CI de calidad. Si no hay autorización de commit o push, no intentarlo.

## 7. Referencias documentales

| Documento | Cuándo consultarlo |
|---|---|
| `SESSION.md` | Al iniciar y al retomar trabajo |
| `CHANGELOG-MMYYYY.md` | Cambios y decisiones recientes |
| `BACKLOG.md` | Deuda y decisiones pendientes |
| `docs/principios-vida360.md` | Antes de implementar cualquier tarea |
| `docs/decisiones-tecnicas.md` | Antes de modificar arquitectura |
| `docs/documentacion-proyecto.md` | Arquitectura y convenciones generales |
| `docs/design-system/SKILL.md` | Antes de trabajar en UI |
| `docs/modulo-{nombre}.md` | Antes de modificar el módulo |
| `docs/instrucciones-cli/` | Requisitos y pasos específicos |

Consultar la documentación vigente y `SESSION.md` antes de reutilizar instrucciones antiguas.
