<?php

namespace Modules\Requisitos\Enums;

/** Qué pasa si el requisito no se cumple (RN-14: bloqueante es bloqueante, para todos). */
enum NivelRequisito: string
{
    case Bloqueante = 'bloqueante';
    case Salvable = 'salvable';
    case Aviso = 'aviso';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Bloqueante => 'Bloqueante',
            self::Salvable => 'Salvable con justificación',
            self::Aviso => 'Aviso',
        };
    }

    /** Mayor, más estricto (RN-15: el resultado lleva el más estricto de los no cumplidos). */
    public function severidad(): int
    {
        return match ($this) {
            self::Bloqueante => 3,
            self::Salvable => 2,
            self::Aviso => 1,
        };
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $n) => [$n->value => $n->etiqueta()])->all();
    }
}
