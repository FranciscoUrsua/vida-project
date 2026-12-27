<?php

namespace App\Services\Municipios\Carga;

use App\Models\MunicipioPaquete;
use App\Services\Instantaneas\GestorInstantaneas;
use App\Services\Mundos\DestinoMundos;
use App\Services\Mundos\ExclusionOperaciones;
use App\Services\Municipios\Carga\Modulos\CargaAmbitos;
use App\Services\Municipios\Carga\Modulos\CargaCentros;
use App\Services\Municipios\Carga\Modulos\CargaConfiguracion;
use App\Services\Municipios\Carga\Modulos\CargaConsentimientos;
use App\Services\Municipios\Carga\Modulos\CargaOrganizacion;
use App\Services\Municipios\Carga\Modulos\CargaPrestaciones;
use App\Services\Municipios\Carga\Modulos\CargaRequisitos;
use App\Services\Municipios\Carga\Modulos\CargaServicios;
use App\Services\Municipios\Carga\Modulos\CargaTerritorio;
use App\Services\Municipios\Carga\Modulos\CargaTiposCentro;
use App\Services\Municipios\Carga\Modulos\CargaTiposPlan;
use App\Services\Municipios\Carga\Modulos\ModuloPaquete;
use App\Services\Municipios\PaqueteMunicipal;
use App\Services\Municipios\Validacion\ResultadoValidacion;
use App\Services\Municipios\Validacion\ValidadorPaquete;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Modules\Organizacion\Services\ConfiguracionService;

/**
 * Carga un paquete municipal (separación del municipio, tarea 2.3): valida, y solo sin
 * errores carga los módulos en el orden de D1, cada uno en su transacción. Crea lo que falta y no
 * modifica lo que existe (opción A de DS-2026-12-14-15). Nadie lo llama por defecto: ni los
 * seeders, ni las migraciones, ni el planificador (TF-MUN-10).
 */
class CargadorPaquete
{
    /** Orden de carga (D1): cada tipo de centro encuentra su UO funcional y cada consentimiento su centro. */
    public const ORDEN = [
        CargaConfiguracion::MODULO => CargaConfiguracion::class,
        CargaOrganizacion::MODULO => CargaOrganizacion::class,
        CargaTerritorio::MODULO => CargaTerritorio::class,
        CargaTiposCentro::MODULO => CargaTiposCentro::class,
        CargaTiposPlan::MODULO => CargaTiposPlan::class,
        CargaPrestaciones::MODULO => CargaPrestaciones::class,
        CargaCentros::MODULO => CargaCentros::class,
        // Después del territorio y de los centros: un ámbito une los dos
        CargaAmbitos::MODULO => CargaAmbitos::class,
        CargaConsentimientos::MODULO => CargaConsentimientos::class,
        // Después de los centros: una prestación de un servicio puede tramitarla la UO de un centro
        CargaServicios::MODULO => CargaServicios::class,
        CargaRequisitos::MODULO => CargaRequisitos::class,
    ];

    public function __construct(
        private readonly ValidadorPaquete $validador,
        private readonly ConfiguracionService $configuracion,
    ) {}

    /**
     * @param list<string>|null $solo Módulos que cargar; null, todos los del manifiesto.
     * @param bool $simular `--dry-run`: carga dentro de una transacción que se deshace al final, así
     *                      que el informe es exactamente el de la carga real.
     *
     * @return array{validacion: ResultadoValidacion, informe: InformeCarga|null}
     *
     * @throws InvalidArgumentException si `$solo` nombra un módulo que no existe
     */
    public function cargar(PaqueteMunicipal $paquete, ?array $solo = null, bool $simular = false, ?string $usuario = null, ?int $userId = null): array
    {
        $recursos = app()->isProduction() ? [] : [...array_values(app(GestorInstantaneas::class)->carpetasDeFicheros()), app(DestinoMundos::class)->control()];

        return app(ExclusionOperaciones::class)->ejecutar($recursos, fn () => $this->cargarConExclusion($paquete, $solo, $simular, $usuario, $userId));
    }

    /**
     * @param list<string>|null $solo
     *
     * @return array{validacion: ResultadoValidacion, informe: InformeCarga|null}
     */
    private function cargarConExclusion(PaqueteMunicipal $paquete, ?array $solo, bool $simular, ?string $usuario, ?int $userId): array
    {
        $desconocidos = array_diff($solo ?? [], array_keys(self::ORDEN));
        if ($desconocidos !== []) {
            throw new InvalidArgumentException('Módulos desconocidos: '.implode(', ', $desconocidos).'. Se conocen: '.implode(', ', array_keys(self::ORDEN)).'.');
        }

        $validacion = $this->validador->validar($paquete);
        if (! $validacion->valido()) {
            return ['validacion' => $validacion, 'informe' => null];
        }

        $manifiesto = $paquete->manifiesto();
        $modulos = array_values(array_filter(
            array_keys(self::ORDEN),
            fn (string $m) => in_array($m, $manifiesto['modulos'] ?? [], true) && ($solo === null || in_array($m, $solo, true)),
        ));
        $informe = new InformeCarga;
        foreach ($validacion->avisos as $aviso) {
            $informe->aviso('paquete', (string) $aviso);
        }

        $cargar = function () use ($paquete, $modulos, $informe, $manifiesto, $usuario, $userId): void {
            foreach ($modulos as $modulo) {
                $informe->empezar($modulo);
                /** @var ModuloPaquete $carga */
                $carga = app(self::ORDEN[$modulo]);
                DB::transaction(fn () => $carga->cargar($paquete, $informe));
            }
            MunicipioPaquete::create([
                'slug' => $paquete->slug,
                'version' => (int) $manifiesto['version'],
                'usuario' => $usuario ?? 'consola',
                'user_id' => $userId,
                'modulos' => $modulos,
                'resumen' => [...$informe->resumen(), 'parciales' => $this->parciales($manifiesto)],
            ]);
        };

        if (! $simular) {
            $cargar();

            return ['validacion' => $validacion, 'informe' => $informe];
        }

        try {
            DB::transaction(function () use ($cargar): void {
                $cargar();
                throw new SimulacionDeshecha;
            });
        } catch (SimulacionDeshecha) {
            // La caché se llenó con los valores de la simulación
            $this->configuracion->limpiarCache();
        }

        return ['validacion' => $validacion, 'informe' => $informe];
    }

    /**
     * @param array<string, mixed> $manifiesto
     *
     * @return list<string> Ficheros que el manifiesto declara parciales (D1).
     */
    private function parciales(array $manifiesto): array
    {
        return array_keys(array_filter((array) ($manifiesto['ficheros'] ?? []), fn ($f) => is_array($f) && ! empty($f['parcial'])));
    }
}
