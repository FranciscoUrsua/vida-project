<?php

use Illuminate\Support\Facades\Route;
use Modules\Comunitaria\Http\Livewire\ActividadPage;
use Modules\Comunitaria\Http\Livewire\DirectorioPage;
use Modules\Comunitaria\Http\Livewire\FichaPage;
use Modules\Comunitaria\Http\Livewire\ListadoPeriodoPage;
use Modules\Comunitaria\Http\Livewire\PortadaPage;
use Modules\Comunitaria\Http\Livewire\ReunionPage;

/*
|--------------------------------------------------------------------------
| Rutas web del módulo de intervención comunitaria
|--------------------------------------------------------------------------
|
| Todas exigen poder usar el módulo (`comunitaria.activa`: el centro activo lo tiene, o la
| supervisión de UO superior tiene algún centro con él). Cada página autoriza además con las
| policies del módulo, y cada acción en su servicio.
|
*/

Route::middleware(['web', 'auth', 'tiene.rol', 'comunitaria.activa'])->prefix('comunitaria')->name('comunitaria.')->group(function (): void {
    Route::get('/', PortadaPage::class)->name('inicio');
    Route::get('/directorio', DirectorioPage::class)->name('directorio');
    Route::get('/espacio/{id}', FichaPage::class)->whereNumber('id')->defaults('tipo', 'espacio')->name('espacio');
    Route::get('/entidad/{id}', FichaPage::class)->whereNumber('id')->defaults('tipo', 'entidad')->name('entidad');
    Route::get('/reuniones/nueva', ReunionPage::class)->name('reunion.nueva');
    Route::get('/reuniones/{reunion}', ReunionPage::class)->whereNumber('reunion')->name('reunion');
    Route::get('/actividades/nueva', ActividadPage::class)->name('actividad.nueva');
    Route::get('/actividades/{actividad}', ActividadPage::class)->whereNumber('actividad')->name('actividad');
    Route::get('/listado', ListadoPeriodoPage::class)->name('listado');
});
