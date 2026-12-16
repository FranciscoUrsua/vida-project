# SESSION — Estado actual del proyecto VIDA 360

**Última actualización:** 2026-12-16 (datos de la demo del CIAM: hecha, con la instantánea `demo-ciam`)

---

**Tarea completada (16 dic):** `docs/instrucciones-cli/2026-12-datos-demo-ciam.md`, pasos 0 a 6 y cierre. Staging tiene los datos del guion `docs/guion-demo-ciam-2026-12-21.md` y un punto de restauración.

| Paso | Estado | Commit |
|---|---|---|
| 1 Instantánea de seguridad | `/var/backups/vida/instantaneas/antes-datos-demo-2026-12-15` (9,9 MB) | — |
| 2 `vida:instantanea:*` (TF-INST-01 a 06) | Hecho | `09bf5ba1`, `5ada09e1`, `2a15663e` |
| 3 Domicilio, número de página y objetivos | Hecho | `a4128950` |
| 4 `DemoCiamGuionSeeder` | Hecho y lanzado en staging | `f20ce1e8` |
| 5 `demo:ciam:comprobar` | Hecho; sin slugs ni nombres de Madrid desde el 16 dic (`GuionDemoCiam`) | `2a15663e`, `75ffe6a5` |
| 6 Instantánea `demo-ciam` | **Hecha el 16 dic**: `/var/backups/vida/instantaneas/demo-ciam`, 9,5 MB, base `vida`, commit `2a15663e`, última migración `2026_12_15_100001_amplia_codigos_territoriales` | — |

- **`demo:ciam:comprobar`** en staging: todo ✔ (22 comprobaciones), con Alba (`DemoCiamConsentimientosSeeder`, lanzado por el desarrollador) y las contraseñas.
- **Contraseñas:** las de los 8 usuarios del guion están en `/var/www/vida-project/vida/database/seeders/worlds/credenciales-demo.json` (solo en la copia de staging; las otras 51 cuentas siguen vacías). Las de `psicologa.infantil.ciam` y `admin` se cambiaron en la base por las del fichero.
- **Documentos de la custodia en disco:** `/srv/vida/documentos/<dos primeros caracteres de la clave>/<clave>`, solo legible por `www-data`.

**Procedimiento después de cada sesión (16, 18 y 21 dic)**, en el servidor:
```bash
cd /var/www/vida-project/vida
sudo -u www-data php artisan vida:instantanea:restaurar demo-ciam   # pide escribir «demo-ciam»; al terminar lanza demo:ciam:comprobar
php artisan demo:ciam:comprobar                                      # como jupiter, comprueba también las contraseñas: todo ✔
```
- Entre sesiones no se cargan datos ni se lanzan seeders en staging. Si se despliegan migraciones, la restauración las aplica. Si cambian los datos de la demo, se vuelve a crear la instantánea (`vida:instantanea:crear demo-ciam --sobrescribir`, como `www-data`).
- La restauración devuelve **toda** la base de staging (y la local, que es la misma) al momento de la instantánea: lo que se haga entre medias se pierde.

**Escena 2, paso 7 (16 dic, DS-2026-12-16-01):** cambiada la regla, no el guion. Marca la protección también intervención adscrita al centro de un plan en curso de la persona (`CiudadanoPolicy::marcarProtegida()`, TF-BLQ-26 bis). `ts1.ciam` puede marcar a Carmen en cuanto le abre el PIA. Sin cambio de datos: la instantánea `demo-ciam` sigue valiendo. La retira quien la marcó o la dirección del centro desde el que se marcó (DS-2026-12-16-02; `protecciones_ciudadano.centro_id`, migración `2026_12_16_100001`, TF-BLQ-27 bis). En la demo: si `ts1.ciam` marca a Carmen, la quitan `ts1.ciam` o `dir.ciam`, no la dirección del CSS.

**Pendiente del desarrollador para la demo:**
- **Guion:** PD-2026-12-16-02 (checklist, escenas 1, 2 y 3, con lo comprobado). **Ciudadanía:** PD-2026-12-16-03 (§6.3, quién marca). **Seeders:** PD-2026-12-16-01 (y las anteriores PD-2026-12-13-05 y PD-2026-12-15-01).
- Ensayo en el navegador el 18 o 19 dic (checklist §0, punto 5).

**Hoy, además:**
- **Suite nocturna del 16 dic** (run 49803024509): 2 fallos de 2810, los dos de `ComprobarDemoCiamCommand` (TF-PFE-32 y TF-MUN-16). Corregidos en `75ffe6a5`: los datos del guion viven en `Database\Seeders\Demo\Ciam\GuionDemoCiam`.
- **Dependencias** (`71a04394`): 34 avisos de seguridad publicados el 16 dic bloqueaban el commit. Symfony a 7.4.27 (sin pasar a la 8), laravel-medialibrary 11.25.0 y phpdotenv 5.8.1; `composer audit` limpio.

**Calidad:** «Calidad de código» en verde en `570d26c3` (run 49843206695); despliegue en verde (run 49843206566) y `demo:ciam:comprobar` todo ✔ en staging después. Suite completa lanzada a mano sobre `570d26c3` (run 49843222488): **en verde**.

**Siguiente paso:**
1. Pendiente de Francisco, de la separación del municipio de Madrid:
   - DS-2026-12-15-01 (objetivos de las prestaciones), 02 (etiquetas «Compromisos del Ayuntamiento» y «PISO firmado») y 03 (idioma y zona horaria: hoy UTC fijo);
   - DS-2026-12-14-03, 07, 08, de 10 a 13 y 16;
   - PD-2026-12-14-01 a 05 y PD-2026-12-15-01 a 04;
   - cargar el paquete de Madrid en staging (`vida:municipio:cargar madrid`, PD-2026-12-14-05, `--dry-run` primero). **Después de la demo del 21**, o habrá que volver a crear `demo-ciam`.
