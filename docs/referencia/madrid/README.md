# Paquete municipal Madrid: UO y centros (datos de referencia)

> **Material de preparación y trazabilidad del paquete municipal (14–15 de diciembre de 2026).** El paquete que se valida y carga está en [vida/database/municipios/madrid](../../../vida/database/municipios/madrid/). La tarea 2.11 de copia de la estructura de la RPT consta realizada el 15 de diciembre (CHANGELOG); no volver a copiar archivos a ciegas siguiendo este informe. Consultar las decisiones y pendientes actuales.

Preparado por ZXBot el 14/12/2026 para la decisión D1 (tareas 2.1 y 2.3 de
`docs/instrucciones-cli/grok/2026-12-separacion-municipio-madrid.md`) y ajustado con las respuestas de Francisco (D1 a D4, 14/12/2026). **Ampliado el 15/12/2026** con la estructura completa del Área (Coordinación, 6 DG, 9 SG, Servicios y Departamentos) deducida de la RPT del Área a 30.09.2026, con las reglas de Francisco (t62u, ver «Cambios del 15/12/2026»).

**Destino:** esta carpeta es la **referencia**. En la fase 2 Claude CLI copió una versión anterior a `vida/database/municipios/madrid/`. **La versión del 15/12/2026 cambia el formato del código de las UO** (de `MAD-UO-<cod>` a la cadena numérica de la RPT, ver «Códigos»), añade los tipos de UO `coordinacion` y `servicio` y mueve la UO de varios centros: hay que volver a copiar `organizacion/uo.yaml`, `organizacion/tipos_uo_nuevos.yaml` y `centros/centros.yaml` (tarea 2.11 de la instrucción). No se carga nada desde aquí.

## Contenido

| Fichero | Qué contiene |
|---|---|
| `organizacion/uo.yaml` | 97 UO (`parcial: true`): Ayuntamiento, Área, Coordinación General, 6 DG, 9 SG, 7 Servicios, 30 Departamentos del Área, 21 distritos y sus 21 Departamentos de Servicios Sociales. Todas con código numérico y `origen`. Ninguna UO lleva ya `pendiente_verificar` |
| `organizacion/tipos_uo_nuevos.yaml` | Tipos de UO que no existen en el repo: `coordinacion` y `servicio` |
| `organizacion/uo_excluidas.yaml` | 14 unidades de la RPT del Área que cumplen el nivel pero no entran (los 5 Servicios de Coordinación Jurídico Administrativa y 9 Departamentos de apoyo a la gestión), con motivo |
| `organizacion/arbol_area.md` | El árbol del Área en texto, para revisarlo sin abrir el YAML |
| `centros/centros.yaml` | 290 centros que encajan en un tipo (`parcial: true`), incluido «CIAM Puente de Vallecas» |
| `centros/tipos_centro_nuevos.yaml` | Tipos de centro que no existen en el repo (hoy: `centro_mayores`) |
| `centros/no_encajan.yaml` | 6 centros sociales comunitarios que no encajan en ningún tipo (no se cargan) |
| `centros/excluidos.yaml` | 145 registros descartados, cada uno con su motivo |
| `fuentes/` | Copias de los CSV oficiales (1,7 MB), los códigos de departamento de las RPT de las Juntas y el **extracto de la RPT del Área** (`rpt-area-2026-09-30-unidades.csv` y `-cabeceras.csv`: solo código, código DEP, nombre y primer puesto de cada unidad; **sin datos personales**) |
| `area_rpt.py` | Deduce el árbol del Área del extracto de la RPT con las reglas de Francisco (lo usa `build.py`) |
| `extraer_rpt.py` | Genera el extracto de la RPT desde el volcado de texto del PDF (que no se guarda) |
| `build.py` | Regenera los YAML desde `fuentes/` |
| `validar.py` | Validador (ver el final) |
| `resumen.json` | Recuentos generados por build.py |

Regenerar y validar (hace falta PyYAML: `python3 -m venv .venv && .venv/bin/pip install pyyaml`):
```
.venv/bin/python build.py && .venv/bin/python validar.py
```
`validar.py` lee en solo lectura el repo (`../../../vida` por defecto, o la ruta que se le pase como argumento) y no escribe nada.

**Si `fuentes/` falta**, se descargan con curl (los CSV, de datos.madrid.es; los PDF de las RPT no hacen falta porque sus códigos ya están en `rpt_distritos_departamentos_ss.json`):
`https://datos.madrid.es/dataset/<id>/resource/<recurso>/download/<id>.csv`; las URL exactas están en la API `https://datos.madrid.es/api/3/action/package_show?id=<id>`, con los ids de la lista de fuentes. El organigrama (795391) es un CSV en UTF-8 con BOM; los demás, en ISO-8859-1.

## Fuentes (consultadas el 14/12/2026)

