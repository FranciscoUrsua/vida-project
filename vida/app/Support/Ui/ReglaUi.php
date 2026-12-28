<?php

namespace App\Support\Ui;

/** Una regla (o un bloque de reglas) de {@see AuditorUi}, que la ejecuta por estar en su lista. */
interface ReglaUi
{
    /** @return list<Infraccion> */
    public function comprobar(ContextoAuditoria $contexto): array;
}
