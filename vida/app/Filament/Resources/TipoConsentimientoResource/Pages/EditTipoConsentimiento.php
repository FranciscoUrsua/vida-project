<?php

namespace App\Filament\Resources\TipoConsentimientoResource\Pages;

use App\Filament\Resources\TipoConsentimientoResource;
use DomainException;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;
use Modules\Consentimientos\Models\TipoConsentimiento;

/** Edición del tipo, sus reglas y vías en una transacción. Con registros, se desactiva en vez de borrarse. */
class EditTipoConsentimiento extends EditRecord
{
    protected static string $resource = TipoConsentimientoResource::class;

    protected ?bool $hasDatabaseTransactions = true;

    public function save(bool $shouldRedirect = true, bool $shouldSendSavedNotification = true): void
    {
        try {
            parent::save($shouldRedirect, $shouldSendSavedNotification);
        } catch (DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();
        }
    }

    /** @return array<int, DeleteAction> */
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var TipoConsentimiento $tipo */
        $tipo = $this->getRecord();
        $data['propietario'] = TipoConsentimientoResource::claveDePropietario($tipo);
        $data['vigencia_modo'] = match (true) {
            $tipo->vigencia_hasta_cierre_hs => TipoConsentimientoResource::VIGENCIA_CIERRE_HS,
            $tipo->vigencia_meses !== null => TipoConsentimientoResource::VIGENCIA_MESES,
            default => TipoConsentimientoResource::VIGENCIA_INDEFINIDA,
        };

        return $data;
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        $propietario = TipoConsentimientoResource::propietarioDesdeClave($data['propietario'] ?? null);
        $datos = TipoConsentimientoResource::datosDelModelo($data);
        if ($propietario !== null) {
            $datos['propietario_type'] = $propietario->getMorphClass();
            $datos['propietario_id'] = $propietario->getKey();
        }

        $record->update($datos);

        return $record;
    }
}
