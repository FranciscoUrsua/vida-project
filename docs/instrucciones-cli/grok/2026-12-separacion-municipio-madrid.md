# Instrucciones CLI — Separar lo de Madrid del núcleo: instalación general sin datos municipales, paquete municipal `municipios/madrid/` con sus comandos de validar y cargar, mundos que declaran su paquete y fuera el `28079` del código

**Origen:** auditoría de dependencias de Madrid del 2026-12-14 (Grok, solo lectura, sobre `master` en `90ad876b`; 46 hallazgos: 9 «bloquea otro municipio», 22 «molesta», 15 «cosmético»). Francisco decidió el 14 dic el diseño de instalación en tres pasos (abajo) y pidió el 14 dic «prepara estas instrucciones». Sus palabras: lo específico de la ciudad y lo general están mezclados; **todo lo específico tiene que pasar por configuración**; VIDA360 tiene que poder usarlo otro municipio.
**Estado:** listo para aplicar **después** de la tarea 1 de `docs/instrucciones-cli/grok/2026-12-correcciones-informes-11-14.md` (ver «Cuándo y en qué orden»). Medido sobre `master` en `90ad876b` (14 dic). Las líneas de abajo son de ese commit; las tareas 1 a 14 de la instrucción del 11 al 14 dic y las del 9 y 10 dic moverán algunas. Si algo se ha movido o el código no dice lo que aquí se afirma, **para y abre una `DS-…`**.
**Actualización (14 dic 2026):** Francisco contestó las tres preguntas que habían quedado abiertas sobre el paquete de Madrid (centros y UO, identidad del responsable del tratamiento y configuración del CIAM). Están en «Decisiones de Francisco sobre el paquete de Madrid (14 dic 2026)», debajo del diseño; las tareas 2.1 a 2.7, 2.9, 4.1 y la lista de `DS-…` ya las recogen.
**Segunda actualización (14 dic 2026, tarde):** Francisco revisó el borrador de UO y centros que preparó ZXBot y lo aprobó con ajustes (D1 a D4 de abajo). Los datos están en **`docs/referencia/madrid/`** y **sustituyen a «solo lo que ya hay en el repositorio»** en las tareas 2.1 y 2.3. Cambios: hay un tipo de centro nuevo (tarea 2.10, `TF-MUN-26`); el **CIAM Puente de Vallecas abre oficialmente el 15 dic 2026 y el resto de CIAM, previsiblemente en abril**, así que solo ese está en el paquete; los **Espacios de Igualdad quedan fuera** (los sustituirán los CIAM) y, **confirmado por Francisco el 14 dic, también los 3 Puntos Municipales del Observatorio Regional de VG**, que están a extinguir igual que ellos (el paquete tiene 290 centros, 5 de tipo `centro_vg`); el «Departamento de Atención Primaria» existe, debajo de la SG de Servicios Sociales y Emergencia Social.
**Tercera actualización (15 dic 2026):** Francisco dio la RPT del Área (30.09.2026) y sus reglas para la estructura (D5, abajo). El dataset de `docs/referencia/madrid/` pasa de 61 a **97 UO** (101 antes de que Francisco confirmara, el mismo 15 dic, que salen 4 Departamentos de apoyo a la gestión): Coordinación General, 6 DG, 9 SG, 7 Servicios y 30 Departamentos del Área, con **el código numérico de la RPT como identificador** (la UO se reconoce por código, no por nombre; el nombre solo es transitorio para lo que ya existe en staging). Hay **dos tipos de UO nuevos** (`coordinacion` y `servicio`, tarea 2.11) y 114 centros cambian de UO. Las tareas 2.1 y 2.3 ya lo recogen; **lo que Claude CLI copió en la fase 2 está desactualizado y hay que volver a copiarlo (tarea 2.11)**.
**Cuándo y en qué orden:**
- **Esta instrucción presupone hecha la tarea 1 de `2026-12-correcciones-informes-11-14.md`** (contraseñas fuera del repositorio): el comando `vida:crear-admin`, el servicio `CredencialesDemo` con `credenciales-demo.json` (ignorado por git) y su plantilla `credenciales-demo.example.json`, los constructores de mundos que se niegan en producción a nivel de servicio y `DemoWorldsPage` oculta e inaccesible en producción. **No empieces la fase 1 si esa tarea no está cerrada** (comprueba que `vida:crear-admin` existe y que `UsuariosSeeder` ya no). Si está a medias, termínala primero.
- **Esta instrucción corrige un punto de aquella tarea 1.** Su «Arquitectura objetivo», punto 1, dice que los datos de Madrid (callejero, demarcaciones, prestaciones, UO…) son de los seeders base. Con el diseño decidido el 14 dic **dejan de serlo**: pasan al paquete municipal. Mientras no empieces la fase 1, vale lo que dice aquella tarea; a partir de la fase 1, vale esto. Todo lo demás de aquella tarea (contraseñas, `vida:crear-admin`, producción) **sigue igual y no se toca aquí**.
- Las tareas 2 a 14 de `2026-12-correcciones-informes-11-14.md` no dependen de esta instrucción ni esta de ellas, salvo la tarea 8 (`SinLogicaEspecificaTest` recorre el código): si ya está hecha, el escáner de la tarea 3.8 de aquí **reutiliza su recorrido de ficheros**; si no, escribe el tuyo y no los fusiones ahora.
- Las fases van **en orden** (1 → 2 → 3 → 4). **Cada fase deja `master` funcionando**: instalación limpia sin errores, staging intacto, CI en verde. No empieces una fase con la anterior a medias.
- **Números de test.** Prefijo nuevo **`TF-MUN`** («municipio»: separación entre el núcleo y los paquetes municipales), `TF-MUN-01` a `TF-MUN-26` (`24` y `25` añadidos el 14 dic con las decisiones D1 y D3, y `26` el mismo día con el tipo de centro de los Centros Municipales de Mayores). Comprobado al 14 dic: `TF-MUN` no se usaba en ningún otro fichero del repositorio. No chocan con los reservados por las instrucciones anteriores (`TF-AUT-17` a `25`, `TF-QC-32` y `33`, `TF-BLQ-63` y `64`, `TF-CIE-41` a `43`, `TF-CON-48` a `60`, `TF-PFE-36` a `40`, `TF-PAD-33` y `34`, `TF-ENC-41`). Los tests existentes que se adaptan conservan su número (`TF-ASG-01`, etc.).
**Quién aplica qué:** Claude CLI toca código de aplicación (`vida/app`, `vida/Modules/*/app`, vistas, `vida/config`, `vida/routes`), seeders, migraciones nuevas, mundos de demo, el paquete `vida/database/municipios/`, tests y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md` ni `docs/` (el gancho lo impide), **tampoco `docs/referencia/`**: lo que tenga que ir allí va como `PD-…` en `propuestas-docs.md` (apartado «Documentación» al final), y las dudas como `DS-…` en `decisiones-sesion.md`, con la pregunta literal y las opciones; la respuesta la registra Francisco.
**Fuera de este encargo:**
- **No se ejecuta nada contra staging** ni contra ningún servidor: ni `vida:municipio:cargar`, ni migraciones, ni recargas. Lo que haya que lanzar allí lo dice el runbook (`PD-…`) y lo lanza Francisco.
- La recarga limpia de los datos de staging (tarea 1 del 11 al 14 dic) es de Francisco.
- Lo que ya cubren PHPStan, Pint y Rector.

## El diseño decidido por Francisco (14 dic)

1. **Seeders generales** (`DatosInicialesSeeder`): lo común a cualquier despliegue de VIDA360 y nada más. El único usuario es el `adm_sistema` inicial, que se crea con `vida:crear-admin` pidiendo la contraseña (tarea 1 del 11 al 14 dic). **No crean tipos de centro, centros, zonas geográficas (distritos, barrios, secciones), UO ni parámetros de configuración con valores de un municipio.**
2. **Paquete municipal**: todo lo de un municipio, cargado desde ficheros de datos versionados en `vida/database/municipios/<slug>/`:
   - `municipio.yaml`: manifiesto con el slug, el nombre, el código INE (5 dígitos), la versión del paquete, la identidad de la entidad (abajo), los módulos de datos y su orden, los adaptadores que usa (geocodificador, importador del callejero, conector del padrón) y las fuentes con su licencia;
   - **YAML para la estructura**: tipos de centro, UO, cargos, tipos de plan, configuración, servicios de emergencia (el SAMUR Social), tipos de consentimiento;
   - **CSV para los datos oficiales**: distritos, barrios, secciones censales, prestaciones;
   - comandos `vida:municipio:validar <slug>` y `vida:municipio:cargar <slug>`, que **se ejecutan de forma explícita, nunca por defecto** (ni desde `DatosInicialesSeeder`, ni desde una migración, ni desde `DatabaseSeeder`), y que son **idempotentes**: crean lo que falte **sin pisar lo que el administrador haya editado**.
3. **Mundos** (demo, formación, pruebas): siguen en YAML (`vida/database/seeders/worlds/`), **solo fuera de producción**, en modo `reset` o `aditivo` según su configuración (como hoy). Las contraseñas, del fichero local de la tarea 1 del 11 al 14 dic. **Cada mundo declara el paquete municipal que necesita y se niega a cargar si ese paquete no está cargado** (`demo_ciam` necesita `madrid`).

**Identidad del municipio, por configuración.** El nombre de la entidad (`nombre_organizacion`, ya existe), el nombre del municipio (ciudad del pie «Madrid, {fecha}» de los consentimientos y localidad del geocodificador), el código INE, el responsable del tratamiento y el delegado de protección de datos. Hoy las claves `municipio` y `provincia` existen (`Modules/Organizacion/database/seeders/ConfiguracionSeeder.php` L35 y L41) **pero no se leen en ningún sitio** (comprobado: en `app/`, `Modules/*/app`, `config` y `resources` solo se lee `nombre_organizacion`). Aquí `municipio` pasa a usarse y `provincia` se sustituye por `codigo_ine` (tarea 2.6).

**Decisiones de Francisco sobre el paquete de Madrid (14 dic 2026).** Tres preguntas que esta instrucción dejaba abiertas como `DS-…` quedaron contestadas el 14 dic. **Ya no se abren esas `DS-…`**: se aplica lo decidido.

- **D1 — Centros y UO de Madrid, en el paquete.** Francisco: «Los centros concretos de Madrid deberían ir en el paquete, junto a todas las UO (ahora solo hay unas pocas). Habría que preparar esos datos.»
  - El paquete lleva **los centros y el árbol completo de UO de Madrid**, en YAML o CSV (`organizacion/uo.yaml` y `centros/centros.yaml`, o sus equivalentes `.csv`), y **el cargador crea las UO y los centros**, incluido «CIAM Puente de Vallecas». Los consentimientos del CIAM ya no dependen de que alguien dé de alta el centro a mano.
  - **De dónde salen los datos (actualizado el 14 dic, tarde):** ZXBot preparó el dataset a partir de fuentes oficiales (datos.madrid.es, organigrama y RPT del Ayuntamiento) y Francisco lo revisó. Está en **`docs/referencia/madrid/`** (con su README: fuentes, criterios de mapeo, recuentos, dudas y validador). Claude CLI lo **copia** a `vida/database/municipios/madrid/`; ya no pone «solo lo que hay en el repositorio». El paquete sigue siendo **parcial** (`parcial: true`): faltan el resto de CIAM y los centros que no están en las fuentes (los departamentos internos del Área, con SAMUR Social como UO, entraron el 15 dic: D5).
- **Respuestas de Francisco a ese borrador (14 dic, tarde):**
  - **D1 — CIAM.** «El CIAM Puente de Vallecas empieza a funcionar oficialmente mañana. De momento, con llamarlo así es suficiente. El resto de CIAM previsiblemente empezará a funcionar en abril.» Solo «CIAM Puente de Vallecas» (15 dic 2026) está en el paquete; el resto se añadirá cuando abran.
  - **D2 — Espacios de Igualdad y Centros Municipales de Mayores.** «Los espacios de igualdad van a ser sustituidos por los CIAM. Se pueden dejar fuera de momento. Para los CMM, que dependen de los distritos, sí hay que crear un tipo de centro.» Los Espacios de Igualdad quedan fuera; el 14 dic, más tarde, Francisco añadió: «Sí, los 3 puntos del observatorio son a extinguir como los espacios de igualdad. No merece la pena modelarlos porque si VIDA se pone en producción será como herramienta para los CIAM» (también fuera: están en `docs/referencia/madrid/centros/excluidos.yaml`); los 94 CMM llevan el tipo nuevo `centro_mayores` (tarea 2.10).
  - **D3 — «CSS Arganzuela» y Atención Primaria.** «El CSS Arganzuela era una prueba, se puede ignorar. El Departamento de Atención Primaria, por el contrario, sí existe (queda debajo de la SG de Servicios Sociales).»
  - **D4 — Dónde.** Los datos van a `docs/referencia/madrid/`.
  - **Claude CLI no inventa centros ni UO.** Un paquete **parcial** (menos centros o UO de los reales, o con un centro que un consentimiento nombra y todavía no está) **es válido**: el validador lo acepta y avisa, no falla.
- **D5 — Estructura del Área, de la RPT (15 dic 2026).** Francisco adjuntó la RPT del Área (30.09.2026, 88 páginas; contiene nombres de personas, por eso no está en el repo: solo un extracto de líneas de unidad en `docs/referencia/madrid/fuentes/`). Sus reglas, ya aplicadas en el dataset y explicadas en su README:
  - **Niveles:** Área (10000040) → Coordinación General (10215893) → DG → SG → Servicios → Departamentos. Fuera la Delegación y la Secretaría General Técnica. **El identificador es el código de 8 dígitos del principio de la línea de la RPT; el `DEP:` (`CO_nnnn` o antiguo) se ignora.** Se deja de reconocer las UO por nombre.
  - **La jerarquía es el orden del documento:** cada página nueva de DG empieza una DG nueva; un Servicio contiene lo que le sigue hasta otro Servicio o una SG/DG; un Departamento antes de cualquier Servicio cuelga de la SG. Solo cuentan SG, Servicios y Departamentos (Secciones, Unidades, Negociados y Divisiones, incluso con Adjunto a Departamento o Jefe de División como primer puesto, no). Los Departamentos sin jefatura (Adjunto, Técnico, Consultor) entran: no importa el titular ni el nivel.
  - **Los Servicios de Coordinación Jurídico Administrativa (5, con y sin guion) no entran en VIDA:** son apoyo a la gestión de la SG y de ellos no depende ningún centro ni servicio. Sus Departamentos claramente de apoyo (jurídico, asuntos generales, contratación) tampoco; los demás se recuelgan de la SG y quedan marcados `pendiente_verificar` para que Francisco los confirme. En la SG de Servicios Sociales y Emergencia Social (10207500), «muy desordenada», todos los Departamentos cuelgan de la SG.
  - **Atención Primaria:** el Departamento que coordina los CSS es el **10002059**, «Departamento de Coordinación y Programación de la Atención Social Primaria». Sustituye a la UO provisional `MAD-UO-PROV-ATENCION-PRIMARIA` (el repo lo llama «Departamento de Atención Primaria»: `alias_repo`).
  - **CIAM:** dependen de la DG de Igualdad y contra la VG (10215895): se elimina la UO provisional del CIAM y el «CIAM Puente de Vallecas» cuelga de la DG. Los CIAM cubren competencias de las dos SG (Igualdad y Diversidad, y Prevención y Atención frente a la VG) y hoy las dos subdirectoras llevan el proyecto; es previsible que la RPT cambie y esto con ella.
  - **Centros:** los CSS y los CMM siguen en el Departamento de Servicios Sociales de su distrito; los que colgaban de una SG pasan al Departamento de la RPT que corresponde por competencia si está claro, y si no se quedan en la SG (criterio por centro en su `nota` y en el README).
- **D2 — Responsable del tratamiento y delegado de protección de datos.** Francisco: «Es complejo. Principalmente es la Directora General de Servicios Sociales, de la que depende Atención Social Primaria. Pero cada Dirección General es responsable de los datos que maneja. Y la complejidad viene de que en VIDA personas de diferentes direcciones generales operan con los mismos datos. Esto es algo pendiente de resolver en el Ayuntamiento, probablemente colocando a la Coordinadora General como responsable de los datos de las Direcciones Generales que dependen de ella, pero ni siquiera es una decisión ya tomada. De momento, y como estamos en fase de desarrollo, pruebas y demo, podemos poner algo genérico como "Dirección General responsable del tratamiento" y "Delegado de Protección de Datos", sin concretar.»
  - Mientras dure la fase de desarrollo, pruebas y demo, el paquete pone esos **textos genéricos**, en **claves de configuración del paquete municipal** (`responsable_tratamiento` y `delegado_proteccion_datos`) que se cambian en el backoffice o en el paquete **sin tocar código**.
- **D3 — La configuración del CIAM es dato de producción de Madrid.** Francisco: «CIAM es dato de Madrid, es uno de los servicios que se prestan. Sucede que es el primero que se va a demostrar porque es un servicio nuevo que se lanza en los próximos meses, por eso tiene un detalle mucho más elaborado que otros, que ni siquiera hemos mencionado hasta ahora.»
  - `ConfiguracionCiamSeeder` y lo relacionado pasan al paquete de Madrid **como dato de producción**: se cargan con `vida:municipio:cargar madrid` también con `APP_ENV=production`, y para esa parte desaparece `SoloFueraDeProduccion` (tarea 2.9).
  - Los demás servicios de Madrid aún no están modelados: **el diseño no trata el CIAM como un caso especial**. Lo del CIAM es la **configuración de un servicio** de Madrid, con su tipo de centro, sus prestaciones, escalas, fichas y tipos de plan, y la de otro servicio entrará en el paquete con el mismo formato.

**El CIAM ya es configuración en la lógica.** En el repositorio CIAM es «Centro Integral de Atención a la Mujer» (`CatalogosSistemaSeeder.php` L86). La app no tiene ningún `if` por el código `ciam`: se rige por `inscripcion_libre` (`ConfiguracionEfectivaCentro.php` L71, L455, L467), `intervencion_comunitaria` (L212) y `admite_entrada_directa` (`PlanDeIntervencionService.php` L101, `TiposPlanAbribles.php` L47). **No hay que inventar capacidades nuevas para el CIAM**: lo que hay que hacer es sacar sus **nombres y datos** de Madrid al paquete (p. ej. las constantes de `Modules/Centro/app/Support/MigracionTipoCentro.php`).

Lee primero:

- `CLAUDE.md` §1.2 (fuentes protegidas), §2 «PHPDoc y comentarios» y «Tests» (máximo de 15 ficheros de test por ejecución).
- `docs/principios-vida360.md` §3.1 y §3.5 (sin valores de negocio en el código) y `docs/puesta-en-produccion.md` §7 a §9 (lo que hoy carga `DatosInicialesSeeder` y el criterio RB1).
- `docs/instrucciones-cli/2026-12-runbook-datos-iniciales.md` (norma RB1: «cada seeder solo crea lo que falta»), `docs/instrucciones-cli/2026-09-demo-ciam-aditivo.md` (mundos aditivos) y `docs/instrucciones-cli/2026-11-callejero-madrid.md`.
- La tarea 1 de `docs/instrucciones-cli/grok/2026-12-correcciones-informes-11-14.md` entera.
- `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md` (cómo se abre una `DS-…` y una `PD-…`).

## Regla

1. **Sin cambio de conducta en una instalación de Madrid**, salvo lo declarado. Una instalación limpia con `DatosInicialesSeeder` + el paquete de Madrid tiene **los mismos datos que hoy** con `DatosInicialesSeeder` (test de equivalencia, tarea 2.4), con las diferencias que esta instrucción declara una a una. Staging no pierde ni cambia ningún dato.
2. **Lo que cambia a propósito**, y solo eso: `DatosInicialesSeeder` deja de cargar datos de Madrid; las migraciones dejan de cargar datos municipales en una base nueva; los fallos silenciosos de los seeders municipales pasan a fallar con un mensaje (tarea 1.4); los mundos se niegan sin su paquete; el planificador deja de descargar el callejero de Madrid en instalaciones que no lo usan.
3. **Cada fase deja `master` funcionando.** Al cerrar cada fase: `migrate:fresh` + `DatosInicialesSeeder` sin errores en una base vacía; los tests en verde; el run de «Calidad de código» en verde. Si para cerrar una fase hubiera que dejar algo roto «hasta la siguiente», **para y abre una `DS-…`**.
4. **Una migración ya aplicada en staging no se borra ni se renombra.** Solo se toca el cuerpo de `2026_09_30_100003` (tarea 1.2) y el de `2026_11_12_100004` para congelar sus constantes (tarea 2.8), por las razones que se dan allí. No se crea ninguna migración que borre datos de Madrid de una instalación existente.
5. **Nada municipal nuevo en el núcleo.** Lo que sea de Madrid va a `vida/database/municipios/madrid/` (datos) o a `vida/app/Municipios/Madrid/` (código de sus adaptadores: importador del callejero, conector del padrón). El núcleo solo conoce interfaces, la configuración y el paquete cargado.
6. **Los valores de negocio no se fijan en el código.** Si hace falta un valor municipal que nadie ha dado, es una `DS-…`; no lo inventes.
7. **Comentarios y PHPDoc: regla de `CLAUDE.md` §2** desde el primer commit. Al mover una clase o un fichero, sus comentarios dejan de decir «de Madrid» si ya no lo son, y lo dicen si lo son.
8. **Tests:** Dado/Cuando/Entonces, con el **negativo comprobado** (rompe a propósito la protección y el test tiene que fallar; pega en el CHANGELOG qué rompiste). Máximo 15 ficheros de test por ejecución; las suites completas las corre el CI.
9. **Un commit por paso** (CLAUDE.md §4). Lo compartido va en commit propio y antes de quien lo usa. No se añaden entradas a `vida/phpstan-baseline/`.

## Paso 0 — Comprobar antes de tocar nada

```
git pull --rebase origin master
gh run list --workflow quality.yml --limit 1
```

- El último run de «Calidad de código» tiene que estar en verde.
- La tarea 1 de `2026-12-correcciones-informes-11-14.md` tiene que estar cerrada (`vida:crear-admin` existe, `UsuariosSeeder` no, `TF-AUT-20` a `25` en verde).
- **Mide el estado de hoy** con una base vacía, `migrate:fresh` + `DatosInicialesSeeder`, y apunta en el CHANGELOG los recuentos: distritos, barrios, secciones censales, tipos de centro (y su configuración y siglas), tipos de plan, prestaciones, categorías, servicios de emergencia, UO, cargos, claves de configuración y sus valores, tipos de consentimiento. Guarda además una **instantánea normalizada** (sin `id` ni marcas de tiempo; por código o clave) en `vida/tests/fixtures/municipios/instantanea-madrid-90ad876b.json` (o el SHA en el que midas). Es la referencia del test de equivalencia de la tarea 2.4: **mídela antes del primer cambio**.

Si algo de esto falla, para.

## Orden de trabajo y commits

| Fase | # | Gravedad | Tarea | Hallazgos |
|---|---|---|---|---|
| 1 | 1.1 | **Alta** | `MadridSeeder` provisional y explícito con todo lo municipal del camino general | — |
| 1 | 1.2 | **Alta** | La migración territorial sin efecto en instalaciones nuevas | TER-1 |
| 1 | 1.3 | **Alta** | Los 7 seeders mixtos y los 2 municipales fuera de `DatosInicialesSeeder` | ORG-1, ORG-2, ORG-5, TER-2, CIAM-1, CIAM-3, PRE-4, PRE-5 |
| 1 | 1.4 | Media | Fallos silenciosos: avisan o fallan | PRE-5, PRE-6, C.1 a C.3 y C.5 |
| 1 | 1.5 | Media | La Guía de prestaciones fuera de `docs/` | PRE-1 |
| 2 | 2.1 | **Alta** | Estructura del paquete y manifiesto `municipio.yaml` | TER-2, PRE-2, CIAM-2, CIAM-7, ORG-5 |
| 2 | 2.2 | **Alta** | `vida:municipio:validar` | PRE-2 |
| 2 | 2.3 | **Alta** | `vida:municipio:cargar` (idempotente, explícito) y `vida:municipio:estado` | — |
| 2 | 2.4 | **Alta** | Equivalencia con hoy y retirada del `MadridSeeder` provisional | — |
| 2 | 2.5 | Media | Transición de staging: el paquete se da por aplicado sin tocar nada | — |
| 2 | 2.6 | Media | Identidad del municipio en configuración y merge tags | ORG-1, LEG-1 |
| 2 | 2.7 | Media | Los mundos declaran su paquete y referencian por código | TER-15, PRE-7, ORG-3, CIAM-4 (`DemoWorldBuilder` L103) |
| 2 | 2.8 | **Alta** | `MigracionTipoCentro` sin datos de Madrid | CIAM-4 |
| 2 | 2.9 | **Alta** | La configuración del CIAM, al paquete de Madrid como dato de producción | CIAM-5 |
| 2 | 2.10 | Media | Tipo de centro nuevo «Centro Municipal de Mayores» (`centro_mayores`) | — |
| 3 | 3.1 | **Alta** | `SeccionCensal`: el prefijo INE, de la configuración | TER-4 |
| 3 | 3.2 | **Alta** | `CargaUnidadesTerritoriales` con columnas del proyecto | TER-3 |
| 3 | 3.3 | **Alta** | Importador del callejero: interfaz y la implementación de Madrid en su sitio | TER-6 |
| 3 | 3.4 | **Alta** | Geocodificador por municipio | TER-7 |
| 3 | 3.5 | **Alta** | `ParserDireccion`: el código postal de la provincia configurada | TER-8 |
| 3 | 3.6 | Media | `callejero:importar` solo si el municipio tiene callejero | TER-9, TER-11 |
| 3 | 3.7 | Baja | Textos «callejero de Madrid» | TER-14 |
| 3 | 3.8 | Media | Test de arquitectura: nada de Madrid fuera del paquete | E.11 de la auditoría |
| 4 | 4.2 a 4.9 | Baja | Hallazgos molestos y cosméticos restantes (4.1 pasa a 2.9) | ver fase 4 |
| — | — | — | Documentación: `PD-…` | OTR-2 y los `docs/` citados |

Al final hay una tabla con los 46 hallazgos y la tarea que los cubre.

---

# Fase 1 — Los datos municipales fuera de las migraciones y del seeder general

**Objetivo de la fase.** Al terminarla, `migrate:fresh` + `DatosInicialesSeeder` en una base vacía no crea **ningún** dato de Madrid. Lo que se saca no se pierde: se agrupa en un seeder **provisional** y **explícito**, `Database\Seeders\Municipios\MadridSeeder`, que la fase 2 sustituye por el paquete. Así cada paso deja `master` funcionando: Madrid sigue pudiendo instalarse (`DatosInicialesSeeder` y después `MadridSeeder`), y staging no nota nada porque ya tiene esos datos.

## Tarea 1.1 — `MadridSeeder` provisional y explícito

**Qué hacer.** Crea `vida/database/seeders/Municipios/MadridSeeder.php`, que llama, **en el orden en que hoy los llama `DatosInicialesSeeder`**, a lo municipal que las tareas 1.2 y 1.3 sacan del camino general. Reglas:

- **No lo llama nadie por defecto**: ni `DatosInicialesSeeder`, ni `DatabaseSeeder`, ni una migración. Se lanza con `db:seed --class='Database\Seeders\Municipios\MadridSeeder'`.
- **Funciona en producción**: son datos de producción de Madrid, no datos de demo (no lleva `SoloFueraDeProduccion`).
- Su PHPDoc dice en dos líneas que es provisional y que lo sustituye `vida:municipio:cargar madrid` (tarea 2.4).
- **Tests que necesitan el territorio o los tipos de centro de Madrid.** Hoy varios tests se apoyan en que la migración `2026_09_30_100003` deja cargados los distritos, barrios y secciones de Madrid en cualquier base migrada (p. ej. `Modules/Centro/tests/Concerns/AsignacionTestSetup.php` L138–L139: `Distrito::where('codigo', '01')->firstOrFail()`; `UnidadesTerritorialesTest`, `AmbitoCoberturaTest`, `AmbitoTerritorialInterfazTest`, `AsignacionCentroTest`, `AmbitoTerritorialTest`, `GeocodificacionCodigosTest`). Crea un trait de test `Tests\Concerns\ConDatosMunicipioMadrid` que siembre lo que necesiten (en esta fase, con `MadridSeeder` o solo su parte territorial; en la fase 2, con el cargador) y úsalo en esos tests. **Busca todos**: `rg -l "Distrito::|SeccionCensal::|Barrio::|TipoCentro::where\('codigo'" vida/tests vida/Modules/*/tests`. Los asertos no cambian.

Sin test nuevo en esta tarea: la red son `TF-MUN-01` y `02` (tarea 1.3).

## Tarea 1.2 — La migración territorial sin efecto en instalaciones nuevas (TER-1, bloquea)

**Qué pasa hoy.** `Modules/Organizacion/database/migrations/2026_09_30_100003_cargar_unidades_territoriales.php` L25–L34: si la tabla `distritos` está vacía, ejecuta `DistritosSeeder` (21 distritos de Madrid) y después `CargaUnidadesTerritoriales::cargarBarrios()` y `cargarSecciones()` (todos los de Madrid). Es una migración de datos: corre en cada `migrate` de cualquier instalación, antes de cualquier seeder. Su `down()` (L42–L46) borra barrios y secciones.

**Cómo se trata una migración que ya está aplicada en staging.** Laravel apunta en la tabla `migrations` el **nombre** del fichero, no su contenido, y no vuelve a ejecutar una migración apuntada. Por eso:

- **No la borres ni la renombres**: `migrate:status` en staging la daría por huérfana y un `migrate:rollback` que llegara hasta ella fallaría.
- **Vacía su cuerpo**: `up()` no hace nada, y su PHPDoc (dos o tres líneas) dice que desde esta fecha la carga territorial es del paquete municipal (`vida:municipio:cargar`) y que se deja vacía, y no se borra, porque ya está aplicada en las instalaciones existentes.
- **`down()` tampoco hace nada**: los barrios y secciones ya no son de esta migración, así que deshacerla no debe borrarlos (hoy los borra).
- En **staging** no pasa nada: la migración ya está apuntada y sus datos siguen ahí. En una **instalación nueva** se apunta sin cargar nada.
- **No crees otra migración** que borre los datos territoriales de las instalaciones existentes.

**Las otras migraciones de datos que cita la auditoría** (`2026_09_30_100010`, `Modules/Intervencion/…/2026_11_14_100002`, `2026_12_01_200002`, que actúan sobre el tipo `ciam`; CIAM-7) **no se tocan**: en una base nueva no encuentran el tipo `ciam` y no hacen nada, y en staging ya están aplicadas. Lo que hacían lo trae el paquete (tarea 2.1). `2026_11_25_100004_activa_geocodificador_callejero` tampoco: en una base nueva no hay callejero al migrar (TER-11, tarea 3.6). Las generales (`cargar_catalogos_oficiales`, `crea_version_1_de_la_encuesta`, `siembra_ficha_sociodemografica`, `create_areas_encargo_tables`, `permisos_y_catalogos_comunitaria`, `fase5_informes_firma_y_piso`) no son municipales: no se tocan.

**Test `TF-MUN-03`** (`tests/Feature/Municipios/InstalacionGeneralTest.php`): (a) en una base vacía, `migrate:fresh` sin seeders deja `distritos`, `barrios` y `secciones_censales` vacías **[negativo: con el código actual hay 21 distritos]**; (b) con datos territoriales ya cargados, ejecutar el `up()` y el `down()` de `2026_09_30_100003` no cambia ni borra nada.

## Tarea 1.3 — Los seeders mixtos y municipales fuera de `DatosInicialesSeeder`

**Qué pasa hoy.** `database/seeders/DatosInicialesSeeder.php` L34–L68 llama a 25 seeders: 16 generales, 7 mixtos y 2 municipales. Qué se queda y qué se va:

| Seeder (orden en `DatosInicialesSeeder`) | Qué se queda en el general | Qué va a `MadridSeeder` |
|---|---|---|
| `OrganizacionSeeder` (L39) → `ConfiguracionSeeder` | Las **claves** `nombre_organizacion` y `municipio` con valor vacío (las descripciones, igual); la clave nueva `codigo_ine`, vacía (tarea 2.6) | Los **valores** «Ayuntamiento de Madrid», «Madrid» (ORG-1); `codigo_ine` = `28079` |
| → `ColectivosProtegidosSeeder` | Todo (`menores`, `vvg`: conceptos legales nacionales). Corrige la cabecera que dice «basados en Madrid» (ORG-6) | — |
| → `ServiciosEmergenciaSeeder` | — | Todo: el SAMUR Social (ORG-5). La tabla y el recurso de Filament siguen en el núcleo |
| → `DistritosSeeder`, `UnidadesTerritorialesSeeder` | — | Todo (TER-2) |
| `TiposUnidadOrganizativaSeeder` (L40) | Todo: es vocabulario del organigrama, editable (ORG-3, cosmético; ver tarea 4.6) | — |
| `UnidadOrganizativaRaizSeeder` (L42) | — | Todo (ORG-2): el general no crea UO. La UO raíz «Ayuntamiento de Madrid» la crea el paquete |
| `CargosSeeder` (L44) | Los 9 cargos (genéricos) | Solo la descripción del «Servicio de Orientación Jurídica (SOJ)», si el general la deja neutra; corrige la cabecera (ORG-4) |
| `CatalogosSistemaSeeder` (L49) | Los grupos `prestacion.*` | El grupo `centro.tipo` (13 tipos, con `ciam`, `centro_dia_inf`, `centro_vg`, `punto_encuentro`; CIAM-3) |
| `TiposCentroSeeder` (L54) | — | Todo (PRE-5) |
| `TipoPlanSeeder` (L56) | — | Todo: los slugs `asp_*` y `esp_*` son de Madrid (PRE-4). Los conceptos `ambito`, `es_principal` y `admite_entrada_directa` siguen en el núcleo |
| `PrestacionesSeeder` (L59) | — | Todo: las 113 prestaciones y 22 categorías de la Guía 2026 (PRE-1) |
| `TiposConsentimientoCiamSeeder` (L68) | — | Todo (CIAM-1) |

Los otros 16 (permisos, roles, relaciones, titulaciones, catálogos oficiales, comunitaria y de centro, tipos documentales, escalas, áreas del encargo, ficha sociodemográfica, anonimización, encuesta) **se quedan** en el general.

**Consecuencias que hay que aceptar y dejar dichas (CHANGELOG y `PD-…` del runbook):** una instalación con solo el general **no tiene tipos de centro, ni tipos de plan, ni prestaciones, ni UO**; no se pueden crear centros ni abrir planes hasta cargar un paquete municipal o configurarlos a mano en el backoffice. Es lo que pide el diseño. `DatosInicialesSeeder` termina con un aviso por consola de dos líneas: el siguiente paso es `vida:crear-admin` y, si el municipio tiene paquete, cargarlo (en esta fase, `MadridSeeder`; desde la fase 2, `vida:municipio:cargar <slug>`). **No pidas la contraseña desde un seeder** (corre con `--force`, sin terminal): la pide `vida:crear-admin`.

**Tests.**

- `TF-MUN-01` — **el general no trae nada de Madrid:** en una base vacía, `migrate:fresh` + `DatosInicialesSeeder` no crea distritos, barrios, secciones, UO, tipos de centro, tipos de plan, prestaciones ni servicios de emergencia; el grupo `centro.tipo` no existe; ninguna clave de configuración tiene un valor que contenga «Madrid» ni `28079` **[negativo: con el código actual falla]**.
- `TF-MUN-02` — **`MadridSeeder` completa lo de hoy:** `DatosInicialesSeeder` + `MadridSeeder` da los recuentos del paso 0 y la instantánea normalizada; lanzarlo dos veces no duplica nada.
- `TF-CIE-22` y `23` (`SeedersProduccionTest`), `TF-RBK-04` (`CentroMinimoFuncionalTest`) y los tests de datos iniciales que existan, en verde: si alguno contaba con los tipos de centro del general, siémbralos con `MadridSeeder` en el test y dilo en el CHANGELOG; **no cambies lo que comprueba**.

## Tarea 1.4 — Fallos silenciosos: avisan o fallan

**Qué pasa hoy** (auditoría, sección C):

- `MigracionTipoCentro::ejecutar()` (L112–L118): si no hay UO funcional ni raíz, `continue`: **no crea ningún tipo de centro y no avisa** (PRE-5).
- `TipoPlanSeeder::ofrecerEnCss()` (L104–L110): si no existe el tipo `css_general`, `return`: los dos planes de ASP no se ofrecen en ningún centro y **no avisa** (PRE-4).
- `PrestacionesSeeder` (L42–L47): si faltan los tipos de centro, crea las prestaciones sin tipos y, al relanzarlo, salta las que ya existen (L38), así que **no corrige los enlaces**.
- `TiposConsentimientoCiamSeeder` (L39–L44): si no existe el centro «CIAM Puente de Vallecas», no crea nada. **Avisa solo por consola** (`$this->command?->warn(…)`); desde cualquier otra vía, en silencio. (Corrección a la auditoría, que lo da por mudo del todo.)
- `AreasEncargoSeeder` (~L28–L34): enlaza las áreas jurídica, psicológica y formativa a fichas por **nombre** («Situación de vivienda», «Situación económica», «Valoración social libre») que solo crean seeders de desarrollo o `FichasCiam`: en una instalación productiva las áreas nacen sin fichas, sin aviso (PRE-6).

**Qué hacer.**

- Los seeders que van a `MadridSeeder` (y, en la fase 2, el cargador) **fallan con una excepción** que nombra lo que falta (la UO, el tipo de centro `css_general`, el tipo de centro `<código>` de la prestación `<código>`, el centro) y **no dejan nada a medias** (transacción por seeder). Como `MadridSeeder` los llama en orden, en una instalación correcta no fallan.
- `PrestacionesSeeder`, al relanzarlo, **completa los enlaces con tipos de centro que falten** en las prestaciones existentes, sin duplicar y sin quitar los que el administrador haya añadido o quitado a mano… **salvo que no se pueda distinguir** «quitado a mano» de «nunca creado»: en ese caso, no completes nada, **para y abre una `DS-…`** (es la misma pregunta que la tarea 2.3 sobre actualizar lo cargado).
- `AreasEncargoSeeder` se queda en el general y sigue creando las áreas, pero **avisa** (consola y, si no hay consola, `Log::warning`) de cada ficha que no encuentra. No cambies a qué fichas enlaza. Abre una `DS-…`: ¿esas tres fichas son generales (y las crea el general) o municipales (y las trae el paquete)?

**Tests.**

- `TF-MUN-04` — **sin dependencia, falla y no deja nada:** sin UO, el seeder de tipos de centro lanza la excepción que nombra la UO y no crea ningún tipo; sin `css_general`, el de tipos de plan falla y no crea ningún plan; con una prestación que pide un tipo de centro inexistente, el de prestaciones falla y no crea ninguna **[negativo: hoy `continue` / `return` y el test falla]**.
- `TF-MUN-05` — **`AreasEncargoSeeder` avisa:** sin las tres fichas, crea las áreas y su salida (o el log) nombra cada ficha que falta **[negativo: quitar el aviso hace fallar el test]**.

## Tarea 1.5 — La Guía de prestaciones fuera de `docs/` (PRE-1, bloquea)

**Qué pasa hoy.** `Modules/Prestaciones/database/Seeders/PrestacionesSeeder.php` L22: `GUIA = '../docs/referencia/prestaciones-guia-2026.json'` (524 KB). Un seeder de producción depende en tiempo de ejecución de la carpeta de documentación, y su contenido es de Madrid (normativa de la Comunidad de Madrid, enlaces a madrid.es, «Línea Madrid», `ambito_territorial: "Ciudad de Madrid"`).

**Qué hacer.** **Copia** el JSON, **sin cambiar un byte**, a `vida/database/municipios/madrid/prestaciones/guia-2026.json` (comprueba que el `sha256sum` de los dos coincide y pégalo en el CHANGELOG) y haz que el seeder lea la copia. **No borres ni toques `docs/referencia/prestaciones-guia-2026.json`**: está en `docs/`. Abre una `PD-…` para que Francisco decida si se borra de `docs/referencia/` o se queda como referencia (ver «Documentación»). La conversión a CSV es de la tarea 2.1.

Sin test nuevo: `TF-MUN-02` cubre que se cargan las mismas 113 prestaciones. Añade a `TF-MUN-01` que ningún seeder ni servicio de `vida/` lee una ruta que empiece por `../docs` (`rg -n "\.\./docs" vida/app vida/Modules vida/database` vacío).

**Cierre de la fase 1:** `migrate:fresh` + `DatosInicialesSeeder` en base vacía sin errores y sin nada de Madrid; `DatosInicialesSeeder` + `MadridSeeder` igual que hoy; CI en verde; CHANGELOG y SESSION al día.

---

# Fase 2 — El paquete `municipios/madrid/`, sus comandos y los mundos

## Tarea 2.1 — Estructura del paquete y manifiesto

**Qué hacer.** Crea `vida/database/municipios/madrid/` con esta forma (los nombres de fichero son una propuesta; si alguno no encaja, dilo en el CHANGELOG, no abras `DS-…` por un nombre):

```
vida/database/municipios/madrid/
  municipio.yaml                     manifiesto
  configuracion.yaml                 valores de configuración municipales
  organizacion/uo.yaml               árbol de UO de Madrid: la raíz y las demás (parcial hasta el dataset completo, D1)
  organizacion/cargos.yaml           lo municipal de los cargos (la descripción del SOJ), si hace falta
  organizacion/servicios_emergencia.yaml   SAMUR Social
  territorio/distritos.csv
  territorio/barrios.csv
  territorio/secciones_censales.csv
  territorio/fuentes/                ficheros originales del Ayuntamiento (para rehacer la conversión) y su licencia
  centros/tipos_centro.yaml          los 13 tipos y el de la tarea 2.10: código, nombre, siglas, UO funcional, configuración
  centros/centros.yaml               centros de Madrid con su tipo y su UO (parcial hasta el dataset completo, D1)
  servicios/ciam/…                   configuración del servicio CIAM (tarea 2.9, D3); otros servicios, igual
  intervencion/tipos_plan.yaml
  prestaciones/categorias.csv
  prestaciones/prestaciones.csv
  consentimientos/tipos.yaml         los 4 tipos del CIAM, con el centro al que se aplican
  consentimientos/textos/*.md        un texto por versión, con sus merge tags
```

**`municipio.yaml`** (claves mínimas): `slug: madrid`, `nombre: Madrid`, `codigo_ine: "28079"`, `version` (empieza en `1`), `identidad` (`entidad: Ayuntamiento de Madrid`, `municipio: Madrid`, `responsable_tratamiento`, `delegado_proteccion_datos`), `localidades` (formas aceptadas del nombre para el geocodificador: `[madrid]`), `modulos` (lista ordenada: configuración, organización, territorio, tipos de centro, tipos de plan, prestaciones, consentimientos), `adaptadores` (`geocodificador: callejero`, `importador_callejero`, `padron`; se rellenan en las fases 3 y 4) y `fuentes` (nombre, URL y licencia de cada fuente: callejero y unidades territoriales de datos.madrid.es, CC BY 4.0; la Guía de Prestaciones 2026). **Identidad** (D2, 14 dic 2026): `responsable_tratamiento: "Dirección General responsable del tratamiento"` y `delegado_proteccion_datos: "Delegado de Protección de Datos"`, los textos genéricos que decidió Francisco mientras dure el desarrollo, las pruebas y la demo. Son claves de configuración: el cargador las escribe en `responsable_tratamiento` y `delegado_proteccion_datos` de la configuración, y desde ahí se cambian en el backoffice **sin tocar código**. No pongas ningún cargo ni nombre concreto (ni «Directora General de Servicios Sociales» ni «Coordinadora General»): el Ayuntamiento no lo ha decidido. El manifiesto declara también qué ficheros de UO y de centros tiene el paquete y si son parciales (`parcial: true`), para que el informe y `vida:municipio:estado` lo digan.

**Contenido.** Sale de lo que `MadridSeeder` carga hoy, **sin cambiar ningún dato**:

- **Territorio:** en esta fase, los CSV tal como están hoy en `Modules/Organizacion/database/data/` (formato nativo del Ayuntamiento, `;`, BOM) y los distritos de `DistritosSeeder` pasados a CSV. Las columnas del proyecto llegan en la tarea 3.2. Mueve los ficheros con `git mv` para conservar el historial.
- **Tipos de centro:** las 13 claves y etiquetas de `centro.tipo` (`CatalogosSistemaSeeder.php` L73–L87), las siglas, la UO funcional por nombre y la configuración de `MigracionTipoCentro` (L36–L71). **La UO funcional:** hoy, en una instalación limpia, las UO de `UO_FUNCIONAL` no existen y los tipos cuelgan de la UO raíz. En el YAML, cada tipo lleva `uo_funcional:` con el nombre de la UO prevista; si no existe al cargar, el cargador usa la raíz **y lo dice en su informe** (no en silencio).
- **CIAM-7:** el paquete trae también lo que las migraciones de datos hicieron en staging y no hacen en una base nueva: el tipo de plan PIA ofrecido en el tipo `ciam` (`2026_11_14_100002` L48, L73) y `intervencion_comunitaria = true` en el tipo `ciam` (`2026_12_01_200002` L36). **Es una diferencia declarada** respecto de la instalación limpia de hoy (tarea 2.4).
- **Prestaciones** (PRE-2): `prestaciones.csv`, una fila por prestación con las columnas del JSON; los campos que son listas (`tipos_centro`, `poblacion_destinataria`, `modalidades`, …) en una columna con los valores separados por `|`; los textos largos entrecomillados (RFC 4180, se admiten saltos de línea). `categorias.csv` con clave y etiqueta. **La conversión no puede perder nada:** un test comprueba que leer el CSV da exactamente los mismos registros que leer `guia-2026.json`; cuando pase, el JSON copiado en la tarea 1.5 se borra del paquete (el de `docs/referencia/` no se toca). **Si algún campo no cabe en el CSV sin pérdida, para y abre una `DS-…`** (opción: dejar las prestaciones en YAML). Las `objetivos` del JSON no se cargan hoy y no se cargan aquí (PRE-3, tarea 4.4).
- **Consentimientos** (CIAM-2, LEG-1): los cuatro textos de `TiposConsentimientoCiamSeeder` (L103, L117, L134, L154) pasan a `.md`, **con el mismo texto** salvo «Madrid, {{fecha}}.», que pasa a «{{municipio}}, {{fecha}}.» (tarea 2.6). Siguen siendo versión 1 sin validar (la marca BORRADOR hasta validar ya existe). Los tipos de consentimiento solo pueden tener un `Centro` como propietario (`VerificadorConsentimiento.php` L62, L86): el YAML los asocia al centro por su código en `centros/centros.yaml` (o por nombre, `CIAM Puente de Vallecas`; el paquete de referencia ya trae ese centro, con el código `MAD-C-CIAM-PUENTE-VALLECAS`, sin dirección y marcado como pendiente de verificar). **Decisión D1 (14 dic 2026): el paquete crea los centros**, así que el cargador crea primero las UO y los centros y después los tipos de consentimiento, que ya no dependen de que alguien dé de alta el centro a mano. Si el paquete es parcial y todavía no trae ese centro, y tampoco existe en la base de datos, el cargador no crea sus consentimientos **y lo dice en su informe y en `vida:municipio:estado`** (no es un error); al relanzarlo cuando el centro esté en el paquete o en la base, los crea.
- **UO** (D1, D5): `organizacion/uo.yaml` con el árbol: cada UO con su **código** (la cadena de 8 dígitos de la RPT o del organigrama, p. ej. `"10215893"`: **la UO se reconoce por código y no por nombre**), su nombre, su tipo y el código de su UO padre. Sustituye a `UnidadOrganizativaRaizSeeder`, que en la fase 1 pasó a `MadridSeeder`. **Los datos salen de `docs/referencia/madrid/organizacion/uo.yaml`** (**97 UO**: ayuntamiento, Área, Coordinación General, 6 DG, 9 SG, 7 Servicios, 30 Departamentos del Área, 21 distritos y 21 Departamentos de Servicios Sociales), que se copia **sin cambiar ningún dato**. Antes de copiar, comprueba contra el repo la UO raíz de `UnidadOrganizativaRaizSeeder` (con `nombre_organizacion`): si su nombre difiere de «Ayuntamiento de Madrid», anótalo en el CHANGELOG, no lo cambies. Claves del YAML de referencia: `codigo`, `nombre`, `tipo`, `parent` entran en el paquete y se cargan; `nombre_corto` también (columna `nombre_corto`); el resto (`origen`, `rpt_pagina`, `tipo_nuevo`, `alias_repo`, `distrito_codigo`, `nombre_oficial`, `codigo_rpt`, `fuente`, `pendiente_verificar`, `nota`) son **metadatos**: se conservan en el fichero, el validador de 2.2 los acepta como claves opcionales y el cargador no los escribe, salvo `alias_repo`, que sirve para reconocer UO que ya existen (abajo). Ya no hay UO con código provisional (`MAD-UO-PROV-…` desaparecen: el Departamento de Atención Primaria es el 10002059 y el CIAM cuelga de la DG 10215895). Las UO con `pendiente_verificar` (ninguna, tras la confirmación de Francisco del 15 dic) se cargan igual y salen en el informe de `vida:municipio:estado` como «pendientes de verificar». **El reconocimiento por nombre es solo transitorio**: sirve para las UO que ya existen en staging, mediante el nombre y `alias_repo` (los nombres oficiales de las DG difieren de los del repo, p. ej. «Dirección General de Servicios Sociales» frente a «… y Atención a la Discapacidad»); **no renombres nada del repo** (`UoSeeder`, `MigracionTipoCentro`). Una UO nueva se reconoce siempre por su código. **No copies** `organizacion/uo_excluidas.yaml` ni `organizacion/arbol_area.md` (son documentación) y `organizacion/tipos_uo_nuevos.yaml` solo como apoyo de la tarea 2.11. Los `uo_funcional` de `tipos_centro.yaml` siguen siendo nombres y siguen resolviendo (nombre o `alias_repo`: «Departamento de Atención Primaria» es el 10002059 y «Dirección General de Servicios Sociales» el 10214926).
- **Centros** (D1, D5): `centros/centros.yaml` con cada centro: código propio del paquete, nombre, tipo de centro, UO, `tipo_gestion` y lo demás que hoy lleve un centro. **Los datos salen de `docs/referencia/madrid/centros/centros.yaml`** (290 centros: 40 CSS, 94 Centros Municipales de Mayores, 65 centros de día, 31 centros de día infantiles, 21 CAI y CAF, 14 albergues, 5 de VG, 8 ASPA, 5 servicios específicos, 3 residencias, 2 apartamentos, 1 punto de encuentro y el CIAM Puente de Vallecas), copiados **sin cambiar ningún dato** y sin inventar ni completar los que faltan (direcciones, coordenadas, `tipo_gestion`). Se cargan las claves que son columnas de `centros`: `nombre`, `tipo_centro`, `uo` (por su código del paquete, ahora el de 8 dígitos de la UO: Departamento del Área, SG, DG o Departamento de Servicios Sociales del distrito), `tipo_gestion` (vacío en todos: se deja vacío y el cargador usa el valor por defecto de la columna, **dilo en el informe**), `direccion_texto`, `tipo_via`, `nombre_via`, `tipo_numeracion`, `numero`, `escalera`, `piso`, `puerta`, `codigo_postal`, `municipio`, `coordenadas_lat`, `coordenadas_lng`, `distrito_codigo`, `barrio_codigo`, `telefono`, `email`, `web` y `origen_direccion` (siempre `null`: ninguno de los valores del enum `OrigenDireccion` describe estos datos). El resto (`titularidad`, `telefono_texto_fuente`, `tipo_nuevo`, `fuente`, `fuentes_complementarias`, `pendiente_verificar`, `nota`) son metadatos que se conservan y no se escriben. Si al cargar un centro el `DireccionObserver` o la normalización cambian la dirección o las coordenadas, cárgalo sin eventos y anótalo en el CHANGELOG; si un valor no cabe en su columna (longitud, enum), **no lo recortes**: no lo cargues, lístalo en el informe y anótalo. Los centros con `pendiente_verificar: true` (46) se cargan y se listan en `vida:municipio:estado`. «CIAM Puente de Vallecas» no tiene dirección todavía: es lo previsto. `docs/referencia/madrid/centros/no_encajan.yaml` (6 centros sociales comunitarios) y `excluidos.yaml` **no se cargan ni se copian**. `CentroSeeder` y `UoSeeder` siguen siendo seeders de desarrollo: no se tocan ni se mueven. Los centros que ya están en el repositorio (`CentroSeeder`, mundos como `demo_ciam.yaml`, Entrevías de `MigracionTipoCentro`) se reconocen por nombre; si alguno no está en el dataset de referencia, **no lo añadas**: anótalo en el CHANGELOG.
- **Configuración:** los valores de la tarea 1.3 (`nombre_organizacion`, `municipio`, `codigo_ine`), más `responsable_tratamiento` y `delegado_proteccion_datos` (D2).

Sin test propio: lo cubren `TF-MUN-06` a `11` y `TF-MUN-24`.

## Tarea 2.2 — `vida:municipio:validar <slug>`

**Qué hacer.** Comando que valida un paquete **sin tocar la base de datos**: esquema de cada fichero (claves obligatorias, tipos, formato del código INE de 5 cifras) y **referencias cruzadas**: los `tipos_centro` de cada prestación existen en `tipos_centro.yaml` (es el contrato entre dos ficheros del paquete, PRE-2); cada barrio tiene su distrito y cada sección su barrio y su distrito; la UO funcional de cada tipo de centro existe en el paquete o es la raíz; los tipos de plan ofrecidos en un tipo de centro apuntan a tipos que existen; cada texto de consentimiento usa solo merge tags que el motor conoce; ninguna clave se llama `password`; en las UO, cada código es único, el tipo existe y la UO padre existe en el fichero, sin ciclos; en los centros, el código es único y el tipo de centro existe en `tipos_centro.yaml`. **Paquete parcial (D1): se acepta.** Que falten UO o centros, que un fichero esté vacío o no exista, o que la UO de un centro o de un tipo de centro, o el centro de un consentimiento, no esté en el paquete **no es un error**: es un **aviso** (sale en la lista de avisos y el comando termina con código 0). Un error es un dato mal formado o una referencia a algo que el paquete **sí** declara y no existe (p. ej. un centro con un tipo de centro que no está en `tipos_centro.yaml`). Con reglas de `Validator` de Laravel, sin librerías nuevas (no hay JSON Schema en `composer.json` y no hace falta). Si `DemoWorldLoader` tiene piezas de validación que sirvan, compártelas en vez de copiarlas. Sale con código distinto de cero y la lista de errores (fichero, fila o clave, qué falla).

**Tests.**

- `TF-MUN-06` — el paquete `madrid` del repositorio valida sin errores (con avisos de paquete parcial, si los hay).
- `TF-MUN-24` — **paquete parcial aceptado:** un paquete de prueba con `centros/centros.yaml` vacío o sin él, con UO solo hasta la raíz y con un consentimiento cuyo centro no está en el paquete, valida con código 0 y lista esos avisos; el mismo paquete con un centro cuyo tipo de centro no existe da error **[negativo: tratar los avisos como errores hace fallar el primer caso]**.
- `TF-MUN-07` — un paquete roto de prueba (`vida/tests/fixtures/municipios/roto/`) da un error por cada fallo sembrado (prestación con tipo de centro inexistente, barrio sin distrito, código INE de 4 cifras, merge tag desconocido, clave `password`), cada uno con su fichero y su fila, y **no escribe nada en la base** **[negativo: quitar una regla hace que su error no salga]**.

## Tarea 2.3 — `vida:municipio:cargar <slug>` y `vida:municipio:estado`

**Qué hacer.**

- `vida:municipio:cargar <slug> [--solo=<módulos>] [--dry-run]`: valida primero (tarea 2.2) y no carga nada si hay errores; carga los módulos en el orden del manifiesto, cada uno en su transacción; **crea lo que falte y no modifica lo que ya existe** (identificado por su código o clave natural: código de distrito, código INE de la sección, código del tipo de centro, slug del tipo de plan, código de la prestación, clave de configuración; en UO y centros, por su código del paquete (en las UO, el código de 8 dígitos de la RPT) y, si no hay coincidencia, por el nombre y `alias_repo`, **solo como transición** para no duplicar lo que staging ya tiene con otro origen). Lo que ya existe y difiere del paquete **no se toca**: se lista en el informe como «distinto del paquete». `--dry-run` informa de lo que haría sin escribir nada. **Funciona en producción** (son datos de producción). Imprime un informe: creados, ya existentes, distintos del paquete, omitidos (con el motivo: UO prevista que no existe, centro que no existe…) y avisos de paquete parcial.
- **Orden con UO y centros (D1):** configuración → organización (UO, de la raíz hacia abajo) → territorio → tipos de centro → tipos de plan → prestaciones → centros → consentimientos (y la configuración de servicios de la tarea 2.9). Así cada tipo de centro encuentra su UO funcional y cada consentimiento su centro. Una UO o un centro que falte en un paquete parcial se trata como aviso, no como fallo.
- **Registro de la carga:** tabla nueva `municipio_paquetes` (slug, versión, fecha, usuario o «consola», resumen del informe). Es lo que consultan los mundos (tarea 2.7) y `vida:municipio:estado`.
- **Actualizar lo ya cargado cuando el paquete cambia** (E.1 de la auditoría) **no se implementa ahora**: abre una `DS-…` con las opciones (A: solo crear, como aquí; B: guardar el hash de cada registro cargado y actualizar solo lo que el administrador no ha tocado). Mientras no conteste, A.
- `vida:municipio:estado`: dice qué paquete está cargado (slug y versión) o «sin paquete municipal», y lo que falta para que un centro funcione según los datos (sin tipos de centro, sin tipos de plan, sin territorio, consentimientos omitidos por falta de centro, y si el paquete cargado es parcial). Sustituye los avisos silenciosos de la sección C de la auditoría por un sitio donde mirar.
- **Nadie lo llama por defecto:** ni `DatosInicialesSeeder`, ni `DatabaseSeeder`, ni migraciones, ni el planificador.

**Tests.**

- `TF-MUN-08` — **idempotente y sin pisar:** cargar `madrid` dos veces: la segunda no crea ni cambia nada. Si entre las dos el administrador cambia las siglas de un tipo de centro, el nombre de una prestación y el valor de `nombre_organizacion`, la segunda carga los conserva y los lista como «distinto del paquete» **[negativo: un `updateOrCreate` en el cargador hace fallar el test]**.
- `TF-MUN-09` — `--dry-run` no escribe nada (recuentos iguales antes y después) y su informe coincide con lo que luego crea la carga real.
- `TF-MUN-10` — **explícito:** `migrate:fresh` + `DatosInicialesSeeder` no deja ninguna fila en `municipio_paquetes`; un escáner comprueba que ninguna migración, ningún seeder del camino general ni `routes/console.php` invoca el cargador **[negativo: con una llamada sembrada en un texto de prueba, el escáner la detecta]**.

## Tarea 2.4 — Equivalencia con hoy y retirada del `MadridSeeder` provisional

**Qué hacer.** Test `TF-MUN-11`: en una base vacía, `migrate:fresh` + `DatosInicialesSeeder` + `vida:municipio:cargar madrid` da **la instantánea normalizada del paso 0**, salvo una lista de **diferencias declaradas** escrita en el propio test, cada una con su porqué (al 14 dic: las dos de CIAM-7, tarea 2.1; los centros y las UO que el paquete crea y hoy no existen en una instalación limpia, D1; los consentimientos del CIAM, si el paquete parcial todavía no trae «CIAM Puente de Vallecas»). Una diferencia no declarada hace fallar el test **[negativo: cambiar una etiqueta en un CSV del paquete lo hace fallar]**.

Cuando `TF-MUN-11` esté en verde: retira `MadridSeeder` y los seeders que solo él usaba (o déjalos como envoltorio de una línea que llama al cargador, si algún test o comando los usa; dilo en el CHANGELOG); el trait `ConDatosMunicipioMadrid` pasa a usar el cargador (con `--solo=territorio` donde baste, para que los tests no carguen las 113 prestaciones sin necesidad).

## Tarea 2.5 — Transición de staging: el paquete se da por aplicado sin tocar nada

**Qué pasa.** Staging ya tiene los datos de Madrid, y algunos editados en el backoffice (las UO funcionales reales, configuración del CIAM…). Cuando Francisco lance allí `vida:municipio:cargar madrid`, no debe cambiar nada.

**Qué hacer.** Nada nuevo en el cargador si la tarea 2.3 está bien hecha; esta tarea es el test. **Test `TF-MUN-12`:** con una base sembrada como hoy (el general de antes de la fase 1, simulado con la instantánea o con `MadridSeeder` de la fase 1) y con ediciones de administrador (UO funcional de un tipo cambiada, una prestación desactivada, un tipo de plan renombrado), `vida:municipio:cargar madrid` no crea duplicados (tampoco UO ni centros que ya existan con el mismo nombre, D1), no modifica ninguna fila existente, **no reactiva lo desactivado** y deja la fila de `municipio_paquetes` **[negativo]**. Si el paquete trae una UO o un centro que en staging no existe, la crea: es lo decidido en D1; anótalo como diferencia declarada. **No lo ejecutes contra staging**: el paso va en el runbook (`PD-…`).

## Tarea 2.6 — Identidad del municipio en configuración y merge tags (ORG-1, LEG-1)

**Qué hacer.**

- **Un solo sitio que la lee:** servicio `IdentidadMunicipio` (en `Modules/Organizacion/app/Services/`, junto a `ConfiguracionService`) con `entidad()` (`nombre_organizacion`), `municipio()` (`municipio`), `codigoIne()` (`codigo_ine`), `responsableTratamiento()` y `delegadoProteccionDatos()` (claves nuevas `responsable_tratamiento` y `delegado_proteccion_datos`). Nadie más lee esas claves directamente.
- **Las claves**: el general las crea vacías (tarea 1.3) y el paquete pone los valores. `provincia` deja de crearse en una instalación nueva (la provincia sale de las dos primeras cifras del código INE). **No borres la fila `provincia` de las instalaciones existentes** (ni con migración ni con el cargador); si Francisco quiere borrarla, que lo diga: inclúyelo como pregunta en una `DS-…` sobre la identidad (D2 solo decidió los textos del responsable y del delegado).
- **Merge tags de los consentimientos:** `HojaConsentimientoPdf.php` L82–L85 conoce `{{titular_nombre}}`, `{{otorgante_nombre}}`, `{{propietario}}` y `{{fecha}}`. Añade `{{municipio}}` y `{{entidad}}` (de `IdentidadMunicipio`). Si `municipio` está vacío, el PDF **no** deja el literal `{{municipio}}`: deja el hueco y el validador de plantillas (si existe) avisa. Los textos del paquete usan `{{municipio}}` (tarea 2.1).
- `responsable_tratamiento` y `delegado_proteccion_datos` (D2, 14 dic 2026) son claves de configuración que el paquete crea con los textos genéricos «Dirección General responsable del tratamiento» y «Delegado de Protección de Datos», editables en el backoffice sin tocar código. Hoy no tienen consumidor; no inventes dónde mostrarlos. Quedan disponibles para las plantillas; si se añaden los merge tags `{{responsable_tratamiento}}` y `{{delegado_proteccion_datos}}` sigue siendo una `DS-…`.

**Test `TF-MUN-13`:** con `municipio = Getafe`, la hoja de un consentimiento con «{{municipio}}, {{fecha}}.» imprime «Getafe, <fecha>.»; con `municipio` vacío no imprime el literal **[negativo: sin el reemplazo el test falla]**; ningún texto de `consentimientos/textos/` del paquete contiene «Madrid, {{fecha}}»; cargar `madrid` deja `responsable_tratamiento` = «Dirección General responsable del tratamiento» y `delegado_proteccion_datos` = «Delegado de Protección de Datos», y si el administrador los cambia en la configuración, `IdentidadMunicipio` devuelve el valor cambiado.

## Tarea 2.7 — Los mundos declaran su paquete y referencian por código (TER-15, PRE-7, ORG-3)

**Qué pasa hoy.**

- `database/seeders/Demo/DemoWorldBuilder.php` L103 llama a `MigracionTipoCentro::ejecutar()` para crear los tipos de centro desde el catálogo; L106 crea UO de tipo `css` y `especializada`, que no están en `tipos_unidad_organizativa` (ORG-3); L116 exige `css_general` o `css_especializado` con `firstOrFail`, códigos fijos en el builder (PRE-7); L127 busca el distrito por **nombre** («Puente de Vallecas», «Centro», «Retiro», en `demo_formacion.yaml`, `ci_minimo.yaml` y `demo_comercial.yaml`; TER-15).
- `demo_ciam.yaml` referencia el centro «CIAM Puente de Vallecas» y el tipo de plan `pia` por `buscar_por` (L27–L33).

**Qué hacer.**

- Los 6 mundos de `vida/database/seeders/worlds/` declaran `municipio: madrid` y `requiere:` (los módulos del paquete que usan: `territorio`, `tipos_centro`, `tipos_plan`, `prestaciones`…). `DemoWorldLoader` valida las dos claves (`demo:validate` también).
- **Antes de crear nada**, los constructores comprueban en `municipio_paquetes` que el paquete está cargado; si no, se niegan con un mensaje que nombra el paquete y el comando para cargarlo (`vida:municipio:cargar madrid`), en vez de un `firstOrFail` o un `ModelNotFoundException`. Vale para `demo:load`, `demo:reset` y para las acciones de `DemoWorldsPage` fuera de producción (el aviso de resultado muestra el mensaje). **En producción todo esto sigue negado como dejó la tarea 1 del 11 al 14 dic**: no cambies esa comprobación ni su orden (primero producción, luego el paquete).
- `DemoWorldBuilder` deja de llamar a `MigracionTipoCentro` (L103): los tipos de centro vienen del paquete.
- **Centros y UO del paquete (D1):** los mundos que referencian centros «existentes» (p. ej. `demo_ciam.yaml`, «CIAM Puente de Vallecas») los encuentran porque el paquete los crea. Si el paquete parcial todavía no trae un centro o una UO que el mundo referencia o crea, el mundo sigue como hoy (lo crea o se niega con el mensaje claro), sin duplicarlo cuando el paquete lo traiga. No cambies los datos que crea cada mundo.
- El **distrito** de cada centro del mundo, por **código** (`distrito: "13"`), no por nombre. El validador rechaza `distrito` no numérico con un mensaje que dice que es por código.
- El **tipo de centro** de cada centro del mundo lo declara el YAML (`tipo_centro: css_general`), con `asp`/`especializada` como hoy si quieres mantener el atajo, pero **el mapa `asp → css_general` sale del builder** y va al YAML del mundo. Las UO que crea el builder usan un tipo que exista en `tipos_unidad_organizativa` (el de «centro», si es el que corresponde; si no está claro, `DS-…`).
- **Contraseñas:** como dejó la tarea 1 del 11 al 14 dic (`CredencialesDemo`). No las toques.

**Tests.**

- `TF-MUN-14` — **sin paquete, se niega:** con el general y sin `madrid` cargado, `demo:load --world=demo_ciam` y `demo:reset --world=demo_formacion` terminan con error, el mensaje nombra `madrid` y `vida:municipio:cargar madrid`, y no crean ni borran nada **[negativo]**; con el paquete cargado, cargan como hoy (`TF-DEMO-*` y `tf_demo_ciam_*` en verde).
- `TF-MUN-15` — un mundo con `distrito: "Retiro"` no valida; con `distrito: "03"` el centro queda con el ámbito del distrito 03; un mundo sin `municipio` no valida.

## Tarea 2.8 — `MigracionTipoCentro` sin datos de Madrid (CIAM-4, bloquea)

**Qué pasa hoy.** `Modules/Centro/app/Support/MigracionTipoCentro.php` es código de aplicación con datos de Madrid: `SIGLAS` (L36–L50, con `ciam`), `UO_FUNCIONAL` por nombre de UO de Madrid (L53–L57), `UO_FUNCIONAL_POR_DEFECTO = 'Dirección General de Servicios Sociales'` (L59), `TIPO_DE_CENTROS_SIN_TIPO` y `UO_PARA_CENTROS_SIN_UO` con los centros de Entrevías (L62–L70), `CONFIGURACION['ciam']` (L73–L75). La usan `TiposCentroSeeder`, `CentroSeeder` (desarrollo), la migración `2026_11_12_100004_add_tipo_centro_id_y_migrar_datos` y `DemoWorldBuilder` L103 (tarea 2.7).

**Qué hacer.**

- `SIGLAS`, `UO_FUNCIONAL`, `UO_FUNCIONAL_POR_DEFECTO` y `CONFIGURACION` ya están en `tipos_centro.yaml` (tarea 2.1): **quítalos de la clase**.
- `TIPO_DE_CENTROS_SIN_TIPO` y `UO_PARA_CENTROS_SIN_UO` (Entrevías) solo sirven para la migración histórica `2026_11_12_100004`, que ya está aplicada en staging. **Congélalos dentro de esa migración** (constantes privadas de la clase anónima, o una clase en `vida/database/migrations/legacy/`), con lo que necesite de `asignarTipoACentrosSinTipo()` y `crearUoDeCentrosSinUo()`, para que la migración haga **exactamente lo mismo** que hoy en una base nueva y deje de depender de una clase de la app que va a cambiar. Es el único otro cambio en una migración ya aplicada (regla 4): no cambia lo que hace, solo de dónde lee.
- `CONFIGURACION_COMUN` (L78–L84) es la configuración por defecto de cualquier tipo de centro, no de Madrid: se queda en el núcleo (en `TipoCentro` o en la propia clase, si sobrevive).
- Si después de esto a la clase no le queda nada que no haga el cargador, **bórrala** y adapta `CentroSeeder` (desarrollo) para que use el paquete. `MigracionTipoCentroTest` y `ConfiguracionAsignacionTest` (los que la usan) pasan a probar el cargador o la migración congelada, con los mismos asertos.

**Test `TF-MUN-16`:** en una base vacía, `migrate:fresh` antes y después de esta tarea deja las mismas filas en `tipos_centro`, `centros` y `unidades_organizativas` (ninguna); ninguna clase de `vida/app` ni `vida/Modules/*/app` contiene «Entrevías», «Dirección General de Servicios Sociales» ni «CIAM - Centros Integrales» **[negativo: con el código actual falla]**.

## Tarea 2.9 — La configuración del CIAM, al paquete de Madrid como dato de producción (CIAM-5, molesta; decisión D3)

**Qué pasa hoy.** `database/seeders/Ciam/*.php` (`ConfiguracionCiamSeeder`, `PrestacionesCiam`, `EscalasCiam`, `FichasCiam`, `TiposPlanCiam`, `CamposFicha`, `InformeConfiguracion`; unas 2.300 líneas de arrays) es configuración del CIAM de Madrid escrita en código. `ConfiguracionCiamSeeder` usa `SoloFueraDeProduccion` (L19), y su PHPDoc (L13–L15) dice: «No corre en producción hasta que las responsables de los CIAM validen los contenidos».

**Decisión D3 (14 dic 2026).** Es dato de producción de Madrid: «es uno de los servicios que se prestan». Está más detallado que los demás porque es el primero que se va a demostrar. Va al paquete, no a un mundo de demo.

**Qué hacer.**

- Pasa esa configuración a `vida/database/municipios/madrid/servicios/ciam/`, en YAML (textos largos en `.md` referenciados), **sin cambiar ningún dato**. El cargador la aplica como un módulo más del paquete (`servicios`), con sus mismas reglas: crea lo que falta, no pisa lo que el administrador haya editado, e informa de lo que ya existía y difiere. `ConfiguracionCiamSeeder` ya es idempotente así (PHPDoc L13–L14): respétalo.
- **Formato de servicio, no de CIAM:** la carpeta `servicios/<servicio>/` y su cargador no conocen el CIAM; el CIAM es solo el primer servicio que la usa (D3: «los demás servicios de Madrid aún no están modelados»). Nada en el núcleo decide por el nombre `ciam` (como hoy: flags de configuración).
- **Producción:** el módulo se carga con `vida:municipio:cargar madrid` también con `APP_ENV=production`. `ConfiguracionCiamSeeder` deja de llevar `SoloFueraDeProduccion`; si sigue existiendo, es un envoltorio que llama al cargador con `--solo=servicios`. Los seeders de **demo** del CIAM (`database/seeders/Demo/Ciam/*`: datos de personas y escenarios) **siguen** negándose en producción.
- La validación de los contenidos por las responsables de los CIAM (PHPDoc de hoy) no se pierde: los contenidos que ya llevan la marca BORRADOR la conservan, y la validación se registra en cada instalación.
- `tests/Feature/Ciam/ConfiguracionCiamTest.php` sigue en verde con los mismos asertos, sembrando con el cargador.
- (Los objetivos con doble número siguen fuera: están pendientes en `BACKLOG.md`.)

**Test `TF-MUN-25`:** con `APP_ENV=production`, `migrate:fresh` + `DatosInicialesSeeder` + `vida:municipio:cargar madrid` crea la configuración del CIAM (prestaciones, escalas, fichas y tipos de plan del servicio) igual que hoy `ConfiguracionCiamSeeder` fuera de producción; una segunda carga no cambia nada; `DemoCiamSeeder` sigue negándose en producción **[negativo: con `SoloFueraDeProduccion` en la configuración del CIAM el primer caso falla]**.

## Tarea 2.10 — Tipo de centro nuevo: Centro Municipal de Mayores (`centro_mayores`)

**Qué pasa.** Los 94 Centros Municipales de Mayores (CMM) de Madrid no encajan en ninguno de los 13 tipos de centro. Dependen de los distritos. Francisco (14 dic 2026, D2): «Para los CMM, que dependen de los distritos, sí hay que crear un tipo de centro.» El tipo está declarado en `docs/referencia/madrid/centros/tipos_centro_nuevos.yaml`: código `centro_mayores` (misma forma que `centro_dia`, `residencia_mayores`, `punto_encuentro`), nombre «Centro Municipal de Mayores», siglas `CMM`, orden 14 y `uo_funcional` «Dirección General de Mayores y Prevención de la Soledad No Deseada». **Código, siglas y UO funcional son una propuesta de ZXBot**: se cargan tal cual y el administrador los edita en la ficha del tipo.

**Qué hacer** (después de 2.1 y 2.8, antes de cerrar 2.3).

- **Inventario antes de tocar:** `rg -n "punto_encuentro|centro_dia_inf" vida/app vida/Modules vida/database vida/resources vida/tests vida/config` y lista en el CHANGELOG los sitios donde los 13 códigos están **enumerados** (catálogo `centro.tipo`, validaciones `in:`, enums, filtros, mapas de siglas, tests que cuentan tipos). El tipo `centro_mayores` es un tipo más del paquete (`centros/tipos_centro.yaml`, junto a los otros 13): **no** lo añadas a una lista fija del núcleo. Si algún sitio del núcleo enumera los 13 como lista fija y hay que cambiarlo para que acepte el 14, hazlo leer los tipos de la tabla `tipos_centro`; si el cambio no es pequeño, para y abre una `DS-…`.
- Añade `centro_mayores` a `tipos_centro.yaml` con los datos de `tipos_centro_nuevos.yaml` (los metadatos `motivo`, `convencion`, `fuente`, `tipo_nuevo`, `uo_funcional_propuesta` no se cargan). Configuración: la común de `TipoCentro`, sin opciones especiales.
- Los 94 centros de `docs/referencia/madrid/centros/centros.yaml` con `tipo_centro: centro_mayores` cuelgan de la UO «Departamento de Servicios Sociales del Distrito de X» de su distrito (ya viene en el fichero; en las RPT de los 21 distritos los puestos «Coordinador/a de Centro de Mayores» están en ese departamento).
- **El validador (2.2):** un centro con `tipo_nuevo: true` solo es válido si su tipo está en `tipos_centro.yaml`; es el mismo control que para cualquier tipo de centro. `tipo_nuevo` es un metadato opcional.
- No toques centros existentes de otro tipo, aunque sean CMM: el cargador no modifica lo que ya existe y lo lista como «distinto del paquete».

**Test `TF-MUN-26`:** `migrate:fresh` + `DatosInicialesSeeder` + `vida:municipio:cargar madrid` crea el tipo `centro_mayores` (siglas `CMM`) y 94 centros de ese tipo, cada uno con la UO de su distrito; una segunda carga no cambia nada. `vida:municipio:validar` sobre un paquete de prueba con un centro `centro_mayores` y sin ese tipo en `tipos_centro.yaml` da error **[negativo: sin el tipo en `tipos_centro.yaml` el primer caso falla]**.

**Cierre de la fase 2:** instalación limpia + `vida:municipio:cargar madrid` igual que hoy (`TF-MUN-11`, con las diferencias declaradas); `MadridSeeder` retirado; los mundos piden su paquete; la configuración del CIAM se carga en producción; el tipo `centro_mayores` y los 94 CMM se cargan (`TF-MUN-26`); CI en verde.

## Tarea 2.11 — Estructura del Área desde la RPT: tipos de UO `coordinacion` y `servicio`, UO por código numérico y centros reasignados (D5)

**Qué pasa.** El 15 dic Francisco dio la RPT del Área y sus reglas (D5, arriba). ZXBot regeneró el dataset de `docs/referencia/madrid/` (README: «Cambios del 15/12/2026»): **97 UO** con **código numérico de la RPT**, el campo `origen` (`rpt-2026-09-30`, `organigrama-2026-09-01` o `rpt-juntas-2026-03-31`), la Coordinación General y los Servicios, y 114 centros con otra UO (más el CIAM, que pasa a la DG). Lo copiado en la fase 2 (61 UO con códigos `MAD-UO-…` y las dos provisionales) queda desfasado. Los tipos de UO del repo son 7 (`ayuntamiento`, `area_gobierno`, `distrito`, `dg`, `sg`, `departamento`, `centro`): **ninguno encaja** con la Coordinación General (otro rango, por encima de las DG) ni con el Servicio (entre la SG y el Departamento). Francisco pidió usar el tipo del repo que encaje y, si no hay, proponer uno nuevo, como con `centro_mayores` (2.10). Propuesta de ZXBot, a confirmar: `coordinacion` («Coordinación General») y `servicio` («Servicio»), declarados en `docs/referencia/madrid/organizacion/tipos_uo_nuevos.yaml`.

**Qué hacer** (después de 2.1, 2.3 y 2.10).

- **Tipos:** añade `coordinacion` y `servicio` a `TiposUnidadOrganizativaSeeder::TIPOS` (son niveles administrativos generales, no de Madrid; el seeder solo crea lo que falta, por código, y no sobrescribe). Actualiza lo que cuente 7 tipos (tests y comentarios). Si Francisco prefiere otros códigos o nombres, cambia el dataset de referencia en primer lugar: no inventes otros.
- **Vuelve a copiar** a `vida/database/municipios/madrid/`: `organizacion/uo.yaml` (97 UO), `centros/centros.yaml` (290 centros; 114 con otra UO). **Sin cambiar ningún dato.** No copies `uo_excluidas.yaml` ni `arbol_area.md`.
- **El cargador reconoce la UO por código** (cadena de 8 dígitos; compara siempre como cadena, aunque PHP convierta claves numéricas a entero), luego por `nombre` y por `alias_repo` solo como transición para lo que ya existe. Una instalación que cargó la versión anterior tiene las UO registradas con códigos `MAD-UO-…`: al cargar la nueva, las reconoce por nombre (o `alias_repo`: «Departamento de Atención Primaria» ⇒ 10002059, «Dirección General de Servicios Sociales» ⇒ 10214926, etc.), las **registra con su código nuevo** y no crea duplicados. **No borres nada:** las dos UO provisionales (`MAD-UO-PROV-CIAM` y la de Atención Primaria, esta última reconocida por alias) que ya estén en una base se dejan y se lista la del CIAM en el informe y en el CHANGELOG para que Francisco la retire a mano. Los centros ya cargados que cambian de UO **no se mueven** (el cargador no modifica lo que existe): salen como «distinto del paquete».
- **La UO del centro** del dataset es el **padre** de la UO instrumental de tipo `centro` que crea el cargador (DS-2026-12-14-14, opción a); eso no cambia, solo cambia el padre.
- **El validador (2.2)** acepta `origen`, `rpt_pagina` y `tipo_nuevo` como metadatos y exige que el `parent` exista y que los códigos de UO sean únicos. Con los dos tipos ya en el seeder, `tipo_nuevo: true` es un metadato sin efecto.
- **Demos y tests** que citen `MAD-UO-…` o el «CIAM - Centros Integrales de Atención a la Mujer» como UO: ajústalos (el centro «CIAM Puente de Vallecas» sigue siendo por nombre; su UO es la DG de Igualdad). `MigracionTipoCentro` (congelada) no se toca.
- **El CHANGELOG** anota: los Departamentos que Francisco dejó fuera como apoyo a la gestión (`organizacion/uo_excluidas.yaml` de la referencia), la UO del CIAM provisional que queda en staging, los centros que cambian de UO en una base ya cargada y los nombres de la RPT con abreviaturas (10222837).

**Test `TF-MUN-27`** — `migrate:fresh` + `DatosInicialesSeeder` + `vida:municipio:cargar madrid` crea: la UO 10215893 de tipo `coordinacion` con padre 10000040; 6 DG con padre 10215893; 7 UO de tipo `servicio` con padre una SG; el 10002059 con padre 10207500; ninguna UO cuyo código no sea de 8 dígitos; el centro «CIAM Puente de Vallecas» con la UO 10215895 como padre de su UO instrumental; una segunda carga no cambia nada. Con una base que ya tiene una UO llamada «Departamento de Atención Primaria» (sin código del paquete), la carga la reconoce como 10002059 y **no crea otra** **[negativo: sin `alias_repo` en el cargador, el test crea un duplicado y falla]**.

---

# Fase 3 — Fuera el `28079` del código: territorio y geocodificación

## Tarea 3.1 — `SeccionCensal`: el prefijo INE, de la configuración (TER-4, bloquea)

**Qué pasa hoy.** `Modules/Organizacion/app/Models/SeccionCensal.php` L36: `PREFIJO_MUNICIPIO = '28079'`; `codigoIne()` (L66–L71) monta con él el código de 10 dígitos. Todo código que identifica una sección (asignación de centro, ámbitos, filtros) depende de él.

**Qué hacer.** `codigoIne()` toma el prefijo de `IdentidadMunicipio::codigoIne()`. Si no está configurado, lanza una excepción clara («falta el código INE del municipio: carga el paquete municipal o configúralo»). Borra la constante. Los comentarios de ejemplo con `2807921028` (`ResultadoGeocodificacion.php` L34, la migración `…_100002_create_secciones_censales_table.php` L31) pueden quedarse como ejemplo si dicen que lo es; no toques la migración.

**Tests.** `TF-ASG-01` (`UnidadesTerritorialesTest`) configura `codigo_ine = 28079` en el «Dado» y **conserva sus cuatro asertos**. `TF-MUN-17`: con `codigo_ine = 08019`, `codigoIne('2', '28')` da `0801902028`; sin código configurado, lanza la excepción **[negativo]**.

## Tarea 3.2 — `CargaUnidadesTerritoriales` con columnas del proyecto (TER-3, bloquea)

**Qué pasa hoy.** `Modules/Organizacion/app/Services/CargaUnidadesTerritoriales.php`: L42–L51 lee las cabeceras nativas del Ayuntamiento (`CODDIS`, `COD_BAR`, `NOMBRE`), supone el código de barrio de 3 cifras (distrito 2 + barrio 1) con `codigo_en_distrito = substr($codigo, 2)` y la excepción de «Sol (016) con NUM_BAR = 8»; L79 incrusta `'28079'`.

**Qué hacer.**

- Los CSV del paquete pasan a **columnas del proyecto** (no las del fichero del Ayuntamiento): `distritos.csv` (`codigo`, `nombre`, centroide si lo hay hoy), `barrios.csv` (`codigo`, `codigo_distrito`, `codigo_en_distrito`, `nombre`), `secciones_censales.csv` (`codigo_ine` de 10 cifras, `codigo_distrito`, `codigo_barrio`, `codigo_en_distrito`). UTF-8 sin BOM, `,` o `;` (elige uno y que el validador lo exija).
- La **traducción** desde el formato nativo de Madrid (cabeceras, regla de Sol, prefijo) se hace **una vez**, con un comando o script de Madrid en `vida/app/Municipios/Madrid/` que lee `territorio/fuentes/` y escribe los CSV del paquete; se deja para rehacerla cuando el Ayuntamiento publique otra versión. Los CSV resultantes se suben al repositorio.
- `CargaUnidadesTerritoriales` (o el módulo de territorio del cargador, si lo absorbe) lee las columnas del proyecto y **no sabe nada de Madrid**: sin `28079`, sin `substr` del código, sin Sol.
- **Mismos datos:** `TF-MUN-11` sigue en verde (mismos códigos, nombres y relaciones), y `TF-ASG-02` también.

**Test `TF-MUN-18`:** un paquete de prueba con un municipio de un solo distrito (`01`), dos barrios con `codigo_en_distrito` de dos cifras (`10`, `11`) y sus secciones se carga sin errores y con los códigos tal cual **[negativo: con la regla `substr($codigo, 2)` el test falla]**. Si el esquema (`barrios.codigo` `char(3)`, TER-5) impide el caso, el test usa códigos que quepan y la ampliación del esquema va en la tarea 4.3.

## Tarea 3.3 — Importador del callejero: interfaz y la implementación de Madrid en su sitio (TER-6, bloquea)

**Qué pasa hoy.** `app/Services/Geocodificacion/Callejero/ImportadorCallejero.php` está acoplado al conjunto 200075 de datos.madrid.es: `COLUMNAS` fijas (L27–L31), `PREFIJO_INE = '28079'` (L36), `barrio_codigo = distrito.(int)barrio` (L200) y `seccion_censal_codigo` con el prefijo (L202). La fuente (`FuenteCallejero.php` L11) y los ids CKAN (`config/geocodificacion.php` L19–L22) también son de Madrid.

**Qué hacer.**

- Una interfaz en el núcleo, `ImportadorCallejeroInterface` (en `app/Services/Geocodificacion/Callejero/`), que entrega filas con la forma de `callejero_portales`; la escritura por lotes, `callejero_importaciones` y la vigilancia siguen en el núcleo.
- La implementación de Madrid, `App\Municipios\Madrid\Callejero\ImportadorCallejeroMadrid`, con las columnas, la fuente CKAN, la regla del código de barrio y el prefijo **leído de `IdentidadMunicipio`** (no escrito). Los ids CKAN salen de `config/geocodificacion.php` a la configuración de Madrid (`config/municipios/madrid.php` o el manifiesto; elige uno y dilo en el CHANGELOG).
- El manifiesto declara `adaptadores.importador_callejero: madrid`; `callejero:importar` (`ImportarCallejeroCommand`) usa el importador que declara el paquete cargado y, si no hay ninguno, termina con un mensaje claro sin descargar nada.
- **El esquema de `callejero_portales` no se cambia** (TER-10, ver tarea 4.5).

**Tests.** `ImportacionCallejeroTest` en verde con sus asertos (configura `codigo_ine = 28079` en el «Dado» si hace falta). `TF-MUN-19`: sin importador declarado, `callejero:importar` termina con error, no hace ninguna petición HTTP (`Http::fake` sin llamadas) y no escribe en `callejero_importaciones` **[negativo]**.

## Tarea 3.4 — Geocodificador por municipio (TER-7, bloquea)

**Qué pasa hoy.** `app/Services/Geocodificacion/Adaptadores/CallejeroMadridGeocodificador.php`: rechaza si la localidad normalizada no es `'madrid'` (L74–L76), dice «El código postal … no es del municipio de Madrid» (L79) y devuelve `municipio: 'Madrid'` fijo (L314). El nombre de la clase está en `GeocodificadorService.php` (L5, L37), `Callejero/SeleccionDomicilio.php` (L9, L162–L164, L188) y `Console/Commands/NormalizarDirecciones.php` (L8, L100). Lo demás del adaptador trabaja sobre `callejero_portales` y no es de Madrid.

**Qué hacer.** El adaptador pasa a ser **genérico sobre el callejero local**: `CallejeroLocalGeocodificador`, **con el mismo identificador** en `geocoder.proveedor` (`callejero`), para que la configuración de staging no cambie. La localidad se compara con las formas de `localidades` del manifiesto (o, si no hay, con `IdentidadMunicipio::municipio()` normalizado); los mensajes dicen «del municipio de {municipio}»; el resultado devuelve `municipio` de `IdentidadMunicipio`. Actualiza los cuatro consumidores. Su PHPDoc deja de decir «del Ayuntamiento de Madrid».

**Tests.** `GeocodificadorCallejeroTest`, `AsignacionPorCallejeroTest`, `NormalizarPendientesCallejeroTest` y `DomicilioCallejeroTest` en verde **sin cambiar sus asertos** (solo la configuración del «Dado»). `TF-MUN-20`: con `municipio = Getafe`, `localidades = [getafe]` y un portal de prueba en `callejero_portales`, una dirección «…, Getafe» se normaliza y devuelve `municipio = Getafe`; «…, Madrid» se rechaza con un mensaje que nombra Getafe **[negativo]**.

## Tarea 3.5 — `ParserDireccion`: el código postal de la provincia configurada (TER-8, bloquea)

**Qué pasa hoy.** `app/Services/Geocodificacion/ParserDireccion.php` L211–L217: `extraerCodigoPostal()` solo reconoce `/\b(28\d{3})\b/` (provincia de Madrid). Lo usa el parser común: en otra provincia el código postal no se extrae y se pierde la validación por código postal en cualquier geocodificador.

**Qué hacer.** El prefijo de provincia sale de las dos primeras cifras de `IdentidadMunicipio::codigoIne()` (en Madrid, `28`: **la conducta en Madrid no cambia**). Sin código INE configurado, el parser reconoce cualquier código postal español (`01` a `52` seguido de tres cifras). El PHPDoc deja de decir «de Madrid». Si `ParserDireccion` no recibe dependencias hoy, pásale el prefijo por constructor o por parámetro; **no** leas la configuración desde dentro de un método privado.

**Tests.** Los tests del parser en verde sin cambiar asertos. `TF-MUN-21`: con `codigo_ine = 08019`, «Carrer de Mallorca 1, 08013 Barcelona» extrae `08013` y «…, 28013 Madrid» no extrae nada; sin código INE, ambos se extraen **[negativo: con el regex fijo el primer caso falla]**.

## Tarea 3.6 — `callejero:importar` solo si el municipio tiene callejero (TER-9, TER-11)

**Qué pasa hoy.** `routes/console.php` L35–L37 programa `callejero:importar` cada domingo a las 04:30 **en todas las instalaciones**, sin mirar el proveedor: en cualquier municipio bajaría cada semana unos 95 MB del callejero de Madrid (`config/geocodificacion.php` L24: `timeout_descarga` para «unos 95 MB»). La vigilancia sí distingue el proveedor (`VigilanciaSistema.php`, ~L172–L190; OTR-4, correcta).

**Qué hacer.** La tarea programada sigue declarada, pero con `->when(fn (): bool => …)`: solo corre si el paquete cargado declara un importador de callejero **y** `geocoder.proveedor = callejero`. La condición se evalúa **al ejecutar** (el cierre), no al cargar `routes/console.php`, que corre también sin base de datos (build, `config:cache`). Usa el mismo criterio que `VigilanciaSistema` para el proveedor, sin copiarlo (un método compartido). El comentario de L35–L36 deja de decir «de Madrid».

TER-11: `2026_11_25_100004_activa_geocodificador_callejero` (ya aplicada) no se toca. El cargador, si el paquete declara el geocodificador `callejero`, crea la clave `geocoder.proveedor` cuando no exista, con una descripción neutra (sin «de Madrid»), y no la cambia si existe.

**Test `TF-MUN-22`:** con `geocoder.proveedor = ninguno` o sin importador declarado, el evento `callejero:importar` del planificador no pasa sus filtros; con Madrid cargado y `proveedor = callejero`, sí **[negativo: sin el `when` el primer caso falla]**.

## Tarea 3.7 — Textos «callejero de Madrid» (TER-14, cosmético)

`app/Filament/Forms/CampoDomicilioCallejero.php` L17, L39; `Modules/Ciudadania/app/Http/Livewire/DomicilioCallejero.php` L13; `Modules/Ciudadania/resources/views/livewire/domicilio-callejero.blade.php` L7, L28, L80; `app/Jobs/NormalizarDireccionJob.php` L89: «callejero de Madrid», «fuera de Madrid». Pasan a «callejero municipal» / «fuera de {municipio}» con `IdentidadMunicipio`. Sin test propio: `DomicilioCallejeroTest` en verde (si algún aserto compara el texto literal, adáptalo y dilo).

## Tarea 3.8 — Test de arquitectura: nada de Madrid fuera del paquete (E.11 de la auditoría)

**Test `TF-MUN-23`** (`tests/Feature/Arquitectura/SinDatosMunicipalesEnNucleoTest.php`): recorre `vida/app` (salvo `app/Municipios/`), `vida/Modules/*/app`, `vida/Modules/*/resources`, `vida/resources`, `vida/config` (salvo `config/municipios/`), `vida/routes`, los seeders del camino general y los de los módulos, y falla si encuentra `28079`, `madrid.es`, «Vallecas», «Entrevías», «SAMUR», «Línea Madrid» o la palabra «Madrid» (sin distinguir mayúsculas). **Excepciones, en una lista explícita en el propio test y cada una con su motivo:** `vida/database/municipios/madrid/`, `vida/app/Municipios/Madrid/`, las migraciones ya aplicadas (no se tocan, regla 4), los mocks de prueba de TER-13 (`MockGeocodificador.php`, `HabitantesInventados.php`, `config/padron.php` L9; tarea 4.5), el conector ePob mientras no se mueva (tarea 4.2) y las líneas de ejemplo de un PHPDoc que digan «ej:». La lista **no** admite comodines por carpeta fuera de las dos del paquete. **Negativo:** el escáner aplicado a un texto de prueba con cada literal lo detecta. Si la tarea 8 del 11 al 14 dic ya dejó un recorrido de ficheros compartido, úsalo.

**Cierre de la fase 3:** `rg -n "28079" vida/app vida/Modules/*/app vida/config vida/routes` solo encuentra `app/Municipios/Madrid/` (o nada); `TF-MUN-23` en verde; CI en verde.

---

# Fase 4 — Molestos y cosméticos restantes (menor prioridad)

Van después de la fase 3 y en el orden que quieras; cada punto en su commit. Ninguno cambia conducta salvo lo que se dice.

**4.1 — Configuración del CIAM en PHP (CIAM-5).** Pasa a la **tarea 2.9** de la fase 2, con la decisión D3 del 14 dic 2026: es dato de producción de Madrid y va al paquete.

**4.2 — Conector del padrón ePob/Conecta (TER-12, molesta).** `Modules/Ciudadania/app/Services/Padron/Conectores/EpobConecta/*` (6 ficheros), su sección de `config/padron.php` (L59–L74) y su registro en `PadronService.php` (L10, L26) son del Padrón de Madrid. Está bien aislado tras `PadronConectorInterface`: muévelo a `vida/app/Municipios/Madrid/Padron/` con su configuración, **con el mismo identificador** en `padron.conector`, y que el manifiesto lo declare. Sin cambio de conducta: los tests del Padrón en verde, sin cambiar asertos.

**4.3 — Esquema del territorio (TER-5, molesta).** `barrios.codigo` es `char(3)` y `codigo_en_distrito` `char(2)` (`…_100001_create_barrios_table.php` ~L27–L29; `…_100002_create_secciones_censales_table.php` ~L31–L33): un distrito con 10 barrios o más rompe la regla de 3 cifras. Migración **nueva** que amplía las columnas (p. ej. a `string(10)` y `string(5)`), sin tocar datos. `distrito_id` obligatorio se mantiene: un municipio sin distritos usa el distrito «01», como hace el INE en sus códigos de sección (dilo en la `PD-…` de la documentación del paquete). Amplía `TF-MUN-18` con códigos de más de 3 cifras.

**4.4 — Dos verdades en los objetivos de las prestaciones (PRE-3, molesta).** `CatalogosSistemaSeeder.php` L19–L27 (`prestacion.objetivo_general` 01–08) usa etiquetas distintas de las `objetivos` de la Guía (p. ej. 02 «Inclusión social y empleo» frente a «Inclusión. Atención de necesidades básicas»), y `PrestacionesSeeder` ignora las de la Guía. **Solo una `DS-…`** con las dos listas lado a lado y las opciones (A: las de la Guía, al paquete; B: las del seeder, generales; C: las dos, con otro nombre). No cambies nada hasta la respuesta.

**4.5 — Lo que se deja como está, dicho.** Sin cambios de código, solo anotado en el CHANGELOG (y en la `PD-…` de la documentación del paquete):
- TER-10: `callejero_portales` tiene la forma del fichero de Madrid (`cod_ndp`, `cod_via`, `clase_via`, `particula_via`, `tipo_numero`; `CallejeroPortal.php` L11–L13, L33; `TipoNumeroCallejero.php` L6). Otro municipio traduce su callejero a esta forma en su importador (tarea 3.3).
- TER-13: los mocks de prueba (`MockGeocodificador.php` L16, L48, L61, L78, L96, L157; `HabitantesInventados.php` L45; `config/padron.php` L9) con datos de Madrid: son de tests y demo; quedan en la lista de excepciones de `TF-MUN-23`.
- LEG-2, LEG-3 y OTR-4: la auditoría los da por correctos (motor de consentimientos genérico, cabecera neutra del PDF del plan, vigilancia del callejero).
- OTR-1: lo resuelve `vida:crear-admin` (tarea 1 del 11 al 14 dic).

**4.6 — Organización (ORG-3, ORG-4, ORG-6, ORG-8; cosméticos).**
- ORG-3: `TiposUnidadOrganizativaSeeder` (L19–L26) sigue en el general (vocabulario editable); el paquete puede añadir tipos. Las UO de tipo `css`/`especializada` de `DemoWorldBuilder` las arregla la tarea 2.7.
- ORG-4 y ORG-6: las cabeceras de `CargosSeeder` (L9–L13), `RolesSugeridosCargoSeeder`, `TiposRelacionProfesionalSeeder` (L7–L12) y `ColectivosProtegidosSeeder` dicen «del Ayuntamiento de Madrid» o «basados en Madrid» y su contenido es genérico: corrige las cabeceras (si no lo hizo ya la tarea 1.3). `RolesSugeridosCargoSeeder` casa por **nombre** del cargo y `DemoWorldBuilder` (L188–L199) busca cargos con `LIKE`: anótalo en el CHANGELOG; no lo cambies aquí.
- ORG-8: los placeholders «CSS Vallecas», «CSS Arganzuela» (`UnidadOrganizativaResource.php` L57, `gestor-unidades-organizativas.blade.php` L76, `EstiloInformeResource.php` L84) pasan a ejemplos neutros (p. ej. «Centro de Servicios Sociales Norte»). `UoSeeder` (desarrollo, árbol de Madrid) no se toca.

**4.7 — Terminología «Ayuntamiento» y «PISO» (ORG-7, ORG-9; cosméticos).** «Compromisos del Ayuntamiento» está en la tabla `plan_actuaciones_ayuntamiento`, el modelo `PlanActuacionAyuntamiento` y la UI y el PDF; «PISO» en la tabla `piso_firmados`, `PisoFirmadoService` (L66, código documental `piso_firmado`) y la UI. **No renombres tablas, modelos ni códigos.** Solo una `DS-…`: ¿las etiquetas visibles («Compromisos del Ayuntamiento», «PISO») pasan a configuración o a un término neutro (p. ej. «Compromisos de la entidad», con `{entidad}`), o se quedan?

**4.8 — CIAM en comentarios y textos de ayuda (CIAM-8, cosmético) y en los constructores de demo (CIAM-6, molesta).**
- CIAM-8: los comentarios y ayudas que ponen el CIAM como ejemplo (`TipoPlanResource.php` L88, `RequisitoAccionResource.php` L170, `MisCasosQuery.php` L12, `MisCasosPage.php` L30, `TipoPlan.php` L24, `PlanDeIntervencion.php` L185 y L417, `AsignacionCentroService.php` L94, `FichaCiudadanoPage.php` L226, `AmbitoUsuario.php` L33, `CabeceraPersona.php` L32, `TipoCita.php` L24, `PendientesSalida.php` L30) pasan a hablar de la opción que de verdad decide (`inscripcion_libre`, `intervencion_comunitaria`, `admite_entrada_directa`). Después, añade «CIAM» a los literales de `TF-MUN-23`.
- CIAM-6: `DemoMundoAditivoBuilder.php` (L47–L55, L352, L376, L384), `Demo/AgendaCentroPruebaSeeder.php` (L48, L78–L93, L105, L153), `Demo/ConsentimientosPruebaSeeder.php` (L84, L110–L121, L186), `Demo/Scenarios/Ciam*.php` y `demo_ciam.yaml` (L27–L33, L74 y siguientes) conocen el CIAM por código (mapa escenario → clase `ciam_*`, centro por nombre, correos `*.ciam@vida.local`, tipo de plan `pia`, calles de Puente de Vallecas, `municipio = 'Madrid'`). Lo que se pueda declarar en el YAML del mundo (centro, tipo de plan, calles, municipio de las direcciones) sale del PHP al YAML; los escenarios con lógica propia se quedan. **Sin cambiar los datos que crea el mundo:** `tf_demo_ciam_*` en verde con sus asertos.

**4.9 — Idioma y zona horaria (OTR-3, cosmético).** `config/app.php` L68 (`timezone = 'UTC'`) y L81 (`locale` por defecto `en`). **No cambies nada:** cambiar la zona horaria afecta a todas las fechas guardadas. Solo una `DS-…` con la pregunta (¿se mantienen? ¿la zona horaria va al manifiesto del municipio, por Canarias?).

---

# Documentación (`PD-…` que Claude CLI propone)

Claude CLI **no** edita `docs/` ni `CLAUDE.md`. Abre estas `PD-…` en `propuestas-docs.md` con la plantilla del fichero (texto actual literal y texto propuesto completo), cada una en el paso en que el cambio se hace realidad (no antes):

1. **`docs/puesta-en-produccion.md` §7 y §7.1 (OTR-2), en la fase 1 y completada en la fase 2.** Hoy la tabla RB1 presenta como tipo (a), «común a cualquier organización», los distritos, barrios y secciones de Madrid, el SAMUR Social (junto a los colectivos protegidos), las 113 prestaciones de la Guía 2026, los 13 tipos de centro base, los tipos de plan y la UO raíz con `nombre_organizacion`; y la cabecera de `OrganizacionSeeder` los declara «datos de ejemplo… deben adaptarse»: se contradicen. Propón reescribir §7.1 con **un tipo nuevo, (m) «paquete municipal»**, que se carga con `vida:municipio:validar` y `vida:municipio:cargar <slug>` (explícitos, idempotentes, no pisan lo editado), y mover allí esas filas; los colectivos protegidos se quedan en (a) separados del SAMUR; la columna «Qué falla si falta» de los tipos de centro, planes y prestaciones remite a `vida:municipio:estado`. En §7, la secuencia del primer despliegue: `migrate` → `DatosInicialesSeeder` → `vida:crear-admin` → `vida:municipio:validar madrid` → `vida:municipio:cargar madrid`, y el aviso de que el general solo ya no permite crear centros ni abrir planes.
2. **`docs/puesta-en-produccion.md` §8 y §9.** §8.1 (crear el `adm_sistema` con `tinker`): lo cubre la `PD-…` de `vida:crear-admin` de la tarea 1 del 11 al 14 dic; si no está abierta, ábrela. §8.3 («revisar las 113 prestaciones») pasa a «si se ha cargado un paquete». §9 (callejero): solo si el paquete declara importador; `callejero:importar` usa el del paquete; la importación semanal solo corre con importador y `geocoder.proveedor = callejero`. Añade el paso de **transición de staging y producción de Madrid**: lanzar `vida:municipio:cargar madrid` una vez (no crea ni cambia nada, deja registrado el paquete; tarea 2.5), lo lanza Francisco.
3. **`docs/seeders.md`:** el reparto nuevo (general / paquete municipal / mundos) y la retirada de `MadridSeeder`.
4. **`docs/modulo-asignacion.md` §2** (citado por el PHPDoc de la migración `2026_09_30_100003` y de `SeccionCensal`): la carga territorial ya no es una migración; el prefijo INE sale de la configuración.
5. **`docs/geocodificacion.md`:** geocodificador genérico sobre el callejero local, importador por municipio, código postal por provincia.
6. **`docs/modulo-tipo-centro.md`, `docs/modulo-prestaciones.md` y `docs/modulo-consentimientos.md`:** dónde viven ahora los tipos de centro, la Guía y los textos de consentimiento del CIAM; el merge tag `{{municipio}}` y `{{entidad}}`.
7. **`docs/referencia/prestaciones-guia-2026.json`** (tarea 1.5): proponer borrarlo de `docs/referencia/` o dejarlo como referencia con una nota de que la copia que se carga está en el paquete.
8. **Documento nuevo `docs/paquetes-municipales.md`** (propuesto completo en la `PD-…`): formato del paquete (manifiesto, ficheros, columnas de los CSV, merge tags), reglas (explícito, idempotente, no pisa lo editado, sin contraseñas), cómo crear el paquete de otro municipio, municipios sin distritos (distrito «01»), adaptadores (`app/Municipios/<Municipio>/`) y cómo los mundos declaran su paquete.
9. **`docs/principios-vida360.md`:** un principio de una o dos líneas: «nada municipal en el núcleo: lo de un municipio va en su paquete o en su adaptador».

---

# `DS-…` que hay que abrir (la respuesta la registra Francisco)

Cada una en su tarea y antes de aplicarla; bloquea solo su tarea:

- Tarea 1.4: las tres fichas de `AreasEncargoSeeder`, ¿generales o municipales?
- Tarea 2.6: si se borra la clave `provincia` de las instalaciones existentes y si se añaden los merge tags `{{responsable_tratamiento}}` y `{{delegado_proteccion_datos}}`. (El responsable y el delegado ya están decididos, D2.)
- Tarea 2.1: solo si las prestaciones no caben en CSV sin pérdida.
- Tarea 2.3 (y 1.4): actualizar lo ya cargado cuando el paquete cambia, A (solo crear) o B (hash por registro).
- Tarea 2.7: tipo de las UO que crean los mundos, si no está claro.
- Tareas 4.4, 4.7 y 4.9: objetivos de las prestaciones, terminología, idioma y zona horaria.

Resueltas por Francisco el 14 dic 2026, ya no se abren: centros de Madrid en el paquete (D1); textos genéricos del responsable del tratamiento y del delegado (D2); configuración del CIAM como dato de producción (D3).

## Qué NO hacer

- **No ejecutar nada contra staging** ni contra ningún servidor (ni `vida:municipio:cargar`, ni migraciones).
- **No borrar ni renombrar migraciones ya aplicadas**; no tocar otras que `2026_09_30_100003` (cuerpo vacío) y `2026_11_12_100004` (constantes congeladas, misma conducta). No crear migraciones que borren datos de Madrid de instalaciones existentes.
- **No cargar un paquete municipal por defecto** desde ningún seeder, migración ni tarea programada.
- **No pisar en el cargador lo que el administrador haya editado**, ni reactivar lo desactivado.
- **No inventar datos municipales** (centros, UO, cargos concretos): en centros y UO, solo lo de `docs/referencia/madrid/` (D1, revisado por Francisco el 14 dic) y lo que ya hay en el repositorio; no añadas Espacios de Igualdad, los 3 Puntos Municipales del Observatorio Regional de VG, los otros CIAM ni los centros sociales comunitarios; el responsable del tratamiento y el delegado, con los textos genéricos de D2.
- **No tocar** las contraseñas, `CredencialesDemo`, `vida:crear-admin` ni la negativa en producción de los mundos y de `DemoWorldsPage` (tarea 1 del 11 al 14 dic), salvo para añadir la comprobación del paquete **después** de la de producción.
- **No renombrar** tablas, modelos ni códigos de sistema (`plan_actuaciones_ayuntamiento`, `piso_firmados`, `piso_firmado`, el identificador `callejero` de `geocoder.proveedor`, el de `padron.conector`).
- **No tocar** `CLAUDE.md` ni `docs/` (tampoco `docs/referencia/`): lo de `docs/` va como `PD-…`.
- **No añadir entradas a** `vida/phpstan-baseline/`. Pint y PHPStan del CI en verde.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero (con `git mv` para mover datos). No añadir `.claude/hooks/__pycache__/`.

## Comprobaciones (no son tests PHPUnit)

- `CI-01`: cada commit solo toca los ficheros de su tarea y los de la raíz que le corresponden; ninguno toca `CLAUDE.md` ni `docs/`.
- `CI-02`: `git log --diff-filter=DR --name-only -- 'vida/database/migrations' 'vida/Modules/*/database/migrations'` sobre los commits de esta instrucción: ninguna migración borrada ni renombrada.
- `CI-03`: al cerrar la fase 1, `rg -n "Madrid" vida/database/seeders/DatosInicialesSeeder.php` y lo que llama vacío (salvo cabeceras ya corregidas que no lo nombren); `rg -n "\.\./docs" vida/app vida/Modules vida/database` vacío.
- `CI-04`: al cerrar la fase 3, `rg -n "28079" vida/app vida/Modules/*/app vida/config vida/routes` solo en `app/Municipios/Madrid/` y `config/municipios/` (o vacío).
- `CI-05`: `git diff` sin líneas `+` nuevas en `vida/phpstan-baseline/`.
- `CI-06`: `gh run list --workflow quality.yml --limit 1` en `success` sobre el último commit de cada fase, con el SHA y el id del run en SESSION y CHANGELOG. Si sale en rojo, no lo arregles a ciegas: copia los errores, para y abre una `DS-…`.
- `CI-07`: cada `DS-…` y `PD-…` abierta está en su fichero, con la pregunta literal y las opciones.

