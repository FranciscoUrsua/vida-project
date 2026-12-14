<?php

namespace Database\Seeders\Demo;

use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Modules\Centro\Models\AmbitoTerritorial;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Sala;
use Modules\Centro\Models\TipoCentro;
use Modules\Organizacion\Models\Distrito;
use Modules\Usuarios\Models\Cargo;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Models\TipoRelacionProfesional;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Constructor de infraestructura de mundo demo.
 *
 * A partir de la configuración validada por DemoWorldLoader,
 * crea (o actualiza) las Unidades Organizativas y los Usuarios
 * profesionales con sus roles y adscripciones de UO.
 *
 * No crea ciudadanos ni escenarios — esa responsabilidad es de DemoScenarioBuilder.
 *
 * @see DemoWorldLoader
 * @see DemoScenarioBuilder
 */
class DemoWorldBuilder
{
    /** @var callable|null Función para avisos no fatales */
    private mixed $output;

    private readonly CredencialesDemo $credenciales;

    /**
     * @param callable|null $output Callable para avisos no fatales
     * @param CredencialesDemo|null $credenciales Quien carga el mundo la pasa para guardar y mostrar las contraseñas nuevas
     */
    public function __construct(?callable $output = null, ?CredencialesDemo $credenciales = null)
    {
        $this->output = $output;
        $this->credenciales = $credenciales ?? app(CredencialesDemo::class);
    }

    /**
     * Construye la infraestructura del mundo: UOs, centros, salas y usuarios profesionales.
     *
     * @param array{
     *   meta: array{nombre: string, descripcion: string, reset_cada: string},
     *   municipio: string,
     *   requiere: list<string>,
     *   centros: list<array{id: string, nombre: string, tipo: string, tipo_centro: string, distrito: string, salas?: list<array{id: string, nombre: string, capacidad?: int, accesible?: bool}>}>,
     *   profesionales: list<array{login: string, nombre: string, rol: string, centro: string}>,
     *   escenarios: list<mixed>,
     *   actividades: list<mixed>
     * } $worldConfig Configuración validada del mundo
     *
     * @return array{
     *   unidades: array<string, UnidadOrganizativa>,
     *   centros: array<string, Centro>,
     *   salas: array<string, Sala>,
     *   profesionales: array<string, User>
     * } Índices por id YAML (centros, salas) o login (profesionales)
     */
    public function build(array $worldConfig): array
    {
        FueraDeProduccion::exigir(self::class);
        PaqueteDelMundo::exigir($worldConfig);

        $centroData = $this->buildCentros($worldConfig['centros']);
        $profesionales = $this->buildProfesionales($worldConfig['profesionales'], $centroData['unidades']);

        // Limpiar caché de Spatie para que el siguiente request relea roles desde BD
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return [
            'unidades' => $centroData['unidades'],
            'centros' => $centroData['centros'],
            'salas' => $centroData['salas'],
            'profesionales' => $profesionales,
        ];
    }

