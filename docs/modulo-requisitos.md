# Motor transversal de requisitos de acción — VIDA 360

**Estado:** motor v1 implementado (diciembre 2026). Su primer tipo es el consentimiento vigente. Ver `modulo-consentimientos.md` para su especificación funcional y DS-2026-12-11-02 para las decisiones de integración.

## 1. Responsabilidad

Los permisos resuelven quién puede actuar; los requisitos, cuándo puede hacerse una acción autorizada. Un requisito nunca concede acceso ni sustituye una policy. Cada requisito combina acción, ámbito, condición opcional, tipo y parámetros, y nivel. Los aplicables se suman y prevalece el más restrictivo. El centro es el de la acción.

- Acciones: abrir Historia Social, crear plan, inscribir en actividad, dar cita, registrar atención, derivar.
- Ámbitos: global, tipo de centro, centro, tipo de plan, actividad.
- Niveles: bloqueante (sin excepción de rol), salvable con justificación (mínimo 20 caracteres, vinculada a la acción creada) y aviso. Indeterminado se trata como incumplido.
- Excepciones aprobadas: si no se crea una historia porque ya existe no se verifica; un plan de UC sin persona titular no se verifica. La cita recibida de un sistema externo no se bloquea, se marca con aviso, conforme a la especificación de consentimientos.

## 2. Integración de una acción

El servicio de la acción verifica dentro de su transacción y antes de crear nada, mediante `VerificadorRequisitos::exigir` o su envoltorio `ejecutar`. Las verificaciones no conformes quedan auditadas incluso si la transacción se revierte. La justificación de un incumplimiento salvable se vincula a lo creado, en la misma transacción de la acción. La pantalla muestra el resultado antes de confirmar mediante el componente `<x-requisitos::resultado>` y `VerificaRequisitos`; no reemplaza la comprobación en servidor. No revelar el nombre de un requisito reservado a quien no tiene acceso.

## 3. Extensión y configuración

Los tipos implementan `TipoRequisito` (clave, aplicabilidad, evaluación y descripción) y se registran en `RegistroTiposRequisito`. El tipo vigente es `consentimiento_vigente`, con las restricciones de propietario definidas en `modulo-consentimientos.md` §7. `RequisitosDePersona` reúne los requisitos de la persona en sus centros para la tarjeta de la ficha. `RequisitoAccionResource` permite configurarlos a `adm_sistema`.

Las instrucciones de implementación y los tests históricos están en `instrucciones-cli/2026-12-consentimientos-implementacion.md` y `instrucciones-cli/2026-12-consentimientos-tests.md`; no sustituyen este contrato y las decisiones posteriores.
