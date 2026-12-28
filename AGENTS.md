# AGENTS.md — VIDA 360

Instrucciones permanentes para Codex en VIDA 360. Se aplican a todo el repositorio. Los `AGENTS.md` de subdirectorios pueden concretarlas dentro de su ámbito. El responsable del proyecto decide; ChatGPT analiza y redacta especificaciones; Codex implementa código y tests; GitHub Actions valida y despliega; Grok realiza la auditoría independiente.

**Última actualización:** 2026-12-24

## Reglas críticas (nunca violar)

- Centralizar las decisiones de autorización por recurso en las policies; no duplicarlas fuera de ellas. Se admite invocarlas desde controladores, Livewire, vistas y servicios. Ver §4.
- Soft deletes en entidades sensibles que admiten baja; no borrar las que deban conservarse. Nunca hard delete en producción salvo procesos específicos aprobados y documentados (`docs/decisiones-tecnicas.md` §4.2).
- Datos personales de ciudadanos siempre cifrados en base de datos.
- Tests solo con PostgreSQL (`vida_testing`). Máximo 15 ficheros por ejecución local.
- Antes de tocar UI (Blade, Livewire, SCSS): leer `docs/design-system/SKILL.md`.
- No modificar permisos o roles ni tomar decisiones funcionales o arquitectónicas por cuenta propia: requieren aprobación explícita del responsable (`DS-…` si surge durante el desarrollo).
- No modificar fuentes protegidas: `AGENTS.md`, `CLAUDE.md` y `docs/`. Ver §1.1.
- Autonomía para ejecutar el encargo, incluidas pruebas y publicación ordinaria, dentro de los límites de §1.2. No confundir la autorización de desarrollo con permiso para operar sobre el servidor o sus datos.
- La IA asiste, nunca decide: ninguna acción con consecuencias sobre personas sin validación de un profesional.

## 0. Elección del modelo de Codex

- Modelo habitual: **GPT-6.2-Sol** con esfuerzo `medium`.
- Mantenerlo para tareas acotadas, implementación rutinaria, tests específicos y documentación.
- Recomendar un modelo o esfuerzo superior solo cuando aporte una ventaja clara: refactors transversales, cambios de arquitectura, migraciones delicadas, problemas difíciles de reproducir, concurrencia, seguridad o reglas de dominio complejas.
- Comunicar la recomendación y el motivo de forma breve antes de implementar (o en cuanto se descubra complejidad inesperada). La decisión final es siempre del desarrollador.
- No afirmar haber cambiado el modelo si el cambio no se ha realizado.

## 1. Antes de modificar ficheros

