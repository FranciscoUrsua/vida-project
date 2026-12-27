<?php

namespace Database\Seeders\Demo;

use App\Enums\OrigenDireccion;
use App\Models\Ciudadano;
use App\Models\DemoWorldRegistro;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\Demo\Ciam\CargarGuionCiam;
use Database\Seeders\Demo\Scenarios\CiamInformacion;
use Database\Seeders\Demo\Scenarios\CiamParticipanteActividad;
use Database\Seeders\Demo\Scenarios\CiamPiaActiva;
use Database\Seeders\Demo\Scenarios\CiamPiaCerrada;
use Database\Seeders\Demo\Scenarios\EscenarioCiam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Sala;
use Modules\Centro\Models\SesionActividad;
use Modules\Centro\Models\TipoActividad;
use Modules\Intervencion\Models\PlanDeIntervencion;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use Modules\Usuarios\Models\UsuarioRol;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Constructor de mundos demo en modo aditivo (`demo:load`).
 *
 * Añade el mundo a los datos existentes sin borrar ni modificar nada ajeno:
 * resuelve las referencias de 'existentes', y crea profesionales, actividades
 * y ciudadanas a través del DemoRegistrador, que etiqueta cada entidad creada
 * y hace la carga idempotente.
 *
 * La transacción, el dry-run y la protección de entorno son responsabilidad del
 * comando que lo invoca (DemoLoadCommand).
 *
 * @see DemoLoadCommand
 * @see DemoRegistrador
 */
class DemoMundoAditivoBuilder
{
    /** @var array<string, class-string<EscenarioCiam>> Escenario YAML → clase */
    private const ESCENARIOS = [
        'ciam_pia_activa' => CiamPiaActiva::class,
        'ciam_pia_cerrada' => CiamPiaCerrada::class,
        'ciam_participante_actividad' => CiamParticipanteActividad::class,
        'ciam_informacion' => CiamInformacion::class,
        'informacion' => CiamInformacion::class,
    ];

    /** @var callable|null Función para mensajes de progreso */
    private mixed $output;

    private readonly CredencialesDemo $credenciales;

    /**
     * @param array<string, mixed> $configuracion
     * @param array<string, array<string, Model>> $referencias
     */
    public static function comprobarConfiguracion(array $configuracion, array $referencias): void
    {
        if (in_array('ciam_guion', $configuracion['extensiones'] ?? [], true)) {
            CargarGuionCiam::comprobarConfiguracion($referencias);
        }
    }

    /** @param array<string, mixed> $configuracion */
    public static function comprobarResultado(array $configuracion): void
    {
        if (in_array('ciam_guion', $configuracion['extensiones'] ?? [], true) && Artisan::call('demo:ciam:comprobar') !== 0) {
            throw new RuntimeException('El resultado del guion CIAM no supera su comprobación. '.trim(Artisan::output()));
        }
    }

    /**
     * @param DemoRegistrador $registrador Registro de lo creado por el mundo
     * @param callable|null $output Callable para mensajes de progreso
     * @param CredencialesDemo|null $credenciales Quien carga el mundo la pasa para guardar y mostrar las contraseñas nuevas
     */
    public function __construct(private readonly DemoRegistrador $registrador, ?callable $output = null, ?CredencialesDemo $credenciales = null)
    {
        $this->output = $output;
        $this->credenciales = $credenciales ?? app(CredencialesDemo::class);
    }

