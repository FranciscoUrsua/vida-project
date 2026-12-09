<?php

namespace App\Filament\Resources\TipoSlotResource\Pages;

use App\Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\TipoSlotResource;
use Filament\Actions;

class ListTiposSlot extends ListRecords
{
    protected static string $resource = TipoSlotResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
