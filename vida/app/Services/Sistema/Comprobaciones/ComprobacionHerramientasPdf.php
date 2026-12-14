<?php

namespace App\Services\Sistema\Comprobaciones;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Throwable;

/**
 * qpdf y gs leen un PDF mínimo en la zona temporal de ingesta, con el mismo nombre que la
 * subida (`{uuid}/original`, sin extensión): es lo que rompen los perfiles de AppArmor (§14).
 */
final class ComprobacionHerramientasPdf implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        $directorio = rtrim((string) config('documentos.ingesta.directorio_temporal'), '/').'/vigilancia-'.Str::uuid();
        $ruta = $directorio.'/original';
        $errores = [];

        try {
            File::ensureDirectoryExists($directorio, 0700);
            File::put($ruta, $this->pdfMinimo());
            chmod($ruta, 0600);

            $pruebas = [
                'qpdf' => [(string) config('documentos.binarios.qpdf'), '--check', $ruta],
                'gs' => [(string) config('documentos.binarios.gs'), '-q', '-dNOPAUSE', '-dBATCH', '-dSAFER', '-sDEVICE=nullpage', $ruta],
            ];
            foreach ($pruebas as $nombre => $comando) {
                $resultado = Process::timeout(30)->run($comando);
                // qpdf devuelve 3 cuando termina con avisos: el fichero se ha leído.
                $correcto = $resultado->exitCode() === 0 || ($nombre === 'qpdf' && $resultado->exitCode() === 3);
                if (! $correcto) {
                    $errores[] = "{$nombre} (código {$resultado->exitCode()}): ".trim($resultado->errorOutput() ?: $resultado->output());
                }
            }
        } catch (Throwable $e) {
            $errores[] = 'No se ha podido preparar la prueba: '.$e->getMessage();
        } finally {
            File::deleteDirectory($directorio);
        }

        if ($errores === []) {
            return null;
        }

        return new FalloVigilancia(
            'herramientas_pdf',
            'qpdf o Ghostscript no pueden leer la zona temporal',
            'La prueba con un PDF mínimo en la zona temporal de ingesta ha fallado: '.implode(' · ', $errores).'. '
                .'Sin qpdf y gs no se pueden subir PDF. Revisar las reglas de AppArmor en /etc/apparmor.d/local/qpdf y gs '
                .'(decisiones-tecnicas.md §14), sobre todo tras un apt upgrade.',
        );
    }

    /**
     * PDF de una página en blanco con la tabla de referencias correcta, para que qpdf --check
     * no lo dé por dañado.
     */
    private function pdfMinimo(): string
    {
        $objetos = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 72 72] /Resources << >> >>',
        ];

        $pdf = "%PDF-1.4\n";
        $posiciones = [];
        foreach ($objetos as $i => $objeto) {
            $posiciones[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$objeto}\nendobj\n";
        }

        $inicioXref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objetos) + 1)."\n0000000000 65535 f \n";
        foreach ($posiciones as $posicion) {
            $pdf .= sprintf("%010d 00000 n \n", $posicion);
        }

        return $pdf."trailer\n<< /Size ".(count($objetos) + 1)." /Root 1 0 R >>\nstartxref\n{$inicioXref}\n%%EOF\n";
    }
}
