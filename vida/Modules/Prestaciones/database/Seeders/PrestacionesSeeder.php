<?php

namespace Modules\Prestaciones\Database\Seeders;

use App\Models\CatalogoSistema;
use Illuminate\Database\Seeder;
use Modules\Centro\Models\TipoCentro;
use Modules\Prestaciones\Models\Prestacion;
use RuntimeException;

/**
 * Catálogo de prestaciones de la Guía de Prestaciones 2026 del Ayuntamiento de Madrid (B23).
 *
 * Carga las 113 fichas de `docs/referencia/prestaciones-guia-2026.json` y las categorías
 * de la guía (`prestacion.categoria`). **Solo crea lo que falta**, por código: no toca las
 * prestaciones ni las categorías que ya existen, porque en staging hay revisiones hechas a
 * mano. Sin datos de prueba: los tests crean sus prestaciones con la factoría.
 */
class PrestacionesSeeder extends Seeder
{
    /** Ruta de la guía desde la raíz de la aplicación (vida/). */
    public const GUIA = '../docs/referencia/prestaciones-guia-2026.json';

    public function run(): void
    {
        $guia = $this->guia();

        foreach ($guia['categorias'] as $clave => $etiqueta) {
            CatalogoSistema::firstOrCreate(
                ['grupo' => 'prestacion.categoria', 'clave' => (string) $clave],
                ['etiqueta' => $etiqueta, 'orden' => (int) $clave, 'activo' => true],
            );
        }

        $existentes = Prestacion::withTrashed()->pluck('codigo')->all();

        foreach ($guia['prestaciones'] as $datos) {
            if (in_array($datos['codigo'], $existentes, true)) {
                continue;
            }

            $tiposCentro = $datos['tipos_centro'] ?? [];
            unset($datos['tipos_centro']);

            $prestacion = Prestacion::create($datos);
            foreach (TipoCentro::whereIn('codigo', $tiposCentro)->pluck('id') as $tipoId) {
                $prestacion->tiposCentro()->create(['tipo_centro_id' => $tipoId]);
            }
        }
    }

    /**
     * @return array{categorias: array<string, string>, prestaciones: list<array<string, mixed>>}
     *
     * @throws RuntimeException si no se puede leer la guía
     */
    private function guia(): array
    {
        $contenido = @file_get_contents(base_path(self::GUIA));
        $guia = $contenido === false ? null : json_decode($contenido, true);

        if (! is_array($guia) || ! isset($guia['categorias'], $guia['prestaciones'])) {
            throw new RuntimeException('No se puede leer la Guía de Prestaciones 2026 ('.self::GUIA.').');
        }

        return $guia;
    }
}
