<?php

namespace Modules\Agenda\Models;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Agenda\Database\Factories\EventoAgendaFactory;
use Modules\Agenda\Enums\CategoriaEvento;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\ModalidadEvento;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Sala;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\SesionActividadComunitaria;

/**
 * Evento en la agenda del centro.
 *
 * Bloqueo de tiempo sin ciudadano asociado (reuniones, formaciones, mesas
 * de coordinación). No genera historia social. Puede reservar un espacio
 * físico del centro y convocar a profesionales vía pivot evento_usuario.
 *
 * El tipo_evento referencia un valor de catalogos_sistema (grupo: tipo_evento_agenda).
 * No se modela como enum porque es puramente clasificatorio (Principio 3.10).
 *
 * @property int $id
 * @property int $centro_id
 * @property string $tipo_evento
 * @property string $titulo
 * @property string|null $descripcion
 * @property Carbon $fecha
 * @property string $hora_inicio
 * @property string $hora_fin
 * @property int|null $espacio_id FK a salas.id (sala de reuniones del centro)
 * @property int $creado_por_id
 * @property string|null $origen
 * @property string|null $notas
 * @property string $categoria interna / dinamizadora (CategoriaEvento)
 * @property string $estado programado / celebrado / cancelado (EstadoEvento)
 * @property string|null $modalidad centro / externa / en_linea (ModalidadEvento); null en los internos antiguos
 * @property string|null $ubicacion_externa Obligatoria en la modalidad externa
 * @property int $desplazamiento_ida_min Minutos bloqueados antes del evento (solo externa)
 * @property int $desplazamiento_vuelta_min Minutos bloqueados después del evento (solo externa)
 */
class EventoAgenda extends Model
{
    /** @use HasFactory<EventoAgendaFactory> */
    use HasFactory;

    use SoftDeletes;

    /**
     * Factoría del modelo (vive en el módulo).
     *
     * @return EventoAgendaFactory
     */
    protected static function newFactory(): EventoAgendaFactory
    {
        return EventoAgendaFactory::new();
    }

    /**
     * Al guardar, valida lugar y desplazamiento; al eliminar (baja lógica), sus convocados
     * recuperan los slots que bloqueaba.
     *
     * @return void
     */
    protected static function booted(): void
    {
        static::saving(fn (self $evento) => $evento->validarLugarYCategoria());
        static::deleted(fn (self $evento) => $evento->liberarSlots());
    }

    /**
     * Invariantes del evento (paso 1.1 de intervención comunitaria): sin modalidad externa no
     * hay desplazamiento (se guarda 0 / 0, TF-COM-22); la externa exige ubicación; un evento
     * dinamizador no tiene ciudadanos referenciados (RN-14).
     *
     * @return void
     *
     * @throws DomainException
     */
    public function validarLugarYCategoria(): void
    {
        if ($this->modalidad !== ModalidadEvento::Externa->value) {
            $this->desplazamiento_ida_min = 0;
            $this->desplazamiento_vuelta_min = 0;
        } elseif (trim((string) $this->ubicacion_externa) === '') {
            throw new DomainException('Una reunión o sesión externa necesita la dirección donde se celebra.');
        }

        if ((int) $this->desplazamiento_ida_min < 0 || (int) $this->desplazamiento_vuelta_min < 0) {
            throw new DomainException('El desplazamiento no puede ser negativo.');
        }

        if ($this->exists && $this->isDirty('categoria') && $this->esDinamizadora() && $this->ciudadanos()->exists()) {
            throw new DomainException('Un evento de la agenda dinamizadora no puede referenciar ciudadanos.');
        }
    }

    protected $table = 'eventos_agenda';

    protected $guarded = [];

    protected $casts = [
        'fecha' => 'date',
        'desplazamiento_ida_min' => 'integer',
        'desplazamiento_vuelta_min' => 'integer',
    ];

    /**
     * Centro al que pertenece el evento.
     *
     * @return BelongsTo<Centro, $this>
     */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /**
     * Sala del centro reservada por el evento, si existe.
     *
     * @return BelongsTo<Sala, $this>
     */
    public function espacio(): BelongsTo
    {
        return $this->belongsTo(Sala::class, 'espacio_id');
    }

