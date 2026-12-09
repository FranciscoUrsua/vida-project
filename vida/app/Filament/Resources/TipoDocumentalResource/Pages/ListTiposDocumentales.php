<?php

namespace App\Filament\Resources\TipoDocumentalResource\Pages;

use App\Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\TipoDocumentalResource;
use Filament\Actions\CreateAction;

class ListTiposDocumentales extends ListRecords
{
    protected static string $resource = TipoDocumentalResource::class;

    /** @return array<CreateAction> */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
