<?php

namespace Modules\Centro\Services\Asignacion;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Centro\Models\AmbitoTerritorial;
use Modules\Centro\Models\Centro;
use Modules\Organizacion\Models\Barrio;
use Modules\Organizacion\Models\Distrito;
use Modules\Organizacion\Models\SeccionCensal;

/**
 * Define el ámbito territorial de un centro: un nivel de detalle (ciudad completa, distritos,
 * barrios o secciones censales) y sus unidades.
 *
 * El ámbito se sustituye entero en una transacción: se borran las unidades anteriores y se crean
 * las nuevas. Las reglas viven en `AmbitoTerritorial` (un solo nivel, unidad existente y sin
 * solapes con otro centro del mismo tipo con adscripción por domicilio, RN-02); si una unidad las
 * incumple, no se guarda nada y el ámbito anterior se conserva.
 *
 * @see docs/modulo-asignacion.md §3.1
 */
class AmbitoTerritorialService
{
    /** Niveles que se pueden elegir (el polígono GIS no se usa para asignar en la v1). */
    public const NIVELES = [
        'ciudad_completa' => 'Ciudad completa',
        'demarcacion_oficial' => 'Distritos',
        'barrios' => 'Barrios',
        'secciones_censales' => 'Secciones censales',
    ];

    /**
     * Sustituye el ámbito del centro por el nivel y las unidades indicados.
     *
     * @param Centro $centro Centro que se configura.
     * @param string $nivel Uno de NIVELES.
     * @param list<int> $unidades Ids de las unidades del nivel (vacío para ciudad completa).
     *
     * @return Collection<int, AmbitoTerritorial> Ámbito resultante.
     *
     * @throws InvalidArgumentException Si el nivel no existe, faltan unidades o una incumple las reglas.
     */
    public function definir(Centro $centro, string $nivel, array $unidades): Collection
    {
        if (! isset(self::NIVELES[$nivel])) {
            throw new InvalidArgumentException("Nivel de ámbito desconocido: {$nivel}.");
        }

        $unidades = array_values(array_unique(array_map('intval', $unidades)));

        if ($nivel !== 'ciudad_completa' && $unidades === []) {
            throw new InvalidArgumentException('Elige al menos una unidad territorial.');
        }

        return DB::transaction(function () use ($centro, $nivel, $unidades): Collection {
            $centro->ambitosTeritoriales()->delete();

            if ($nivel === 'ciudad_completa') {
                $centro->ambitosTeritoriales()->create(['tipo' => $nivel, 'descripcion' => 'Ciudad completa']);
            } else {
                $clase = AmbitoTerritorial::CLASE_REFERENCIA[$nivel];
                $modelos = $clase::query()->whereKey($unidades)->get()->keyBy('id');

                foreach ($unidades as $id) {
                    $unidad = $modelos->get($id);
                    if ($unidad === null) {
                        throw new InvalidArgumentException('Una de las unidades elegidas no existe.');
                    }

                    // El modelo valida el nivel único y el solapamiento con otros centros
                    $centro->ambitosTeritoriales()->create([
                        'tipo' => $nivel,
                        'descripcion' => self::etiqueta($unidad),
                        'referencia_tipo' => $clase,
                        'referencia_id' => $id,
                    ]);
                }
            }

            return $centro->ambitosTeritoriales()->get();
        });
    }

    /**
     * Nivel con el que trabaja el centro, o null si no tiene ámbito.
     *
     * @param Centro $centro
     *
     * @return string|null
     */
    public function nivel(Centro $centro): ?string
    {
        return $centro->ambitosTeritoriales()->value('tipo');
    }

    /**
     * Nombre legible de una unidad territorial, con su código.
     *
     * @param Model $unidad Distrito, barrio o sección censal.
     *
     * @return string
     */
    public static function etiqueta(Model $unidad): string
    {
        return match (true) {
            $unidad instanceof Distrito => "Distrito {$unidad->codigo} — {$unidad->nombre}",
            $unidad instanceof Barrio => "Barrio {$unidad->codigo} — {$unidad->nombre} ({$unidad->distrito->nombre})",
            $unidad instanceof SeccionCensal => "Sección {$unidad->codigo_ine}".($unidad->barrio ? " — {$unidad->barrio->nombre}" : ''),
            default => (string) $unidad->getKey(),
        };
    }
}
