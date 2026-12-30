# Decisiones Técnicas — VIDA 360

> **Propósito:** registro de decisiones técnicas concretas adoptadas durante el desarrollo: paquetes elegidos, convenciones de código, herramientas y criterios de uso. Complementa `principios-vida360.md` (el *por qué*) con el *qué exactamente* y el *cómo*.
>
> Cada entrada explica brevemente la decisión y, si hubo alternativas consideradas, por qué se descartaron. Las decisiones pendientes o en revisión se marcan como **[pendiente]**.
>
> **Relación con otros documentos:**
> - `principios-vida360.md` — marco conceptual y principios de diseño. Leer antes de este documento.
> - `glosario.md` — definiciones del dominio.
> - `AGENTS.md` — procedimiento y convenciones vigentes. `documentacion-proyecto.md` — mapa para localizar las fuentes documentales pertinentes (no normativo).

---

## 1. Testing

### 1.1 Framework de tests: PHPUnit (sin Pest)

**Decisión:** se usa PHPUnit nativo con el atributo `#[Test]` en lugar de Pest.

**Motivo:** el proyecto arrancó con PHPUnit y los primeros módulos implementados (Agenda) establecieron esta convención. Pest añade una capa de sintaxis que no aporta valor suficiente para justificar una migración o una base de código mixta. La legibilidad se consigue mediante nombres de método descriptivos en snake_case.

**Convención de nombres:** `snake_case` completo que describe el comportamiento esperado, sin prefijo `test_`. Ejemplo: `registra_accion_editar_con_diff_correcto_en_datos_antes_y_datos_despues`.

**Tests pendientes de implementación de servicio:** usar `$this->markTestIncomplete('Pendiente: descripción')`. No usar `$this->todo()` ni dejar el cuerpo vacío.

**Ubicación:** `Modules/{NombreModulo}/tests/Feature/` para tests de integración y comportamiento. `Modules/{NombreModulo}/tests/Unit/` para tests de lógica pura sin base de datos.

---

### 1.2 Estilo de especificación de tests en documentación

**Decisión:** las especificaciones identifican pruebas funcionales de comportamiento observable, incluidos los negativos pertinentes. Cuando incluyan firmas de métodos, se usa el estilo PHPUnit (`#[Test]`, nombres en snake_case), no Pest (`it('...')`). No se exige redactar código de test en la especificación.

**Motivo:** separar especificación funcional e implementación y mantener coherencia con el framework de tests. Ver `AGENTS.md` §5.

---

### 1.3 Estructura de cada test en documentación

Cuando la especificación enumera tests individualizados, puede usar esta estructura:

```
[bloque de código con la firma del método]
- **Dado** — estado inicial / fixtures necesarios
- **Cuando** — acción que se ejecuta
- **Entonces** — aserciones esperadas
```

La firma es opcional; si se incluye, no se escribe el cuerpo. Codex implementa o reutiliza los tests a partir del comportamiento descrito.

---

### 1.4 Rol mínimo en tests de autenticación: `consulta_basica`

**Decisión:** en tests de autenticación y rutas protegidas donde se espera el comportamiento ordinario post-login, asignar al usuario los permisos del caso, como mínimo los de `consulta_basica` si corresponde. No concederlos en pruebas de usuario sin rol, acceso denegado u otras excepciones cuya precondición sea distinta.

**Motivo:** sin rol, `destino()` en `LoginController` y la ruta `/` redirigen a `sin-rol` en lugar de `inicio`, generando falsos negativos en tests que verifican comportamiento post-login. Este patrón se consolidó durante la corrección de 17 tests fallidos (2026-06-03).

**Implementación:** en el `setUp()` de la clase de test: `PermisosSeeder + RolesSeeder` sembrados; luego `$this->usuario->assignRole('consulta_basica')`.

**Actualización (2026-11-15, fase 4):** el inicio de `consulta_basica` es ahora la búsqueda de ciudadanos (`User::destinoInicial()`). Los tests de login esperan `route('ciudadania.buscar')` y los que abren «/» siguen la redirección (`followingRedirects()`).

**Actualización (2026-11-24, R4):** el inicio lo decide `App\Support\Superficie\DestinoInicial::para()` por permisos de superficie; el de `consulta_basica` es la bandeja de citación (`route('agenda.citas.bandeja')`). `User::destinoInicial()` ya no existe. Ver `modulo-usuarios-permisos.md` §2.7 bis.

### 1.5 Suite completa de noche, en paralelo; de día, solo lo tocado (2026-11-25)

**Decisión:** la suite completa corre cada madrugada en GitHub Actions (`.github/workflows/nightly-tests.yml`, 02:00 UTC) con `php artisan test --parallel --processes=4`, sobre un PostgreSQL desechable del runner. No bloquea el despliegue. Durante el día solo se pasan los ficheros de test de lo que se ha tocado, y por la mañana se revisa la noche (`AGENTS.md` §5: límite local, negativos pertinentes y ejecución nocturna).

**Motivo:** la suite completa tardaba más de una hora en la máquina de desarrollo (un droplet de 1 núcleo y 1 GB), y un solo módulo, de 10 a 30 minutos. En fase de desarrollo se acepta que algo quede roto unas horas a cambio de no parar el trabajo.

**Implementación:** `brianium/paratest` en `require-dev`. Laravel crea una BD por proceso (`vida_testing_test_N`). Las carpetas temporales de los tests deben ser propias del proceso: `Tests\TestCase::carpetaTemporalDeTest()` (la zona de ingesta de Documentos y Prestaciones la compartían). En la máquina de desarrollo el paralelo no acelera (1 núcleo); en el runner, 4 procesos.

**Credenciales de la BD de test (2026-11-25):** usuario propio `vida_test` (dueño de `vida_testing` y con `CREATEDB` para las `vida_testing_test_N` del paralelo; sin más privilegios). Sus credenciales están en `vida/.env.testing`, que no se versiona (plantilla en `.env.testing.example`); `phpunit.xml` solo lleva conexión, host, puerto y BD. Con `APP_ENV=testing` Laravel carga `.env.testing` en lugar de `.env`. Antes `phpunit.xml`, en un repositorio público, llevaba la contraseña de `vida_user`, la de la BD compartida local/staging: se cambió ese mismo día.

---

## 2. Paquetes y librerías

### 2.1 Roles y permisos: `spatie/laravel-permission`

**Decisión:** gestión de roles y permisos atómicos mediante `spatie/laravel-permission`.

**Motivo:** estándar de facto en Laravel, maduro, licencia MIT, compatible con Laravel 11. La evaluación de permisos en tiempo real mediante `can()` es suficiente para los requisitos del proyecto. El scoping por UO se construye encima mediante Policies (no lo resuelve el paquete).

**Alternativas descartadas:** implementación propia — coste de mantenimiento injustificado para un problema bien resuelto por el ecosistema.

---

### 2.2 Jerarquía de UO: `staudenmeier/laravel-adjacency-list`

**Decisión:** jerarquía de Unidades Organizativas mediante Adjacency List con `staudenmeier/laravel-adjacency-list`.

**Motivo:** soporte nativo para consultas recursivas en Eloquent (ancestros, descendientes, profundidad) sobre una estructura `parent_id`. Correcto para jerarquías dinámicas donde los nodos cambian con frecuencia, a diferencia de Nested Sets que requiere recálculo de índices en cada inserción.

**Uso principal:** scope automático de UO en el visor de supervisión de Auditoría y en las Policies de autorización.

---

### 2.3 Cifrado en aplicación

**Decisión aplicada en Ciudadanía:** cifrado nativo de Laravel mediante casts `encrypted` para campos sensibles (entre otros, nombre, apellidos, fecha de nacimiento, dirección en texto libre, teléfono, correo y valor de identificadores). No se requiere un paquete de cifrado de modelos adicional para este mecanismo. Las claves están fuera de la base de datos. Ver `modulo-ciudadania.md` §7.1 y §4.3 de este documento.

La revisión de cobertura de todos los campos respecto al principio 4.10 sigue pendiente; constatar el mecanismo implementado no implica que todos los datos personales ya estén cifrados ni que se admitan nuevas excepciones.

---

### 2.4 Tooling de calidad de código: PHPStan + Rector + Pint

**Decisión (2026-06-03):** conjunto completo de herramientas estáticas integradas en CI.

