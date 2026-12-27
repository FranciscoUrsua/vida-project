<?php

namespace Modules\Intervencion\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Log;
use Modules\Escalas\Models\TipoEscala;
use Modules\Intervencion\Models\AreaEncargo;
use Modules\Intervencion\Models\TipoFicha;

/**
 * Áreas iniciales del encargo profesional (EA-1 de docs/instrucciones-cli/2026-11-encargo-actuaciones.md):
 * jurídica, psicológica y formativa, con alguna herramienta de los catálogos base si existe.
 *
 * Idempotente: crea el área por código si no está y añade las herramientas sin quitar las que
 * se hayan configurado en el backoffice. La llama la migración de las áreas (para que lleguen a
 * staging con el despliegue) y DatabaseSeeder (en una instalación nueva, las fichas y escalas
 * se siembran después de migrar). No asocia plantillas de informe: las de ejemplo leen la
 * Historia Social y un área no las admite (EA-9).
 *
 * Las fichas son generales y las crea antes `FichasGeneralesSeeder` (DS-2026-12-14-11); si una no
 * existe, el área se crea sin ella y se avisa. Relanzar `DatosInicialesSeeder` la enlaza.
 */
class AreasEncargoSeeder extends Seeder
{
    /**
     * Áreas iniciales: código => [nombre, descripción, fichas por nombre, escalas por código].
     *
     * @var array<string, array{0: string, 1: string, 2: list<string>, 3: list<string>}>
     */
    private const AREAS = [
        'juridica' => ['Jurídica', 'Orientación y asesoramiento legal: vivienda, extranjería, familia, violencia de género.', ['Situación de vivienda', 'Situación económica'], []],
        'psicologica' => ['Psicológica', 'Valoración y apoyo psicológico.', [], ['pfeiffer_spmsq']],
        'formativa' => ['Formativa', 'Orientación formativa y para el empleo.', ['Valoración social libre'], []],
    ];

    /**
     * Crea las áreas y les añade las herramientas que existan.
     *
     * @return void
     */
    public function run(): void
    {
        foreach (self::AREAS as $codigo => [$nombre, $descripcion, $fichas, $escalas]) {
            $area = AreaEncargo::withTrashed()->firstOrCreate(
                ['codigo' => $codigo],
                ['nombre' => $nombre, 'descripcion' => $descripcion, 'activa' => true],
            );

            $encontradas = TipoFicha::whereIn('nombre', $fichas)->pluck('id', 'nombre');
            foreach (array_diff($fichas, $encontradas->keys()->all()) as $ficha) {
                $this->avisar("Área del encargo «{$codigo}»: no existe la ficha «{$ficha}», se crea sin ella.");
            }

            $area->tiposFicha()->syncWithoutDetaching($encontradas->values()->all());
            $area->tiposEscala()->syncWithoutDetaching(TipoEscala::whereIn('codigo', $escalas)->pluck('id')->all());
        }
    }

    private function avisar(string $mensaje): void
    {
        if (isset($this->command)) {
            $this->command->warn($mensaje);

            return;
        }

        Log::warning($mensaje);
    }
}
