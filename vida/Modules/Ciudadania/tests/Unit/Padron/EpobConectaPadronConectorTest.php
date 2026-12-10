<?php

namespace Modules\Ciudadania\Tests\Unit\Padron;

use DOMDocument;
use DOMXPath;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Modules\Ciudadania\Enums\EstadoConsultaPadron;
use Modules\Ciudadania\Services\Padron\Conectores\EpobConecta\EpobConectaPadronConector;
use Modules\Ciudadania\Services\Padron\Conectores\EpobConecta\PeticionEpob;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-PAD-11 a 18: conector ePob/Conecta (Padrón de Madrid), con `Http::fake()` y las respuestas
 * del manual «ePob - Conecta WS v5.1» (anexo §11) más las construidas para los errores.
 *
 * @see docs/instrucciones-cli/2026-12-padron-conectores.md (grupo C)
 */
class EpobConectaPadronConectorTest extends TestCase
{
    private const ENDPOINT = 'http://conecta.test/ConectaWeb/services/TAOWebService';

    private int $logins = 0;

    private int $operaciones = 0;

    protected function setUp(): void
    {
        parent::setUp();

        config(['padron.epob_conecta' => [
            'endpoint' => self::ENDPOINT,
            'usuario' => 'CONSPADRO',
            'password' => 'secreto',
            'oidparins' => '5600200000000000205016',
            'timeout' => 5,
            'ttl_token' => 20,
            'tipos_documento' => ['nif' => '1', 'nie' => null, 'pasaporte' => null],
        ]]);
    }

    // TF-PAD-11
    #[Test]
    public function la_peticion_lleva_la_operacion_la_institucion_el_nivel_y_el_token_del_login(): void
    {
        $this->responder(['familia-nivel2.xml']);

        $this->consultar('11111111H');

        Http::assertSent(function (Request $peticion): bool {
            if (! str_contains($peticion->body(), 'doOperationTAO')) {
                return false;
            }
            $sobre = $this->xpath($peticion->body());
            $tao = $this->xpath($sobre->evaluate('string(//*[local-name()="xmlIn"])'));
            // `data` llega escapado como texto: su contenido es otro XML
            $datos = $this->xpath($tao->evaluate('string(//data)'));

            return $tao->evaluate('string(//application)') === 'EPOB'
                && $tao->evaluate('string(//businessName)') === 'ConectaVolanteePobBC'
                && $tao->evaluate('string(//operationName)') === 'getFamiliaHabitanteByDNI'
                && $datos->evaluate('string(//*[local-name()="OIDPARINS"])') === '5600200000000000205016'
                && $datos->evaluate('string(//*[local-name()="TIPODOC"])') === '1'
                && $datos->evaluate('string(//*[local-name()="IDNUMBER"])') === '011111111'
                && $datos->evaluate('string(//*[local-name()="NIVEL"])') === '2'
                && $datos->evaluate('string(//*[local-name()="PDF"])') === '0'
                && $sobre->evaluate('string(//*[local-name()="token"])') === $this->tokenDelManual()
                && $peticion->url() === self::ENDPOINT;
        });
        $this->assertSame('004245544', PeticionEpob::idNumber('nif', '4245544C'));
    }

    // TF-PAD-12
    #[Test]
    public function dos_consultas_seguidas_hacen_un_solo_login(): void
    {
        $this->responder(['familia-nivel2.xml', 'familia-nivel2.xml']);

        $this->consultar('11111111H');
        $this->consultar('22222222J');

        $this->assertSame(1, $this->logins);
        $this->assertSame(2, $this->operaciones);
    }

    // TF-PAD-13
    #[Test]
    public function con_la_sesion_caducada_se_reintenta_una_vez_con_login_nuevo(): void
    {
        $this->responder(['soap-fault.xml', 'familia-nivel2.xml', 'soap-fault.xml', 'soap-fault.xml', 'familia-nivel2.xml']);

        $resultado = $this->consultar('11111111H');

        $this->assertSame(EstadoConsultaPadron::Encontrado, $resultado->estado);
        $this->assertSame(2, $this->logins);
        $this->assertSame(2, $this->operaciones);

        // Si el reintento también falla: no disponible, y no hay un tercer intento
        $this->assertSame(EstadoConsultaPadron::NoDisponible, $this->consultar('11111111H')->estado);
        $this->assertSame(3, $this->logins);
        $this->assertSame(4, $this->operaciones);
    }

    // TF-PAD-14
    #[Test]
    public function la_respuesta_de_nivel_2_se_traduce_a_los_valores_de_vida(): void
    {
        $this->responder(['familia-nivel2.xml', 'familia-convivientes.xml']);

        $titular = $this->consultar('04245544C')->titular;

        $this->assertNotNull($titular);
        $this->assertSame('2010E175', $titular->identificadorPadron);
        $this->assertSame('Juan', $titular->nombre);
        $this->assertSame('Lopez', $titular->apellido1);
        $this->assertSame('Mas', $titular->apellido2);
        $this->assertSame('1977-08-23', $titular->fechaNacimiento);
        $this->assertSame('M', $titular->sexo);
        $this->assertSame('nif', $titular->tipoDocumento);
        // Las 8 cifras del DNI con su letra: así lo guarda y lo busca VIDA
        $this->assertSame('04245544C', $titular->valorDocumento);
        $this->assertSame('CR ALEUS, 1A, 43201', $titular->direccionTexto);
        $this->assertFalse($titular->protegido);

        // Partículas y tildes: «DE LA» + «FUENTE», «MARÍA JOSÉ», mujer (6)
        $otra = $this->consultar('12121212M')->titular;
        $this->assertNotNull($otra);
        $this->assertSame('María José', $otra->nombre);
        $this->assertSame('de la Fuente', $otra->apellido1);
        $this->assertSame('F', $otra->sexo);
        $this->assertSame('12121212M', $otra->valorDocumento);
    }