1. Comprobar `git status --short --branch` y el remoto. En `master`, sincronizar con `git pull --ff-only origin master` si es posible. Preservar cambios locales del usuario.
2. Leer `SESSION.md` y respetar las decisiones y restricciones vigentes, incluida cualquier congelación de cambios.
3. En encargos de código, consultar la última ejecución de `nightly-tests.yml` (`gh run list --workflow nightly-tests.yml --limit 1`). Si ha fallado, revisar logs y corregir lo atribuible al desarrollo previo solo si el alcance autorizado y las restricciones de SESSION lo permiten; en otro caso, informar y registrar el pendiente. Si no es posible consultar GitHub, indicarlo explícitamente.
4. Antes de implementar, consultar los principios aplicables de `docs/principios-vida360.md`; para cambios técnicos o arquitectónicos, `docs/decisiones-tecnicas.md`. Leer las decisiones aprobadas (`DS-…`) relevantes para el encargo. Utilizar el mapa de `docs/documentacion-proyecto.md` para seleccionar las referencias pertinentes al encargo; no es una especificación adicional.
5. Antes de cualquier tarea de UI: leer `docs/design-system/SKILL.md`. Antes de modificar Blade o SCSS, leer también `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.
6. Leer `docs/modulo-{nombre}.md` de los módulos afectados y las instrucciones aplicables de `docs/instrucciones-cli/`.
7. Identificar también las instrucciones de uso, administración e instalación afectadas por el encargo (§6.1), para prever su revisión antes del cierre.

La aplicación Laravel está en `vida/`. Ejecutar allí los comandos Artisan, Composer, PHPStan, Pint y npm.

### 1.1 Fuentes protegidas, decisiones y propuestas

- Codex no crea, edita, mueve ni borra `AGENTS.md`, `CLAUDE.md` ni nada bajo `docs/`, incluidas las especificaciones, el sistema de diseño y las instrucciones históricas. El responsable aprueba las modificaciones documentales, que puede aplicar él mismo o encargar a ChatGPT.
- Codex puede actualizar los registros de trabajo de la raíz: `SESSION.md`, `BACKLOG.md`, `CHANGELOG-*.md`, `decisiones-sesion.md` y `propuestas-docs.md`.
- Ante una contradicción, ambigüedad, caso no previsto o necesidad de cambiar una fuente protegida, no ajustar la especificación al código ni elegir una solución funcional o arquitectónica unilateralmente. Si hace falta cambiar un documento, registrar una `PD-…` con fichero, sección, texto actual, propuesta y motivo. Seguir la especificación vigente; si no es posible o existe una decisión aprobada incompatible, detener la parte afectada y consultar al responsable. Una propuesta pendiente no autoriza a apartarse de la especificación.
- Si durante el desarrollo hay que tomar una decisión no cubierta por el encargo, registrar la pregunta literal en `decisiones-sesion.md` antes de esperar respuesta (`DS-AAAA-MM-DD-NN`, fecha y hora de Madrid, tarea). Anotar la respuesta literal y las condiciones aprobadas antes de implementarlas; si falta respuesta, no implementar esa parte y dejar el pendiente en `BACKLOG.md` con su `DS-…`. Las correcciones se añaden sin borrar la respuesta original.
- Citar los identificadores `DS-…` en código o comentarios cuando aporten contexto, en el CHANGELOG y en SESSION; citar allí también las `PD-…` abiertas. Solo el responsable puede aceptar o rechazar una propuesta y autorizar su incorporación. Las plantillas están en los dos registros.
- `BACKLOG.md` es el registro operativo único de trabajos y decisiones pendientes. DS conserva las decisiones y PD las propuestas de modificación documental; no duplicar sus textos en BACKLOG, sino enlazar los identificadores pertinentes. Las instrucciones históricas no son especificaciones vigentes ni se actualizan para reflejar cómo se terminó implementando.
- Estas reglas sustituyen a las instrucciones de colaboración de `CLAUDE.md`. Los hooks bajo `.claude/` son propios del entorno anterior; Codex debe respetar las restricciones aunque no exista un mecanismo equivalente de bloqueo.
- La protección vale para cualquier agente, no solo para Claude. Está aprobado (PD-2026-12-28-05) llevarla a un hook `pre-commit` del repositorio y a un paso de CI que rechacen cambios en `AGENTS.md`, `CLAUDE.md` y `docs/` salvo que el mensaje del commit cite la PD o DS que los autoriza, y corregir `.claude/hooks/proteger-fuentes.py`. Hasta que ese encargo esté hecho (`docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`), siguen vigentes los hooks de Claude y esta regla para todos.

### 1.2 Autorización permanente de ejecución y publicación

El responsable del proyecto autoriza de forma permanente a Codex a realizar de principio a fin los encargos de desarrollo que le encomiende. No es necesario pedir confirmación por cada operación rutinaria ni volver a solicitar autorización para cada commit o push. Esta autorización cubre también un encargo ya iniciado y satisface las cláusulas generales de autorización de ejecución, commit y push de las instrucciones anteriores. Una restricción expresa del responsable para un encargo, una fase, una rama o un entorno prevalece.

**Operaciones autorizadas sin confirmación adicional, dentro del alcance del encargo:**

- Leer, buscar y analizar el repositorio y sus dependencias; crear, editar, mover y eliminar únicamente los ficheros de código, tests, configuración versionada de la aplicación y otros recursos propios de la tarea. Respetar las fuentes protegidas (§1.1) y los cambios ajenos.
- Ejecutar comandos locales necesarios para desarrollar, compilar y verificar: PHP, Artisan, Composer, npm, Pint, PHPStan, Rector, scripts del proyecto, herramientas de búsqueda, edición, inspección de procesos y ficheros y otras utilidades del sistema, siempre con efectos acotados al espacio de desarrollo y sin riesgo para el servidor. Instalar dependencias del proyecto cuando proceda usando sus manifiestos y lockfiles; no actualizar indiscriminadamente versiones ni instalar paquetes del sistema sin permiso.
- Escribir y ejecutar los tests necesarios, incluidos los relanzamientos dirigidos y las pruebas con variables de entorno explícitas. `php artisan test` y los demás comandos de comprobación no requieren autorización por invocación. Mantener **PostgreSQL `vida_testing` y la custodia temporal de test aislada**, verificar el destino efectivo y respetar los límites de §5 y de las instrucciones del encargo. Nunca usar la conexión de staging por defecto para probar.
- Consultar Git y GitHub, sincronizar con `git pull --ff-only` cuando sea seguro, preparar selectivamente los cambios propios, realizar commits y publicar mediante push normal a la rama autorizada del repositorio (por defecto `origin/master` cuando se trabaja en master), tras las comprobaciones pertinentes de §6. Consultar el resultado de GitHub Actions y corregir los fallos atribuibles al encargo dentro de su alcance. El despliegue automatizado previsto en CI/CD como consecuencia de ese push está autorizado; no ejecutar un despliegue manual ni lanzar operaciones de datos posteriores por iniciativa propia.
- Actualizar los registros de trabajo permitidos y, dentro del encargo, las guías no protegidas conforme a §6.1.

**No autorizadas por esta regla; detener la operación y consultar al responsable antes de ejecutarla:**

- Cambios de infraestructura o del sistema anfitrión: privilegios elevados (`sudo`), instalación o actualización de paquetes del sistema, configuración de nginx/PHP-FPM/PostgreSQL/Redis u otros servicios compartidos, reinicios o paradas de servicios, permisos o propietarios globales, firewall, acceso SSH para intervenir en servidores, despliegues manuales u operaciones sobre otros proyectos. La lectura no invasiva que resulte necesaria para diagnosticar el encargo está permitida sin exponer datos o secretos.
- Migraciones, seeders, cargas de paquetes o mundos, resets, restauraciones, comandos de mantenimiento que escriban datos o manipulación de claves, credenciales, documentos o ficheros operativos en staging, producción o la base compartida con staging. Las pruebas ordinarias podrán crear y modificar datos exclusivamente en sus recursos aislados; `migrate:fresh` sigue prohibido salvo petición explícita (§5). No confiar solo en `APP_ENV` o en que un comando se lance desde local: comprobar la base, conexión, usuario y rutas reales antes de cualquier operación con efectos sobre datos.
- Operaciones Git destructivas o no ordinarias: `git push --force` (también con lease), `git reset --hard`, `git clean` destructivo, reescribir historial publicado, borrar ramas o cambios ajenos, omitir hooks o controles de seguridad sobre el código propio. Los avisos o vulnerabilidades preexistentes en dependencias de terceros (`composer audit`, `npm audit`) ajenos al código del encargo no bloquean el commit ni el push (§5). Si el remoto ha avanzado, preservar e integrar cambios sin sobrescribirlos; consultar si existe un conflicto que impida hacerlo con seguridad.
- Ampliar el alcance, decidir reglas funcionales o arquitectónicas, modificar permisos de aplicación o fuentes protegidas, incumplir una congelación o tratar datos reales fuera de las condiciones aprobadas. Aplicar §1.1 para DS y PD; en particular, **Codex no escribe en `docs/` ni modifica AGENTS o CLAUDE, ni siquiera para reflejar cómo quedó el código.**
- Cualquier acción de riesgo significativo o destino incierto, que pueda afectar al servidor, a datos reales, a terceros o a la seguridad y disponibilidad del servicio. Si existe una alternativa segura, utilizarla antes de interrumpir el trabajo.

Esta autorización es una regla de colaboración, no una modificación del sandbox o de los permisos técnicos del cliente Codex. Ejecutar los comandos con las capacidades disponibles; si el cliente exige una aprobación técnica, solicitar solo la necesaria para la acción autorizada, sin eludir controles ni intentar modificar su configuración de permisos, reglas, hooks o mecanismos de seguridad por iniciativa propia. No convertir una autorización de tarea en acceso irrestricto al sistema.

## 2. Convenciones de código y arquitectura

- PHP según PSR-12 y Pint del proyecto. Todo el código propio, incluidos nombres de variables, métodos, clases, entidades, tablas, campos, configuración y tests, así como comentarios, PHPDoc, mensajes y documentación, se escribe en español. Se respetan los nombres exigidos por frameworks, librerías, protocolos y contratos externos, y los términos técnicos sin traducción establecida. No efectuar renombrados masivos de identificadores existentes como consecuencia de esta regla.
- Comentarios y PHPDoc solo cuando aporten una regla de negocio, decisión, efecto secundario o restricción no evidente.
- Usar el cast `hashed` para contraseñas. No llamar manualmente a `bcrypt()`.
- Aplicar las reglas de baja y conservación de las entidades de dominio de `docs/decisiones-tecnicas.md` §§4 y 15.
- Usar enums PHP únicamente si el código toma decisiones a partir de sus valores. Los campos puramente clasificatorios pertenecen a `catalogos_sistema`.
- Aplicar el trait `Versionable` a las entidades no auxiliares.
- Módulos nwidart v12: código bajo `vida/Modules/NombreModulo/app/` y providers en `vida/bootstrap/providers.php`.
- Filament Resources centralizados en `vida/app/Filament/Resources/`.
- Filament para backoffice. Livewire para la operación diaria.
- Integrar sistemas externos mediante adaptadores con mock activo por defecto salvo excepciones expresamente aprobadas. Geocodificación es infraestructura interna: simulador solo en tests. Ver `docs/principios-vida360.md` §§4.6 y 4.14.
- Examinar la funcionalidad existente antes de añadir código; reutilizar servicios, modelos, policies y componentes. Mantener los cambios acotados, sin duplicación ni abstracciones prematuras.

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

- Personas protegidas: acceso con los permisos, ámbito reducido y vías específicas de consulta previstos en `docs/modulo-usuarios-permisos.md` §3 y `docs/modulo-tipo-centro.md` RN-17 a RN-19; fuera de esas vías, solo con aprobación vigente. Enmascaramiento e iniciales solo al solicitar acceso: `docs/principios-vida360.md` §3.7. Los colectivos protegidos no admiten baja lógica. No ampliar estas excepciones.
- Anotaciones privadas: exclusivamente accesibles por su autor.
- Nunca consultar el padrón para VVG.
- La IA asiste y nunca decide.
- El pasado es inmutable: preservar el histórico mediante el mecanismo de versionado correspondiente; no sobrescribir hechos históricos (`docs/principios-vida360.md` §4.3).
- Datos personales de ciudadanos siempre cifrados.

## 5. Calidad, análisis estático y tests

### Pint y PHPStan

- El CI exige Pint `--test` y PHPStan nivel 6 en verde.
- La deuda de los baselines solo puede disminuir. No añadir entradas por código nuevo.
- Analizar en local por módulo o por rutas (`vendor/bin/phpstan analyse --memory-limit=750M --no-progress <rutas>`). No ejecutar el análisis completo en el VPS de staging (1 CPU, 2 GB de RAM: llena el swap). El análisis completo y el trinquete del baseline (`reportUnmatchedIgnoredErrors`) los hace el CI «Calidad de código» (`composer analyse-ci`). Tras eliminar o mover código con entradas en el baseline: retirar en local las entradas de los ficheros tocados que se sepa que sobran; publicar en una rama con pull request a `master`, que lanza «Calidad de código» sin desplegar; retirar las entradas que señale como "was not matched in reported errors" y fusionar. Si no se usa la rama, corregirlas en el commit siguiente al push. Una tarea no se cierra con «Calidad de código» en rojo. Solo se analiza todo en local en una máquina aislada con memoria suficiente.

### Tests

- Usar siempre PostgreSQL (`vida_testing`). Verificar la conexión efectiva y el almacenamiento de pruebas aislado. Las ejecuciones y relanzamientos permitidos no requieren confirmación del responsable (§1.2).
- Escribir tests antes o en paralelo a la implementación. Comprobar comportamiento observable; incluir casos negativos pertinentes. Para reglas críticas de seguridad o dominio, comprobar que el test falla si se elimina la restricción que protege.
- Durante el día: ejecutar solo los ficheros nuevos o directamente relacionados con el cambio (máximo 15 ficheros por ejecución). La lista de regresión del encargo es el máximo, no el mínimo. No lanzar directorios, módulos ni la suite completa en local. Tras un fallo, relanzar solo los ficheros que fallaron o los del código recién modificado; si se necesita la suite completa, solicitar el lanzamiento de la nocturna en GitHub Actions.
- Nunca ejecutar dos suites locales simultáneas (comparten la base de datos).
- Está aprobado (PD-2026-12-28-05) un script `composer test-acotado` que aplique estas mismas reglas (ficheros explícitos, 15 como máximo, sin dos ejecuciones a la vez). Cuando exista, será la única forma de lanzar tests en local; hasta entonces (encargo en `docs/instrucciones-cli/grok/2026-12-decisiones-backlog-28-dic.md`), se aplican las reglas de arriba directamente.
- Nunca ejecutar `php artisan migrate:fresh` salvo petición explícita.
- La suite completa corre cada noche en GitHub Actions (`nightly-tests.yml`).

### Auditoría de dependencias de terceros

- Los controles de calidad y seguridad sobre el código propio (Pint, PHPStan, `ui:auditar`, tests y hooks locales) nunca se omiten.
- Una vulnerabilidad preexistente en una dependencia de terceros detectada por `composer audit` o `npm audit` que no guarda relación con el código modificado en el encargo no debe bloquear el commit ni el push ordinario.
- En ese caso, Codex realiza igualmente el commit y el push de su tarea, informa al responsable del aviso en el cierre y lo registra en `BACKLOG.md` si todavía no consta, sin actualizar dependencias por su cuenta salvo encargo expreso.

## 6. Documentación y cierre

Al terminar cada tarea significativa:

1. Comprobar el impacto en la documentación viva y resolver o registrar sus actualizaciones según §6.1.
2. Añadir entrada al CHANGELOG vigente con los cambios, validaciones y referencias a las `DS-…` aplicadas y `PD-…` abiertas.
3. Registrar en `BACKLOG.md` las decisiones aplazadas o trabajos pendientes.
4. Actualizar `SESSION.md` con el estado y el siguiente paso.
5. Revisar `git diff` y `git status`.
6. Realizar commits conforme a la autorización permanente de §1.2, usando Conventional Commits. Un commit por tarea o paso lógico; añadir únicamente los ficheros autorizados, uno a uno. No usar `git add -A`, `git add .`, `git add -u` ni `git commit -a`; no incluir fuentes protegidas ni cambios del usuario ajenos a la tarea.
7. Publicar mediante push ordinario conforme a §1.2 y comprobar el CI de calidad y despliegue que corresponda. No pedir autorización adicional para cada publicación ordinaria. Si hay una restricción expresa del encargo, respetarla.

### 6.1 Documentación viva

El mantenimiento de las instrucciones de uso, administración e instalación forma parte del desarrollo, no es una tarea aislada al final de una versión. En cada encargo significativo, revisar el impacto en:

| Documento | Cuándo actualizarlo |
|---|---|
| [Manual de usuario](docs/manual-usuario/README.md) | Cambios visibles para profesionales: funciones, flujos, pantallas, nombres de acciones, permisos o resultados. Revisar también la ayuda contextual y sus enlaces cuando existan. |
| [Manual de administración funcional](docs/manual-administracion/README.md) | Cambios en la configuración de organización, centros, usuarios, roles, catálogos, capacidades o procedimientos administrativos. |
| [README de la raíz](README.md) | Cambios en requisitos, dependencias, instalación, configuración, comandos, inicialización de datos, servicios o pruebas. Revisar también sus referencias al [runbook](docs/puesta-en-produccion.md) y a los README de subdirectorios que resulten afectados. |

Actualizar solo los apartados pertinentes: no duplicar procedimientos ni especificaciones, mantener los enlaces y anclas estables de los manuales y documentar el funcionamiento comprobado, distinguiéndolo de lo todavía pendiente. Las guías y ejemplos deben ser genéricos y usar datos ficticios.

Aplicar las reglas de fuentes protegidas (§1.1): Codex registra una propuesta `PD-…` con los cambios concretos necesarios en los manuales y demás documentos bajo `docs/`, para su aprobación por el responsable y aplicación por él o ChatGPT. Las correcciones del README u otras guías no protegidas solo se efectúan directamente si entran en el alcance autorizado. Registrar en BACKLOG los cambios documentales pendientes, enlazando las PD cuando corresponda.

En el cierre, indicar en el CHANGELOG qué documentación se ha actualizado, qué propuestas o pendientes quedan (con sus referencias) o, brevemente, que se ha comprobado que el cambio no requiere actualización documental. No posponer sistemáticamente esta revisión a la publicación de la versión ni elaborar manuales a partir de funcionalidad aún no implementada.

## 7. Referencias documentales

| Documento | Cuándo consultarlo |
|---|---|
| `SESSION.md` | Al iniciar y al retomar trabajo |
| `CHANGELOG-MMYYYY.md` | Cambios y decisiones recientes |
| `BACKLOG.md` | Registro operativo único de deuda, trabajo y decisiones pendientes |
| `decisiones-sesion.md` | Decisiones de sesión relevantes y nuevas preguntas `DS-…` |
| `propuestas-docs.md` | Propuestas `PD-…` de cambio de fuentes protegidas |
| `docs/principios-vida360.md` | Principios y restricciones aplicables antes de implementar |
| `docs/decisiones-tecnicas.md` | Antes de modificar arquitectura |
| `docs/documentacion-proyecto.md` | Mapa de documentación: qué consultar, fuentes vigentes e históricas |
| `docs/design-system/SKILL.md` | Antes de trabajar en UI |
| `docs/modulo-{nombre}.md` | Antes de modificar el módulo |
| `docs/instrucciones-cli/` | Requisitos y pasos específicos |

Consultar la documentación vigente y `SESSION.md` antes de reutilizar instrucciones antiguas. No usar `CLAUDE.md` como instrucciones vigentes para Codex.
