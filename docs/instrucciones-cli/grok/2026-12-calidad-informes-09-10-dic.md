# Instrucciones CLI — Informes de calidad del 9 y 10 de diciembre: la regla de personas protegidas en un solo sitio y aplicada a la lista de informes, comentarios huérfanos con una comprobación que no depende de frases, `VigilanciaSistema` por comprobaciones, canales de la cita sin copias y las asperezas de Comunicaciones

**Origen:** informes de calidad del 2026-12-09 (periodo del 8 al 9 dic, `3a61901..cc878f6`) y del 2026-12-10 (periodo del 9 al 10 dic, `f66f321..680d1ff`). Francisco los leyó y el 2026-12-10 pidió «unas instrucciones para resolver los hallazgos de los dos últimos días». Del informe del 8 de dic se recoge también lo que sigue abierto en el código (la duplicación con `MotivoCuadranteVacio`, tarea 3); el resto de aquel informe ya está hecho o aplicado.
**Estado:** listo para aplicar. Medido sobre `master` en `11a6b3ec` (los comentarios de línea de abajo son de ese commit; si algo se ha movido, para y abre una `DS-…`). El Padrón (`docs/instrucciones-cli/2026-12-padron-conectores.md`) va por su paso 2: **no interrumpas un paso a medias**. Cierra el paso en curso y empieza por la tarea 1 de este fichero antes del paso siguiente del Padrón, porque la tarea 1 es de gravedad alta.
**Quién aplica qué:** Claude CLI toca código de aplicación (`vida/app`, `vida/Modules/*/app`, vistas de los módulos), tests, `vida/scripts/` y los ficheros de la raíz que le corresponden: `CHANGELOG-122026.md`, `SESSION.md`, `BACKLOG.md`, `propuestas-docs.md` y `decisiones-sesion.md`. **No** toca `CLAUDE.md` ni `docs/` (el gancho lo impide): lo que tenga que ir allí va como `PD-…`.
**Fuera de este encargo:** `DS-2026-12-08-01` (merge tags de informes sin número de expediente ni datos del plan). Es una decisión de Francisco, sigue esperando respuesta y **no se toca** hasta que conteste.

Lee primero:

- `CLAUDE.md` §2 «PHPDoc y comentarios» (la regla: *solo se escribe lo que el código no dice*), «Análisis estático (PHPStan)» y «Tests» (máximo de 15 ficheros de test por ejecución), §3 (colectivos protegidos: restricción que nunca se relaja) y §4 punto 5 (un commit por paso; lo compartido, antes que quien lo usa).
- `docs/decisiones-tecnicas.md` §3.6 (el binding encuentra, la policy decide) y `docs/principios-vida360.md` §3.1 y §4.2 (sin valores de negocio fijados en el código).
- `docs/instrucciones-cli/2026-12-cierre-1-0.md`, P4 (lista de documentos con personas protegidas, `TF-CIE-18` y `19`), P7 (canal en el historial de la cita, `TF-CIE-11` y `12`), P8 y P9 (vigilancia y Comunicaciones).
- `docs/instrucciones-cli/grok/2026-12-limpieza-comentarios-modulos.md` (`CI-08`) y `docs/instrucciones-cli/grok/2026-12-fuentes-protegidas-decisiones-sesion.md` (cómo se abre una `DS-…` y una `PD-…`).
- Los informes de calidad del 9 y del 10 de dic, que tiene Francisco; lo esencial de cada hallazgo está en este fichero.

Si lo que ves en el código no coincide con lo que dice aquí (líneas movidas, un test con otro nombre, un permiso distinto), **para y abre una `DS-…`**.

## Regla

1. **Sin cambio de conducta**, salvo lo declarado: la tarea 1 **cierra una fuga** (la lista de informes deja de mostrar a las personas protegidas que el usuario no puede ver) y la tarea 3 puede cambiar la fecha que manda en la comprobación de centros (ver 3.1). Todo lo demás es refactor: los tests que pasaban antes pasan después, sin tocarlos salvo los `use`.
2. **Un commit por paso** (CLAUDE.md §4). Lo que toca modelos o servicios compartidos (`AmbitoUsuario`, `HistoriaSocial`, `CiudadanoPolicy`) va en commit propio y **antes** que el recurso que lo usa.
3. **«El binding encuentra, la policy decide.»** La regla de quién ve a una persona protegida es de las policies y del ámbito (`AmbitoUsuario`, `EncargosDeUsuario`, `AccesoProtegido`). Las listas no la reinventan: la consultan.
4. **Los valores de negocio no se fijan en el código** (estados, canales, etiquetas, plazos). Si hace falta un valor que nadie ha dado, es una `DS-…`.
5. **Comentarios y PHPDoc: regla de `CLAUDE.md` §2** desde el primer commit del código nuevo.
6. **No repitas lo que ya cubren PHPStan, Pint y Rector.** Tipos, imports sobrantes y estilo no son parte de este encargo.

