<?php

namespace App\Filament\Resources\RequisitoAccionResource\Pages;

use App\Filament\Resources\RequisitoAccionResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRequisitosAccion extends ListRecords
{
    protected static string $resource = RequisitoAccionResource::class;

    /** @return array<int, CreateAction> */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
