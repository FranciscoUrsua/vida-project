<?php

use Illuminate\Support\Facades\Route;
use Modules\Consentimientos\Livewire\PendientesPage;
use Modules\Consentimientos\Models\Consentimiento;

// Pendientes de firma y de revisión de los centros y servicios del usuario (paso 7.4). La pantalla
// vuelve a autorizar y filtra cada fila por ConsentimientoPolicy::view.
Route::middleware(['web', 'auth', 'tiene.rol', 'can:verPendientes,'.Consentimiento::class])
    ->prefix('consentimientos')->name('consentimientos.')->group(function (): void {
        Route::get('/pendientes', PendientesPage::class)->name('pendientes');
    });