    /**
     * Crea las Unidades Organizativas, Centros y Salas definidos en el YAML.
     *
     * Cada entrada del YAML genera dos entidades principales:
     * - UnidadOrganizativa: ubica el centro en la jerarquía organizativa.
     * - Centro: representa la entidad operativa con sus atributos propios.
     *
     * Opcionalmente, si el centro define 'salas', se crean las Sala asociadas.
     *
     * El tipo de centro lo declara el mundo (`tipo_centro`) y viene del paquete del municipio;
     * `tipo` (asp o especializada) solo decide si el centro tiene el distrito como ámbito y qué
     * escenarios admite. La UO es de tipo `centro`, del catálogo `tipos_unidad_organizativa` (ORG-3).
     * Todos usan gestión 'municipal_directo' por defecto en entornos de demo.
     *
     * @param list<array{id: string, nombre: string, tipo: string, tipo_centro: string, distrito: string, salas?: list<array{id: string, nombre: string, capacidad?: int, accesible?: bool}>}> $centros
     *
     * @return array{unidades: array<string, UnidadOrganizativa>, centros: array<string, Centro>, salas: array<string, Sala>}
     */
    private function buildCentros(array $centros): array
    {
        $unidades = [];
        $centroModels = [];
        $salaModels = [];

        foreach ($centros as $centro) {
            $tipoUo = 'centro';
            $tipoCentro = TipoCentro::where('codigo', $centro['tipo_centro'])->first()
                ?? throw new RuntimeException("El centro «{$centro['nombre']}» del mundo es de tipo «{$centro['tipo_centro']}», que no existe: no está en el paquete del municipio.");

            // firstOrCreate garantiza IDs estables de UO entre resets del mismo mundo.
            $uo = UnidadOrganizativa::firstOrCreate(
                ['nombre' => $centro['nombre'], 'tipo' => $tipoUo],
                ['parent_id' => null, 'activa' => true]
            );

            // Crear la entidad Centro vinculada a la UO (la tabla se truncó al inicio del reset)
            $centroModel = Centro::create([
                'nombre' => $centro['nombre'],
                'tipo_gestion' => 'municipal_directo',
                'tipo_centro_id' => $tipoCentro->id,
                'unidad_organizativa_id' => $uo->id,
                'activo' => true,
                'fecha_alta' => today(),
            ]);

            // El distrito del mundo pasa a ser el ámbito del centro, para que la asignación por domicilio funcione en la demo
            $distrito = Distrito::where('codigo', $centro['distrito'])->first();
            if ($distrito !== null && $centro['tipo'] === 'asp') {
                AmbitoTerritorial::create([
                    'centro_id' => $centroModel->id,
                    'tipo' => 'demarcacion_oficial',
                    'descripcion' => 'Distrito de '.$distrito->nombre,
                    'referencia_id' => $distrito->id,
                ]);
            }

            $unidades[$centro['id']] = $uo;
            $centroModels[$centro['id']] = $centroModel;

            $this->warn("  UO + Centro: {$centro['nombre']} (uo_id={$uo->id}, tipo={$tipoUo})");

            // Crear las salas del centro (opcional)
            foreach ($centro['salas'] ?? [] as $salaConfig) {
                $sala = Sala::create([
                    'centro_id' => $centroModel->id,
                    'nombre' => $salaConfig['nombre'],
                    'capacidad' => $salaConfig['capacidad'] ?? null,
                    'accesible' => $salaConfig['accesible'] ?? false,
                    'activa' => true,
                ]);

                $salaModels[$salaConfig['id']] = $sala;
                $this->warn("    Sala: {$salaConfig['nombre']} (capacidad={$sala->capacidad})");
            }
        }

        return [
            'unidades' => $unidades,
            'centros' => $centroModels,
            'salas' => $salaModels,
        ];
    }

