<?php

use Illuminate\Support\Facades\Route;
use Modules\Encuestas\Http\Livewire\GestionRecogidaPage;
use Modules\Encuestas\Http\Livewire\GrabarEncuestaPage;
use Modules\Encuestas\Http\Livewire\ImprimirEncuestasPage;

/*
| Encuestas de satisfacción (paso 6). Imprimir y grabar exigen la opción en el centro activo
| (`encuestas.activas`); la gestión, algún centro que gestionar. Cada acción vuelve a autorizar en
| su servicio. No hay ninguna ruta de respuestas (RN-05).
*/

Route::middleware(['web', 'auth', 'tiene.rol'])->prefix('encuestas')->name('encuestas.')->group(function (): void {
    Route::middleware('encuestas.activas')->group(function (): void {
        Route::get('/imprimir', ImprimirEncuestasPage::class)->name('imprimir');
        Route::get('/grabar', GrabarEncuestaPage::class)->name('grabar');
    });
    Route::get('/gestion', GestionRecogidaPage::class)->middleware('can:encuestas-gestion-usar')->name('gestion');
});
