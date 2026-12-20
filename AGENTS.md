# AGENTS.md — VIDA 360

Instrucciones permanentes para Codex en VIDA 360. Se aplican a todo el repositorio. Los `AGENTS.md` de subdirectorios pueden concretarlas dentro de su ámbito.

`CLAUDE.md` es la referencia compartida de estándares del proyecto. Leerlo al iniciar cada sesión de trabajo y aplicar también sus convenciones de código, restricciones de dominio y referencias documentales. Mantener ambos documentos alineados cuando se modifiquen los estándares. Para el flujo de trabajo de Codex rigen las adaptaciones de este fichero.

## 0. Elección del modelo de Codex

- El modelo habitual elegido por el desarrollador es GPT-6.2-Sol con esfuerzo de razonamiento medio (`medium`), adecuado como punto de partida para las tareas ordinarias.
- Al recibir una tarea, valorar su complejidad, alcance, incertidumbre y consecuencias de un error. Mantener el modelo habitual para cambios acotados, implementación rutinaria, tests específicos y documentación.
- Recomendar un esfuerzo de razonamiento superior o un modelo más capaz cuando aporte una ventaja significativa: refactors transversales, cambios de arquitectura, migraciones delicadas, problemas difíciles de reproducir, concurrencia, seguridad, privacidad o reglas de dominio complejas.
- Comunicar la recomendación y su motivo brevemente, antes de implementar, o en cuanto se descubra una complejidad inesperada. Indicar el modelo y el esfuerzo concretos si se conoce su disponibilidad. Si se desconoce, recomendar el nivel de capacidad o razonamiento necesario sin inventar nombres ni prestaciones.
- La elección final corresponde al desarrollador. La recomendación no exige una confirmación rutinaria ni interrumpe por sí sola el trabajo autorizado. No afirmar haber cambiado el modelo de la sesión si el cambio no se ha realizado.

## 1. Antes de modificar ficheros

