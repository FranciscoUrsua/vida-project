# Instrucciones CLI — Planes, fichas y escalas configurables (evolución 1)

**Diseño funcional:** `docs/evolucion-planes-fichas-escalas.md`. Es el **qué** y el **por qué**; este documento es el **cómo**.
**Tests:** `docs/instrucciones-cli/2026-12-planes-fichas-escalas-tests.md` (TF-PFE-01 a TF-PFE-35).
**Tipo de trabajo:** evolución de `Intervencion` (tipo de plan, documento del plan, pantalla del plan), del constructor de fichas (`app/Support/Fichas`, `TipoFichaResource`) y de `Escalas`.
**Plazo:** la demo del 21 de diciembre usa estas mejoras. Los pasos van en orden de prioridad: si el calendario aprieta, el paso 5 puede posponerse sin afectar a los anteriores.

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. Lo marcado como *fuera de alcance* no se implementa.

**Antes de empezar**, lee en este orden: `CLAUDE.md`, `SESSION.md`, `docs/principios-vida360.md`, el diseño funcional completo, `docs/modulo-intervencion.md` (planes, catálogo de objetivos, frontera de la configurabilidad §4.3), `docs/modulo-escala.md`, `docs/design-system/SKILL.md`. Anota D1–D10 del diseño (§9) en `SESSION.md`.

---

## Principios que no se negocian

- **Nada específico de un centro, un tipo de plan, una ficha o una escala.** Ningún `if` ni consulta por slug, código o nombre de tipo de centro, tipo de plan, tipo de ficha o tipo de escala. Todo lo que cambia entre planes es configuración en Filament. Si para algo crees que lo necesitas, **para y pregunta**.
- **Sin configuración nueva, todo funciona como hoy, con tres excepciones aprobadas:** el PDF del plan deja de imprimir las notas de las fichas en todos los tipos, PISO incluido (D1); todos los tipos de plan, también los existentes, pasan a imprimir solo la referencia de las valoraciones (D2); y completar un pase de cualquier escala exige la valoración profesional (D9). Ajusta solo las aserciones y factorías afectadas por esas tres y lístalas en `SESSION.md`.
- **Los instrumentos recomiendan, no obligan** (RN-PFE-06). Ningún paso de este documento bloquea una acción.
- **Pases inmutables:** la interpretación por sección se calcula y guarda al completar el pase, nunca después.
- **Permisos en policies**, comprobados también en las acciones Livewire.

---

## Fuera de alcance

Lógica condicional en fichas; encabezados de sección en fichas; objetivos agrupados por bloque o con plazo; respuestas de escala sin puntuación y secciones opcionales; fuentes genéricas de plantillas de informe; subida del plan firmado para tipos no principales; restricción de escalas por tipo de centro; exportación analítica (si existe un exportador de fichas o pases, **informa** en el paso 0 y no lo toques).

---

## Paso 0 — Verificación (informa antes de seguir)

1. `git pull`; suite completa. Anota los fallos previos.
2. **Periodicidad:** dónde se fija hoy la periodicidad de un plan nuevo (migración, `PlanDeIntervencionService::crear`, `PlanPage::mount` línea ~158 con `'trimestral'` fijo) y qué valores tiene el enum o la restricción de la columna.
3. **PDF del plan:** `PlanPdfService` y `Modules/Intervencion/resources/views/pdf/plan.blade.php`: dónde están el título «PLAN DE INTERVENCIÓN SOCIAL», el rótulo «Diagnóstico social», el pie por defecto y la impresión de las fichas del diagnóstico y sus notas. Qué tests comprueban ese contenido.
4. **Constructor de fichas:** bloques de `TipoFichaResource::camposBase` y del builder, `ValidadorDatosFicha`, `ValorCampo` (`tieneValor`, `mostrar`), `resources/views/components/ficha/campos.blade.php`, `App\Livewire\Fichas\SelectorCatalogo`, `AuditorUi`, y todos los consumidores de `schema_snapshot` (`TimelineHistoriaSocial`, `MuestraFicha`, `VerFichaPage`, `PlanPage`, `FichaPersonaService`, `ValoracionService`, `RegistrarFichaPersonaPage`, `SolicitudPrestacionService` y su vista). Confirma que todos pasan por `ValorCampo` para mostrar valores; los que no, **lista**.
5. **Escalas:** `TipoEscala::validarRangos`, `PaseEscala::calcularScores`, `asignarInterpretacion` y el método que completa el pase; cómo transforman el estado `CreateTipoEscala` y `EditTipoEscala`; qué se puede editar en una escala con pases (la sección de rangos ¿es editable?); dónde se muestra el resultado de un pase (`HerramientaEscala`, `TimelineHistoriaSocial` con `escala_secciones`, `ResolverFuentesInforme`).
6. **Herramientas:** cómo se abre `HerramientaValoracion` (`$tipoFichaId`) y `HerramientaEscala` (`$tipoEscalaId`) desde la caja de herramientas y si admiten preselección por parámetro o evento. Propón cómo abrirlas preseleccionadas desde la pantalla del plan sin duplicar lógica.
7. **Diagnóstico del plan:** `DiagnosticoPlanService::sincronizarFichas` y cómo `PlanPage` incluye fichas desde el historial; cómo se proponen los objetivos específicos por `tipo_ficha_id`.
8. **Tipos de plan existentes:** lista slug, nombre y `es_principal`, para la migración de datos del paso 1.

