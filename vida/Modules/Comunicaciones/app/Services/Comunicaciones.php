<?php

namespace Modules\Comunicaciones\Services;

use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Modules\Comunicaciones\Avisos\Aviso;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Avisos\ResultadoAviso;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;
use Modules\Comunicaciones\Models\EnvioAviso;
use Modules\Comunicaciones\Notifications\AvisoNotification;
use Throwable;

/**
 * Único punto de entrada de los avisos de VIDA (P9a): elige el canal, deja el registro y encola el envío.
 */
class Comunicaciones
{
    /**
     * Canal por el que saldría el aviso: el preferido si está activo, el aviso tiene texto para él y el
     * destinatario sus datos; si no, el siguiente del orden configurado (P9c). Null: ninguno.
     */
    public function canalPara(Destinatario $destinatario, Aviso $aviso): ?CanalAviso
    {
        return $this->primerCanal($destinatario, $aviso->admite(...));
    }

    /**
     * Si algún aviso por esos canales llegaría al destinatario, sin montar el aviso: para decidir
     * antes de crearlo (la recuperación de contraseña solo va por correo).
     */
    public function puedeAvisarPor(Destinatario $destinatario, CanalAviso ...$canales): bool
    {
        return $this->primerCanal($destinatario, fn (CanalAviso $canal): bool => in_array($canal, $canales, true)) !== null;
    }

    /**
     * @param callable(CanalAviso): bool $admite
     */
    private function primerCanal(Destinatario $destinatario, callable $admite): ?CanalAviso
    {
        $orden = array_values(array_filter(array_map(
            fn (string $valor): ?CanalAviso => CanalAviso::tryFrom($valor),
            (array) config('comunicaciones.orden', []),
        )));

        if ($destinatario->preferido !== null) {
            array_unshift($orden, $destinatario->preferido);
        }

        foreach ($orden as $canal) {
            if ($canal->activo() && $admite($canal) && $destinatario->datoPara($canal) !== null) {
                return $canal;
            }
        }

        return null;
    }

    public function avisar(Destinatario $destinatario, Aviso $aviso): ResultadoAviso
    {
        $canal = $this->canalPara($destinatario, $aviso);

        $envio = EnvioAviso::create([
            'tipo' => $aviso->tipo,
            'canal' => $canal,
            'user_id' => $destinatario->userId,
            'referencia' => $destinatario->referencia,
            'estado' => $canal === null ? EstadoEnvio::SinCanal : EstadoEnvio::Encolado,
            // Del correo real nunca se guarda el cuerpo (puede llevar un enlace con token)
            'texto' => $canal?->simulado() ? $aviso->textoSimulado($canal) : null,
        ]);

        if ($canal === null) {
            return new ResultadoAviso(EstadoEnvio::SinCanal, null, $envio);
        }

        try {
            Notification::route($canal->canalLaravel(), $destinatario->datoPara($canal))
                ->notify(new AvisoNotification($aviso, $canal, $envio->id));
        } catch (Throwable $error) {
            $envio->update(['estado' => EstadoEnvio::Fallido, 'error' => Str::limit(class_basename($error).': '.$error->getMessage(), 500)]);
        }

        $envio->refresh();

        return new ResultadoAviso($envio->estado, $canal, $envio);
    }
}
