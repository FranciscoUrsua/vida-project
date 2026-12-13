<?php

namespace Modules\Escalas\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Escalas\Database\Factories\TipoEscalaFactory;
use Modules\Escalas\Enums\TonoInterpretacion;

/**
 * Instrumento estandarizado de valoración.
 *
 * Define la estructura completa de una escala (secciones, ítems, opciones con valor numérico)
 * y su tabla de rangos de interpretación. Gestionada exclusivamente desde el backoffice de Filament.
 * Los profesionales aplican instancias de este instrumento mediante PaseEscala.
 *
 * @property int $id
 * @property string $nombre
 * @property string $codigo Identificador estable. Inmutable una vez que existen pases asociados.
 * @property string|null $descripcion
 * @property string|null $instrucciones_aplicacion
 * @property bool $confirmar_instrucciones
 * @property string|null $fuente Referencia bibliográfica del instrumento original.
 * @property array<string, mixed> $contextos
 * @property array<string, mixed> $schema Estructura de secciones e ítems (ver docs/modulo-escala.md §2.2)
 * @property array<string, mixed> $rangos_interpretacion Rangos del total (`rangos`) y por sección (`por_seccion`: modo y rangos con tono)
 * @property bool $activa
 */
class TipoEscala extends Model
{
    /** @use HasFactory<TipoEscalaFactory> */
    use HasFactory;

    protected $table = 'tipo_escalas';

    protected $fillable = [
        'nombre',
        'codigo',
        'descripcion',
        'instrucciones_aplicacion',
        'confirmar_instrucciones',
        'fuente',
        'contextos',
        'schema',
        'rangos_interpretacion',
        'activa',
    ];

