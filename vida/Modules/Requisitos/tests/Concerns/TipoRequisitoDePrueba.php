<?php

namespace Modules\Requisitos\Tests\Concerns;

use App\Models\Ciudadano;
use App\Models\User;
use DomainException;
use Filament\Forms\Components\Select;
use Modules\Requisitos\Contracts\ParametrosEnFilament;
use Modules\Requisitos\Contracts\TipoRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoRequisito;
use RuntimeException;

/**
 * Tipo de requisito sin restricción propia cuyo resultado lo fija el parámetro `resultado`
 * (`cumple`, `no_cumple`, `aviso` o `excepcion`). La excepción lleva el nombre de la persona en el
 * mensaje, para comprobar que no llega al log.
 */
class TipoRequisitoDePrueba implements ParametrosEnFilament, TipoRequisito
{
    public const CLAVE = 'prueba';

    public function clave(): string
    {
        return self::CLAVE;
    }

    public function etiqueta(): string
    {
        return 'Requisito de prueba';
    }

    public function validarParametros(array $p, AmbitoRequisito $a, ?int $ambitoId): void
    {
        if (! in_array($p['resultado'] ?? null, ['cumple', 'no_cumple', 'aviso', 'excepcion'], true)) {
            throw new DomainException('Resultado de prueba desconocido.');
        }
    }

    public function aplicaEnContexto(array $p, ContextoAccion $ctx): bool
    {
        return true;
    }

    public function evaluar(Ciudadano $persona, array $p, ContextoAccion $ctx): ResultadoRequisito
    {
        return match ($p['resultado']) {
            'cumple' => ResultadoRequisito::cumple(),
            'aviso' => new ResultadoRequisito(EstadoVerificacion::CumpleConAviso, 'En periodo de gracia'),
            'no_cumple' => ResultadoRequisito::noCumple('No existe'),
            default => throw new RuntimeException("Fallo al evaluar a {$persona->nombre} {$persona->apellido1}"),
        };
    }

    public function descripcion(array $p, User $usuario, Ciudadano $persona): string
    {
        return 'Requisito de prueba';
    }

    public function camposParametros(): array
    {
        return [
            Select::make('parametros.resultado')
                ->label('Resultado')
                ->options(['cumple' => 'Cumple', 'no_cumple' => 'No cumple', 'aviso' => 'Aviso', 'excepcion' => 'Excepción'])
                ->required(),
        ];
    }

    public function opcionesAmbito(array $p, AmbitoRequisito $ambito): ?array
    {
        return null;
    }
}
