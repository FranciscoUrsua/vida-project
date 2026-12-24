<?php

namespace Database\Seeders\Demo;

use App\Models\User;
use Illuminate\Support\Carbon;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;
use Modules\Comunitaria\Data\DatosEventoComunitario;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\SesionActividadComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;
use Modules\Comunitaria\Services\ActividadComunitariaService;
use Modules\Comunitaria\Services\ReunionComunitariaService;
use Modules\Comunitaria\Services\VinculoService;

/**
 * Datos de prueba de intervención comunitaria de un mundo aditivo (paso 7 de sus instrucciones):
 * espacios y entidades con sus contactos, vínculos con el centro, reuniones futuras y celebradas y
 * una actividad con sesiones. Todo pasa por los servicios del módulo (con la supervisión del
 * centro como actora) y queda registrado con la etiqueta del mundo. Idempotente por clave: una
 * segunda carga no crea nada. No borra nada.
 */
class DemoComunitariaBuilder
{
    /**
     * @param DemoRegistrador $registrador Registro de lo creado por el mundo.
     */
    public function __construct(private readonly DemoRegistrador $registrador) {}

    /**
     * Crea lo que falte de la sección `comunitaria` del mundo.
     *
     * @param array<string, mixed> $config Sección `comunitaria` del YAML.
     * @param Centro $centro Centro principal del mundo.
     * @param array<string, User> $profesionales Usuarios del mundo por login.
     *
     * @return void
     *
     * @throws \RuntimeException Si falta la supervisora o un profesional del mundo.
     */
    public function build(array $config, Centro $centro, array $profesionales): void
    {
        FueraDeProduccion::exigir(self::class);

        $supervisora = $profesionales[$config['supervisora']] ?? throw new \RuntimeException("Comunitaria: la supervisora {$config['supervisora']} no es del mundo.");
        $convocadas = array_map(
            fn (string $login) => ($profesionales[$login] ?? throw new \RuntimeException("Comunitaria: {$login} no es del mundo."))->id,
            $config['profesionales'],
        );

        $vinculos = [];
        foreach ($config['espacios'] ?? [] as $datos) {
            $espacio = $this->registrador->obtenerOCrear("comunitaria.{$datos['id']}", EspacioComunitario::class, fn () => $this->crearElemento(new EspacioComunitario, $datos));
            $vinculos[$datos['id']] = $this->vincular($centro, $espacio, $datos, $supervisora);
        }
        foreach ($config['entidades'] ?? [] as $datos) {
            $entidad = $this->registrador->obtenerOCrear("comunitaria.{$datos['id']}", EntidadComunitaria::class, fn () => $this->crearElemento(new EntidadComunitaria, $datos));
            $vinculos[$datos['id']] = $this->vincular($centro, $entidad, $datos, $supervisora);
        }

        foreach ($config['reuniones'] ?? [] as $datos) {
            $this->reunion($vinculos[$datos['con']], $datos, $convocadas, $supervisora);
        }

        foreach ($config['actividades'] ?? [] as $datos) {
            $this->actividad($centro, $datos, array_map(fn (string $id) => $vinculos[$id]->id, $datos['con']), $convocadas, $supervisora);
        }
    }

