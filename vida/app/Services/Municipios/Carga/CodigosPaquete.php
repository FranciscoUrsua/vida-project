<?php

namespace App\Services\Municipios\Carga;

use Illuminate\Support\Facades\DB;

/** Correspondencia entre el código de una UO o de un centro en el paquete y su registro. */
class CodigosPaquete
{
    public function id(string $slug, string $entidad, string $codigo): ?int
    {
        $id = DB::table('municipio_paquete_codigos')->where(['slug' => $slug, 'entidad' => $entidad, 'codigo' => $codigo])->value('registro_id');

        return $id === null ? null : (int) $id;
    }

    /** Solo escribe si falta o si apunta a otro registro: volver a cargar no toca la tabla. */
    public function registrar(string $slug, string $entidad, string $codigo, int $id): void
    {
        $clave = ['slug' => $slug, 'entidad' => $entidad, 'codigo' => $codigo];
        $actual = DB::table('municipio_paquete_codigos')->where($clave)->value('registro_id');
        if ($actual === null) {
            DB::table('municipio_paquete_codigos')->insert([...$clave, 'registro_id' => $id, 'created_at' => now(), 'updated_at' => now()]);
        } elseif ((int) $actual !== $id) {
            DB::table('municipio_paquete_codigos')->where($clave)->update(['registro_id' => $id, 'updated_at' => now()]);
        }
    }
}
