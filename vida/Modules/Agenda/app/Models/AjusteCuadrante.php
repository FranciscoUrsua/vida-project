<?php

namespace Modules\Agenda\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Ajuste de la supervisión al cuadrante de un profesional (DS-2026-12-03-07 y 11): sustituye, los
 * días de la semana indicados de ese mes, los huecos de cita de [hora_inicio, hora_inicio +
 * duración) por un hueco de su tipo de slot. Lo aplica AjusteCuadranteService.
 *
 * @property int $id
 * @property int $cuadrante_mes_id
 * @property int $usuario_id
 * @property int $tipo_slot_id
 * @property list<int> $dias_semana Días ISO (1 = lunes … 7 = domingo)
 * @property string $hora_inicio
 * @property int $duracion_min
 * @property int|null $creado_por_id
 * @property Carbon|null $deleted_at
 */
class AjusteCuadrante extends Model
{
    use SoftDeletes;

    protected $table = 'ajustes_cuadrante';

    protected $fillable = [
        'cuadrante_mes_id',
        'usuario_id',
        'tipo_slot_id',
        'dias_semana',
        'hora_inicio',
        'duracion_min',
        'creado_por_id',
    ];

    protected $casts = [
        'dias_semana' => 'array',
        'duracion_min' => 'integer',
    ];

    /** @return BelongsTo<CuadranteMes, $this> */
    public function cuadranteMes(): BelongsTo
    {
        return $this->belongsTo(CuadranteMes::class, 'cuadrante_mes_id');
    }

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    /** @return BelongsTo<TipoSlot, $this> */
    public function tipoSlot(): BelongsTo
    {
        return $this->belongsTo(TipoSlot::class, 'tipo_slot_id');
    }

    /** @return HasMany<Slot, $this> */
    public function slots(): HasMany
    {
        return $this->hasMany(Slot::class, 'ajuste_cuadrante_id');
    }

    public function inicioMin(): int
    {
        [$h, $m] = explode(':', $this->hora_inicio);

        return (int) $h * 60 + (int) $m;
    }

    public function finMin(): int
    {
        return $this->inicioMin() + $this->duracion_min;
    }

    public function aplicaA(Carbon $fecha): bool
    {
        return in_array($fecha->dayOfWeekIso, array_map('intval', $this->dias_semana), true);
    }

    /** «L, M, X 10:30–11:00» */
    public function resumen(): string
    {
        $letras = [1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'];
        $dias = collect($this->dias_semana)->map(fn ($d) => $letras[(int) $d] ?? '')->sort()->implode(', ');

        return sprintf('%s %s–%s', $dias, self::hora($this->inicioMin()), self::hora($this->finMin()));
    }

    public static function hora(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }
}
