<?php

namespace Modules\Intervencion\Services;

use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Documentos\Services\RetencionService;

/**
 * Cierre y reapertura de una Historia Social (B19, DS-2026-12-03-05).
 *
 * Al cerrar, los documentos de la historia quedan retenidos (`intervencion_cerrada`) y
 * `documentos:proponer-destruccion` no los propone; al reabrir, esas retenciones se
 * levantan. Quién puede, lo decide `HistoriaSocialPolicy::cerrar()` y `reabrir()`.
 */
class CierreHistoriaService
{
    public function __construct(private RetencionService $retenciones) {}

    /**
     * @throws AuthorizationException si el usuario no puede cerrarla
     * @throws \DomainException si tiene prescripciones en curso (`HistoriaSocial::cerrar()`)
     */
    public function cerrar(HistoriaSocial $historia, User $actor): HistoriaSocial
    {
        Gate::forUser($actor)->authorize('cerrar', $historia);

        return DB::transaction(function () use ($historia, $actor): HistoriaSocial {
            $bloqueada = HistoriaSocial::withoutGlobalScopes()->lockForUpdate()->findOrFail($historia->id);
            Gate::forUser($actor)->authorize('cerrar', $bloqueada);

            $bloqueada->cerrar();
            $this->retenciones->retenerPorCierreDeHistoria($bloqueada, $actor);

            return $bloqueada;
        });
    }

    /**
     * La historia vuelve a estado «abierta».
     *
     * @throws AuthorizationException si el usuario no puede reabrirla o no está cerrada
     */
    public function reabrir(HistoriaSocial $historia, User $actor): HistoriaSocial
    {
        Gate::forUser($actor)->authorize('reabrir', $historia);

        return DB::transaction(function () use ($historia, $actor): HistoriaSocial {
            $bloqueada = HistoriaSocial::withoutGlobalScopes()->lockForUpdate()->findOrFail($historia->id);
            Gate::forUser($actor)->authorize('reabrir', $bloqueada);

            $bloqueada->update(['estado' => 'abierta']);
            $this->retenciones->levantarPorReaperturaDeHistoria($bloqueada);

            return $bloqueada;
        });
    }
}
