<?php

use Illuminate\Support\Facades\Route;
use Modules\Documentos\Http\Controllers\DocumentoController;
use Modules\Documentos\Http\Controllers\InformePdfController;
use Modules\Documentos\Http\Livewire\NuevoInformeWizard;

/*
|--------------------------------------------------------------------------
| Rutas web del módulo Documentos
|--------------------------------------------------------------------------
|
| Únicas salidas de documentos custodiados, con sesión y firma temporal. El
| controlador autoriza (DocumentoPolicy), descifra en memoria, audita (ver o
| exportar) y entrega el PDF con un nombre genérico, nunca el original. Ninguna
| ruta sirve el disco de documentos.
|
*/

Route::middleware(['web', 'auth', 'signed'])->group(function (): void {
    Route::get('/documentos/{documento}/ver', [DocumentoController::class, 'ver'])->name('documentos.ver');
    Route::get('/documentos/{documento}/descargar', [DocumentoController::class, 'descargar'])->name('documentos.descargar');
});

/*
| Informes profesionales (fase 5). El PDF de un borrador (vista previa y PDF para
| firmar) solo para su autor: InformePdfController autoriza con InformePolicy y audita.
| El PDF firmado sale de la custodia (documentos.ver).
*/
Route::middleware(['web', 'auth'])->group(function (): void {
    Route::get('/informes/{informe}/vista-previa', [InformePdfController::class, 'vistaPrevia'])->name('documentos.informes.vista-previa');
    Route::get('/informes/{informe}/para-firmar', [InformePdfController::class, 'paraFirmar'])->name('documentos.informes.para-firmar');
});

// Asistente de informes en la interfaz operativa de Intervención (mismo grupo de middleware).
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:historia.acceder'])->prefix('intervencion')->name('intervencion.informes.')->group(function (): void {
    Route::get('/ciudadano/{historia}/informe/nuevo', NuevoInformeWizard::class)->name('nuevo');
    Route::get('/informe/{informe}', NuevoInformeWizard::class)->name('editar');
});

// El mismo asistente desde un encargo profesional (bloque E de 2026-11-encargo-actuaciones.md):
// autoriza por el encargo, no por la Historia Social, así que va con el permiso de «Mis derivaciones».
Route::middleware(['web', 'auth', 'tiene.rol', 'permission:derivacion.ver_asignadas'])->prefix('intervencion')->name('intervencion.encargos.informe.')->group(function (): void {
    Route::get('/encargos/{encargo}/informe/nuevo', NuevoInformeWizard::class)->whereNumber('encargo')->name('nuevo');
    Route::get('/encargos/{encargo}/informe/{informe}', NuevoInformeWizard::class)->whereNumber(['encargo', 'informe'])->name('editar');
});
