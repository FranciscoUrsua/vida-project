<?php

namespace Tests\Fixtures;

use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoValoracion;
use Modules\Intervencion\Models\TipoValoracionFicha;

/**
 * «Valoración ASP inicial» del antiguo `IntervencionSeeder`, sin aprobar para ningún municipio. Usa las
 * fichas generales que ya existan (`FichasGeneralesSeeder`), sin crearlas ni cambiarlas.
 */
class EjemploValoracionAsp
{
    /** Ficha => si es obligatoria, en su orden. */
    public const FICHAS = ['Situación económica' => true, 'Situación de vivienda' => false, 'Valoración social libre' => false];

    public static function crear(): TipoValoracion
    {
        $valoracion = TipoValoracion::create([
            'nombre' => 'Valoración ASP inicial',
            'contexto' => 'ASP',
            'descripcion' => 'Valoración de primera atención en Atención Social Primaria.',
            'activo' => true,
        ]);

        foreach (array_keys(self::FICHAS) as $orden => $ficha) {
            TipoValoracionFicha::create([
                'tipo_valoracion_id' => $valoracion->id,
                'tipo_ficha_id' => TipoFicha::where('nombre', $ficha)->sole()->id,
                'orden' => $orden,
                'obligatoria' => self::FICHAS[$ficha],
            ]);
        }

        return $valoracion;
    }
}
