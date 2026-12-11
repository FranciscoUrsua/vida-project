<?php

namespace App\Filament\Resources\RequisitoAccionResource\Pages;

use App\Filament\Resources\RequisitoAccionResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class CreateRequisitoAccion extends CreateRecord
{
    protected static string $resource = RequisitoAccionResource::class;

    /** @param array<string, mixed> $data */
    protected function handleRecordCreation(array $data): Model
    {
        try {
            return parent::handleRecordCreation(EditRequisitoAccion::normalizar($data));
        } catch (DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw new Halt;
        }
    }
}
