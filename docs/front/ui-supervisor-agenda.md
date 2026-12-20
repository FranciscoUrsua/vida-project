# UI — Agenda de supervisión

> **Referencia de interfaz actualizada el 20 de diciembre de 2026.** El diseño inicial de junio se conserva en [su versión histórica](https://github.com/FranciscoUrsua/vida-project/blob/011af2e6dbdc3e15a5be8cd4fa948559f31dfd82/docs/front/ui-supervisor-agenda.md). Las reglas funcionales corresponden a [Agenda](../modulo-agenda.md), [Agenda de centro](../modulo-agenda-centro.md), [Citas](../modulo-citas.md) y [Tipo de centro](../modulo-tipo-centro.md).

No hay un menú independiente para el rol supervisor: el menú operativo común ofrece las entradas según capacidad y centro. El modo de agenda se configura en el tipo de centro; no en cada centro de forma independiente.

| Tarea | Entrada de UI |
|---|---|
| Horario, semana tipo, tipos de hueco y perfiles | Configuración prevista en Agenda §5; `agenda.semana-tipo` (`SemanaTipoComponent`) cuando corresponda. |
| Cuadrante del centro | `supervision.cuadrante` es la entrada que resuelve el centro supervisado y redirige al mes en `agenda.cuadrante` (`CuadranteMesComponent`). |
| Ausencias, excepciones y eventos | `agenda.supervisor.ausencias`, `agenda.supervisor.excepciones`, `agenda.supervisor.eventos`. También hay ruta `agenda.supervisor.cuadrante`. |
| Agenda del centro para recepción | `agenda.centro`, con permiso `agenda.ver_centro` y acciones bajo la política de citas; no es el cuadrante de supervisión. |
| Bandeja de citación y cita directa | `agenda.citas.bandeja`, `agenda.citas.nueva`, con comprobaciones de permiso y ámbito. |

La generación, publicación, ajuste y reasignación de cuadrantes, excepciones y huecos siguen la especificación de Agenda; las citas, la de Citas. No reintroducir la disposición, publicación manual obligatoria ni valores estimados de la primera versión como reglas nuevas. La UI se ajusta al [sistema de diseño](../design-system/README.md).

Los escenarios de pruebas se consultan en los módulos funcionales y en [los tests de Agenda](../../vida/Modules/Agenda/tests/). El [documento de tests inicial](tests-ui-supervisor-agenda.md) es histórico, no una certificación de cobertura ni una ejecución.
