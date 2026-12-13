<?php

namespace App\Filament\Resources\TipoEscalaResource\Pages;

use App\Filament\Resources\TipoEscalaResource;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

class EditTipoEscala extends EditRecord
{
    protected static string $resource = TipoEscalaResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, ...TipoEscalaResource::formularioDesdeRangos($data['rangos_interpretacion'] ?? [])];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        // El Builder `schema` ya entrega las secciones; antes se leía un campo inexistente y el schema se vaciaba
        $data['schema'] = TipoEscalaResource::schemaDesdeFormulario($data['schema'] ?? []);
        $data['rangos_interpretacion'] = TipoEscalaResource::rangosDesdeFormulario($data);

        unset($data['rangos'], $data['nota_interpretacion'], $data['interpretacion_secciones']);

        return $data;
    }

    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, $data);
        } catch (\InvalidArgumentException $e) {
            Notification::make()
                ->danger()
                ->title('Error en los datos de la escala')
                ->body($e->getMessage())
                ->persistent()
                ->send();

            $this->halt();
            throw new \LogicException('unreachable');
        }
    }
}
