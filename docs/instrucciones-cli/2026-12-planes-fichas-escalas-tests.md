# Tests — Planes, fichas y escalas configurables (TF-PFE-01 a TF-PFE-35)

**Diseño funcional:** `docs/evolucion-planes-fichas-escalas.md`.
**Instrucciones:** `docs/instrucciones-cli/2026-12-planes-fichas-escalas-implementacion.md`.

**Convenciones:** PHPUnit con `#[Test]`, PostgreSQL (`vida_testing`). `Carbon::setTestNow('2026-12-15 10:00')`. **[negativo]** = debe fallar sin la protección; compruébalo quitándola. Permisos en el servicio **y** en la acción Livewire.

**Ubicación:**
- `Modules/Intervencion/tests/Feature/TipoPlan/` — `ConfiguracionDocumentoTest`, `PeriodicidadDefectoTest`, `InstrumentosTest`
- `Modules/Intervencion/tests/Feature/Pdf/` — `DocumentoPlanTest`
- `tests/Feature/Fichas/` (o donde estén hoy los del constructor) — `SeleccionMultipleTest`
- `Modules/Escalas/tests/Feature/` — `InterpretacionSeccionTest`, `FilamentInterpretacionTest`
- `Modules/Intervencion/tests/Feature/Livewire/` — `InstrumentosPlanTest`
- `tests/Feature/Arquitectura/` — `SinLogicaEspecificaTest`

## Datos

Parte de `CircuitoTestSetup`. **Los nombres son deliberadamente de centros distintos**, para comprobar que nada depende del tipo de centro:

- Tipos de plan: `$tipoPiso` (principal, existente; en los tests que lo necesiten se configura `completo`), `$tipoPlanMayores` (nuevo, recomienda la ficha `$fichaAutonomia` y las escalas `$barthel` y `$escalaSecciones`), `$tipoPlanJovenes` (nuevo, sin instrumentos).
- Tipos de ficha de valoración: `$fichaAutonomia`, `$fichaConvivencia` (con un campo de selección múltiple de lista propia, 5 opciones y «Otros») y `$fichaApoyos` (selección múltiple de catálogo con 15 entradas).
- Escalas: `$barthel` (existente) y `$escalaSecciones`, de prueba: 3 secciones `s1` (4 ítems 1–5, modo `porcentaje`: 0–40 alerta, 41–70 atención, 71–100 favorable), `s2` (3 ítems 0–4, modo `absoluto`: 0–4 favorable, 5–8 atención, 9–12 alerta) y `s3` (2 ítems 0–3, sin interpretación); sin rangos de total.
- Personas: `$rosa` con Historia Social abierta en `$cssNorte` y un plan de `$tipoPlanMayores`; `$daniel` sin Historia Social en ese centro.
- Usuarios: `$tsNorte` (`intervencion`, `$cssNorte`), `$auxNorte` (`consulta_basica`), `$admin`.

---

## Grupo A — Tipo de plan: documento y periodicidad

**TF-PFE-01 — Migración de los existentes:** tras migrar, `$tipoPiso` y todos los tipos anteriores tienen `valoraciones_en_documento = referencia` (D2), `escalas_en_documento = no`, `periodicidad_defecto = trimestral` y título y rótulo nulos (se usan los por defecto). Un tipo creado después, igual.

**TF-PFE-02 — Filament:** `$admin` edita los cinco campos de `$tipoPlanMayores` y se guardan; valores fuera del enum, título de más de 120 o rótulo de más de 60 → rechazados **[negativo]**. Un usuario sin `configuracion.acceder` no accede **[negativo]**.

**TF-PFE-03 — Periodicidad por defecto:** `$tipoPlanJovenes` con `periodicidad_defecto = semestral` → un plan nuevo se crea con `semestral` (servicio y pantalla); el profesional la cambia a `mensual` y se guarda. Un plan existente no cambia al modificar el tipo.

**TF-PFE-04 — Cambios aprobados y nada más:** un plan de `$tipoPiso` configurado como `completo` genera el mismo PDF que antes salvo las notas de las fichas (TF-PFE-07); con la configuración por defecto, solo la referencia de las valoraciones. La suite anterior sigue en verde con los únicos ajustes listados en `SESSION.md` (D1, D2, D9).

## Grupo B — Documento del plan

**TF-PFE-05 — Título, rótulo y pie:** `$tipoPlanMayores` con título «Plan de apoyo a la autonomía» y rótulo «Valoración» → el PDF contiene ambos y no contiene «PLAN DE INTERVENCIÓN SOCIAL» ni «Diagnóstico social»; sin `html_pie` en el estilo, el pie es «Plan de apoyo a la autonomía — VIDA360». Con título nulo → los textos por defecto.

