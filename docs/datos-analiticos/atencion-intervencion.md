# Atención e intervención profesional

Contrato 1.0; [convenciones](README.md), [Atención](../modulo-atencion.md) e [Intervención](../modulo-intervencion.md). Origen RegistroAtencion, Entrevista, PlanDeIntervencion. No exportar contenidos de Historia Social, apuntes, valoraciones, escalas, objetivos, diagnósticos ni notas. Identificar ciudadanos por relación operacional existente; jamás exportar número de Historia Social.

## registros_atencion

Grano: registro, manual o generado; PK atencion_id. Selección por fecha de atención; sustituir periodo/ámbito. Los registros de tipo actividad generados por inscripción no son asistencia efectiva. Dependencias: centros/UO, catálogos, persona/profesional autorizados; enlaces opcionales citas y origen.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| atencion_id | ID | R | P | Registro |
| persona_id | ID | O | P | Persona vinculada, si permitido |
| centro_id, centro_version_id | ID | O | Q | Centro real/evidencia de actuación |
| atribucion_centro | C | R | Q | registrada, reconstruida_fiable, desconocida; no razón de protección |
| profesional_id, profesional_version_id | ID | O | P | Autor, nulo en sistema |
| perfil_profesional_codigo | C | O | Q | Variante sin referencia individual |
| tipo | C | R | Q | informacion, actividad, contacto |
| origen | C | R | Q | manual, sistema |
| prestacion_codigo | C | O | E | Prestación autorizada |
| origen_tipo, origen_id | C, ID | O | P/Q | Tipo funcional normalizado y clave del hecho autorizado, no clase PHP; enlace inscripción si existe |
| cita_id, cita_generada_id | ID | O | P | Cita atendida y cita derivada, distintas relaciones |
| T(atencion) | temporal | R | Q | Fecha registrada de atención |

E1: registrar explícitamente centro de creación del acto, con contexto validado de cita/encargo/centro activo. No deducirlo de asignación de persona o profesional actual. Backfill por vínculo inequívoco a la cita atendida u otra evidencia; una cita generada puede tener otro centro y no es evidencia por sí sola. Sin cobertura inequívoca de autorización no exportar la fila a un ámbito local.

## entrevistas

Grano: una entrevista; PK entrevista_id. Selección por fecha_hora de entrevista; incluir estado registrado (borrador, completada, revisada) distinguiendo borrador de actividad efectivamente registrada; no contar borradores como realizadas. Dependencias comunes; relaciones a cita y plan sólo si existen y son autorizadas.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| entrevista_id | ID | R | P | Entrevista |
| persona_id | ID | O | P | Ciudadano de Historia Social |
| centro_id, centro_version_id | ID | O | Q | Centro de actuación |
| atribucion_centro | C | R | Q | registrada, reconstruida_fiable, desconocida |
| profesional_id, profesional_version_id | ID | O | P | Autor |
| perfil_profesional_codigo | C | O | Q | Variante generalizada |
| cita_id, plan_id | ID | O | P | Vínculos registrados |
| tipo, modalidad | C | O | E/Q | Tipo de entrevista y modalidad controlada |
| estado | C | R | Q | borrador, completada, revisada |
| T(entrevista) | temporal | R | Q | Fecha/hora registrada |

Centro propio a registrar en E1: contexto de cita, encargo o sesión seleccionada, sin atribuir automáticamente al centro de Historia Social. Sin duración real fiable no exportarla.

## planes_intervencion

Grano: plan (no cada revisión); PK plan_id. Selección de planes cuyo intervalo conocido solapa el rango o con inicio/cierre en él; incluir estados de borrador/activo/en_revision/cerrado diferenciados. Si carece de fechas, solo alcance completa o recuperación autorizada de desconocidos, no imputar al periodo actual. Reconciliación por ID de estados al corte y vigencias (no append, no sumar solapes); conservar fechas de cierre y corregir registros antiguos reexportados. No afirmar estado a una fecha pasada solo a partir del estado actual.

| Campo | Tipo | Nulo | Clase | Significado |
|---|---|---|---|---|
| plan_id | ID | R | P | Identidad del plan |
| persona_id | ID | O | P | Ciudadano de Historia Social |
| centro_id, centro_version_id | ID | O | Q | Centro propio del plan; versión contemporánea acreditada |
| tipo_plan_codigo, tipo | C | O | E | Tipo configurado y clase ASP/especializado según catálogo |
| profesional_responsable_id, profesional_version_id | ID | O | P | Responsable al corte, no autor de todas las actuaciones |
| perfil_profesional_codigo | C | O | Q | Variante sin ref individual |
| plan_asp_id | ID | O | P | Plan relacionado cuando exista |
| estado | C | R | Q | borrador, activo, en_revision, cerrado |
| T(inicio), T(firma), T(cierre) | temporal | O | Q | Fechas reales de negocio, desconocido legítimo según estado |
| version_plan | I | O | Q | Revisión vigente si necesaria; no equivale a un plan adicional |

No diagnóstico, contenido de objetivos, motivo de cierre, unidad de convivencia identificada ni información de otros casos. La fecha de cierre de plan no es fecha de cierre de Historia Social. Si no consta centro histórico, tratar conforme a regla común de evidencia y ámbito.

## Aceptación

- Cita, entrevista y registro vinculado: tres hechos de diferente tipo, no suma de tres atenciones; registros automáticos de actividad no equivalen a asistencia.
- Actuación sin cita o fuera del centro habitual: centro propio si validado; no inferir por Historia o perfil actual. Legado desconocido no aparece como actividad de centro incorrecto.
- Plan iniciado antes del intervalo y todavía vigente: se recupera conforme a vigencia; cierre posterior modifica el mismo ID. El estado actual no se retroproyecta.
- Relaciones suprimidas por política no activan consulta adicional de historias o actores ajenos. Nunca notas ni contenido clínico/social libre.
