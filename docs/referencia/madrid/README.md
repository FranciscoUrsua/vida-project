# Paquete municipal Madrid: UO y centros (datos de referencia)

Preparado por ZXBot el 14/12/2026 para la decisión D1 (tareas 2.1 y 2.3 de
`docs/instrucciones-cli/grok/2026-12-separacion-municipio-madrid.md`) y ajustado con las respuestas de Francisco (D1 a D4, 14/12/2026).

**Destino:** esta carpeta es la **referencia**. En la fase 2, Claude CLI copiará `organizacion/uo.yaml`, `centros/centros.yaml` y `centros/tipos_centro_nuevos.yaml` (este último se funde con `tipos_centro.yaml`) a `vida/database/municipios/madrid/`, y declarará los ficheros de UO y de centros con `parcial: true` en `municipio.yaml`. No se carga nada desde aquí.

## Contenido

| Fichero | Qué contiene |
|---|---|
| `organizacion/uo.yaml` | 61 UO (`parcial: true`). Dos llevan código provisional y `pendiente_verificar` |
| `centros/centros.yaml` | 290 centros que encajan en un tipo (`parcial: true`), incluido «CIAM Puente de Vallecas» |
| `centros/tipos_centro_nuevos.yaml` | Tipos de centro que no existen en el repo (hoy: `centro_mayores`) |
| `centros/no_encajan.yaml` | 6 centros sociales comunitarios que no encajan en ningún tipo (no se cargan) |
| `centros/excluidos.yaml` | 145 registros descartados, cada uno con su motivo |
| `fuentes/` | Copias de los CSV oficiales (1,7 MB) y los códigos de departamento sacados de las RPT |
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
- **Francisco Ursua, 14/12/2026:** existencia del Departamento de Atención Primaria, del CIAM Puente de Vallecas y su fecha de apertura.

**Centros** (datos.madrid.es, CC BY 4.0; CSV actualizados el 13/12/2026; cada registro lleva `fuente.dataset`, `fuente.pk` y `fuente.consultado`)
209094 Centros de servicios sociales municipales · 205736 Puntos de atención a mujeres · 205732 Centros de acogida de la Red Municipal de Atención a Personas Sin Hogar · 205244 Centros de atención para menores y familia · 200342 Centros de día · 300048 Residencias de mayores y apartamentos tutelados · 205712 Centros para personas con discapacidad · 200337 Centros municipales de mayores · 212774 Sedes. Centros de atención social (genérico: solo registros elegidos uno a uno).

