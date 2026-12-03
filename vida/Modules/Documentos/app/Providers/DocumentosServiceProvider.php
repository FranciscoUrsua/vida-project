<?php

namespace Modules\Documentos\Providers;

use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Modules\Documentos\Console\LimpiarHuerfanosCommand;
use Modules\Documentos\Console\ProponerDestruccionCommand;
use Modules\Documentos\Console\RotarClaveMaestraCommand;
use Modules\Documentos\Console\VerificarIntegridadCommand;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Modules\Documentos\Contracts\ConversorPdf;
use Modules\Documentos\Contracts\EscanerAntivirus;
use Modules\Documentos\Contracts\ProveedorClavesMaestras;
use Modules\Documentos\Exceptions\ConfiguracionDocumentosException;
use Modules\Documentos\Http\Livewire\DocumentosCiudadano;
use Modules\Documentos\Http\Livewire\InformesHistorial;
use Modules\Documentos\Http\Livewire\NuevoInformeWizard;
use Modules\Documentos\Http\Livewire\PisoFirmadoUpload;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Models\EstiloInforme;
use Modules\Documentos\Models\Informe;
use Modules\Documentos\Models\PisoFirmado;
use Modules\Documentos\Models\PropuestaEliminacion;
use Modules\Documentos\Observers\EstiloInformeObserver;
use Modules\Documentos\Policies\DocumentoPolicy;
use Modules\Documentos\Policies\InformePolicy;
use Modules\Documentos\Policies\PisoFirmadoPolicy;
use Modules\Documentos\Policies\PropuestaEliminacionPolicy;
use Modules\Documentos\Services\Almacenamiento\AlmacenFlysystem;
use Modules\Documentos\Services\Almacenamiento\ProveedorClavesLocal;
use Modules\Documentos\Services\CicloVidaDocumentoService;
use Modules\Documentos\Services\Ingesta\ConversorPdfLocal;
use Modules\Documentos\Services\Ingesta\EscanerAntivirusFake;
use Modules\Documentos\Services\Ingesta\EscanerClamAv;
use Modules\Documentos\Services\ResolverEstiloInforme;

/**
 * Provider del módulo Documentos.
 *
 * Registra migraciones, configuración, servicios y observers del módulo.
 */
class DocumentosServiceProvider extends ServiceProvider
{
    protected string $moduleName = 'Documentos';

    /**
     * Registra configuración y servicios del módulo.
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../../config/documentos.php',
            'documentos'
        );

        $this->app->singleton(ResolverEstiloInforme::class);

        $this->app->singleton(AlmacenDocumentos::class, AlmacenFlysystem::class);
        // Sin singleton: la clave maestra se valida en cada resolución, así una
        // configuración ausente falla en el primer uso y no queda cacheada.
        $this->app->bind(ProveedorClavesMaestras::class, ProveedorClavesLocal::class);

        $this->app->singleton(ConversorPdf::class, ConversorPdfLocal::class);
        $this->app->singleton(EscanerAntivirus::class, fn (): EscanerAntivirus => $this->escanerAntivirus());
    }

    /**
     * Escáner antivirus según configuración.
     *
     * El simulado solo se admite en tests: en cualquier otro entorno dejaría entrar
     * ficheros sin analizar, así que la custodia se niega a funcionar.
     *
     *
     * @return EscanerAntivirus
     *
     * @throws ConfiguracionDocumentosException
     */
    private function escanerAntivirus(): EscanerAntivirus
    {
        return match (config('documentos.antivirus')) {
            'clamav' => new EscanerClamAv,
            'fake' => $this->app->environment('testing')
                ? new EscanerAntivirusFake
                : throw new ConfiguracionDocumentosException('DOCUMENTOS_ANTIVIRUS=fake solo se admite en tests.'),
            default => throw new ConfiguracionDocumentosException('DOCUMENTOS_ANTIVIRUS debe ser «clamav».'),
        };
    }

    /**
     * Arranca el módulo Documentos: migraciones, observers, baja de ciudadano, vistas, rutas, Livewire y comandos.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->loadMigrationsFrom(module_path($this->moduleName, 'database/migrations'));

        EstiloInforme::observe(EstiloInformeObserver::class);

        Gate::policy(Documento::class, DocumentoPolicy::class);
        Gate::policy(Informe::class, InformePolicy::class);
        Gate::policy(PisoFirmado::class, PisoFirmadoPolicy::class);
        Gate::policy(PropuestaEliminacion::class, PropuestaEliminacionPolicy::class);

        // Baja de ciudadano (soft delete, CiudadanoService::eliminar): sus vínculos se
        // desactivan; los documentos siguen existiendo para las demás personas.
        Ciudadano::deleted(fn (Ciudadano $ciudadano) => app(CicloVidaDocumentoService::class)
            ->desvincularEntidad($ciudadano, auth()->user() instanceof User ? auth()->user() : null));

        $this->loadViewsFrom(module_path($this->moduleName, 'resources/views'), 'documentos');

        $this->loadRoutesFrom(module_path($this->moduleName, 'routes/web.php'));

        Livewire::component('documentos.documentos-ciudadano', DocumentosCiudadano::class);
        Livewire::component('documentos.nuevo-informe-wizard', NuevoInformeWizard::class);
        Livewire::component('documentos.informes-historial', InformesHistorial::class);
        Livewire::component('documentos.piso-firmado-upload', PisoFirmadoUpload::class);

        // Livewire limita por defecto las subidas temporales a 12 MB, menos que el máximo de
        // un tipo documental (20 MB). La validación de cada formulario sigue aplicándose.
        config(['livewire.temporary_file_upload.rules' => ['required', 'file', 'max:'.config('documentos.max_subida_kb')]]);

        if ($this->app->runningInConsole()) {
            $this->commands([
                VerificarIntegridadCommand::class,
                LimpiarHuerfanosCommand::class,
                ProponerDestruccionCommand::class,
                RotarClaveMaestraCommand::class,
            ]);
        }
    }
}