---

## Paso 1 — Tipo de plan: documento y periodicidad

1. **Migración en `tipos_plan`:**
   - `titulo_documento` string(120) nullable;
   - `rotulo_diagnostico` string(60) nullable;
   - `valoraciones_en_documento` string, check `completo|referencia|ninguno`, default `referencia`;
   - `escalas_en_documento` string, check `no|resultado`, default `no`;
   - `periodicidad_defecto` string, mismos valores que la periodicidad del plan, default `trimestral`.
   - Los tipos que ya existen quedan con el valor por defecto, `referencia` (D2: son de prueba).
2. **Enums** `ContenidoValoracionesDocumento` y `ContenidoEscalasDocumento` con `etiqueta()`; casts en `TipoPlan`. Accessors `tituloDocumento()` y `rotuloDiagnostico()` que devuelven el valor o el por defecto del diseño (§3.1).
3. **Filament** (`TipoPlanResource`): sección nueva **«Documento y seguimiento»** con los cinco campos, textos de ayuda breves (§3.1 del diseño) y la periodicidad con las etiquetas del enum.
4. **Plan nuevo:** la periodicidad inicial es la `periodicidad_defecto` del tipo, tanto en el servicio que crea el plan como en `PlanPage` (quita el `'trimestral'` fijo). Los planes existentes conservan la suya.

---

## Paso 2 — Documento del plan

En `plan.blade.php` y `PlanPdfService`:

1. Título del documento y rótulo del diagnóstico desde el tipo de plan.
2. Pie: si el estilo no define `html_pie`, `"{titulo del documento} — VIDA360"`.
3. **Fichas del diagnóstico** según `valoraciones_en_documento`:
   - `completo`: como hoy, **sin las notas**, en todos los tipos, PISO incluido (D1);
   - `referencia`: una línea por ficha con el nombre del tipo y la fecha de la valoración;
   - `ninguno`: la sección no aparece.
4. **Escalas** si `escalas_en_documento = resultado`: sección «Escalas» con el último pase completado, a la fecha de generación, de cada escala recomendada del tipo (paso 5): nombre, fecha, puntuación total con su interpretación si la hay y, por sección, puntuación, porcentaje e interpretación. Nunca las respuestas, las notas ni la valoración profesional del pase (D4, D10). Si el paso 5 no está hecho, esta sección no se imprime y se anota.
5. Los objetivos específicos se siguen proponiendo por las fichas del diagnóstico aunque no se impriman (RN-PFE-02): no toques la lógica de objetivos.

---

## Paso 3 — Campo de selección múltiple

