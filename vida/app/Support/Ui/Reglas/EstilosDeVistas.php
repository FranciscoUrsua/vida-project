<?php

namespace App\Support\Ui\Reglas;

use App\Support\Ui\AnalisisTexto;
use App\Support\Ui\ClasesDeBlade;
use App\Support\Ui\ContextoAuditoria;
use App\Support\Ui\Infraccion;
use App\Support\Ui\ReglaUi;

/**
 * R1 a R3 en las vistas Blade: clases que existen en el CSS de su bundle y se pueden comprobar, sin
 * estilos inline fijos y sin colores literales ni variables sin definir. Van juntas porque la salida
 * se ordena por vista.
 */
final class EstilosDeVistas implements ReglaUi
{
    public function __construct(private readonly ClasesDeBlade $clases = new ClasesDeBlade) {}

    public function comprobar(ContextoAuditoria $contexto): array
    {
        $hallazgos = [];

        foreach ($contexto->vistas as $vista) {
            array_push($hallazgos, ...$this->auditarVista($vista, $contexto));
        }

        return $hallazgos;
    }

    /**
     * @param array{ruta: string, contenido: string, bundle: string, modulo: string} $vista
     *
     * @return list<Infraccion>
     */
    private function auditarVista(array $vista, ContextoAuditoria $contexto): array
    {
        $hallazgos = [];
        $contenido = AnalisisTexto::sinComentariosBlade($vista['contenido']);
        $ruta = $vista['ruta'];
        $modulo = $vista['modulo'];
        $clasesValidas = $contexto->clasesBundle[$vista['bundle']];
        $informadas = [];

        // R1: clases de atributos class, wire:*.class, :class, @class y 'class' => '…'
        foreach ($this->clases->clasesUsadas($contenido) as [$clase, $offset, $tipo]) {
            $linea = AnalisisTexto::linea($contenido, $offset);
            $clave = "{$tipo}:{$clase}".($tipo === 'opaca' ? ":{$linea}" : '');
            if (isset($informadas[$clave])) {
                continue;
            }
            $informadas[$clave] = true;

            if ($tipo === 'dinamica') {
                $hallazgos[] = new Infraccion('R1', $ruta, $linea, "clase construida de forma dinámica: {$clase}…", $modulo, true);

                continue;
            }
            if ($tipo === 'opaca') {
                $hallazgos[] = new Infraccion('R1', $ruta, $linea, "no se puede comprobar {{ {$clase} }}: usa literales o un método clases…() de una FuenteClasesCss", $modulo);

                continue;
            }
            $esGancho = ($contexto->catalogo[$clase]['tipo'] ?? null) === 'gancho';
            if (! isset($clasesValidas[$clase]) && ! $esGancho) {
                $hallazgos[] = new Infraccion('R1', $ruta, $linea, $clase, $modulo);
            }
        }

        // R1: el color de un badge que depende de un valor sale de Tono, no de un ternario en la vista
        foreach ($this->clases->badgesConColorEnLaVista($contenido) as [$clases, $offset]) {
            $hallazgos[] = new Infraccion('R1', $ruta, AnalisisTexto::linea($contenido, $offset), "color de badge decidido en la vista ({$clases}): usa un Tono", $modulo);
        }

        // R2 y R3 en atributos style
        foreach (AnalisisTexto::atributos($contenido, 'style') as [$valor, $offset]) {
            $linea = AnalisisTexto::linea($contenido, $offset);
            foreach (AnalisisTexto::declaraciones($valor) as $declaracion) {
                if (! str_contains($declaracion, '{{') && ! str_contains($declaracion, '{!!')) {
                    $hallazgos[] = new Infraccion('R2', $ruta, $linea, $declaracion, $modulo);
                }
            }
            array_push($hallazgos, ...$this->coloresLiterales($valor, $ruta, $linea, $modulo));
        }

        // R2 y R3 en bloques <style>
        if (preg_match_all('#<style\b[^>]*>(.*?)</style>#si', $contenido, $bloques, PREG_OFFSET_CAPTURE)) {
            foreach ($bloques[1] as [$css, $offset]) {
                $linea = AnalisisTexto::linea($contenido, $offset);
                $hallazgos[] = new Infraccion('R2', $ruta, $linea, 'bloque <style> en la vista', $modulo);
                array_push($hallazgos, ...$this->coloresLiterales($css, $ruta, $linea, $modulo));
            }
        }

        // R3: colores en atributos de presentación SVG/HTML
        if (preg_match_all('/\b(?:fill|stroke|stop-color|color|bgcolor)\s*=\s*"(#[0-9a-fA-F]{3,8})\b/', $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as [$color, $offset]) {
                $hallazgos[] = new Infraccion('R3', $ruta, AnalisisTexto::linea($contenido, $offset), "color literal {$color}", $modulo);
            }
        }

        // R3: variables CSS usadas en cualquier parte de la vista
        if (preg_match_all('/var\(\s*(--[\w-]+)/', $contenido, $m, PREG_OFFSET_CAPTURE)) {
            foreach ($m[1] as [$variable, $offset]) {
                if (! isset($contexto->variablesDefinidas[$variable])) {
                    $hallazgos[] = new Infraccion('R3', $ruta, AnalisisTexto::linea($contenido, $offset), "variable no definida {$variable}", $modulo);
                }
            }
        }

        return $hallazgos;
    }

    /**
     * Colores hexadecimales y rgb()/hsl() con valores literales dentro de CSS.
     *
     * @return list<Infraccion>
     */
    private function coloresLiterales(string $css, string $ruta, int $linea, string $ambito): array
    {
        $hallazgos = [];
        $css = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}/s', '', $css) ?? $css;
        if (preg_match_all('/#[0-9a-fA-F]{3,8}\b|(?:rgba?|hsla?)\(\s*[\d.][^)]*\)/', $css, $m)) {
            foreach ($m[0] as $color) {
                $hallazgos[] = new Infraccion('R3', $ruta, $linea, "color literal {$color}", $ambito);
            }
        }

        return $hallazgos;
    }
}
