<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;

/**
 * Tipos de consentimiento, con su versión 1 publicada sin validar (RN-18), como los creaba el
 * seeder del CIAM hasta la tarea 2.4. Su centro se busca por el código del paquete y luego por
 * nombre; si no existe, el tipo se omite y se dice (D1): al relanzar con el centro, se crea.
 */
class CargaConsentimientos implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'consentimientos';

    public function __construct(
        private readonly CodigosPaquete $codigos,
        private readonly CatalogoConsentimientosService $catalogo,
    ) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if (! $paquete->existe('consentimientos/tipos.yaml')) {
            return;
        }

        foreach ($paquete->yaml('consentimientos/tipos.yaml')['tipos_consentimiento'] ?? [] as $tipo) {
            $nombre = "consentimiento {$tipo['codigo']}";
            $centro = $this->centro($paquete->slug, $tipo);
            if ($centro === null) {
                $informe->omitido(self::MODULO, $nombre, 'no existe su centro '.($tipo['centro'] ?? $tipo['centro_nombre']));

                continue;
            }

            $existente = TipoConsentimiento::where('propietario_type', $centro->getMorphClass())
                ->where('propietario_id', $centro->id)
                ->where('codigo', $tipo['codigo'])
                ->first();
            if ($existente !== null) {
                $informe->existente(self::MODULO);
                if ($this->diferencias(['nombre' => $tipo['nombre']], ['nombre' => $existente->nombre]) !== []) {
                    $informe->distinto(self::MODULO, "{$nombre} de «{$centro->nombre}»", ['nombre']);
                }

                continue;
            }

            DB::transaction(fn () => $this->crear($paquete, $centro, $tipo));
            $informe->creado(self::MODULO, "{$nombre} de «{$centro->nombre}»");
        }
    }

    /** @param array<string, mixed> $tipo */
    private function centro(string $slug, array $tipo): ?Centro
    {
        $id = isset($tipo['centro']) ? $this->codigos->id($slug, CargaCentros::ENTIDAD, (string) $tipo['centro']) : null;

        return ($id === null ? null : Centro::find($id))
            ?? (isset($tipo['centro_nombre']) ? Centro::where('nombre', $tipo['centro_nombre'])->orderBy('id')->first() : null);
    }

    /** @param array<string, mixed> $tipo */
    private function crear(PaqueteMunicipal $paquete, Centro $centro, array $tipo): void
    {
        $datos = array_filter([
            'codigo' => $tipo['codigo'],
            'nombre' => $tipo['nombre'],
            'clave_comun' => $tipo['clave_comun'] ?? null,
            'naturaleza' => NaturalezaConsentimiento::from($tipo['naturaleza']),
            'ambito_representacion' => isset($tipo['ambito_representacion']) ? AmbitoRepresentacion::from($tipo['ambito_representacion']) : null,
            'efecto_cambio_otorgante' => isset($tipo['efecto_cambio_otorgante']) ? EfectoCambioOtorgante::from($tipo['efecto_cambio_otorgante']) : null,
            'exige_escaneo' => $tipo['exige_escaneo'] ?? null,
        ], fn ($v) => $v !== null);
        $nuevo = $this->catalogo->crearTipo($centro, $datos);

        foreach ($tipo['reglas'] as $orden => $regla) {
            $nuevo->reglas()->create([
                'orden' => $orden,
                'condicion' => $regla['condicion'],
                'otorgante' => RolOtorgante::from($regla['otorgante']),
                'firma_persona' => (bool) ($regla['firma_persona'] ?? false),
            ]);
        }
        foreach ($tipo['vias'] ?? [] as $via) {
            $nuevo->vias()->create(['via' => ViaAlternativa::from($via)]);
        }

        // El fichero acaba en salto de línea; el texto del seeder no lo llevaba
        $texto = (string) preg_replace('/\n\z/', '', (string) file_get_contents($paquete->ruta('consentimientos/'.$tipo['texto'])));
        $version = $this->catalogo->crearBorrador($nuevo, null, texto: $texto);
        foreach (array_values($tipo['apartados'] ?? []) as $orden => $apartado) {
            $version->apartados()->create(['codigo' => $apartado['codigo'], 'texto' => $apartado['texto'], 'orden' => $orden]);
        }
        $this->catalogo->publicar($version, null, validada: false);
    }
}