## Paso 0 — Comprobar antes de tocar nada

```
git pull origin master
gh run list --workflow quality.yml --limit 1
```

El último run de «Calidad de código» tiene que estar en verde. Si no, para: no empieces con el CI en rojo.

## Orden de trabajo y commits

De mayor a menor gravedad. Una tarea por commit (o los que se indican), cada una cerrada con sus tests, CHANGELOG, SESSION y push antes de empezar la siguiente:

1. **Alta.** La regla de visibilidad de personas protegidas, en un sitio, y aplicada a `InformeResource` y a cualquier otro listado que la salte.
2. **Media.** Docblocks huérfanos y comentarios obsoletos, y una comprobación que los detecte sin lista de frases.
3. **Media-baja.** `VigilanciaSistema` por comprobaciones; la de centros reutiliza `MotivoCuadranteVacio`.
4. **Baja.** Canales de la cita: una sola fuente para etiquetas y valores.
5. **Baja.** Comunicaciones: tres asperezas.
6. **Baja, condicional.** Los scripts de la limpieza de comentarios, si todavía existen.

## Tarea 1 — La regla de personas protegidas, en un solo sitio (informe del 10 dic, hallazgo 1; gravedad alta)

**Qué pasa hoy.** `0a512972` (P4) añadió `CiudadanoPolicy::protegidasNoVisibles()` (`app/Policies/CiudadanoPolicy.php` L245–L291): una **segunda implementación, en SQL a mano,** de `view()`. Su propio comentario lo reconoce («Si se toca `view()`, se toca esto»). Tiene tres problemas:

- Copia la «historia principal» de `obtenerHistoriaPrincipal()` en un subselect `whereRaw` (L271). Y esa definición ya está **escrita dos veces en PHP** (`CiudadanoPolicy::obtenerHistoriaPrincipal()` L336 y `AmbitoUsuario::historiaAbiertaDe()` L228), con la lista `['abierta', 'en_seguimiento']` repetida además en `AvisoPlazasService` (L123) y `SolicitudPrestacionService` (L105).
- Usa estados como literales: `'abierta'`, `'en_seguimiento'`, `'cerrado'` (plan, que sí tiene enum: `EstadoPlan::Cerrado`) y `'aprobado'` (acceso, que ya tiene su criterio en `AccesoProtegido::scopeVigentePara()`, L86). `HistoriaSocial` y `AccesoProtegido` **no tienen enum de estado**: no lo inventes (regla 4); usa una constante y un scope en el propio modelo.
- Solo lo usa `DocumentoResource::getEloquentQuery()` (L128–L149). **`InformeResource` no filtra** (`table()` L151–L165 solo limita por UO de la plantilla): `adm_sistema` y la supervisión con `intervencion` ven en la lista el nombre y el apellido de la persona protegida y la plantilla de sus informes, aunque no puedan abrirlos (`InformePolicy::view`). «Colectivos protegidos inaccesibles fuera de la UO responsable» es una de las restricciones que `CLAUDE.md` §3 dice que nunca se relajan. Hoy en staging no hay informes de protegidas, pero el código lo permite. La entrada del BACKLOG §1.1 «Lista de informes del backoffice con personas protegidas» (2026-12-09) es esta misma.

Además, no hay ningún test que diga que las dos versiones de la regla coinciden: un cambio de `view()` (RN-17, F3-3) puede no llegar a la versión SQL sin que nada lo detecte. `CiudadanoPolicy` (356 líneas) empieza a hacer de constructor de consultas.

**Qué hacer, en cuatro commits:**

**Commit 1.1 — Las piezas compartidas, una vez.**

- En `HistoriaSocial`: una constante con los estados que cuentan como historia abierta (`['abierta', 'en_seguimiento']`) y un scope que expresa «la historia principal de la persona» (la más reciente y abierta, con el mismo desempate que hoy: `created_at` y después `id` descendentes). Lo usan `CiudadanoPolicy::obtenerHistoriaPrincipal()` y `AmbitoUsuario::historiaAbiertaDe()` (que pasan a **una sola** implementación; si una delega en la otra, mejor) y la consulta SQL nueva. Si el desempate por `id` cambia el resultado de `latest()` en algún caso, es un cambio de conducta: no lo hagas, abre una `DS-…`.
- En `AccesoProtegido`: un scope sin usuario ni persona fijos (`vigentes()`: `aprobado` y sin caducar) que reutiliza `scopeVigentePara()`. Así el literal `'aprobado'` y la comparación con `acceso_valido_hasta` viven en un solo sitio.
- Los literales `'cerrado'` pasan a `EstadoPlan::Cerrado->value` en `AmbitoUsuario::uoIdsPlanesEnCurso()` (L170), `AmbitoUsuario::restringirHistoriasGestionables()` (L202) y en la consulta nueva.

