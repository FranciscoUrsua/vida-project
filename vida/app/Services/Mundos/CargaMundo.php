<?php

namespace App\Services\Mundos;

use App\Services\Instantaneas\GestorInstantaneas;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoInvariantChecker;
use Database\Seeders\Demo\DemoMundoAditivoBuilder;
use Database\Seeders\Demo\DemoRegistrador;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Demo\FueraDeProduccion;
use Database\Seeders\Demo\PaqueteDelMundo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class CargaMundo
{
    public function __construct(private readonly ExclusionOperaciones $exclusion, private readonly DemoWorldLoader $loader) {}

    /**
     * @param callable(string): void|null $informar
     *
     * @return array{registrador: DemoRegistrador, credenciales: CredencialesDemo}
     */
    public function cargar(string $identidad, bool $simular = false, ?callable $informar = null): array
    {
        FueraDeProduccion::exigir(self::class);
        $credenciales = app(CredencialesDemo::class);
        $recursos = [...array_values(app(GestorInstantaneas::class)->carpetasDeFicheros()), $credenciales->ruta()];

        return $this->exclusion->ejecutar($recursos, function () use ($identidad, $simular, $informar, $credenciales): array {
            $config = $this->loader->load($identidad);
            PaqueteDelMundo::exigir($config);
            $registrador = new DemoRegistrador($config['etiqueta']);
            $reloj = Carbon::getTestNow();
            $relojInmutable = CarbonImmutable::getTestNow();
            $actor = Auth::user();

            try {
                DB::transaction(function () use ($config, $registrador, $simular, $informar, $credenciales): void {
                    $fecha = $this->fechaReferencia($config['id'], $config['etiqueta'], $config['municipio']);
                    Carbon::setTestNow($fecha);
                    CarbonImmutable::setTestNow($fecha);

                    $planes = (new DemoMundoAditivoBuilder($registrador, $informar, $credenciales))->build($config);
                    $violaciones = (new DemoInvariantChecker)->check($planes);
                    if ($violaciones !== []) {
                        throw new RuntimeException('El mundo viola invariantes de dominio: '.implode(' ', $violaciones));
                    }
                    if ($informar !== null) {
                        $informar('Invariantes verificadas: sin violaciones.');
                    }

                    if ($simular) {
                        throw new SimulacionMundo;
                    }
                    $credenciales->guardar();
                });
            } catch (SimulacionMundo) {
                // Las entidades creadas dentro de la transacción se han revertido.
            } finally {
                Carbon::setTestNow($reloj);
                CarbonImmutable::setTestNow($relojInmutable);
                if ($actor === null) {
                    Auth::forgetUser();
                } else {
                    Auth::setUser($actor);
                }
            }

            return ['registrador' => $registrador, 'credenciales' => $credenciales];
        });
    }

    private function fechaReferencia(string $identidad, string $etiqueta, string $municipio): Carbon
    {
        $mundo = DB::table('demo_mundos')->where('identidad', $identidad)->first();
        if ($mundo !== null) {
            if ($mundo->etiqueta !== $etiqueta || $mundo->municipio !== $municipio) {
                throw new RuntimeException('La definición cambia la identidad, etiqueta o municipio de un mundo ya cargado.');
            }

            return Carbon::parse($mundo->fecha_referencia);
        }
        if (DB::table('demo_mundos')->where('etiqueta', $etiqueta)->exists()) {
            throw new RuntimeException('La etiqueta ya pertenece a otro mundo.');
        }
        $fecha = now()->startOfSecond();
        DB::table('demo_mundos')->insert([
            'identidad' => $identidad, 'etiqueta' => $etiqueta, 'municipio' => $municipio, 'fecha_referencia' => $fecha,
        ]);

        return $fecha;
    }
}
