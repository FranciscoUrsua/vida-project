<?php

namespace Modules\Comunitaria\Models;

use App\Contracts\AuditableModel;
use App\Models\User;
use App\Traits\Auditable;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Comunitaria\Enums\EstadoSesionComunitaria;

/**
 * Sesión de una actividad comunitaria (§2.6.1 del diseño). Crea un evento de la agenda
 * dinamizadora con sus profesionales, lugar y desplazamiento, que viven en el evento. Aquí van el
 * estado y el recuento de asistentes por sexo al cerrarla (RN-09, RN-12), sin identificar a nadie.
 *
 * @property int $id
 * @property int $actividad_comunitaria_id
 * @property int $evento_agenda_id
 * @property EstadoSesionComunitaria $estado
 * @property int|null $asistentes_hombres
 * @property int|null $asistentes_mujeres
 * @property int|null $asistentes_otros
 * @property int|null $cerrada_por_id
 * @property Carbon|null $cerrada_en
 * @property string|null $motivo_cancelacion
 * @property-read ActividadComunitaria $actividad
 * @property-read EventoAgenda $evento
 */
class SesionActividadComunitaria extends Model implements AuditableModel
{
    use Auditable;
    use Versionable;

    protected $table = 'sesiones_actividad_comunitaria';

    protected $guarded = ['id'];

    protected $casts = [
        'estado' => EstadoSesionComunitaria::class,
        'asistentes_hombres' => 'integer',
        'asistentes_mujeres' => 'integer',
        'asistentes_otros' => 'integer',
        'cerrada_en' => 'datetime',
    ];

    /**
     * Actividad de la sesión.
     *
     * @return BelongsTo<ActividadComunitaria, $this>
     */
    public function actividad(): BelongsTo
    {
        return $this->belongsTo(ActividadComunitaria::class, 'actividad_comunitaria_id');
    }

    /**
     * Evento de agenda de la sesión.
     *
     * @return BelongsTo<EventoAgenda, $this>
     */
    public function evento(): BelongsTo
    {
        return $this->belongsTo(EventoAgenda::class, 'evento_agenda_id');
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

    /**
     * Total de asistentes (las tres casillas).
     *
     * @return int
     */
    public function totalAsistentes(): int
    {
        return (int) $this->asistentes_hombres + (int) $this->asistentes_mujeres + (int) $this->asistentes_otros;
    }

    /**
     * Duración de la sesión en minutos (hora del evento, sin desplazamiento).
     *
     * @return int
     */
    public function duracionMinutos(): int
    {
        $evento = $this->evento;

        return (int) Carbon::parse($evento->hora_inicio)->diffInMinutes(Carbon::parse($evento->hora_fin));
    }
}
