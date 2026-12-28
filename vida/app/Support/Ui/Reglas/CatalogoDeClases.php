<?php

namespace App\Support\Ui\Reglas;

use App\Support\Ui\ContextoAuditoria;
use App\Support\Ui\Infraccion;
use App\Support\Ui\ReglaUi;

/** R4: catálogo y SCSS coinciden, sin clases pendientes. */
final class CatalogoDeClases implements ReglaUi
{
    public function comprobar(ContextoAuditoria $contexto): array
    {
        $hallazgos = [];

        $definidas = $contexto->clasesPropias;
        foreach ($definidas as $clase => [$fichero, $linea]) {
            if (! isset($contexto->catalogo[$clase])) {
                $hallazgos[] = new Infraccion('R4', $fichero, $linea, "{$clase} no está en config/ui-catalogo.php", 'scss');
            }
        }

        $pendientes = [];
        foreach ($contexto->catalogo as $clase => $entrada) {
            if (($entrada['tipo'] ?? null) !== 'gancho' && ! isset($definidas[$clase])) {
                $hallazgos[] = new Infraccion('R4', 'config/ui-catalogo.php', 0, "{$clase} está en el catálogo pero no se define en el SCSS", 'catalogo');
            }
            if (($entrada['estado'] ?? null) === 'pendiente') {
                $pendientes[$definidas[$clase][0] ?? 'config/ui-catalogo.php'][] = $clase;
            }
        }

        // Una línea por fichero: el detalle de las pendientes está en el catálogo.
        foreach ($pendientes as $fichero => $clases) {
            $hallazgos[] = new Infraccion('R4', $fichero, 0, count($clases) === 1
                ? "1 clase pendiente de revisar en el catálogo ({$clases[0]})"
                : count($clases).' clases pendientes de revisar en el catálogo', 'catalogo');
        }

        return $hallazgos;
    }
}
