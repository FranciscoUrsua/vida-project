<?php

namespace Modules\Usuarios\Contracts;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Modules\Usuarios\Models\AprobacionRevision;

/**
 * Lo que necesita aprobación previa (§2.8): un rol o una adscripción nueva que ampliaría el alcance
 * de un rol ya aprobado (DS-2026-12-27-02).
 *
 * @phpstan-require-extends Model
 */
interface SolicitudAprobable
{
    /** @return MorphMany<AprobacionRevision, covariant Model> */
    public function revisiones(): MorphMany;

    /** El propio registro, para la auditoría. */
    public function modelo(): Model;

    public function destinatario(): ?User;

    public function estaPendiente(): bool;

    /** Quien hizo la asignación; los autores de las revisiones van en ellas. */
    public function solicitanteId(): ?int;

    /**
     * UO de la persona si la solicitud se activara ahora.
     *
     * @return list<int>
     */
    public function ambitoReal(): array;

    /**
     * UO que hay que aprobar. Con un rol, todas; con una ampliación, solo la nueva.
     *
     * @return list<int>
     */
    public function uosPorAprobar(): array;

    /** Si la revisión describe aún el ámbito real; si no, hay que reformular. */
    public function ambitoVigente(AprobacionRevision $revision): bool;

    /** Qué se pide, para listados y avisos: «el rol «supervision»». */
    public function descripcion(): string;

    /** Efecto de la aprobación completa. Solo lo llama `ResolucionRolesService`. */
    public function activar(): void;

    /** Clave para formularios que mezclan los dos tipos: «rol-12». */
    public function clave(): string;
}
