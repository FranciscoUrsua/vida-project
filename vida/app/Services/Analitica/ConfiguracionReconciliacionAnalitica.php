<?php

namespace App\Services\Analitica;

use App\Enums\AccionAuditEnum;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Modules\Organizacion\Models\Configuracion;
use Modules\Organizacion\Services\ConfiguracionService;

class ConfiguracionReconciliacionAnalitica
{
    public const CLAVE = 'analitica.max_preparacion_minutos';

    public const MINUTOS_INICIALES = 30;

    public function __construct(
        private readonly ConfiguracionService $configuracion,
        private readonly AuditService $auditoria,
    ) {}

    public function minutos(): int
    {
        $defecto = max(self::MINUTOS_INICIALES, $this->minimoMinutos());
        $valor = $this->configuracion->get(self::CLAVE, $defecto);
        if (! is_int($valor) || $valor < $this->minimoMinutos()) {
            return $defecto;
        }

        return $valor;
    }

    /** El límite debe superar el plazo de reserva de la conexión de cola activa. */
    public function minimoMinutos(): int
    {
        $conexion = (string) config('queue.default');
        $retryAfter = config("queue.connections.{$conexion}.retry_after", 90);
        $segundos = is_numeric($retryAfter) ? (int) $retryAfter : 90;

        return max(2, (int) ceil(($segundos + 1) / 60));
    }

    public function guardar(User $actor, int $minutos): void
    {
        Gate::forUser($actor)->authorize('gestionarReconciliacionAnalitica');
        Validator::make(['minutos' => $minutos], [
            'minutos' => ['required', 'integer', 'min:'.$this->minimoMinutos()],
        ], attributes: ['minutos' => 'duración máxima de preparación'])->validate();

        $anterior = $this->minutos();
        DB::transaction(function () use ($actor, $anterior, $minutos): void {
            $registro = Configuracion::updateOrCreate(['clave' => self::CLAVE], [
                'valor' => (string) $minutos,
                'tipo' => 'numero',
                'descripcion' => 'Duración máxima, en minutos, antes de reconciliar una preparación analítica interrumpida.',
            ]);

            if ($anterior !== $minutos) {
                $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actor, $registro, [
                    'evento' => 'analitica_limite_preparacion_cambiado',
                    'antes_minutos' => $anterior,
                    'despues_minutos' => $minutos,
                ]);
            }
        });
    }
}
