<?php

namespace Modules\Consentimientos\Enums;

/** Catálogo cerrado de otorgantes (diseño §4.2): su lógica es jurídica y está en código. */
enum RolOtorgante: string
{
    case Persona = 'persona';
    case TitularPatriaPotestad = 'titular_patria_potestad';
    case TodosTitularesPatriaPotestad = 'todos_titulares_patria_potestad';
    case RepresentanteAmbito = 'representante_ambito';
    case PersonaConCurador = 'persona_con_curador';
    case EntidadPublica = 'entidad_publica';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Persona => 'La propia persona',
            self::TitularPatriaPotestad => 'Un titular de la patria potestad o tutor',
            self::TodosTitularesPatriaPotestad => 'Todos los titulares de la patria potestad',
            self::RepresentanteAmbito => 'Curador o defensor con facultad para el ámbito',
            self::PersonaConCurador => 'La persona con asistencia del curador',
            self::EntidadPublica => 'Entidad pública tutora',
        };
    }

    /** Necesita saber con qué ámbito del alcance de una medida de apoyo se compara (§5). */
    public function exigeAmbitoRepresentacion(): bool
    {
        return $this === self::RepresentanteAmbito || $this === self::PersonaConCurador;
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $r) => [$r->value => $r->etiqueta()])->all();
    }
}
