<?php

namespace Modules\Comunicaciones\Console;

use Illuminate\Console\Command;
use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Avisos\PlantillaWhatsapp;
use Modules\Comunicaciones\Avisos\TextoCorreo;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Services\Comunicaciones;

/** Comprobación de un canal tras configurarlo (runbook): solo puede salir por el canal indicado. */
class ProbarCanalCommand extends Command
{
    /** @var string */
    protected $signature = 'comunicaciones:probar {canal : correo, sms o whatsapp} {destino : dirección de correo o teléfono}';

    /** @var string */
    protected $description = 'Envía un aviso de prueba por un canal y muestra el resultado';

    public function handle(Comunicaciones $comunicaciones): int
    {
        $canal = CanalAviso::tryFrom((string) $this->argument('canal'));
        if ($canal === null) {
            $this->error('Canal desconocido. Usa correo, sms o whatsapp.');

            return self::INVALID;
        }

        $destino = (string) $this->argument('destino');
        $destinatario = new Destinatario(
            referencia: $destino,
            correo: $canal === CanalAviso::Correo ? $destino : null,
            telefono: $canal === CanalAviso::Correo ? null : $destino,
            preferido: $canal,
        );

        $resultado = $comunicaciones->avisar($destinatario, new Aviso(
            tipo: 'prueba',
            correo: new TextoCorreo('VIDA: aviso de prueba', ['Este es un aviso de prueba de VIDA. Si lo recibes, el correo funciona.']),
            sms: 'VIDA: aviso de prueba. Si lo recibes, el canal funciona.',
            whatsapp: new PlantillaWhatsapp('vida_prueba'),
        ));

        if ($resultado->sinCanal()) {
            $this->error('No hay canal: comprueba que COMUNICACIONES_'.strtoupper($canal->value).'_ACTIVO=true y el destino.');

            return self::FAILURE;
        }

        $this->info("{$resultado->canal?->label()}: {$resultado->estado->label()} (registro #{$resultado->envio->id}).");
        if ($resultado->envio->error !== null) {
            $this->error($resultado->envio->error);
        }

        return $resultado->estado === EstadoEnvio::Fallido ? self::FAILURE : self::SUCCESS;
    }
}
