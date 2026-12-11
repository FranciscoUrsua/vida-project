<?php

namespace Modules\Requisitos\Services;

use Modules\Requisitos\Contracts\TipoRequisito;

/** Tipos de requisito disponibles. Cada módulo registra los suyos al arrancar (singleton). */
class RegistroTiposRequisito
{
    /** @var array<string, TipoRequisito> */
    private array $tipos = [];

    public function registrar(TipoRequisito $tipo): void
    {
        $this->tipos[$tipo->clave()] = $tipo;
    }

    public function tipo(string $clave): ?TipoRequisito
    {
        return $this->tipos[$clave] ?? null;
    }

    /** @return array<string, string> clave => etiqueta */
    public function opciones(): array
    {
        return array_map(fn (TipoRequisito $t) => $t->etiqueta(), $this->tipos);
    }
}