    protected $casts = [
        'schema' => 'array',
        'rangos_interpretacion' => 'array',
        'contextos' => 'array',
        'activa' => 'boolean',
        'confirmar_instrucciones' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $model) {
            self::validarSchema($model->schema);
            self::validarRangos($model->rangos_interpretacion, $model->schema);
        });

        static::updating(function (self $model) {
            if (! $model->pases()->exists()) {
                return;
            }

            if ($model->isDirty('codigo')) {
                throw new \LogicException(
                    'El código de una escala es inmutable cuando ya existen pases asociados.'
                );
            }

            $schemaOriginal = $model->getOriginal('schema');
            if (is_string($schemaOriginal)) {
                $schemaOriginal = json_decode($schemaOriginal, true);
            }

            if ($model->isDirty('schema') && is_array($schemaOriginal)) {
                self::validarInmutabilidadItems($schemaOriginal, $model->schema);
            }
        });
    }

    /**
     * @throws \InvalidArgumentException
     */
    private static function validarSchema(mixed $schema): void
    {
        if (! is_array($schema) || ! isset($schema['secciones']) || ! is_array($schema['secciones'])) {
            throw new \InvalidArgumentException(
                'El schema de la escala debe ser un array con la clave "secciones".'
            );
        }

        if (empty($schema['secciones'])) {
            throw new \InvalidArgumentException('El schema debe contener al menos una sección.');
        }

        foreach ($schema['secciones'] as $seccion) {
            if (empty($seccion['items']) || ! is_array($seccion['items'])) {
                throw new \InvalidArgumentException(
                    'Cada sección del schema debe contener al menos un ítem.'
                );
            }

            foreach ($seccion['items'] as $item) {
                if (empty($item['opciones']) || ! is_array($item['opciones']) || count($item['opciones']) < 2) {
                    throw new \InvalidArgumentException(
                        'Cada ítem debe tener al menos dos opciones.'
                    );
                }
            }
        }
    }

    /**
     * Rangos del total y, opcionalmente, por sección (`por_seccion`, RN-PFE-15 y 16): sin
     * solapes ni huecos, en `porcentaje` de 0 a 100 exactos, tonos válidos y al menos una
     * interpretación (del total o de alguna sección).
     *
     * @throws \InvalidArgumentException
     */
    private static function validarRangos(mixed $rangosInterpretacion, mixed $schema): void
    {
        if (! is_array($rangosInterpretacion) || ! isset($rangosInterpretacion['rangos']) || ! is_array($rangosInterpretacion['rangos'])) {
            throw new \InvalidArgumentException(
                'Los rangos de interpretación deben ser un array con la clave "rangos".'
            );
        }

        $porSeccion = $rangosInterpretacion['por_seccion'] ?? [];
        if (! is_array($porSeccion)) {
            throw new \InvalidArgumentException('La interpretación por sección debe ser un array por id de sección.');
        }

        if ($rangosInterpretacion['rangos'] === [] && $porSeccion === []) {
            throw new \InvalidArgumentException('Debe definirse al menos un rango de interpretación, del total o de alguna sección.');
        }

        self::validarListaRangos($rangosInterpretacion['rangos'], 'del total');

        $idsSecciones = array_column(is_array($schema) ? ($schema['secciones'] ?? []) : [], 'id');
        foreach ($porSeccion as $seccionId => $config) {
            if (! in_array($seccionId, $idsSecciones, true)) {
                throw new \InvalidArgumentException("La sección «{$seccionId}» de la interpretación por sección no existe en la escala.");
            }

            $modo = is_array($config) ? ($config['modo'] ?? null) : null;
            if (! in_array($modo, ['absoluto', 'porcentaje'], true)) {
                throw new \InvalidArgumentException("El modo de la sección «{$seccionId}» debe ser «absoluto» o «porcentaje».");
            }

            $rangos = $config['rangos'] ?? null;
            if (! is_array($rangos) || $rangos === []) {
                throw new \InvalidArgumentException("La sección «{$seccionId}» necesita al menos un rango.");
            }

            self::validarListaRangos($rangos, "de la sección «{$seccionId}»");

            if ($modo === 'porcentaje' && (min(array_column($rangos, 'desde')) !== 0 || max(array_column($rangos, 'hasta')) !== 100)) {
                throw new \InvalidArgumentException("Los rangos en porcentaje de la sección «{$seccionId}» deben cubrir de 0 a 100.");
            }
        }
    }

    /**
     * @param array<int|string, mixed> $rangos
     *
     * @throws \InvalidArgumentException
     */
    private static function validarListaRangos(array $rangos, string $donde): void
    {
        foreach ($rangos as $rango) {
            if (! is_array($rango) || ! is_int($rango['desde'] ?? null) || ! is_int($rango['hasta'] ?? null) || $rango['desde'] > $rango['hasta']) {
                throw new \InvalidArgumentException("Cada rango {$donde} necesita «desde» y «hasta» enteros, con «desde» no mayor que «hasta».");
            }

            if (isset($rango['tono']) && TonoInterpretacion::tryFrom((string) $rango['tono']) === null) {
                throw new \InvalidArgumentException("El tono «{$rango['tono']}» de un rango {$donde} no es válido.");
            }
        }

        $rangos = array_values($rangos);
        usort($rangos, fn ($a, $b) => $a['desde'] <=> $b['desde']);

        for ($i = 0; $i < count($rangos) - 1; $i++) {
            $actual = $rangos[$i];
            $siguiente = $rangos[$i + 1];

            if ($actual['hasta'] >= $siguiente['desde']) {
                throw new \InvalidArgumentException(
                    "Los rangos {$donde} se solapan: el rango [{$actual['desde']}-{$actual['hasta']}] se solapa con [{$siguiente['desde']}-{$siguiente['hasta']}]."
                );
            }

            if ($siguiente['desde'] > $actual['hasta'] + 1) {
                throw new \InvalidArgumentException(
                    "Existe un hueco entre los rangos {$donde}: entre {$actual['hasta']} y {$siguiente['desde']}."
                );
            }
        }
    }

    /**
     * Puntuación máxima de una sección: suma, ítem a ítem, del valor máximo de sus opciones
     * por el peso del ítem (RN-PFE-14). 0 si la sección no existe.
     */
    public function maximoSeccion(string $seccionId): int
    {
        foreach ($this->schema['secciones'] ?? [] as $seccion) {
            if (($seccion['id'] ?? null) !== $seccionId) {
                continue;
            }

            $maximo = 0;
            foreach ($seccion['items'] ?? [] as $item) {
                $valores = array_map('intval', array_column($item['opciones'] ?? [], 'valor'));
                $maximo += ($valores === [] ? 0 : max($valores)) * (int) ($item['peso'] ?? 1);
            }

            return $maximo;
        }

        return 0;
    }

    /**
     * Puntuación por sección de unas respuestas por id de ítem: suma de valor × peso, como el total.
     *
     * @param array<string, mixed> $respuestas
     *
     * @return array<string, int>
     */
    public function puntuacionesSeccion(array $respuestas): array
    {
        $puntuaciones = [];
        foreach ($this->schema['secciones'] ?? [] as $seccion) {
            $suma = 0;
            foreach ($seccion['items'] ?? [] as $item) {
                $suma += (int) ($respuestas[$item['id']] ?? 0) * (int) ($item['peso'] ?? 1);
            }
            $puntuaciones[(string) $seccion['id']] = $suma;
        }

        return $puntuaciones;
    }

    /** Con interpretación por sección, los rangos del total son opcionales. */
    public function tieneRangosTotal(): bool
    {
        return ($this->rangos_interpretacion['rangos'] ?? []) !== [];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function rangoTotal(int $puntuacion): ?array
    {
        return self::rangoDe($this->rangos_interpretacion['rangos'] ?? [], $puntuacion);
    }

    /**
     * Rango del total por su código, para pintar la etiqueta y el tono de un pase.
     *
     * @return array<string, mixed>|null
     */
    public function rangoTotalPorCodigo(?string $codigo): ?array
    {
        foreach ($this->rangos_interpretacion['rangos'] ?? [] as $rango) {
            if ($codigo !== null && ($rango['codigo'] ?? null) === $codigo) {
                return $rango;
            }
        }

        return null;
    }

    /**
     * Interpretación de cada sección configurada (RN-PFE-17): código, etiqueta, tono y, en
     * modo porcentaje, el porcentaje entero (medios hacia arriba, D6). Una sección con máximo 0
     * o sin rango aplicable queda en null, con un log técnico. Las secciones sin
     * interpretación no aparecen.
     *
     * @param array<string, int> $puntuaciones Puntuación por id de sección.
     *
     * @return array<string, array{codigo: string, etiqueta: string, tono: string|null, porcentaje: int|null}|null>
     */
    public function interpretarSecciones(array $puntuaciones): array
    {
        $resultado = [];
        foreach ($this->rangos_interpretacion['por_seccion'] ?? [] as $seccionId => $config) {
            $seccionId = (string) $seccionId;
            $puntuacion = (int) ($puntuaciones[$seccionId] ?? 0);
            $porcentaje = null;
            $valor = $puntuacion;

            if (($config['modo'] ?? null) === 'porcentaje') {
                $maximo = $this->maximoSeccion($seccionId);
                if ($maximo === 0) {
                    Log::warning('TipoEscala: sección con puntuación máxima 0, sin interpretación', ['tipo_escala_id' => $this->id, 'seccion' => $seccionId]);
                    $resultado[$seccionId] = null;

                    continue;
                }
                $porcentaje = (int) round($puntuacion / $maximo * 100, 0, PHP_ROUND_HALF_UP);
                $valor = $porcentaje;
            }

            $rango = self::rangoDe($config['rangos'] ?? [], $valor);
            if ($rango === null) {
                Log::warning('TipoEscala: puntuación de sección fuera de rango', ['tipo_escala_id' => $this->id, 'seccion' => $seccionId, 'valor' => $valor]);
                $resultado[$seccionId] = null;

                continue;
            }

            $resultado[$seccionId] = [
                'codigo' => (string) $rango['codigo'],
                'etiqueta' => (string) $rango['etiqueta'],
                'tono' => isset($rango['tono']) ? (string) $rango['tono'] : null,
                'porcentaje' => $porcentaje,
            ];
        }

        return $resultado;
    }

    /** Título de una sección por su id (el id si ya no existe). */
    public function tituloSeccion(string $seccionId): string
    {
        foreach ($this->schema['secciones'] ?? [] as $seccion) {
            if (($seccion['id'] ?? null) === $seccionId) {
                return (string) ($seccion['titulo'] ?? $seccionId);
            }
        }

        return $seccionId;
    }

    /**
     * @param array<int|string, mixed> $rangos
     *
     * @return array<string, mixed>|null
     */
    private static function rangoDe(array $rangos, int $valor): ?array
    {
        foreach ($rangos as $rango) {
            if (is_array($rango) && $valor >= $rango['desde'] && $valor <= $rango['hasta']) {
                return $rango;
            }
        }

        return null;
    }

    /**
     * Verifica que los ítems ya existentes en el schema no hayan sido modificados.
     * Se permite añadir nuevas secciones o ítems al final.
     *
     * @param array<string, mixed> $schemaOriginal
     * @param array<string, mixed> $schemaNuevo
     *
     * @throws \LogicException
     */
    private static function validarInmutabilidadItems(array $schemaOriginal, array $schemaNuevo): void
    {
        $itemsOriginales = [];
        foreach ($schemaOriginal['secciones'] ?? [] as $seccion) {
            foreach ($seccion['items'] ?? [] as $item) {
                $itemsOriginales[$item['id']] = $item['opciones'] ?? [];
            }
        }

        $itemsNuevos = [];
        foreach ($schemaNuevo['secciones'] ?? [] as $seccion) {
            foreach ($seccion['items'] ?? [] as $item) {
                $itemsNuevos[$item['id']] = $item['opciones'] ?? [];
            }
        }

        foreach ($itemsOriginales as $id => $opcionesOriginales) {
            if (! isset($itemsNuevos[$id])) {
                throw new \LogicException(
                    "El ítem '{$id}' no puede eliminarse del schema porque ya existen pases con respuestas para él."
                );
            }

            if ($itemsNuevos[$id] !== $opcionesOriginales) {
                throw new \LogicException(
                    "Las opciones del ítem '{$id}' son inmutables porque ya existen pases con respuestas para él."
                );
            }
        }
    }

    /**
     * @throws ModelNotFoundException
     */
    public static function codigoId(string $codigo): int
    {
        return Cache::remember(
            "tipo_escala_id_{$codigo}",
            now()->addDay(),
            fn () => static::where('codigo', $codigo)->firstOrFail()->id
        );
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeAplicables(Builder $query): Builder
    {
        return $query->where('activa', true);
    }

    /**
     * @return HasMany<PaseEscala, $this>
     */
    public function pases(): HasMany
    {
        return $this->hasMany(PaseEscala::class, 'tipo_escala_id');
    }

    protected static function newFactory(): TipoEscalaFactory
    {
        return TipoEscalaFactory::new();
    }
}
