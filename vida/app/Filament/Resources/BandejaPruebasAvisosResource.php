<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BandejaPruebasAvisosResource\Pages;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;

/**
 * Bandeja de pruebas de los avisos (P9b del cierre de la 1.0): lo que se habría enviado por SMS o
 * WhatsApp, que en la 1.0 son simulados. Solo lectura y solo `adm_sistema`; los enlaces con token
 * se enseñan enmascarados.
 */
class BandejaPruebasAvisosResource extends Resource
{
    protected static ?string $model = EnvioAviso::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-inbox-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Sistema';

    protected static ?string $navigationLabel = 'Bandeja de pruebas de avisos';

    protected static ?string $modelLabel = 'aviso simulado';

    protected static ?string $pluralModelLabel = 'Bandeja de pruebas de avisos';

    protected static ?string $slug = 'bandeja-pruebas-avisos';

    protected static ?int $navigationSort = 6;

    /**
     * @return Builder<Model>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('estado', EstadoEnvio::Simulado->value)->with('usuario');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Fecha')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
                Tables\Columns\TextColumn::make('canal')
                    ->label('Canal')
                    ->formatStateUsing(fn (?CanalAviso $state): string => $state?->label() ?? '—'),
                Tables\Columns\TextColumn::make('destinatario')
                    ->label('Destinatario')
                    ->state(fn (EnvioAviso $record): string => $record->usuario->name ?? $record->referencia ?? '—'),
                Tables\Columns\TextColumn::make('tipo')
                    ->label('Aviso'),
                Tables\Columns\TextColumn::make('texto')
                    ->label('Texto que se habría enviado')
                    ->state(fn (EnvioAviso $record): string => $record->textoVisible() ?? '—')
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('canal')
                    ->label('Canal')
                    ->options([CanalAviso::Sms->value => CanalAviso::Sms->label(), CanalAviso::Whatsapp->value => CanalAviso::Whatsapp->label()]),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([])
            ->bulkActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBandejaPruebasAvisos::route('/'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->user()?->can('configuracion.acceder') ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }
}
