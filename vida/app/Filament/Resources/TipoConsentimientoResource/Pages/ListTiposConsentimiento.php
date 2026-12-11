<?php

namespace App\Filament\Resources\TipoConsentimientoResource\Pages;

use App\Filament\Resources\TipoConsentimientoResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListTiposConsentimiento extends ListRecords
{
    protected static string $resource = TipoConsentimientoResource::class;

    /** @return array<int, CreateAction> */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
