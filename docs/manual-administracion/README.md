# Manual de administración funcional de VIDA360

**Borrador de estructura para la versión 1.0 · 22 de diciembre de 2026.** Dirigido a quienes configuran la organización y sus servicios, no a quien instala el servidor ni a quien presta atención directa. Es complementario al [manual de usuario](../manual-usuario/README.md) y al [runbook de instalación](../puesta-en-produccion.md). Los permisos de administración del sistema, administración de usuarios y supervisión son distintos; no se presupone que una misma persona los tenga todos.

<a id="primer-centro"></a>
## Primer recorrido: preparar un centro para trabajar

Partimos de una instalación con datos generales y administrador inicial, y, si procede, el paquete municipal cargado. Si el paquete ya incorpora alguna configuración, compruebe y reutilice lo que existe, no cree duplicados.

1. Acceda a Administración desde el menú de usuario, con la cuenta autorizada. Compruebe que dispone de la organización y el tipo de centro adecuados.
2. Prepare los tipos de slot y las reglas de citas del tipo de centro.
3. Configure su unidad organizativa y el centro, con su tipo y adscripción.
4. Compruebe los tipos de cita y los tipos de slot en que se pueden concertar; configure sus horarios de centro vigentes.
5. Desde la administración de usuarios, configure los profesionales, sus usuarios, roles y adscripciones. La supervisión comprueba sus perfiles horarios.
6. Desde la operativa de supervisión, genere y publique el cuadrante. Compruebe en una instalación de prueba que la agenda muestra huecos y una solicitud puede encontrar disponibilidad.

Para el orden completo, las responsabilidades, las rutas de configuración y las comprobaciones, seguir el [runbook §8 bis](../puesta-en-produccion.md#8-bis-configuración-mínima-para-que-un-centro-funcione). Este recorrido no sustituye las verificaciones técnicas ni autoriza a cambiar datos de un centro en producción como ejercicio.

## Entornos de prueba, demostración y formación

Solo en un entorno no productivo autorizado. La página Sistema › Mundos de prueba, demo y formación permite consultar los mundos disponibles, validarlos, simular su carga y añadirlos o completarlos. Los mundos vigentes son «Prueba CIAM» (`demo_ciam`) y `prueba_atencion`, un ejemplo pequeño de atención informativa; los cinco mundos históricos de formato reset se retiraron. Ambos se cargan con el motor incremental común, que no borra otros mundos.

Para cargar `demo_ciam`, la instalación debe tener los datos generales y el paquete de Madrid. Prepare los horarios vigentes de CIAM Puente de Vallecas y CSS Entrevías, habilite una rejilla de citas compatible con el tipo genérico «Cita» y active las encuestas de satisfacción del tipo CIAM. Después de la carga, compruebe el resultado con `demo:ciam:comprobar`.

Si el entorno está habilitado como destino desechable, la misma página permite guardar un punto de restauración («Guardar punto», marcando «Punto limpio» y certificándolo cuando sea la configuración de partida), «Restaurar punto» y «Reemplazar todos los mundos». Restaurar o reemplazar afecta a toda la base de datos y a los ficheros respaldados: se pierde la actividad y la configuración posteriores al punto. Exige excluir a cualquier proceso que escriba fuera de VIDA y se rechaza si VIDA no puede detener las nuevas escrituras y esperar a las peticiones y trabajos activos. Escriba el nombre del punto para confirmar. Las solicitudes se procesan en segundo plano y vuelven a comprobar su permiso al ejecutarse; el resultado queda en la página. Consulte el [README del proyecto](../../README.md#6-datos-de-demo-opcional) y [mundos.md](../mundos.md) para la preparación técnica de un entorno aislado.

## Política de contraseñas

La administración del sistema la configura en Sistema → Configuración → «Política de contraseñas». Puede fijar la longitud mínima (nunca menos de 12 caracteres) y exigir letras, números, mayúsculas y minúsculas, y símbolos. Se aplica a las contraseñas que se establezcan desde ese momento, también a las que asigna la administración de usuarios; nadie tiene que cambiar la que ya usa.

## Roles que necesitan aprobación

Al asignar uno, la persona conserva lo que tenía hasta que se apruebe. Si usted está en varias unidades, elija desde cuál lo asigna. Añadir otro centro a quien ya tiene uno de estos roles también queda pendiente. Si se rechaza, use «Reformular o retirar solicitud» en la ficha del usuario: explique el motivo y se pedirán de nuevo todas las aprobaciones.

## Tipos de plan y tipos de centro

Tipos de plan → «Proponer la protección especial al abrir un plan»: actívelo en los planes en los que conviene valorarla siempre, por ejemplo los de violencia de género.

En las fichas de valoración de un tipo de centro, no marcar ninguna equivale a ofrecerlas todas. Si se eligen unas concretas y después todas ellas se desactivan, el tipo se queda sin fichas: no pasa a ofrecerlas todas.

## Ejemplos de configuración inicial

Estos valores son ejemplos: sustitúyalos por los que apruebe su organización.

- **Horario de centro:** lunes a viernes, apertura y atención de 9:00 a 19:00.
- **Tipos de slot:** Entrevista TSR (45 min, 20 % para urgencias, cualquier origen); Primera atención SIA (30 min, 30 %, cualquier origen); Reunión de coordinación (60 min, 0 %, solo interno, requiere espacio). Elija en el tipo de centro cuál se usa para las citas.
- **Plantilla de informe social:** una sección automática con los datos básicos del ciudadano y otra de texto libre obligatoria, «Valoración». Créela inactiva y actívela cuando el texto esté aprobado.
- **Parámetros de informe:** `ciudad`, `nombre_sistema`, `web_municipal` y `telefono_atencion`, para usarlos como variables en las plantillas.

## Esquema de capítulos por desarrollar

- **Organización y centros:** unidades organizativas, ámbitos territoriales, redes, tipos de centro y capacidades.
- **Usuarios y profesionales:** altas, adscripciones, roles, permisos, bajas y cuentas iniciales.
- **Agenda y atención:** horarios, tipos de slot y cita, perfiles y cuadrantes.
- **Intervención:** tipos de plan, instrumentos, fichas, escalas, objetivos y actuaciones.
- **Prestaciones, recursos y actividades:** catálogo, disponibilidades, tipos de actividad y configuración aplicable.
- **Documentos, informes y consentimientos:** tipos documentales, plantillas, requisitos de acción y circuitos de firma.
- **Comunitaria, comunicaciones y encuestas:** opciones por centro, canales y recogida.
- **Verificación funcional:** casos de prueba de configuración y procedimientos de revisión.

El detalle se desarrollará con el cierre de la 1.0, sin duplicar las especificaciones. La autoría y actualización del paquete municipal requiere su propia guía técnica. La gestión de datos de demo o formación se resume arriba y se detalla en [mundos.md](../mundos.md). La política de mantenimiento es la del [manual de usuario](../manual-usuario/README.md#mantenimiento-del-manual).
