<?php

namespace Modules\Requisitos\Contracts;

use Filament\Forms\Components\Field;
use Filament\Schemas\Components\Component;
use Modules\Requisitos\Enums\AmbitoRequisito;

/**
 * Lo implementa un tipo de requisito que tiene parámetros que configurar en Filament o que limita
 * los ámbitos en que se puede usar (p. ej. un consentimiento solo en su centro propietario).
 */
interface ParametrosEnFilament
{
    /**
     * Campos del formulario, con `statePath` dentro de `parametros` (p. ej. `parametros.tipo_id`).
     *
     * @return list<Component|Field>
     */
    public function camposParametros(): array;

    /**
     * Ámbitos que se ofrecen con estos parámetros (id => nombre), o null si el tipo no los limita.
     * La restricción la vuelve a comprobar `validarParametros()` al guardar.
     *
     * @param array<string, mixed> $p
     *
     * @return array<int, string>|null
     */
    public function opcionesAmbito(array $p, AmbitoRequisito $ambito): ?array;
}