- `nunomaduro/larastan` v3.10 + `phpstan/phpstan` v2.2 — análisis estático nivel 6.
- `phpstan-baseline.neon` — 772 errores heredados (a reducir progresivamente).
- `rector/rector` v2.4 + `driftingly/rector-laravel` v2.5 — refactoring automático.
- `pint.json` — preset laravel con reglas adicionales.
- `.github/workflows/quality.yml` — CI en cada push/PR a master.

**Nota:** `nunomaduro/larastan` está marcado como abandonado upstream; el sucesor es `larastan/larastan`. Mantener el actual hasta la próxima sesión de actualización de dependencias. (Actualizado: desde el 28 nov 2026, `larastan/larastan` 3.14 y PHPStan 2.3.7.)

**Baseline por módulo con trinquete (2026-11-29, decisión del desarrollador):** el CI llevaba en rojo desde septiembre con más de 300 errores, así que no avisaba de los nuevos. Se corrigieron los que eran fallos o código muerto, el resto se movió a `phpstan-baseline/{modulo}.neon` (los tests aparte, en `tests.neon`) y se activó `reportUnmatchedIgnoredErrors: true`. La deuda solo puede bajar: el código nuevo no entra en el baseline, el baseline no se regenera y la entrada de un error corregido se retira. Alternativas descartadas: regenerar el baseline sin triaje (enterraba fallos reales), corregirlo todo antes de volver a verde (CI en rojo varias sesiones más), bajar el nivel o hacer el job no bloqueante (esconde categorías enteras).

---

## 3. Arquitectura y convenciones de código

### 3.1 Idioma del código: español

Se aplica la regla de `AGENTS.md` §2, incluida la documentación, las excepciones exigidas por contratos externos y la prohibición de renombrados masivos.

---

### 3.2 Comentarios y PHPDoc útiles

Se aplica `AGENTS.md` §2 y el principio 4.8: documentar reglas de negocio, decisiones, efectos secundarios y restricciones no evidentes. No se exige PHPDoc rutinario que repita una firma o un cuerpo autoexplicativo.

---

### 3.3 Un único punto de creación por concepto transversal

Los conceptos transversales (auditoría, notificaciones, etc.) tienen un único punto de entrada: un servicio inyectable. Ningún componente llama directamente al modelo subyacente para crear registros de auditoría — todo pasa por `AuditService`. Esta restricción es verificable mediante test arquitectural (ver test `la_purga_es_la_unica_via_legitima_de_delete_sobre_audits` en el módulo Auditoría como ejemplo del patrón).

---

### 3.4 Módulos Laravel como unidad de organización

El código se organiza en módulos Laravel (`Modules/{Nombre}/`), cada uno con su estructura interna: `Models`, `Services`, `Http`, `database/migrations`, `database/factories`, `tests`. Los módulos no se acoplan directamente entre sí — se comunican a través de interfaces o eventos.

---

### 3.5 Factories con estados nombrados

Todas las factories de modelos con estados relevantes para los tests definen esos estados mediante métodos nombrados (`->basico()`, `->urgencia()`, `->anulado()`, etc.), no mediante arrays de atributos ad hoc en cada test. Esto centraliza la definición del estado y hace los tests más legibles.

---

### 3.6 Principio "binding encuentra, policy decide"

**Decisión (2026-06-03):** el route model binding de modelos con GlobalScopes de UO (HistoriaSocial, Apunte, etc.) se realiza **sin** el scope (`withoutGlobalScopes()`), de modo que el binding siempre resuelve el modelo. La autorización por recurso la emite la policy, no el binding. La autenticación y los controles de entrada no sustituyen esa decisión.

**Motivo:** separar la resolución del recurso de su autorización. El acceso denegado no autoriza a revelar datos del recurso; las respuestas y el enmascaramiento se rigen por la especificación de cada superficie.

**Implementación:** `Route::bind('historia', fn ($value) => HistoriaSocial::withoutGlobalScopes()->findOrFail($value))` en `IntervencionServiceProvider::boot()`.

---

### 3.7 Separación Filament / Livewire

**Filament** gestiona la capa de configuración y backoffice: catálogos, plantillas, parámetros del sistema, usuarios y permisos. **Livewire** gestiona las capas operativas: el trabajo diario de los profesionales con ciudadanos, planes, apuntes y agenda. Esta separación es estructural (ver principio 4.12).

Los modelos sensibles de ciudadanos (`HistoriaSocial`, `Apunte`, `Ciudadano`, `PlanDeIntervencion`) se gestionan exclusivamente vía Livewire, no desde Resources de Filament.

---

### 3.9 Bootstrap como único sistema de estilos y catálogo cerrado de clases

**Decisión (2026-09-28):** sustituye a la 3.8. Las superficies operativa y pública usan solo Bootstrap 5.3. Las clases propias se limitan a un catálogo cerrado (`config/ui-catalogo.php`: 47 clases al cerrar la migración, frente a unas 560 antes), cada una con su motivo. Tokens solo como variables Sass (`_bootstrap-overrides.scss`, `_vida-sass-tokens.scss`); sin `var(--color-*)`, colores literales ni estilos inline estructurales. `php artisan ui:auditar` lo comprueba y bloquea el CI. Colores de tema propios (`protected`) se añaden a los mapas de Bootstrap en `_bootstrap-vida.scss`. Filament y los PDF quedan fuera.

**Ampliación (2026-09-29):** las clases que se deciden en PHP salen de una `App\Support\Ui\FuenteClasesCss`, que declara todas las que puede devolver; el auditor las comprueba contra el CSS compilado y no admite en un atributo de clase ninguna otra interpolación. El color de un estado o tipo sale siempre del enum `Tono` (`tono()` en el enum del valor o `Tonos` del módulo): las tablas de clases no se escriben en las vistas. El catálogo queda en 39 clases.

**Motivo:** las normas anteriores se incumplían sin que nada lo detectara (botón invisible por una variable CSS inexistente, cuatro formas de pintar un mismo elemento). Ver `docs/instrucciones-cli/2026-09-bootstrap-unico.md`.

**BEM** sigue siendo la nomenclatura de las clases del catálogo.

---

### 3.8 CSS BEM para componentes operativos (sustituida por la 3.9)

**Decisión (2026-06-14):** los estilos de los paneles operativos (intervención, ciudadano, auditoría) usan nomenclatura BEM (Bloque__Elemento--Modificador) en lugar de estilos inline o clases utilitarias ad hoc.

**Ejemplos en producción:** `.acceso-fila--propio`, `.acceso-fila--sospechoso`, `.acceso-fila--anomalo` (panel de accesos al expediente); `.op-topbar`, `.topbar__user*` (layout operativo); `.ciudadano-layout`, `.hs-stats-bar`, `.hs-stat__val` (pantalla del ciudadano).

**Motivo:** los estilos inline dificultan el theming por municipio y el override en tests visuales. BEM hace los componentes reconocibles y reutilizables.

---

## 4. Base de datos

### 4.1 Inmutabilidad de registros de auditoría

La tabla `audits` no tiene operación de UPDATE ni DELETE en la capa de aplicación. La única excepción es la purga por retención ejecutada por `AuditPurgeCommand`. Ninguna migración puede añadir operaciones de modificación sobre esta tabla sin documentar la excepción aquí.

**Nota técnica (2026-06-14):** la purga usa el query builder directamente (`DB::table('audits')->where(...)->delete()`) para evitar la `LogicException` que lanza el método `delete()` de instancia del modelo `Audit`. `const UPDATED_AT = null` en el modelo.

---

### 4.2 Soft deletes como norma en entidades de dominio

Las entidades principales de dominio que admiten baja usan `SoftDeletes`. No se fuerza esta operación sobre entidades cuyo ciclo de vida prohíbe el borrado (usuarios y profesionales, §15; colectivos protegidos, `AGENTS.md` §4), ni sobre registros históricos inmutables. En producción, el borrado físico está prohibido salvo procesos específicos expresamente autorizados y documentados, como la purga por retención (§4.1); no se deriva ninguna autorización de borrado de la naturaleza auxiliar de un registro.

---

### 4.3 Búsqueda sobre campos cifrados: índices ciegos

