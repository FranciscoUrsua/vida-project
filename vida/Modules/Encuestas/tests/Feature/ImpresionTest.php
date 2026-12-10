<?php

namespace Modules\Encuestas\Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Modules\Encuestas\Support\FolioGenerator;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Encuestas de satisfacción, grupo C (impresión y folios).
 *
 * @see docs/instrucciones-cli/2026-12-encuestas-satisfaccion-tests.md grupo C (TF-ENC, aquí TF-ESA: DS-2026-12-10-01)
 */
class ImpresionTest extends TestCase
{
    use RefreshDatabase;

    /** TF-ESA-12 — Código de 8 caracteres Crockford y control; normalización; el folio no guarda contexto ni usuario. */
    #[Test]
    public function tf_esa_12_codigo_de_folio(): void
    {
        $codigos = [];
        for ($i = 0; $i < 200; $i++) {
            $codigo = FolioGenerator::nuevo();
            $this->assertMatchesRegularExpression('/^[0-9A-HJKMNP-TV-Z]{8}[0-9A-HJKMNP-TV-Z*~$=U]$/', $codigo);
            $this->assertSame($codigo, FolioGenerator::normalizar($codigo));
            $codigos[] = $codigo;
        }
        $this->assertCount(200, array_unique($codigos));

        // Formato impreso y vuelta
        $codigo = $codigos[0];
        $impreso = FolioGenerator::formatear($codigo);
        $this->assertMatchesRegularExpression('/^.{4}-.{4}-.$/', $impreso);
        $this->assertSame($codigo, FolioGenerator::normalizar($impreso));

        // Minúsculas, espacios, guiones y confusiones O→0, I/L→1
        $base = '0011ABCD';
        $valido = $base.FolioGenerator::caracterControl($base);
        $this->assertSame($valido, FolioGenerator::normalizar(' oOiL-abcd-'.strtolower(substr($valido, -1)).' '));
        $this->assertSame($valido, FolioGenerator::normalizar('OOIL ABCD '.substr($valido, -1)));

        // [negativo] Carácter de control equivocado, longitud mala o caracteres fuera del alfabeto
        $control = substr($valido, -1);
        $otro = $control === 'A' ? 'B' : 'A';
        $this->assertNull(FolioGenerator::normalizar($base.$otro));
        $this->assertNull(FolioGenerator::normalizar($base));
        $this->assertNull(FolioGenerator::normalizar('0011ABCU'.$control));
        $this->assertNull(FolioGenerator::normalizar(''));

        // Un cambio de un carácter siempre lo detecta el control
        $alterado = ($valido[0] === '0' ? '1' : '0').substr($valido, 1);
        $this->assertNull(FolioGenerator::normalizar($alterado));

        // El folio no guarda versión, contexto, usuario de impresión o grabación ni marcas de tiempo
        $this->assertEqualsCanonicalizing(
            ['id', 'codigo', 'centro_id', 'periodo_impresion', 'estado', 'periodo_grabacion', 'motivo_anulacion', 'anulado_por_id'],
            Schema::getColumnListing('encuesta_folios'),
        );
    }
}