1. Comprobar `git status --short --branch` y el remoto. En `master`, sincronizar con `origin/master` mediante `git pull --ff-only origin master` antes de empezar a desarrollar, siempre que los permisos y el estado del árbol de trabajo lo permitan. En otras ramas, respetar la rama de trabajo y comprobar su base. Preservar los cambios locales del usuario y no forzar merges, rebases ni resets.
2. Consultar la última ejecución de `nightly-tests.yml` con `gh run list --workflow nightly-tests.yml --limit 1` o las herramientas de GitHub disponibles. Si ha fallado, revisar los logs (`gh run view <id> --log-failed`). Corregir los fallos atribuibles al desarrollo previo dentro del alcance autorizado y registrar en `BACKLOG.md` los que requieran una decisión.
3. Leer `SESSION.md` y respetar las decisiones vigentes del desarrollador, incluidas las congelaciones de cambios y las restricciones sobre staging.
4. Leer `docs/principios-vida360.md`, `docs/decisiones-tecnicas.md` y `docs/documentacion-proyecto.md`.
5. Antes de cualquier tarea de UI, Blade, Livewire o Filament, leer `docs/design-system/SKILL.md`. Antes de modificar Blade o SCSS, leer también `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.
6. Leer `docs/modulo-{nombre}.md` para cada módulo afectado y las instrucciones aplicables de `docs/instrucciones-cli/` íntegramente. Si el usuario pide ejecutar una instrucción concreta, respetar sus pasos y criterios de aceptación.

Si una comprobación remota no es posible, indicar la limitación y no dar por verificado el estado de GitHub. Las consultas y las tareas exclusivamente documentales pueden realizarse sin sincronizar ni ejecutar tests de aplicación.

La aplicación Laravel está en `vida/`. Ejecutar allí los comandos Artisan, Composer, PHPStan, Pint y npm de la aplicación.

## 2. Convenciones de código y arquitectura

- PHP según PSR-12 y el formato de Pint del proyecto. Nombres de variables, métodos y clases en inglés. Comentarios y PHPDoc en español.
- Escribir comentarios y PHPDoc solo cuando aporten una regla de negocio, una decisión (con su referencia), un efecto secundario, una restricción no evidente o un tipo necesario para PHPStan. Evitar descripciones redundantes y etiquetas como `@return void`.
- Usar el cast `hashed` del modelo para contraseñas. No llamar manualmente a `bcrypt()`.
- En seeders de producción, usar `Model::create()` con datos explícitos, sin factories.
- Soft deletes en entidades sensibles. No realizar hard deletes en producción. Respetar las restricciones específicas de entidades que tampoco admiten baja lógica.
- Usar enums PHP únicamente si el código toma decisiones a partir de sus valores (principio 3.10). Los campos puramente clasificatorios pertenecen a `catalogos_sistema`. Sus valores no se usan en `match`, `if` ni `switch`.
- Aplicar el trait `Versionable` a las entidades no auxiliares (principio 3.5).
- Módulos nwidart v12: código bajo `vida/Modules/NombreModulo/app/` y providers registrados en `vida/bootstrap/providers.php`.
- Mantener los Filament Resources centralizados en `vida/app/Filament/Resources/`.
- Filament para configuración y backoffice. Livewire para la operación diaria de profesionales (principio 3.12).
- Integrar sistemas externos mediante adaptadores con mock activo por defecto (principio 3.6).
- Reutilizar servicios, modelos, policies y componentes existentes. Mantener los cambios acotados a la tarea y preservar el comportamiento de sus consumidores.

## 3. Frontend y sistema de diseño

- Bootstrap 5.3 es el único sistema de estilos de las superficies operativa y pública. Se instala localmente mediante npm y Vite. No usar Tailwind fuera de Filament ni Bootstrap por CDN.
- Usar exclusivamente los tokens de `_bootstrap-overrides.scss`, `_vida-sass-tokens.scss` o variables `--bs-*`. Fuera de Filament no usar `var(--color-*)` ni colores literales.
- Respetar las cuatro capas: tokens VIDA como variables Bootstrap, primitives Bootstrap estándar, componentes compartidos VIDA (`op-page`, `op-empty`, `op-avatar`…), y clases específicas de pantalla justificadas por necesidades estructurales.
- El catálogo de clases propias es cerrado. Toda clase nueva debe incluirse en `vida/config/ui-catalogo.php` con su motivo en el mismo cambio. No recrear botones, inputs, modales ni otros elementos ya resueltos por Bootstrap.
- Usar `App\Support\Ui\Tono` para los colores de estados y tipos (`$estado->tono()->clasesSuave()` o `Tonos::…()` del módulo cuando no exista enum). Toda clase decidida en PHP debe proceder de una `FuenteClasesCss`. No concatenar nombres de clase ni construir tablas de clases en Blade.
- Centralizar los overrides de Bootstrap en `_bootstrap-overrides.scss`. Evitar estilos inline estructurales. Admitirlos únicamente para valores dinámicos inevitables.
- Filament usa su tema VIDA y componentes nativos. Los overrides de clases `.fi-*` son excepcionales y se centralizan en el tema.
- Usar Heroicons mediante `blade-ui-kit/blade-heroicons`: `<x-heroicon-o-nombre />`, `<x-heroicon-s-nombre />` o `<x-dynamic-component :component="'heroicon-o-' . $nombre" />` para nombres dinámicos. No usar Bootstrap Icons, Tabler Icons ni CDNs de iconos.
- Toda tarea que modifique Blade o SCSS debe validar `npm run build` seguido de `php artisan ui:auditar`. El CI exige que ambos pasen.

## 4. Autorización y restricciones de dominio

- Centralizar las decisiones de autorización en policies, usando `$user->can('permiso')` y el ámbito correspondiente cuando la acción afecte a una UO o centro (`AmbitoUsuario`, `CentroDeUsuario::adscritoA()`, `supervisa()`, `AmbitoGestionUsuarios`).
- Livewire, servicios, vistas, Filament y rutas deben delegar en las policies mediante `Gate::authorize`, `$this->authorize`, `@can`, `can:` o `permission:` cuando no haya modelo.
- Fuera de `*/Policies/*` se prohíben `hasRole`, `hasAnyRole`, `hasAllRoles`, `hasExactRoles`, `@role`, `role:` en rutas, comparaciones de nombres de rol y decisiones basadas en cargos, nombramientos (`DirectorCentro`) u otros datos del usuario. Tampoco se admite un permiso como disfraz de un rol. La lista de excepciones de `tests/Feature/Arquitectura/AutorizacionFueraDePoliciesTest.php` solo puede disminuir.
- Un permiso nuevo o un cambio en los permisos de un rol requiere una decisión de producto explícita (`DS-…`). Consultar al desarrollador antes de implementarlo.

Las siguientes restricciones requieren una decisión explícita y documentada para cualquier modificación:

- Colectivos protegidos: acceso fuera de la UO responsable solo con aprobación explícita de un responsable de esa UO. Aplicar las reglas de ámbito vigentes documentadas para las personas protegidas.
- Colectivos protegidos: no admiten baja lógica. `ColectivoProtegido::delete()` lanza `LogicException` (principio 3.11).
- Anotaciones privadas: exclusivamente accesibles por su autor, sin excepciones de rol ni jerarquía.
- Nunca consultar el padrón para VVG (principio 4.1).
- La IA asiste y nunca decide: ninguna acción con consecuencias sobre personas sin validación explícita de un profesional (principio 3.9).
- El pasado es inmutable: los cambios de estado generan nuevos registros sin sobrescribir los anteriores (principio 4.2).
- Los datos personales de ciudadanos se almacenan cifrados en la base de datos, sin excepción.

## 5. Calidad, análisis estático y tests

### Pint y PHPStan

- El CI `quality.yml` exige Pint `--test` y PHPStan nivel 6 en verde en cada push.
- La deuda de `vida/phpstan-baseline/{modulo}.neon` y `tests.neon` solo puede disminuir. No añadir entradas por código nuevo o modificado ni regenerar el baseline para ocultar errores.
- Intentar resolver las entradas existentes correspondientes a los ficheros modificados y retirar las que se hayan corregido. `reportUnmatchedIgnoredErrors: true` obliga a eliminar las entradas sobrantes.
- En local, analizar por módulo con `vendor/bin/phpstan analyse --memory-limit=750M --no-progress Modules/X`. Los `trait.unused` del análisis parcial pueden deberse a usos fuera del módulo. El análisis parcial no detecta entradas sobrantes del baseline.
- Tras eliminar o mover código con entradas en el baseline, ejecutar PHPStan sin rutas (`composer analyse-ci`, o en serie con `--debug` si el paralelo no termina) antes del push y retirar las entradas sin correspondencia.
- Registrar por separado las comprobaciones locales y el resultado del CI. Para el estado de PHPStan en SESSION y CHANGELOG usar el SHA y el identificador de la ejecución de `quality.yml` correspondiente. Si todavía no hay ejecución para los cambios, dejar constancia. Una tarea publicada requiere el CI de calidad en verde para darse por cerrada.

### Tests

- Usar PostgreSQL (`vida_testing`), nunca SQLite. Comprobar que los tests apuntan a la base de pruebas.
- Escribir tests antes o en paralelo a la implementación. Probar comportamientos observables, incluyendo los casos que deben fallar. En las restricciones críticas de seguridad o dominio, verificar que el test falla al retirar temporalmente la protección y restaurarla después.
- Durante el día, ejecutar solo los ficheros nuevos, adaptados o que ejerciten directamente el código modificado. Usar rutas concretas o `--filter`, y `--parallel` si se ejecutan varios ficheros.
- La lista de regresión de las instrucciones de cada tarea constituye el máximo de regresión, además de los tests nuevos y adaptados. Nunca superar 15 ficheros por ejecución ni ampliar la selección mediante búsquedas masivas.
- Tras corregir un fallo, relanzar exclusivamente los ficheros fallidos y los relativos al código recién cambiado.
- No ejecutar toda la suite o módulos completos en local, ni usar directorios o `--testsuite` para eludir los límites. Codex debe aplicar directamente las restricciones del hook de Claude `.claude/hooks/limitar-tests.py`, incluso cuando dicho hook no se ejecute.
- La suite completa corre cada madrugada en GitHub Actions (`nightly-tests.yml`, 03:00 de Madrid). Si se necesita cobertura transversal adicional, usar `gh workflow run nightly-tests.yml` cuando la publicación y ejecución estén autorizadas. La suite nocturna no bloquea el despliegue durante el desarrollo.
- Nunca lanzar dos ejecuciones de tests locales simultáneas: comparten `vida_testing` y las bases `vida_testing_test_N`.
- Nunca ejecutar `php artisan migrate:fresh` salvo petición explícita del usuario. Para verificar seeders o datos demo utilizar `php artisan demo:reset` en el entorno de desarrollo adecuado y con autorización para el reinicio de datos.

## 6. Documentación y cierre

Al terminar cada tarea significativa de desarrollo:

1. Añadir una entrada al CHANGELOG vigente (`CHANGELOG.md` si existe o el fichero mensual `CHANGELOG-MMYYYY.md` correspondiente), con fecha, módulo, cambios, decisiones de implementación y resultados de las comprobaciones. No inventar resultados.
2. Registrar en `BACKLOG.md`, con fecha y módulo, las decisiones aplazadas, integraciones pendientes y trabajos identificados que queden por resolver.
3. Actualizar `SESSION.md` con la tarea completada, estado exacto, siguiente paso concreto y contexto para retomarla. El historial pertenece al CHANGELOG. Mantener las decisiones y restricciones activas que sigan siendo relevantes.
4. Revisar `git diff` y `git status` para comprobar el alcance y preservar el trabajo preexistente del usuario.
5. Cuando el usuario autorice commits y publicación, usar Conventional Commits (`feat`, `fix`, `refactor`, `test`, `docs`, `chore`) con el formato `<tipo>(<módulo>): <descripción concisa>`. Un commit por tarea o paso de una instrucción, con sus comprobaciones y documentación. Las actualizaciones de dependencias van en un commit propio, incluidos lockfiles y assets republicados. Los cambios compartidos de otro módulo se separan antes del módulo consumidor.
6. Si se autoriza el push, publicar en la rama acordada y comprobar el CI de calidad del commit publicado. No eludir hooks ni protecciones. Si no se ha autorizado un commit o push, entregar los cambios locales e indicar las validaciones pendientes. Respetar las restricciones de permisos del entorno.

## 7. Referencias documentales

| Documento | Cuándo consultarlo |
|---|---|
| `SESSION.md` | Al iniciar el trabajo y al retomar una tarea |
| `CHANGELOG-MMYYYY.md` | Para conocer cambios y decisiones recientes |
| `BACKLOG.md` | Para consultar deuda y decisiones pendientes |
| `docs/principios-vida360.md` | Antes de implementar cualquier tarea |
| `docs/decisiones-tecnicas.md` | Antes de modificar arquitectura o elegir herramientas |
| `docs/documentacion-proyecto.md` | Arquitectura, modelos y convenciones generales |
| `docs/design-system/SKILL.md` | Antes de trabajar en UI |
| `docs/modulo-{nombre}.md` | Antes de modificar el módulo correspondiente |
| `docs/roles-consulta-basica-tramitacion.md` | Antes de modificar permisos, ficha de ciudadano o citas para roles administrativos |
| `docs/puesta-en-produccion.md` | Antes de instalar o actualizar un servidor de producción |
| `docs/instrucciones-cli/` | Para requisitos, pasos de implementación y tests específicos |

Consultar el índice de instrucciones CLI de `CLAUDE.md` para localizar los documentos históricos de cada módulo y sus suites de tests. Verificar las decisiones más recientes en la documentación vigente y `SESSION.md` antes de reutilizar instrucciones antiguas.
