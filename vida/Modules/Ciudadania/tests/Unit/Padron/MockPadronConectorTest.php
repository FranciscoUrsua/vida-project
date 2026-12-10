<?php

namespace Modules\Ciudadania\Tests\Unit\Padron;

use Carbon\CarbonImmutable;
use Modules\Ciudadania\Enums\EstadoConsultaPadron;
use Modules\Ciudadania\Services\Padron\Conectores\Mock\HabitantesInventados;
use Modules\Ciudadania\Services\Padron\Conectores\MockPadronConector;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * TF-PAD-06 a 10: conector mock del Padrón (determinista por documento).
 *
 * @see docs/instrucciones-cli/2026-12-padron-conectores.md (grupo B)
 */
class MockPadronConectorTest extends TestCase
{
    // TF-PAD-06
    #[Test]
    public function los_documentos_fijos_devuelven_su_estado_y_sus_convivientes(): void
    {
        $esperado = [
            '11111111H' => [EstadoConsultaPadron::Encontrado, 3],
            '22222222J' => [EstadoConsultaPadron::Encontrado, 0],
            '33333333P' => [EstadoConsultaPadron::Encontrado, 2],
            '44444444A' => [EstadoConsultaPadron::NoEncontrado, 0],
            '55555555K' => [EstadoConsultaPadron::VariosResultados, 0],
            '66666666Q' => [EstadoConsultaPadron::NoDisponible, 0],
            'X1111111G' => [EstadoConsultaPadron::Encontrado, 1],
            'Y2222222E' => [EstadoConsultaPadron::NoEncontrado, 0],
        ];

        foreach ($esperado as $documento => [$estado, $convivientes]) {
            $tipo = ctype_digit($documento[0]) ? 'nif' : 'nie';
            $resultado = $this->consultar($documento, $tipo);

            $this->assertSame($estado, $resultado->estado, $documento);
            $this->assertCount($convivientes, $resultado->convivientes, $documento);
            if ($estado === EstadoConsultaPadron::Encontrado) {
                $titular = $resultado->titular;
                $this->assertNotNull($titular);
                $this->assertSame($documento, $titular->valorDocumento);
                $this->assertSame($tipo, $titular->tipoDocumento);
            }
        }

        // 11111111H: el menor va sin documento; 33333333P: uno de los dos es protegido
        $familia = $this->consultar('11111111H')->convivientes;
        $this->assertSame([false, false, true], array_map(fn (HabitantePadron $c) => $c->valorDocumento === null, $familia));
        $protegidos = array_filter($this->consultar('33333333P')->convivientes, fn (HabitantePadron $c) => $c->protegido);
        $this->assertCount(1, $protegidos);
    }

    // TF-PAD-07
    #[Test]
    public function el_mismo_documento_da_siempre_las_mismas_personas_tambien_en_otro_proceso(): void
    {
        $documento = $this->primerDocumento(fn (ResultadoPadron $r) => count($r->convivientes) >= 2);
        $primera = $this->consultar($documento);

        $this->assertEquals($primera, $this->consultar($documento));

        $codigo = 'require "vendor/autoload.php"; $app = require "bootstrap/app.php";'
            .' $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();'
            .' echo serialize(app('.MockPadronConector::class.'::class)->consultarPorDocumento("nif", $argv[1]));';
        $proceso = new Process([PHP_BINARY, '-r', $codigo, $documento], base_path(), ['APP_ENV' => 'testing']);
        $proceso->mustRun();

        $this->assertEquals($primera, unserialize($proceso->getOutput()));
    }

    // TF-PAD-08
    #[Test]
    public function la_proporcion_de_encontrados_sigue_la_configuracion(): void
    {
        $documentos = array_map(fn (int $i) => $this->dni(20_000_000 + $i * 7919), range(1, 2000));

        $this->assertEqualsWithDelta(80, $this->porcentajeEncontrados($documentos), 3);

        config(['padron.mock.porcentaje_encontrado' => 50]);
        $this->assertEqualsWithDelta(50, $this->porcentajeEncontrados($documentos), 3);
    }

