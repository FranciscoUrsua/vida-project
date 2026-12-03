<?php

namespace Modules\Documentos\Tests\Feature\Bloqueantes;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Documentos\Enums\MetodoFirma;
use Modules\Documentos\Exceptions\FirmaRechazadaException;
use Modules\Documentos\Http\Livewire\NuevoInformeWizard;
use Modules\Documentos\Models\Informe;
use Modules\Documentos\Services\Firma\ValidadorFirmaPdf;
use Modules\Documentos\Services\ServicioFirmaInforme;
use Modules\Documentos\Services\ServicioGeneracionPDF;
use Modules\Documentos\Tests\Concerns\InformesTestSetup;
use Modules\Documentos\Tests\Support\FirmadorSimulado;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Titular del certificado de firma (B18, DS-2026-12-03-04): el DNI o NIE del certificado
 * tiene que ser el de la ficha del autor; sin DNI en la ficha, la firma se para.
 * TF-BLQ-53 a 55. El PISO firmado es un escaneo manuscrito y no se comprueba
 * (DS-2026-12-03-13).
 */
class TitularCertificadoTest extends TestCase
{
    use InformesTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarInformes();
    }

    #[Test]
    public function tf_blq_53_un_informe_firmado_con_el_certificado_del_autor_se_acepta(): void
    {
        $this->tsNorte->profesional->update(['dni' => 'x-1234567-l']);
        $informe = $this->borrador($this->tsNorte);
        $firmador = new FirmadorSimulado('GARCIA LOPEZ ANA - X1234567L', 'IDCES-X1234567L');

        $firmado = app(ServicioFirmaInforme::class)
            ->firmar($informe, MetodoFirma::PdfFirmadoExternamente, $this->firmadoCon($firmador, $informe), $this->tsNorte);

        $this->assertTrue($firmado->estaFirmado());
        $this->assertSame('GARCIA LOPEZ ANA - X1234567L', $firmado->firmante_certificado);
    }

    #[Test]
    public function tf_blq_53_sin_serial_number_vale_el_dni_del_final_del_nombre_comun(): void
    {
        $this->tsNorte->profesional->update(['dni' => '12345678Z']);
        $informe = $this->borrador($this->tsNorte);
        $firmador = new FirmadorSimulado('GARCIA LOPEZ ANA - 12345678Z', null);

        $titular = app(ValidadorFirmaPdf::class)->validar($this->firmadoCon($firmador, $informe), $informe);

        $this->assertSame('GARCIA LOPEZ ANA - 12345678Z', $titular);
    }

    #[Test]
    public function tf_blq_54_con_el_certificado_de_otra_persona_se_rechaza_y_sigue_en_borrador(): void
    {
        $this->tsNorte->profesional->update(['dni' => '12345678Z']);
        $informe = $this->borrador($this->tsNorte);
        $otro = new FirmadorSimulado('OTRA PERSONA - 87654321X', 'IDCES-87654321X');

        Livewire::actingAs($this->tsNorte)
            ->test(NuevoInformeWizard::class, ['informe' => $informe])
            ->call('irAPaso', 3)
            ->call('irAFirma')
            ->set('pdfFirmado', $this->subida($this->firmadoCon($otro, $informe)))
            ->call('subirFirmado')
            ->assertSet('errorFirma', 'El certificado con el que se ha firmado no es el del autor del informe.');

        $this->assertTrue($informe->fresh()->esBorrador());
    }

    #[Test]
    public function tf_blq_54_un_certificado_sin_dni_del_titular_se_rechaza(): void
    {
        $informe = $this->borrador($this->tsNorte);
        $sinDni = new FirmadorSimulado('SELLO DE ORGANO', null);

        $this->assertRechazo('titular_sin_dni', $this->firmadoCon($sinDni, $informe), $informe);
    }

    #[Test]
    public function tf_blq_55_si_el_autor_no_tiene_dni_se_rechaza_pidiendo_completarlo(): void
    {
        $this->tsNorte->profesional->update(['dni' => null]);
        $informe = $this->borrador($this->tsNorte);

        Livewire::actingAs($this->tsNorte)
            ->test(NuevoInformeWizard::class, ['informe' => $informe])
            ->call('irAPaso', 3)
            ->call('irAFirma')
            ->set('pdfFirmado', $this->subida($this->pdfFirmadoDe($informe)))
            ->call('subirFirmado')
            ->assertSet('errorFirma', 'Para firmar informes hace falta tu DNI o NIE en tu ficha de profesional. Pide a quien gestiona los usuarios que lo complete.');

        $this->assertTrue($informe->fresh()->esBorrador());
    }

    #[Test]
    public function el_dni_se_lee_del_serial_number_o_del_final_del_nombre_comun(): void
    {
        $this->assertSame('12345678Z', ValidadorFirmaPdf::dniDelTitular('C=ES,serialNumber=IDCES-12345678Z,CN=X', 'X'));
        $this->assertSame('X1234567L', ValidadorFirmaPdf::dniDelTitular('SERIALNUMBER=IDCES-X1234567L, CN=Y', 'Y'));
        $this->assertSame('12345678Z', ValidadorFirmaPdf::dniDelTitular('C=ES,CN=APELLIDO NOMBRE - 12345678Z', 'APELLIDO NOMBRE - 12345678Z'));
        $this->assertNull(ValidadorFirmaPdf::dniDelTitular('C=ES,CN=GARCIA-LOPEZ ANA', 'GARCIA-LOPEZ ANA'));
        $this->assertNull(ValidadorFirmaPdf::dniDelTitular('', ''));
    }

    private function firmadoCon(FirmadorSimulado $firmador, Informe $informe): string
    {
        return $firmador->firmar(app(ServicioGeneracionPDF::class)->generarParaFirmar($informe->fresh()));
    }

    private function assertRechazo(string $codigo, string $pdf, Informe $informe): void
    {
        try {
            app(ValidadorFirmaPdf::class)->validar($pdf, $informe);
            $this->fail("Debía rechazarse con {$codigo}");
        } catch (FirmaRechazadaException $e) {
            $this->assertSame($codigo, $e->codigo);
        }
    }
}