    /**
     * Crea o actualiza los usuarios y profesionales del mundo.
     *
     * Para cada entrada YAML genera o actualiza tres entidades:
     * - User: cuenta de acceso (email como clave, contraseña solo en creación)
     * - Profesional: perfil organizativo vinculado al User mediante profesional_id
     * - UsuarioUo: adscripción a la UO del centro asignado
     *
     * El cargo se infiere del rol YAML; sexo y tipo de relación usan valores
     * por defecto apropiados para entornos de demo.
     *
     * @param list<array{login: string, nombre: string, rol: string, centro: string}> $profesionalesConfig
     * @param array<string, UnidadOrganizativa> $unidades Indexado por id YAML
     *
     * @return array<string, User> Indexado por login
     */
    private function buildProfesionales(array $profesionalesConfig, array $unidades): array
    {
        $profesionales = [];

        // IDs de UO válidas en este mundo — se usan para limpiar adscripciones obsoletas
        $uoIdsValidos = array_map(fn ($uo) => $uo->id, $unidades);

        // Catálogos necesarios para el Profesional — resolvemos una sola vez
        $cargoTrabSocial = Cargo::where('nombre', 'like', '%Trabajador%')->first()?->id
            ?? Cargo::activos()->value('id');
        $cargoCoordinador = Cargo::where('nombre', 'like', '%Coordinador%')->first()?->id
            ?? $cargoTrabSocial;
        $cargoAuxiliar = Cargo::where('nombre', 'like', '%Auxiliar%Servicios%')->first()?->id
            ?? $cargoTrabSocial;
        $cargoPorRol = [
            'supervision' => $cargoCoordinador,
            'intervencion' => $cargoTrabSocial,
            'consulta_basica' => $cargoAuxiliar,
        ];
        $tipoRelacionId = TipoRelacionProfesional::where('nombre', 'like', '%Funcionario%')->first()?->id
            ?? TipoRelacionProfesional::activos()->value('id');

        foreach ($profesionalesConfig as $profConfig) {
            // La contraseña solo se pone al crear: a un usuario que ya existe no se le cambia, y
            // tampoco se re-hashea bcrypt en cada reset (~200 ms por usuario).
            $existente = User::where('email', $profConfig['login'])->first();

            if ($existente !== null) {
                $existente->update([
                    'name' => $profConfig['nombre'],
                    'email_verified_at' => now(),
                    'primer_acceso' => false,
                ]);
                $user = $existente;
            } else {
                $user = User::create([
                    'email' => $profConfig['login'],
                    'name' => $profConfig['nombre'],
                    'password' => $this->credenciales->para($profConfig['login']),
                    'email_verified_at' => now(),
                    'primer_acceso' => false,
                ]);
            }

            // Crear o actualizar el Profesional vinculado al User
            [$nombre, $apellido1, $apellido2] = $this->partirNombre($profConfig['nombre']);
            $cargoId = $cargoPorRol[$profConfig['rol']] ?? $cargoTrabSocial;

            $profesionalExistente = $user->profesional_id !== null
                ? Profesional::find($user->profesional_id)
                : null;

            if ($profesionalExistente !== null) {
                $profesionalExistente->update([
                    'nombre' => $nombre,
                    'apellido1' => $apellido1,
                    'apellido2' => $apellido2,
                    'cargo_id' => $cargoId,
                    'tipo_relacion_id' => $tipoRelacionId,
                    'activo' => true,
                ]);
            } else {
                $nuevoProfesional = Profesional::create([
                    'nombre' => $nombre,
                    'apellido1' => $apellido1,
                    'apellido2' => $apellido2,
                    'sexo' => 'D',
                    'cargo_id' => $cargoId,
                    'tipo_relacion_id' => $tipoRelacionId,
                    'fecha_inicio' => today(),
                    'activo' => true,
                ]);
                $user->update(['profesional_id' => $nuevoProfesional->id]);
            }

            // Garantizar que el rol existe antes de asignarlo
            Role::firstOrCreate(['name' => $profConfig['rol'], 'guard_name' => 'web']);

            // Establecer el conjunto de roles (syncRoles para no acumular)
            $user->syncRoles([$profConfig['rol']]);

            $uoId = $unidades[$profConfig['centro']]->id;

            // Eliminar adscripciones obsoletas a UOs que no pertenecen a este mundo
            UsuarioUo::where('usuario_id', $user->id)
                ->whereNotIn('unidad_organizativa_id', $uoIdsValidos)
                ->delete();

            UsuarioUo::updateOrCreate(
                [
                    'usuario_id' => $user->id,
                    'unidad_organizativa_id' => $uoId,
                ],
                [
                    'tipo_vinculo' => 'interno',
                    'fecha_inicio' => today(),
                ]
            );

            $profesionales[$profConfig['login']] = $user;

            $this->warn("  User + Profesional: {$profConfig['nombre']} ({$profConfig['login']}, rol={$profConfig['rol']})");
        }

        return $profesionales;
    }

    /**
     * Divide un nombre completo en nombre, primer apellido y segundo apellido.
     *
     * Ejemplos:
     *   "Ana López García"  → ['Ana', 'López', 'García']
     *   "Laura Supervisora" → ['Laura', 'Supervisora', null]
     *
     * @return array{string, string, string|null}
     */
    private function partirNombre(string $nombreCompleto): array
    {
        $partes = explode(' ', trim($nombreCompleto), 3);

        return [
            $partes[0],
            $partes[1] ?? '-',
            $partes[2] ?? null,
        ];
    }

    /**
     * Emite un aviso si hay callable de output configurado.
     *
     * @param string $message Mensaje del aviso
     */
    private function warn(string $message): void
    {
        if ($this->output !== null) {
            ($this->output)($message);
        }
    }
}
