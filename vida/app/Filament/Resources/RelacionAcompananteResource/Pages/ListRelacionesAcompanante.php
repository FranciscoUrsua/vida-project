<?php

namespace App\Filament\Resources\RelacionAcompananteResource\Pages;

use App\Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\RelacionAcompananteResource;
use Filament\Actions\CreateAction;

class ListRelacionesAcompanante extends ListRecords
{
    protected static string $resource = RelacionAcompananteResource::class;

    /** @return array<CreateAction> */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
