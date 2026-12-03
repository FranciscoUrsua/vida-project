<?php

namespace Modules\Documentos\Services;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Documentos\Enums\EstadoDocumento;
use Modules\Documentos\Enums\MotivoRetencion;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Models\DocumentoRetencion;
use Modules\Documentos\Models\DocumentoVersion;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\Valoracion;

/**
 * Crea y levanta retenciones sobre documentos o versiones concretas.
 *
 * El cierre de una Historia Social crea las retenciones «intervención cerrada» y su
 * reapertura las levanta (B19, DS-2026-12-03-05 y DS-2026-12-03-13).
 */
class RetencionService
{
    /**
     * Retiene un documento entero o una de sus versiones.
     *
     * @param Documento $documento Documento retenido.
     * @param MotivoRetencion $motivo Motivo de la retención.
     * @param User $usuario Quien la crea.
     * @param DocumentoVersion|null $version Versión concreta; null = todo el documento.
     * @param Model|null $retenedor Entidad que causa la retención.
     * @param Carbon|null $hasta Fin; null = indefinida.
     * @param string|null $observaciones Observaciones libres.
     *
     * @return DocumentoRetencion
     *
     * @throws \InvalidArgumentException si la versión no es de ese documento
     */
    public function retener(
        Documento $documento,
        MotivoRetencion $motivo,
        User $usuario,
        ?DocumentoVersion $version = null,
        ?Model $retenedor = null,
        ?Carbon $hasta = null,
        ?string $observaciones = null,
    ): DocumentoRetencion {
        if ($version !== null && $version->documento_id !== $documento->id) {
            throw new \InvalidArgumentException('La versión no pertenece al documento.');
        }

        return $documento->retenciones()->create([
            'documento_version_id' => $version?->id,
            'motivo' => $motivo,
            'retenedor_type' => $retenedor?->getMorphClass(),
            'retenedor_id' => $retenedor?->getKey(),
            'desde' => now(),
            'hasta' => $hasta,
            'observaciones' => $observaciones,
            'creado_por' => $usuario->id,
        ]);
    }

    /**
     * Retiene los documentos de una Historia Social al cerrarla.
     *
     * Son los que tienen un vínculo activo con la persona de la historia o con sus planes
     * y valoraciones, salvo los destruidos. Cada retención dura, desde el cierre, los
     * `conservacion_anyos` del tipo documental, o es indefinida si el tipo no tiene plazo
     * (DS-2026-12-03-13). Un documento ya retenido por esta historia no se vuelve a retener.
     *
     * @return int Retenciones creadas.
     */
    public function retenerPorCierreDeHistoria(HistoriaSocial $historia, User $usuario): int
    {
        $yaRetenidos = DocumentoRetencion::query()
            ->activas()
            ->where('motivo', MotivoRetencion::IntervencionCerrada)
            ->where('retenedor_type', $historia->getMorphClass())
            ->where('retenedor_id', $historia->getKey())
            ->pluck('documento_id');

        $documentos = Documento::query()
            ->with('tipo')
            ->where('estado', '!=', EstadoDocumento::Destruido)
            ->whereNotIn('id', $yaRetenidos)
            ->whereHas('vinculosActivos', function (Builder $vinculo) use ($historia): void {
                $vinculo->where(function (Builder $q) use ($historia): void {
                    $q->where(fn (Builder $c) => $c->where('vinculable_type', (new Ciudadano)->getMorphClass())->where('vinculable_id', $historia->ciudadano_id))
                        ->orWhere(fn (Builder $p) => $p->where('vinculable_type', (new PlanDeIntervencion)->getMorphClass())
                            ->whereIn('vinculable_id', PlanDeIntervencion::withoutGlobalScopes()->where('historia_id', $historia->id)->select('id')))
                        ->orWhere(fn (Builder $v) => $v->where('vinculable_type', (new Valoracion)->getMorphClass())
                            ->whereIn('vinculable_id', Valoracion::withoutGlobalScopes()->where('historia_id', $historia->id)->select('id')));
                });
            })
            ->get();

        foreach ($documentos as $documento) {
            $anyos = $documento->tipo->conservacion_anyos;
            $this->retener(
                $documento,
                MotivoRetencion::IntervencionCerrada,
                $usuario,
                retenedor: $historia,
                hasta: $anyos !== null ? now()->addYears($anyos) : null,
            );
        }

        return $documentos->count();
    }

    /**
     * Levanta, al reabrir la Historia Social, las retenciones que creó su cierre.
     *
     * No se borran: quedan con `hasta` en este momento (el pasado no se reescribe).
     *
     * @return int Retenciones levantadas.
     */
    public function levantarPorReaperturaDeHistoria(HistoriaSocial $historia): int
    {
        return DocumentoRetencion::query()
            ->activas()
            ->where('motivo', MotivoRetencion::IntervencionCerrada)
            ->where('retenedor_type', $historia->getMorphClass())
            ->where('retenedor_id', $historia->getKey())
            ->update(['hasta' => now(), 'updated_at' => now()]);
    }
}
