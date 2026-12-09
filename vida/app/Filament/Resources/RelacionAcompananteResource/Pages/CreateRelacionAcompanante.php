<?php

namespace App\Filament\Resources\RelacionAcompananteResource\Pages;

use App\Filament\Resources\RelacionAcompananteResource;
use Filament\Resources\Pages\CreateRecord;

class CreateRelacionAcompanante extends CreateRecord
{
    protected static string $resource = RelacionAcompananteResource::class;

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['grupo' => RelacionAcompananteResource::GRUPO];
    }
}