    /**
     * Crea un espacio o una entidad con sus contactos (el primero, referencia).
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     * @param array<string, mixed> $datos
     *
     * @return EspacioComunitario|EntidadComunitaria
     */
    private function crearElemento(EspacioComunitario|EntidadComunitaria $elemento, array $datos): EspacioComunitario|EntidadComunitaria
    {
        $elemento->fill([
            'nombre' => $datos['nombre'],
            'direccion' => $datos['direccion'] ?? null,
            'descripcion' => $datos['descripcion'] ?? null,
            'activo' => true,
        ]);
        if ($elemento instanceof EspacioComunitario) {
            $elemento->fill([
                'tipo_espacio' => $datos['tipo_espacio'],
                'periodicidad_texto' => $datos['periodicidad_texto'] ?? null,
                'convoca_texto' => $datos['convoca_texto'] ?? null,
            ]);
        } else {
            $elemento->fill([
                'tipo_entidad' => $datos['tipo_entidad'],
                'sector' => $datos['sector'],
                'nif' => $datos['nif'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'email' => $datos['email'] ?? null,
                'web' => $datos['web'] ?? null,
            ]);
        }
        $elemento->save();

        foreach ($datos['contactos'] as $i => $contacto) {
            $this->registrador->obtenerOCrear("comunitaria.{$datos['id']}.contacto{$i}", ContactoComunitario::class, function () use ($elemento, $contacto, $i): ContactoComunitario {
                $nuevo = new ContactoComunitario;
                $nuevo->fill([
                    'nombre' => $contacto['nombre'],
                    'apellidos' => $contacto['apellidos'] ?? null,
                    'cargo' => $contacto['cargo'] ?? null,
                    'telefono' => $contacto['telefono'] ?? null,
                    'email' => $contacto['email'] ?? null,
                    'observaciones' => $contacto['observaciones'] ?? null,
                    'es_referencia' => $i === 0,
                    'activo' => true,
                ]);
                $nuevo->contactable()->associate($elemento);
                $nuevo->save();

                return $nuevo;
            });
        }

        return $elemento;
    }

    /**
     * Vínculo del centro con el espacio o la entidad.
     *
     * @param Centro $centro
     * @param EspacioComunitario|EntidadComunitaria $elemento
     * @param array<string, mixed> $datos
     * @param User $supervisora
     *
     * @return VinculoComunitario
     */
    private function vincular(Centro $centro, EspacioComunitario|EntidadComunitaria $elemento, array $datos, User $supervisora): VinculoComunitario
    {
        return $this->registrador->obtenerOCrear(
            "comunitaria.{$datos['id']}.vinculo",
            VinculoComunitario::class,
            fn () => app(VinculoService::class)->crear($centro, $elemento, $datos['vinculo'] ?? [], $supervisora),
        );
    }

    /**
     * Reunión programada (y, si se pide, celebrada con notas y acuerdos).
     *
     * @param VinculoComunitario $vinculo
     * @param array<string, mixed> $datos
     * @param list<int> $convocadas
     * @param User $supervisora
     *
     * @return void
     */
    private function reunion(VinculoComunitario $vinculo, array $datos, array $convocadas, User $supervisora): void
    {
        $clave = "comunitaria.reunion.{$datos['id']}";
        $nueva = $this->registrador->buscar($clave, ReunionComunitaria::class) === null;
        $reunion = $this->registrador->obtenerOCrear($clave, ReunionComunitaria::class, function () use ($vinculo, $datos, $convocadas, $supervisora): ReunionComunitaria {
            $resultado = app(ReunionComunitariaService::class)->programar($vinculo, $this->datosEvento($datos, $convocadas), $supervisora);
            $this->registrador->obtenerOCrear("comunitaria.reunion.{$datos['id']}.evento", EventoAgenda::class, fn () => $resultado->evento);

            return $resultado->registro;
        });

        if ($nueva && isset($datos['acuerdos']) && $reunion->cerrada_en === null) {
            app(ReunionComunitariaService::class)->cerrar($reunion, $datos['notas'] ?? null, $datos['acuerdos'], [], $supervisora);
        }
    }

    /**
     * Actividad con sus sesiones; las marcadas con recuento se cierran.
     *
     * @param Centro $centro
     * @param array<string, mixed> $datos
     * @param list<int> $vinculoIds
     * @param list<int> $convocadas
     * @param User $supervisora
     *
     * @return void
     */
    private function actividad(Centro $centro, array $datos, array $vinculoIds, array $convocadas, User $supervisora): void
    {
        $servicio = app(ActividadComunitariaService::class);
        $actividad = $this->registrador->obtenerOCrear("comunitaria.actividad.{$datos['id']}", ActividadComunitaria::class, fn () => $servicio->crear($centro, [
            'titulo' => $datos['titulo'], 'tipo_actividad' => $datos['tipo_actividad'], 'tematica_principal' => $datos['tematica_principal'],
            'publicos' => $datos['publicos'], 'vinculo_ids' => $vinculoIds, 'descripcion' => $datos['descripcion'] ?? null,
        ], $supervisora));

        foreach ($datos['sesiones'] as $i => $sesion) {
            $clave = "comunitaria.actividad.{$datos['id']}.sesion{$i}";
            $nueva = $this->registrador->buscar($clave, SesionActividadComunitaria::class) === null;
            $registro = $this->registrador->obtenerOCrear($clave, SesionActividadComunitaria::class, function () use ($servicio, $actividad, $sesion, $convocadas, $supervisora, $datos, $i): SesionActividadComunitaria {
                $resultado = $servicio->anadirSesion($actividad, $this->datosEvento($sesion, $convocadas), $supervisora);
                $this->registrador->obtenerOCrear("comunitaria.actividad.{$datos['id']}.sesion{$i}.evento", EventoAgenda::class, fn () => $resultado->evento);

                return $resultado->registro;
            });

            if ($nueva && isset($sesion['recuento']) && $registro->cerrada_en === null) {
                [$h, $m, $o] = $sesion['recuento'];
                $servicio->cerrarSesion($registro, $h, $m, $o, $supervisora);
            }
        }
    }

    /**
     * Datos de agenda desde el YAML: `dias` relativos a hoy (en días laborables) y horas.
     *
     * @param array<string, mixed> $datos
     * @param list<int> $convocadas
     *
     * @return DatosEventoComunitario
     */
    private function datosEvento(array $datos, array $convocadas): DatosEventoComunitario
    {
        $dias = (int) $datos['dias'];
        $fecha = $dias >= 0 ? Carbon::today()->addWeekdays($dias) : Carbon::today()->subWeekdays(-$dias);

        return DatosEventoComunitario::desde([
            'tipo_evento' => $datos['tipo_evento'] ?? 'sesion_actividad',
            'fecha' => $fecha->toDateString(),
            'hora_inicio' => $datos['de'],
            'hora_fin' => $datos['a'],
            'modalidad' => $datos['modalidad'] ?? 'centro',
            'profesional_ids' => $convocadas,
        ]);
    }
}