**Decisión aplicada (B15, 4 dic 2026):** se sustituye el filtrado en PHP sobre hasta 500 registros por el índice ciego de nombres, apellidos y fecha de nacimiento (`ciudadano_tokens_busqueda`, HMAC-SHA256, clave independiente `VIDA_INDICE_BUSQUEDA_CLAVE`). Se descifran los resultados que lo requieren para su presentación y ordenación, con las reglas de visibilidad aplicables. Las reglas de normalización, prefijos, información que revelan las huellas, reindexación y límites se mantienen en `modulo-ciudadania.md` §5.5. No debe recuperarse el mecanismo temporal anterior.

---

### 4.4 Migraciones congeladas: `DB::table()` y literales

**Decisión (30 dic 2026, informe de calidad del 30 dic):** una migración tiene que hacer siempre lo mismo que hacía el día que se escribió, también en una instalación nueva que ejecute todas desde cero. Por eso las migraciones de datos usan `DB::table()` y valores literales (códigos, claves, nombres de campo), no modelos Eloquent (scopes, casts, observers y eventos pueden cambiar), constantes de seeders ni servicios de la aplicación. Leen los JSON con acceso defensivo (`?? null`), porque cada instalación puede haber cambiado sus datos.

Excepción admitida: la carga de un catálogo oficial puede seguir llamando a su servicio de carga cuando copiarlo dentro de la migración no es razonable. La migración lo dice en su PHPDoc, con el motivo.

---

## 5. Gestión del proyecto

### 5.1 Mensajes de commit

Formato vigente: **Conventional Commits**, un commit por tarea o paso lógico, con mensaje en español. Ejemplos:

```
feat(auditoria): añadir resolución de ciudadano_id
fix(agenda): corregir ámbito de slots en festivos
docs(metodologia): actualizar instrucciones de colaboración
```

La autorización de commits y publicación, y la selección explícita de ficheros, se rigen por `AGENTS.md` §6. El antiguo formato `[Módulo] ...` queda en el historial de Git.

---

### 5.2 CHANGELOG separado por mes

**Decisión (junio 2026):** a partir de julio 2026, el CHANGELOG se mantiene en archivos mensuales (`CHANGELOG-MMYYYY.md`). El archivo del mes en curso es el único que se edita activamente. Los anteriores son de solo lectura.

- `CHANGELOG-052026.md` — mayo 2026
- `CHANGELOG-062026.md` — junio 2026 (en curso)

---

## 6. Control de cambios generados por IA

El responsable del proyecto toma las decisiones; ChatGPT analiza y redacta especificaciones e instrucciones, y Codex implementa código y tests. GitHub Actions realiza las validaciones automatizadas y el despliegue; Grok realiza la auditoría independiente de seguridad y calidad. Las instrucciones permanentes de colaboración, incluidas las fuentes protegidas y los registros DS/PD, están en `AGENTS.md` §1.1 y §6. Su fin es mantener la trazabilidad sin permitir decisiones de producto o arquitectura no aprobadas.

---

### 6.1 CHANGELOG

Codex registra al final de cada tarea significativa los cambios realizados, las validaciones y las referencias a las decisiones aprobadas (`DS-…`) y propuestas documentales (`PD-…`). Las decisiones y trabajos pendientes se siguen en `BACKLOG.md`; el detalle de DS y PD está en sus registros.

