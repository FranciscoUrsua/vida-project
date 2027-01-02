<?php

use App\Console\Commands\PurgarResultadosAnaliticosCommand;
use App\Console\Commands\ReconciliarPreparacionesAnaliticasCommand;
use App\Services\Geocodificacion\Callejero\ImportadoresCallejero;
use App\Services\Sistema\LatidoPlanificador;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Modules\Agenda\Jobs\CitaCierreJob;
use Modules\Agenda\Jobs\SlotExpirationJob;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Agenda: expira slots no consumidos al final de cada día laboral
// Cierre de citas antes de expirar slots: una cita pendiente de cierre conserva su slot
Schedule::job(CitaCierreJob::class)->weekdays()->dailyAt('19:45');
Schedule::job(SlotExpirationJob::class)->dailyAt('20:00');

// Agenda: publica el cuadrante del mes siguiente en los centros que no lo tienen (sin
// cuadrante publicado no hay huecos para citar). El día 20 deja margen a la supervisión.
Schedule::command('agenda:publicar-cuadrantes')->monthlyOn(20, '02:30');

// Auditoría: purga registros que superan el período de retención (defecto 5 años)
Schedule::command('audit:purge')->dailyAt('03:00');

// Analítica: elimina el objeto cifrado al alcanzar el TTL; conserva metadatos mínimos del historial.
Schedule::command(PurgarResultadosAnaliticosCommand::class)->everyMinute()->withoutOverlapping();
Schedule::command(ReconciliarPreparacionesAnaliticasCommand::class)->everyMinute()->withoutOverlapping();

// Denominaciones de tipos de centro y centros que entran en vigor hoy (docs/modulo-tipo-centro.md §8.1)
Schedule::command('denominaciones:aplicar')->dailyAt('00:10');

// Prestaciones: consulta del estado de los expedientes enviados (solo con un gestor que la admita)
$minutosExpedientes = max(1, (int) config('prestaciones.consulta_minutos', 60));
$minutosExpedientes >= 60
    ? Schedule::command('expedientes:consultar')->hourly()
    : Schedule::command('expedientes:consultar')->cron("*/{$minutosExpedientes} * * * *");

// Geocodificación: copia local del callejero oficial del municipio, con el importador de su paquete.
// Semanal para recoger el fichero a los pocos días de publicarse. Solo si se geocodifica con el
// callejero y el paquete cargado declara importador; se decide al ejecutar, no al cargar este fichero,
// que también se lee sin base de datos (tarea 3.6)
Schedule::command('callejero:importar')->weeklyOn(0, '04:30')->withoutOverlapping()
    ->when(fn (): bool => app(ImportadoresCallejero::class)->importacionSemanalActiva());

// Documentos: propuesta semanal de destrucción de las versiones con el plazo de conservación
// vencido, que aprueba adm_sistema en Filament (fase 6 de low hanging fruit). Sin tipos con
// conservacion_anyos no propone nada ni avisa a nadie.
Schedule::command('documentos:proponer-destruccion')->weeklyOn(1, '03:00')->withoutOverlapping();

// Consentimientos: caduca los pendientes de firma vencidos, los otorgados fuera de vigencia y los de
// tipos que acaban con la Historia Social. El cambio de otorgante lo calcula la verificación.
Schedule::command('consentimientos:mantenimiento')->dailyAt('00:20')->withoutOverlapping();

// Latido del planificador: sistema:vigilar (cron.d, cada hora y fuera del planificador) avisa
// a adm_sistema si deja de llegar (bloqueantes de la 1.0, fase 7).
Schedule::call(fn (LatidoPlanificador $latido) => $latido->registrar())->everyMinute()->name('sistema:latido');

if (! app()->isProduction()) {
    Schedule::command('vida:mundos:procesar')->everyMinute()->evenInMaintenanceMode()->name('mundos:procesar');
    // Registro de control de mundos: solicitudes de más de 30 días y resultados de más de 90 (DS-2026-12-26-03)
    Schedule::command('vida:mundos:purgar-control --aplicar')->weeklyOn(2, '04:00')->withoutOverlapping()->name('mundos:purgar-control');
}
