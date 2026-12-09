<?php

namespace Modules\Comunicaciones\Avisos;

use InvalidArgumentException;
use Modules\Comunicaciones\Enums\CanalAviso;

/**
 * Un mensaje lógico con su texto por canal (P9c). Solo se puede enviar por los canales para los
 * que tiene texto. Es un aviso, no una notificación formal (P9f).
 */
final readonly class Aviso
{
    public const MAXIMO_SMS = 160;

    /**
     * @param string $tipo Identificador del aviso en el registro (p. ej. `contrasena_cambiada`).
     *
     * @throws InvalidArgumentException Si no tiene texto para ningún canal o el SMS pasa de 160 caracteres.
     */
    public function __construct(
        public string $tipo,
        public ?TextoCorreo $correo = null,
        public ?string $sms = null,
        public ?PlantillaWhatsapp $whatsapp = null,
    ) {
        if ($correo === null && $sms === null && $whatsapp === null) {
            throw new InvalidArgumentException("El aviso «{$tipo}» no tiene texto para ningún canal.");
        }

        if ($sms !== null && (trim($sms) === '' || mb_strlen($sms) > self::MAXIMO_SMS)) {
            throw new InvalidArgumentException("El SMS del aviso «{$tipo}» tiene que tener entre 1 y ".self::MAXIMO_SMS.' caracteres.');
        }
    }

    public function admite(CanalAviso $canal): bool
    {
        return match ($canal) {
            CanalAviso::Correo => $this->correo !== null,
            CanalAviso::Sms => $this->sms !== null,
            CanalAviso::Whatsapp => $this->whatsapp !== null,
        };
    }

    /** Texto de un canal simulado, tal como se habría enviado (bandeja de pruebas). */
    public function textoSimulado(CanalAviso $canal): ?string
    {
        return match ($canal) {
            CanalAviso::Correo => null,
            CanalAviso::Sms => $this->sms,
            CanalAviso::Whatsapp => $this->whatsapp === null ? null
                : 'Plantilla «'.$this->whatsapp->nombre.'»'.($this->whatsapp->variables === [] ? ''
                    : ': '.implode(' · ', array_map(fn (string $clave, string $valor): string => "{$clave} = {$valor}", array_keys($this->whatsapp->variables), $this->whatsapp->variables))),
        };
    }
}
