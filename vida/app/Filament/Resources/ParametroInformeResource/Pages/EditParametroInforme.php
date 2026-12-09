<?php

namespace App\Filament\Resources\ParametroInformeResource\Pages;

use App\Filament\Resources\ParametroInformeResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditParametroInforme extends EditRecord
{
    protected static string $resource = ParametroInformeResource::class;

    /** @return array<int, DeleteAction> */
    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
