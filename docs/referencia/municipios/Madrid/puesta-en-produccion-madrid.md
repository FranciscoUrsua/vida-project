# VIDA360 — Puesta en producción en el Ayuntamiento de Madrid

**Estado:** plan de implantación aprobado; ejecución y evidencias pendientes.  
**Fecha:** 26 de diciembre de 2026. **Revisión de pendientes operativos:** 29 de diciembre de 2026.  
**Objetivo:** implantar la versión 1.0 de VIDA360 una vez aceptada, sin incorporar requisitos particulares de Madrid al núcleo del producto.

## 1. Alcance y referencias

Este documento recoge decisiones de implantación, configuración municipal y verificaciones previas a la entrada en servicio. No sustituye a `docs/puesta-en-produccion.md`, que contiene el procedimiento técnico general y sus comprobaciones, ni a las especificaciones de los módulos. El producto puede estar terminado y la implantación municipal seguir pendiente.

Referencias:
- `README.md`, `docs/puesta-en-produccion.md`, `docs/decisiones-tecnicas.md` y `docs/mundos.md`: despliegue, seguridad, instalación y separación de datos.
- `vida/database/municipios/madrid/`: paquete operativo municipal. Las fuentes y materiales de referencia de Madrid no son datos de carga.
- `docs/modulo-usuarios-permisos.md`, `docs/modulo-comunicaciones.md`, `docs/modulo-documentos.md`, `docs/modulo-consentimientos.md`, `docs/modulo-tipo-centro.md`, `docs/modulo-ciudadania.md` y `docs/geocodificacion.md`.
- [Guion de pruebas de aceptación de staging de la 1.0](../../../pruebas/guion-pruebas-staging-ronda2.md), separado de este documento.

Los responsables indicados a continuación son interlocutores de referencia, no asignaciones formales. Cada casilla se cerrará con fecha, responsable y referencia a la evidencia o decisión. No se almacenarán credenciales, datos reales de personas ni detalles sensibles de infraestructura en el repositorio.

## 2. Infraestructura y operación

**Interlocutores:** Delegado Digital, IAM y administración de sistemas.

- [ ] Acordar infraestructura, conectividad, dominios, accesos, responsables operativos y calendario de despliegue. Revisar y aprobar el runbook general con el Delegado Digital.
- [ ] Validar una instalación limpia en un destino aislado, con las capas de datos iniciales y municipal, siguiendo las guías vigentes. Verificar los resultados antes de usar el procedimiento en producción.
- [ ] Ejecutar y documentar las comprobaciones del runbook (§§1–7 y 10–11): HTTPS, variables de entorno, depuración desactivada, migraciones, permisos, custodia, claves, antivirus, herramientas PDF, cola, planificación y vigilancia. En particular, comprobar coherencia de límites de subida, `StreamMaxLength` de clamd y perfiles AppArmor de qpdf y gs, y repetir estas verificaciones cuando cambien las versiones afectadas.
- [ ] Comprobar la gestión y custodia de las claves y las copias/restauraciones en un entorno autorizado. Para la 1.0, usar el mecanismo de fichero de clave maestra documentado en el runbook; KMS/HSM continúa como evolución del producto, no como una tarea de configuración de esta implantación.
- [ ] Instalar la vigilancia horaria independiente del planificador y el worker de cola de acuerdo con el runbook, sin duplicar procesos previos; comprobar el resultado de salud y el circuito de avisos.
- [ ] Acordar procedimiento de despliegue, recuperación ante fallo e interlocutores de soporte. No realizar operaciones destructivas ni restauraciones sobre producción para validar el procedimiento.

**Staging antes de producción:** la configuración de la vigilancia horaria estaba pendiente según el registro del 26 de diciembre; acordar con su administrador incorporarla y decidir si staging utiliza cron.d y systemd o mantiene temporalmente crontab y PM2. Local y staging compartían la BD `vida` según el acuerdo registrado; comprobar si sigue siendo así antes de cualquier intervención. No usar dicha BD para `demo:reset`, `migrate:fresh`, `db:seed`, otras pruebas destructivas o restauraciones. Los preparativos específicos de staging están en el guion de aceptación; no se ejecutan sin autorización. La validación de mundos e instantáneas debe realizarse únicamente en un destino desechable autorizado.

