<?php

namespace Tests\Unit;

use App\Enums\TipoDocumento;
use App\Rules\DocumentoFiscalEspanol;
use Illuminate\Validation\Rule;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DocumentoFiscalEspanolTest extends TestCase
{
    /** TF-LH1-25 — Las reglas del valor solo llevan `required` o `nullable` si se piden, y comprueban el tipo recibido. */
    #[Test]
    public function reglas_del_valor(): void
    {
        $documento = new DocumentoFiscalEspanol('nie');

        $this->assertEquals(['string', 'max:20', $documento], DocumentoFiscalEspanol::reglas('nie'));
        $this->assertEquals(['nullable', 'string', 'max:20', $documento], DocumentoFiscalEspanol::reglas('nie', 'nullable'));
        $this->assertEquals(['required', 'string', 'max:20', $documento], DocumentoFiscalEspanol::reglas('nie', 'required'));
    }

    /** TF-LH1-25 — Las reglas del tipo admiten nif, nie y pasaporte, con `string` solo donde se pide. */
    #[Test]
    public function reglas_del_tipo(): void
    {
        $admitidos = Rule::in(['nif', 'nie', 'pasaporte']);

        $this->assertEquals(['required', $admitidos], DocumentoFiscalEspanol::reglasTipo(true));
        $this->assertEquals(['nullable', 'string', $admitidos], DocumentoFiscalEspanol::reglasTipo(false, conString: true));
    }

    /** TF-LH1-25 — Solo el NIF y el NIE tienen letra de control; el pasaporte no se comprueba. */
    #[Test]
    public function tipos_comprobables(): void
    {
        $this->assertTrue(TipoDocumento::Nif->comprobable());
        $this->assertTrue(TipoDocumento::Nie->comprobable());
        $this->assertFalse(TipoDocumento::Pasaporte->comprobable());
    }
}
