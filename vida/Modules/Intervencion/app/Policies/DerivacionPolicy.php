<?php

namespace Modules\Intervencion\Policies;

use App\Models\User;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Models\Derivacion;

/**
 * Quién anula una derivación y quién resuelve las que llegan a un centro (fase 3, B4).
 *
 * Anula quien la hizo o la supervisión adscrita directamente al centro de origen; resuelve
 * (acepta, rechaza, asigna) la supervisión adscrita directamente al centro de destino. La
 * supervisión de UO superiores no resuelve (TF-CIR-21). Es la regla que tenía
 * `DerivacionService`, movida aquí sin cambios (autorización solo en policies, Fase 1).
 */
class DerivacionPolicy
{
    /**
     * Recibe las dependencias de la policy.
     *
     * @param CentroDeUsuario $centros
     */
    public function __construct(private readonly CentroDeUsuario $centros) {}

    /**
     * Si el actor puede anular la derivación: quien la hizo o la supervisión del centro de origen.
     *
     * @param User $actor
     * @param Derivacion $derivacion
     *
     * @return bool
     */
    public function anular(User $actor, Derivacion $derivacion): bool
    {
        if ($derivacion->derivada_por_id === $actor->id) {
            return true;
        }

        $origen = $derivacion->planOrigen->centro ?? $derivacion->historia->centro;

        return $origen !== null && $this->supervisaCentro($actor, $origen);
    }

    /**
     * Si el usuario resuelve las derivaciones que llegan a un centro (se llama con
     * `[Derivacion::class, $centro]`).
     *
     * @param User $usuario
     * @param Centro $centro Centro de destino.
     *
     * @return bool
     */
    public function resolverEn(User $usuario, Centro $centro): bool
    {
        return $this->supervisaCentro($usuario, $centro);
    }

    /**
     * Supervisión adscrita directamente al centro (la dirección lo está).
     *
     * @param User $usuario
     * @param Centro $centro
     *
     * @return bool
     */
    private function supervisaCentro(User $usuario, Centro $centro): bool
    {
        // Pendiente D-0 (DS-2026-12-01-10): sustituir el rol `supervision` por el permiso `derivacion.supervisar`
        return $usuario->hasRole('supervision') && $this->centros->adscritoA($usuario, $centro);
    }
}
