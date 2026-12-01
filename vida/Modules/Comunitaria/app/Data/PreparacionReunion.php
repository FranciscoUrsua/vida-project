<?php

namespace Modules\Comunitaria\Data;

/**
 * Preparación de una reunión comunitaria: objetivos y orden del día, en texto libre y sin datos
 * de ciudadanos (RN-14). Se fija al programar la reunión y se cambia mientras está programada.
 */
final readonly class PreparacionReunion
{
    /**
     * @param string|null $objetivos
     * @param string|null $ordenDelDia
     */
    public function __construct(
        public ?string $objetivos,
        public ?string $ordenDelDia,
    ) {}

    /**
     * Columnas de la reunión; un texto en blanco se guarda vacío (null).
     *
     * @return array{objetivos: string|null, orden_del_dia: string|null}
     */
    public function atributos(): array
    {
        return [
            'objetivos' => self::texto($this->objetivos),
            'orden_del_dia' => self::texto($this->ordenDelDia),
        ];
    }

    /**
     * Texto recortado, o null si queda en blanco.
     *
     * @param string|null $texto
     *
     * @return string|null
     */
    private static function texto(?string $texto): ?string
    {
        $texto = trim((string) $texto);

        return $texto === '' ? null : $texto;
    }
}
