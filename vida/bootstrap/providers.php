<?php

use App\Providers\AppServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\GeocodificacionServiceProvider;
use Modules\Agenda\Providers\AgendaServiceProvider;
use Modules\Atencion\Providers\AtencionServiceProvider;
use Modules\Centro\Providers\CentroServiceProvider;
use Modules\Ciudadania\Providers\CiudadaniaServiceProvider;
use Modules\Comunicaciones\Providers\ComunicacionesServiceProvider;
use Modules\Comunitaria\Providers\ComunitariaServiceProvider;
use Modules\Documentos\Providers\DocumentosServiceProvider;
use Modules\Encuestas\Providers\EncuestasServiceProvider;
use Modules\Escalas\Providers\EscalasServiceProvider;
use Modules\Intervencion\Providers\IntervencionServiceProvider;
use Modules\Mensajes\Providers\MensajesServiceProvider;
use Modules\Organizacion\Providers\OrganizacionServiceProvider;
use Modules\Prestaciones\Providers\PrestacionesServiceProvider;
use Modules\Requisitos\Providers\RequisitosServiceProvider;
use Modules\Consentimientos\Providers\ConsentimientosServiceProvider;
use Modules\Supervision\Providers\SupervisionServiceProvider;
use Modules\Usuarios\Providers\UsuariosServiceProvider;

return [
    AppServiceProvider::class,
    AdminPanelProvider::class,
    OrganizacionServiceProvider::class,
    UsuariosServiceProvider::class,
    CentroServiceProvider::class,
    PrestacionesServiceProvider::class,
    MensajesServiceProvider::class,
    ComunicacionesServiceProvider::class,
    AgendaServiceProvider::class,
    DocumentosServiceProvider::class,
    CiudadaniaServiceProvider::class,
    IntervencionServiceProvider::class,
    SupervisionServiceProvider::class,
    AtencionServiceProvider::class,
    EscalasServiceProvider::class,
    ComunitariaServiceProvider::class,
    EncuestasServiceProvider::class,
    RequisitosServiceProvider::class,
    ConsentimientosServiceProvider::class,
    GeocodificacionServiceProvider::class,
];
