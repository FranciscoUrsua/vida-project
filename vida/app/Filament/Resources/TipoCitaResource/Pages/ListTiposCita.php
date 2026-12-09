<?php

namespace App\Filament\Resources\TipoCitaResource\Pages;

use App\Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\TipoCitaResource;
use Filament\Actions\CreateAction;

class ListTiposCita extends ListRecords
{
    protected static string $resource = TipoCitaResource::class;

    /** @return array<CreateAction> */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
