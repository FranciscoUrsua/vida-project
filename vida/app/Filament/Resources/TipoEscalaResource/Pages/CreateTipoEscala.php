<?php

namespace App\Filament\Resources\TipoEscalaResource\Pages;

use App\Filament\Resources\TipoEscalaResource;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateTipoEscala extends CreateRecord
{
    protected static string $resource = TipoEscalaResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // El Builder `schema` ya entrega las secciones; antes se leía un campo inexistente y el schema se vaciaba
        $data['schema'] = TipoEscalaResource::schemaDesdeFormulario($data['schema'] ?? []);
        $data['rangos_interpretacion'] = TipoEscalaResource::rangosDesdeFormulario($data);

        unset($data['rangos'], $data['nota_interpretacion'], $data['interpretacion_secciones']);

        return $data;
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation($data);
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