1. **Builder** (`TipoFichaResource`): bloque `seleccion_multiple` con los campos base, `origen` (`opciones` | `catalogo`), repeater de opciones (valor, etiqueta) o selector de catálogo, `permite_otro` (bool), `min` y `max` (enteros opcionales, `min ≤ max ≤ número de opciones` si hay lista propia).
2. **`ValidadorDatosFicha`**: valor `{"seleccion": [...], "otro": ?string}`; cada valor existe en las opciones o en el catálogo; sin duplicados; `min`/`max`; obligatorio = al menos uno; `otro` obligatorio si se marca «Otros» (valor reservado `__otro__` en `seleccion`) y prohibido si no. Rechaza cualquier otra forma.
3. **`ValorCampo`**: `tieneValor` (al menos una opción); `mostrar` (etiquetas separadas por comas, «Otros: texto» al final; con el snapshot si la lista cambió).
4. **Formulario** (`components/ficha/campos.blade.php`): casillas si hay 12 opciones o menos; si hay más, selector múltiple con búsqueda (para catálogo, `SelectorCatalogo` en modo múltiple); texto «Especifique» visible al marcar «Otros». Accesible y con el design system.
5. **Consumidores del paso 0.4**: los que no usen `ValorCampo`, adáptalos. La solicitud de prestación debe admitir el campo en sus parámetros.
6. `AuditorUi`: incluye el campo nuevo si el auditor recorre tipos de campo.
7. `npm run build` y `ui:auditar` en verde.

---

## Paso 4 — Interpretación por sección en escalas

1. **Formato** de `rangos_interpretacion`:

   ```json
   {
     "rangos": [ {"desde":0,"hasta":20,"etiqueta":"…","codigo":"…","tono":"alerta"} ],
     "nota_interpretacion": "…",
     "por_seccion": {
       "<seccion_id>": { "modo": "porcentaje", "rangos": [ {"desde":0,"hasta":40,"etiqueta":"Bajo","codigo":"bajo","tono":"alerta"} ] }
     }
   }
   ```

   `tono` opcional en todos los rangos (enum `TonoInterpretacion`: `favorable`, `neutro`, `atencion`, `alerta`). `rangos` del total puede ir vacío si `por_seccion` tiene al menos una sección (D9).
2. **`TipoEscala::validarRangos`**: claves de `por_seccion` que existen en el instrumento; `modo` válido; rangos sin solapes ni huecos; en `porcentaje`, de 0 a 100 exactos; al menos una interpretación (total o sección). Método `maximoSeccion(string $seccionId): int` (suma del valor máximo de las opciones de cada ítem).
3. **Migración en `pases_escala`**: `interpretaciones_seccion` json nullable. Cast en `PaseEscala`, que respeta la inmutabilidad del pase completado.
4. **`PaseEscala`**: `asignarInterpretacionesSeccion()` llamada donde hoy se llama `asignarInterpretacion()`, al completar. Guarda por sección `{codigo, etiqueta, tono, porcentaje|null}`; porcentaje con redondeo al entero más próximo, medios hacia arriba (D6); sección con máximo 0 → sin interpretación y log técnico. Sin rango aplicable → `null` y log, como el total. Si el total no tiene rangos, `interpretacion_codigo` queda `null` sin log de aviso.
5. **Filament** (`TipoEscalaResource`, `CreateTipoEscala`, `EditTipoEscala`):
   - campo `tono` en el repeater de rangos del total;
   - bloque **«Interpretación por sección»**: repeater con sección (selector de las secciones del instrumento), modo y rangos con tono; el máximo de la sección se muestra como ayuda;
   - los rangos del total dejan de ser obligatorios si hay interpretación por sección.
   - Si hoy los rangos no se pueden editar en una escala con pases, no cambies esa regla: **informa**.
6. **Visualización** (design system; el tono se traduce a los tokens semánticos existentes, sin colores nuevos):
   - resultado al cerrar el pase en `HerramientaEscala`;
   - tarjeta del timeline (`escala_secciones` pasa a llevar puntuación, porcentaje, etiqueta y tono);
   - el tono del total también, si lo tiene.
   - Pases sin `interpretaciones_seccion` (todos los anteriores): se muestran como hoy.
7. Barthel, Pfeiffer y Lawton no cambian en puntuación ni interpretación (RN-PFE-19).
8. **Valoración profesional del pase** (diseño §7.3, D9):
   - migración en `pases_escala`: `valoracion_profesional` text nullable (nulo en los pases anteriores);
   - obligatoria (no vacía, al menos 20 caracteres) para **completar** un pase de cualquier escala, comprobado en el servicio que completa el pase y en `HerramientaEscala`; el borrador puede guardarse sin ella; inmutable una vez completado, como el resto del pase;
   - distinta de `notas`, que no cambian;
   - en `HerramientaEscala`, textarea «Valoración profesional» con la ayuda «Tu valoración del resultado: qué indica y qué se desprende para la intervención. La escala la sustenta, no la sustituye», visible junto al resultado calculado antes de completar;
   - se muestra **primero** en el resultado del pase, la tarjeta del timeline y el bloque de instrumentos del plan; las puntuaciones e interpretaciones, debajo;
   - pases completados sin ella (anteriores): se muestran como hoy;
   - factorías y seeders que crean pases completados (incluidos los mundos demo) la rellenan con un texto verosímil.

