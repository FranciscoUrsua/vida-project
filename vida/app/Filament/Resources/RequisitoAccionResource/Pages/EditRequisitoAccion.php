<?php

namespace App\Filament\Resources\RequisitoAccionResource\Pages;

use App\Filament\Resources\RequisitoAccionResource;
use DomainException;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

class EditRequisitoAccion extends EditRecord
{
    protected static string $resource = RequisitoAccionResource::class;

    /**
     * Quita del formulario lo que no aplica: el id de un ámbito global y la condición vacía.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public static function normalizar(array $data): array
    {
        if (($data['ambito_tipo'] ?? null) === 'global') {
            $data['ambito_id'] = null;
        }

        $condicion = array_filter((array) ($data['condicion'] ?? []), fn ($v) => $v !== null && $v !== '');
        $data['condicion'] = isset($condicion['tipo']) ? $condicion : null;
        $data['parametros'] = (array) ($data['parametros'] ?? []);

        return $data;
    }

    /** @param array<string, mixed> $data */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        try {
            return parent::handleRecordUpdate($record, static::normalizar($data));
        } catch (DomainException $e) {
            Notification::make()->danger()->title($e->getMessage())->send();

            throw new Halt;
        }
    }
}