    // TF-PAD-09
    #[Test]
    public function los_convivientes_inventados_son_coherentes(): void
    {
        $revisados = 0;
        $conHijos = 0;

        for ($i = 1; $revisados < 500; $i++) {
            $resultado = $this->consultar($this->dni(30_000_000 + $i * 104_729));
            if ($resultado->estado !== EstadoConsultaPadron::Encontrado) {
                continue;
            }
            $revisados++;
            $titular = $resultado->titular;
            $this->assertNotNull($titular);
            $nacimientoTitular = CarbonImmutable::parse((string) $titular->fechaNacimiento);
            $this->assertGreaterThanOrEqual(18, $nacimientoTitular->diffInYears(CarbonImmutable::parse('2026-01-01')));

            foreach ($resultado->convivientes as $posicion => $conviviente) {
                $nacimiento = CarbonImmutable::parse((string) $conviviente->fechaNacimiento);
                if ($nacimiento->age < 14) {
                    $this->assertNull($conviviente->valorDocumento, 'Los menores de 14 van sin documento.');
                }
                if ($conviviente->valorDocumento !== null) {
                    $this->assertDniValido($conviviente->valorDocumento);
                }
                // El mock pone primero a la pareja; los demás son hijos
                if ($posicion > 0) {
                    $conHijos++;
                    $this->assertTrue($nacimiento->greaterThan($nacimientoTitular->addYears(16)), 'Un hijo debe tener menos edad que el titular menos 16 años.');
                }
            }

            if (count($resultado->convivientes) > 1) {
                $apellidos = array_map(fn (HabitantePadron $c) => $c->apellido1, $resultado->convivientes);
                $this->assertContains($titular->apellido1, $apellidos);
            }
        }

        $this->assertGreaterThan(0, $conHijos);
    }

    // TF-PAD-10 [negativo]
    #[Test]
    public function el_mock_no_altera_la_secuencia_de_fake(): void
    {
        $documento = $this->primerDocumento(fn (ResultadoPadron $r) => count($r->convivientes) >= 1);

        fake()->seed(4321);
        $sinMock = [fake()->randomNumber(8), fake()->randomNumber(8), fake()->name()];

        fake()->seed(4321);
        $conMock = [fake()->randomNumber(8)];
        $this->consultar($documento);
        $conMock[] = fake()->randomNumber(8);
        $conMock[] = fake()->name();

        $this->assertSame($sinMock, $conMock);
    }

    private function consultar(string $documento, string $tipo = 'nif'): ResultadoPadron
    {
        return app(MockPadronConector::class)->consultarPorDocumento($tipo, $documento);
    }

    private function dni(int $numero): string
    {
        return $numero.HabitantesInventados::letraDni($numero);
    }

    private function assertDniValido(string $documento): void
    {
        $this->assertMatchesRegularExpression('/^\d{8}[A-Z]$/', $documento);
        $this->assertSame(HabitantesInventados::letraDni((int) substr($documento, 0, 8)), substr($documento, -1));
    }

    /** @param list<string> $documentos */
    private function porcentajeEncontrados(array $documentos): float
    {
        $encontrados = array_filter($documentos, fn (string $d) => $this->consultar($d)->estado === EstadoConsultaPadron::Encontrado);

        return 100 * count($encontrados) / count($documentos);
    }

    /** @param callable(ResultadoPadron): bool $condicion */
    private function primerDocumento(callable $condicion): string
    {
        for ($i = 1; $i < 1000; $i++) {
            $documento = $this->dni(40_000_000 + $i);
            if ($condicion($this->consultar($documento))) {
                return $documento;
            }
        }

        $this->fail('Ningún documento cumple la condición.');
    }
}