**CIAM:** nota de prensa del Ayuntamiento «El primer Centro Integral de Atención a la Mujer abrirá en octubre en Puente de Vallecas» (28/05/2026, https://diario.madrid.es/blog/notas-de-prensa/el-primer-centro-integral-de-atencion-a-la-mujer-abrira-en-octubre-en-puente-de-vallecas/) y «25 años avanzando en la igualdad: llegan los CIAM» (11/11/2025). Madridiario, 14/12/2026 (prensa, no oficial).

## Códigos
- UO: `MAD-UO-<cod_unidad oficial>`. Las que no tienen código oficial llevan `MAD-UO-PROV-…` y `pendiente_verificar: true`.
- Centros: `MAD-C-<PK de datos.madrid.es>`; el CIAM, `MAD-C-CIAM-PUENTE-VALLECAS` (no está en datos abiertos).
- `origen_direccion` va siempre a `null`: en el repo es un enum (callejero, profesional, padron) y las direcciones de datos.madrid.es no son ninguno de los tres; con `profesional` el `DireccionObserver` las re-geocodificaría. Las coordenadas son las columnas LATITUD y LONGITUD del dataset.
- `distrito_codigo` con 2 dígitos (01–21, como en DistritosSeeder). `barrio_codigo` con 3 dígitos (distrito + barrio, como `COD_BAR` de `barrios.csv`). Se comprueban contra el repo.

## Cambios tras las respuestas de Francisco (14/12/2026)

1. **CIAM Puente de Vallecas.** Añadido como centro de tipo `ciam`, nombre exacto «CIAM Puente de Vallecas», distrito 13. Fuente: «Francisco Ursua, 14/12/2026». **Sin dirección** y con `pendiente_verificar: true`: la nota de prensa oficial del Ayuntamiento (28/05/2026) no la publica y no he encontrado ficha del centro en madrid.es ni en datos.madrid.es. Dos datos que Francisco debe saber:
   - La nota de prensa (28/05/2026) anunciaba la apertura para octubre, y Madridiario (14/12/2026) recoge al delegado del Área diciendo en comisión que empezó su actividad el **1 de noviembre**. Francisco dice que empieza oficialmente el 15/12/2026. Se recoge en la nota del centro, sin decidir.
   - Según Madridiario, está en un centro cultural abierto al público (sin nombre). Es prensa, no dato oficial.
   - Los demás CIAM no se incluyen: abren previsiblemente en abril. La prensa oficial habla de 19 contratos de CIAM y de abrirlos «de forma progresiva en los 21 distritos».
   - **UO:** el repo no tiene ninguna UO concreta para el CIAM; solo el nombre de la UO funcional del tipo `ciam` (`MigracionTipoCentro::UO_FUNCIONAL`: «CIAM - Centros Integrales de Atención a la Mujer») y `demo_ciam.yaml` busca el centro por nombre. El organigrama oficial no tiene unidades de CIAM. Se crea esa UO como `MAD-UO-PROV-CIAM` (tipo `departamento`, **provisional**), hija de la DG de Igualdad y contra la Violencia de Género, y el centro cuelga de ella. Francisco debe confirmar nombre, tipo y padre (SG de Igualdad y Diversidad o SG de Prevención y Atención frente a la VG).
2. **Espacios de Igualdad (18): fuera**, en `excluidos.yaml` con el motivo «los sustituirán los CIAM». El Ayuntamiento presenta los CIAM como «la evolución de los antiguos Espacios de Igualdad y los centros ambulatorios de atención a víctimas de violencia de género». **3 Puntos Municipales del Observatorio Regional de VG: fuera también** (confirmación de Francisco, 14/12/2026): «Sí, los 3 puntos del observatorio son a extinguir como los espacios de igualdad. No merece la pena modelarlos porque si VIDA se pone en producción será como herramienta para los CIAM». Están en `excluidos.yaml`; `centro_vg` pasa de 8 a 5.
3. **Centros Municipales de Mayores (94):** tipo nuevo `centro_mayores` (ver más abajo), con `tipo_nuevo: true`.
4. **Centros sociales comunitarios:** siguen en `no_encajan.yaml`, con una nota cada uno (ver más abajo).
5. **«CSS Arganzuela»:** era de prueba; se ignora y se quita la anotación.
6. **Departamento de Atención Primaria:** añadido como UO hija de la SG de Servicios Sociales y Emergencia Social (`MAD-UO-PROV-ATENCION-PRIMARIA`, **código provisional**, fuente Francisco). No aparece en el organigrama de datos.madrid.es ni en el PDF del Área, y la RPT del Área no se pudo leer entera (la descarga devolvió un 403 y la versión obtenida estaba truncada), así que no pude sacar su código oficial.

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

**UO por nivel:** ayuntamiento 1 · area_gobierno 1 · dg 6 · sg 9 · distrito 21 · departamento 23 (21 de distrito + Atención Primaria + CIAM) → **61**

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
- Ayuntamiento → Área → 6 DG → 9 SG. Se omiten la «Coordinación General de Políticas Sociales, Familia e Igualdad», la SGT y los «Servicios», porque VIDA no tiene tipo de UO para ellos.
- Ayuntamiento → 21 Distritos → 21 «Departamento de Servicios Sociales» (tipo `departamento`). En la RPT cuelga de la «Coordinación del Distrito», que se omite. El nombre oficial es solo «Departamento de Servicios Sociales»; se usa «… del Distrito de X» para que sea único, y el oficial va en `nombre_oficial`.
- Nombres oficiales distintos a los del repo, con `alias_repo`: DG de Servicios Sociales (oficial: «… y Atención a la Discapacidad»), DG de Mayores («… y Prevención de la Soledad No Deseada»), DG de Igualdad («… y Contra la Violencia de Género») y los distritos Arganzuela y Retiro («Distrito de X», con nombre_corto = X).
- No se crean UO de tipo `centro`: cada centro apunta a su UO responsable.
- En el repo, el «Departamento de Atención Primaria» es la UO funcional del tipo `css_general`. Los CSS del paquete cuelgan, sin embargo, del Departamento de Servicios Sociales de su distrito, que es su dependencia según la RPT.

**Centros → tipo VIDA y UO**

| Fuente / tipo de recurso | Tipo VIDA | UO |
|---|---|---|
| Centros de Servicios Sociales (atención primaria) | css_general | Departamento de SS.SS. de su distrito |
| CAI y CAF | css_especializado | SG Familia e Infancia |
| Puntos de Encuentro Familiar | punto_encuentro | SG Familia e Infancia |
| Centros de Día Infantiles y «Quedamos al salir de clase» | centro_dia_inf | SG Familia e Infancia (pendiente) |
| Centros ASPA | recurso_educativo | SG Familia e Infancia |
| Centros de día municipales para mayores | centro_dia | SG Mayores y Prevención de la Soledad no Deseada |
| Residencias municipales (Santa Engracia, Jazmín, Margarita Retuerto) | residencia_mayores | SG Mayores |
| Apartamentos municipales para mayores (Retiro, San Francisco) | piso_insercion (asimilado a vivienda tutelada) | SG Mayores |
| Centros Municipales de Mayores | **centro_mayores (nuevo)** | Departamento de SS.SS. de su distrito |
| Recursos de VG y trata | centro_vg | SG Prevención y Atención frente a la VG |
| Servicio municipal de atención a víctimas de LGTBIfobia | servicio_especifico | SG Igualdad y Diversidad |
| Red municipal de personas sin hogar | albergue | SG Inclusión Social |
| OIFAMDIS y OVIDI | servicio_especifico | SG Innovación Social y Atención a la Discapacidad |
| Oficinas municipales de información a inmigrantes | servicio_especifico | SG Inclusión Social (pendiente) |
| CIAM Puente de Vallecas | ciam | UO provisional «CIAM - Centros Integrales de Atención a la Mujer» |

- `tipo_gestion` queda **vacío (null)** en todos: las fuentes no dicen si la gestión es directa o contratada. Sí consta `titularidad: municipal`.
- `telefono` lleva el primer número (máx. 30 caracteres); si la fuente traía texto adicional, el original va en `telefono_texto_fuente`.

## Huecos y dudas (46 centros y 2 UO con `pendiente_verificar: true`)
1. **31 Centros de Día Infantiles:** no consta si dependen de la DG de Familia e Infancia o de la Junta de Distrito. Se asignaron a la SG de Familia e Infancia.
2. **7 centros sin distrito ni barrio en la fuente:** Pilar Estébanez y Mariana Pineda (probablemente ubicación reservada), ASPA 5 Cañada Real, CAI 10 Villaverde, los centros de día Carmen Laforet y Santa Engracia, y OVIDI.
3. **4 centros de acogida** que solo aparecen en el dataset genérico, sin constancia de que sean de la red municipal: El Vivero, Mejía Lequerica, San Roque y Ciudad Lineal.
4. **Mariana Pineda:** gestionado por Trabe; no consta expresamente que sea municipal.
5. **Oficinas municipales de inmigración (2):** el correo es de una entidad gestora; la UO se asignó por materia.
6. **PEF:** un solo registro para todos los Puntos de Encuentro Familiar; puede haber más sedes.
7. **CIAM Puente de Vallecas:** sin dirección, sin coordenadas, sin `tipo_gestion`, UO provisional.
8. **Departamento de Atención Primaria:** código provisional.
9. **SAMUR Social:** solo aparece como referencia («Central del SAMUR Social Darío Pérez Madera»), sin registro propio con dirección. Sigue sin estar.
10. **Departamentos internos del Área** por debajo de las SG: no están, porque la RPT del Área no se pudo leer entera.

## Cosas raras
- Hay dos «Centro ASPA 5» (Cañada Real y Vicálvaro/Villa de Vallecas/Moratalaz) y dos «CAI 4» (Puente de Vallecas y Villa de Vallecas). Se mantienen los dos de cada uno, con PK y nombre distintos.
- En el repo, la DG de Igualdad se llama «Dirección General de Igualdad» en UoSeeder y «… y Contra la Violencia de Género» en MigracionTipoCentro.
- El CSS Valdebernardo aparece también en el dataset de personas sin hogar; se deduplicó por PK.
- Fuencarral-El Pardo y Moncloa-Aravaca tienen pocos CSS (2 y 3), como en el dataset oficial.
- El CSV del organigrama repite filas por cada puesto directivo de una unidad; se deduplicó por `cod_unidad`.

## Validador (`validar.py`)
Comprueba:
- que no haya códigos ni nombres duplicados en UO y centros, y que ningún código se repita entre los cuatro ficheros de centros;
- que cada UO padre exista y que no haya ciclos;
- que los tipos de UO existan en TiposUnidadOrganizativaSeeder y los tipos de centro, en el catálogo `centro.tipo` de CatalogosSistemaSeeder **o en `centros/tipos_centro_nuevos.yaml`** (en ese caso el centro debe llevar `tipo_nuevo: true`, y un tipo declarado como nuevo no puede existir ya en el repo);
- que la UO de cada centro exista;
- que los distritos estén en DistritosSeeder y los barrios en `barrios.csv`, y que cada barrio pertenezca a su distrito;
- longitudes de nombre, nombre_corto y teléfono, y `tipo_gestion` válido;
- que cada registro lleve fuente con fecha y URL (sin URL solo si la fuente es «Francisco Ursua, …»), que las UO de código provisional estén marcadas y que un centro sin dirección o sin distrito esté marcado `pendiente_verificar`.

Avisa de coordenadas ausentes o fuera de Madrid. Último resultado: **0 errores, 4 avisos** (4 centros sin coordenadas: Pilar Estébanez, ASPA 5 Cañada Real, Mariana Pineda y el CIAM). Se probó el caso negativo: sin declarar `centro_mayores`, el validador da un error por cada uno de los 94 centros.
Las rutas del repo que lee (seeders de tipos, distritos y barrios) cambiarán cuando Claude CLI las mueva al paquete: ajustar entonces las constantes del principio del script.
