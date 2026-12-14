<?php

namespace Modules\Consentimientos\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Consentimientos\Support\DatosHoja;
use Modules\Documentos\Services\ResolverEstiloInforme;
use Modules\Organizacion\Models\Configuracion;
use Modules\Organizacion\Services\IdentidadMunicipio;

/**
 * Hoja impresa de un consentimiento (§6.1 del diseño): cabecera con el centro o servicio propietario
 * y el estilo de su UO (RN-17), texto de la versión con los datos, una casilla por apartado y un
 * bloque de firma por hueco. Sin firma del profesional, sin QR ni enlaces; legible en blanco y negro.
 *
 * La marca BORRADOR depende solo de la versión (RN-18): no hay parámetro para quitarla.
 */
class HojaConsentimientoPdf
{
    public const MARCA_AGUA = 'BORRADOR';

    public const BANDA_BORRADOR = 'BORRADOR — texto pendiente de validación';

    public const CODIGO_MUESTRA = 'MUES-TRA0-0';

    /** Merge tags que sabe rellenar (sin llaves); el validador de paquetes municipales rechaza los demás. */
    public const ETIQUETAS = ['titular_nombre', 'otorgante_nombre', 'propietario', 'fecha', 'municipio', 'entidad'];

    public function __construct(
        private readonly ResolverEstiloInforme $estilos,
        private readonly IdentidadMunicipio $identidad,
    ) {}

    /** @return string Contenido del PDF. */
    public function generar(VersionConsentimiento $version, DatosHoja $datos): string
    {
        $tipo = $version->tipo;
        $borrador = ! $version->validada;

        $estilo = $this->estilos->resolver($tipo->propietario->unidad_organizativa_id);
        $estilo['logo_cabecera'] = Configuracion::logoPathAbsoluto();

        $pdf = Pdf::loadView('consentimientos::pdf.hoja', [
            'tipo' => $tipo,
            'propietario' => $tipo->nombrePropietario(),
            'estilo' => $estilo,
            'texto' => $this->rellenar($version->texto, $tipo, $datos),
            'apartados' => $version->apartados,
            'datos' => $datos,
            'borrador' => $borrador ? self::BANDA_BORRADOR : null,
        ])->setPaper('a4');

        $this->marcar($pdf, $borrador);

        return $pdf->output();
    }

    /**
     * Hoja de muestra para adm_sistema: titulares y firmantes de ejemplo, con un bloque de firma por
     * cada otorgante que pueden pedir las reglas del tipo (sin repetir).
     */
    public function muestra(VersionConsentimiento $version): string
    {
        $firmas = [];
        foreach ($version->tipo->reglas as $regla) {
            $firmas[$regla->otorgante->value] = ['rol' => $regla->otorgante->etiqueta(), 'nombre' => 'Nombre Apellido Apellido', 'documento' => '00000000T', 'relacion' => null];
            if ($regla->firma_persona) {
                $firmas['persona'] = ['rol' => 'La propia persona', 'nombre' => 'Nombre de la persona', 'documento' => '00000001R', 'relacion' => null];
            }
        }

        return $this->generar($version, new DatosHoja(
            titulares: [['nombre' => 'Nombre de la persona', 'documento' => '00000001R']],
            firmas: array_values($firmas) ?: [['rol' => 'Firma', 'nombre' => null, 'documento' => null, 'relacion' => null]],
            codigoHoja: self::CODIGO_MUESTRA,
            fecha: now()->format('d/m/Y'),
        ));
    }

    /**
     * Merge tags del texto; el texto es plano y se escapa en la vista. Sin municipio o entidad
     * configurados queda el hueco, no la etiqueta.
     */
    private function rellenar(string $texto, TipoConsentimiento $tipo, DatosHoja $datos): string
    {
        $nombres = fn (array $lista) => implode(', ', array_filter(array_map(fn (array $p) => $p['nombre'] ?? null, $lista))) ?: '__________';

        return strtr($texto, [
            '{{titular_nombre}}' => $nombres($datos->titulares),
            '{{otorgante_nombre}}' => $nombres($datos->firmas),
            '{{propietario}}' => $tipo->nombrePropietario(),
            '{{fecha}}' => $datos->fecha,
            '{{municipio}}' => $this->identidad->municipio(),
            '{{entidad}}' => $this->identidad->entidad(),
        ]);
    }

    /** Marca de agua diagonal en todas las páginas (RN-18), dibujada tras renderizar. */
    private function marcar(PdfDocument $pdf, bool $borrador): void
    {
        $pdf->render();

        if (! $borrador) {
            return;
        }

        $dompdf = $pdf->getDomPDF();
        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('DejaVu Sans', 'bold');
        $canvas->page_text($canvas->get_width() / 2 - 170, $canvas->get_height() / 2 + 120, self::MARCA_AGUA, $font, 72, [0.82, 0.82, 0.82], 0, 0, -45);
    }
}
