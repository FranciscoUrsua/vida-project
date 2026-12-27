# Guion de pruebas de staging — noviembre de 2026

**Estado:** fichero creado el 27 de diciembre de 2026 para recoger la sección «Padrón (simulado)» (PD-2026-12-10-03). El guion original de 90 casos de la ronda 1 no se ha recuperado; sus casos no se reproducen aquí.  
**Ámbito:** pruebas manuales en staging. La ronda 2 se organiza en el [guion de pruebas de aceptación en staging, ronda 2](pruebas/guion-pruebas-staging-ronda2.md).

Este fichero no sustituye al guion de la ronda 2 ni afirma que los recorridos se hayan ejecutado.

### Padrón (simulado)

Staging usa el Padrón simulado (`padron.conector = mock`, migración `2026_12_10_100001`). Para cualquier otro documento, el simulado contesta de forma estable: el 80 % de los documentos «figuran», con titular y convivientes inventados, y el resto no.

| Documento | Respuesta del Padrón |
|---|---|
| `11111111H` | Lucía Romero Gallego, con tres convivientes: Andrés Molina Ortega (`77777777B`), Pablo Molina Romero (`88888888Y`) y Sara Molina Romero (sin documento) |
| `22222222J` | Ernesto Vidal Campos, sin convivientes |
| `33333333P` | Marta Ibáñez Soler, con Irene Soler Navas (`99999999R`) y un conviviente protegido, que no debe aparecer |
| `X1111111G` (NIE) | Amina Benali, con Youssef Benali (`X3333333N`) |
| `44444444A`, `Y2222222E` | No figura en el Padrón |
| `55555555K` | Más de una persona con ese documento |
| `66666666Q` | El Padrón no responde |

**Recorrido 1. Alta con convivientes (`11111111H`).** Inicio → Alta de ciudadano/a → buscar por NIF `11111111H` → «Consultar padrón». Comprobar que nombre, apellidos, fecha de nacimiento, sexo y domicilio llegan con la etiqueta «padrón». Guardar. En el paso «Convivientes según el Padrón» salen tres filas sin marcar, con los documentos enmascarados (`****7777B`, `****8888Y`, «Sin documento»). Marcar a Andrés como «Cónyuge» y a Pablo como «Hijo/a», y dejar a Sara sin marcar. Intentar confirmar con una fila marcada y sin «¿Qué es para Lucía?»: lo impide. Confirmar. Comprobar que la ficha de Lucía muestra la unidad de convivencia con Andrés y Pablo «sin verificar» y las dos relaciones, y que Sara no existe en el buscador. Repetir el recorrido con un usuario de `consulta_basica`: también ve el paso de convivientes. Con «Añadir conviviente que no figura en el Padrón» se abre el panel de la unidad de convivencia para añadir a alguien que ya esté en VIDA.

**Recorrido 2. Alta de una persona no empadronada (`44444444A`).** Buscar por NIF `44444444A` → «Consultar padrón» → aparece «La persona no figura en el Padrón.» con la lista de motivos (PSH y VVG solo para intervención). Elegir «Otra excepción» y completar el alta. El paso de convivientes no aparece. Con `55555555K` sale el aviso de varios resultados y la misma lista.

**Recorrido 3. Consulta desde el panel con el Padrón caído (`66666666Q`).** Dar de alta con «Otra excepción» a una persona con NIF `66666666Q` (en el alta, el Padrón tampoco responde y aparece «Reintentar») y abrirle la Historia Social. En la Historia Social → Unidad de convivencia → «Gestionar UC» → «Consultar convivientes en el Padrón»: aparece «El Padrón no responde ahora mismo.» y nada cambia. Después, con la ficha de Marta (`33333333P`, dada de alta antes), «Consultar convivientes en el Padrón» propone solo a Irene. Comprobar que a una persona dada de alta como VVG no le sale el botón.