**Formato:** [Keep a Changelog](https://keepachangelog.com/es/1.0.0/). Cada entrada bajo la versión o fecha correspondiente, con subsecciones `Añadido`, `Modificado`, `Corregido` según aplique.

**Propósito:** el CHANGELOG no es solo documentación histórica para futuros colaboradores — es el mecanismo principal para que el equipo sepa qué ha hecho la IA en cada sesión sin tener que auditar el diff completo. Una entrada ausente o incompleta es una señal de que algo no se ha registrado correctamente.

**Ubicación a partir de julio 2026:** `CHANGELOG-MMYYYY.md` en la raíz del repositorio (ver sección 5.2).

---

### 6.2 Registro de instrucciones a CLI

Cada conjunto de instrucciones aprobado por el responsable y enviado al agente de implementación se conserva en `docs/instrucciones-cli/`, con nombre que incluye fecha y módulo. Las instrucciones históricas se conservan; Codex no las edita. Ejemplos:

```
docs/instrucciones-cli/2026-09-citas-implementacion.md
docs/instrucciones-cli/2026-09-citas-tests.md
```

**Propósito:** tener la referencia exacta de qué se le pidió a la IA en cada ocasión. Junto con el CHANGELOG, permite reconstruir la cadena: *instrucción recibida → código generado → cambios registrados*. Si el código generado no corresponde a lo que se pidió, la discrepancia es detectable sin ambigüedad.

**Qué incluir en cada fichero:** el prompt o instrucciones tal como se enviaron, sin editar. Si hubo iteraciones o correcciones en la misma sesión, incluirlas todas en orden.

---

## 7. Anonimización y seudonimización

Fecha de decisión: 2026-05-21

Contexto: diseño de la API y de las capacidades de extracción analítica y publicación de datos abiertos.

**Decisión**

La anonimización se implementa como una capa de transformación independiente — AnonimizadorService — que actúa después del descifrado de campos sensibles y antes de serializar la respuesta o el fichero de extracción. Es transparente para el código consumidor.

Se definen tres niveles técnicos: seudonimización, generalización y k-anonimato. Su aplicación se configura mediante perfiles versionados gestionados desde el backoffice de API. Ver docs/anonimizacion.md para la especificación completa.

---

### Decisiones técnicas concretas

**Seudonimización:** alias opaco y consistente por ciudadano (CIU-{hash}). La tabla de correspondencias alias → ciudadano_id nunca sale del sistema. La reversión requiere el permiso atómico ciudadano.revelar_identidad, queda registrada en auditoría con justificación obligatoria.

**Generalización de dirección:** se mantiene a nivel de nombre de calle sin número de portal, o con rango de portales si la calle tiene suficiente densidad de población. No se degrada a barrio o distrito salvo que sea necesario para el k-anonimato. Justificación: la precisión territorial es relevante para la toma de decisiones de recursos.

**K-anonimato:** se aplica exclusivamente en jobs asíncronos de extracción, nunca en tiempo real. Valor de K configurable por perfil; K=10 por defecto para datos abiertos. El job no entrega el fichero si no supera la validación. Un job que falla la validación queda en estado error_k_anonimato y genera alerta al responsable técnico.

**Integración con cifrado existente:** los campos marcados para cifrado en los modelos (principio 4.10) son la fuente de verdad para identificar qué campos son candidatos a anonimización. No se duplica configuración.

**Perfiles versionados:** cada perfil tiene un campo version. Las extracciones registran la versión aplicada. Es posible reconstruir qué transformación se aplicó a cualquier extracción pasada.

---

### Alternativas descartadas

**Anonimización a nivel de base de datos** (vistas materializadas anonimizadas): descartada porque no permite la reversibilidad controlada del Nivel 1 ni la flexibilidad de perfiles por caso de uso.
Anonimización en el datalake (transformar los datos al llegar al datalake, no al salir de VIDA): descartada porque implica que datos personales completos viajan hasta el datalake. La transformación debe ocurrir antes de que el dato abandone el perímetro de VIDA.

---

**Decisiones pendientes**

Ver sección 8 de docs/anonimizacion.md.

---

## Sección 8 — Ubicación de los modelos de infraestructura de API

Fecha de decisión: 2026-05-21
Contexto: durante el diseño del backoffice de API surgió la pregunta de si los modelos relacionados con la gestión de clientes API y perfiles de anonimización debían vivir en un módulo nwidart (Modules/Api/) o en el núcleo de la aplicación (app/Models/Api/).

---

### Decisión
Los modelos de infraestructura de API — ClienteApi, ClienteApiScope, ClienteApiRolPermitido, PerfilAnonimizacion y sus relaciones — viven en app/Models/Api/, con sus servicios asociados en app/Services/Api/. El ApiAdminPanelProvider vive en app/Providers/Filament/, junto al AdminPanelProvider existente.

No se crea un módulo nwidart para la API.

---

### Justificación

**Naturaleza transversal, no de dominio.** Los módulos nwidart existentes (Ciudadanía, Intervención, Organización, Centros) encapsulan dominios funcionales con entidades, flujos y pantallas propios. Los modelos de API son infraestructura de integración transversal — los necesita el middleware de autenticación que se ejecuta en cada request de cualquier módulo, no un dominio funcional concreto. Esta naturaleza es análoga a User o Audit, que también viven en el núcleo por ser transversales.

**Coherencia con decisiones existentes.** El CHANGELOG documenta fricciones reales con namespaces y autoload de módulos nwidart, especialmente cuando un módulo necesita ser conocido por otros módulos o por el núcleo. Los modelos de API estarían en esa situación por definición. La misma lógica que llevó a centralizar los Resources de Filament en app/Filament/Resources/ aplica aquí.

**Simplicidad.** No hay lógica de dominio compleja que justifique el overhead de un módulo nwidart completo — provider, registro en bootstrap, estructura de carpetas duplicada. La ganancia en organización no compensa la fricción añadida.

---

### Estructura resultante

```
app/
  Models/
    Api/
      ClienteApi.php
      ClienteApiScope.php
      ClienteApiRolPermitido.php
      PerfilAnonimizacion.php
  Services/
    Api/
      AnonimizadorService.php
      GestorClientesApi.php
      ValidadorKAnonimato.php
  Filament/
    Resources/
      ApiAdmin/
        ClienteApiResource.php
        PerfilAnonimizacionResource.php
  Providers/
    Filament/
      AdminPanelProvider.php
      ApiAdminPanelProvider.php
```

---

## Sección 9 — Geocodificación y modelo canónico de dirección

Fecha de decisión: 2026-05-21

**Contexto:** el modelo de dirección en texto libre presenta limitaciones para anonimización, análisis territorial y cualquier funcionalidad futura que dependa de coordenadas. Se decide adoptar un modelo estructurado con normalización automática mediante un servicio de geocodificación desacoplado del proveedor concreto.

**Decisión**
La dirección se almacena en dos representaciones simultáneas: el texto libre original (direccion_texto, siempre conservado) y los campos estructurados extraídos por el geocoder. La normalización es best-effort y nunca bloquea el guardado.

El geocoder es un servicio de infraestructura interno — no una integración externa — con interfaz GeocodificadorInterface y adaptadores intercambiables. El proveedor activo se configura en configuracion_sistema con la clave geocoder.proveedor. Cambiar de proveedor es una operación de backoffice sin necesidad de código ni despliegue.

Ver docs/geocodificacion.md para la especificación completa.

### Decisiones técnicas concretas

**Modelo de dirección como trait.** Los campos estructurados se implementan en el trait TieneDireccion, aplicable a cualquier entidad que tenga dirección (Ciudadano, Centro, entidades futuras). No hay tabla centralizada de direcciones — son atributos de las entidades.

**Campos del modelo canónico:** direccion_texto, direccion_normalizada (boolean), tipo_via, nombre_via, tipo_numeracion (enum: numero/sin_numero/km), numero, portal, escalera, piso, puerta, codigo_postal, municipio, coordenadas_lat, coordenadas_lng, geocoder_proveedor, origen_direccion (enum: profesional/padron/geocodificacion).

**Flujo de normalización.** El observer DireccionObserver invoca el geocoder al guardar con timeout de 3 segundos. Si falla, guarda solo direccion_texto con direccion_normalizada = false y encola un job de reintento. El job NormalizarDireccionJob procesa pendientes en cola de baja prioridad con backoff exponencial.

**Prioridad de fuentes.** Las direcciones procedentes del padrón llegan ya estructuradas y no pasan por el geocoder — origen_direccion = padron. El geocoder solo actúa sobre direcciones introducidas manualmente.

**Geocoder mock para v1.** El adaptador MockGeocodificador implementa un parser de texto libre con reglas para extraer tipo de vía, nombre y número, más coordenadas aleatorias dentro del bbox de Madrid (lat: 40.31–40.53, lng: -3.83– -3.52). Permite desarrollar y testear toda la lógica dependiente de coordenadas sin servicios externos. Ver docs/geocodificacion.md, sección 5.

**Actualización (2026-11-25): el simulador, solo en los tests; geocodificador local con el callejero oficial.** El simulador inventaba la sección censal y daba por normalizada cualquier dirección, de modo que la asignación de centro por domicilio habría decidido con datos falsos sin que nada lo indicara. Fuera de los tests el adaptador por defecto es `ninguno` (sin normalizar). El proveedor real será un geocodificador local sobre el callejero oficial del Ayuntamiento de Madrid (datos abiertos, CC BY 4.0), con autocompletado del domicilio: ninguna dirección de una persona sale de VIDA. Se descartan Google y Nominatim público por privacidad y por sus condiciones de uso. Ver `docs/instrucciones-cli/2026-11-callejero-madrid.md`.

**Actualización (2026-11-25): geocodificador `callejero` en servicio.** Fuente: conjunto 200075 de datos.madrid.es (fichero mensual de numeraciones, el único abierto con la sección censal), copiado en `callejero_portales` por `callejero:importar` (semanal). El adaptador solo normaliza cuando el texto casa con un único número del callejero; las erratas se deciden por distancia de edición, no por similitud de trigramas, porque los trigramas eligen la vía equivocada entre nombres parecidos (Mayro → Mayo y no Mayor). Lo ambiguo, inexistente o de otro municipio queda sin normalizar: mejor un caso pendiente que una asignación de centro equivocada. En el alta y la ficha el domicilio se elige en un autocompletado (origen `callejero`, ya normalizado); el texto libre queda como alternativa. Se activa con `geocoder.proveedor = callejero` cuando el callejero está importado (migración `2026_11_25_100004`). El simulador sigue solo en los tests.

---

## Sección 10 — Auditoría: modelo `Audit` inmutable e `AuditService` como punto único

Fecha de decisión: 2026-06-14

**Contexto:** implementación completa del módulo Auditoría. Decisiones de diseño que no estaban cubiertas por los principios generales.

### Decisiones concretas

**`Audit` como modelo inmutable.** `update()` y `delete()` por instancia lanzan `LogicException`. La purga usa el query builder directamente para evitar esta excepción. `const UPDATED_AT = null`.

**`AuditService::contextoBase()` usa `request()->path()` en lugar de `request()->hasSession()`.** En el entorno de test con PHPUnit, la sesión no está iniciada aunque el request sea HTTP real. `path()` es siempre accesible.

**`getCiudadanoId()` en modelos con scopes de UO usa `withoutGlobalScopes()`.** Los modelos Apunte, PlanDeIntervencion, Valoracion y Entrevista tienen AmbitoUoScope activo. La resolución de ciudadano_id para auditoría es una operación interna del sistema, no un acceso de datos de usuario, y debe funcionar independientemente del contexto de UO del usuario autenticado.

**El supervisor de auditoría requiere adscripción al árbol de UOs (comportamiento más restrictivo).** Cualquier usuario con rol `supervision` puede ver accesos a expedientes, pero solo los de su subtree de UO. Más seguro que el comportamiento anterior (supervision veía todos los accesos).

**Actualización (2026-11-25):** en el backoffice (`AuditResource`) la supervisión vuelve a ver la auditoría de accesos de todo el sistema, por decisión del desarrollador; el filtro por UO además fallaba por una errata. La pantalla operativa Supervisión → Accesos sigue limitada al ámbito del supervisor. Ver `modulo-auditoria.md` §6.

**`uoSubtreeIds()` devuelve `array`, no `Collection`.** Por ello se usa `in_array()` en vez de `->contains()` en las verificaciones de auditoría.

---

## Sección 11 — CI/CD: deploy sin estado local corrupto

Fecha de decisión: 2026-06-12

**Contexto:** bug en producción donde `view:cache` reportaba éxito pero servía compiled views desactualizadas.

### Decisiones concretas

**`git fetch origin && git reset --hard origin/master`** en lugar de `git pull origin master` para evitar fallos por cambios locales en el servidor (artefactos de npm build generados por `www-data`).

**`set -e` al inicio del script de deploy.** Abortar ante cualquier error en lugar de continuar silenciosamente.

**`php artisan optimize:clear` antes de `config:cache / route:cache / view:cache`.** Elimina archivos corruptos o inaccesibles de deploys anteriores.

**`chown/chmod` sobre `storage/` y `bootstrap/cache/` antes de los comandos `artisan`.** Garantiza que el usuario de despliegue (`jupiter`) pueda escribir en directorios donde `www-data` puede haber generado archivos en requests previas.

---

## Sección 12 — Documentos: un único logotipo por organización

Fecha de decisión: 2026-09-24

**Contexto:** `EstiloInforme.logo_cabecera` (por UO, con herencia jerárquica) pedía una ruta de fichero escrita a mano en el formulario de Filament, sin ningún control de subida. Además, la aplicación ya tenía un logotipo de identidad visual configurable (`organizacion_configuracion` clave `logo_path`, subido desde Sistema → Configuración → «Identidad visual», usado hoy en el sidebar operativo de Intervención y Supervisión).

**Decisión:** de momento se asume que cada organización que despliega VIDA 360 tiene un único logotipo, reutilizado tanto en la identidad visual de la aplicación (sidebar) como en la cabecera de los informes PDF generados. Se elimina la duplicidad: no se gestiona un logo distinto por UO.

**Implementación:**
- El logotipo se sigue gestionando en un único sitio: Sistema → Configuración → «Identidad visual» (`ConfiguracionOrganizacionResource\Pages\ListConfiguracion`), clave `logo_path` en `organizacion_configuracion`.
- `Modules\Organizacion\Models\Configuracion::logoPathAbsoluto()` resuelve la ruta absoluta en disco (no la URL pública que usa `logoUrl()` para el navegador) porque dompdf necesita una ruta de fichero real para incrustar la imagen, no una URL.
- `ServicioGeneracionPDF::generarBorrador()` sobreescribe siempre `estilo['logo_cabecera']` con `Configuracion::logoPathAbsoluto()`, ignorando el valor que devuelva `ResolverEstiloInforme` para ese campo.
- El campo `logo_cabecera` de `EstiloInforme` (columna `estilos_informe.logo_cabecera` y su resolución jerárquica en `ResolverEstiloInforme`) **no se elimina del esquema ni del resolver** — se deja de exponer en el formulario de `EstiloInformeResource` por ser una ruta manual sin utilidad real, pero el código y los tests de herencia jerárquica sobre ese campo se mantienen intactos por si en el futuro se necesita volver a un logo por UO. Revisar esta decisión si esa necesidad aparece.

**Alternativas descartadas:** añadir un tipo `archivo` con `FileUpload` al CRUD genérico de `ConfiguracionOrganizacionResource` (clave/valor arbitrarios) para un segundo logo específico de informes — descartada porque duplicaría el logotipo ya existente y contradice la premisa de «un único logo».

**Nota técnica:** el `FileUpload` de identidad visual acepta SVG (correcto para el sidebar, renderizado por el navegador). El soporte de SVG en dompdf es limitado — si un logo SVG no se renderiza bien en el PDF, es un problema conocido de dompdf, no un bug de esta implementación. Recomendar PNG/JPG si el logo debe aparecer en informes.

---

## Sección 13 — Usuarios: `SoftDeletes` en `users` (antes no lo tenía)

Fecha de decisión: 2026-09-24

> **Sustituida el 2026-11-13 por la Sección 15** (RN-20: los usuarios y profesionales no se borran, ni siquiera con borrado lógico). Se conserva como historia.

**Contexto (bug reportado):** borrar un usuario desde `UsuarioResource` en Filament lanzaba `Illuminate\Database\QueryException`. Causa: `App\Models\User` no usaba `SoftDeletes`, así que `DeleteAction` (que llama a `$record->delete()`) intentaba un `DELETE` físico sobre `users`; en cuanto el usuario tenía una fila en `usuario_uo` (FK `usuario_id` con `onDelete('restrict')`, ver migración `create_usuario_uo_rol_table`), la BD rechazaba el borrado. El principio 4.2 (soft deletes como norma en entidades de dominio) ya cubría `users` conceptualmente — de hecho `docs/modulo-usuarios-permisos.md` §4.2 nunca listó `deleted_at` en el esquema de `usuarios`, así que esto era una omisión de implementación, no una decisión deliberada de no aplicarlo.

**Decisión:** `User` usa `SoftDeletes` como el resto de entidades de dominio. `DeleteAction::make()` en `UsuarioResource` no cambia — con `SoftDeletes` en el modelo, ya hace soft delete automáticamente (mismo patrón que `ProfesionalResource`, que tampoco tiene lógica especial de borrado).

**Implementación:**
- Migración `add_deleted_at_to_users_table` — añade `deleted_at` (no se edita la migración original `0001_01_01_000000_create_users_table.php`: el pasado es inmutable, principio 4.2).
- `User` — trait `SoftDeletes` + `@property Carbon|null $deleted_at`.
- **Efecto colateral encontrado y corregido en la misma sesión:** el índice único `users_email_unique` era un índice único normal, así que el email de un usuario con soft delete quedaba bloqueado para siempre — crear una cuenta nueva con ese email fallaba con `UniqueConstraintViolationException` aunque la cuenta original estuviera desactivada. Migración `make_users_email_unique_index_exclude_soft_deleted` sustituye el índice por uno parcial de PostgreSQL (`CREATE UNIQUE INDEX ... WHERE deleted_at IS NULL`), y `UsuarioResource` pasa `modifyRuleUsing: fn (Unique $rule) => $rule->whereNull('deleted_at')` a la validación `unique()` del campo email para que coincida con el comportamiento de la BD.

**No se ha tocado:** ninguna otra tabla ni relación de `User`. No hay cascada de soft delete hacia `usuario_uo`/`usuario_rol`/roles de Spatie — esas filas se conservan tal cual (es exactamente lo que se pretende: el historial de adscripciones y roles de un usuario borrado sigue siendo consultable). No se ha añadido `TrashedFilter`/`RestoreAction`/`ForceDeleteAction` en Filament: ningún otro resource del proyecto los tiene tampoco (patrón existente, no una omisión).

**Bug pre-existente detectado durante la verificación, no corregido (fuera de alcance de este cambio):** `User::booted()` sobreescribe incondicionalmente `$user->name = $user->email` en el hook `creating`, incluso cuando se pasa un `name` explícito. Esto hace fallar `TF-AUTH-16` y `TF-AUTH-17` (`tests/Feature/Auth/AutenticacionTest.php`), que esperan que el nombre completo del usuario aparezca en la UI. Confirmado reproducible en `master` sin ninguno de los cambios de esta sesión. Anotado en `BACKLOG.md`.

---

## Sección 14 — Dependencias del sistema de la custodia

Fecha: 2026-11-11

**Contexto:** la tubería de entrada de documentos (`IngestaDocumentoService`) depende de binarios y servicios del sistema operativo, no de paquetes de Composer. Tras una actualización del sistema en el servidor de pruebas, AppArmor dejó de permitir a `qpdf` y `gs` leer la zona temporal y la subida de PDF falló sin dejar causa en el log (se tardó una hora en verlo). Desde el 2026-11-11 la causa queda registrada (`FalloHerramientaExterna`, ver `docs/modulo-documentos.md` §3), pero las dependencias tienen que estar documentadas y revisarse.

**Dependencias** (rutas configurables en `config/documentos.php`, claves `binarios.*`):

| Dependencia | Para qué | Paquete (Ubuntu) |
|---|---|---|
| `qpdf` | Saber si un PDF pide contraseña; forma expandida para buscar contenido activo | `qpdf` |
| `gs` (Ghostscript) | Saneado a PDF/A-2b, recompresión y medición de tinta (`inkcov`) | `ghostscript` |
| `pdfinfo` | Número de páginas | `poppler-utils` |
| `pdfsig` | Firma de informes (fase 5): comprobar que el PDF subido tiene una firma íntegra y leer su titular | `poppler-utils` |
| `pdftotext` | Firma de informes (fase 5): buscar el identificador del informe y la marca de borrador en el PDF subido | `poppler-utils` |
| `soffice` (LibreOffice headless) | Conversión de ODT y DOCX a PDF | `libreoffice-writer-nogui` |
| Imagick | Conversión de JPEG, PNG y HEIC a PDF | `php8.5-imagick` (con la política de ImageMagick que limita memoria y área) |
| clamd (ClamAV) | Antivirus por socket (`binarios.clamd_socket`) | `clamav-daemon` |

**AppArmor en el servidor de pruebas:** Ubuntu confina `qpdf` y `gs`. Sus perfiles no dejan leer la zona temporal de ingesta (`storage/app/tmp/ingesta/{uuid}/original`, sin extensión). Hay reglas locales con esta línea exacta en `/etc/apparmor.d/local/qpdf` y en `/etc/apparmor.d/local/gs`:

```
/var/www/vida-project/vida/storage/app/tmp/** rwk,
```

Tras editarlas: `sudo apparmor_parser -r /etc/apparmor.d/qpdf /etc/apparmor.d/gs`. En la máquina de desarrollo las reglas cubren también `storage/framework/testing/**` y `storage/app/tmp/**` del repositorio local.

**Revisión obligatoria tras cada actualización del sistema** (`apt upgrade`, cambio de versión de Ubuntu o de los paquetes de arriba): una actualización puede cambiar los perfiles de AppArmor o los binarios. Prueba rápida en staging: subir desde la ficha de un ciudadano **un PDF y una imagen**. Si alguno falla con «No se ha podido procesar el PDF» o «No se ha podido convertir el fichero», buscar `FalloHerramientaExterna` en `storage/logs/laravel.log`: el registro trae el binario, el código de salida y la salida de error (p. ej. `Permission denied`). Comprobar también `sudo aa-status` y `systemctl status clamav-daemon`.

---

## Sección 15 — Usuarios y profesionales: sin borrado; desactivación y salida de centro

Fecha de decisión: 2026-11-13 (addenda D5 de Tipo de Centro, RN-20 a RN-23 de `docs/modulo-tipo-centro.md`)

**Decisión:** `User` y `Profesional` no se borran. `delete()` y `forceDelete()` lanzan `LogicException`, los recursos de Filament no ofrecen borrado (`canDelete()` y `canDeleteAny()` falsos) y la acción «Desactivar» (`App\Filament\Acciones\DesactivarAction`, también en Mi equipo) los sustituye. Las adscripciones (`UsuarioUo`) tampoco se borran: se cierran con fecha de fin.

- **Desactivar un usuario** (`users.desactivado_en`, `desactivado_por_id`): no puede iniciar sesión, cierra sus adscripciones vigentes y conserva sus registros. El proveedor de autenticación `eloquent_activos` (`AppServiceProvider`, `config/auth.php`) excluye a los desactivados: vale para el login, la sesión abierta, «recordarme» y Filament.
- **Desactivar un profesional**: `activo = false` y `fecha_fin`; si tiene cuenta, se desactiva antes.
- **Salida de un centro (RN-21):** cerrar la adscripción a la UO de un centro exige que el profesional no tenga casos de referencia vigentes en él ni citas confirmadas desde hoy en sus slots de ese centro. Lo comprueba el modelo `UsuarioUo` al adelantar la fecha de fin (cualquier camino, también el repeater de Filament) con `SalidaCentroService::exigirSalidaLibre()`; el rechazo (`SalidaCentroBloqueada`) trae el recuento por centro y los enlaces a «Repartir casos» y a la gestión de ausencias. Desactivar exige lo mismo en todos los centros (RN-22). Al cerrarse, los perfiles horarios del profesional en ese centro se cierran: si no, seguiría entrando en el sorteo y el reparto.
- **El caso es del centro (RN-23):** `asignaciones_profesional.centro_id` es obligatorio. La migración `2026_11_13_100002` rellenó las 474 filas anteriores a la asignación por centro con el centro de la UO de su historia; sin centro indicado, `AsignacionProfesional` toma el de la UO de la historia.

**Datos anteriores:** las 13 cuentas y 6 profesionales con `deleted_at` (todos de prueba) se dejan como están, por decisión del desarrollador: el trait `SoftDeletes` se conserva solo para que sigan ocultos, y el índice único parcial del email no cambia.


---

## Sección 16 — Permisos: `RolesSeeder` aditivo; documentos: vías de acceso de otros módulos

Fecha de decisión: 2026-11-15 (fase 4, `docs/instrucciones-cli/2026-11-fase4-consulta-basica.md`)

**`RolesSeeder` es aditivo.** Antes sincronizaba (`syncPermissions`): re-ejecutarlo quitaba a cada rol lo que se hubiera configurado en el backoffice. Ahora solo añade los permisos que faltan (TF-CBA-29). Retirar un permiso de un rol se hace con una migración de datos, como la que quitó `plan.leer` a `supervision` en la fase 3. En la BD compartida los permisos nuevos los añade siempre una migración (`2026_11_15_100004`, `2026_11_15_130001`), porque los seeders no se ejecutan al desplegar.

**Documentos: contrato `AccesoDocumentoAdicional`.** `DocumentoPolicy` decide la lectura por tres vías: carpeta completa (`documento.ver_carpeta`), propios del día (`documento.gestionar_propios`) y las que aportan otros módulos implementando `Modules\Documentos\Contracts\AccesoDocumentoAdicional`, registradas con la etiqueta `DocumentoPolicy::ETIQUETA_ACCESOS`. Así Documentos no conoce a Prestaciones (principio 3.4 de este documento): Prestaciones registra `AccesoDocumentosTramitacion` (tramitación lee los documentos de las personas cuyas solicitudes tramita). Toda vía nueva de lectura de documentos se añade así, no en la policy.

---

## Sección 17 — Firma de informes: PDF firmado externamente, `pdfsig` y AutoFirma preparada

Fecha de decisión: 2026-11-16 (fase 5, `docs/instrucciones-cli/2026-11-fase5-informes.md`; F5-1 y F5-2 confirmadas por el desarrollador)

**Dos formas de firmar (F5-1).** (a) **Activa:** el autor descarga el «PDF para firmar» (el PDF final sin marca de borrador y con «Ref. INF-000123» en el pie de cada página), lo firma con su certificado fuera de VIDA (AutoFirma de escritorio u otra herramienta PAdES) y lo sube en el paso «Firma» del asistente. (b) **Preparada e inactiva:** AutoFirma integrada desde el navegador, tras el contrato `FirmadorInforme` (`FirmaAutoFirma`), activable con `DOCUMENTOS_AUTOFIRMA_ACTIVA=true` cuando se haya probado en puestos reales.

**Validación mínima (F5-2).** `ValidadorFirmaPdf` exige al menos una firma íntegra según `pdfsig`, el mismo número de páginas que el PDF para firmar generado en ese momento y el identificador del informe en todas las páginas, sin la marca de borrador. Guarda el titular del certificado (`informes.firmante_certificado`). **No** valida la cadena de confianza (CRL/OCSP) ni extrae el número de colegiado: pendiente (BACKLOG). `pdfsig` y `pdftotext` se ejecutan con `LC_ALL=C` (se interpreta su salida en inglés). El aviso `NSS_Init failed: security library: bad database` de `pdfsig` es inocuo: verifica la integridad sin base de datos NSS.

**El PDF firmado no se reescribe.** Entra en la custodia por el canal `generado` (sin conversión, saneado PDF/A ni recompresión, que invalidarían la firma). TF-INF-15 comprueba que el fichero custodiado es byte a byte el subido y que `pdfsig` lo sigue dando por íntegro.

**`pdfsig` en el servidor.** Es del paquete `poppler-utils` (el mismo que `pdfinfo`), instalado en local y en staging (la misma máquina). A 2026-11-16 ningún perfil de AppArmor lo confina, a diferencia de `qpdf` y `gs` (sección 14). Los ficheros de trabajo van a `storage/app/tmp/firma/{uuid}` (0700/0600) y se borran al terminar. Si una actualización lo confinara, el síntoma es «No se ha podido comprobar la firma del PDF» y `FalloHerramientaExterna` con `pdfsig` en `storage/logs/laravel.log`; la solución es una regla local como las de `qpdf` y `gs`.

**Tests sin dependencias externas.** `FirmadorSimulado` (`Modules/Documentos/tests/Support`) firma PAdES `adbe.pkcs7.detached` en PHP: actualización incremental con diccionario de firma, campo invisible y `/AcroForm`, y CMS con `openssl_cms_sign` sobre un certificado autofirmado generado en el test (no se versionan certificados). Pensado para los PDF de dompdf (xref clásica).

**Cómo probar AutoFirma integrada antes de activarla:**
1. En un puesto con AutoFirma instalada (versión 1.8 o posterior) y un certificado de empleado público (o uno de pruebas de la FNMT) en el almacén del sistema o del navegador.
2. Copiar el cliente JavaScript de AutoFirma (`autoscript.js`, del paquete de integración del Gobierno de España) en `vida/public/vendor/autofirma/autoscript.js`. No se carga desde CDN.
3. Poner `DOCUMENTOS_AUTOFIRMA_ACTIVA=true` en el `.env` del entorno de pruebas y `php artisan config:cache`.
4. Redactar un informe, ir a «Firma» y pulsar «Firmar con AutoFirma». El navegador descarga el PDF para firmar, llama a `AutoScript.sign(…, 'SHA256withRSA', 'PAdES', 'signatureSubFilter=ETSI.CAdES.detached', …)` y envía el resultado en base64 a `NuevoInformeWizard::firmarConAutoFirma()`, que pasa la misma validación que la subida.
5. Comprobar el informe firmado (`metodo_firma = autofirma_certificado_empleado_publico`), el titular guardado y que el PDF de la carpeta se abre con la firma válida en un lector PDF.
6. Si funciona en los puestos reales, activar en staging y después en producción. Mientras esté inactiva, el botón no se muestra y el endpoint responde 403 (TF-INF-19).


---

## Sección 18 — Procesos en segundo plano en el servidor: planificador por cron y cola con PM2

Fecha de decisión: 2026-11-16

**Contexto:** el servidor de staging (que es también el de desarrollo local, sección 17) no tenía ninguna entrada de cron para `schedule:run`: ni en `/etc/cron.d` ni en el crontab de `www-data` ni en el de `jupiter`. Las tareas programadas no se ejecutaban nunca, aunque la cola sí: `queue:work` corría bajo PM2. Nada de esto figuraba en el repositorio. A 2026-11-16 el planificador registra siete tareas (`php artisan schedule:list`): `EscalarAlertasVencidasJob` (cada 15 min), `expedientes:consultar` (cada hora), `denominaciones:aplicar` (00:10), `audit:purge` (03:00), `CitaCierreJob` (19:45, lunes a viernes), `SlotExpirationJob` (20:00) y `agenda:publicar-cuadrantes` (día 20, 02:30).

### Decisiones concretas

**El planificador se lanza desde el crontab de `jupiter`**, el usuario de despliegue y el mismo con el que corre la cola:

```
* * * * * cd /var/www/vida-project/vida && php artisan schedule:run >> /dev/null 2>&1
```

No se usa `www-data`, porque haría falta sudo y la cola ya corre como `jupiter`. No hay problema de permisos entre usuarios: caché, sesiones y cola están en Redis (`CACHE_STORE`, `SESSION_DRIVER` y `QUEUE_CONNECTION=redis`), así que `withoutOverlapping` y los bloqueos no escriben ficheros, y `storage/logs/laravel.log` es escribible por el grupo `www-data`.

**La cola corre con PM2 como `jupiter`** (`php artisan queue:work --sleep=3 --tries=3`). El servicio systemd `pm2-jupiter` está habilitado y la recupera tras un reinicio. Las tareas `$schedule->job(...)` solo encolan en Redis: sin el worker, el cron por sí solo no ejecuta los jobs.

**Comprobación tras montar o migrar un servidor:** `crontab -l` (como `jupiter`) debe mostrar la línea de arriba; `ps aux | grep queue:work` debe mostrar el worker; `php artisan schedule:list` lista las tareas y su próxima ejecución.

**El despliegue reinicia el worker.** El script de `.github/workflows/ci.yml` termina con `php artisan queue:restart`: el worker acaba el job en curso, sale y PM2 lo relanza con el código nuevo. Sin esto, los jobs seguían ejecutándose con el código cargado al arrancar. La señal se guarda en la caché (Redis), que comparten la web y el worker.

**Producción (bloqueantes de la 1.0, fase 7, 7 dic 2026).** El cron y el worker van en la configuración del servidor, con los ficheros de ejemplo de `deploy/`: `/etc/cron.d/vida` lanza `schedule:run` cada minuto como `www-data`, y `vida-queue.service` (systemd) el worker como `www-data`, con `Restart=always` y `--max-time=3600`. El despliegue sigue terminando con `queue:restart`. En producción todo corre como `www-data`, también los comandos de artisan que se lanzan a mano (`sudo -u www-data`). Staging sigue con el crontab y PM2 de `jupiter` hasta que se decida migrarlo.

**Vigilancia.** `sistema:vigilar` comprueba cada hora el latido del planificador (tarea `sistema:latido` de cada minuto, en la caché), los trabajos fallidos, la antigüedad del callejero (más de 40 días), clamd (`PING`), que qpdf y gs leen un PDF mínimo en la zona temporal de ingesta, el espacio en disco (menos del 10 %) y los centros activos sin la configuración mínima de agenda (tipo de slot de citas en su tipo, horario vigente, algún perfil horario). Lo lanza cron.d **fuera del planificador**, porque desde dentro no podría avisar de que el planificador está parado. Avisa a cada `adm_sistema` en VIDA, una vez por fallo mientras siga igual (los trabajos fallidos, otra vez si aparece uno nuevo), y deja el fallo en el log. El correo de la vigilancia espera a B1. Procedimiento en `docs/puesta-en-produccion.md`.


---

## Sección 19 — Datos de la persona, explotación analítica, memorias e intercambio con otras administraciones

Fecha de decisión: 2026-11-26

**Contexto:** VIDA recoge datos sociodemográficos (estudios, ingresos, país de origen…) y datos de valoración que hay que explotar estadísticamente, publicar en memorias e informes y reportar a otras administraciones (HSU, Comunidad de Madrid, Estado) con catálogos mucho más extensos, heredados de SIUSS. Se buscaba hacerlo sin convertir la captura en una tarea burocrática para el profesional y sin perder la comparabilidad histórica (principio 4.3).

**Principio rector:** VIDA guarda hechos con fecha. Toda interpretación (deflactores, umbrales, tramos de clasificación, equivalencias con catálogos externos, codificaciones oficiales) es una capa derivada y versionada fuera del dato, que se puede rehacer y aplicar hacia atrás sin tocar lo registrado.

### 19.1 Ficha sociodemográfica de la persona

**Decisión:** los datos sociodemográficos son una ficha configurable más (`TipoFicha`), no una tabla con formulario fijo. Con fines estadísticos no tienen lógica de negocio, así que quedan del lado configurable de la frontera de `modulo-intervencion.md` §4.3. Ficha y campos voluntarios, desacoplados de las prestaciones.

**Desarrollos necesarios:**
- **Catálogos extensos y versionados.** Se amplía `catalogos_sistema` (o una tabla hermana si el volumen lo aconseja) con vigencia (`vigente_desde`, `vigente_hasta`), agrupaciones opcionales (continente, UE/no UE…) y equivalencias con sistemas externos (`codigo_hsu`…). Los catálogos oficiales (países ISO/INE, estudios CNED/ISCED…) se cargan por importación, no a mano. Siguen siendo valores descriptivos (principio 4.2): ninguna lógica de negocio los referencia por nombre.
- **Nuevo tipo de campo «selector de catálogo»** en el Builder de `TipoFicha`: el schema guarda la referencia al grupo de catálogo y la ficha guarda la clave, no la etiqueta. Selector con búsqueda.
- **Ficha vinculada a la persona.** Hoy `fichas` cuelga de `historia_id`/valoración. La ficha de persona debe poder existir sin Historia Social abierta (acogida, CIAM, `consulta_basica`).

**Criterios:**
- No se duplican en la ficha los datos que ya están en la ficha del ciudadano (fecha de nacimiento, sexo…). La exportación los cruza desde allí.
- Las magnitudes se guardan como dato bruto, nunca como tramo. Ingresos: neto mensual, número de pagas y **fecha de referencia del ingreso** (distinta de la de grabación).
- Un dato solo pasa a tabla fija si llega a tener consecuencias de negocio, e incluso entonces puede seguir en la ficha, referenciado por su `campo_id`.

**Comprobado (2026-11-26):** `campo_id` se genera desde la etiqueta solo cuando el campo es nuevo (`TipoFichaResource::dehydrateStateUsing`). Renombrar la etiqueta no lo cambia. De esa estabilidad depende toda la explotación histórica.

**Hecho (26 y 27 nov 2026, `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`):** catálogos versionados en la propia `catalogos_sistema` cargados desde fuentes oficiales (`comun.pais`, `comun.nivel_estudios`, `comun.situacion_laboral`, `comun.idioma`); tipo de campo `catalogo`; `tipo_fichas.codigo`; fichas de la persona (`uso = persona`, `fichas.ciudadano_id`, `no_contesta`), sin Historia Social y sin apunte, con permisos propios; cifrado de `datos` y `notas` de todas las fichas; tarjeta en la ficha del ciudadano y ficha inicial «Datos sociodemográficos». Aplazado: claves especiales de país de la OACI, `equivalencias.ine` y `hsu`, y la lógica condicional (BACKLOG).

**Ampliación aprobada (2026-12-29, DS-2026-12-29-02; pendiente de implementación):** `comun.idioma` mantiene las lenguas vivas seleccionadas por ISO 639-1 y 639-2 (clave 639-1 si existe, si no 639-2 terminológico), e incorpora las lenguas de signos vivas identificadas mediante una fuente oficial verificable, con clave ISO 639-3 cuando no tengan una de las anteriores. Conservar las claves existentes, las equivalencias y las garantías de carga/versionado. No incorporar por esta decisión todas las lenguas orales con código únicamente ISO 639-3. Aplicar el flujo de fuentes oficiales y la regla de etiquetas existente (preferencia por nombres acreditados en español; si faltan, nombre de referencia con indicador de idioma de la etiqueta).

**[pendiente]** Las opciones de los campos `select` se guardan como texto plano (`normalizarOpcionesParaSchema`), y ese texto es a la vez etiqueta y valor guardado. Corregir la redacción de una opción cambia el valor de las fichas nuevas y rompe las series. Hay que separar código estable y etiqueta, o tratar los selects con valor analítico como selectores de catálogo.

### 19.2 Exportación a la capa analítica (BigQuery / Power BI)

**Decisión:** una única exportación genérica para todas las fichas (sociodemográficas y de valoración), en modelo en estrella:
- **Tabla de hechos en formato largo:** una fila por ficha × campo (`valor_codigo`, `valor_num`, `valor_texto`), con fecha, centro, UO y el alias seudonimizado de la persona. En las fichas de valoración, además, historia, valoración, tipo de valoración y estado. Se genera desde `fichas.datos` (`jsonb_each`) y **no cambia aunque los schemas evolucionen**.
- **Dimensiones:** catálogos (clave → etiqueta y agrupaciones) y campos (generada a partir de los schemas y de los `schema_snapshot`, con los campos retirados marcados).
- **Vistas pivotadas en BigQuery** para los usos frecuentes («situación vigente por persona», «situación a fecha X»).

**Criterios:**
- Solo fichas completadas.
- No se exportan `notas` ni campos de texto libre.
- Se distingue «no aplica» (campo oculto por la lógica condicional) de «no contestado».
- Escalas: puntuación total y nivel, y opcionalmente cada ítem. Selección múltiple: una fila por valor.
- Marca de exportable por tipo de ficha o por campo.
- Los datos salen siempre por el `AnonimizadorService` (sección 7, principio 4.17), dentro del perímetro de VIDA.

**Análisis histórico.** Tablas de referencia versionadas en la capa analítica, nunca en VIDA:
- IPC del INE (índice de la Comunidad de Madrid) para pasar a euros constantes, aplicado sobre la fecha de referencia del ingreso.
- Indicadores de referencia: IPREM, SMI, umbral de pobreza.
- Tramos de clasificación con vigencia: permiten aplicar la clasificación vigente en cada momento o la actual a todo el periodo.
- Equivalencias entre versiones de un catálogo cuando una clasificación se rehace.
- Composición de la unidad de convivencia a cada fecha, para calcular ingresos por unidad de consumo (escala OCDE modificada).

### 19.3 Memorias e informes

**Decisión:** tres capas separadas.
1. **Catálogo de indicadores.** Cada indicador tiene una definición única (qué cuenta, personas únicas o atenciones, fechas, fuente), de modo que la memoria del Área y la de una unidad dan la misma cifra para el mismo indicador. Desagregación por sexo por defecto en todo indicador de personas (principio 4.13).
2. **Cierre del dato.** Las cifras de una memoria se calculan sobre una foto congelada a fecha de cierre y versionada. Como VIDA admite correcciones posteriores, sin esa foto la cifra publicada no sería reproducible.
3. **Presentación.** Power BI produce los bloques de datos: informes paginados con parámetros de programa, UO (con sus descendientes) y periodo, empezando por la «ficha de programa» de la memoria anual (programa, población, objetivo, personas atendidas por sexo, indicadores de proceso y resultado, fuente). Se exportan a Word y se incorporan al documento, que redacta cada unidad. Una generación automática del documento completo (plantilla .docx rellenada desde BigQuery) queda como evolución posible, fuera de Power BI.

**Criterios:**
- Las tablas publicadas suprimen o agrupan las celdas con muy pocos casos (control de difusión de agregados, distinto de la anonimización de microdatos).
- La IA puede redactar borradores del comentario de los datos, siempre sobre cifras cerradas y con revisión humana (principio 3.10).
- Licencias: con Power BI Pro hay informes paginados con exportación a Word, pero la exportación programática (API `exportToFile`, Power Automate) exige Premium/Fabric. Comprobar la licencia municipal antes de diseñar informes.

La integración o sustitución de los cuadros de mando existentes (BI-CIVIS y otros) queda fuera de esta decisión.

### 19.4 Intercambio con otras administraciones (HSU, SIUSS, reporte autonómico y estatal)

**Decisión:** VIDA mantiene su modelo simplificado, orientado al profesional. La correspondencia con los catálogos extensos de otras administraciones se resuelve en una **capa de traducción por destino**, dentro de la «válvula con filtro» de salida (principio 3.9). Cada destino tiene su propio juego de equivalencias y reglas sobre los mismos datos.

**Tres tipos de traducción:**
1. **Equivalencias directas** entre datos estructurados (prestaciones, catálogos, tipos de plan): tablas versionadas y deterministas. La equivalencia HSU de las prestaciones ya está en su definición.
2. **Derivaciones por reglas** que combinan varios datos estructurados: reglas en código, con tests y versionadas.
3. **Clasificación de contenido libre** (problemáticas, necesidades, demandas): con IA.

**Criterios para la IA (principios 3.10 y 3.11):**
- Propone, no decide en silencio. Preferente: sugerir el código en el momento del registro para que el profesional lo confirme. En lotes: umbral de confianza y cola de revisión.
- Cada código guarda su procedencia (regla, IA o persona, con versión y fecha) y nunca sobrescribe el dato original.
- Evaluación contra casos etiquetados por profesionales e indicadores de calidad (porcentaje sin mapear, porcentaje corregido).
- Modelo bajo control municipal (contrato, ENS), con seudonimización previa.
- **[pendiente]** Encaje con el Reglamento europeo de IA, sobre todo si la codificación llegara a influir en el acceso a prestaciones.

**Paso previo cuando se aborde:** análisis de huecos que cruce cada variable de reporte obligatorio con lo que captura VIDA y la clasifique como directa, derivable, solo en texto libre o inexistente. Para las inexistentes: campo ligero en una ficha configurable o reporte como «no consta».

**Fuera de esta decisión:** la definición concreta de parámetros de clasificación (tramos de ingresos y similares).

---

## Sección 20 — Núcleo genérico y configuración municipal

**Decisión (14–15 dic 2026):** separar la instalación general de los datos y la configuración propios del municipio. La instalación general no crea UO, centros, tipos o prestaciones municipales; el administrador inicial se crea explícitamente con `vida:crear-admin`.

Cada paquete municipal reside en `vida/database/municipios/<slug>/`; contiene su manifiesto `municipio.yaml`, configuración estructural en YAML y datos oficiales en CSV. Se incorpora explícitamente mediante `vida:municipio:cargar <slug>`. La carga es idempotente: crea lo que falta y lista diferencias sin sobrescribir registros existentes. La actualización selectiva por hash queda en BACKLOG (DS-2026-12-14-15).

El diseño aprobado exige que Madrid llegue también a desarrollo solo mediante su paquete (DS-2026-12-14-16). Su retirada completa de `DatabaseSeeder` está pendiente de implementación; no describirla como completada. Los ejemplos organizativos de Madrid no son requisitos del núcleo. Ver `principios-vida360.md` §1 y `seeders.md` para el procedimiento y BACKLOG para el trabajo pendiente.

**Decisión (22 dic 2026):** la tercera capa se gestiona mediante un único mecanismo de mundos, con carga incremental por defecto y reemplazo global desde una instantánea limpia, sin cambiar las capas inferiores. El contrato funcional, las operaciones de administración y las garantías se especifican en [mundos.md](mundos.md); la implementación se realizará por fases. No se presupone que los mecanismos históricos de reset ya estén retirados.
