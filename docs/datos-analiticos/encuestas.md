# Encuestas de satisfacción

Contrato 1.0, [convenciones](README.md), [Encuestas de satisfacción](../modulo-encuestas-satisfaccion.md) §5 y §7, DS-2026-12-10-01 D1. Origen RespuestaEncuesta, RespuestaEncuestaItem, EncuestaVersion, EncuestaPregunta, EncuestaFolio. Única exportación de información exclusivamente mensual; sin referencias a ciudadano, profesional, cita, historia, apunte o folio. No se exportan GrabacionDiaria, ImpresionEncuesta, timestamps, registros de auditoría ni texto de persona.

## respuestas_encuesta

Grano: respuesta inmutable. PK respuesta_id aleatorio/opaco exclusivo de encuestas (no correlativo ni dominio común de persona). Selección por periodo de respuesta, meses completos; sustituir periodo/centro autorizado. Dependencias centro y versión de encuesta; prestación/actividad únicamente si contexto permitido. No reenlazar a persona mediante clave ni orden temporal.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| respuesta_id | ID | R | Q | ID independiente de respuesta |
| encuesta_version_id | ID | R | O | Versión publicada |
| centro_id | ID | R | Q | Centro |
| periodo | M | R | Q | Año y mes únicamente |
| canal, responde | C | R | Q | Papel/entrevista/autorrelleno cuando exista; persona_atendida/familiar_cuidador |
| prestacion_codigo, actividad_id | C, ID | O | E | Contexto autorizado y sujeto a umbral |

Umbral N configurable, por defecto 5, sobre respuestas de mismo centro y mes y misma prestación o actividad; si no se alcanza, suprimir contexto sin señal distintiva. Considerar su combinación si se entregan ambos y otros cuasi-identificadores; nunca bajar del umbral establecido ni permitir restas de distintas entregas que revelen contexto. Evaluar otras combinaciones raras (canal, responde, ítems) según perfil. No introducir precisión temporal mayor aun cuando un perfil general admita fechas exactas. Si no puede entregarse de forma suficientemente protegida, limitar la información según política general. El consumidor no debe publicar agregados con menos de N respuestas conforme a especificación de encuesta; VIDA no calcula satisfacción. El orden centro, periodo e ID aleatorio no revela secuencia de grabación.

## items_encuesta

Grano: respuesta × pregunta. PK respuesta_id + pregunta_version_id (o ID de fila opaco equivalente); no duplicar preguntas de una respuesta. Mismo rango/ámbito que la cabecera; conservar relación íntegra solo si autorizada.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| respuesta_id, pregunta_version_id | ID | R | Q | Claves de respuesta y pregunta |
| codigo_pregunta | C | R | O | Código de concepto medido en versión |
| valor_escala | I | O | Q | Valor 0–10 cuando tipo escala |
| valor_opcion | C | O | Q | Código de opción para opción única o sí/no |
| nsnc | B | R | Q | No sabe/no contesta |

No escala fuera del rango; nsnc no coexiste con valor informado; distinguir valor cero de NS/NC. Si se restringe un campo por privacidad, no falsear NS/NC. No ítems sin cabecera autorizada. Código pregunta estable solo si significado se mantiene entre versiones.

## versiones_encuesta

Grano: versión de encuesta publicada utilizada. PK encuesta_version_id. Dependencia contextual, actualizar conservando versiones retiradas necesarias; no borradores ni notas.
| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| encuesta_version_id | ID | R | O | ID |
| numero | I | R | O | Número de versión |
| estado | C | R | O | Estado publicado o retirado correspondiente |

## preguntas_encuesta

Grano: pregunta de versión. PK pregunta_version_id. Versiones relacionadas. Publicar definiciones pertinentes y no texto recogido en respuestas.
| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| pregunta_version_id, encuesta_version_id | ID | R | O | Pregunta y versión |
| codigo, tipo | C | R | O | Código y tipo escala_0_10, opcion_unica, si_no |
| texto | S | O | O | Enunciado oficial controlado |
| orden | I | O | O | Orden de cuestionario |

Opciones se referencian en catalogos por grupo de pregunta/version y código, con etiquetas controladas; no JSON libre. Solo definiciones necesarias y autorizadas.

## recogida_encuestas

Grano: centro × mes de impresión de folios (cohorte que permite comparar el denominador de respuesta); PK centro_id + periodo. Fuente exclusiva EncuestaFolio, periodo_impresion y estado al corte; no folio, identificador de impresión ni fecha diaria individual. Selección por mes de impresión, sustituir periodo. Una grabación posterior modifica el recuento del mes de impresión al reexportarlo; respuestas por mes de grabación son otro concepto, no deducir individualmente del folio.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| centro_id | ID | R | Q | Centro |
| periodo | M | R | Q | Mes de impresión, no fecha individual |
| folios_impresos, folios_grabados, folios_anulados | I | O | Q | Recuentos de cohorte según estado al corte; pendientes se derivan fuera de VIDA si autorizados |

Los tres recuentos son agregación específicamente aprobada, no indicador de satisfacción; no exponer pequeños recuentos complementarios si permiten inferir datos suprimidos. Grabados y anulados no pueden superar impresos en conjunto si todos están disponibles; no imputar cero por supresión. La definición de cohorte queda pendiente de ratificación del responsable como concreción del contrato (la especificación vigente solo dice por centro y mes). No exportar profesionales, folios ni relación con respuestas.

## Aceptación

- Cuatro respuestas del mismo centro/mes/prestación con N=5: contexto nulo; cinco no garantizan anonimato si la combinación con otros datos es rara.
- Reexportación y distintos filtros no permiten obtener contexto por comparación; no ofrecer selección diaria ni de folios individuales.
- Respuesta válida con escala 0 y otra NS/NC se distinguen, versiones y pregunta coherentes; ningún ID ciudadano ni timestamps en filas o manifiesto de respuesta individual.
- Folio impreso en noviembre y grabado en diciembre: cambia la cohorte de noviembre al reexportarla; la respuesta se registra en diciembre, sin relación identificable entre ambos. No multiplicar folios al unir con ítems.