    /**
     * Construye el mundo aditivo completo.
     *
     * @param array<string, mixed> $worldConfig Configuración validada por DemoWorldLoader (modo aditivo)
     *
     * @return list<int> Ids de los planes del mundo (para el verificador de invariantes)
     *
     * @throws RuntimeException Si una referencia falla o un correo ya pertenece a otro usuario
     */
    public function build(array $worldConfig): array
    {
        FueraDeProduccion::exigir(self::class);
        PaqueteDelMundo::exigir($worldConfig);

        $this->line('Resolviendo referencias a entidades existentes...');
        $refs = (new DemoReferenciaResolver($this->registrador, $worldConfig['municipio']))->resolver($worldConfig['existentes']);

        self::comprobarConfiguracion($worldConfig, $refs);

        $this->line('Creando profesionales...');
        $profesionales = $this->buildProfesionales($worldConfig['profesionales'], $refs);

        $this->line('Creando actividades y sesiones...');
        $sesiones = $this->buildActividades($worldConfig['actividades'] ?? [], $refs, $profesionales);

        $centro = $this->centroPrincipal($worldConfig, $refs);
        /** @var TipoPlan|null $tipoPlan */
        $tipoPlan = isset($worldConfig['tipo_plan']) ? $refs['tipos_plan'][$worldConfig['tipo_plan']] : null;

        $ctx = new DemoContextoAditivo(
            $this->registrador,
            $centro,
            $this->uoDeCentro($centro),
            $tipoPlan,
            $profesionales,
            $sesiones,
        );

        $this->line('Creando ciudadanas y escenarios...');
        $this->buildEscenarios($worldConfig['escenarios'] ?? [], $profesionales, $ctx, $worldConfig['domicilios'] ?? []);

        if (! empty($worldConfig['comunitaria'])) {
            // Sin el módulo activo en el centro, los servicios lo rechazarían: se omite sin romper la carga
            if ($centro->tieneComunitaria()) {
                $this->line('Creando intervención comunitaria...');
                (new DemoComunitariaBuilder($this->registrador))->build($worldConfig['comunitaria'], $centro, $profesionales);
            } else {
                $this->line('Intervención comunitaria omitida: el centro no tiene el módulo activo.');
            }
        }

        if (in_array('ciam_guion', $worldConfig['extensiones'] ?? [], true)) {
            (new CargarGuionCiam)->ejecutar($this->registrador, $refs);
        }

        // Devolver el generador global a un estado no determinista tras sembrarlo por ciudadana.
        mt_srand();

        return DemoWorldRegistro::de($this->registrador->etiqueta())
            ->deTipo(PlanDeIntervencion::class)
            ->pluck('registrable_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Crea usuarios, perfiles profesionales, adscripciones y roles del mundo.
     *
     * Los roles se crean como UsuarioRol en estado 'activo' (ya aprobados, también
     * los de aprobación previa como 'supervision'): el observer los sincroniza con
     * Spatie y así resisten `usuarios:reconciliar-roles`. Las cuentas no pasan por
     * el onboarding (primer_acceso = false), igual que en los mundos de reset.
     *
     * @param list<array<string, mixed>> $config Profesionales del YAML
     * @param array<string, array<string, Model>> $refs Referencias resueltas
     *
     * @return array<string, User> Usuarios por login
     *
     * @throws RuntimeException Si un correo ya pertenece a un usuario ajeno al mundo
     */
    private function buildProfesionales(array $config, array $refs): array
    {
        $tipoRelacionId = TipoRelacionProfesional::where('slug', 'funcionario')->value('id')
            ?? TipoRelacionProfesional::activos()->value('id');

        $usuarios = [];

        foreach ($config as $prof) {
            $login = $prof['login'];
            $fechaInicio = $prof['fecha_inicio'] ?? today();
            /** @var Centro $centro */
            $centro = $refs['centros'][$prof['centro']];
            /** @var Cargo $cargo */
            $cargo = $refs['cargos'][$prof['cargo']];
            $uo = $this->uoDeCentro($centro);

            // Nunca se sobrescribe un usuario que no ha creado este mundo.
            if ($this->registrador->buscar("{$login}.usuario", User::class) === null
                && User::where('email', $login)->exists()) {
                throw new RuntimeException(
                    "Ya existe un usuario con el correo '{$login}' que no pertenece a ".
                    "{$this->registrador->etiqueta()}. No se sobrescribe."
                );
            }

            $profesional = $this->registrador->obtenerOCrear("{$login}.profesional", Profesional::class, fn () => Profesional::create([
                'nombre' => $prof['nombre'],
                'apellido1' => $prof['apellido1'],
                'apellido2' => $prof['apellido2'] ?? null,
                'sexo' => $prof['sexo'] ?? 'F',
                'cargo_id' => $cargo->id,
                'tipo_relacion_id' => $tipoRelacionId,
                'email_profesional' => $login,
                'fecha_inicio' => $fechaInicio,
                'activo' => true,
                'unidad_organizativa_id' => $uo->id,
            ]));

            $user = $this->registrador->obtenerOCrear("{$login}.usuario", User::class, function () use ($login, $prof, $profesional) {
                // Sin profesional_id al crear: User::booted() auto-asigna consulta_basica a los
                // usuarios con profesional creados sin roles, y el mundo solo debe tener los roles
                // declarados en el YAML. Se vincula el profesional justo después (mismo patrón
                // que usa el flujo de alta). booted() también fuerza name = email al crear.
                $user = User::create([
                    'email' => $login,
                    'password' => $this->credenciales->para($login),
                    'email_verified_at' => now(),
                    'primer_acceso' => false,
                ]);

                $user->update([
                    'name' => trim("{$prof['nombre']} {$prof['apellido1']} ".($prof['apellido2'] ?? '')),
                    'profesional_id' => $profesional->id,
                ]);

                return $user;
            });

            $this->registrador->obtenerOCrear("{$login}.adscripcion", UsuarioUo::class, fn () => UsuarioUo::create([
                'usuario_id' => $user->id,
                'unidad_organizativa_id' => $uo->id,
                'tipo_vinculo' => 'interno',
                'fecha_inicio' => $fechaInicio,
            ]));

            foreach ($prof['roles'] as $nombreRol) {
                $rol = Role::findByName($nombreRol, 'web');

                $this->registrador->obtenerOCrear("{$login}.rol.{$nombreRol}", UsuarioRol::class, fn () => UsuarioRol::create([
                    'usuario_id' => $user->id,
                    'rol_id' => $rol->id,
                    'fecha_inicio' => $fechaInicio,
                    'estado' => 'activo',
                ]));

            }

            $usuarios[$login] = $user;
            $this->line("  {$login} (".implode(', ', $prof['roles']).')');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $usuarios;
    }

    /**
     * Crea las actividades del mundo y sus sesiones.
     *
     * El estado de cada sesión se deduce de su fecha si el YAML no lo indica:
     * pasada → 'celebrada', hoy o futura → 'programada'.
     *
     * @param list<array<string, mixed>> $config Actividades del YAML
     * @param array<string, array<string, Model>> $refs Referencias resueltas
     * @param array<string, User> $profesionales Usuarios por login
     *
     * @return array<string, list<SesionActividad>> Sesiones por id de actividad del YAML
     */
    private function buildActividades(array $config, array $refs, array $profesionales): array
    {
        $sesionesPorActividad = [];

        foreach ($config as $act) {
            /** @var Centro $centro */
            $centro = $refs['centros'][$act['centro']];
            /** @var TipoActividad $tipo */
            $tipo = $refs['tipos_actividad'][$act['tipo']];

            $claveActividad = "actividad.{$act['id']}";
            $nuevaActividad = $this->registrador->buscar($claveActividad, Actividad::class) === null;
            $actividad = $this->registrador->obtenerOCrear($claveActividad, Actividad::class, fn () => Actividad::create([
                'centro_id' => $centro->id,
                'tipo_actividad_id' => $tipo->id,
                'nombre' => $act['nombre'],
                'descripcion' => $act['descripcion'] ?? null,
                'modo_acceso' => $act['modo_acceso'],
                'aforo_total' => $act['aforo_total'] ?? null,
                'aforo_prescripcion' => $act['aforo_prescripcion'] ?? null,
                'requiere_inscripcion_centro' => $act['requiere_inscripcion_centro'] ?? false,
                'activa' => true,
                'fecha_alta' => today(),
            ]));

            $sesionesPorActividad[$act['id']] = [];
            if ($actividad->trashed()) {
                continue;
            }
            if ($nuevaActividad) {
                $actividad->profesionales()->syncWithoutDetaching($this->idsProfesional($act['profesionales'] ?? [], $profesionales));
            }

            foreach ($act['sesiones'] ?? [] as $n => $ses) {
                $fecha = today()->addDays((int) rtrim($ses['fecha'], 'd'));
                /** @var Sala|null $sala */
                $sala = isset($ses['sala']) ? $refs['salas'][$ses['sala']] : null;

                $claveSesion = "{$claveActividad}.".($ses['id'] ?? 'sesion_'.($n + 1));
                $nuevaSesion = $this->registrador->buscar($claveSesion, SesionActividad::class) === null;
                $sesion = $this->registrador->obtenerOCrear(
                    $claveSesion,
                    SesionActividad::class,
                    fn () => SesionActividad::create([
                        'actividad_id' => $actividad->id,
                        'fecha' => $fecha->toDateString(),
                        'hora_inicio' => $ses['hora_inicio'],
                        'hora_fin' => $ses['hora_fin'] ?? null,
                        'estado' => $ses['estado'] ?? ($fecha->lt(today()) ? 'celebrada' : 'programada'),
                        'sala_id' => $sala?->id,
                    ])
                );

                if ($nuevaSesion) {
                    $sesion->profesionales()->syncWithoutDetaching(
                        $this->idsProfesional($ses['profesionales'] ?? $act['profesionales'] ?? [], $profesionales)
                    );
                }

                $sesionesPorActividad[$act['id']][] = $sesion;
            }

            $this->line("  {$act['nombre']} (".count($act['sesiones'] ?? []).' sesiones)');
        }

        return $sesionesPorActividad;
    }

    /**
     * Crea las ciudadanas y construye su escenario.
     *
     * Cada ciudadana recibe una clave estable "usuaria_NNN" según su orden en el YAML;
     * esa clave es la base de la idempotencia y de la semilla del azar.
     *
     * @param list<array{profesional: string, ciudadanos: list<array{escenario: string, cantidad: int, clave?: string, desde?: int}>}> $config Escenarios del YAML
     * @param array<string, User> $profesionales Usuarios por login
     * @param DemoContextoAditivo $ctx Contexto del mundo aditivo
     * @param array{municipio?: string, calles?: list<array{tipo_via: string, nombre_via: string, codigo_postal: string}>} $domicilios Municipio y calles del YAML
     */
    private function buildEscenarios(array $config, array $profesionales, DemoContextoAditivo $ctx, array $domicilios): void
    {
        $n = 0;

        foreach ($config as $entrada) {
            $responsable = $profesionales[$entrada['profesional']];

            foreach ($entrada['ciudadanos'] as $grupo) {
                $escenario = new (self::ESCENARIOS[$grupo['escenario']]);

                for ($i = 0; $i < $grupo['cantidad']; $i++) {
                    $n++;
                    $clave = isset($grupo['clave'])
                        ? sprintf('%s_%03d', $grupo['clave'], ($grupo['desde'] ?? 1) + $i)
                        : sprintf('usuaria_%03d', $n);
                    $ctx->sembrar($clave);

                    $ciudadana = $this->registrador->obtenerOCrear($clave, Ciudadano::class, fn () => $this->crearCiudadana($ctx, $domicilios));
                    if (! $ciudadana->trashed()) {
                        $escenario->construir($clave, $ciudadana, $responsable, $ctx);
                    }
                }

                $this->line("  {$grupo['cantidad']}x {$grupo['escenario']} → {$entrada['profesional']}");
            }
        }
    }

    /**
     * Crea una ciudadana ficticia: mujer, 18–75 años, con domicilio en una de las calles del YAML
     * del mundo (`domicilios`; antes, una constante de esta clase: tarea 4.8, CIAM-6).
     *
     * Los datos personales se cifran por el cast 'encrypted' del modelo. Sin marca
     * de VVG ni de colectivo protegido (decisión explícita de esta fase). Sin documento
     * de identidad: los mundos demo existentes no generan ninguno.
     *
     * @param DemoContextoAditivo $ctx Contexto del mundo aditivo (Faker sembrado)
     * @param array{municipio?: string, calles?: list<array{tipo_via: string, nombre_via: string, codigo_postal: string}>} $domicilios Municipio y calles del YAML
     */
    private function crearCiudadana(DemoContextoAditivo $ctx, array $domicilios): Ciudadano
    {
        $f = $ctx->faker;
        $municipio = (string) ($domicilios['municipio'] ?? '');
        /** @var array{tipo_via: string, nombre_via: string, codigo_postal: string} $calle */
        $calle = $f->randomElement($domicilios['calles'] ?? []);
        [$tipoVia, $nombreVia, $cp] = [$calle['tipo_via'], $calle['nombre_via'], $calle['codigo_postal']];
        $numero = (string) $f->numberBetween(1, 120);
        $piso = $f->numberBetween(1, 8).'º';
        $puerta = $f->randomElement(['A', 'B', 'C', 'D', 'Izda.', 'Dcha.']);
        $telefono = '6'.$f->numerify('########');

        $ciudadana = Ciudadano::withoutGlobalScopes()->create([
            'nombre' => $f->firstNameFemale(),
            'apellido1' => $f->lastName(),
            'apellido2' => $f->lastName(),
            'fecha_nacimiento' => Carbon::instance($f->dateTimeBetween('-75 years', '-18 years'))->toDateString(),
            // Catálogo de sexo: M = masculino, F = femenino, D = no especificado.
            'sexo' => 'F',
            'direccion_texto' => "{$tipoVia} {$nombreVia}, {$numero}, {$piso} {$puerta}, {$cp} {$municipio}",
            // Como si la escribiera un profesional: se geocodifica con el callejero, si lo hay
            'origen_direccion' => OrigenDireccion::Profesional,
            'tipo_via' => $tipoVia,
            'nombre_via' => $nombreVia,
            'tipo_numeracion' => 'numero',
            'numero' => $numero,
            'piso' => $piso,
            'puerta' => $puerta,
            'codigo_postal' => $cp,
            'municipio' => $municipio,
            'telefono' => $telefono,
            'telefono_hash' => hash('sha256', $telefono),
            'nivel_identificacion' => 'identificado',
            'activo' => true,
            'es_vvg' => false,
            'es_psh' => false,
            'colectivo_extra_protegido' => false,
        ]);
        CentroPorDomicilio::asignar($ciudadana);

        return $ciudadana;
    }

    /**
     * Centro donde se atiende a las ciudadanas: el del primer profesional del mundo.
     *
     * @param array<string, mixed> $worldConfig Configuración del mundo
     * @param array<string, array<string, Model>> $refs Referencias resueltas
     */
    private function centroPrincipal(array $worldConfig, array $refs): Centro
    {
        /** @var Centro */
        return $refs['centros'][$worldConfig['profesionales'][0]['centro']];
    }

    /**
     * UO del centro referenciado.
     *
     * @param Centro $centro Centro referenciado
     *
     * @throws RuntimeException Si el centro no tiene UO
     */
    private function uoDeCentro(Centro $centro): UnidadOrganizativa
    {
        return UnidadOrganizativa::find($centro->unidad_organizativa_id)
            ?? throw new RuntimeException("El centro '{$centro->nombre}' no tiene Unidad Organizativa.");
    }

    /**
     * Ids de Profesional de una lista de logins.
     *
     * @param list<string> $logins Logins del YAML
     * @param array<string, User> $profesionales Usuarios por login
     *
     * @return list<int>
     */
    private function idsProfesional(array $logins, array $profesionales): array
    {
        return collect($logins)
            ->map(fn (string $login) => $profesionales[$login]->profesional_id ?? null)
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Emite un mensaje de progreso si hay callable de output configurado.
     *
     * @param string $message Mensaje
     */
    private function line(string $message): void
    {
        if ($this->output !== null) {
            ($this->output)($message);
        }
    }
}
