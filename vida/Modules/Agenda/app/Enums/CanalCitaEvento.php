<?php

namespace Modules\Agenda\Enums;

/**
 * Canal por el que se hace una acción registrada en el historial de la cita.
 */
enum CanalCitaEvento: string
{
    case Presencial = 'presencial';
    case Telefonico = 'telefonico';
    case Interno = 'interno';
    case Api = 'api';

    public function label(): string
    {
        return match ($this) {
            self::Presencial => 'Presencial',
            self::Telefonico => 'Teléfono',
            self::Interno => 'Interno',
            self::Api => 'API externa',
        };
    }

    /**
     * Canales de las pantallas que actúan en nombre de una persona (reprogramar, mover y cancelar):
     * los selectores y su validación salen de aquí.
     *
     * @return list<self>
     */
    public static function deFormulario(): array
    {
        return [self::Presencial, self::Telefonico, self::Interno];
    }

    /** En los formularios, «interno» es actuar sin la persona; el historial sigue con `label()`. */
    public function etiquetaFormulario(): string
    {
        return $this === self::Interno ? 'Sin la persona' : $this->label();
    }

    /** Canal de una acción hecha desde una pantalla (P7 del cierre de la 1.0): sin canal conocido, interno. */
    public static function desdeFormulario(?string $valor): self
    {
        return match ($valor) {
            self::Presencial->value => self::Presencial,
            self::Telefonico->value => self::Telefonico,
            default => self::Interno,
        };
    }

    /** Canal de la cita que se da en el momento de crear su solicitud (ventanilla o teléfono). */
    public static function desdeSolicitud(CanalSolicitudCita $canal): self
    {
        return self::desdeFormulario($canal->value);
    }
}
