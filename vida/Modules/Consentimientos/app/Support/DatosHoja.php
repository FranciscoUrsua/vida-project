<?php

namespace Modules\Consentimientos\Support;

/**
 * Lo que se imprime en una hoja además del texto de la versión: titulares, bloques de firma y
 * código. Lo arma la generación (paso 5) o la previsualización con datos de muestra.
 */
final readonly class DatosHoja
{
    /**
     * @param list<array{nombre: string, documento: string|null}> $titulares
     * @param list<array{rol: string, nombre: string|null, documento: string|null, relacion: string|null}> $firmas
     *                                                                                                             Un bloque por hueco de firma; nombre null = hueco libre (se rellena a mano).
     * @param string $codigoHoja Formateado (`XXXX-XXXX-X`).
     */
    public function __construct(
        public array $titulares,
        public array $firmas,
        public string $codigoHoja,
        public string $fecha,
    ) {}
}
