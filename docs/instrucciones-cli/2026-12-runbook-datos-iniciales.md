# Instrucciones CLI — Runbook: datos iniciales y configuración mínima

**Origen:** revisión del runbook (`docs/puesta-en-produccion.md`) tras cerrar el encargo de bloqueantes (`docs/instrucciones-cli/2026-12-bloqueantes-1-0.md`, fase 7). Dos huecos detectados:
1. En producción no se ejecuta `AgendaSeeder` y nada crea los tipos de slot: sin ellos no se genera ningún hueco de agenda. El runbook no lo dice.
2. `TipoPlanSeeder` no aparece en el runbook, ni entre los seeders que se ejecutan ni entre los que no: no está claro cómo se crean los tipos de plan en producción.

Los dos son el mismo problema: el runbook no tiene un inventario completo de qué datos necesita una instalación nueva ni de dónde salen. Este encargo lo completa.
**Estado:** decisión RB1 confirmada por el Delegado Digital el 7 dic 2026. Listo para ejecutar.
**Tests:** TF-RBK-01 a TF-RBK-04.

**Regla de trabajo:** si el código contradice estas instrucciones o aparece un caso no previsto, **detente y pregunta**. BD compartida con staging: nada de `db:seed` general ni `migrate:fresh`.

---

## Decisión (confirmada el 7 dic 2026)

| Id | Decisión |
|---|---|
| **RB1** | **Criterio para clasificar los datos de una instalación nueva:** (a) **datos institucionales estables, comunes a cualquier organización que use VIDA** (roles y permisos, catálogos del sistema, tipos de plan básicos, tipos documentales, escalas validadas…) → seeder idempotente que **solo crea lo que falta** y no sobrescribe (como `PrestacionesSeeder` tras B23), y se ejecuta en producción; (b) **configuración propia de cada organización** (tipos de centro, centros y sus UO, tipos de slot, tipos de cita, horarios, plantillas de informe, fichas de valoración, parámetros…) → la crea `adm_sistema` (o quien corresponda) en el backoffice, y el runbook dice quién, dónde y en qué orden; (c) **datos de prueba o demo** → nunca en producción |

---

## Paso 1 — Inventario

1. Todos los seeders del repositorio (`database/seeders` y los de cada módulo): qué crean, si los llama `DatabaseSeeder`, si son idempotentes y si sobrescriben datos existentes.
2. Todas las tablas de catálogo o configuración que la aplicación necesita para funcionar, tengan seeder o no (tipos de slot, tipos de cita, tipos de plan, tipos de centro, tipos documentales, escalas, fichas de valoración, catálogos del sistema, plantillas, parámetros de informe…).
3. Para cada una, qué pasa si está vacía en producción (qué pantalla o proceso falla y cómo: error, lista vacía, nada se genera sin avisar).
4. Clasifica cada elemento según RB1 y propón la tabla. **Espera confirmación** si algún seeder de tipo (a) hoy mezcla datos de prueba (como pasaba con `PrestacionesSeeder`) o sobrescribe datos existentes: separarlo o cambiarlo forma parte del paso 2 solo si se confirma.

## Paso 2 — Seeders de datos institucionales

1. Los seeders de tipo (a) quedan idempotentes y sin sobrescribir (solo crean lo que falta por clave o código).
2. Un seeder de entrada único para producción (p. ej. `DatosInicialesSeeder`) que llama solo a los de tipo (a), en el orden correcto. `DatabaseSeeder` sigue siendo el de desarrollo.
3. `TipoPlanSeeder`: clasifícalo según el inventario. Si los tipos de plan básicos (PISO, PIA…) son de tipo (a), entra en `DatosInicialesSeeder`; si dependen de la organización, documenta su creación en el backoffice.

## Paso 3 — Runbook

1. **Nueva sección «Datos iniciales»** en `docs/puesta-en-produccion.md` con la tabla del paso 1: elemento, tipo (a/b/c), de dónde sale (seeder o backoffice), quién lo crea y qué falla si falta. Incluye explícitamente `AgendaSeeder`, `TipoPlanSeeder` y los mundos demo.
2. **Nueva sección «Configuración mínima para que un centro funcione»**, en orden: tipo de centro (con sus tipos de slot en «Citas», B8), centro y su UO, tipos de cita y su enlace con los tipos de slot, horario del centro, profesionales con adscripción y perfil horario, publicación del primer cuadrante. Para cada paso: quién lo hace (`adm_sistema`, `adm_usuarios`, supervisión), dónde (pantalla del backoffice u operativa) y cómo comprobar que ha funcionado (p. ej. «la Agenda del centro muestra huecos»).
3. Añade los dos puntos a la checklist de salida.

## Paso 4 — Aviso cuando falta configuración

1. `sistema:vigilar` (fase 7) añade una comprobación: centros activos sin tipos de slot en su tipo de centro, sin horario vigente o sin ningún profesional con perfil horario. Alerta a `adm_sistema` con la lista, sin repetirla mientras no cambie.
2. Si el paso 1.3 encuentra otros elementos cuya ausencia hace fallar algo **en silencio**, propónlos para esta comprobación; no los añadas sin confirmación.

---

## Cierre

1. Suite completa sin fallos nuevos y CI en verde.
2. CHANGELOG, SESSION y BACKLOG (si queda algo pendiente del inventario). Push y despliegue en verde.

---

# Tests — TF-RBK-01 a TF-RBK-04

**TF-RBK-01 — Datos iniciales en una BD vacía:** con la BD de tests migrada y vacía, `DatosInicialesSeeder` crea roles, permisos, catálogos y el resto de elementos de tipo (a), y ningún dato de prueba **[negativo]** (sin ciudadanos, usuarios de prueba, mundos demo ni herramientas de prueba).
**TF-RBK-02 — Idempotente y sin sobrescribir:** dos ejecuciones dejan lo mismo; un elemento modificado a mano no se cambia **[negativo]**.
**TF-RBK-03 — Vigilancia de configuración:** un centro activo sin tipos de slot en su tipo genera una alerta a `adm_sistema`; con la configuración completa, ninguna.
**TF-RBK-04 — Centro mínimo funcional:** siguiendo los pasos de «Configuración mínima» sobre los datos iniciales (en un test), el centro publica cuadrante y tiene huecos citables.