**Commit 1.2 — El servicio de consulta.** Saca `protegidasNoVisibles()` de la policy a un servicio (`App\Services\Ambito\VisibilidadProtegidas`; si prefieres `App\Services\VisibilidadProtegidas`, junto a `AmbitoUsuario`, uno solo) con un método que devuelva la subconsulta de ids de las personas protegidas que el usuario no ve. Reutiliza `AmbitoUsuario` (`uoIdsProtegidos()`) y `EncargosDeUsuario`, y los scopes del commit 1.1. La rama de «equipo de un plan en curso» no se escribe una tercera vez: comparte con `AmbitoUsuario::restringirHistoriasGestionables()` el fragmento «planes no cerrados de centros de estas UO». `CiudadanoPolicy::view()` **sigue decidiendo**; la policy no conserva `protegidasNoVisibles()` (se borra, no se deja de alias). `DocumentoResource::getEloquentQuery()` pasa a usar el servicio. Comentario del servicio: una línea que cite RN-17 y F3-3 y diga que la decisión es `CiudadanoPolicy::view()` y que el test de paridad la ata.

**Test de paridad, en este mismo commit — `TF-AUT-17`.** Dado/Cuando/Entonces, con una matriz de usuarios y otra de personas, y para **cada par** comprobar que `$usuario->can('view', $persona)` es verdadero **si y solo si** la persona **no** está en la subconsulta de ocultas.
- Usuarios: profesional de encargo (con encargo aceptado, y con encargo no aceptado); `historia.leer` con UO de la historia **dentro** de sus UO protegidas y **fuera** de ellas; equipo de un plan en curso en su UO; con acceso aprobado vigente, caducado, denegado y pendiente; supervisión con `intervencion`; `adm_sistema`; sin permisos.
- Personas: protegida con historia abierta en su UO, con historia en otra UO, con plan en curso en una UO distinta de la de la historia, con plan cerrado, **sin historia**, con historia cerrada; y no protegida (control: nunca aparece en la subconsulta). Incluye la persona con la historia marcada `ciudadano_protegido` y la persona sin marcar, porque `AmbitoUsuario::historiaProtegida()` y `consultaExternaPermitida()` no leen el mismo indicador: si la paridad falla ahí, es un hallazgo real; **no lo arregles a ojo, abre una `DS-…`**.
- **Negativo comprobado:** rompe a propósito, una cada vez, cada una de las ramas de la consulta (encargo, historia en UO protegida, plan en curso, acceso aprobado) y el test tiene que fallar. Pega en el CHANGELOG qué rama rompiste y qué par falló (como se hizo con `TF-QC-31`).

**Commit 1.3 — `InformeResource`.** Aplica el mismo filtro a `InformeResource` por `informes.ciudadano_id` (en `getEloquentQuery()`, para que lo respeten la lista, la búsqueda y la página de detalle por URL directa, además de la tabla). Mantiene el filtro actual por UO de la plantilla de `table()`. **Test `TF-AUT-18`:** un informe de una persona protegida que el usuario no ve **no aparece** en `InformeResource` para `adm_sistema` ni para la supervisión con `intervencion` **[negativo]**; sí aparece para quien la ve (por ámbito RN-17 o con acceso aprobado vigente), y los informes de personas no protegidas se siguen viendo igual. La página de detalle por URL directa da 403 o 404, no el informe. Cierra la entrada del BACKLOG §1.1.

**Commit 1.4 — El inventario del resto de listados.** Busca **todas** las listas y búsquedas que enseñan datos de personas, informes, documentos o historias y no pasan por `view` fila a fila ni por el servicio nuevo. Puntos de partida (no son una lista cerrada): `app/Filament/Resources/AuditResource.php` L84–L88 y `ViewAudit.php` L42 (enseñan `CIU-<id>`: decide si basta con el id), `Modules/Documentos/app/Http/Livewire/DocumentosCiudadano.php` (L161 y L214: otros vinculados), `Modules/Intervencion/app/Http/Livewire/BuscarCiudadanoPage.php` (L138, L156, L186), `MisCasosPage.php` (L214, L311), `MisEncargosPage.php` (L137), `Modules/Supervision/app/Http/Livewire/CasosProfesional.php` (L73), `Modules/Ciudadania/app/Http/Livewire/UnidadConvivenciaPanel.php` (L225), `RelacionesPersona.php` (L240), `Modules/Prestaciones/app/Http/Livewire/SolicitudPrestacionPage.php` (L229), `Modules/Agenda/app/Services/Citas/BuscadorPersonasCita.php` (L45), `Modules/Agenda/app/Livewire/Citas/Concerns/BuscaCitasEnAgenda.php` (L42) y `Modules/Mensajes/app/Livewire/PanelRedaccion.php` (L168, L285). La mayoría usa `withoutGlobalScope(AmbitoUoScope::class)` para ver personas fuera de su ámbito **a propósito** (consulta de Nivel 2).
- Anota el resultado en una tabla del CHANGELOG: lista, qué dato de la persona enseña, cómo filtra hoy (`view` por fila / servicio / nada).
- **Corrige solo** lo que enseña datos de una persona protegida a quien no puede `view` y **no es deliberado**, con el servicio y con su test (`TF-AUT-19` en adelante, uno por lista, con negativo).
- Si una búsqueda enseña a la protegida **a propósito** (p. ej. para poder pedir acceso, Nivel 3), **no la cambies**: déjala anotada y abre una `DS-…` con la pregunta literal. Eso es decisión de Francisco.

