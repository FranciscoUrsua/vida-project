<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use RuntimeException;

/**
 * Foto normalizada de los datos que deja una instalación (datos iniciales y paquete municipal),
 * para comparar dos instalaciones aunque se hayan cargado en otro orden: sin `id` ni marcas de
 * tiempo, y cada clave ajena traducida a la clave natural de la fila a la que apunta
 * (separación del municipio de Madrid, paso 0 y TF-MUN-02 y 11).
 */
trait InstantaneaMunicipal
{
    /** Tablas de la foto y la clave natural con que las nombran las claves ajenas. */
    private const TABLAS_INSTANTANEA = [
        'organizacion_configuracion' => ['clave'],
        'colectivos_protegidos' => ['slug'],
        'servicios_emergencia_preautorizados' => ['slug'],
        'distritos' => ['codigo'],
        'barrios' => ['codigo'],
        'secciones_censales' => ['codigo_ine'],
        'tipos_unidad_organizativa' => ['codigo'],
        'unidades_organizativas' => ['nombre', 'tipo'],
        'cargos' => ['slug'],
        'catalogos_sistema' => ['grupo', 'clave', 'vigente_desde'],
        'tipos_centro' => ['codigo'],
        'horarios_tipo_centro' => ['tipo_centro_id', 'nombre', 'vigente_desde'],
        'tipos_plan' => ['slug'],
        'tipo_centro_tipo_plan' => ['tipo_centro_id', 'tipo_plan_id'],
        'tipo_centro_tipo_ficha' => ['tipo_centro_id', 'tipo_ficha_id'],
        'tipo_centro_segmento_poblacion' => ['tipo_centro_id', 'segmento_poblacion_id'],
        'tipo_plan_escalas_recomendadas' => ['tipo_plan_id', 'tipo_escala_id'],
        'tipo_plan_fichas_recomendadas' => ['tipo_plan_id', 'tipo_ficha_id'],
        'prestaciones' => ['codigo'],
        'prestacion_tipo_centro' => ['prestacion_id', 'tipo_centro_id'],
        'prestacion_documentos_exigidos' => ['prestacion_id', 'tipo_documental_id'],
        'centros' => ['nombre'],
        'tipos_consentimiento' => ['codigo'],
        'consentimiento_versiones' => ['tipo_consentimiento_id', 'numero'],
    ];

    /** Tablas que solo se nombran desde las de la foto. */
    private const CLAVES_REFERENCIADAS = [
        'tipos_slot' => ['nombre'],
        'tipo_fichas' => ['nombre'],
        'tipo_escalas' => ['codigo'],
        'tipos_documentales' => ['codigo'],
        'segmentos_poblacion' => ['slug'],
        'users' => ['email'],
    ];

    private const COLUMNAS_FUERA = ['id', 'created_at', 'updated_at'];

    /** @var array<string, array<int, string>> */
    private array $clavesNaturales = [];

    /**
     * @return array<string, list<array<string, mixed>>>
     */
    protected function instantaneaMunicipal(): array
    {
        $this->clavesNaturales = [];
        $foto = [];
        foreach (array_keys(self::TABLAS_INSTANTANEA) as $tabla) {
            $ajenas = collect(Schema::getForeignKeys($tabla))
                ->mapWithKeys(fn (array $fk) => [$fk['columns'][0] => $fk['foreign_table']])
                ->all();
            if ($tabla === 'tipos_consentimiento') {
                $ajenas['propietario_id'] = 'centros';
            }

            $filas = [];
            foreach (DB::table($tabla)->get() as $fila) {
                $fila = (array) $fila;
                foreach (self::COLUMNAS_FUERA as $columna) {
                    unset($fila[$columna]);
                }
                foreach ($ajenas as $columna => $referida) {
                    if (array_key_exists($columna, $fila) && $fila[$columna] !== null) {
                        $fila[$columna] = $this->claveNatural($referida, (int) $fila[$columna]);
                    }
                }
                ksort($fila);
                $filas[] = $fila;
            }

            usort($filas, fn (array $a, array $b) => strcmp((string) json_encode($a), (string) json_encode($b)));
            $foto[$tabla] = $filas;
        }

        return $foto;
    }

    /** @return array<string, int> */
    protected function recuentosMunicipales(): array
    {
        return collect(array_keys(self::TABLAS_INSTANTANEA))->mapWithKeys(fn (string $t) => [$t => DB::table($t)->count()])->all();
    }

    private function claveNatural(string $tabla, int $id): string
    {
        if (! isset($this->clavesNaturales[$tabla])) {
            $columnas = self::TABLAS_INSTANTANEA[$tabla] ?? self::CLAVES_REFERENCIADAS[$tabla]
                ?? throw new RuntimeException("La instantánea no sabe nombrar las filas de {$tabla}.");
            $this->clavesNaturales[$tabla] = DB::table($tabla)->get()
                ->mapWithKeys(fn (object $f) => [(int) $f->id => implode('|', array_map(fn (string $c) => (string) ($f->{$c} ?? ''), $columnas))])
                ->all();
        }

        return $tabla.':'.($this->clavesNaturales[$tabla][$id] ?? "#{$id}");
    }
}
