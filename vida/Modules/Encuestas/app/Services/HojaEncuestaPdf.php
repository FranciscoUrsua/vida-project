<?php

namespace Modules\Encuestas\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Modules\Encuestas\Models\EncuestaVersion;

/**
 * Hoja impresa de la encuesta (paso 4.2): una página por folio, legible en blanco y negro, letra de
 * 12 pt como mínimo, sin QR ni enlaces (§2.2 del diseño). La usan la impresión y la previsualización.
 */
class HojaEncuestaPdf
{
    public const FOLIO_MUESTRA = 'MUES-TRA0-0';

    /**
     * @param list<string> $folios Folios ya formateados (`XXXX-XXXX-X`), uno por hoja.
     *
     * @return string Contenido del PDF.
     */
    public function generar(EncuestaVersion $version, string $centro, ?string $contexto, array $folios): string
    {
        return Pdf::loadView('encuestas::pdf.hoja', [
            'preguntas' => $version->preguntas()->get(),
            'centro' => $centro,
            'contexto' => $contexto,
            'folios' => $folios,
        ])->setPaper('a4')->output();
    }

    /** Hoja de muestra de una versión para adm_sistema, con el folio de muestra. */
    public function muestra(EncuestaVersion $version): string
    {
        return $this->generar($version, 'Nombre del centro', 'Prestación o actividad (si se indica al imprimir)', [self::FOLIO_MUESTRA]);
    }
}
