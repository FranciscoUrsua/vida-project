<?php

namespace Modules\Consentimientos\Providers;

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Consentimientos\Console\MantenimientoConsentimientos;
use Modules\Consentimientos\Livewire\ConsentimientosPersona;
use Modules\Consentimientos\Livewire\GenerarConsentimiento;
use Modules\Consentimientos\Livewire\PendientesPage;
use Modules\Consentimientos\Livewire\RegistrarFirmado;
use Modules\Consentimientos\Livewire\RequisitosPersonaCard;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\DocumentoConsentimiento;
use Modules\Consentimientos\Models\ReglaOtorgamiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Consentimientos\Models\ViaOtorgamiento;
use Modules\Consentimientos\Policies\ConsentimientoPolicy;
use Modules\Consentimientos\Policies\TipoConsentimientoPolicy;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Support\EscaneoReservado;
use Modules\Consentimientos\Support\TiposConsentimientoDePeticion;
use Modules\Documentos\Policies\DocumentoPolicy;
use Modules\Requisitos\Services\RegistroTiposRequisito;

class ConsentimientosServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Consentimientos';

    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));
        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'consentimientos');
        $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));

        Gate::policy(TipoConsentimiento::class, TipoConsentimientoPolicy::class);
        Gate::policy(Consentimiento::class, ConsentimientoPolicy::class);

        $this->app->make(RegistroTiposRequisito::class)->registrar($this->app->make(VerificadorConsentimiento::class));
        $this->app->scoped(TiposConsentimientoDePeticion::class);
        foreach ([TipoConsentimiento::class, VersionConsentimiento::class, ReglaOtorgamiento::class, ViaOtorgamiento::class] as $modelo) {
            $modelo::saved(fn () => $this->app->make(TiposConsentimientoDePeticion::class)->olvidar());
            $modelo::deleted(fn () => $this->app->make(TiposConsentimientoDePeticion::class)->olvidar());
        }
        $this->app->scoped(EscaneoReservado::class);
        $this->app->tag([EscaneoReservado::class], DocumentoPolicy::ETIQUETA_RESTRICCIONES);
        foreach ([Consentimiento::class, DocumentoConsentimiento::class] as $modelo) {
            $modelo::saved(fn () => $this->app->make(EscaneoReservado::class)->olvidar());
            $modelo::deleted(fn () => $this->app->make(EscaneoReservado::class)->olvidar());
        }

        Livewire::component('consentimientos.consentimientos-persona', ConsentimientosPersona::class);
        Livewire::component('consentimientos.pendientes-page', PendientesPage::class);
        Livewire::component('consentimientos.requisitos-persona-card', RequisitosPersonaCard::class);
        Livewire::component('consentimientos.generar-consentimiento', GenerarConsentimiento::class);
        Livewire::component('consentimientos.registrar-firmado', RegistrarFirmado::class);

        if ($this->app->runningInConsole()) {
            $this->commands([MantenimientoConsentimientos::class]);
        }
    }
}
