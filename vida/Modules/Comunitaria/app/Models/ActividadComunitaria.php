<?php

namespace Modules\Comunitaria\Models;

use App\Contracts\AuditableModel;
use App\Models\User;
use App\Traits\Auditable;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Centro;
use Modules\Comunitaria\Enums\EstadoActividadComunitaria;
use Modules\Comunitaria\Enums\EstadoSesionComunitaria;

/**
 * Actividad comunitaria de sensibilización o de formación de un centro (§2.6 del diseño). No es
 * la `Actividad` con inscripción: no tiene participantes identificados, solo el recuento por
 * sesión (RN-09). Se organiza con uno o varios vínculos activos del centro. Solo se escribe desde
 * ActividadComunitariaService y solo se borra si sigue acordada sin sesiones (RN-13).
 *
 * @property int $id
 * @property int $centro_id
 * @property string $titulo
 * @property string $tipo_actividad Catálogo comunitaria.tipo_actividad
 * @property string $tematica_principal Catálogo comunitaria.tematica
 * @property string|null $descripcion
 * @property int|null $reunion_origen_id
 * @property EstadoActividadComunitaria $estado
 * @property string|null $valoracion
 * @property string|null $motivo_cancelacion
 * @property int|null $creada_por_id
 * @property-read Centro $centro
 */
class ActividadComunitaria extends Model implements AuditableModel
{
    use Auditable;
    use Versionable;

    protected $table = 'actividades_comunitarias';

    protected $guarded = ['id'];

    protected $casts = [
        'estado' => EstadoActividadComunitaria::class,
    ];

    /**
     * Centro que la organiza.
     *
     * @return BelongsTo<Centro, $this>
     */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /**
     * Reunión comunitaria en la que se acordó.
     *
     * @return BelongsTo<ReunionComunitaria, $this>
     */
    public function reunionOrigen(): BelongsTo
    {
        return $this->belongsTo(ReunionComunitaria::class, 'reunion_origen_id');
    }

    /**
     * Vínculos con los que se organiza.
     *
     * @return BelongsToMany<VinculoComunitario, $this>
     */
    public function vinculos(): BelongsToMany
    {
        return $this->belongsToMany(VinculoComunitario::class, 'actividad_comunitaria_vinculo', 'actividad_comunitaria_id', 'vinculo_comunitario_id');
    }

    /**
     * Sesiones, de la primera a la última.
     *
     * @return HasMany<SesionActividadComunitaria, $this>
     */
    public function sesiones(): HasMany
    {
        return $this->hasMany(SesionActividadComunitaria::class, 'actividad_comunitaria_id')->orderBy('id');
    }

    /**
     * Quién la creó.
     *
     * @return BelongsTo<User, $this>
     */
    public function creadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creada_por_id');
    }

    /**
     * Claves de las temáticas secundarias.
     *
     * @return list<string>
     */
    public function tematicasSecundarias(): array
    {
        return DB::table('actividad_comunitaria_tematica')->where('actividad_comunitaria_id', $this->id)->orderBy('tematica')->pluck('tematica')->all();
    }

    /**
     * Claves del público objetivo.
     *
     * @return list<string>
     */
    public function publicos(): array
    {
        return DB::table('actividad_comunitaria_publico')->where('actividad_comunitaria_id', $this->id)->orderBy('publico')->pluck('publico')->all();
    }

    /**
     * Sustituye temáticas secundarias y público objetivo.
     *
     * @param list<string> $tematicas
     * @param list<string> $publicos
     *
     * @return void
     */
    public function sincronizarClasificacion(array $tematicas, array $publicos): void
    {
        DB::table('actividad_comunitaria_tematica')->where('actividad_comunitaria_id', $this->id)->delete();
        DB::table('actividad_comunitaria_tematica')->insert(array_map(fn (string $t) => ['actividad_comunitaria_id' => $this->id, 'tematica' => $t], array_values(array_unique($tematicas))));
        DB::table('actividad_comunitaria_publico')->where('actividad_comunitaria_id', $this->id)->delete();
        DB::table('actividad_comunitaria_publico')->insert(array_map(fn (string $p) => ['actividad_comunitaria_id' => $this->id, 'publico' => $p], array_values(array_unique($publicos))));
    }

    /**
     * Duración total en minutos de las sesiones no canceladas (hora del evento, sin desplazamiento).
     *
     * @return int
     */
    public function duracionTotalMinutos(): int
    {
        return (int) $this->sesiones()->with('evento')->get()
            ->reject(fn (SesionActividadComunitaria $s) => $s->estado === EstadoSesionComunitaria::Cancelada)
            ->sum(fn (SesionActividadComunitaria $s) => $s->duracionMinutos());
    }

    /**
     * Asistentes de las sesiones realizadas, por casilla y en total (RN-09).
     *
     * @return array{hombres: int, mujeres: int, otros: int, total: int}
     */
    public function asistentes(): array
    {
        $realizadas = $this->sesiones()->where('estado', EstadoSesionComunitaria::Realizada->value)->get();
        $hombres = (int) $realizadas->sum('asistentes_hombres');
        $mujeres = (int) $realizadas->sum('asistentes_mujeres');
        $otros = (int) $realizadas->sum('asistentes_otros');

        return ['hombres' => $hombres, 'mujeres' => $mujeres, 'otros' => $otros, 'total' => $hombres + $mujeres + $otros];
    }
}
