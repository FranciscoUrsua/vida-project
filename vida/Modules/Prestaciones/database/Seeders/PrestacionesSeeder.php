<?php

namespace Modules\Prestaciones\Database\Seeders;

use App\Models\CatalogoSistema;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\TipoCentro;
use Modules\Prestaciones\Models\Prestacion;
use RuntimeException;

/**
 * Catálogo de prestaciones de la Guía de Prestaciones 2026 del Ayuntamiento de Madrid (B23).
 *
 * Carga las 113 fichas de la guía, que es del paquete de Madrid, y las categorías
 * de la guía (`prestacion.categoria`). **Solo crea lo que falta**, por código: no toca las
 * prestaciones ni las categorías que ya existen, porque en staging hay revisiones hechas a
 * mano. Sin datos de prueba: los tests crean sus prestaciones con la factoría.
 */
class PrestacionesSeeder extends Seeder
{
    /**
     * Ruta de la guía desde la raíz de la aplicación (vida/). Es una copia exacta de la de la
     * documentación: un seeder de producción no lee de fuera de la aplicación (separación de Madrid, tarea 1.5).
     */
    public const GUIA = 'database/municipios/madrid/prestaciones/guia-2026.json';

    public function run(): void
    {
        $guia = $this->guia();
        DB::transaction(fn () => $this->cargar($guia));
    }

    /**
     * Los enlaces con tipos de centro de las prestaciones que ya existen no se completan: quitar un
     * enlace en el backoffice lo borra, y no se distingue de uno que nunca se creó (DS-2026-12-14-10).
     *
     * @param array{categorias: array<string, string>, prestaciones: list<array<string, mixed>>} $guia
     *
     * @throws RuntimeException si una prestación que hay que crear pide un tipo de centro que no existe
     */
    private function cargar(array $guia): void
    {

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
            $ids = TipoCentro::whereIn('codigo', $tiposCentro)->pluck('id', 'codigo');
            foreach ($tiposCentro as $codigo) {
                $tipoId = $ids[$codigo] ?? throw new RuntimeException("La prestación «{$datos['codigo']}» pide el tipo de centro «{$codigo}», que no existe: carga antes los tipos de centro.");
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
