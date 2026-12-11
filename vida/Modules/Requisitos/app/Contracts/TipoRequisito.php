<?php

namespace Modules\Requisitos\Contracts;

use App\Models\Ciudadano;
use App\Models\User;
use DomainException;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoRequisito;

/**
 * Un tipo de requisito (v1: `consentimiento_vigente`). Lo registra su módulo en
 * `RegistroTiposRequisito`. Una excepción en cualquiera de sus métodos deja el requisito en
 * indeterminado, nunca en cumple (RN-10).
 */
interface TipoRequisito
{
    /** Clave estable que se guarda en `requisitos_accion.tipo_requisito`. */
    public function clave(): string;

    public function etiqueta(): string;

    /**
     * @param array<string, mixed> $p
     *
     * @throws DomainException Si los parámetros o el ámbito no son válidos para el tipo.
     */
    public function validarParametros(array $p, AmbitoRequisito $a, ?int $ambitoId): void;

    /**
     * Filtro propio del tipo: dónde aplica además del ámbito (p. ej. solo en el centro propietario).
     *
     * @param array<string, mixed> $p
     */
    public function aplicaEnContexto(array $p, ContextoAccion $ctx): bool;

    /** @param array<string, mixed> $p */
    public function evaluar(Ciudadano $persona, array $p, ContextoAccion $ctx): ResultadoRequisito;

    /**
     * Texto del requisito para ese usuario: si es reservado y no ve la Historia Social de la persona,
     * no lo nombra (RN-13).
     *
     * @param array<string, mixed> $p
     */
    public function descripcion(array $p, User $usuario, Ciudadano $persona): string;
}
