<?php

use Illuminate\Support\Facades\Route;
use Modules\Agenda\Livewire\Citas\AgendaCentroPage;
use Modules\Agenda\Livewire\Citas\BandejaCitacionPage;
use Modules\Agenda\Livewire\Citas\CitaDirectaPage;
use Modules\Agenda\Livewire\Citas\CitaPage;
use Modules\Agenda\Livewire\CuadranteMesComponent;
use Modules\Agenda\Livewire\SemanaTipoComponent;
use Modules\Agenda\Livewire\Supervisor\AusenciasSupervisorPage;
use Modules\Agenda\Livewire\Supervisor\CuadranteSupervisorPage;
use Modules\Agenda\Livewire\Supervisor\EventosSupervisorPage;
use Modules\Agenda\Livewire\Supervisor\ExcepcionesSupervisorPage;

/*
|--------------------------------------------------------------------------
| Rutas web del módulo Agenda — supervisor de centro
|--------------------------------------------------------------------------
|
| Protegidas por auth + permiso `supervision.panel` (R4.4).
| La vista por defecto al acceder al módulo es ausencias (pantalla de guardia).
|
*/

Route::middleware(['web', 'auth', 'permission:supervision.panel'])
    ->prefix('agenda/supervisor')
    ->name('agenda.supervisor.')
    ->group(function () {
        Route::redirect('/', '/agenda/supervisor/ausencias');
        Route::get('/cuadrante', CuadranteSupervisorPage::class)->name('cuadrante');
        Route::get('/ausencias', AusenciasSupervisorPage::class)->name('ausencias');
        Route::get('/excepciones', ExcepcionesSupervisorPage::class)->name('excepciones');
        Route::get('/eventos', EventosSupervisorPage::class)->name('eventos');
    });

Route::middleware(['web', 'auth'])
    ->prefix('supervisor')
    ->group(function () {
        Route::get('/centro/{centro}/semana-tipo', SemanaTipoComponent::class)
            ->name('agenda.semana-tipo');

        Route::get('/centro/{centro}/cuadrante/{anyo}/{mes}', CuadranteMesComponent::class)
            ->name('agenda.cuadrante');
    });

/*
|--------------------------------------------------------------------------
| Citas (docs/modulo-citas.md)
|--------------------------------------------------------------------------
|
| Bandeja de citación y cita directa: quien da citas en su centro (la página
| comprueba la política). Detalle e historial de una cita: su profesional,
| quien gestiona las del centro o quien accede a la Historia Social.
|
*/

Route::middleware(['web', 'auth', 'tiene.rol'])
    ->prefix('agenda/citas')
    ->name('agenda.citas.')
    ->group(function () {
        Route::get('/bandeja', BandejaCitacionPage::class)->name('bandeja');
        Route::get('/nueva', CitaDirectaPage::class)->name('nueva');
        Route::get('/{cita}', CitaPage::class)->name('show')->middleware('can:view,cita');
    });

// Agenda del centro para la recepción (docs/modulo-agenda-centro.md): la abre quien tiene el
// permiso; las acciones las decide CitaPolicy
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:agenda.ver_centro'])
    ->get('/citacion/agenda', AgendaCentroPage::class)
    ->name('agenda.centro');
