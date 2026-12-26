<?php

namespace App\Services\Mundos;

use App\Services\AmbitoUsuario;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\CredencialesDemo;
use Database\Seeders\Demo\DemoInvariantChecker;
use Database\Seeders\Demo\DemoMundoAditivoBuilder;
use Database\Seeders\Demo\DemoReferenciaResolver;
use Database\Seeders\Demo\DemoRegistrador;
use Database\Seeders\Demo\DemoWorldLoader;
use Database\Seeders\Demo\FueraDeProduccion;
use Database\Seeders\Demo\PaqueteDelMundo;
use Illuminate\Database\Connection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use RuntimeException;

/**
 * Aplica mundos aditivos sobre el paquete vigente y compensa los objetos de custodia si la
 * transacción de base de datos no confirma la carga.
 */
final class CargaMundo
{
    public function __construct(private readonly ExclusionOperaciones $exclusion, private readonly DemoWorldLoader $loader) {}

    public function validarDestino(string $identidad): void
    {
        FueraDeProduccion::exigir(self::class);
        $config = $this->loader->load($identidad);
        PaqueteDelMundo::exigir($config);
        $registrador = new DemoRegistrador($config['etiqueta']);
        $referencias = (new DemoReferenciaResolver($registrador, $config['municipio']))->resolver($config['existentes'], soloValidar: true);
        DemoMundoAditivoBuilder::comprobarConfiguracion($config, $referencias);
    }

    /**
     * @param callable(string): void|null $informar
     *
     * @return array{registrador: DemoRegistrador, credenciales: CredencialesDemo}
     */
    public function cargar(string $identidad, bool $simular = false, ?callable $informar = null, ?string $idOperacion = null): array
    {
        FueraDeProduccion::exigir(self::class);
        $recursos = app(DestinoMundos::class)->recursos();

        $registro = ['id' => $idOperacion ?? (string) Str::uuid(), 'solicitante' => Auth::id() ?? 'consola', 'fecha' => now()->toIso8601String(),
            'destino' => app(DestinoMundos::class)->huella(), 'accion' => $simular ? 'simular' : 'cargar', 'mundo' => $identidad, 'estado' => 'en_curso'];
        $auditoria = app(RegistroOperaciones::class);
        $auditoria->guardar($registro);
        try {
            $resultado = $this->exclusion->ejecutar($recursos, fn (Connection $conexion) => $this->ejecutarCarga($identidad, $simular, $informar, $recursos, true, $conexion));
        } catch (\Throwable $e) {
            $registro['estado'] = 'fallida';
            $auditoria->guardar($registro);
            throw $e;
        }
        $registro['estado'] = 'completada';
        $registro['resumen'] = $resultado['registrador']->resumen();
        $auditoria->guardar($registro);

        return $resultado;
    }

    /**
     * @param callable(string): void|null $informar
     *
     * @return array{registrador: DemoRegistrador, credenciales: CredencialesDemo}
     */
    public function cargarDentroDeOperacion(string $identidad, Connection $conexion, ?callable $informar = null): array
    {
        FueraDeProduccion::exigir(self::class);
        $recursos = app(DestinoMundos::class)->recursos();
        $this->exclusion->verificar($conexion, $recursos);

        return $this->ejecutarCarga($identidad, false, $informar, $recursos, false, $conexion);
    }

