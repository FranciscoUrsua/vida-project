<?php

namespace Modules\Comunitaria\Models;

use App\Contracts\AuditableModel;
use App\Models\User;
use App\Traits\Auditable;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Modules\Agenda\Models\EventoAgenda;

/**
 * Reunión comunitaria de un centro con un espacio o una entidad (§2.5 del diseño). Es un evento
 * de la agenda dinamizadora: la fecha, la hora, el lugar, el desplazamiento, los convocados y
 * el estado viven en el evento. Aquí van el vínculo, la preparación (objetivos y orden del día),
 * el cierre (notas, acuerdos, acta y contactos asistentes, RN-12) y la cancelación. Los textos son
 * libres y sin datos de ciudadanos (RN-14). Solo se escribe desde ReunionComunitariaService.
 *
 * @property int $id
 * @property int $evento_agenda_id
 * @property int $vinculo_comunitario_id
 * @property string|null $objetivos Preparación (DS-2026-12-01-19)
 * @property string|null $orden_del_dia Preparación (DS-2026-12-01-19)
 * @property string|null $notas Sin datos de ciudadanos (RN-14)
 * @property string|null $acuerdos
 * @property string|null $acta Cierre (DS-2026-12-01-19)
 * @property int|null $cerrada_por_id
 * @property Carbon|null $cerrada_en
 * @property string|null $motivo_cancelacion
 * @property int|null $cancelada_por_id
 * @property Carbon|null $cancelada_en
 * @property-read EventoAgenda $evento
 * @property-read VinculoComunitario $vinculo
 */
class ReunionComunitaria extends Model implements AuditableModel
{
    use Auditable;
    use Versionable;

    protected $table = 'reuniones_comunitarias';

    protected $guarded = ['id'];

    protected $casts = [
        'cerrada_en' => 'datetime',
        'cancelada_en' => 'datetime',
    ];

    /**
     * Evento de agenda de la reunión.
     *
     * @return BelongsTo<EventoAgenda, $this>
     */
    public function evento(): BelongsTo
    {
        return $this->belongsTo(EventoAgenda::class, 'evento_agenda_id');
    }

    /**
     * Vínculo del centro con el espacio o la entidad.
     *
     * @return BelongsTo<VinculoComunitario, $this>
     */
    public function vinculo(): BelongsTo
    {
        return $this->belongsTo(VinculoComunitario::class, 'vinculo_comunitario_id');
    }

    /**
     * Contactos del espacio o la entidad que asistieron.
     *
     * @return BelongsToMany<ContactoComunitario, $this>
     */
    public function contactosAsistentes(): BelongsToMany
    {
        return $this->belongsToMany(ContactoComunitario::class, 'reunion_contacto_comunitario', 'reunion_comunitaria_id', 'contacto_comunitario_id');
    }

    /**
     * Quién la cerró.
     *
     * @return BelongsTo<User, $this>
     */
    public function cerradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cerrada_por_id');
    }
}
