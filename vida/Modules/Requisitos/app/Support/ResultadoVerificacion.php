<?php

namespace Modules\Requisitos\Support;

use App\Models\Ciudadano;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Services\VerificadorRequisitos;

/**
 * Resultado de todos los requisitos que aplican a una acción para una persona (RN-15: se suman).
 */
final readonly class ResultadoVerificacion
{
    /**
     * @param list<DetalleVerificacion> $detalles
     * @param string|null $justificacion Texto aceptado por `exigir()` para los salvables no cumplidos.
     */
    public function __construct(
        public ContextoAccion $contexto,
        public Ciudadano $persona,
        public array $detalles,
        public ?string $justificacion = null,
    ) {}

    public function conJustificacion(string $texto): self
    {
        return new self($this->contexto, $this->persona, $this->detalles, $texto);
    }

    /** @return list<DetalleVerificacion> */
    public function fallidos(): array
    {
        return array_values(array_filter($this->detalles, fn (DetalleVerificacion $d) => $d->falla()));
    }

    /** Nivel más estricto entre los que no pasan; null si todos pasan. */
    public function nivel(): ?NivelRequisito
    {
        $niveles = array_map(fn (DetalleVerificacion $d) => $d->requisito->nivel, $this->fallidos());
        usort($niveles, fn (NivelRequisito $a, NivelRequisito $b) => $b->severidad() <=> $a->severidad());

        return $niveles[0] ?? null;
    }

    public function bloquea(): bool
    {
        return $this->nivel() === NivelRequisito::Bloqueante;
    }

    /** Hay salvables que no pasan (y ningún bloqueante). */
    public function exigeJustificacion(): bool
    {
        return $this->nivel() === NivelRequisito::Salvable;
    }

    /** Rótulo del campo de justificación, con el mínimo que exige `VerificadorRequisitos::exigir()`. */
    public function etiquetaJustificacion(): string
    {
        return 'Justificación para hacerlo igualmente (mínimo '.VerificadorRequisitos::MINIMO_JUSTIFICACION.' caracteres)';
    }

    /** @return list<DetalleVerificacion> */
    public function salvablesFallidos(): array
    {
        return array_values(array_filter($this->fallidos(), fn (DetalleVerificacion $d) => $d->requisito->nivel === NivelRequisito::Salvable));
    }

    /**
     * Estado global: no cumple (o indeterminado, si todo lo que falla es indeterminado) cuando falla
     * algo bloqueante o salvable; cumple con aviso si solo fallan avisos o algo cumple con aviso.
     */
    public function estado(): EstadoVerificacion
    {
        $graves = array_filter($this->fallidos(), fn (DetalleVerificacion $d) => $d->requisito->nivel !== NivelRequisito::Aviso);

        if ($graves !== []) {
            foreach ($graves as $detalle) {
                if ($detalle->resultado->estado === EstadoVerificacion::NoCumple) {
                    return EstadoVerificacion::NoCumple;
                }
            }

            return EstadoVerificacion::Indeterminado;
        }

        foreach ($this->detalles as $detalle) {
            if ($detalle->resultado->estado !== EstadoVerificacion::Cumple) {
                return EstadoVerificacion::CumpleConAviso;
            }
        }

        return EstadoVerificacion::Cumple;
    }
}
