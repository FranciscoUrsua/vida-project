<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Process\Process;

/** `composer test-acotado` cumple los límites de AGENTS.md §5 (PD-2026-12-28-05). */
class TestAcotadoTest extends TestCase
{
    private const ESTE = 'tests/Unit/TestAcotadoTest.php';

    /**
     * @param list<string> $argumentos
     * @param array<string, string|false> $entorno
     */
    private function lanzar(array $argumentos, array $entorno = []): Process
    {
        $entorno += ['DB_CONNECTION' => false, 'DB_DATABASE' => false, 'DB_URL' => false, 'APP_ENV' => false];
        $proceso = new Process([PHP_BINARY, 'scripts/test-acotado.php', ...$argumentos], dirname(__DIR__, 2), $entorno);
        $proceso->run();

        return $proceso;
    }

    /** TF-QC-34 — Admite ficheros de test explícitos. */
    #[Test]
    public function tf_qc_34_admite_ficheros(): void
    {
        $this->assertSame(0, $this->lanzar([self::ESTE, '--filter=algo', '--comprobar'])->getExitCode());
    }

    /** @return array<string, array{list<string>, array<string, string>, string}> */
    public static function rechazos(): array
    {
        $raiz = dirname(__DIR__, 2);
        $dieciseis = array_map(
            fn (string $fichero) => substr($fichero, strlen($raiz) + 1),
            array_slice(glob($raiz.'/Modules/*/tests/Feature/*Test.php') ?: [], 0, 16),
        );

        return [
            'más de 15' => [$dieciseis, [], '16 ficheros: el máximo es 15'],
            'directorio' => [['tests/Unit'], [], 'es un directorio'],
            'sin ficheros' => [['--filter=algo'], [], 'al menos un fichero'],
            'otra opción' => [[self::ESTE, '--testsuite=Feature'], [], 'Opción no admitida'],
            'no es un test' => [['artisan'], [], 'no es un fichero de test'],
            'otra base' => [[self::ESTE], ['DB_DATABASE' => 'vida'], 'solo van contra PostgreSQL vida_testing'],
        ];
    }

    /**
     * TF-QC-35 — Rechaza lo que se sale de los límites, sin lanzar nada. [negativo]
     *
     * @param list<string> $argumentos
     * @param array<string, string> $entorno
     */
    #[Test]
    #[DataProvider('rechazos')]
    public function tf_qc_35_rechaza(array $argumentos, array $entorno, string $motivo): void
    {
        $proceso = $this->lanzar([...$argumentos, '--comprobar'], $entorno);

        $this->assertSame(1, $proceso->getExitCode());
        $this->assertStringContainsString($motivo, $proceso->getErrorOutput());
    }

    /** TF-QC-36 — No se solapa con otra ejecución. [negativo] */
    #[Test]
    public function tf_qc_36_no_hay_dos_a_la_vez(): void
    {
        // Si este test corre con test-acotado, el cerrojo ya lo tiene esa ejecución
        $cerrojo = fopen(sys_get_temp_dir().'/vida_testing.lock', 'c');
        $this->assertNotFalse($cerrojo);
        flock($cerrojo, LOCK_EX | LOCK_NB);

        $proceso = $this->lanzar([self::ESTE, '--filter=ninguno']);

        $this->assertSame(1, $proceso->getExitCode());
        $this->assertStringContainsString('Ya hay otra ejecución', $proceso->getErrorOutput());
    }
}