**Aceptación de la tarea 1.** Ninguna otra clase contiene el SQL de «historia principal» ni los literales `'abierta'`, `'en_seguimiento'` y `'aprobado'` fuera de `HistoriaSocial` y `AccesoProtegido`; `protegidasNoVisibles` ya no existe; `TF-AUT-17` y `18` en verde con el negativo comprobado; `DocumentosProtegidasListaTest` (`TF-CIE-18` y `19`) y `AdmSistemaSinContenidoTest` (`TF-CIE-15` a `17`) siguen en verde sin tocarlos.

## Tarea 2 — Docblocks huérfanos y comentarios obsoletos, y una comprobación que no dependa de frases (informe del 10 dic, hallazgo 2; informe del 9 dic, hallazgo 3; gravedad media)

**Qué pasa hoy.** Justo después de cerrar la limpieza (39 220 → 26 945 líneas de comentario) entró ruido nuevo, y los `TF-QC-19` a `31` solo buscan frases que había antes, así que no lo ven:

- `app/Models/User.php` L205 (`e14abff0`): `sendPasswordResetNotification()` se insertó entre el docblock de `canAccessPanel()` («Solo roles de gestión y supervisión pueden acceder al panel de administración.») y su método; el comentario queda encima de otro y `canAccessPanel()` se queda sin el suyo. Además, el comentario dice «roles» y el método comprueba `backoffice.acceder` (no por el nombre del rol: `accedeAlBackoffice()`), así que al devolvérselo reescríbelo con lo que hace, no lo copies.
- `Modules/Agenda/app/Livewire/Citas/CitaPage.php` L63 (`26105c97`): `mount()` conserva «Carga la cita (la ruta ya ha comprobado `view`)» y apila encima el nuevo (registro de acceso, P5). Fusiónalos en uno.
- `Modules/Agenda/app/Services/Citas/CitacionService.php` L417 (`f04b98d0`): al mover `yaEmpezo()` a `Cita`, quedó suelto «/** Si la hora de la cita ya pasó. */» sobre el docblock del método siguiente. Bórralo.
- `app/Services/Sistema/VigilanciaSistema.php` L41: la cabecera dice «El correo queda para cuando VIDA envíe correos (B1, aplazado…)» y `2af8561f` ya envía ese correo. Corrígela (los fallos nuevos se avisan en VIDA y por correo a cada `adm_sistema`). Si la tarea 3 va a reescribir la cabecera, igualmente se hace aquí, en este commit.
- Los resúmenes de una línea en métodos públicos de policies que solo verbalizan el método (informe del 9 dic). Un barrido rápido encuentra 8: `TipoCentroPolicy` («Programar una denominación nueva.», «Gestionar los cierres de calendario comunes del tipo.»), `CentroPolicy` («Programar una denominación nueva del centro.»), `ElementoDirectorioPolicy` («Ver el directorio.», «Ver la ficha y sus contactos.»), `VinculoComunitarioPolicy` («Ver los vínculos del centro.», «Editar un vínculo activo.») y `ContactoComunitarioPolicy` («Editar un contacto activo o marcarlo como referencia.»). Los que aportan algo («Dar de baja un tipo (además, sin centros activos: RN-11)») se quedan. Cada uno, a mano: si lleva un porqué, una RN o una restricción, se queda; si solo repite el verbo del método, se borra. Busca los demás con el mismo criterio en `app/Policies` y `Modules/*/app/Policies`.

**Qué hacer, en dos commits:**

**Commit 2.1 — Las correcciones de arriba**, solo comentarios y docblocks. `CI-08` (tokens idénticos) sobre los ficheros cambiados.

**Commit 2.2 — Las comprobaciones, sobre `app/` y `Modules/*/app`.** Añade a `Tests\Support\ComentariosDeRelleno` y a un test de arquitectura (`tests/Feature/Arquitectura/`) **comprobaciones estructurales que no dependen de frases**:

- **`TF-QC-32`:** (1) un cierre de docblock seguido, sin código entre medias, de otro docblock; (2) un docblock al final de una clase sin declaración detrás. Usa `token_get_all()` (como `ci08.php`), no expresiones sobre el texto. **Negativo comprobado antes de corregir:** ejecuta la comprobación sobre los tres casos de arriba tal cual estaban (`git stash` o el commit anterior) y pega en el CHANGELOG que el test los encuentra, y el resultado limpio después de corregirlos.
- **`TF-QC-33`:** la comprobación general y barata del informe del 9 dic: (a) `@param Tipo $x` cuyo tipo es un tipo nativo simple que ya dice la firma (`int`, `string`, `bool`) y **sin** descripción, o con una descripción que solo repite el tipo o el nombre (los tipos que PHPStan necesita, como `list<int>` o `array{…}`, **siguen permitidos**); (b) un docblock de una línea en un método público de policy que sea solo el verbo de la habilidad («Ver…», «Crear…», «Editar…», «Programar…») sin ningún matiz. **Si hay muchos falsos positivos, deja (b) fuera y anótalo en el CHANGELOG.** Si (a) encuentra más de unas decenas, **no reescribas comentarios en este commit**: lista los hallazgos en el CHANGELOG, abre una `DS-…` con el recuento y deja (a) fuera hasta que Francisco decida.
- **No hay comprobación general de «comentario obsoleto»**: un comentario que describe algo que el código ya no hace no se detecta sin una lista de frases, y eso es lo que se quiere evitar. Anótalo en el CHANGELOG; la defensa es la regla de `CLAUDE.md` §2 y la revisión.

**Aceptación de la tarea 2.** Los tres docblocks corregidos y la cabecera de `VigilanciaSistema` al día; `TF-QC-32` en verde sobre todo `app/` y `Modules/*/app` (y en rojo con los tres casos antiguos); `TF-QC-33` en verde o con lo que queda fuera explicado; `CI-08` OK; los `TF-QC-19` a `31` siguen en verde.

## Tarea 3 — `VigilanciaSistema` por comprobaciones, y la de centros reutiliza `MotivoCuadranteVacio` (informe del 10 dic, hallazgo 3; informe del 8 dic, hallazgo 1; gravedad media-baja)

**Qué pasa hoy.** `App\Services\Sistema\VigilanciaSistema` (439 líneas) tiene 10 comprobaciones heterogéneas (`planificador`, `colaFallidos`, `callejero`, `antivirus`, `herramientasPdf`, `disco`, `configuracionCentros`, `colectivosProtegidos`, `tiposPlan`, `prestacionesSinTipoCentro`), más el aviso interno y el correo. Cada vigilancia nueva la engorda y acopla `app/` a modelos de Intervención, Organización, Prestaciones, Agenda y Comunicaciones a la vez. Las pruebas de una comprobación tienen que montar el servicio entero (de ahí el trait `CatalogosVigilados`). El correo construye el `Aviso` en línea (L128), mientras que los de contraseña tienen su factoría (`App\Services\Auth\AvisosContrasena`). Y `configuracionCentros()` (L288) **vuelve a escribir** las tres condiciones de «cuadrante sin huecos» que ya están en `Modules/Agenda/app/Services/MotivoCuadranteVacio.php`: solo reutiliza las constantes de texto, y las calcula distinto (la vigilancia usa `HorarioCentro::vigenteDelCentro()` con la fecha de hoy y `whereDate`; `MotivoCuadranteVacio` usa el horario vigente el primer día del mes y perfiles que se solapan con el mes).

**Qué hacer, en tres commits:**

**3.1 — Una sola definición de «el centro no tendría huecos».** Añade a `MotivoCuadranteVacio` un método público `todosEn(Centro $centro, CarbonInterface $fecha): list<string>` que devuelva **todos** los motivos, no solo el primero, reutilizando `delHorario()` y una única consulta de perfiles vigentes (un scope `vigentesEn($fecha)` en `PerfilHorarioProfesional`; la misma consulta aparece en `CuadranteGeneratorService`, `SemanaTipoComponent` y `ExcepcionesSupervisorPage`: úsalo en `MotivoCuadranteVacio` y, **solo si el resultado es idéntico,** en esos tres; si no, déjalos y anótalo). `delMes()` y `VigilanciaSistema::configuracionCentros()` lo usan; la vigilancia pierde sus consultas a `HorarioCentro` y `PerfilHorarioProfesional` y los `use` que sobren. **No cambies el comportamiento del materializador.** La fecha que manda en la vigilancia (hoy) y la del cuadrante (primer día del mes) pueden dar resultados distintos con un horario que entra en vigor a mitad de mes: deja la decisión en `decisiones-sesion.md` como `DS-…` **con la opción que has implementado y por qué**, y fíjala con un test en `VigilanciaConfiguracionCentrosTest` (`TF-BLQ-64`: un horario que entra en vigor a mitad del mes actual).

