<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use InvalidArgumentException;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\AmbitoTerritorialService;
use Modules\Organizacion\Models\Barrio;

/**
 * Ámbitos territoriales de los centros del paquete, por barrios (DS-2026-12-26-06). Con ellos se
 * asigna el centro por el domicilio.
 *
 * Solo crea: el ámbito de un centro se define entero, así que un centro que ya tiene el suyo no se
 * toca, aunque le falte algún barrio del paquete; la diferencia se lista. Cargar ámbitos no asigna ni
 * reasigna a nadie.
 */
class CargaAmbitos implements ModuloPaquete
{
    public const MODULO = 'ambitos';

    public function __construct(private readonly CodigosPaquete $codigos) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if (! $paquete->existe('centros/ambitos.yaml')) {
            return;
        }
        $barrios = Barrio::with('distrito')->get()->keyBy('codigo');

        foreach ($paquete->yaml('centros/ambitos.yaml')['ambitos'] as $ambito) {
            $codigo = (string) $ambito['centro'];
            $id = $this->codigos->id($paquete->slug, CargaCentros::ENTIDAD, $codigo);
            // Un centro dado de baja no recibe ámbito
            $centro = $id === null ? null : Centro::where('activo', true)->find($id);
            if ($centro === null) {
                $informe->omitido(self::MODULO, "ámbito del centro {$codigo}", 'el centro no está cargado o está de baja');

                continue;
            }

            $nombre = "ámbito de {$codigo} «{$centro->nombre}»";
            $actuales = $centro->ambitosTeritoriales()->with('referencia')->get();
            if ($actuales->isNotEmpty()) {
                $informe->existente(self::MODULO);
                $codigosActuales = $actuales->where('referencia_tipo', Barrio::class)->map(fn ($a) => $a->referencia?->getAttribute('codigo'))->sort()->values()->all();
                $codigosPaquete = (array) $ambito['barrios'];
                sort($codigosPaquete);
                if ($actuales->contains(fn ($a) => $a->tipo !== $ambito['tipo']) || $codigosActuales !== $codigosPaquete) {
                    $informe->distinto(self::MODULO, $nombre, ['barrios']);
                }

                continue;
            }

            $creados = 0;
            foreach ($ambito['barrios'] as $codigoBarrio) {
                $barrio = $barrios->get($codigoBarrio);
                if ($barrio === null) {
                    $informe->omitido(self::MODULO, "{$nombre}, barrio {$codigoBarrio}", 'el barrio no está cargado');

                    continue;
                }
                try {
                    $centro->ambitosTeritoriales()->create([
                        'tipo' => $ambito['tipo'],
                        'descripcion' => AmbitoTerritorialService::etiqueta($barrio),
                        'referencia_tipo' => Barrio::class,
                        'referencia_id' => $barrio->id,
                    ]);
                    $creados++;
                } catch (InvalidArgumentException $e) {
                    // P. ej., el barrio ya está en el ámbito que otro centro tiene definido a mano (RN-02)
                    $informe->omitido(self::MODULO, "{$nombre}, barrio {$codigoBarrio}", $e->getMessage());
                }
            }
            if ($creados > 0) {
                $informe->creado(self::MODULO, "{$nombre}: {$creados} barrios");
            }
        }
    }
}
