<?php

namespace App\Filament\Resources\ParametroInformeResource\Pages;

use App\Filament\Resources\Pages\ListRecords;
use App\Filament\Resources\ParametroInformeResource;
use Filament\Actions\CreateAction;

class ListParametrosInforme extends ListRecords
{
    protected static string $resource = ParametroInformeResource::class;

    /** @return array<int, CreateAction> */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
