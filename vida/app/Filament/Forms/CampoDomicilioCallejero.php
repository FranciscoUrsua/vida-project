<?php

namespace App\Filament\Forms;

use App\Models\Callejero\CallejeroPortal;
use App\Models\Ciudadano;
use App\Services\Geocodificacion\Callejero\SeleccionDomicilio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Modules\Centro\Models\Centro;

/**
 * Campo de dirección con autocompletado sobre el callejero oficial de Madrid para los
 * formularios de Filament (fase 4 de low hanging fruit, punto 7). Es la versión de backoffice
 * del campo `ciudadania.domicilio-callejero` de la persona y usa el mismo servicio
 * (SeleccionDomicilio): se elige la vía (desde tres letras) y el número, o se escribe la
 * dirección a mano. Busca en la copia local del callejero; no envía nada fuera de VIDA.
 *
 * El estado vive bajo una clave propia del formulario (`domicilio` por defecto), con la forma
 * de SeleccionDomicilio más `cod_via`. La página lo rellena con estadoDesde() y, al guardar,
 * lo convierte en atributos de dirección con atributos(): un número elegido llega normalizado
 * con los códigos del callejero (origen `callejero`); el texto libre, con origen
 * `profesional`, para que lo intente el geocodificador (DireccionObserver).
 */
final class CampoDomicilioCallejero
{
    /**
     * Grupo de campos del domicilio.
     *
     * @param string $clave Clave del estado en el formulario.
     *
     * @return Group
     */
    public static function make(string $clave = 'domicilio'): Group
    {
        $seleccion = app(SeleccionDomicilio::class);
        $hayCallejero = $seleccion->hayCallejero();

        return Group::make([
            Toggle::make('manual')
                ->label('Escribir la dirección a mano')
                ->helperText('Para una dirección que no está en el callejero de Madrid.')
                ->visible($hayCallejero)
                ->live(),

            Select::make('cod_via')
                ->label('Vía')
                ->placeholder('Escribe al menos tres letras del nombre de la calle')
                ->searchable()
                ->getSearchResultsUsing(fn (string $search): array => collect($seleccion->buscarVias($search))
                    ->mapWithKeys(fn (array $via) => [$via['cod_via'] => $via['etiqueta'].($via['distritos'] !== '' ? " · {$via['distritos']}" : '')])
                    ->all())
                ->getOptionLabelUsing(fn (?string $value): ?string => self::etiquetaVia($value))
                ->live()
                ->afterStateUpdated(fn (Set $set) => $set('portal_id', null))
                ->visible(fn (Get $get): bool => $hayCallejero && ! $get('manual'))
                ->dehydrated(false),

            Select::make('portal_id')
                ->label('Número')
                ->searchable()
                ->options(fn (Get $get): array => self::numeros($get('cod_via')))
                ->getSearchResultsUsing(fn (string $search, Get $get): array => self::numeros($get('cod_via'), $search))
                ->getOptionLabelUsing(fn ($value): ?string => self::etiquetaNumero($value))
                ->visible(fn (Get $get): bool => $hayCallejero && ! $get('manual') && filled($get('cod_via'))),

            TextInput::make('texto')
                ->label('Dirección')
                ->maxLength(300)
                ->visible(fn (Get $get): bool => ! $hayCallejero || (bool) $get('manual')),
        ])
            ->statePath($clave)
            ->columns(2)
            ->columnSpanFull();
    }

    /**
     * Estado del campo a partir de la dirección guardada (el número elegido vuelve a aparecer
     * elegido, con su vía).
     *
     * @param Ciudadano|Centro|null $modelo
     *
     * @return array<string, mixed>
     */
    public static function estadoDesde(Ciudadano|Centro|null $modelo): array
    {
        $seleccion = app(SeleccionDomicilio::class);
        $estado = $modelo !== null ? $seleccion->desdeModelo($modelo) : $seleccion->vacio();
        $portal = ! empty($estado['portal_id']) ? CallejeroPortal::find((int) $estado['portal_id']) : null;

        return array_merge($estado, ['cod_via' => $portal?->cod_via]);
    }

    /**
     * Atributos de dirección que corresponden al estado del campo.
     *
     * @param array<string, mixed> $estado
     *
     * @return array<string, mixed>
     */
    public static function atributos(array $estado): array
    {
        return app(SeleccionDomicilio::class)->atributos(array_merge(app(SeleccionDomicilio::class)->vacio(), $estado));
    }

    /**
     * Números de la vía elegida, filtrados por lo que se escribe.
     *
     * @param string|null $codVia
     * @param string $texto
     *
     * @return array<int, string> Id del portal => etiqueta.
     */
    private static function numeros(?string $codVia, string $texto = ''): array
    {
        if (blank($codVia)) {
            return [];
        }

        return collect(app(SeleccionDomicilio::class)->numerosDeVia($codVia, $texto))
            ->mapWithKeys(fn (array $numero) => [$numero['id'] => $numero['etiqueta'].($numero['tipo'] !== null ? " ({$numero['tipo']})" : '')])
            ->all();
    }

    /**
     * Nombre de una vía a partir de su código.
     *
     * @param string|null $codVia
     *
     * @return string|null
     */
    private static function etiquetaVia(?string $codVia): ?string
    {
        $portal = blank($codVia) ? null : CallejeroPortal::where('cod_via', $codVia)->first();

        return $portal === null ? null : app(SeleccionDomicilio::class)->etiquetaVia($portal->clase_via, $portal->particula_via, $portal->nombre_via_mostrar);
    }

    /**
     * Etiqueta de un número elegido («15 · 28013»).
     *
     * @param int|string|null $portalId
     *
     * @return string|null
     */
    private static function etiquetaNumero(int|string|null $portalId): ?string
    {
        $portal = blank($portalId) ? null : CallejeroPortal::find((int) $portalId);

        return $portal === null ? null : trim($portal->numero.' '.($portal->calificador ?? '')).($portal->codigo_postal ? " · {$portal->codigo_postal}" : '');
    }
}
