<?php

namespace App\Filament\Resources\TipoConsentimientoResource\Pages;

use App\Filament\Resources\TipoConsentimientoResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;

/**
 * Alta del tipo por el servicio del catálogo (crea su tipo documental). Tipo, reglas y vías van en
 * una transacción: si una regla no se admite, no queda nada.
 */
class CreateTipoConsentimiento extends CreateRecord
{
    protected static string $resource = TipoConsentimientoResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    public function create(bool $another = false): void
    {
        try {
            parent::create($another);
        } catch (DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        $propietario = TipoConsentimientoResource::propietarioDesdeClave($data['propietario'] ?? null);
        if ($propietario === null) {
            Notification::make()->danger()->title('Elige el centro o servicio propietario.')->send();

            throw (new Halt)->rollBackDatabaseTransaction();
        }

        return app(CatalogoConsentimientosService::class)->crearTipo($propietario, TipoConsentimientoResource::datosDelModelo($data));
    }

    protected function getRedirectUrl(): string
    {
        return TipoConsentimientoResource::getUrl('edit', ['record' => $this->getRecord()]);
    }
}
