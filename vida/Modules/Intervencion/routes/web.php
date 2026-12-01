<?php

use Illuminate\Support\Facades\Route;
use Modules\Intervencion\Http\Livewire\AgendaPage;
use Modules\Intervencion\Http\Livewire\BuscarCiudadanoPage;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Http\Livewire\EncargoPage;
use Modules\Intervencion\Http\Livewire\EscalaEncargoPage;
use Modules\Intervencion\Http\Livewire\MisCasosPage;
use Modules\Intervencion\Http\Livewire\MisEncargosPage;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Http\Livewire\RecursosPage;
use Modules\Intervencion\Http\Livewire\RegistrarEscalaPage;
use Modules\Intervencion\Http\Livewire\RegistrarFichaPersonaPage;
use Modules\Intervencion\Http\Livewire\RegistrarValoracionPage;
use Modules\Intervencion\Http\Livewire\ValoracionEncargoPage;
use Modules\Intervencion\Http\Livewire\VerFichaEncargoPage;
use Modules\Intervencion\Http\Livewire\VerFichaPage;
use Modules\Intervencion\Http\Livewire\VerFichaPersonaPage;
use Modules\Mensajes\Http\Livewire\BandejaAlertasYMensajes;

/*
|--------------------------------------------------------------------------
| Rutas web del módulo Intervención — interfaz operativo
|--------------------------------------------------------------------------
|
| Historia Social, plan y actuaciones: auth + permission:historia.acceder (D-3).
| El backoffice Filament (/admin) no usa estas rutas.
|
*/

// Pantallas del menú «Mi trabajo»: por el permiso de superficie, no por rol (R4.4)
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:agenda.ver_propia'])->prefix('intervencion')->name('intervencion.')->group(function () {
    Route::get('/', fn () => redirect()->route('intervencion.agenda.index'));
    Route::get('/agenda', AgendaPage::class)->name('agenda.index');
    // Casos y recursos exigen además llevar planes (bloque E del encargo profesional)
    Route::get('/recursos', RecursosPage::class)->name('recursos.index')->middleware('permission:plan.leer');
    Route::get('/casos', MisCasosPage::class)->name('casos.index')->middleware('permission:plan.leer');
});

// Bandeja de alertas, avisos y mensajes: de todo rol que los recibe, por su permiso (L8, fase 5 de low hanging fruit)
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:mensajes.bandeja'])->prefix('intervencion')->name('intervencion.')->group(function () {
    Route::get('/mensajes/{pestana?}', BandejaAlertasYMensajes::class)
        ->whereIn('pestana', ['alertas', 'avisos', 'mensajes'])
        ->name('mensajes.index');
});

// «Mis derivaciones»: encargos profesionales asignados (EP-10 de 2026-11-encargo-profesional.md).
// EncargoPage solo abre los encargos del propio profesional.
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:derivacion.ver_asignadas'])->prefix('intervencion')->name('intervencion.')->group(function () {
    Route::get('/encargos', MisEncargosPage::class)->name('encargos.index');
    Route::get('/encargos/{encargo}', EncargoPage::class)->whereNumber('encargo')->name('encargos.show');
    // Herramientas del área desde el encargo (bloque D de 2026-11-encargo-actuaciones.md): autorizan por el encargo
    Route::get('/encargos/{encargo}/valoracion', ValoracionEncargoPage::class)->whereNumber('encargo')->name('encargos.valoracion');
    Route::get('/encargos/{encargo}/escala', EscalaEncargoPage::class)->whereNumber('encargo')->name('encargos.escala');
    Route::get('/encargos/{encargo}/ficha/{ficha}', VerFichaEncargoPage::class)->whereNumber(['encargo', 'ficha'])->name('encargos.ficha');
});

// Fichas de la persona (bloque D de 2026-11-ficha-sociodemografica.md): bajo el ciudadano, por
// permiso; cada página autoriza además con FichaPolicy (ámbito y personas protegidas)
Route::middleware(['web', 'auth', 'tiene.rol'])->prefix('ciudadania/ciudadano/{ciudadano}/fichas')->whereNumber('ciudadano')->name('intervencion.fichas-persona.')->group(function () {
    Route::get('/{tipoFicha}/registrar', RegistrarFichaPersonaPage::class)->whereNumber('tipoFicha')
        ->middleware('permission:ciudadano.registrar_fichas_persona')->name('registrar');
    Route::get('/ver/{ficha}', VerFichaPersonaPage::class)->whereNumber('ficha')
        ->middleware('permission:ciudadano.leer_fichas_persona')->name('ver');
});

// Historia Social, plan y actuaciones: `historia.acceder`, solo intervención (D-3, DS-2026-12-01-12)
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:historia.acceder'])->prefix('intervencion')->name('intervencion.')->group(function () {
    Route::get('/plan/crear', PlanPage::class)->name('plan.crear');
    Route::get('/plan/{plan}', PlanPage::class)->name('plan.show');
    Route::get('/buscar', BuscarCiudadanoPage::class)->name('buscar.index');
    // Sin can:view: CiudadanoPage autoriza en AccesoExpediente para auditar también el 403
    Route::get('/ciudadano/{historia}', CiudadanoPage::class)
        ->name('ciudadano.show');
    Route::get('/ciudadano/{historia}/valoracion', RegistrarValoracionPage::class)
        ->name('valoracion.nueva');
    Route::get('/ciudadano/{historia}/ficha/{ficha}', VerFichaPage::class)
        ->name('ficha.show');
    Route::get('/ciudadano/{historia}/escala', RegistrarEscalaPage::class)
        ->name('escala.nueva');
});
