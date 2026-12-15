<?php

namespace Modules\Organizacion\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Organizacion\Services\IdentidadMunicipio;
use RuntimeException;

/**
 * Sección censal del INE: unidad territorial más fina de VIDA.
 *
 * La geocodificación devuelve la sección de cada dirección y con ella se
 * resuelve el centro que la atiende, sin consulta espacial
 * (docs/modulo-asignacion.md §3.2). El número de sección solo es único dentro
 * de su distrito: la clave global es el código INE de 10 dígitos.
 *
 * @property int $id
 * @property int $distrito_id
 * @property int|null $barrio_id
 * @property string $codigo_ine Código INE de 10 dígitos: municipio (5), distrito (2) y sección (3).
 * @property string $codigo_en_distrito Número dentro del distrito, ej: 28.
 * @property bool $activa
 * @property Carbon|null $vigente_desde
 * @property Carbon|null $vigente_hasta
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Distrito $distrito
 * @property-read Barrio|null $barrio
 *
 * @see docs/modulo-asignacion.md §2
 */
class SeccionCensal extends Model
{
    /** @var string */
    protected $table = 'secciones_censales';

    /** @var list<string> */
    protected $fillable = [
        'distrito_id',
        'barrio_id',
        'codigo_ine',
        'codigo_en_distrito',
        'activa',
        'vigente_desde',
        'vigente_hasta',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'activa' => 'boolean',
        'vigente_desde' => 'date',
        'vigente_hasta' => 'date',
    ];

    /**
     * Construye el código INE de 10 dígitos a partir de los códigos de distrito
     * y sección tal como los devuelve la BDC (sin ceros a la izquierda).
     *
     * @param string $distrito Código de distrito, ej: 21 o 2.
     *                         El prefijo es el código INE del municipio configurado: sin él, falla en vez de suponer uno.
     * @param string $distrito Código de distrito, ej: 21 o 2.
     * @param string $seccion Número de sección dentro del distrito, ej: 28.
     *
     * @throws RuntimeException si el municipio no tiene código INE.
     */
    public static function codigoIne(string $distrito, string $seccion): string
    {
        $prefijo = app(IdentidadMunicipio::class)->codigoIne();
        if ($prefijo === '') {
            throw new RuntimeException('Falta el código INE del municipio: carga el paquete municipal o configúralo (clave codigo_ine).');
        }

        return $prefijo
            .str_pad(ltrim($distrito, '0') ?: '0', 2, '0', STR_PAD_LEFT)
            .str_pad(ltrim($seccion, '0') ?: '0', 3, '0', STR_PAD_LEFT);
    }

    /** @return BelongsTo<Distrito, $this> */
    public function distrito(): BelongsTo
    {
        return $this->belongsTo(Distrito::class, 'distrito_id');
    }

    /** @return BelongsTo<Barrio, $this> */
    public function barrio(): BelongsTo
    {
        return $this->belongsTo(Barrio::class, 'barrio_id');
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}
