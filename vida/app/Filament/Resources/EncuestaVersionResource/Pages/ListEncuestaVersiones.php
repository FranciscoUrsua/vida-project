<?php

namespace App\Filament\Resources\EncuestaVersionResource\Pages;

use App\Filament\Resources\EncuestaVersionResource;
use App\Filament\Resources\Pages\ListRecords;
use Filament\Actions\Action;

class ListEncuestaVersiones extends ListRecords
{
    protected static string $resource = EncuestaVersionResource::class;

    /** @return array<int, Action> */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('nuevoBorrador')
                ->label('Nuevo borrador en blanco')
                ->icon('heroicon-o-plus')
                ->visible(fn (): bool => EncuestaVersionResource::canCreate())
                ->action(fn () => EncuestaVersionResource::crearBorrador(null)),
        ];
    }
}
