<?php

namespace App\Services\Sistema\Comprobaciones;

use App\Services\Sistema\ComprobacionVigilancia;
use App\Services\Sistema\FalloVigilancia;

final class ComprobacionAntivirus implements ComprobacionVigilancia
{
    public function comprobar(): ?FalloVigilancia
    {
        // El antivirus falso solo existe en tests: no hay clamd que comprobar.
        if (config('documentos.antivirus') !== 'clamav') {
            return null;
        }

        $ruta = (string) config('documentos.binarios.clamd_socket');
        $respuesta = '';
        $socket = @stream_socket_client('unix://'.$ruta, $codigo, $mensaje, 5);
        if ($socket !== false) {
            stream_set_timeout($socket, 5);
            @fwrite($socket, "zPING\0");
            $respuesta = trim((string) stream_get_contents($socket), "\0\r\n");
            fclose($socket);
        }

        if ($respuesta === 'PONG') {
            return null;
        }

        return new FalloVigilancia(
            'antivirus',
            'el antivirus (clamd) no responde',
            "clamd no responde por {$ruta}".($socket === false ? ": {$mensaje}" : " (respuesta: «{$respuesta}»)").'. '
                .'Sin antivirus no se puede subir ningún documento. Comprobar systemctl status clamav-daemon.',
        );
    }
}