**TF-PFE-06 — Valoraciones `referencia` y `ninguno`:** plan con `$fichaAutonomia` en el diagnóstico. Con `referencia`, el PDF contiene el nombre de la ficha y la fecha, y **ninguno** de sus valores **[negativo]**. Con `ninguno`, ni el nombre. Con `completo`, los valores.

**TF-PFE-07 — Notas nunca** **[negativo]:** ficha con notas «NOTA-INTERNA-XYZ» en el diagnóstico de un plan `completo` → el texto no aparece en el PDF, ni en un plan de `$tipoPlanMayores` ni en uno de `$tipoPiso`.

**TF-PFE-08 — Diagnóstico desacoplado del documento:** con `ninguno`, la ficha sigue en el diagnóstico y sigue proponiendo sus objetivos específicos en la pantalla del plan.

**TF-PFE-09 — Escalas en el documento:** `$tipoPlanMayores` con `escalas_en_documento = resultado` y dos pases de `$escalaSecciones` (el último con `s1` = 55 %, `s2` = 10) → el PDF contiene el nombre de la escala, la fecha del último pase, «55 %» con «Atención» y «10» con «Alerta», y no contiene el texto de ningún ítem, las respuestas, las notas del pase ni su valoración profesional («VALORACION-PROF-XYZ») **[negativo]**. Con `no`, ninguna escala.

## Grupo C — Selección múltiple

**TF-PFE-10 — Definición en Filament:** `$admin` crea en `$fichaConvivencia` un campo de selección múltiple con 5 opciones, «Otros», `min = 1`, `max = 3`. `max` mayor que el número de opciones o `min > max` → rechazado **[negativo]**.

**TF-PFE-11 — Guardar válido:** `{"seleccion": ["a","c"], "otro": null}` se guarda y se muestra «Opción A, Opción C».

**TF-PFE-12 — Validaciones** **[negativo]** (data provider): valor fuera de la lista; duplicados; más de `max`; ninguno siendo obligatorio; «Otros» marcado sin texto; texto en `otro` sin «Otros» marcado; un array plano `["a","c"]`; un string → todos rechazados con mensaje en el campo.

**TF-PFE-13 — Otros:** `{"seleccion": ["b","__otro__"], "otro": "Abuela materna"}` → se muestra «Opción B, Otros: Abuela materna» en la ficha, el timeline y el documento del plan (`completo`).

**TF-PFE-14 — Catálogo y presentación:** `$fichaApoyos` (15 entradas) se presenta como selector múltiple con búsqueda; `$fichaConvivencia` (5) como casillas. Un valor que no está en el catálogo → rechazado **[negativo]**.

**TF-PFE-15 — Snapshot:** tras guardar una ficha, se renombra la etiqueta de la opción «a» y se borra la opción «c» del tipo → la ficha guardada sigue mostrando las etiquetas originales.

**TF-PFE-16 — Ficha de persona y solicitud:** el campo funciona igual en una ficha de uso persona y en los parámetros de una solicitud de prestación (guardar, validar, mostrar).

## Grupo D — Interpretación por sección

**TF-PFE-17 — Máximo de sección:** `maximoSeccion('s1') = 20`, `s2 = 12`, `s3 = 6`.

**TF-PFE-18 — Porcentaje y redondeo** (data provider, `s1`): puntuación 8 → 40 % «Bajo»/alerta; 9 → 45 % atención; 14 → 70 % atención; 15 → 75 % favorable. Con una sección de máximo 30, puntuación 11 → 36,67 → 37; con máximo 8, puntuación 5 → 62,5 → 63 (medios hacia arriba).

**TF-PFE-19 — Absoluto:** `s2` con 4 → favorable, 5 → atención, 9 → alerta.

**TF-PFE-20 — Foto en el pase:** al completar un pase se guardan en `interpretaciones_seccion` `s1` (código, etiqueta, tono, porcentaje) y `s2` (porcentaje `null`); `s3` no aparece. Cambiar después los rangos de `s1` en el tipo no cambia el pase **[negativo]**; el pase completado no admite modificar `interpretaciones_seccion` **[negativo]**.

**TF-PFE-21 — Total opcional:** `$escalaSecciones` sin rangos de total se guarda; su pase completa con `interpretacion_codigo = null` y sin log de aviso. Una escala sin rangos de total y sin interpretación por sección → no se guarda **[negativo]**.