## Al terminar

Commits sugeridos (conventional commits; uno por paso):

- `refactor(instalacion): MadridSeeder provisional con lo municipal del camino general`
- `fix(organizacion): la migración territorial no carga Madrid en instalaciones nuevas`
- `refactor(instalacion): DatosInicialesSeeder sin datos de Madrid` (uno por grupo de seeders si sale grande)
- `fix(instalacion): los seeders municipales fallan con mensaje en vez de saltar en silencio`
- `refactor(prestaciones): la Guía 2026 se lee del paquete de Madrid, no de docs/`
- `feat(municipios): paquete madrid y manifiesto`, `feat(municipios): vida:municipio:validar`, `feat(municipios): vida:municipio:cargar y vida:municipio:estado`, `test(municipios): equivalencia con la instalación de hoy`, `test(municipios): transición de staging`
- `feat(organizacion): identidad del municipio y merge tag {{municipio}}`
- `refactor(demo): los mundos declaran su paquete y referencian por código`
- `refactor(centro): MigracionTipoCentro sin datos de Madrid`
- `refactor(territorio): prefijo INE y columnas del proyecto`, `refactor(callejero): importador por municipio`, `refactor(geocodificacion): geocodificador del callejero local y código postal por provincia`, `fix(planificador): callejero:importar solo con importador`, `test(arquitectura): nada de Madrid en el núcleo`
- Fase 4: uno por punto.

