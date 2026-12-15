# Fuentes del territorio de Madrid

Ficheros del Ayuntamiento de Madrid, tal cual. El cargador no los lee: `php artisan madrid:territorio:traducir`
(`app/Municipios/Madrid/`) los traduce a los CSV del paquete, con las columnas del proyecto
(`../barrios.csv` y `../secciones_censales.csv`). Hay que volver a lanzarlo cuando el Ayuntamiento
publique una versión nueva, y subir los CSV resultantes.

- `barrios.csv`: fichero de barrios del Ayuntamiento de Madrid (separador `;`, UTF-8 con BOM, fin de
  línea CRLF). El número de barrio dentro del distrito es la última cifra del código: no se usa la
  columna `NUM_BAR`, porque en el fichero oficial Sol (016) figura con `NUM_BAR = 8`.
- `secciones_censales.topojson`: secciones censales del Ayuntamiento de Madrid (datos.madrid.es). Se
  usan el distrito, el barrio y la sección (`COD_SECCIO`: distrito y número de sección); la
  geometría no.

`../distritos.csv` ya tiene las columnas del proyecto: los 21 distritos del Reglamento Orgánico
6/2021, con coordenadas aproximadas (centroides).

Licencia de los datos abiertos del Ayuntamiento de Madrid: CC BY 4.0 (https://datos.madrid.es).
