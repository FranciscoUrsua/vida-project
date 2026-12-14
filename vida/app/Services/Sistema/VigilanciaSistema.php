<?php

namespace App\Services\Sistema;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Services\Comunicaciones;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Services\AlertaService;

/**
 * `sistema:vigilar` (bloqueantes de la 1.0, fase 7): recorre las comprobaciones registradas con
 * `ComprobacionVigilancia::ETIQUETA` y avisa a `adm_sistema` de lo que en staging ha fallado sin que
 * nadie lo notara.
 *
 * Un fallo avisa una vez y no vuelve a avisar mientras siga igual; cuando se resuelve y vuelve
 * a aparecer, avisa otra vez: en VIDA y por correo a cada `adm_sistema` activo (P9d del cierre de
 * la 1.0), además del registro en el log.
 */
class VigilanciaSistema
{
    public const TITULO_PREFIJO = 'Vigilancia del sistema: ';

    /** Fallos avisados que siguen activos: clave => huella. */
    private const CLAVE_ACTIVOS = 'sistema:vigilancia-fallos-activos';

    /**
     * @param iterable<ComprobacionVigilancia> $comprobaciones
     */
    public function __construct(
        private readonly iterable $comprobaciones,
        private readonly AlertaService $alertas,
        private readonly Comunicaciones $comunicaciones,
    ) {}

    /**
     * @return list<FalloVigilancia>
     */
    public function comprobar(): array
    {
        $fallos = [];
        foreach ($this->comprobaciones as $comprobacion) {
            $fallo = $comprobacion->comprobar();
            if ($fallo !== null) {
                $fallos[] = $fallo;
            }
        }

        return $fallos;
    }

    /**
     * Avisa de los fallos nuevos o que han cambiado y olvida los resueltos.
     *
     * @param list<FalloVigilancia> $fallos
     *
     * @return int Fallos avisados en esta ejecución.
     */
    public function avisar(array $fallos): int
    {
        /** @var array<string, string> $activos */
        $activos = Cache::get(self::CLAVE_ACTIVOS, []);
        $siguen = [];
        $avisados = 0;

        foreach ($fallos as $fallo) {
            $siguen[$fallo->clave] = $fallo->huella;
            if (array_key_exists($fallo->clave, $activos) && $activos[$fallo->clave] === $fallo->huella) {
                continue;
            }

            Log::error(self::TITULO_PREFIJO.$fallo->titulo, ['detalle' => $fallo->detalle]);
            $this->avisarAdmSistema($fallo);
            $avisados++;
        }

        Cache::forever(self::CLAVE_ACTIVOS, $siguen);

        return $avisados;
    }

    private function avisarAdmSistema(FalloVigilancia $fallo): void
    {
        $destinatarios = User::query()->noDesactivados()->role('adm_sistema')->get();
        if ($destinatarios->isEmpty()) {
            Log::error('Vigilancia del sistema sin nadie a quien avisar: no hay ningún adm_sistema activo');

            return;
        }

        foreach ($destinatarios as $destinatario) {
            $this->alertas->crear([
                'tipo' => TipoAlerta::Aviso,
                // Sin modelo de origen: el aviso no enlaza a ninguna pantalla.
                'origen_type' => self::class,
                'origen_id' => 0,
                'titulo' => self::TITULO_PREFIJO.$fallo->titulo,
                'cuerpo' => $fallo->detalle,
                'destinatario_type' => DestinatarioType::Usuario,
                'destinatario_usuario_id' => $destinatario->id,
            ]);

            // P9d del cierre de la 1.0: además, por correo, por si nadie entra en VIDA a mirar las alertas
            $this->comunicaciones->avisar(Destinatario::deUsuario($destinatario), AvisosSistema::falloVigilancia($fallo));
        }
    }
}
