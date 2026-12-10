<?php

namespace Modules\Ciudadania\Services\Padron;

use App\Models\Ciudadano;
use Illuminate\Support\Facades\Log;
use LogicException;
use Modules\Ciudadania\Contracts\PadronConectorInterface;
use Modules\Ciudadania\Services\NormalizadorCiudadano;
use Modules\Ciudadania\Services\Padron\Conectores\EpobConecta\EpobConectaPadronConector;
use Modules\Ciudadania\Services\Padron\Conectores\MockPadronConector;
use Modules\Ciudadania\Services\Padron\Datos\ResultadoPadron;
use Throwable;

/**
 * Única puerta de VIDA al Padrón: el resto del código no llama nunca a un conector.
 *
 * El conector activo sale de `padron.conector` (configuración del sistema). Las
 * credenciales de cada conector van en `.env` y `config/padron.php`, nunca en la base de datos.
 */
class PadronService
{
    /** @var array<string, class-string<PadronConectorInterface>> */
    public const CONECTORES = [
        MockPadronConector::IDENTIFICADOR => MockPadronConector::class,
        EpobConectaPadronConector::IDENTIFICADOR => EpobConectaPadronConector::class,
    ];

    /**
     * Consulta el Padrón por documento.
     *
     * @param Ciudadano|array<string, mixed> $persona La persona ya creada o, en el alta, su contexto (`contexto_alta`, `es_vvg`).
     * @param string $tipo nif | nie | pasaporte
     *
     * @throws LogicException Si la persona es del circuito VVG (principio 4.1, PAD-2): no se llama a ningún conector ni se registra nada.
     */
    public function consultar(Ciudadano|array $persona, string $tipo, string $valor): ResultadoPadron
    {
        if (self::esVvg($persona)) {
            throw new LogicException('Consulta al Padrón prohibida para VVG (principio 4.1).');
        }

        $conector = $this->conectorActivo();
        if ($conector === null) {
            return ResultadoPadron::noConfigurado();
        }

        $valor = self::normalizarDocumento($valor);
        $inicio = hrtime(true);

        try {
            $resultado = $conector->consultarPorDocumento($tipo, $valor);
        } catch (Throwable $e) {
            // El contrato prohíbe que el conector lance; si lo hace, el alta no se rompe
            Log::channel('padron')->error('Excepción del conector del Padrón', ['conector' => $conector->identificador(), 'excepcion' => $e::class]);
            $resultado = ResultadoPadron::noDisponible();
        }

        // Sin nombres ni documento en claro (PAD-5): el hash basta para cruzar con el registro del municipio
        Log::channel('padron')->info('Consulta al Padrón', [
            'conector' => $conector->identificador(),
            'operacion' => 'consultarPorDocumento',
            'estado' => $resultado->estado->value,
            'convivientes' => count($resultado->convivientes),
            'ms' => (int) round((hrtime(true) - $inicio) / 1_000_000),
            'documento_hash' => hash('sha256', $valor),
        ]);

        return $resultado;
    }

    /** La forma canónica de VIDA, la misma con que se guarda y se busca el documento por hash. */
    public static function normalizarDocumento(string $valor): string
    {
        return NormalizadorCiudadano::documentoCanonico(trim($valor));
    }

    /**
     * Clave del conector que se usa de verdad, o null si no hay ninguno válido.
     *
     * El mock nunca en producción aunque esté configurado (PAD-4). Sin la clave, solo los
     * tests usan el mock: en los demás entornos hay que configurarlo.
     */
    public static function conectorConfigurado(): ?string
    {
        $porDefecto = app()->environment('testing') ? MockPadronConector::IDENTIFICADOR : null;
        $configurado = configuracion_sistema('padron.conector', $porDefecto);

        if (! is_string($configurado) || ! isset(self::CONECTORES[$configurado])) {
            return null;
        }

        if (app()->environment('production') && self::esDePrueba($configurado)) {
            Log::channel('padron')->warning('padron.conector = mock no se usa en producción: se trata como sin Padrón configurado.');

            return null;
        }

        return $configurado;
    }

    /**
     * Alta VVG: `contexto_alta = vvg`, y la protección que pone el alta VVG va siempre con
     * `es_vvg` (AltaCiudadano::guardar), así que las dos marcas cubren los tres casos de PAD-2.
     *
     * @param Ciudadano|array<string, mixed> $persona
     */
    public static function esVvg(Ciudadano|array $persona): bool
    {
        if ($persona instanceof Ciudadano) {
            return (bool) $persona->es_vvg || $persona->contexto_alta === 'vvg';
        }

        return (bool) ($persona['es_vvg'] ?? false) || ($persona['contexto_alta'] ?? null) === 'vvg';
    }

    /** Conectores que inventan datos: nunca en producción (PAD-4). */
    private static function esDePrueba(string $conector): bool
    {
        return $conector === MockPadronConector::IDENTIFICADOR;
    }

    private function conectorActivo(): ?PadronConectorInterface
    {
        $clave = self::conectorConfigurado();

        return $clave === null ? null : app(self::CONECTORES[$clave]);
    }
}
