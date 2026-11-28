<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Services\NormalizadorCiudadano;

/**
 * Lleva los documentos de identidad guardados a su forma canónica y recalcula `valor_hash`
 * (L4 de docs/instrucciones-cli/2026-11-low-hanging-fruit.md).
 *
 * El valor está cifrado: se lee y se escribe con el modelo, que lo descifra y lo vuelve a
 * cifrar con su cast. En una transacción, con recuento en el log. Idempotente: una segunda
 * ejecución no encuentra nada que cambiar. En staging, el 28 nov, ninguna de las 13 filas
 * cambiaba ni colisionaba con otra.
 */
return new class extends Migration
{
    /**
     * Reescribe los valores que no están en forma canónica y los hashes desfasados.
     *
     * @return void
     */
    public function up(): void
    {
        $total = DB::table('ciudadano_identificadores')->count();
        $cambiados = 0;

        DB::transaction(function () use (&$cambiados): void {
            CiudadanoIdentificador::query()->orderBy('id')->each(function (CiudadanoIdentificador $identificador) use (&$cambiados): void {
                $canonico = NormalizadorCiudadano::documentoCanonico((string) $identificador->valor);
                $hash = CiudadanoIdentificador::hashDe($canonico);

                if ($canonico === $identificador->valor && $hash === $identificador->valor_hash) {
                    return;
                }

                $identificador->valor = $canonico;
                $identificador->valor_hash = $hash;
                $identificador->save();
                $cambiados++;
            });
        });

        Log::info('Migración L4: documentos de identidad en forma canónica.', [
            'filas' => $total,
            'cambiadas' => $cambiados,
        ]);
    }

    /**
     * Sin vuelta atrás: la forma original no se conserva.
     *
     * @return void
     */
    public function down(): void
    {
        //
    }
};
