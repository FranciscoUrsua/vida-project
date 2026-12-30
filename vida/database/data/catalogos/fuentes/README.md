# Fuentes oficiales de los catálogos comunes

Ficheros originales, **tal como se descargaron**, de los que salen los catálogos
`comun.pais`, `comun.nivel_estudios`, `comun.situacion_laboral` y `comun.idioma`
de `catalogos_sistema`. No se editan a mano. La URL, la fecha de descarga y la
versión de cada fichero están en `fuentes.json`, que lee `php artisan catalogos:normalizar`
para rellenar la columna `fuente`.

Flujo (ver `docs/instrucciones-cli/2026-11-ficha-sociodemografica.md`, bloque A):

1. Se descarga la versión nueva del fichero aquí, con el mismo nombre, y se actualiza `fuentes.json`.
2. `php artisan catalogos:normalizar` regenera los CSV de `database/data/catalogos/`.
3. Se versionan juntos el original y los CSV. Al desplegar, una migración de datos
   (o `CatalogosOficialesSeeder`) llama a `CargaCatalogosOficiales::todos()`, que
   actualiza por clave sin duplicar, sin reactivar lo desactivado a mano y sin borrar.

El comando de normalización **no** se ejecuta al desplegar.

| Fichero | Organismo | Catálogo | Licencia o condiciones de reutilización |
|---|---|---|---|
| `m49_overview.html` | ONU, División de Estadística | `comun.pais` (clave ISO alfa-3, nombre en español, región y subregión M49) | Condiciones de uso de datos de unstats.un.org (reutilización citando la fuente) |
| `eurostat_glossary_country_codes.html` | Eurostat | `comun.pais` → `atributos.ue` (27 Estados miembros) | Reutilización autorizada citando la fuente (Decisión 2011/833/UE) |
| `CNED14_A_estr.xls` | INE | `comun.nivel_estudios` | Reutilización citando la fuente (aviso legal del INE; Ley 37/2007) |
| `CORR_CNED14_CINE11_A.xls` | INE | `comun.nivel_estudios` → `equivalencias.cine2011` | Ídem |
| `dr_EPA_2026.xlsx` | INE | `comun.situacion_laboral` (variables SIDAC y SIDI, situación autopercibida) | Ídem |
| `iso-639-3.tab` | SIL International (autoridad de registro de ISO 639-3) | `comun.idioma` (códigos ISO 639-1, 639-2 y 639-3) | Condiciones de uso de las tablas de códigos de SIL (uso libre de las tablas) |
| `iana_language_subtag_registry.txt` | IANA | `comun.idioma` → qué códigos ISO 639-3 son lenguas de signos (`extlang` con prefijo `sgn`, RFC 5646) | Registros de parámetros de protocolos de IANA, de uso libre |
| `eu_language_lenguas_signos.zip` | Oficina de Publicaciones de la UE | `comun.idioma` (nombres en español de las lenguas de signos) | Reutilización autorizada citando la fuente (Decisión 2011/833/UE) |
| `Correspondencia_INEPyT_ISO3166-1.xlsx` | INE | `comun.pais` → `equivalencias.ine`; fila de Taiwán | Reutilización citando la fuente (aviso legal del INE; Ley 37/2007) |
| `eu_country_XKX.xml` | Oficina de Publicaciones de la UE | `comun.pais`, fila de Kosovo | Reutilización autorizada citando la fuente (Decisión 2011/833/UE) |
| `oaci_9303_p3_sin_nacionalidad.csv` | OACI | `comun.pais`, claves `XXA`, `XXB` y `XXC` | Transcripción de tres códigos y su denominación citando la fuente; el documento reserva todos los derechos |
| `cldr_es_languages.json` | Unicode Consortium (CLDR 49.0.0) | `comun.idioma` (nombres en español) | Unicode License v3 |

Notas:

- Los ficheros `.xls` del INE son en realidad libros `.xlsx` (OOXML): se conservan con su nombre original.
- Eurostat usa `EL` para Grecia; en ISO 3166 es `GR`. La normalización lo traduce.
- Lenguas de signos (DS-2026-12-29-02): entran las que IANA clasifica como tales y SIL da por vivas, con
  clave ISO 639-3. IANA tiene cuatro códigos retirados de ISO 639-3 (`asw`, `lsg`, `rsi`, `yds`) y dos
  lenguas extintas (`mre`, `okl`): no entran.
- `eu_language_lenguas_signos.zip` reúne, sin modificar, la respuesta RDF de la tabla de autoridad para cada
  lengua de signos del registro de IANA (`http://publications.europa.eu/resource/authority/language/SSP`, con
  `Accept: application/rdf+xml`). No están `DYL`, `FJS` ni `ZHK`, que la tabla no recoge. Las que no tienen
  nombre en español conservan el nombre de referencia de SIL (`nombre_es = false`).
- El INE se cruza por alfa-3 y numérico: su alfa-2 de Niue (`UN`) es una errata. Nueve territorios de M49 no
  tienen código del INE y quedan a nulo; Antillas Neerlandesas (392) no tiene código ISO y no entra.
- M49 no recoge Taiwán ni Kosovo: van sin región ni código M49. `XKX` es la clave de la UE para Kosovo; el
  Doc 9303 de la OACI usa `RKS`.
- Claves de la OACI para personas sin nacionalidad definida (DS-2026-12-29-03): `XXA`, `XXB` y `XXC`, con
  `atributos.restringido = 'sin_nacionalidad'`, solo se ofrecen en los campos de ficha que las admiten. `XXX` (nacionalidad no
  especificada) no entra. `oaci_9303_p3_sin_nacionalidad.csv` es la única fuente que no es el fichero original:
  el [Doc 9303, parte 3](https://www.icao.int/sites/default/files/publications/DocSeries/9303_p3_cons_es.pdf)
  reserva todos los derechos de reproducción y no se versiona.