## 3. Identidad, comunicaciones y seguridad

**Interlocutores:** IAM, Delegado Digital, administración del sistema y DPD.

- [ ] Obtener de IAM el servicio de correo y remitente autorizados para VIDA360. Configurar las variables `MAIL_*` y la activación del canal de correo según el runbook y `docs/modulo-comunicaciones.md`, mediante los medios de gestión de secretos aprobados. No incluir valores reales en el código ni en el repositorio.
- [ ] Verificar en un entorno controlado envío y recepción efectiva de correo de prueba, recuperación de contraseña, aviso de cambio y vigilancia, con la cola operativa.
- [ ] Acordar la política organizativa de contraseñas y configurar las opciones disponibles en Filament («Política de contraseñas»: mínimo configurable de 12, requisitos de complejidad). Si la política requiere capacidades genéricas no disponibles, registrarlas como requisito de desarrollo, no como excepción específica de Madrid.
- [ ] Identificar quiénes serán administradores iniciales del sistema y responsables de usuarios y supervisión; comprobar que las asignaciones con aprobación previa pueden resolverse por personas distintas del solicitante y del destinatario, conforme a la especificación vigente. Evitar depender de un único administrador; prever un segundo `adm_sistema` independiente (caso #41) para el respaldo aprobado.
- [ ] Si se actualiza una instalación anterior al nuevo circuito de roles, identificar las solicitudes pendientes sin origen/alcance registrado y reformularlas desde la edición del usuario siguiendo la especificación vigente. No resolverlas con datos inferidos ni activar roles automáticamente. En una instalación nueva, no aplica.
- [ ] Verificar que ninguna credencial histórica de demo sigue vigente en entornos que vayan a utilizarse: su retirada del fichero documental no la invalida ni borra el historial Git. Si se detectan credenciales aún activas, acordar su rotación o retirada con el responsable; la eventual actuación sobre el historial es una decisión separada, no autorizada por este plan. En staging, seguir las comprobaciones del guion de aceptación.
- [ ] Determinar con IAM la categoría ENS aplicable y revisar las medidas y evidencias requeridas antes de producción. Revisar también con los responsables competentes las obligaciones aplicables de interoperabilidad y protección de datos, sin dar ninguna conformidad por supuesta.
- [ ] Informar al DPD del índice de búsqueda de personas y documentar los acuerdos; revisar auditoría de autenticación y accesos, custodia y protección de colectivos especiales.

## 4. Configuración de la organización y los servicios

**Interlocutores:** responsables del Área, responsables de centros, administración funcional.

- [ ] Validar el paquete de Madrid y revisar la simulación de su carga antes de aplicarlo conforme a la sección municipal del runbook. Contrastar las diferencias con las fuentes vigentes. No presumir que volver a cargar el paquete actualiza datos existentes.
- [ ] Completar y validar el organigrama real, UO, centros, tipos de centro y unidades tramitadoras. Revisar expresamente los tipos de centro cuya UO funcional se hubiera asignado a la raíz como sustitución provisional; corregirlos tras disponer de las UO reales.
- [ ] Revisar el catálogo vigente de prestaciones, vías de acceso, tipos de centro, requisitos, formularios y documentos requeridos. Las unidades tramitadoras de prestaciones de expediente externo deberán ser las reales; no aceptar «centro de solicitud» como sustitución sin validación.
- [ ] Validar el ámbito, modo de funcionamiento, duración, ventanas y segmentos de agenda por tipo de centro; comprobar la coherencia de los centros del mismo tipo. Configurar horarios, tipos de slot, tipos de cita y perfiles horarios de los profesionales; verificar que cada centro que dé citas ofrece huecos conforme al runbook §8 bis.
- [ ] Cargar y revisar profesionales, usuarios y adscripciones reales; verificar roles, accesos por UO, circuitos de supervisión, protección especial y DNI/NIE de firmantes.
- [ ] Validar los tipos de plan, fichas, escalas, herramientas y plantillas de informe aplicables a cada servicio. Confirmar con el Ayuntamiento si se usan los parámetros de informe `ciudad` (Madrid), `nombre_sistema` (Servicios Sociales Municipales), `web_municipal` (www.madrid.es) y `telefono_atencion` (010), y con qué valor. Se introducen en el backoffice, «Parámetros de informe»; el paquete no los incluye.
- [ ] **Instrumentos del CIAM:** validar los módulos opcionales del CMGB-Interseccional y decidir su activación. En el paquete está declarado inactivo en `servicios/ciam/escalas.yaml`, y `pia_malestares` ya lo referencia en `tipos_plan.yaml`; comprobar que quede disponible como escala recomendada cuando se apruebe, sin modificar otros servicios ni abrir una tarea para duplicar esa referencia. Mantener la RVD-BCN fuera de la siembra hasta una decisión expresa de uso. Recuperar, si están disponibles y son pertinentes, los materiales históricos del análisis/plan del CIAM (`docs/analisis-documentos-ciam-2026-12.md`, `docs/plan-demo-ciam-2026-12-21.md`), que no constan en Git al 29 dic; el guion de demostración existe, no acredita esa validación institucional.
- [ ] Confirmar que no hay usuarios, mundos, documentos o herramientas de prueba en producción. En especial, revisar la ficha, escala `prueba_riesgo_vivienda` y plantilla del antiguo ejemplo del área jurídica: excluirlas de una instalación limpia o sustituirlas por herramientas reales aprobadas si existiesen de una instalación anterior. No eliminar datos operativos sin autorización.

## 5. Territorio e integración con el Padrón

**Interlocutores:** IAM, responsables de Padrón, administración del sistema.

### 5.1 Callejero
- [ ] Ejecutar la primera importación del callejero de Madrid de acuerdo con el runbook §9; verificar versión, recuentos y una muestra representativa de búsquedas.
- [ ] Seleccionar `geocoder.proveedor = callejero` una vez disponible la fuente. Confirmar actualización periódica y vigilancia de antigüedad.
- [ ] Validar las zonas de influencia oficiales de cada CSS por secciones censales (código INE). El paquete de Madrid trae ámbitos provisionales por barrios (DS-2026-12-26-06), no la fuente oficial. Obtener el fichero o confirmación de los responsables territoriales antes de configurar la asignación real; no inferir las zonas desde la dirección del centro. El dominio admite secciones, pero el formato/cargador de ámbitos del paquete actualmente admite barrios; al contar con la fuente, acordar cómo configurar o importar las secciones y registrar una tarea de desarrollo específica si hace falta ampliar el cargador. Comprobar cobertura y ausencia de solapes; no reasignar personas existentes automáticamente.

### 5.2 Padrón (ePob – Conecta)

El adaptador municipal `epob_conecta` existe; en la documentación consultada consta que se ha probado con respuestas grabadas, no que la integración real haya sido aceptada. Antes de activar la integración, confirmar con IAM:

- [ ] Endpoints, cuenta de servicio de Buroweb, `OIDPARINS` y configuración `PADRON_EPOB_*` para preproducción y producción. Verificar conectividad y autorización desde cada destino.
- [ ] Códigos `TIPODOC` de NIE y pasaporte (`getTipoDocumento`), formato de `IDNUMBER` para NIE y tratamiento de los ceros iniciales del DNI (confirmar las nueve posiciones).
- [ ] Inclusión del titular en `DATOSFAMILIARES` de `getFamiliaHabitanteByDNI` y uso de NIA para evitar duplicidades.
- [ ] Permisos de la cuenta para `HABPROTEGIDO` y comportamiento seguro si no se puede consultar ese dato.
- [ ] Cómo se identifica una sesión SSO caducada y espacio de nombres de `ERROR`; comprobar la distinción entre fallo de autenticación, indisponibilidad y otros errores.
- [ ] Realizar pruebas autorizadas de integración, incluyendo alta, convivientes, no empadronamiento, protección y servicio no disponible; documentar evidencias sin guardar datos reales ni respuestas sensibles en Git.

Si las comprobaciones revelan un defecto del adaptador, abrir la incidencia de desarrollo correspondiente. No confundir la prueba del simulador con la aceptación del proveedor real.

## 6. Documentación, conservación y consentimientos

**Interlocutores:** Jurídica, DPD, archivo municipal, responsables funcionales.

- [ ] Acordar calendarios de conservación por tipo documental y límites de tamaño y páginas; configurar lo acordado, siguiendo `docs/modulo-documentos.md`. No activar destrucción sin los acuerdos correspondientes.
- [ ] Validar los textos de consentimiento aplicables al CIAM Puente de Vallecas y el tratamiento de la información de protección de datos. En el estado documentado el 12 de diciembre, los cuatro tipos estaban publicados como versión 1 no validada y sus PDF se marcaban BORRADOR. Publicar versiones validadas por el circuito de administración tras la aprobación. D9: la revisión de los textos municipales no bloquea la versión genérica, pero un borrador no se da por apto para uso real.
- [ ] Acordar con los responsables qué servicios, tipos de consentimiento, requisitos y circuitos están habilitados inicialmente. Confirmar el tratamiento de los casos reservados y la protección especial conforme a las especificaciones vigentes.

### Exportación para analítica (BigQuery)

Requisito de implantación Madrid, separado del cierre del producto genérico. Aplicar [especificación](../../../exportacion-analitica.md); no activar perfiles con datos reales antes de autorización.

- [ ] Acordar con IAM proyecto/facturación, datasets de staging y publicación, ubicación, identidad de servicio/credenciales seguras y permisos mínimos; entornos aislados.
- [ ] Autorizar finalidad, destinatario, ámbitos, campos/precisiones, vinculación, umbrales, retención y evaluación de riesgo con responsable del tratamiento/DPD y EIPD cuando proceda. No asumir anonimato por seudonimización.
- [ ] Verificar el conector en proyecto autorizado y aislado con datos ficticios; preparar primera carga y frecuencia/ventanas de reconciliación, límites y alertas.
- [ ] Acordar retención, Time Travel/fail-safe, retirada de tablas activas/copias, custodia CSV y gestión de incidentes con responsables de los destinos. No dar por resuelta una retirada sin evidencia.
- [ ] Aceptación de calidad, equivalencia, protección, rendimiento y entrega con responsables; documentar resultado, responsables operativos y procedimientos. Power BI y explotación posterior fuera de VIDA.

## 7. Aceptación y entrada en servicio

- [ ] Disponer de una versión de producto identificada por etiqueta o commit, CI en verde, manuales y procedimiento de instalación vigentes y aceptación funcional registrada. Vincular el informe de staging; las incidencias de producto no resueltas se gestionan en el BACKLOG.
- [ ] Aceptar la configuración municipal e integraciones reales; registrar pendientes, decisiones, responsables y evidencia. Los textos, catálogos y servicios no validados no se darán por operativos.
- [ ] Confirmar formación, disponibilidad de los manuales, perfiles iniciales, soporte y comunicación a los usuarios.
- [ ] Realizar comprobaciones postdespliegue del runbook con cuentas y datos de prueba autorizados, sin importar mundos en producción.
- [ ] Autorizar expresamente la entrada en servicio por los responsables correspondientes. Registrar fecha, versión, alcance de centros/servicios activados, evidencias y pendientes admitidos.

## 8. Seguimiento funcional y operativo posterior (no bloqueante del producto)

Las actuaciones siguientes son de adopción, contenido o vigilancia. No condicionan por sí solas el cierre de la 1.0; acordar fechas y responsables con los centros o administradores cuando proceda.

- [ ] Valorar con los responsables funcionales el pilotaje y la formación en la SSM (matriz de autosuficiencia); utilizar la configuración de fichas existente si se aprueba (I-02 del inventario de diciembre).
- [ ] Con las primeras recogidas reales de encuestas de satisfacción, revisar con los centros las preguntas y la escala de la versión 1. Publicar una nueva versión solo si se acuerda, por el procedimiento existente y teniendo en cuenta la continuidad de la serie.
- [ ] Valorar y preparar una hoja del cuestionario en lectura fácil de la misma versión sin cambiar las preguntas ni romper la serie. Es una tarea de contenido/validación funcional; si exige una nueva capacidad de software, abrir entonces la tarea de producto.
- [ ] Vigilar el coste de `inkcov` con documentos representativos y carga real autorizada (medición histórica: 6–14 s por PDF grande en 1 CPU). Si se acredita un problema de rendimiento, registrar en BACKLOG la incidencia y evaluar alternativas técnicas sin reducir la calidad del control de custodia por iniciativa propia.

El 31 de enero de 2027 es el objetivo de cierre de la versión 1.0 del producto; no se presupone que sea la fecha de puesta en producción de Madrid.
