<?php

namespace Modules\Prestaciones\Database\Seeders;

use App\Models\CatalogoSistema;
use App\Services\Municipios\GuiaPrestaciones;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\TipoCentro;
use Modules\Prestaciones\Models\Prestacion;
use RuntimeException;

/**
 * Catálogo de prestaciones de la Guía de Prestaciones 2026 del Ayuntamiento de Madrid (B23).
 *
 * Carga las 113 fichas de la guía (`prestaciones/` del paquete de Madrid) y sus catálogos
 * (`prestacion.objetivo_general` y `prestacion.categoria`). **Solo crea lo que falta**, por código: no toca las
 * prestaciones ni los valores que ya existen, porque en staging hay revisiones hechas a
 * mano. Sin datos de prueba: los tests crean sus prestaciones con la factoría.
 */
class PrestacionesSeeder extends Seeder
{
    public function run(): void
    {
        $guia = GuiaPrestaciones::leer(PaqueteMunicipal::porSlug('madrid'));
        DB::transaction(fn () => $this->cargar($guia));
    }

    /**
     * Los enlaces con tipos de centro de las prestaciones que ya existen no se completan: quitar un
     * enlace en el backoffice lo borra, y no se distingue de uno que nunca se creó (DS-2026-12-14-10).
     *
     * @param array{objetivos: array<string, string>, categorias: array<string, string>, prestaciones: list<array<string, mixed>>} $guia
     *
     * @throws RuntimeException si una prestación que hay que crear pide un tipo de centro que no existe
     */
    private function cargar(array $guia): void
    {
        foreach (['prestacion.objetivo_general' => $guia['objetivos'], 'prestacion.categoria' => $guia['categorias']] as $grupo => $valores) {
            foreach ($valores as $clave => $etiqueta) {
                CatalogoSistema::firstOrCreate(
                    ['grupo' => $grupo, 'clave' => (string) $clave],
                    ['etiqueta' => $etiqueta, 'orden' => (int) $clave, 'activo' => true],
                );
            }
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
}
