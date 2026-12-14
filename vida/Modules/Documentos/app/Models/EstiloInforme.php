<?php

namespace Modules\Documentos\Models;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Estilo formal de los informes generados por una UO.
 *
 * Los campos se heredan campo a campo por proximidad ascendente en la jerarquía
 * de UOs: para cada campo, se usa el valor definido en la UO más cercana al autor
 * que lo tenga establecido. La resolución la realiza ResolverEstiloInforme.
 *
 * Una UO tiene como máximo un EstiloInforme (unique sobre unidad_organizativa_id).
 *
 * @property int $id
 * @property int $unidad_organizativa_id
 * @property string|null $logo_cabecera
 * @property string|null $nombre_unidad_cabecera
 * @property string|null $direccion_cabecera
 * @property string|null $telefono_cabecera
 * @property string|null $html_pie
 * @property int $creado_por
 */
class EstiloInforme extends Model
{
    protected $table = 'estilos_informe';

    protected $guarded = [];

    /**
     * Marcador que el supervisor puede insertar en `html_pie` para que
     * ServicioGeneracionPDF dibuje el número de página real en cada página
     * del PDF. dompdf no sustituye texto en el flujo del documento por
     * página, así que el marcador se retira del HTML y el número se pinta
     * aparte sobre el lienzo (Canvas::page_text).
     */
    public const MARCADOR_NUMERO_PAGINA = '{{ numero_pagina }}';

    /**
     * Retira el marcador del pie de un estilo resuelto y dice si lo llevaba: quien genera el PDF
     * dibuja entonces el número aparte, o usa el suyo (el documento del plan).
     *
     * @param array<string, mixed> $estilo
     *
     * @return array{0: array<string, mixed>, 1: bool}
     */
    public static function separarNumeroPagina(array $estilo): array
    {
        $pie = (string) ($estilo['html_pie'] ?? '');

        if (! str_contains($pie, self::MARCADOR_NUMERO_PAGINA)) {
            return [$estilo, false];
        }

        $estilo['html_pie'] = trim(str_replace(self::MARCADOR_NUMERO_PAGINA, '', $pie));

        return [$estilo, true];
    }

    /** @return BelongsTo<UnidadOrganizativa, $this> */
    public function unidadOrganizativa(): BelongsTo
    {
        return $this->belongsTo(UnidadOrganizativa::class, 'unidad_organizativa_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por');
    }
}
