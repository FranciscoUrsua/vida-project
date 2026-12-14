<?php

namespace Modules\Agenda\Models;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;
use Modules\Agenda\Database\Factories\PerfilHorarioProfesionalFactory;
use Modules\Centro\Models\Centro;

/**
 * Perfil horario de un profesional en un centro concreto.
 *
 * Define la jornada semanal y las franjas habituales de trabajo. Un profesional
 * puede tener perfiles en varios centros (profesionales itinerantes). Solo puede
 * existir un perfil activo por combinación (usuario_id, centro_id) en cada momento;
 * este constraint se valida en capa de aplicación, no en base de datos.
 *
 * @property int $id
 * @property int $usuario_id
 * @property int $centro_id
 * @property float $jornada_semanal_horas
 * @property array<array-key, mixed> $horario_habitual Franjas por día ISO (1 = lunes); JSON sin validar, quien lo lee comprueba la forma.
 * @property Carbon $vigente_desde
 * @property Carbon|null $vigente_hasta
 * @property bool $activo
 * @property bool $pendiente_verificar Creado por defecto con el horario del centro y aún no revisado por el supervisor («horario no personalizado»).
 * @property string|null $notas
 */
class PerfilHorarioProfesional extends Model
{
    /** @use HasFactory<PerfilHorarioProfesionalFactory> */
    use HasFactory;

    protected static function newFactory(): PerfilHorarioProfesionalFactory
    {
        return PerfilHorarioProfesionalFactory::new();
    }

    /**
     * Valida que no exista ya un perfil activo para la misma combinación
     * (usuario_id, centro_id) antes de persistir.
     *
     * La restricción se aplica en capa de aplicación (no en BD) porque un
     * profesional puede tener varios perfiles históricos inactivos para el
     * mismo centro, y solo uno vigente y activo a la vez.
     */
    protected static function booted(): void
    {
        static::saving(function (PerfilHorarioProfesional $perfil) {
            if (! $perfil->activo) {
                return;
            }

            $existe = static::where('usuario_id', $perfil->usuario_id)
                ->where('centro_id', $perfil->centro_id)
                ->where('activo', true)
                ->when($perfil->exists, fn (Builder $q) => $q->where('id', '!=', $perfil->id))
                ->exists();

            if ($existe) {
                throw new LogicException(
                    'Ya existe un perfil horario activo para este profesional en este centro.'
                );
            }
        });
    }

    protected $table = 'perfiles_horario_profesional';

    protected $guarded = [];

    protected $casts = [
        'horario_habitual' => 'array',
        'jornada_semanal_horas' => 'decimal:2',
        'vigente_desde' => 'date',
        'vigente_hasta' => 'date',
        'activo' => 'boolean',
        'pendiente_verificar' => 'boolean',
    ];

    /**
     * Profesional al que pertenece el perfil horario.
     *
     * @return BelongsTo<User, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<Centro, $this> */
    public function centro(): BelongsTo
    {
        return $this->belongsTo(Centro::class);
    }

    /**
     * Líneas de cuadrante asociadas al perfil.
     *
     * @return HasMany<LineaCuadrante, $this>
     */
    public function lineasCuadrante(): HasMany
    {
        return $this->hasMany(LineaCuadrante::class, 'usuario_id', 'usuario_id');
    }

    /**
     * @param Builder<PerfilHorarioProfesional> $query
     *
     * @return Builder<PerfilHorarioProfesional>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * @param Builder<PerfilHorarioProfesional> $query
     *
     * @return Builder<PerfilHorarioProfesional>
     */
    public function scopeDelCentro(Builder $query, int $centroId): Builder
    {
        return $query->where('centro_id', $centroId);
    }

    /**
     * Filtra perfiles vigentes en la fecha actual.
     *
     * @param Builder<PerfilHorarioProfesional> $query
     *
     * @return Builder<PerfilHorarioProfesional>
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->vigentesEn(now());
    }

    /**
     * Perfiles vigentes en una fecha o, con `$hasta`, cuya vigencia se solapa con el periodo (el mes
     * de un cuadrante).
     *
     * @param Builder<PerfilHorarioProfesional> $query
     *
     * @return Builder<PerfilHorarioProfesional>
     */
    public function scopeVigentesEn(Builder $query, CarbonInterface $desde, ?CarbonInterface $hasta = null): Builder
    {
        return $query->where('vigente_desde', '<=', ($hasta ?? $desde)->toDateString())
            ->where(fn (Builder $q) => $q->whereNull('vigente_hasta')->orWhere('vigente_hasta', '>=', $desde->toDateString()));
    }
}