**CHANGELOG-122026.md**, una entrada por paso: qué se movió y adónde; los recuentos del paso 0; en cada test, qué rompiste para el negativo; las diferencias declaradas de `TF-MUN-11`; las `DS-…` y `PD-…` abiertas; el id del run en verde.
**SESSION.md:** estado de cada fase y tarea (hecha, o la `DS-…` que la bloquea), el run de «Calidad de código» (SHA e id) y, en «Siguiente paso propuesto», que **en staging hay que lanzar una vez `vida:municipio:cargar madrid`** (lo hace Francisco; no cambia nada y deja el paquete registrado).
**BACKLOG.md:** la entrada de §1.4 «Separar lo de Madrid del núcleo» (ya subida con esta instrucción): al cerrar cada fase, anota la fase hecha con la fecha y los commits; al terminar, déjala en «hecho».

## Tabla de hallazgos de la auditoría y dónde se tratan

| Hallazgo | Gravedad | Tarea |
|---|---|---|
| CIAM-1 consentimientos por nombre de centro | molesta | 1.3, 1.4, 2.1 |
| CIAM-2 textos de consentimiento | molesta | 2.1, 2.6 |
| CIAM-3 tipo `ciam` en `centro.tipo` | molesta | 1.3, 2.1 |
| CIAM-4 `MigracionTipoCentro` | **bloquea** | 2.8 (y 2.7, L103) |
| CIAM-5 configuración del CIAM en PHP | molesta | 2.9 (D3) |
| CIAM-6 CIAM en los constructores de demo | molesta | 4.8 |
| CIAM-7 migraciones sobre el tipo `ciam` | cosmético | 1.2 (no se tocan), 2.1 (el paquete lo trae) |
| CIAM-8 CIAM en comentarios | cosmético | 4.8 |
| TER-1 migración que carga Madrid | **bloquea** | 1.2 |
| TER-2 distritos, barrios y secciones | **bloquea** | 1.3, 2.1, 3.2 |
| TER-3 `CargaUnidadesTerritoriales` | **bloquea** | 3.2 |
| TER-4 `SeccionCensal::PREFIJO_MUNICIPIO` | **bloquea** | 3.1 |
| TER-5 esquema de barrios y secciones | molesta | 4.3 |
| TER-6 `ImportadorCallejero` | **bloquea** | 3.3 |
| TER-7 `CallejeroMadridGeocodificador` | **bloquea** | 3.4 |
| TER-8 código postal `28\d{3}` | **bloquea** | 3.5 |
| TER-9 `callejero:importar` para todos | molesta | 3.3, 3.6 |
| TER-10 esquema de `callejero_portales` | molesta | 4.5 (se deja, documentado) |
| TER-11 migración que activa el geocodificador | cosmético | 3.6 |
| TER-12 conector ePob en el núcleo | molesta | 4.2 |
| TER-13 mocks con datos de Madrid | cosmético | 4.5, excepción de `TF-MUN-23` |
| TER-14 textos «callejero de Madrid» | cosmético | 3.7 |
| TER-15 mundos con distrito por nombre | molesta | 2.7 |
| ORG-1 configuración con valores de Madrid; `municipio` y `provincia` sin leer | molesta | 1.3, 2.6 |
| ORG-2 `UnidadOrganizativaRaizSeeder` | molesta | 1.3, 2.1 |
| ORG-3 vocabulario de tipos de UO; UO `css`/`especializada` | cosmético | 2.7, 4.6 |
| ORG-4 cabeceras «de Madrid» en cargos | cosmético | 1.3, 4.6 |
| ORG-5 SAMUR Social | molesta | 1.3, 2.1 |
| ORG-6 colectivos «basados en Madrid» | cosmético | 1.3, 4.6 |
| ORG-7 «Compromisos del Ayuntamiento» | cosmético | 4.7 (`DS-…`) |
| ORG-8 placeholders «CSS Vallecas» | cosmético | 4.6 |
| ORG-9 «PISO» | cosmético | 4.7 (`DS-…`) |
| PRE-1 Guía 2026 en el camino general y en `docs/` | **bloquea** | 1.3, 1.5, 2.1 |
| PRE-2 prestaciones → tipos de centro por código | molesta | 2.1, 2.2 |
| PRE-3 dos listas de objetivos | molesta | 4.4 (`DS-…`) |
| PRE-4 `TipoPlanSeeder` y `css_general` | molesta | 1.3, 1.4 |
| PRE-5 tipos de centro sin UO, `continue` | molesta | 1.3, 1.4 |
| PRE-6 `AreasEncargoSeeder` por nombre de ficha | molesta | 1.4 |
| PRE-7 códigos de tipo de centro en `DemoWorldBuilder` | molesta | 2.7 |
| LEG-1 «Madrid, {{fecha}}» y falta `{{municipio}}` | molesta | 2.1, 2.6 |
| LEG-2 motor de consentimientos | cosmético (correcto) | 4.5 |
| LEG-3 cabecera del PDF del plan | cosmético (correcto) | 4.5 |
| OTR-1 `adm_sistema` con `tinker` | molesta | tarea 1 del 11 al 14 dic |
| OTR-2 runbook §7.1 | molesta | Documentación, `PD-…` 1 |
| OTR-3 zona horaria y locale | cosmético | 4.9 (`DS-…`) |
| OTR-4 vigilancia del callejero | cosmético (correcto) | 3.6, 4.5 |

46 hallazgos: 9 bloquean (CIAM-4, TER-1, TER-2, TER-3, TER-4, TER-6, TER-7, TER-8, PRE-1), 22 molestan y 15 son cosméticos. Ninguno queda fuera.

## Apéndice — Entrada de `BACKLOG.md`

Ya está subida (§1.4 «Separar lo de Madrid del núcleo»). No hay que añadir otra.