**TF-PFE-22 — Validación de rangos por sección** **[negativo]** (data provider): sección inexistente; modo desconocido; solape; hueco; modo `porcentaje` que no empieza en 0 o no termina en 100; tono desconocido → rechazado.

**TF-PFE-23 — Filament:** `$admin` configura `por_seccion` con el selector de secciones (que muestra el máximo de cada una) y los tonos; se guarda en el formato del paso 4.1 y se vuelve a cargar igual al editar.

**TF-PFE-24 — Visualización:** el resultado al cerrar el pase y la tarjeta del timeline muestran «s1 · 11/20 · 55 % · Atención» con la clase del token semántico de atención, y «s3 · 4/6» sin etiqueta. Un pase anterior, sin `interpretaciones_seccion`, se muestra como hoy.

**TF-PFE-25 — Escalas existentes intactas:** un pase de `$barthel` produce la misma puntuación e interpretación que antes; la presentación solo añade la valoración profesional.

**TF-PFE-33 — Valoración profesional obligatoria** **[negativo]:** completar un pase de `$escalaSecciones` o de `$barthel` sin valoración profesional, vacía o con 19 caracteres → rechazado en el servicio y en `HerramientaEscala` (también invocando la acción Livewire directamente). Guardar el borrador sin ella → permitido. Con 20 o más → completado, y no se puede modificar después.

**TF-PFE-34 — Valoración y notas son distintas:** un pase con notas «N-123» y valoración «V-456» guarda cada texto en su campo; el timeline muestra la valoración primero y encima de las puntuaciones. Un pase completado antes del cambio (sin valoración) se muestra como hoy, sin errores.

**TF-PFE-35 — Factorías y demo:** los pases completados de las factorías y del mundo demo tienen valoración profesional (`DemoInvariantChecker` o un test que lo compruebe).

## Grupo E — Instrumentos de valoración

**TF-PFE-26 — Configuración:** `$admin` asigna a `$tipoPlanMayores` `$fichaAutonomia` y, en orden, `$escalaSecciones` y `$barthel`; el orden se respeta. Asignar un tipo de ficha de uso persona o una escala inactiva → rechazado **[negativo]**.

**TF-PFE-27 — Bloque de valoraciones:** en el plan de `$rosa` sin fichas de autonomía → «Registrar», que abre la herramienta de valoración con `$fichaAutonomia` preseleccionada. Tras registrarla → su fecha e «Incluir en el diagnóstico»; al incluirla, desaparece la acción y la ficha está en el diagnóstico (con el plan firmado, se pide motivo como hoy).

**TF-PFE-28 — Bloque de escalas:** `$rosa` con tres pases de `$escalaSecciones` → se muestran el último y el penúltimo, cada uno con su valoración profesional y, debajo, secciones e interpretación; «Aplicar» abre la herramienta con la escala preseleccionada. En el seguimiento aparece la escala con la fecha del último pase.

**TF-PFE-29 — Sin instrumentos:** un plan de `$tipoPlanJovenes` no muestra el bloque. Un tipo de ficha desactivado deja de aparecer y sigue en la configuración.

**TF-PFE-30 — No obliga** **[negativo]:** un plan de `$tipoPlanMayores` sin ninguna ficha ni pase recomendado se crea, se firma y recibe seguimientos sin errores ni bloqueos.

**TF-PFE-31 — Permisos** **[negativo]:** `$auxNorte` (sin acceso a la Historia Social) no ve el bloque ni obtiene datos de `InstrumentosPlanService`; la acción Livewire «Incluir en el diagnóstico» invocada directamente por un usuario que no puede editar el plan → rechazada.

## Grupo F — Arquitectura

**TF-PFE-32 — Sin lógica específica** **[negativo]:** test que recorre el código nuevo o modificado de esta instrucción (lista de ficheros en el test) y falla si encuentra literales de slugs o códigos de tipos de centro (`ciam`, `css_general`, `mayores`, `jovenes`…), de tipos de plan (`pia`, `piso`…), de tipos de ficha o de escalas existentes en condiciones o consultas. Los seeders y los tests quedan fuera.

---

## Tabla de estado

| Grupo | Tests | Estado |
|---|---|---|
| A — Tipo de plan | TF-PFE-01..04 | |
| B — Documento | TF-PFE-05..09 | |
| C — Selección múltiple | TF-PFE-10..16 | |
| D — Interpretación por sección y valoración profesional | TF-PFE-17..25, 33..35 | |
| E — Instrumentos | TF-PFE-26..31 | |
| F — Arquitectura | TF-PFE-32 | |
