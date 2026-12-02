<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

use Modules\Agenda\Enums\CategoriaBloqueAgenda;

final readonly class ProfesionalAgenda
{
    /**
     * @param array<string, list<BloqueAgenda>> $dias Por fecha (Y-m-d), en orden de hora.
     */
    public function __construct(
        public int $id,
        public string $nombre,
        public ?int $perfilId,
        public string $perfil,
        public array $dias,
    ) {}

    /**
     * @return list<BloqueAgenda>
     */
    public function bloques(string $fecha): array
    {
        return $this->dias[$fecha] ?? [];
    }

    public function libres(string $fecha): int
    {
        return count(array_filter($this->bloques($fecha), fn (BloqueAgenda $b) => $b->categoria === CategoriaBloqueAgenda::Libre));
    }

    /**
     * Huecos del día entre los resaltados (propuestas de «Nueva cita» o destinos del modo mover).
     *
     * @param list<int> $slotIds
     */
    public function propuestos(string $fecha, array $slotIds): int
    {
        return count(array_filter($this->bloques($fecha), fn (BloqueAgenda $b) => $b->slotId !== null && in_array($b->slotId, $slotIds, true)));
    }

    public function resumen(string $fecha): ResumenDiaAgenda
    {
        $bloques = $this->bloques($fecha);
        $libres = array_values(array_filter($bloques, fn (BloqueAgenda $b) => $b->categoria === CategoriaBloqueAgenda::Libre));
        $citas = count(array_filter($bloques, fn (BloqueAgenda $b) => $b->categoria->esCita() && $b->categoria !== CategoriaBloqueAgenda::CitaAnulada));
        $huecos = count($libres) + $citas;
        $conHuecos = array_filter($bloques, fn (BloqueAgenda $b) => $b->categoria === CategoriaBloqueAgenda::Urgencias || $b->categoria->esCita() || $b->categoria === CategoriaBloqueAgenda::Libre);

        if ($bloques === []) {
            return new ResumenDiaAgenda('—');
        }

        if ($conHuecos === []) {
            $ausencia = array_values(array_filter($bloques, fn (BloqueAgenda $b) => $b->categoria === CategoriaBloqueAgenda::NoDisponible && $b->detalle !== null));
            if ($ausencia !== []) {
                return new ResumenDiaAgenda('No disponible', detalle: $ausencia[0]->detalle);
            }

            $soloOtroCentro = array_filter($bloques, fn (BloqueAgenda $b) => $b->categoria !== CategoriaBloqueAgenda::OtroCentro) === [];
            if ($soloOtroCentro) {
                return new ResumenDiaAgenda('En otro centro');
            }
        }

        $titulo = match (count($libres)) {
            0 => 'Completo',
            1 => '1 libre',
            default => count($libres).' libres',
        };

        return new ResumenDiaAgenda(
            $titulo,
            count($libres),
            $citas,
            $libres[0]->inicio ?? null,
            $huecos > 0 ? (int) round($citas / $huecos * 100) : null,
        );
    }
}
