# deploy/ — ficheros de ejemplo para el servidor

Configuración del servidor de producción para el planificador, la vigilancia y la cola
(bloqueantes de la 1.0, fase 7). Sustituyen al crontab y a PM2 del usuario personal con los que
funciona staging (`docs/decisiones-tecnicas.md` §18). El procedimiento completo de puesta en
producción va en `docs/puesta-en-produccion.md`.

Las rutas suponen la aplicación en `/var/www/vida-project/vida` y PHP en `/usr/bin/php`. Si
cambian, hay que editarlas en los dos ficheros.

| Fichero | Se instala en | Qué hace |
|---|---|---|
| `cron.d/vida` | `/etc/cron.d/vida` | `schedule:run` cada minuto y `sistema:vigilar` cada hora, como `www-data` |
| `systemd/vida-queue.service` | `/etc/systemd/system/vida-queue.service` | Worker de la cola como `www-data`, con reinicio automático |

## Instalación

```bash
cd /var/www/vida-project
sudo install -m 0644 -o root -g root deploy/cron.d/vida /etc/cron.d/vida
sudo install -m 0644 -o root -g root deploy/systemd/vida-queue.service /etc/systemd/system/vida-queue.service
sudo systemctl daemon-reload
sudo systemctl enable --now vida-queue
```

Si el servidor venía de PM2 o de un crontab personal, hay que quitarlos **antes**, para no tener
dos planificadores ni dos workers:

```bash
pm2 delete all && pm2 save          # como el usuario que tenía PM2
sudo systemctl disable --now pm2-<usuario>
crontab -e                          # borrar la línea de schedule:run
```

## Comprobación

```bash
systemctl status vida-queue                     # active (running)
ps aux | grep '[q]ueue:work'                    # un solo worker, como www-data
sudo -u www-data php /var/www/vida-project/vida/artisan schedule:list   # incluye sistema:latido
sudo -u www-data php /var/www/vida-project/vida/artisan sistema:vigilar # tras 2 minutos: «Todo en orden.»
grep CRON /var/log/syslog | tail                # ejecuciones de cron
```

## Usuario de los comandos

La web (php-fpm), el cron y el worker corren como `www-data`. Los comandos de artisan que se
lanzan a mano también van con `sudo -u www-data`: así el log (`storage/logs/laravel.log`) y los
ficheros de `storage/` no quedan con otro dueño, y los comandos que descifran documentos pueden
leer el fichero de la clave maestra (solo lo lee `www-data`).

## Despliegue

El script de despliegue tiene que terminar, como hoy en staging (`.github/workflows/ci.yml`),
con:

```bash
php artisan queue:restart
```

El worker termina el trabajo en curso y sale, y systemd lo arranca con el código nuevo. La señal
va por la caché (Redis), que comparten el despliegue y el worker.