    /**
     * @param callable(string): void|null $informar
     * @param list<string> $recursos
     *
     * @return array{registrador: DemoRegistrador, credenciales: CredencialesDemo}
     */
    private function ejecutarCarga(string $identidad, bool $simular, ?callable $informar, array $recursos, bool $gestionaPendiente, Connection $conexion): array
    {
        $credenciales = app(CredencialesDemo::class);
        $config = $this->loader->load($identidad);
        PaqueteDelMundo::exigir($config);
        $registrador = new DemoRegistrador($config['etiqueta']);
        $reloj = Carbon::getTestNow();
        $relojInmutable = CarbonImmutable::getTestNow();
        $actor = Auth::user();
        $clavesSesion = [CentroDeUsuario::CLAVE_SESION, CentroDeUsuario::CLAVE_SESION_SUPERVISION];
        $contextoSesion = Session::only($clavesSesion);
        $almacenOriginal = app(AlmacenDocumentos::class);
        $almacen = new AlmacenDocumentosMundo($almacenOriginal);
        if ($gestionaPendiente) {
            $this->exclusion->marcarPendiente($recursos);
        }
        app()->instance(AlmacenDocumentos::class, $almacen);
        Session::forget($clavesSesion);
        $enConfirmacion = false;

        try {
            DB::transaction(function () use ($config, $registrador, $simular, $informar, $credenciales, &$enConfirmacion, $conexion, $recursos): void {
                $fecha = $this->fechaReferencia($config['id'], $config['etiqueta'], $config['municipio']);
                Carbon::setTestNow($fecha);
                CarbonImmutable::setTestNow($fecha);

                $planes = (new DemoMundoAditivoBuilder($registrador, $informar, $credenciales))->build($config);
                $violaciones = (new DemoInvariantChecker)->check($planes);
                if ($violaciones !== []) {
                    throw new RechazoOperacionMundosException('El mundo viola invariantes de dominio: '.implode(' ', $violaciones));
                }
                if ($informar !== null) {
                    $informar('Invariantes verificadas: sin violaciones.');
                }

                if ($simular) {
                    throw new SimulacionMundo;
                }
                $this->exclusion->verificar($conexion, $recursos);
                $credenciales->guardar();
                $enConfirmacion = true;
            });
        } catch (\Throwable $e) {
            if ($enConfirmacion) {
                throw new RuntimeException('No se pudo verificar la confirmación de la base. Operaciones bloqueadas hasta resolverla.', 0, $e);
            }
            // La transacción ya se ha revertido; quedan los objetos externos de esta carga.
            try {
                $almacen->compensar();
                $credenciales->compensar();
                if ($gestionaPendiente) {
                    $this->exclusion->resolverPendiente($recursos);
                }
            } catch (\Throwable $fallo) {
                throw new RuntimeException('No se pudo verificar la compensación de la carga. Operaciones bloqueadas hasta resolverla.', 0, $fallo);
            }
            if (! $e instanceof SimulacionMundo) {
                throw $e;
            }
        } finally {
            app()->instance(AlmacenDocumentos::class, $almacenOriginal);
            Carbon::setTestNow($reloj);
            CarbonImmutable::setTestNow($relojInmutable);
            if ($actor === null) {
                Auth::forgetUser();
            } else {
                Auth::setUser($actor);
            }
            Session::forget($clavesSesion);
            Session::put($contextoSesion);
            app(AmbitoUsuario::class)->olvidar();
            app(CentroDeUsuario::class)->olvidar();
        }

        if ($gestionaPendiente) {
            $this->exclusion->resolverPendiente($recursos);
        }

        return ['registrador' => $registrador, 'credenciales' => $credenciales];
    }

    private function fechaReferencia(string $identidad, string $etiqueta, string $municipio): Carbon
    {
        $mundo = DB::table('demo_mundos')->where('identidad', $identidad)->first();
        if ($mundo !== null) {
            if ($mundo->etiqueta !== $etiqueta || $mundo->municipio !== $municipio) {
                throw new RechazoOperacionMundosException('La definición cambia la identidad, etiqueta o municipio de un mundo ya cargado.');
            }

            return Carbon::parse($mundo->fecha_referencia);
        }
        if (DB::table('demo_mundos')->where('etiqueta', $etiqueta)->exists()) {
            throw new RechazoOperacionMundosException('La etiqueta ya pertenece a otro mundo.');
        }
        $fecha = now()->startOfSecond();
        DB::table('demo_mundos')->insert([
            'identidad' => $identidad, 'etiqueta' => $etiqueta, 'municipio' => $municipio, 'fecha_referencia' => $fecha,
        ]);

        return $fecha;
    }
}
