# Fichas sociodemográficas de la persona

Contrato 1.0. [Convenciones](README.md), [Intervención](../modulo-intervencion.md) y [decisiones técnicas](../decisiones-tecnicas.md) §19. Origen Ficha y TipoFicha, uso persona, datos cifrados, schema_snapshot, no_contesta, completada. Contrato largo genérico; solo fichas de persona y campos expresamente habilitados en 1.0. Valoraciones/formularios de solicitud/escalas fuera. No SQL jsonb_each (datos cifrados); descifrar selectivamente dentro de VIDA.

## fichas_persona

Grano: ficha completada de persona (no versión de corrección), PK ficha_id. La creación de nueva ficha representa una nueva situación; corregir la anterior conserva ID. Situación vigente sigue vigentePara: última ficha completada de cada tipo por created_at y desempate interno estable; no ordenar por momento de corrección ni asumir una referencia anterior a la captura. No exportar borradores. Selección por fecha de registro (fecha de captura documentada; referencia es atributo distinto), sustituir periodo y reconciliar corrección si se vuelve a exportar. No publicar un subconjunto de valores como si fuera ficha completa: esquema efectivo de los campos autorizados.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| ficha_id | ID | R | P | Identificador de ficha |
| persona_id | ID | O | P | Ciudadano |
| tipo_ficha_version_id | ID | R | O/E | Definición exacta del snapshot autorizado |
| centro_id, centro_version_id | ID | O | Q | Centro real de cumplimentación, si acreditado |
| profesional_id, profesional_version_id | ID | O | P | Autor cuando autorizado |
| perfil_profesional_codigo | C | O | Q | Variante sin identidad profesional |
| T(registro), T(referencia) | temporal | R/O | Q | Creación; fecha de situación declarada si se registra |
| orden_ficha | I | O | Q | Desempate relativo dentro de persona/tipo al corte, solo si necesario y expresamente autorizado |

E1: registrar fecha de referencia si diferente del registro, centro de cumplimentación cuando proceda y códigos de opciones locales exportables. Si no existe fecha de referencia histórica, nulo; fecha de ingreso es atributo propio si figura en la ficha, no se sustituye por fecha de grabación. La opción de orden relativo requiere evaluación por revelar trayectoria y no se autoriza por defecto; no usar ID correlativo crudo.

## valores_ficha

Grano: ficha × campo definido en snapshot × valor seleccionado. PK valor_ficha_id opaco/determinista a partir de ficha/campo/valor autorizado (selección simple: clave estable ficha/campo; múltiple: selección por código; corrección/reconciliación de filas retiradas). Un estado sin respuesta autorizado produce una sola fila sin valor. Dependencias fichas_persona, campos_ficha y catálogos (<grupo,código,versión> cuando proceda). Mismo periodo de cabecera; no publicar valores sin cabecera.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| valor_ficha_id, ficha_id, campo_version_id | ID | R | P | Identidad de fila, ficha y definición de campo |
| estado_dato | C | R | Q | informado, no_contestado, no_aplicable, no_recogido, desconocido; solo cuando verificable y permitido |
| valor_codigo | C | O | E | Código de opción o categoría/tramo autorizado |
| valor_catalogo_id | ID | O | E | Versión de entrada de catálogo si aplica |
| valor_numero | N | O | E | Número exacto autorizado, escala del campo |
| valor_booleano | B | O | E | Booleano informado |
| T(valor) | temporal | O | E | Valor de campo temporal, con la precisión permitida |

Exactamente una variante de valor cuando estado informado; cero y falso cuentan como valores. valor_catalogo_id acompaña al código, no otro valor. Una fecha generalizada se representa como variante temporal, no texto libre. Si un decimal se generaliza a tramo, usar valor_codigo y catálogo de tramos aprobado (documentar transformación del tipo lógico efectivo). No exportar texto libre ni campo de texto etiquetado como categoría de forma improvisada. Unidad/escala via campos_ficha; ingresos de distintas monedas/unidades no se convierten por inferencia. Análisis de IPC, IPREM, unidad de consumo y pobreza corresponde al destino.

### Reglas de interpretación

- Iterar campos autorizados del schema_snapshot de la ficha, usar validación y lógica condicional relevante al snapshot; no leer la definición actual para interpretar registros históricos.
- Campo que no existía en el snapshot: no crear fila de respuesta ni tratarlo como no contestado. La dimensión de esquema acredita su ausencia.
- no_contestado solo si marcado; no_aplicable solo si la lógica de aplicabilidad histórica puede establecerlo; no_recogido si realmente no se recogió; desconocido si no puede distinguirse. Si oculto por seguridad, omitir campo o nulo conforme al perfil sin estado distintivo de supresión.
- En selección múltiple emitir un valor por código resultante distinto; si dos opciones confluyen al generalizar, no multiplicar la misma categoría ni revelar los códigos originales. No adivinar código de una opción local a partir de una etiqueta que pudo cambiar. Mantener opciones retiradas y significado original; si no existe referencia fiable, no exportar ese valor como válido, aplicar política de calidad con limitación legítima o bloqueo.
- Fichas corregidas no son nuevas situaciones. Si el mismo periodo se reexporta, sustituir cabecera y valores correspondientes. No exponer historial interno de versiones de corrección ni anotaciones de auditoría.
- No duplicar en cada hecho todo el perfil sociodemográfico actual. La dimensión personas describe corte y las fichas observaciones; el consumidor calcula situación a una fecha si dispone de evidencia suficiente.

## Aceptación

- Dos fichas en meses distintos, corrección de la primera: dos fichas, mismo ID de primera y corrección reflejada al reexportar; no nueva situación ni cambio de orden por fecha de corrección.
- Opción retirada, cambio de etiquetas de catálogo y campo nuevo: interpretar por snapshot/versión, no anular valor histórico ni imputar campo nuevo.
- Selección múltiple con dos valores: dos filas y una cabecera; nulo, no contestado, falso y cero diferenciables.
- Campo condicional oculto y no_contesta: estados distintos si verificables; no revelar supresión por seguridad. Notas, nombres, texto libre y JSON cifrado nunca salen.
- Valor numérico generalizado a tramo: conserva significado de población, no se interpreta el tramo como valor puntual. Relaciones de tipo/campo íntegras.
