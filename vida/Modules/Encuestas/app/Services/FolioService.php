<?php

namespace Modules\Encuestas\Services;

use App\Enums\AccionAuditEnum;
use App\Models\User;
use App\Services\AuditService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Models\EncuestaFolio;

/**
 * Anulación de folios (paso 4.4, RN-12: se anula la hoja perdida o estropeada, nunca una
 * respuesta). El folio no lleva auditoría (su paso a «grabado» no deja rastro), así que la
 * anulación se registra a mano: quién y por qué (§6 del diseño).
 */
class FolioService
{
    public const MAXIMO_MOTIVO = 500;

    public function __construct(private readonly AuditService $auditoria) {}

    /**
     * @throws AuthorizationException Si no es la supervisión del centro del folio ni tiene ámbito global.
     * @throws DomainException Sin motivo o si el folio no está pendiente.
     */
    public function anular(EncuestaFolio $folio, string $motivo, User $actor): void
    {
        Gate::forUser($actor)->authorize('anular', $folio);

        $motivo = trim($motivo);
        if ($motivo === '') {
            throw new DomainException('Indica el motivo de la anulación.');
        }
        if (mb_strlen($motivo) > self::MAXIMO_MOTIVO) {
            throw new DomainException('El motivo no puede pasar de '.self::MAXIMO_MOTIVO.' caracteres.');
        }

        DB::transaction(function () use ($folio, $motivo, $actor): void {
            $bloqueado = EncuestaFolio::query()->whereKey($folio->id)->lockForUpdate()->firstOrFail();
            if ($bloqueado->estado !== EstadoFolio::Pendiente) {
                throw new DomainException('Solo se anula un folio pendiente de grabar.');
            }

            $bloqueado->update(['estado' => EstadoFolio::Anulado, 'motivo_anulacion' => $motivo, 'anulado_por_id' => $actor->id]);
            $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actor, $bloqueado, [
                'evento' => 'anular_folio_encuesta',
                'resumen' => 'Anuló un folio de la encuesta de satisfacción',
                'motivo' => $motivo,
            ]);
        });

        $folio->refresh();
    }
}
