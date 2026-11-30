<?php

use Illuminate\Support\Facades\Route;
use Modules\Ciudadania\Http\Livewire\AltaCiudadano;
use Modules\Ciudadania\Http\Livewire\CabeceraPersonaPage;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Intervencion\Http\Livewire\BuscarCiudadanoPage;

/*
|--------------------------------------------------------------------------
| Rutas web del módulo Ciudadanía
|--------------------------------------------------------------------------
|
| Rutas accesibles a todos los roles operativos (intervención, supervisión,
| tramitación y consulta básica). El backoffice Filament usa rutas propias.
|
*/

// El buscador lo abre también el profesional de encargo, que solo encuentra a las personas
// de sus encargos (BuscarCiudadanoPage, EP-6 de 2026-11-encargo-profesional.md)
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:ciudadano.buscar|derivacion.ver_asignadas'])
    ->get('/ciudadania/buscar', BuscarCiudadanoPage::class)->name('ciudadania.buscar');

Route::middleware(['web', 'auth', 'tiene.rol', 'permission:ciudadano.buscar'])
    ->group(function () {
        Route::get('/ciudadania/alta', AltaCiudadano::class)->name('ciudadania.alta');

        // Tras el alta, «dar cita» lleva a la cita directa de Agenda con la persona elegida
        Route::get('/ciudadania/ciudadano/{ciudadano}/nueva-cita', fn (int $ciudadano) => redirect()->route('agenda.citas.nueva', ['ciudadano' => $ciudadano]))
            ->name('ciudadania.ciudadano.nueva-cita');
    });

// La ficha autoriza y audita en AccesoExpediente (policy, rol operativo y colectivo
// protegido): sin middleware de rol, para que también el intento
// denegado quede en audits y no haya filas duplicadas.
Route::middleware(['web', 'auth', 'tiene.rol'])
    ->get('/ciudadania/ciudadano/{ciudadano}', FichaCiudadanoPage::class)
    ->name('ciudadania.ciudadano.ficha');

// Cabecera de la persona: destino por defecto al seleccionar a una persona (C7). Autoriza y
// audita como la ficha, en el componente (AccesoExpediente, pantalla = cabecera).
Route::middleware(['web', 'auth', 'tiene.rol'])
    ->get('/persona/{ciudadano}', CabeceraPersonaPage::class)
    ->whereNumber('ciudadano')
    ->name('ciudadania.ciudadano.cabecera');