**Estructura (UO)**
- datos.madrid.es, dataset 795391 «Organigrama del Ayuntamiento de Madrid y sus organismos autónomos», corte a 01/09/2026 (CSV). Aquí están los códigos oficiales (`cod_unidad`) del Ayuntamiento, el Área, las DG, las SG y los distritos.
- Organigrama del Área de Políticas Sociales, Familia e Igualdad (PDF de madrid.es, actualizado a 23/02/2026), usado para contrastar. Tiene las mismas DG y SG. https://www.madrid.es/UnidadAyre/Estructura/AcuerdosyOrganigramas2023/ficheros/Polit_Sociales_Familias_Igualdad_23022026.pdf
- Relación de Puestos de Trabajo (RPT) de las 21 Juntas de Distrito, 1T2026, en https://www.madrid.es/UnidadAyre/Estructura/RPT/FicherosRPT/<Distrito>1T2026.pdf. De aquí salen el código y la dependencia del «Departamento de Servicios Sociales» de cada distrito, y la comprobación de que los puestos de «Coordinador/a de Centro de Mayores» están dentro de ese departamento. Solo se guardaron códigos de unidad.
- Acuerdo de la Junta de Gobierno de 29/06/2023, de organización y competencias del Área (modificado el 20/06/2024).
- **RPT del Área de Gobierno de Políticas Sociales, Familia e Igualdad, 30.09.2026 (3T2026), 88 páginas** (`AGPoliticaSociales_3T2026.pdf` en https://www.madrid.es/UnidadAyre/Estructura/RPT/FicherosRPT/; la URL devuelve 403 a las descargas automáticas, así que se usó el PDF que Francisco Ursua adjuntó el 15/12/2026). **El PDF contiene nombres de personas (ocupantes de los puestos) y por eso NO está en el repositorio**: aquí solo está el extracto de líneas de unidad (código y nombre). De él sale toda la estructura del Área.
- **Francisco Ursua, 14/12/2026:** existencia del Departamento de Atención Primaria, del CIAM Puente de Vallecas y su fecha de apertura.

**Centros** (datos.madrid.es, CC BY 4.0; CSV actualizados el 13/12/2026; cada registro lleva `fuente.dataset`, `fuente.pk` y `fuente.consultado`)
209094 Centros de servicios sociales municipales · 205736 Puntos de atención a mujeres · 205732 Centros de acogida de la Red Municipal de Atención a Personas Sin Hogar · 205244 Centros de atención para menores y familia · 200342 Centros de día · 300048 Residencias de mayores y apartamentos tutelados · 205712 Centros para personas con discapacidad · 200337 Centros municipales de mayores · 212774 Sedes. Centros de atención social (genérico: solo registros elegidos uno a uno).

**CIAM:** nota de prensa del Ayuntamiento «El primer Centro Integral de Atención a la Mujer abrirá en octubre en Puente de Vallecas» (28/05/2026, https://diario.madrid.es/blog/notas-de-prensa/el-primer-centro-integral-de-atencion-a-la-mujer-abrira-en-octubre-en-puente-de-vallecas/) y «25 años avanzando en la igualdad: llegan los CIAM» (11/11/2025). Madridiario, 14/12/2026 (prensa, no oficial).

## Códigos
- **UO: el código es el identificador numérico de 8 dígitos de la RPT/organigrama, como cadena** (`codigo: "10215893"`), y `parent` es el código de la UO padre. **La UO se reconoce por código, no por nombre.** Cada UO lleva `origen`: `rpt-2026-09-30` (Área, Coordinación, DG, SG, Servicios y Departamentos del Área), `organigrama-2026-09-01` (Ayuntamiento y distritos) o `rpt-juntas-2026-03-31` (Departamentos de Servicios Sociales de las Juntas). El `DEP:` de la RPT (`CO_nnnn` o un código antiguo como `6594`) **se ignora**: `CO_nnnn` repite el código de la izquierda y los antiguos se reutilizan y contradicen el orden del documento. No hay códigos provisionales (`MAD-UO-PROV-…` desaparecen).
- **El reconocimiento por nombre es solo transitorio**: sirve para las UO que ya existen en staging (cargadas con la versión anterior del paquete) mediante `alias_repo`; las UO nuevas se reconocen siempre por código. Con alias_repo hoy: DG de Servicios Sociales, DG de Mayores, DG de Igualdad, los distritos Arganzuela y Retiro y el Departamento 10002059 («Departamento de Atención Primaria» en el repo).
- Centros: `MAD-C-<PK de datos.madrid.es>`; el CIAM, `MAD-C-CIAM-PUENTE-VALLECAS` (no está en datos abiertos).
- `origen_direccion` va siempre a `null`: en el repo es un enum (callejero, profesional, padron) y las direcciones de datos.madrid.es no son ninguno de los tres; con `profesional` el `DireccionObserver` las re-geocodificaría. Las coordenadas son las columnas LATITUD y LONGITUD del dataset.
- `distrito_codigo` con 2 dígitos (01–21, como en DistritosSeeder). `barrio_codigo` con 3 dígitos (distrito + barrio, como `COD_BAR` de `barrios.csv`). Se comprueban contra el repo.

## Cambios tras las respuestas de Francisco (14/12/2026)

1. **CIAM Puente de Vallecas.** Añadido como centro de tipo `ciam`, nombre exacto «CIAM Puente de Vallecas», distrito 13. Fuente: «Francisco Ursua, 14/12/2026». **Sin dirección** y con `pendiente_verificar: true`: la nota de prensa oficial del Ayuntamiento (28/05/2026) no la publica y no he encontrado ficha del centro en madrid.es ni en datos.madrid.es. Dos datos que Francisco debe saber:
   - La nota de prensa (28/05/2026) anunciaba la apertura para octubre, y Madridiario (14/12/2026) recoge al delegado del Área diciendo en comisión que empezó su actividad el **1 de noviembre**. Francisco dice que empieza oficialmente el 15/12/2026. Se recoge en la nota del centro, sin decidir.
   - Según Madridiario, está en un centro cultural abierto al público (sin nombre). Es prensa, no dato oficial.
   - Los demás CIAM no se incluyen: abren previsiblemente en abril. La prensa oficial habla de 19 contratos de CIAM y de abrirlos «de forma progresiva en los 21 distritos».
   - **UO (resuelto el 15/12/2026):** la UO provisional `MAD-UO-PROV-CIAM` **se ha eliminado**. Francisco decidió que los CIAM dependan de la DG de Igualdad y contra la VG (10215895): el centro cuelga directamente de la DG. Ver «Cambios del 15/12/2026».
2. **Espacios de Igualdad (18): fuera**, en `excluidos.yaml` con el motivo «los sustituirán los CIAM». El Ayuntamiento presenta los CIAM como «la evolución de los antiguos Espacios de Igualdad y los centros ambulatorios de atención a víctimas de violencia de género». **3 Puntos Municipales del Observatorio Regional de VG: fuera también** (confirmación de Francisco, 14/12/2026): «Sí, los 3 puntos del observatorio son a extinguir como los espacios de igualdad. No merece la pena modelarlos porque si VIDA se pone en producción será como herramienta para los CIAM». Están en `excluidos.yaml`; `centro_vg` pasa de 8 a 5.
3. **Centros Municipales de Mayores (94):** tipo nuevo `centro_mayores` (ver más abajo), con `tipo_nuevo: true`.
4. **Centros sociales comunitarios:** siguen en `no_encajan.yaml`, con una nota cada uno (ver más abajo).
5. **«CSS Arganzuela»:** era de prueba; se ignora y se quita la anotación.
6. **Departamento de Atención Primaria:** se añadió como UO provisional (`MAD-UO-PROV-ATENCION-PRIMARIA`) porque la RPT del Área no se pudo leer entera. **Resuelto el 15/12/2026**: con la RPT, es el Departamento 10002059 «Departamento de Coordinación y Programación de la Atención Social Primaria» (p.77), que lo sustituye; la UO provisional se ha eliminado.

## Cambios del 15/12/2026: estructura completa del Área desde la RPT

Francisco adjuntó la RPT del Área (30.09.2026) y dio las reglas (t62u). Se aplicaron así:

**Niveles y reglas de deducción** (implementadas en `area_rpt.py`, que lee el extracto de la RPT; el árbol resultante está en `organizacion/arbol_area.md`):
- Fuera la Delegación y la Secretaría General Técnica (p.1-11). Primer nivel: la Coordinación General (10215893). Cadena: Área (10000040) → Coordinación → DG → SG → Servicio → Departamento.
- **Identificador = el código de 8 dígitos del principio de la línea.** El `DEP:` se ignora.
- **Cada página nueva de DG (cabecera de página) empieza una DG nueva.** Tres DG (Igualdad, Servicios Sociales y Familia) no tienen línea de unidad propia: solo salen en la cabecera. La Oficina Auxiliar de la DG de Educación (10006094, al final de la DG, p.36) y las demás Oficinas Auxiliares se ignoran.
- Solo cuentan SG, Servicios y Departamentos, por el nombre de la unidad. Secciones, Unidades, Negociados, Escuelas, Divisiones, etc. quedan fuera, **también las que tienen como primer puesto Adjunto a Departamento o Jefe de División** (35 unidades; no son Departamentos).
- Jerarquía por el orden del documento: tras una SG, sus unidades hasta otra SG o una DG nueva; un Servicio contiene lo que le sigue hasta otro Servicio o una SG/DG; un Departamento que aparece antes de cualquier Servicio cuelga de la SG.
- **Departamentos sin jefatura (primer puesto Adjunto, Técnico/a Superior o Consultor/a): entran.** Es por los trabajadores sociales (grupo A2 en jefaturas de nivel 28, que exigen A1): el titular y el nivel no importan. Llevan una nota con el primer puesto: 10002381, 10222614, 10005945, 10004089, 10216876, 10225832 (excluido), 10228046.

**Servicios de Coordinación Jurídico Administrativa (con y sin guion): no entran.** Son apoyo a la gestión de la SG; no depende de ellos ningún centro ni servicio. Son 5: 10223675 (SG Educación y Juventud, p.16), 10222629 (SG Inclusión Social, p.51), 10008901 (SG Mayores, p.68), 10222613 (SG Servicios Sociales y Emergencia Social, p.77) y 10223125 (SG Familia e Infancia, p.82). Sus Departamentos, que el orden del documento pone dentro de ellos:
- **Quitados** (claramente de apoyo; ver `uo_excluidas.yaml`): 10223676 Departamento Jurídico y de Asuntos Generales (p.16), 10227490 Departamento de Contratación (p.17), 10229018 Departamento de Coordinación Jurídico Administrativa (p.51), 10225832 Departamento de Coordinación Jurídico Administrativa (p.77, confirmado por Francisco el 15/12/2026) y 10219001 Departamento Jurídico y de Asuntos Generales (p.82).
- **Recolgados de la SG** (no son claramente de apoyo): 10001061 Centros Docentes (SG Educación y Juventud), 10005945 Convivencia e Integración (SG Inclusión Social), 10225902 Gestión Económica y 10228261 Apoyo Técnico (SG Mayores), y 10228046 Planificación y Estrategia de Familia e Infancia, 10002061 Prevención del Riesgo Social en la Infancia y Adolescencia, 10005940 Protección a la Infancia y Adolescencia y 10005942 Familia (SG Familia e Infancia). **Confirmación de Francisco (15/12/2026):** se quedan 10001061, 10005945, 10228046, 10002061, 10005940 y 10005942; salen 10225902 y 10228261 (ver «Confirmación del 15/12/2026», abajo).
- **SG de Servicios Sociales y Emergencia Social (10207500):** está «muy desordenada»; todos sus Departamentos cuelgan de la SG: 10216876, 10216879, **10002059** (el de Atención Primaria) y 10005934 (SAMUR Social y Emergencia Social). 10002059 y 10005934 estaban dentro del Servicio 10222613; se recuelgan sin marcar (lo decidió Francisco).
- Dos Departamentos «de apoyo» por el nombre quedaban **fuera de la regla** porque no caen dentro de un Servicio Jurídico: 10227501 Departamento de Apoyo Administrativo (SG Mayores) y 10207409 Departamento de Apoyo Técnico y Administrativo (SG Igualdad y Diversidad). Francisco confirmó el 15/12/2026 que salen (ver abajo).

**Atención Primaria.** El Departamento que coordina los CSS es el **10002059** «Departamento de Coordinación y Programación de la Atención Social Primaria» (p.77). Sustituye a `MAD-UO-PROV-ATENCION-PRIMARIA` (borrada), con `alias_repo: Departamento de Atención Primaria` para reconocerlo en staging. Los CSS siguen colgando del Departamento de Servicios Sociales de su distrito (RPT de la Junta), como antes.

**CIAM.** Se elimina la UO provisional `MAD-UO-PROV-CIAM`. El «CIAM Puente de Vallecas» cuelga de la **DG de Igualdad y contra la VG (10215895)**. Es una solución provisional: los CIAM cubren competencias de las dos SG (Igualdad y Diversidad, y Prevención y Atención frente a la VG) al ser un centro integrado, y hoy las dos subdirectoras llevan el proyecto. **Es previsible que la RPT cambie y que esto cambie con ella.**

**Tipos de UO.** El repo tiene 7 tipos (ayuntamiento, area_gobierno, distrito, dg, sg, departamento, centro) y no hay ninguno para la Coordinación General ni para los Servicios. **Tipos nuevos propuestos** (`organizacion/tipos_uo_nuevos.yaml`, las UO llevan `tipo_nuevo: true`): `coordinacion` («Coordinación General») y `servicio` («Servicio»). La Coordinación no encaja en `dg`: es otro rango, por encima de las DG. Tarea 2.11 de la instrucción.

**Distritos.** Los 21 distritos y sus 21 Departamentos de Servicios Sociales siguen como estaban, con su código de 8 dígitos (el de la RPT de la Junta en el caso de los Departamentos) y `origen`. La Coordinación del Distrito sigue sin modelarse.

**Centros: nueva UO por competencia** (los CSS y los CMM siguen en el Departamento de Servicios Sociales de su distrito; no cambian). Los demás centros colgaban de una SG; ahora cuelgan del Departamento si la competencia está clara y, si no, siguen en la SG. Cada centro lleva el criterio en su `nota` («UO por competencia: …»):

| Centros | UO anterior | UO nueva | Criterio |
|---|---|---|---|
| 12 albergues de la Red de Personas Sin Hogar (incluidos los 3 dispositivos de Campaña contra el Frío y 3 de los 4 «dudosos») | SG Inclusión Social | 10222614 Dpto. de Prevención del Sinhogarismo y Atención a Personas sin Hogar | La RPT lo confirma: su Sección de Atención a Personas sin Hogar y la Unidad Técnica del Centro de Acogida San Isidro vienen a continuación (p.39-40) |
| 2 albergues de inmigrantes (CATI San Blas 179409 y San Roque 5309191) | SG Inclusión Social | **sin cambio** (SG 10004711) | Podría ser también el Dpto. de Convivencia e Integración; no está claro |
| 2 oficinas de inmigración (180107, 185496) | SG Inclusión Social | 10005945 Dpto. de Convivencia e Integración | Su Sección de Atención a la Inmigración e Interculturalidad viene a continuación (p.52). Departamento confirmado por Francisco el 15/12/2026 |
| 65 centros de día de mayores | SG Mayores | 10005937 Dpto. de Centros de Día y Residenciales | La RPT lo confirma: Secciones de Centros de Día Zona 1 y Zona 2 y Recursos Residenciales, Atención Geriátrica (p.63-64) |
| 3 residencias municipales | SG Mayores | 10005937 | Sección de Centro de Día Zona 2 y Recursos Residenciales (p.63) |
| 2 apartamentos municipales de mayores | SG Mayores | 10005937 | Recurso residencial; competencia por el nombre, la RPT no los lista |
| 13 CAI | SG Familia e Infancia | 10005940 Dpto. de Protección a la Infancia y Adolescencia | La RPT lo confirma: Sección de Coordinación de Centros de Atención a la Infancia y Unidades de los CAI I-III (p.84-87). Departamento confirmado por Francisco el 15/12/2026 |
| 8 CAF y el PEF | SG Familia e Infancia | 10005942 Dpto. de Familia | Competencia por el nombre; la RPT no los lista (solo la Sección de Coordinación de Programas de Familia, p.88). Departamento confirmado por Francisco el 15/12/2026 |
| 8 ASPA | SG Familia e Infancia | **sin cambio** | El candidato es 10002061 Prevención del Riesgo Social en la Infancia y Adolescencia, pero la RPT no lo documenta |
| 31 centros de día infantiles y 2 «Quedamos al salir de clase» | SG Familia e Infancia | **sin cambio** | Ningún Departamento los recoge claramente y puede gestionarlos la Junta de Distrito |
| SAVG 24 h (185182) | SG Prevención y Atención VG | 10216641 Dpto. de Atención a la Violencia de Pareja/Expareja | Atiende violencia de género en la pareja; competencia por el nombre |
| 4 centros de violencia sexual y trata (5433767, 11952990, 11089192, 11571909) | SG Prevención y Atención VG | 10227152 Dpto. de Otras Violencias | Competencia por exclusión (no es violencia de pareja); la RPT no los lista |
| Servicio municipal de atención a víctimas de LGTBIfobia | SG Igualdad y Diversidad | 10207410 Dpto. de Igualdad y Diversidad | Competencia por el nombre |
| OIFAMDIS y OVIDI | SG Innovación Social y Atención a la Discapacidad | 10224919 Dpto. de Apoyo a la Discapacidad | Único Departamento de discapacidad de la SG |
| CIAM Puente de Vallecas | UO provisional del CIAM | 10215895 DG de Igualdad y contra la VG | Decisión de Francisco |

Resultado: **114 centros pasan a un Departamento del Área** y **1 (el CIAM) a la DG de Igualdad**; **41 siguen en una SG** (2 albergues de inmigrantes, 8 ASPA y 31 centros de día infantiles, por los motivos de la tabla); **134 siguen en el Departamento de Servicios Sociales de su distrito** (40 CSS y 94 CMM). Total: 290.

**Qué se ha guardado de la RPT.** Solo el extracto de líneas de unidad y las cadenas de cabecera (`fuentes/rpt-area-2026-09-30-*.csv`): código, DEP, nombre, página y el primer puesto de cada unidad (un título, p. ej. «JEFE/A DE SERVICIO»). Ni ocupantes, ni vinculación, ni género, ni retribuciones. `validar.py` comprueba que las columnas del CSV son solo esas.

## Confirmación del 15/12/2026 (pt63u)

Francisco confirmó los Departamentos que habían quedado marcados:

- **Se quedan, sin `pendiente_verificar`:** Educación 10001061; Inclusión 10005945; Familia 10228046, 10002061, 10005940 y 10005942.
- **Salen, a `uo_excluidas.yaml` como Departamentos de apoyo a la gestión** (confirmado por Francisco el 15/12/2026): 10225902 Gestión Económica, 10228261 Apoyo Técnico y 10227501 Apoyo Administrativo (SG Mayores), 10207409 Apoyo Técnico y Administrativo (SG Igualdad y Diversidad) y 10225832 Coordinación Jurídico Administrativa (ya estaba fuera; se quita su marca «a confirmar»).
- **Ningún centro colgaba de las UO que salen**, así que ningún centro cambia de sitio.
- **Centros de las 2 oficinas de inmigración, los 13 CAI y los 8 CAF (y el PEF):** las oficinas de inmigración siguen pendientes porque su correo es de una entidad gestora; el CAI 10 Villaverde, porque la fuente no publica distrito; el PEF, porque es un único registro para todos los Puntos de Encuentro Familiar. Los 8 CAF y los otros 12 CAI no estaban marcados. Ninguna de esas marcas se debía al Departamento, así que se dejan todas.
- Los centros de día infantiles, los ASPA y los 2 albergues de inmigrantes siguen como estaban.
- El dataset pasa de 101 a **97 UO** (30 Departamentos del Área en vez de 34) y `uo_excluidas.yaml` de 10 a 14.

## Tipo nuevo: `centro_mayores` (Centro Municipal de Mayores)

- **Código:** los 13 actuales son snake_case, un sustantivo y un calificador (`centro_dia`, `residencia_mayores`, `punto_encuentro`, `centro_dia_inf`). `centro_mayores` sigue esa regla y es el nombre que dio Francisco como ejemplo. **Siglas `CMM`** (así los llama Francisco), orden 14 en el catálogo `centro.tipo`. Las propone ZXBot: confirmar.
- **UO funcional propuesta:** la DG de Mayores y Prevención de la Soledad No Deseada (propuesta, a confirmar). La UO de cada centro es otra, según la decisión siguiente.
- **De qué UO cuelga cada CMM: el «Departamento de Servicios Sociales» de su distrito.** Se comprobó en las RPT 1T2026 de los 21 distritos: todos los puestos «Coordinador/a de Centro de Mayores» están dentro de ese departamento (y no en otras unidades del distrito, como Salud o Servicios a la Ciudadanía). Es una dependencia verificada, no una suposición, por eso no están marcados `pendiente_verificar`.
- Los 94 son todos los del dataset 200337. Dos no se llaman «Centro Municipal de Mayores…»: «Centro Intergeneracional Ouka Leele. Centro de Mayores - planta 1» y «Espacio para mayores Las Tablas». La ficha oficial dice que son centros municipales de mayores; se incluyen.
- Los centros de este tipo llevan `tipo_nuevo: true`, y `validar.py` solo admite un tipo fuera de los 13 si está declarado en `centros/tipos_centro_nuevos.yaml`.

## Centros sociales comunitarios: qué son (6, no 5)

Son equipamientos municipales abiertos a vecinas, vecinos, asociaciones y entidades, para el trabajo social comunitario: ceden salas a entidades, dan asesoramiento a asociaciones y acogen programas municipales y de entidades. No son centros de atención individual como un CSS. Los gestiona la **Junta de Distrito** donde están, normalmente por el **Departamento de Servicios Sociales** del distrito. Hay uno o más por distrito, con distintos nombres:

| Centro | Distrito | Quién lo gestiona según la fuente oficial |
|---|---|---|
| Centro Comunitario Casino de la Reina | Centro | Departamento de Servicios Sociales de la Junta, Proyecto de Intervención Social Comunitaria |
| Centro Social Comunitario Annette Cabelli | Centro | ídem |
| Centro Social Comunitario Casa del Cura | Centro | ídem (un blog vecinal, no oficial, dice que lo lleva el equipo del Casino de la Reina) |
| Centro Socio Comunitario Colonias Históricas | Chamartín | Junta de Distrito; las jornadas las organiza su departamento de servicios sociales (2018) |
| Centro Comunitario Guatemala | Fuencarral-El Pardo | Titularidad del Ayuntamiento y figura en el portal de Servicios Sociales; la ficha **no dice qué unidad lo gestiona** |
| Centro Social Comunitario Josefa Amar | Tetuán | Las entidades usan sus salas con autorización de la Junta de Distrito de Tetuán; el correo es de participación ciudadana; aloja un centro de día infantil. **No consta dependencia de Servicios Sociales** |

**La cifra:** mi recuento es **6**. Los tres de Centro y Colonias Históricas dependen claramente de Servicios Sociales; Guatemala figura en su portal. Por eso lo más probable es que Francisco se refiera a **5** y que el sexto sea **Josefa Amar**, cuyo vínculo con Servicios Sociales no consta. Es una hipótesis mía: no tengo forma de saber qué cinco tenía en la cabeza. Otro registro de la fuente, «Centro ocupacional Fundación Aprocor Frómista», lleva el mismo tipo de dataset (`CentrosSocialesComunitarios`), pero es un centro ocupacional de discapacidad de una fundación privada: no lo cuento ni lo incluyo.

No encajan en los 13 tipos porque no son centros de atención sino espacios comunitarios. Tipo sugerido: `servicio_especifico`, o un tipo nuevo si Francisco quiere dar de alta la red.

## Recuentos

**UO por nivel:** ayuntamiento 1 · area_gobierno 1 · coordinacion 1 (**tipo nuevo**) · dg 6 · sg 9 · servicio 7 (**tipo nuevo**) · departamento 51 (30 del Área + 21 de distrito) · distrito 21 → **97**. Por DG (SG / Servicios / Departamentos): Educación 1/3/9 · Inclusión y Cooperación 2/1/2 · Igualdad y contra la VG 2/2/4 · Mayores 1/0/4 · Servicios Sociales y Discapacidad 2/1/7 · Familia e Infancia 1/0/4. **Fuera** (`uo_excluidas.yaml`): 5 Servicios y 9 Departamentos de apoyo. Los 61 previos se mantienen salvo las dos UO provisionales (eliminadas).

**Centros por tipo (290):**

| Tipo VIDA | Centros |
|---|---|
| css_general | 40 |
| centro_vg | 5 |
| albergue | 14 |
| recurso_educativo | 8 |
| css_especializado | 21 |
| centro_dia_inf | 31 |
| punto_encuentro | 1 |
| centro_dia | 65 |
| piso_insercion | 2 |
| residencia_mayores | 3 |
| servicio_especifico | 5 |
| centro_mayores (**nuevo**) | 94 |
| ciam | 1 |

`residencia_disc` queda a 0: no hay residencias municipales de discapacidad en las fuentes. `ciam` tiene 1, el de Francisco.

**Centros por distrito y tipo:**

| Distrito | Total | css_general | centro_vg | albergue | recurso_educativo | css_especializado | centro_dia_inf | punto_encuentro | centro_dia | piso_insercion | residencia_mayores | servicio_especifico | centro_mayores | ciam |
|---|---|---|---|---|---|---|---|---|---|---|---|---|---|---|
| 10 Latina | 21 | 3 | 0 | 3 | 1 | 2 | 3 | 0 | 4 | 0 | 0 | 0 | 5 | 0 |
| 11 Carabanchel | 20 | 3 | 1 | 0 | 0 | 2 | 2 | 0 | 6 | 0 | 0 | 1 | 5 | 0 |
| 12 Usera | 16 | 2 | 0 | 0 | 0 | 2 | 2 | 0 | 3 | 0 | 0 | 0 | 7 | 0 |
| 13 Puente de Vallecas | 20 | 4 | 0 | 0 | 1 | 2 | 2 | 0 | 3 | 0 | 0 | 0 | 7 | 1 |
| 14 Moratalaz | 10 | 1 | 0 | 0 | 0 | 1 | 2 | 0 | 3 | 0 | 0 | 0 | 3 | 0 |
| 15 Ciudad Lineal | 16 | 2 | 1 | 0 | 0 | 0 | 1 | 0 | 3 | 0 | 1 | 0 | 8 | 0 |
| 16 Hortaleza | 14 | 2 | 0 | 0 | 0 | 2 | 1 | 0 | 2 | 0 | 0 | 0 | 7 | 0 |
| 17 Villaverde | 17 | 2 | 0 | 0 | 1 | 0 | 3 | 0 | 3 | 0 | 0 | 0 | 8 | 0 |
| 18 Villa de Vallecas | 10 | 2 | 0 | 2 | 0 | 1 | 1 | 0 | 2 | 0 | 0 | 0 | 2 | 0 |
| 19 Vicálvaro | 9 | 2 | 0 | 1 | 1 | 1 | 1 | 0 | 1 | 0 | 0 | 0 | 2 | 0 |
| 20 San Blas-Canillejas | 20 | 2 | 0 | 1 | 1 | 1 | 2 | 0 | 8 | 0 | 0 | 0 | 5 | 0 |
| 21 Barajas | 6 | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 0 | 0 | 3 | 0 |
| 01 Centro | 19 | 2 | 0 | 2 | 0 | 2 | 3 | 0 | 3 | 1 | 0 | 2 | 4 | 0 |
| 02 Arganzuela | 8 | 1 | 0 | 0 | 0 | 0 | 1 | 1 | 2 | 0 | 0 | 0 | 3 | 0 |
| 03 Retiro | 8 | 1 | 0 | 0 | 0 | 0 | 1 | 0 | 2 | 1 | 0 | 0 | 3 | 0 |
| 04 Salamanca | 6 | 1 | 0 | 0 | 0 | 0 | 0 | 0 | 2 | 0 | 1 | 0 | 2 | 0 |
| 05 Chamartín | 6 | 1 | 0 | 0 | 0 | 0 | 1 | 0 | 1 | 0 | 0 | 0 | 3 | 0 |
| 06 Tetuán | 16 | 2 | 0 | 0 | 1 | 2 | 3 | 0 | 4 | 0 | 0 | 1 | 3 | 0 |
| 07 Chamberí | 9 | 1 | 1 | 1 | 0 | 1 | 1 | 0 | 1 | 0 | 1 | 0 | 2 | 0 |
| 08 Fuencarral-El Pardo | 19 | 2 | 0 | 1 | 1 | 1 | 1 | 0 | 5 | 0 | 0 | 0 | 8 | 0 |
| 09 Moncloa-Aravaca | 13 | 3 | 0 | 3 | 0 | 0 | 0 | 0 | 3 | 0 | 0 | 0 | 4 | 0 |
| — (sin distrito en la fuente) | 7 | 0 | 2 | 0 | 1 | 1 | 0 | 0 | 2 | 0 | 0 | 1 | 0 | 0 |

**No encajan (6):** los centros sociales comunitarios de arriba.

**Excluidos (145):** 76 centros de discapacidad no municipales · 24 centros de día privados · 23 residencias no municipales o con titularidad no acreditada (María Orué, por ejemplo) · **18 Espacios de Igualdad** y **3 Puntos Municipales del Observatorio Regional de VG** (por decisión de Francisco) · 1 comedor social.

## Criterios de mapeo

**UO**
- Ayuntamiento → Área → Coordinación General (tipo nuevo `coordinacion`) → 6 DG → 9 SG → 7 Servicios (tipo nuevo `servicio`) → 30 Departamentos, deducidos de la RPT del Área del 30.09.2026 con las reglas de Francisco (ver «Cambios del 15/12/2026»). Se omiten la Delegación, la SGT y los Servicios de Coordinación Jurídico Administrativa.
- Ayuntamiento → 21 Distritos → 21 «Departamento de Servicios Sociales» (tipo `departamento`). En la RPT cuelga de la «Coordinación del Distrito», que no se modela. El nombre oficial es solo «Departamento de Servicios Sociales»; se usa «… del Distrito de X» para que sea único, y el oficial va en `nombre_oficial`.
- Nombres oficiales distintos a los del repo, con `alias_repo`: DG de Servicios Sociales (oficial: «… y Atención a la Discapacidad»), DG de Mayores («… y Prevención de la Soledad No Deseada»), DG de Igualdad («… y Contra la Violencia de Género») y los distritos Arganzuela y Retiro («Distrito de X», con nombre_corto = X).
- No se crean UO de tipo `centro`: cada centro apunta a su UO responsable.
- En el repo, el «Departamento de Atención Primaria» es la UO funcional del tipo `css_general`: es el Departamento 10002059 de la RPT (`alias_repo`). Los CSS del paquete cuelgan, sin embargo, del Departamento de Servicios Sociales de su distrito, que es su dependencia según la RPT.

**Centros → tipo VIDA y UO**

| Fuente / tipo de recurso | Tipo VIDA | UO |
|---|---|---|
| Centros de Servicios Sociales (atención primaria) | css_general | Departamento de SS.SS. de su distrito |
| CAI | css_especializado | Dpto. de Protección a la Infancia y Adolescencia (10005940) |
| CAF | css_especializado | Dpto. de Familia (10005942) |
| Puntos de Encuentro Familiar | punto_encuentro | Dpto. de Familia (10005942) |
| Centros de Día Infantiles y «Quedamos al salir de clase» | centro_dia_inf | SG Familia e Infancia (10007602; pendiente) |
| Centros ASPA | recurso_educativo | SG Familia e Infancia (10007602) |
| Centros de día municipales para mayores | centro_dia | Dpto. de Centros de Día y Residenciales (10005937) |
| Residencias municipales (Santa Engracia, Jazmín, Margarita Retuerto) | residencia_mayores | Dpto. de Centros de Día y Residenciales (10005937) |
| Apartamentos municipales para mayores (Retiro, San Francisco) | piso_insercion (asimilado a vivienda tutelada) | Dpto. de Centros de Día y Residenciales (10005937) |
| Centros Municipales de Mayores | **centro_mayores (nuevo)** | Departamento de SS.SS. de su distrito |
| SAVG 24 h | centro_vg | Dpto. de Atención a la Violencia de Pareja/Expareja (10216641) |
| Violencia sexual y trata | centro_vg | Dpto. de Otras Violencias (10227152) |
| Servicio municipal de atención a víctimas de LGTBIfobia | servicio_especifico | Dpto. de Igualdad y Diversidad (10207410) |
| Red municipal de personas sin hogar | albergue | Dpto. de Prevención del Sinhogarismo y Atención a Personas sin Hogar (10222614); los 2 de inmigrantes, SG Inclusión Social (10004711) |
| OIFAMDIS y OVIDI | servicio_especifico | Dpto. de Apoyo a la Discapacidad (10224919) |
| Oficinas municipales de información a inmigrantes | servicio_especifico | Dpto. de Convivencia e Integración (10005945; pendiente) |
| CIAM Puente de Vallecas | ciam | DG de Igualdad y contra la VG (10215895) |

- `tipo_gestion` queda **vacío (null)** en todos: las fuentes no dicen si la gestión es directa o contratada. Sí consta `titularidad: municipal`.
- `telefono` lleva el primer número (máx. 30 caracteres); si la fuente traía texto adicional, el original va en `telefono_texto_fuente`.

## Huecos y dudas (46 centros con `pendiente_verificar: true`; ninguna UO)
1. **31 Centros de Día Infantiles:** no consta si dependen de la DG de Familia e Infancia o de la Junta de Distrito. Se asignaron a la SG de Familia e Infancia.
2. **7 centros sin distrito ni barrio en la fuente:** Pilar Estébanez y Mariana Pineda (probablemente ubicación reservada), ASPA 5 Cañada Real, CAI 10 Villaverde, los centros de día Carmen Laforet y Santa Engracia, y OVIDI.
3. **4 centros de acogida** que solo aparecen en el dataset genérico, sin constancia de que sean de la red municipal: El Vivero, Mejía Lequerica, San Roque y Ciudad Lineal.
4. **Mariana Pineda:** gestionado por Trabe; no consta expresamente que sea municipal.
5. **Oficinas municipales de inmigración (2):** el correo es de una entidad gestora; la UO se asignó por materia.
6. **PEF:** un solo registro para todos los Puntos de Encuentro Familiar; puede haber más sedes.
7. **CIAM Puente de Vallecas:** sin dirección, sin coordenadas, sin `tipo_gestion`. Cuelga de la DG de Igualdad (provisional hasta que cambie la RPT).
8. **Departamentos marcados a confirmar:** resuelto. Francisco confirmó el 15/12/2026 cuáles se quedan y cuáles salen (ver «Confirmación del 15/12/2026»).
9. **SAMUR Social:** como UO ya está (Departamento 10005934, p.78, de la SG de Servicios Sociales y Emergencia Social). Como centro, solo aparece como referencia («Central del SAMUR Social Darío Pérez Madera») sin registro propio con dirección; sigue sin estar.
10. **Nombres de la RPT con abreviaturas:** 10222837 «Departamento de Progr. Socioeducativos Conciliación de Vida Familiar y Laboral» (p.14). Se conserva tal cual.
11. **Los códigos `DEP:` antiguos contradicen el orden** en algunos Departamentos (p. ej. 10002409 `659402` tiene el prefijo de 10002381 `6594`, que viene después). Por eso se usa el orden del documento y el DEP se ignora.
12. **Tres DG sin línea de unidad propia** (Igualdad, Servicios Sociales y Familia): salen de la cabecera de página.
13. **Cabeceras de unidad cortadas entre páginas:** 10227489 «Servicio de Juventud y Voluntariado» es la última línea de la p.22 y sus puestos empiezan en la p.23; también 10002410, 10002414, 10229055 y 10229077. El código no se rompe.
10. **Departamentos internos del Área** por debajo de las SG: no están, porque la RPT del Área no se pudo leer entera.

## Cosas raras
- Hay dos «Centro ASPA 5» (Cañada Real y Vicálvaro/Villa de Vallecas/Moratalaz) y dos «CAI 4» (Puente de Vallecas y Villa de Vallecas). Se mantienen los dos de cada uno, con PK y nombre distintos.
- En el repo, la DG de Igualdad se llama «Dirección General de Igualdad» en UoSeeder y «… y Contra la Violencia de Género» en MigracionTipoCentro.
- El CSS Valdebernardo aparece también en el dataset de personas sin hogar; se deduplicó por PK.
- Fuencarral-El Pardo y Moncloa-Aravaca tienen pocos CSS (2 y 3), como en el dataset oficial.
- El CSV del organigrama repite filas por cada puesto directivo de una unidad; se deduplicó por `cod_unidad`.

## Validador (`validar.py`)
Comprueba:
- que no haya códigos ni nombres duplicados en UO y centros, y que ningún código se repita entre los cuatro ficheros de centros; **que el código de toda UO sea una cadena de 8 dígitos, que lleve `origen` conocido y que las UO de la RPT estén en el extracto con el mismo nombre**;
- que cada UO padre exista, que no haya ciclos y que **el tipo del padre sea el que corresponde** (Área → Coordinación → DG → SG → Servicio → Departamento; el Departamento cuelga de SG, Servicio o distrito);
- que las UO excluidas (`uo_excluidas.yaml`) tengan motivo, estén en la RPT y no estén también en `uo.yaml`;
- que los CSV del extracto de la RPT tengan solo las columnas permitidas (nada de datos personales);
- que los tipos de UO existan en TiposUnidadOrganizativaSeeder **o en `organizacion/tipos_uo_nuevos.yaml` (la UO lleva entonces `tipo_nuevo: true`)** y los tipos de centro, en el catálogo `centro.tipo` de CatalogosSistemaSeeder **o en `centros/tipos_centro_nuevos.yaml`** (en ese caso el centro debe llevar `tipo_nuevo: true`; si el tipo ya está en el `tipos_centro.yaml` del paquete del repo, como `centro_mayores` desde la tarea 2.10, avisa pero no falla);
- que la UO de cada centro exista;
- que los distritos estén en `territorio/distritos.csv` y los barrios en `territorio/barrios.csv` del paquete del repo (o, si no existe el paquete, en DistritosSeeder y `barrios.csv` antiguos), y que cada barrio pertenezca a su distrito;
- longitudes de nombre, nombre_corto y teléfono, y `tipo_gestion` válido;
- que cada registro lleve fuente con fecha y URL (sin URL solo si la fuente es «Francisco Ursua, …»), que las UO de código provisional estén marcadas y que un centro sin dirección o sin distrito esté marcado `pendiente_verificar`.

Avisa de coordenadas ausentes o fuera de Madrid. Último resultado (15/12/2026): **0 errores, 5 avisos** (4 centros sin coordenadas: Pilar Estébanez, ASPA 5 Cañada Real, Mariana Pineda y el CIAM; y el aviso de que `centro_mayores` ya está en el paquete del repo). Casos negativos probados: Servicio colgado de una DG, padre inexistente, código duplicado, Coordinación con tipo `dg`, código no numérico y una columna personal añadida al CSV de la RPT; en todos da error. Antes, sin declarar `centro_mayores`, daba un error por cada uno de los 94 centros.
Desde la fase 2 lee los tipos de centro, distritos y barrios del paquete de Madrid del repo (`database/municipios/madrid/`) y, solo si no existe, de los seeders antiguos. Los tipos de UO siguen en `TiposUnidadOrganizativaSeeder`.
