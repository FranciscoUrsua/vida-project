<?php

namespace Modules\Encuestas\Policies;

use App\Models\User;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Encuestas\Models\EncuestaFolio;

/**
 * Recogida de encuestas (§8 del diseño, paso 5, DS-2026-12-10-01).
 *
 * - **Imprimir y grabar:** `encuestas.grabar` en el centro activo del usuario, al que está
 *   adscrito directamente, y con la opción activa en el tipo de ese centro (RN-04). La
 *   supervisión de UO superior y adm_sistema no imprimen ni graban: no atienden ciudadanos.
 * - **Anular un folio:** `encuestas.gestionar_recogida` y, o supervisión del centro del folio con
 *   adscripción directa, o `ambito.global`. La UO superior solo lee la gestión.
 */
class EncuestaFolioPolicy
{
    public function __construct(private readonly CentroDeUsuario $centros) {}

    public function imprimir(User $usuario, Centro $centro): bool
    {
        return $this->recoge($usuario, $centro);
    }

    public function grabar(User $usuario, Centro $centro): bool
    {
        return $this->recoge($usuario, $centro);
    }

    /** Imprimir y grabar en su centro activo: el middleware `encuestas.activas` y el menú (Gate `encuestas-recoger`). */
    public function recogerEnCentroActivo(User $usuario): bool
    {
        $centro = $this->centros->centroActivo($usuario);

        return $centro !== null && $this->recoge($usuario, $centro);
    }

    public function anular(User $usuario, EncuestaFolio $folio): bool
    {
        if (! $usuario->can('encuestas.gestionar_recogida')) {
            return false;
        }

        return $usuario->can('ambito.global')
            || ($this->centros->supervisa($usuario, $folio->centro) && $this->centros->adscritoA($usuario, $folio->centro));
    }

    private function recoge(User $usuario, Centro $centro): bool
    {
        return $usuario->can('encuestas.grabar')
            && $centro->usaEncuestasSatisfaccion()
            && $this->centros->adscritoA($usuario, $centro)
            && $this->centros->centroActivo($usuario)?->is($centro) === true;
    }
}
