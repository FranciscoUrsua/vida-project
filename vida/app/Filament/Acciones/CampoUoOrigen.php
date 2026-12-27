<?php

namespace App\Filament\Acciones;

use App\Models\User;
use Filament\Forms\Components\Select;
use Modules\Usuarios\Services\SolicitudesAprobacion;

/**
 * UO desde la que se asigna (§2.8). Solo se pregunta a quien está adscrito a varias; las opciones
 * son sus adscripciones y `SolicitudesAprobacion` lo vuelve a comprobar.
 */
final class CampoUoOrigen
{
    public static function make(): Select
    {
        return Select::make('uo_origen_id')
            ->label('Unidad desde la que asignas')
            ->options(fn (): array => self::origenes())
            ->required()
            ->visible(fn (): bool => self::hayQueElegir())
            ->helperText('Determina quién tiene que aprobar los roles y las adscripciones con aprobación previa.');
    }

    public static function hayQueElegir(): bool
    {
        return count(self::origenes()) > 1;
    }

    /** @param array<string, mixed> $datos */
    public static function valor(array $datos): ?int
    {
        return filled($datos['uo_origen_id'] ?? null) ? (int) $datos['uo_origen_id'] : null;
    }

    /** @return array<int, string> */
    private static function origenes(): array
    {
        $autor = auth()->user();

        return $autor instanceof User ? app(SolicitudesAprobacion::class)->origenesDe($autor) : [];
    }
}
