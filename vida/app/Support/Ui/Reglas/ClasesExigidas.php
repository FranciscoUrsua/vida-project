<?php

namespace App\Support\Ui\Reglas;

use App\Support\Ui\ContextoAuditoria;
use App\Support\Ui\Infraccion;
use App\Support\Ui\ReglaUi;

/** R7: toda clase exigida (`clases_exigidas`) existe en el CSS compilado de su bundle. */
final class ClasesExigidas implements ReglaUi
{
    public function comprobar(ContextoAuditoria $contexto): array
    {
        $hallazgos = [];

        foreach ($contexto->config['clases_exigidas'] ?? [] as $bundle => $clases) {
            foreach ($clases as $clase) {
                if (! isset($contexto->clasesBundle[$bundle][$clase])) {
                    $hallazgos[] = new Infraccion('R7', 'config/ui-auditoria.php', 0, "«{$clase}» no está en el CSS compilado del bundle {$bundle}", 'scss');
                }
            }
        }

        return $hallazgos;
    }
}
