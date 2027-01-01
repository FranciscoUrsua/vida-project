# CHANGELOG — VIDA 360 — Enero 2027

## 2027-01-01 — Exportación analítica, EA-E1 (completado localmente)

- DS-2027-01-01-01: se implementa en el árbol de trabajo la captura de centro y atribución en atenciones y entrevistas, centro prestador efectivo, asistencia por inscripción con autor/fecha, fecha de referencia y centro de fichas, y versionado/vigencia mínima de UO, cargos y catálogos. El backfill de atenciones y entrevistas usa únicamente la cita vinculada; sin evidencia se conserva el desconocido. La asistencia se registra desde Supervisión en sesiones celebradas y respeta el permiso existente de gestión.
- Mapeo de origen: `RegistroAtencion` y `Entrevista` guardan `centro_id` más `atribucion_centro`; `Ficha` guarda `centro_id` y `fecha_referencia`; `PrestacionPersona` guarda `centro_prestador_id`; `InscripcionSesion` conserva asistencia, autor y fecha; UO, cargos y catálogos guardan versiones de modificaciones futuras y vigencia explícita donde aplica. No se reconstruyen centros sin cita acreditativa, asistencia previa, fechas de ficha anteriores ni versiones organizativas históricas ausentes.
- Las pruebas de aceptación acotadas pasan: siete ficheros, 78 tests y 466 aserciones; cinco ficheros adicionales, 26 tests y 56 aserciones; y la comprobación de ficha, asistencia, origen y versiones. Al añadir esas pruebas se corrigió el valor por defecto de atribución desconocida en los modelos de atención y entrevista; los dos ficheros afectados se relanzaron y pasan (10 tests, 20 aserciones). `UnidadOrganizativaTest` conserva un test marcado incompleto por una policy/servicio de adscripción que no forma parte de E1.
- Validaciones: `npm run build`, `php artisan ui:auditar` (sin infracciones), Pint `--test` de los ficheros afectados, PHPStan acotado y `git diff --check`. Para el wrapper de tests se retiró `DB_DATABASE=vida_agents`, heredado del entorno; el proyecto fijó PostgreSQL `vida_testing`. La consulta de `nightly-tests.yml` no fue posible: `gh` no identifica el host GitHub del remoto configurado.
- EA-E1 queda aceptado en el árbol local; EA-E2 no se ha iniciado. PD-2027-01-01-01 mantiene pendientes las actualizaciones de fuentes protegidas y manuales. Sin activación de perfiles ni destinos reales.

## 2027-01-01 — Especificación de exportación para analítica 1.0

- DS-2027-01-01-01: aprobada y publicada la especificación transversal, con catálogo y ocho diccionarios de datos. Exportaciones completas y por periodo, protección de microdatos, servicio común y conectores CSV/BigQuery; explotación analítica exclusivamente externa.
- Armonizados principios, decisiones técnicas, anonimización, API, mapa documental, reglas de captura de módulos y plan de implantación de Madrid. Trasladados F6-6, corrección territorial y exportación de encuestas al bloqueante de analítica 1.0; BACKLOG conserva los siete encargos pendientes.
- Instrucciones para Codex: `docs/instrucciones-cli/2027-01-01-exportacion-analitica.md`, E1–E7, ejecución secuencial con aceptación por etapa.
- Validación documental: contraste con master `4d02be59`, identidad del borrador aprobado, referencias de los nuevos documentos y consistencia del alcance. Sin cambios de código, tests de aplicación, migraciones ni activación de perfiles o destinos reales.

> Entradas de enero 2027. Para meses anteriores, ver `CHANGELOG-122026.md`.