    // TF-PAD-15
    #[Test]
    public function el_titular_repetido_en_datosfamiliares_no_es_conviviente(): void
    {
        $this->responder(['familia-nivel2.xml', 'familia-convivientes.xml']);

        $this->assertSame([], $this->consultar('04245544C')->convivientes);

        $convivientes = $this->consultar('12121212M')->convivientes;
        $this->assertSame(['Álvaro', 'Elena', 'Noa'], array_map(fn (HabitantePadron $c) => $c->nombre, $convivientes));
        // La menor sin documento
        $this->assertNull($convivientes[2]->valorDocumento);
        $this->assertNull($convivientes[2]->tipoDocumento);
    }

    // TF-PAD-16
    #[Test]
    public function los_codigos_de_error_de_negocio_se_traducen_a_su_estado(): void
    {
        $this->responder(['error-0037.xml', 'error-0003.xml', 'error-0036.xml', 'error-0001.xml', 'error-0001.xml']);

        $this->assertSame(EstadoConsultaPadron::NoEncontrado, $this->consultar('11111111H')->estado);
        $this->assertSame(EstadoConsultaPadron::VariosResultados, $this->consultar('11111111H')->estado);

        $colectiva = $this->consultar('11111111H');
        $this->assertSame(EstadoConsultaPadron::Encontrado, $colectiva->estado);
        $this->assertSame([], $colectiva->convivientes);
        $this->assertStringContainsString('Inscripción colectiva', $colectiva->mensaje);

        $this->assertSame(EstadoConsultaPadron::NoDisponible, $this->consultar('11111111H')->estado);
    }

    // TF-PAD-17
    #[Test]
    public function los_fallos_de_integracion_dan_no_disponible_sin_excepcion_ni_trazas(): void
    {
        $this->responder(['resultcode-error.xml', 'resultcode-error.xml', 'ilegible.xml', 'ilegible.xml', 'timeout']);

        foreach (['resultCode KO', 'XML ilegible', 'tiempo agotado'] as $caso) {
            $resultado = $this->consultar('11111111H');

            $this->assertSame(EstadoConsultaPadron::NoDisponible, $resultado->estado, $caso);
            foreach (['java', 'Exception', '502', 'cURL'] as $traza) {
                $this->assertStringNotContainsString($traza, $resultado->mensaje, $caso);
            }
        }
        // El tiempo agotado no se reintenta
        $this->assertSame(5, $this->operaciones);
    }

    // TF-PAD-18
    #[Test]
    public function un_conviviente_protegido_en_el_padron_llega_marcado(): void
    {
        $this->responder(['familia-convivientes.xml']);

        $convivientes = $this->consultar('12121212M')->convivientes;

        $this->assertSame([false, true, false], array_map(fn (HabitantePadron $c) => $c->protegido, $convivientes));
    }

    private function consultar(string $documento): ResultadoPadron
    {
        return app(EpobConectaPadronConector::class)->consultarPorDocumento('nif', $documento);
    }

    /**
     * El login responde siempre con el del manual; cada `doOperationTAO` toma la siguiente respuesta.
     *
     * @param list<string> $respuestas Fixtures de `doOperationTAO`, en orden; `timeout` agota el tiempo.
     */
    private function responder(array $respuestas): void
    {
        Http::fake(function (Request $peticion) use (&$respuestas) {
            if (str_contains($peticion->body(), '<gen:login>')) {
                $this->logins++;

                return Http::response($this->fixture('login.xml'));
            }
            $this->operaciones++;
            $fixture = array_shift($respuestas) ?? 'ilegible.xml';
            if ($fixture === 'timeout') {
                throw new ConnectionException('cURL error 28: Operation timed out');
            }

            return Http::response($this->fixture($fixture), $fixture === 'soap-fault.xml' ? 500 : 200);
        });
        cache()->forget('padron.epob_conecta.token');
    }

    /** El token de la respuesta de login del manual (§3.2.1.3). */
    private function tokenDelManual(): string
    {
        return $this->xpath($this->fixture('login.xml'))->evaluate('string(//*[local-name()="loginReturn"])');
    }

    private function fixture(string $nombre): string
    {
        return (string) file_get_contents(__DIR__.'/../../Fixtures/Padron/EpobConecta/'.$nombre);
    }

    private function xpath(string $xml): DOMXPath
    {
        $documento = new DOMDocument;
        $this->assertTrue($documento->loadXML(trim($xml), LIBXML_NONET), 'XML ilegible: '.$xml);

        return new DOMXPath($documento);
    }
}