**3.2 — Una clase por comprobación.** Interfaz `ComprobacionVigilancia` (`comprobar(): ?FalloVigilancia`) y una clase pequeña por cada una de las 10 comprobaciones, en `App\Services\Sistema\Comprobaciones\` salvo las de dominio, que se quedan en su módulo (la de centros, junto a Agenda/Centro; las de colectivos protegidos, tipos de plan y prestaciones, en Organización, Intervención y Prestaciones) para que `app/` deje de importar sus modelos. Se registran con un **tag** en el contenedor. `VigilanciaSistema` solo recorre las comprobaciones, deduplica por huella y avisa. Mueve el `Aviso` del correo a una factoría `AvisosSistema::falloVigilancia()`, como `AvisosContrasena`. **Sin cambios de comportamiento: los tests de vigilancia actuales (`VigilanciaSistemaTest`, `VigilanciaCatalogosTest`, `VigilanciaConfiguracionCentrosTest`) tienen que pasar sin tocarlos, salvo los `use`.** El mismo `clave`, `titulo`, `detalle` y `huella` que hoy en cada fallo (los avisos ya enviados no deben repetirse al desplegar: ver `CLAVE_ACTIVOS`). Un test (`TF-BLQ-63`): cada comprobación registrada devuelve un `FalloVigilancia` con `clave` única, `VigilarSistemaCommand` las recorre todas, y una comprobación nueva registrada con el tag aparece sin tocar `VigilanciaSistema`. `VigilanciaSistema` queda por debajo de unas 120 líneas; si no, para y pregunta.

**3.3 — Retoques.** `$description` de `VigilarSistemaCommand` ya está al día (no tocar). Lo que queda: que `VigilanciaSistema` y la cabecera de la interfaz **no enumeren** las comprobaciones (se enumerarían mal otra vez), y quita el comentario «Sin modelo de origen» solo si queda sin sentido; **no cambies** el `origen_type`/`origen_id` de las alertas (`EnlaceOrigenAlerta` ya trata cualquier otro origen como «sin enlace»).

## Tarea 4 — Canales de la cita: una sola fuente (informe del 10 dic, hallazgo 4; gravedad baja)

**Qué pasa hoy.** `2ae641c6` añadió el selector de canal en los formularios de la cita y la lista de canales está en **más de cuatro sitios**:

- `CanalCitaEvento` (`Modules/Agenda/app/Enums/CanalCitaEvento.php`) tiene `label()` y además `VALORES_FORMULARIO = 'presencial,telefonico,interno'` como una cadena (L42). La usan las cuatro reglas `'in:'.CanalCitaEvento::VALORES_FORMULARIO` de `CitaPage` (L176, L203) y `MueveCitasEnAgenda` (L122, L196).
- `cita-page.blade.php` (L10) define un array `$canales` con las etiquetas en un `@php` y lo pinta en dos `@foreach` (L80 y L131).
- `partials/agenda-centro/panel.blade.php` repite a mano los radios «Presencial», «Teléfono» y «Sin la persona» en «mover» (L218–L227) y «cancelar» (L261–L270), y los dos de «dar cita» (L113–L118) y «cita nueva» (L171–L176); `cita-directa-page.blade.php` (L35–L40) otra vez los dos.
- El literal `'telefonico'` se compara en `DaCitasEnAgenda` (L216, L280, L319) y `CitaDirectaPage` (L181), y `CanalCitaEvento::desdeFormulario()` repite los valores.

Si se añade un canal (p. ej. «correo», cuando Comunicaciones llegue a la persona), hay que tocar todos, y la validación y los radios pueden dejar de coincidir.

**Qué hacer, en dos commits.**

**4.1 — Los canales con persona y sin ella.** En `CanalCitaEvento`: `deFormulario(): list<self>` (presencial, teléfono, interno) y `etiquetaFormulario()` (con «Sin la persona» para `Interno`; `label()` no cambia, la usa el historial). Elimina `VALORES_FORMULARIO`. Los componentes Livewire (`CitaPage`, `AgendaCentroPage` y el trait `MueveCitasEnAgenda`) exponen esa lista (propiedad computada) y los selectores y los radios de «mover» y «cancelar» se pintan con un `@foreach`. La validación usa `Rule::in(array_column(CanalCitaEvento::deFormulario(), 'value'))`. Sin `@php` con arrays en la vista.

**4.2 — Los canales de ventanilla (dar cita y cita nueva).** Los radios de «dar cita», «cita nueva» y `cita-directa-page` (solo presencial y teléfono) salen de un método hermano en el mismo enum (`deVentanilla()`), y las comparaciones con el literal `'telefonico'` pasan por un único método (`CanalSolicitudCita::desdeVentanilla($valor)` o equivalente). **Solo si no cambia ningún comportamiento**; si ves que cambiaría, déjalo y anótalo.

**Test `TF-CIE-41`:** los formularios de reprogramar, cancelar (cita y agenda del centro) ofrecen exactamente los canales que `deFormulario()` devuelve y la validación acepta exactamente esos valores y rechaza otro (p. ej. `api`) **[negativo]**; añadir un caso al enum aparece en los selectores sin tocar la vista. **Sin cambios visibles:** `CanalHistorialTest` (`TF-CIE-11` y `12`) sigue en verde sin tocarlo.

## Tarea 5 — Comunicaciones: tres asperezas (informe del 10 dic, hallazgo 5; gravedad baja)

**Qué pasa hoy.**

- (a) `app/Http/Controllers/Auth/ContrasenaOlvidadaController.php` L57: `enviar()` pregunta si hay canal construyendo un aviso falso (`AvisosContrasena::recuperacion('')`) solo para llamar a `Comunicaciones::canalPara()`. Acopla el controlador a los detalles del texto del aviso.
- (b) `Modules/Comunicaciones/app/Notifications/AvisoNotification.php` L48: `toMail()` usa `abort_if($correo === null, 500, …)`, un helper HTTP, dentro de un job en cola. En `failed()` y en `envios_aviso.error` produce un `HttpException` engañoso.
- (c) `User::sendPasswordResetNotification()` (`app/Models/User.php` L210) monta el enlace y llama a `app(Comunicaciones::class)`: el modelo del núcleo depende del módulo Comunicaciones.

**Qué hacer, en tres commits.**

1. (a) Añade a `Comunicaciones` un método `puedeAvisarPor(Destinatario $destinatario, CanalAviso ...$canales): bool` (o un `canalPara()` que reciba los canales admitidos) y úsalo en el controlador **sin construir un aviso vacío**. El comportamiento del controlador es el mismo en los dos casos (con y sin canal, y con cuenta inexistente: `TF-CIE-35` a `37` siguen en verde sin tocarlos). Test `TF-CIE-42`: con el canal de correo inactivo y el destinatario sin otro canal, `puedeAvisarPor` da falso sin tocar `AvisosContrasena`.
2. (b) En `AvisoNotification::toMail()`, sustituye `abort_if` por `throw new LogicException(...)`. Test `TF-CIE-43`: un aviso sin texto de correo falla con `LogicException` y deja el motivo en `envios_aviso.error` **[negativo]** (no un `HttpException`).
3. (c) Mueve el cuerpo de `User::sendPasswordResetNotification()` a un servicio (`EnlaceRecuperacion`, junto a `AvisosContrasena` / `AvisoContrasenaCambiada`) y deja en `User` solo la delegación de una línea. El comportamiento es el de `TF-CIE-35` (ya cubierto: no dupliques el test).

## Tarea 6 — Los scripts de la limpieza de comentarios (informe del 9 dic, hallazgo 2; gravedad baja; condicional)

La limpieza de comentarios está **terminada** (13 pasos, `DS-2026-12-03-14` aplicada). Los scripts de medición y de verificación (`vida/scripts/calidad/medir-comentarios.php`, `ci08.php`) están versionados; los de **transformación** (`limpiar.php`, `editar.php` con `drop`, `nosum`, `del` y `set`, `params.php`, `multi.php`, `pares.php`, `pat.php`) estaban «en el scratchpad de la sesión» y no se versionaron.

- **Si todavía existen** en tu sesión: cópialos a `vida/scripts/calidad/limpieza-comentarios/` con un `README.md` de 10 a 15 líneas (qué hace cada operación y qué se revisaba a mano). No hace falta pulirlos ni añadirles tests; no se ejecutan desde CI. Pasan Pint si están bajo la ruta que Pint recorre; si no, no los reformatees. Un commit `chore(calidad): scripts de la limpieza de comentarios con su README`.
- **Si ya no existen**, no los reconstruyas: anota en el CHANGELOG que se perdieron, cómo se evidencia el criterio (cada paso lleva `CI-08` y las cifras antes y después) y cierra la tarea. No hace falta `DS-…`.

## Qué NO hacer

- **No tocar `DS-2026-12-08-01`** ni `ResolverFuentesInforme`: es decisión de Francisco y sigue abierta.
- **No cambiar conducta**, salvo lo declarado: el filtro de `InformeResource` y de los listados que el inventario de la tarea 1 confirme como fuga, y la fecha de 3.1 (con su `DS-…`).
- **No decidir** si una búsqueda debe enseñar a una persona protegida: eso es `DS-…`.
- **No crear un enum de estado** para `HistoriaSocial` ni `AccesoProtegido`: constante y scope en el modelo.
- **No añadir entradas a `vida/phpstan-baseline/`** ni regenerarlo. Pint y PHPStan del CI tienen que quedar en verde. Si una entrada deja de casar, se retira.
- **No reescribir comentarios masivamente** en la tarea 2 (solo lo listado); si `TF-QC-33` encuentra muchos, lista y pregunta.
- **No añadir una lista de frases** a `TF-QC-32` ni a `TF-QC-33`: son estructurales.
- **No cambiar** los tests existentes de vigilancia, `CanalHistorialTest`, `TF-CIE-18` y `19`, `TF-CIE-35` a `37`: tienen que pasar tal cual.
- **No juntar tareas en un commit** y no tocar a la vez un módulo y lo compartido que usa.
- **No tocar** `CLAUDE.md` ni `docs/`: lo de `docs/` va como `PD-…`.
- **No** `git add -A`, `.`, `-u` ni `commit -a`. `git add` fichero a fichero. No añadir `.claude/hooks/__pycache__/`.

## Comprobaciones (no son tests PHPUnit)

- `CI-01`: cada commit solo toca los ficheros de su tarea y los de la raíz que le corresponden; ninguno toca `CLAUDE.md` ni `docs/`.
- `CI-02`: `rg -n "protegidasNoVisibles" vida` no encuentra nada tras el commit 1.2.
- `CI-03`: `rg -n "'en_seguimiento'|'aprobado'" vida/app vida/Modules --glob '!**/tests/**' --glob '!**/migrations/**'` solo encuentra `HistoriaSocial`, `AccesoProtegido` y lo que no tenga que ver con estas dos tablas (revisa cada resultado).
- `CI-04`: `rg -n "VALORES_FORMULARIO" vida` no encuentra nada tras el commit 4.1; `rg -n "'telefonico'" vida/Modules/Agenda/resources vida/Modules/Agenda/app/Livewire` no encuentra literales fuera de las constantes del enum (si queda alguno por 4.2, dilo).
- `CI-05`: `git diff` sin líneas `+` nuevas en `vida/phpstan-baseline/`.
- `CI-06`: `gh run list --workflow quality.yml --limit 1` en `success` sobre el último commit de cada tarea, y el mismo SHA e id del run en SESSION y CHANGELOG. Si sale en rojo, no lo arregles a ciegas: copia los errores, para y abre una `DS-…`.
- `CI-07`: cada `DS-…` y `PD-…` abierta está en su fichero.
- `CI-08` (commits de solo comentarios, 2.1): tokens idénticos antes y después con `vida/scripts/calidad/ci08.php HEAD <ficheros…>`; pega el resultado en el CHANGELOG.

## Al terminar

Commits sugeridos (conventional commits; uno por paso):

- `refactor(autorizacion): historia principal, estados y acceso vigente en un solo sitio (modelos y AmbitoUsuario)`
- `refactor(autorizacion): VisibilidadProtegidas sale de CiudadanoPolicy con test de paridad con view()`
- `fix(documentos): InformeResource oculta a las personas protegidas que el usuario no ve`
- `fix(autorizacion): listados que enseñaban personas protegidas` (uno por lista, si el inventario encuentra alguna)
- `refactor(calidad): docblocks apilados y huérfanos, y cabecera de VigilanciaSistema`
- `test(calidad): TF-QC-32 y TF-QC-33, docblocks huérfanos y resúmenes de relleno sin lista de frases`
- `refactor(agenda): MotivoCuadranteVacio devuelve todos los motivos y la vigilancia de centros lo reutiliza`
- `refactor(sistema): una clase por comprobación de la vigilancia y factoría de avisos`
- `refactor(agenda): canales de la cita desde CanalCitaEvento`
- `refactor(comunicaciones): puedeAvisarPor, LogicException en el job y enlace de recuperación fuera de User`
- `chore(calidad): scripts de la limpieza de comentarios con su README` (si procede)

**CHANGELOG-122026.md**, una entrada por tarea: qué se movió y adónde; en la tarea 1, la tabla del inventario y la rama que rompiste en cada negativo; en la tarea 2, los recuentos de `TF-QC-33`; en la tarea 3, las líneas de `VigilanciaSistema` antes y después y la fecha que manda; las `DS-…` y `PD-…` abiertas; el id del run en verde.
**SESSION.md:** estado de cada tarea (hecha, o la `DS-…` que la bloquea) y el run de «Calidad de código» (SHA e id).
**BACKLOG.md:** la entrada de §1.4 «Hallazgos de calidad del 9 y 10 de diciembre» (ya subida con esta instrucción): al terminar, déjala en «hecho» con la fecha y los commits. Cierra también la de §1.1 «Lista de informes del backoffice con personas protegidas» con la tarea 1.

## Apéndice — Entrada de `BACKLOG.md`

Ya está subida (§1.4 «Hallazgos de calidad del 9 y 10 de diciembre»; la de §1.1 apunta aquí). No hay que añadir otra.
