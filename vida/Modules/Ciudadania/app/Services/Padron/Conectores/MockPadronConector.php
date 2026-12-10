<?php

namespace Modules\Ciudadania\Services\Padron\Conectores;

use Modules\Ciudadania\Contracts\PadronConectorInterface;
use Modules\Ciudadania\Enums\EstadoConsultaPadron;
use Modules\Ciudadania\Services\Padron\Conectores\Mock\HabitantesInventados;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;

/**
 * Padrón simulado para local, tests y staging; `PadronService` no lo usa en producción (PAD-4).
 *
 * Determinista por documento (PAD-3): los fijos de `padron.mock.documentos_fijos` mandan;
 * del resto, el hash decide si se encuentra (`porcentaje_encontrado`) y a quién se inventa.
 */
class MockPadronConector implements PadronConectorInterface
{
    public const IDENTIFICADOR = 'mock';

    public function __construct(private readonly HabitantesInventados $inventados) {}

    public function consultarPorDocumento(string $tipo, string $valor): ResultadoPadron
    {
        /** @var array<string, array<string, mixed>> $fijos */
        $fijos = config('padron.mock.documentos_fijos', []);
        if (isset($fijos[$valor])) {
            return $this->fijo($tipo, $valor, $fijos[$valor]);
        }

        $n = (int) hexdec(substr(hash('sha256', $valor), 0, 8)) % 100;
        if ($n >= (int) config('padron.mock.porcentaje_encontrado', 80)) {
            return ResultadoPadron::noEncontrado();
        }

        return $this->inventados->generar($tipo, $valor);
    }

    public function identificador(): string
    {
        return self::IDENTIFICADOR;
    }

    /** @param array<string, mixed> $fijo */
    private function fijo(string $tipo, string $valor, array $fijo): ResultadoPadron
    {
        $estado = EstadoConsultaPadron::from((string) $fijo['estado']);

        if ($estado !== EstadoConsultaPadron::Encontrado) {
            return match ($estado) {
                EstadoConsultaPadron::VariosResultados => ResultadoPadron::variosResultados(),
                EstadoConsultaPadron::NoDisponible => ResultadoPadron::noDisponible(),
                default => ResultadoPadron::noEncontrado(),
            };
        }

        /** @var array<string, mixed> $titular */
        $titular = $fijo['titular'];
        /** @var list<array<string, mixed>> $convivientes */
        $convivientes = $fijo['convivientes'] ?? [];

        return ResultadoPadron::encontrado(
            $this->habitante($titular + ['tipo_documento' => $tipo, 'documento' => $valor], 'MOCK-'.$valor),
            array_map(
                fn (array $c, int $i) => $this->habitante($c + ['direccion' => $titular['direccion'] ?? null], 'MOCK-'.$valor.'-'.$i),
                $convivientes,
                array_keys($convivientes),
            ),
        );
    }

    /** @param array<string, mixed> $datos */
    private function habitante(array $datos, string $identificador): HabitantePadron
    {
        return new HabitantePadron(
            identificadorPadron: $identificador,
            tipoDocumento: $datos['tipo_documento'] ?? null,
            valorDocumento: $datos['documento'] ?? null,
            nombre: (string) $datos['nombre'],
            apellido1: (string) $datos['apellido1'],
            apellido2: $datos['apellido2'] ?? null,
            fechaNacimiento: $datos['fecha_nacimiento'] ?? null,
            sexo: $datos['sexo'] ?? null,
            direccionTexto: $datos['direccion'] ?? null,
            protegido: (bool) ($datos['protegido'] ?? false),
        );
    }
}