    /**
     * Usuario que creó el evento.
     *
     * @return BelongsTo<User, $this>
     */
    public function creadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creado_por_id');
    }

    /**
     * Ciudadanos sobre los que trata el evento (mesa de caso, coordinación), sin
     * su presencia. No lo convierte en cita. Solo los ve quien tiene acceso a
     * su Historia Social (docs/modulo-citas.md §2.6).
     *
     * @return BelongsToMany<Ciudadano, $this, EventoCiudadano, 'pivot'>
     */
    public function ciudadanos(): BelongsToMany
    {
        // El pivote rechaza referenciar ciudadanos en un evento dinamizador (RN-14)
        return $this->belongsToMany(Ciudadano::class, 'evento_ciudadano', 'evento_agenda_id', 'ciudadano_id')
            ->using(EventoCiudadano::class)
            ->withoutGlobalScope(AmbitoUoScope::class)
            ->withTimestamps();
    }

    /**
     * Profesionales convocados al evento.
     *
     * @return BelongsToMany<User, $this, Pivot, 'pivot'>
     */
    public function profesionales(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'evento_usuario', 'evento_agenda_id', 'usuario_id')
            ->withPivot(['confirmado', 'notas'])
            ->withTimestamps();
    }

    /**
     * Reunión comunitaria de la que es evento, si la hay.
     *
     * @return HasOne<ReunionComunitaria, $this>
     */
    public function reunionComunitaria(): HasOne
    {
        return $this->hasOne(ReunionComunitaria::class, 'evento_agenda_id');
    }

    /**
     * Sesión de actividad comunitaria de la que es evento, si la hay.
     *
     * @return HasOne<SesionActividadComunitaria, $this>
     */
    public function sesionActividadComunitaria(): HasOne
    {
        return $this->hasOne(SesionActividadComunitaria::class, 'evento_agenda_id');
    }

    /**
     * Filtra eventos de una fecha concreta.
     *
     * @param Builder<EventoAgenda> $query
     * @param Carbon|string $fecha
     *
     * @return Builder<EventoAgenda>
     */
    public function scopeDelDia(Builder $query, Carbon|string $fecha): Builder
    {
        return $query->where('fecha', $fecha);
    }

    /**
     * Filtra eventos de un centro.
     *
     * @param Builder<EventoAgenda> $query
     *
     * @return Builder<EventoAgenda>
     */
    public function scopeDelCentro(Builder $query, int $centroId): Builder
    {
        return $query->where('centro_id', $centroId);
    }

    /**
     * Filtra eventos en los que participa un profesional.
     *
     * @param Builder<EventoAgenda> $query
     *
     * @return Builder<EventoAgenda>
     */
    public function scopeDelProfesional(Builder $query, int $usuarioId): Builder
    {
        return $query->whereHas('profesionales', fn (Builder $q) => $q->where('users.id', $usuarioId));
    }

    /**
     * Franja que el evento ocupa en la agenda de sus convocados: su hora más el desplazamiento
     * de ida antes y el de vuelta después (paso 1.2 de intervención comunitaria). En los
     * eventos internos el desplazamiento es 0 y la franja es la hora del evento.
     *
     * @return array{inicio: CarbonImmutable, fin: CarbonImmutable}
     */
    public function franjaBloqueo(): array
    {
        $dia = $this->fecha->toDateString();

        return [
            'inicio' => CarbonImmutable::parse("{$dia} {$this->hora_inicio}")->subMinutes((int) $this->desplazamiento_ida_min),
            'fin' => CarbonImmutable::parse("{$dia} {$this->hora_fin}")->addMinutes((int) $this->desplazamiento_vuelta_min),
        ];
    }

    /**
     * Si el evento es de la agenda dinamizadora (intervención comunitaria).
     *
     * @return bool
     */
    public function esDinamizadora(): bool
    {
        return $this->categoriaEnum() === CategoriaEvento::Dinamizadora;
    }

    /**
     * Si el evento está cancelado (no bloquea ni cubre slots).
     *
     * @return bool
     */
    public function estaCancelado(): bool
    {
        return $this->estado === EstadoEvento::Cancelado->value;
    }

    /**
     * Convoca a los profesionales al evento y bloquea sus slots disponibles.
     *
     * Para cada profesional, marca como 'bloqueado_evento' los slots 'disponible' que cubre
     * la franja del evento (`franjaBloqueo()`): en los internos, los que empiezan dentro de la
     * hora del evento, como siempre; en los dinamizadores, los que se solapan con la franja
     * ampliada por el desplazamiento (DS-2026-12-01-16). Los slots 'reservado' no se bloquean;
     * las citas confirmadas afectadas, con el mismo criterio, se devuelven como conflictos para
     * que el supervisor las gestione (RN-08).
     *
     * @param array<int> $usuarioIds IDs de los profesionales a convocar
     *
     * @return array<int, Collection<int, Cita>> Mapa usuarioId → citas en conflicto
     */
    public function agregarProfesionales(array $usuarioIds): array
    {
        $conflictos = [];
        $franja = $this->franjaBloqueo();

        foreach ($usuarioIds as $usuarioId) {
            $this->profesionales()->syncWithoutDetaching([$usuarioId]);

            if ($this->estaCancelado()) {
                continue;
            }

            $this->filtrarFranja(Slot::query(), $usuarioId, $franja['inicio'], $franja['fin'])
                ->where('estado', EstadoSlot::Disponible->value)
                ->update(['estado' => EstadoSlot::BloqueadoEvento->value]);

            $citasAfectadas = $this->citasAfectadas($usuarioId);

            if ($citasAfectadas->isNotEmpty()) {
                $conflictos[$usuarioId] = $citasAfectadas;
            }
        }

        return $conflictos;
    }

    /**
     * Citas confirmadas de un profesional que caen en la franja del evento, con el mismo
     * criterio que el bloqueo. Sirve también para previsualizar antes de guardar.
     *
     * @param int $usuarioId
     *
     * @return Collection<int, Cita>
     */
    public function citasAfectadas(int $usuarioId): Collection
    {
        $franja = $this->franjaBloqueo();

        return $this->filtrarFranja(Cita::query(), $usuarioId, $franja['inicio'], $franja['fin'], 'profesional_id')
            ->where('estado', EstadoCita::Confirmada->value)
            ->get();
    }

    /**
     * Devuelve a disponibles los slots que el evento bloqueó a todos sus convocados, salvo
     * los que siga cubriendo otro evento no cancelado del mismo profesional. Se llama al
     * cancelar y al eliminar el evento (ver booted()).
     *
     * @return int Número de slots liberados.
     */
    public function liberarTodo(): int
    {
        return $this->liberarProfesionales($this->profesionales()->pluck('users.id')->all());
    }

    /**
     * Alias de liberarTodo(), con el nombre que ya usaba la baja del evento.
     *
     * @return int Número de slots liberados.
     */
    public function liberarSlots(): int
    {
        return $this->liberarTodo();
    }

    /**
     * Devuelve a disponibles los slots de la franja del evento de esos profesionales, salvo
     * los que cubra otro evento no cancelado del mismo profesional. No los desconvoca: eso lo
     * hace quien llama, después.
     *
     * @param array<int> $usuarioIds
     *
     * @return int Número de slots liberados.
     */
    public function liberarProfesionales(array $usuarioIds): int
    {
        $franja = $this->franjaBloqueo();
        $liberados = 0;

        foreach ($usuarioIds as $usuarioId) {
            $liberados += $this->liberarEnFranja((int) $usuarioId, $franja['inicio'], $franja['fin']);
        }

        return $liberados;
    }

    /**
     * Ajusta el bloqueo de todos los convocados tras cambiar la fecha, la hora, la modalidad
     * o el desplazamiento: libera lo que quedaba en la franja anterior y no en la nueva (si no
     * lo cubre otro evento) y bloquea lo nuevo. Devuelve las citas afectadas en la franja nueva.
     *
     * @param array{inicio: CarbonImmutable, fin: CarbonImmutable} $franjaAnterior franjaBloqueo() antes del cambio
     *
     * @return array<int, Collection<int, Cita>> Mapa usuarioId → citas en conflicto
     */
    public function recalcularBloqueo(array $franjaAnterior): array
    {
        $convocados = $this->profesionales()->pluck('users.id')->all();

        foreach ($convocados as $usuarioId) {
            $this->liberarEnFranja((int) $usuarioId, $franjaAnterior['inicio'], $franjaAnterior['fin']);
        }

        // Lo que la franja nueva cubre vuelve a bloquearse (también lo recién liberado que solapa)
        return $this->agregarProfesionales($convocados);
    }

    /**
     * Si el evento cubre un slot de esa hora: en los internos, si el slot empieza dentro de la
     * hora del evento; en los dinamizadores, si se solapa con la franja ampliada.
     *
     * @param string $horaInicio Hora de inicio del slot (H:i o H:i:s).
     * @param string $horaFin Hora de fin del slot.
     *
     * @return bool
     */
    public function cubre(string $horaInicio, string $horaFin): bool
    {
        $franja = $this->franjaBloqueo();
        $dia = $this->fecha->toDateString();
        $inicio = CarbonImmutable::parse("{$dia} {$horaInicio}");
        $fin = CarbonImmutable::parse("{$dia} {$horaFin}");

        if ($this->esDinamizadora()) {
            return $inicio->lt($franja['fin']) && $fin->gt($franja['inicio']);
        }

        return $inicio->gte($franja['inicio']) && $inicio->lt($franja['fin']);
    }

    /**
     * Libera los slots bloqueados de un profesional en una franja, salvo los que cubra otro
     * evento no cancelado suyo ese día.
     *
     * @param int $usuarioId
     * @param CarbonImmutable $inicio
     * @param CarbonImmutable $fin
     *
     * @return int Slots liberados.
     */
    private function liberarEnFranja(int $usuarioId, CarbonImmutable $inicio, CarbonImmutable $fin): int
    {
        $otrosEventos = static::query()
            ->whereKeyNot($this->id)
            ->where('centro_id', $this->centro_id)
            ->where('fecha', $inicio->toDateString())
            ->where('estado', '!=', EstadoEvento::Cancelado->value)
            ->delProfesional($usuarioId)
            ->get();

        $slots = $this->filtrarFranja(Slot::query(), $usuarioId, $inicio, $fin)
            ->where('estado', EstadoSlot::BloqueadoEvento->value)
            ->get(['id', 'hora_inicio', 'hora_fin']);

        // Un slot que cubre otro evento vigente del profesional sigue bloqueado (TF-COM-27)
        $ids = $slots->reject(fn (Slot $slot) => $otrosEventos->contains(
            fn (self $otro) => $otro->cubre($slot->hora_inicio, $slot->hora_fin),
        ))->pluck('id');

        return Slot::whereIn('id', $ids)->update(['estado' => EstadoSlot::Disponible->value]);
    }

    /**
     * Limita una consulta de slots o citas a las de un profesional, del centro del evento, que
     * caen en la franja con el criterio de su categoría (ver cubre()).
     *
     * @template TModelo of Model
     *
     * @param Builder<TModelo> $query
     * @param int $usuarioId
     * @param CarbonImmutable $inicio
     * @param CarbonImmutable $fin
     * @param string $columnaUsuario Columna del profesional (`usuario_id` en slots, `profesional_id` en citas).
     *
     * @return Builder<TModelo>
     */
    private function filtrarFranja(Builder $query, int $usuarioId, CarbonImmutable $inicio, CarbonImmutable $fin, string $columnaUsuario = 'usuario_id'): Builder
    {
        $query->where($columnaUsuario, $usuarioId)
            ->where('centro_id', $this->centro_id)
            ->where('fecha', $inicio->toDateString());

        if ($this->esDinamizadora()) {
            // Se solapa: empieza antes del fin de la franja y acaba después de su inicio
            return $query->where('hora_inicio', '<', $fin->format('H:i:s'))
                ->where('hora_fin', '>', $inicio->format('H:i:s'));
        }

        return $query->where('hora_inicio', '>=', $inicio->format('H:i:s'))
            ->where('hora_inicio', '<', $fin->format('H:i:s'));
    }

    /**
     * Categoría como enum (los eventos anteriores a la columna son internos).
     *
     * @return CategoriaEvento
     */
    private function categoriaEnum(): CategoriaEvento
    {
        return CategoriaEvento::tryFrom((string) $this->categoria) ?? CategoriaEvento::Interna;
    }

    /**
     * Comprueba si el espacio asignado al evento ya está ocupado por otro evento simultáneo.
     *
     * Solo aplica cuando el evento tiene espacio_id. Si dos eventos comparten
     * espacio y sus franjas se solapan, el sistema debe avisar al supervisor
     * pero no bloquear la creación del evento (principio de aviso sin bloqueo).
     *
     * @return bool true si existe conflicto de espacio
     */
    public function detectarConflictoEspacio(): bool
    {
        if (! $this->espacio_id) {
            return false;
        }

        return EventoAgenda::where('espacio_id', $this->espacio_id)
            ->where('fecha', $this->fecha->toDateString())
            ->where('id', '!=', $this->id)
            ->whereNull('deleted_at')
            ->where('hora_inicio', '<', $this->hora_fin)
            ->where('hora_fin', '>', $this->hora_inicio)
            ->exists();
    }
}