---

## Paso 5 — Instrumentos de valoración del tipo de plan

*Puede posponerse si el calendario aprieta; en ese caso el paso 2.4 queda sin escalas.*

1. **Tablas:**
   - `tipo_plan_fichas_recomendadas`: `tipo_plan_id`, `tipo_ficha_id`, `orden`; único por par.
   - `tipo_plan_escalas_recomendadas`: `tipo_plan_id`, `tipo_escala_id`, `orden`; único por par.
   - Relaciones ordenadas en `TipoPlan` (`fichasRecomendadas()`, `escalasRecomendadas()`), auditadas como el resto de la configuración.
2. **Filament** (`TipoPlanResource`): sección **«Instrumentos de valoración»** con dos listas ordenables: tipos de ficha de uso *valoración* y tipos de escala activos. Validación: solo esos usos y estados.
3. **Servicio `InstrumentosPlanService`** (Intervencion), solo lectura:
   - `valoraciones(PlanDeIntervencion, User)`: por cada tipo recomendado activo, última ficha de ese tipo en la Historia Social del plan (o ninguna) y si está en el diagnóstico.
   - `escalas(PlanDeIntervencion, User, ?Carbon $fecha = null)`: por cada escala recomendada activa, los dos últimos pases completados de esa Historia Social hasta `$fecha`.
   - Respeta la policy de la Historia Social (RN-PFE-07).
4. **Pantalla del plan:** componente Livewire **«Instrumentos recomendados para este plan»** en la pestaña o zona del diagnóstico:
   - valoraciones: fecha de la última; «Incluir en el diagnóstico» (vía `DiagnosticoPlanService`, mismas reglas de edición y motivo que hoy); «Registrar» abre la herramienta de valoración con el tipo preseleccionado (según lo acordado en el paso 0.6);
   - escalas: último y penúltimo pase con su valoración profesional (resumida, con «ver más») y, debajo, total, secciones e interpretación con tono; «Aplicar» abre la herramienta de escala preseleccionada;
   - sin instrumentos configurados, el bloque no aparece.
5. **Seguimiento:** en la pantalla o modal de seguimiento del plan, la lista de escalas recomendadas con la fecha del último pase y «Aplicar».
6. **Documento:** el paso 2.4 usa `InstrumentosPlanService::escalas($plan, $usuario, now())`.

---

## Cierre

1. Suites de Intervencion, Escalas, Prestaciones (parámetros de solicitud) y la del constructor de fichas; después la suite completa. Sin fallos nuevos.
2. Documentación:
   - `docs/modulo-intervencion.md`: configuración del tipo de plan (documento, periodicidad, instrumentos) y nuevo tipo de campo.
   - `docs/modulo-escala.md` §2.3 y §6: `por_seccion`, `modo`, `tono`, `interpretaciones_seccion` y `valoracion_profesional` en el pase, con el principio «la escala sustenta la valoración, no la sustituye».
   - `docs/evolucion-planes-fichas-escalas.md` (copia en el repo): estado «Implementado» con fecha y desviaciones.
3. CHANGELOG, BACKLOG (los puntos «fuera de alcance» del diseño, cada uno con su referencia B del análisis del CIAM), SESSION, `CLAUDE.md` §6. Push y despliegue en verde.

## Criterios de finalización

1. TF-PFE-01 a 35 en verde, con los negativos comprobados.
2. `grep` en el código nuevo sin referencias a slugs o códigos de tipos de centro, plan, ficha o escala (TF-PFE-32).
3. El documento del plan no imprime nunca notas de fichas, respuestas de escalas ni la valoración profesional del pase.
4. Ningún pase se completa sin valoración profesional.
5. Documentación al día y despliegue en verde.
