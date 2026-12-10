<?php

namespace Modules\Ciudadania\Services\Padron\Conectores\EpobConecta;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Ciudadania\Contracts\PadronConectorInterface;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;

/**
 * Padrón de Madrid: ePob a través de Conecta (TAO 2.0), `getFamiliaHabitanteByDNI` con `NIVEL = 2`.
 *
 * El token SSO del login se guarda en caché `ttl_token` minutos. Ante un fallo de integración
 * (el manual no dice cómo se distingue una sesión caducada) se repite una sola vez con un login
 * nuevo. Un tiempo agotado no se reintenta: duplicaría la espera del profesional.
 */
class EpobConectaPadronConector implements PadronConectorInterface
{
    public const IDENTIFICADOR = 'epob_conecta';

    private const CLAVE_TOKEN = 'padron.epob_conecta.token';

    public function consultarPorDocumento(string $tipo, string $valor): ResultadoPadron
    {
        /** @var array<string, mixed> $config */
        $config = config('padron.epob_conecta', []);
        /** @var array<string, string|null> $tipos */
        $tipos = $config['tipos_documento'] ?? [];
        $tipoDoc = $tipos[$tipo] ?? null;

        foreach (['endpoint', 'usuario', 'password', 'oidparins'] as $parametro) {
            if (empty($config[$parametro])) {
                Log::channel('padron')->warning("ePob/Conecta sin configurar: falta {$parametro}.");

                return ResultadoPadron::noConfigurado();
            }
        }

        if ($tipoDoc === null || $tipoDoc === '') {
            return ResultadoPadron::noConfigurado('El Padrón todavía no admite consultas por este tipo de documento.');
        }

        $peticion = fn (string $token): string => PeticionEpob::familiaPorDocumento(
            (string) $config['oidparins'],
            $tipoDoc,
            PeticionEpob::idNumber($tipo, $valor),
            $token,
        );

        try {
            try {
                return LectorRespuestaEpob::familia($this->enviar($config, $peticion($this->token($config))), $tipos);
            } catch (FalloIntegracionEpob $e) {
                Log::channel('padron')->warning('ePob/Conecta: fallo de integración, se reintenta con sesión nueva.', ['motivo' => $e->getMessage()]);
                Cache::forget(self::CLAVE_TOKEN);

                return LectorRespuestaEpob::familia($this->enviar($config, $peticion($this->token($config))), $tipos);
            }
        } catch (FalloIntegracionEpob $e) {
            Log::channel('padron')->error('ePob/Conecta: fallo de integración tras el reintento.', ['motivo' => $e->getMessage()]);
        } catch (ConnectionException $e) {
            Log::channel('padron')->error('ePob/Conecta: sin conexión o tiempo agotado.', ['motivo' => $e->getMessage()]);
        }

        return ResultadoPadron::noDisponible();
    }

    public function identificador(): string
    {
        return self::IDENTIFICADOR;
    }

    /**
     * @param array<string, mixed> $config
     *
     * @throws FalloIntegracionEpob
     * @throws ConnectionException
     */
    private function token(array $config): string
    {
        $token = Cache::get(self::CLAVE_TOKEN);
        if (is_string($token) && $token !== '') {
            return $token;
        }

        $token = LectorRespuestaEpob::token($this->enviar($config, PeticionEpob::login((string) $config['usuario'], (string) $config['password'])));
        Cache::put(self::CLAVE_TOKEN, $token, now()->addMinutes((int) ($config['ttl_token'] ?? 20)));

        return $token;
    }

    /**
     * Devuelve el cuerpo también con un error HTTP: un SOAP Fault llega con 500.
     *
     * @param array<string, mixed> $config
     *
     * @throws ConnectionException
     */
    private function enviar(array $config, string $sobre): string
    {
        return Http::timeout((int) ($config['timeout'] ?? 5))
            ->withHeaders(['SOAPAction' => '""'])
            ->withBody($sobre, 'text/xml; charset=utf-8')
            ->post((string) $config['endpoint'])
            ->body();
    }
}
