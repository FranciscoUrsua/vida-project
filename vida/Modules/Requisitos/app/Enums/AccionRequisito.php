<?php

namespace Modules\Requisitos\Enums;

/** Acciones del catálogo v1 que pueden exigir requisitos (docs/modulo-consentimientos.md §7.2). */
enum AccionRequisito: string
{
    case AbrirHistoria = 'abrir_historia';
    case CrearPlan = 'crear_plan';
    case InscribirActividad = 'inscribir_actividad';
    case DarCita = 'dar_cita';
    case RegistrarAtencion = 'registrar_atencion';
    case Derivar = 'derivar';

    public function etiqueta(): string
    {
        return match ($this) {
            self::AbrirHistoria => 'Abrir Historia Social',
            self::CrearPlan => 'Crear plan',
            self::InscribirActividad => 'Inscribir en actividad',
            self::DarCita => 'Dar cita',
            self::RegistrarAtencion => 'Registrar atención',
            self::Derivar => 'Derivar',
        };
    }

    /**
     * Ámbitos en que se puede configurar un requisito de la acción: el tipo de plan solo existe al
     * crear un plan y la actividad solo al inscribir.
     *
     * @return list<AmbitoRequisito>
     */
    public function ambitosAdmitidos(): array
    {
        $comunes = [AmbitoRequisito::Global, AmbitoRequisito::TipoCentro, AmbitoRequisito::Centro];

        return match ($this) {
            self::CrearPlan => [...$comunes, AmbitoRequisito::TipoPlan],
            self::InscribirActividad => [...$comunes, AmbitoRequisito::Actividad],
            default => $comunes,
        };
    }

    public function admiteAmbito(AmbitoRequisito $ambito): bool
    {
        return in_array($ambito, $this->ambitosAdmitidos(), true);
    }

    /** @return array<string, string> */
    public static function opciones(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $a) => [$a->value => $a->etiqueta()])->all();
    }
}
