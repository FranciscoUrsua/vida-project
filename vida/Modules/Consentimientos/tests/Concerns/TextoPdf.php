<?php

namespace Modules\Consentimientos\Tests\Concerns;

/** Texto de un PDF página a página, con pdftotext (poppler-utils, como en los tests de Encuestas). */
trait TextoPdf
{
    /** @return list<string> */
    protected function paginasPdf(string $pdf, string $modo = '-layout'): array
    {
        $ruta = tempnam(sys_get_temp_dir(), 'consentimiento');
        file_put_contents($ruta, $pdf);
        $texto = (string) shell_exec('pdftotext -enc UTF-8 '.$modo.' '.escapeshellarg($ruta).' -');
        unlink($ruta);

        return array_values(array_filter(explode("\f", $texto), fn (string $pagina) => trim($pagina) !== ''));
    }

    /**
     * Páginas sin espacios ni saltos, en el orden en que se dibujaron: el texto girado de una marca de
     * agua sale letra a letra.
     *
     * @return list<string>
     */
    protected function paginasPdfSinEspacios(string $pdf): array
    {
        return array_map(fn (string $pagina) => (string) preg_replace('/\s+/u', '', $pagina), $this->paginasPdf($pdf, '-raw'));
    }
}
