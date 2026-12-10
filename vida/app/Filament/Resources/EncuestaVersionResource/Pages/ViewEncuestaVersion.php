<?php

namespace App\Filament\Resources\EncuestaVersionResource\Pages;

use App\Filament\Resources\EncuestaVersionResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;
use Modules\Encuestas\Models\EncuestaVersion;

/** Versión publicada o retirada: solo lectura (RN-02). */
class ViewEncuestaVersion extends ViewRecord
{
    protected static string $resource = EncuestaVersionResource::class;

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            EncuestaVersionResource::accionPrevisualizar(),
            Action::make('copiar')
                ->label('Copiar como borrador')
                ->icon('heroicon-o-document-duplicate')
                ->visible(fn (): bool => EncuestaVersionResource::canCreate())
                ->action(fn (EncuestaVersion $record) => EncuestaVersionResource::crearBorrador($record)),
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var EncuestaVersion $version */
        $version = $this->getRecord();

        return EncuestaVersionResource::datosFormulario($version);
    }
}
