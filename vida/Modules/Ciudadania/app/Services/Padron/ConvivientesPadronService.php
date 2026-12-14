<?php

namespace Modules\Ciudadania\Services\Padron;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\PresentacionPersona;
use Carbon\CarbonImmutable;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TipoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Services\MotorMatching;
use Modules\Ciudadania\Services\NormalizadorCiudadano;
use Modules\Ciudadania\Services\Padron\Datos\HabitantePadron;
use Modules\Ciudadania\Services\RelacionCiudadanoService;
use Modules\Ciudadania\Services\UnidadConvivenciaService;

/**
 * Convivientes que propone el Padrón: lo que se enseña y lo que se guarda al confirmar.
 *
 * PAD-5: los propuestos viajan cifrados entre peticiones (nunca en base de datos, sesión ni
 * log) y de los no marcados no queda nada. PAD-7: lo que entra lo hace con `fuente = padron`
 * y sin verificar; marcar la casilla es la declaración del ciudadano.
 */
class ConvivientesPadronService
{
    public const SIN_PARENTESCO = 'sin_parentesco';

    /**
     * Puntuación mínima del matching para tomar a un conviviente del Padrón sin documento por una
     * persona que ya está en VIDA (además del mismo nombre). Es el valor de siempre; si pasa a ser
     * `matching.umbral_bloqueo` o una clave propia de la configuración está pendiente
     * (DS-2026-12-14-08).
     */
    private const UMBRAL_CONVIVIENTE_PADRON = 0.85;

    /** Atributos del domicilio del titular que se copian al conviviente nuevo (TieneDireccion). */
    private const DOMICILIO = [
        'direccion_texto', 'direccion_normalizada', 'origen_direccion', 'tipo_via', 'nombre_via', 'tipo_numeracion',
        'numero', 'portal', 'escalera', 'piso', 'puerta', 'codigo_postal', 'municipio', 'coordenadas_lat',
        'coordenadas_lng', 'geocoder_proveedor', 'codigo_ndp', 'distrito_codigo', 'barrio_codigo', 'seccion_censal_codigo',
    ];

    /** @param list<HabitantePadron> $convivientes */
    public static function cifrar(array $convivientes): string
    {
        return Crypt::encryptString((string) json_encode(array_map(fn (HabitantePadron $h) => get_object_vars($h), $convivientes)));
    }

    /** @return list<HabitantePadron> */
    public static function descifrar(string $cifrado): array
    {
        if ($cifrado === '') {
            return [];
        }

        /** @var list<array<string, mixed>> $datos */
        $datos = json_decode(Crypt::decryptString($cifrado), true) ?: [];

        return array_map(fn (array $d) => new HabitantePadron(...$d), $datos);
    }

    /** Dar altas y gestionar la unidad de convivencia (paso 5.7): la regla `padron` de la policy y RN-15. */
    public function puedeGestionar(User $usuario, Ciudadano $titular): bool
    {
        return Gate::forUser($usuario)->allows('gestionarUnidadConvivencia', [$titular, 'padron'])
            && app(CentroDeUsuario::class)->puedeActuar($usuario);
    }

    /**
     * Filas de la lista. Los protegidos del Padrón y las personas de VIDA que el usuario no
     * puede ver no aparecen ni cuentan; el índice es la posición en la lista original.
     *
     * @param list<HabitantePadron> $convivientes
     *
     * @return list<array{indice: int, nombre: string, edad: ?int, documento: string, ciudadanoId: ?int, yaEnVida: bool, yaConviviente: bool}>
     */
    public function filas(User $usuario, Ciudadano $titular, array $convivientes): array
    {
        $miembros = $this->miembrosActivos($titular);
        $filas = [];

        foreach ($convivientes as $indice => $conviviente) {
            if ($conviviente->protegido) {
                continue;
            }
            $existente = $this->existente($conviviente);
            if ($existente !== null && ! PresentacionPersona::visible($existente, $usuario)) {
                continue;
            }

            $filas[] = [
                'indice' => $indice,
                'nombre' => trim("{$conviviente->nombre} {$conviviente->apellido1} {$conviviente->apellido2}"),
                'edad' => $conviviente->fechaNacimiento ? CarbonImmutable::parse($conviviente->fechaNacimiento)->age : null,
                'documento' => self::enmascarar($conviviente->valorDocumento),
                'ciudadanoId' => $existente?->id,
                'yaEnVida' => $existente !== null,
                'yaConviviente' => $existente !== null && in_array($existente->id, $miembros, true),
            ];
        }

        return $filas;
    }

    /**
     * Opciones de «¿Qué es para el titular?»: tipos activos y «Sin relación de parentesco» (PAD-6).
     *
     * @return array<string, string>
     */
    public static function opcionesRelacion(): array
    {
        return TipoRelacion::opcionesParaSelect() + [self::SIN_PARENTESCO => 'Sin relación de parentesco'];
    }

    /**
     * Guarda los marcados, en una transacción.
     *
     * Las filas se recalculan aquí: no se fía del navegador ni para saber quién ya está en VIDA.
     *
     * @param list<HabitantePadron> $convivientes
     * @param array<int, string> $marcadas Índice de la lista → tipo de relación o SIN_PARENTESCO.
     *
     * @return list<array{id: int, nombre: string}> Personas añadidas a la unidad de convivencia.
     *
     * @throws AuthorizationException Sin permiso o con un índice que no se puede mostrar.
     * @throws DomainException Con un tipo de relación que no está en las opciones.
     */
    public function confirmar(User $usuario, Ciudadano $titular, array $convivientes, array $marcadas): array
    {
        if (! $this->puedeGestionar($usuario, $titular)) {
            throw new AuthorizationException('No puedes añadir convivientes a esta persona.');
        }
        app(CentroDeUsuario::class)->exigirActuacion($usuario);

        $filas = collect($this->filas($usuario, $titular, $convivientes))->keyBy('indice');
        $opciones = self::opcionesRelacion();

        foreach ($marcadas as $indice => $relacion) {
            if (! $filas->has($indice)) {
                throw new AuthorizationException('Conviviente no disponible.');
            }
            if (! isset($opciones[$relacion])) {
                throw new DomainException('Indica qué es cada persona marcada para el titular.');
            }
        }

        return DB::transaction(function () use ($usuario, $titular, $convivientes, $marcadas, $filas): array {
            $unidades = app(UnidadConvivenciaService::class);
            $vigente = $titular->unidadesConvivenciaActivas()->first();
            $uc = $vigente instanceof UnidadConvivencia ? $vigente : $unidades->crear($titular);
            $anadidas = [];

            foreach ($marcadas as $indice => $relacion) {
                $fila = $filas->get($indice);
                if ($fila['yaConviviente']) {
                    continue;
                }

                $persona = $fila['ciudadanoId'] !== null
                    ? $fila['ciudadanoId']
                    : $this->altaMinima($convivientes[$indice], $titular)->id;

                $unidades->anadirMiembro($usuario, $uc, $persona, fuente: 'padron');
                if ($relacion !== self::SIN_PARENTESCO) {
                    $this->relacionar($usuario, $titular, $persona, $relacion);
                }
                $anadidas[] = ['id' => $persona, 'nombre' => $fila['nombre']];
            }

            return $anadidas;
        });
    }

    /** `****5544C`; «Sin documento» si no tiene. */
    public static function enmascarar(?string $documento): string
    {
        if ($documento === null || $documento === '') {
            return 'Sin documento';
        }

        return '****'.mb_substr($documento, -5);
    }

    /**
     * La persona de VIDA que es este conviviente: por documento o, sin él, por nombre,
     * apellidos y fecha de nacimiento con coincidencia alta. Se exige además el mismo nombre,
     * para no tomar a un hermano gemelo por el conviviente.
     */
    private function existente(HabitantePadron $conviviente): ?Ciudadano
    {
        if ($conviviente->valorDocumento !== null && $conviviente->valorDocumento !== '') {
            $id = CiudadanoIdentificador::where('valor_hash', CiudadanoIdentificador::hashDe($conviviente->valorDocumento))->value('ciudadano_id');

            return $id === null ? null : Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($id);
        }

        if ($conviviente->fechaNacimiento === null) {
            return null;
        }

        $datos = NormalizadorCiudadano::normalizar([
            'nombre' => $conviviente->nombre,
            'apellido1' => $conviviente->apellido1,
            'apellido2' => $conviviente->apellido2 ?? '',
            'fecha_nacimiento' => $conviviente->fechaNacimiento,
        ]);
        $nombre = mb_strtolower((string) ($datos['nombre'] ?? ''));

        foreach (app(MotorMatching::class)->buscar($datos) as $resultado) {
            if ($resultado->score < self::UMBRAL_CONVIVIENTE_PADRON) {
                continue;
            }
            $candidato = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($resultado->ciudadanoId);
            if ($candidato !== null && mb_strtolower((string) $candidato->nombre) === $nombre) {
                return $candidato;
            }
        }

        return null;
    }

    /** Alta con los datos del Padrón y el domicilio del titular. */
    private function altaMinima(HabitantePadron $conviviente, Ciudadano $titular): Ciudadano
    {
        $tieneDocumento = $conviviente->valorDocumento !== null && $conviviente->valorDocumento !== '';

        $persona = Ciudadano::create([
            'nombre' => $conviviente->nombre,
            'apellido1' => $conviviente->apellido1,
            'apellido2' => $conviviente->apellido2,
            'fecha_nacimiento' => $conviviente->fechaNacimiento,
            'sexo' => $conviviente->sexo ?? 'D',
            // Con los valores ya descifrados: `getAttributes()` los daría cifrados y se cifrarían dos veces
            ...$titular->only(self::DOMICILIO),
            'nivel_identificacion' => NormalizadorCiudadano::nivelIdentificacion($conviviente->valorDocumento, $conviviente->nombre, $conviviente->fechaNacimiento),
            'activo' => true,
        ]);

        if ($tieneDocumento) {
            CiudadanoIdentificador::create([
                'ciudadano_id' => $persona->id,
                'tipo' => $conviviente->tipoDocumento ?? 'nif',
                'valor' => $conviviente->valorDocumento,
                'fecha_inicio' => today()->toDateString(),
                'verificado' => false,
                'fuente' => 'padron',
            ]);
        }

        return $persona;
    }

    /** Una relación vigente del mismo tipo no se duplica y no es error. */
    private function relacionar(User $usuario, Ciudadano $titular, int $persona, string $tipo): void
    {
        $existe = CiudadanoRelacion::where('ciudadano_id', $titular->id)
            ->where('ciudadano_relacionado_id', $persona)
            ->where('tipo_relacion', $tipo)
            ->whereNull('fecha_fin')
            ->exists();

        if (! $existe) {
            app(RelacionCiudadanoService::class)->crear($usuario, $titular, $persona, $tipo, today()->toDateString(), null);
        }
    }

    /** @return list<int> */
    private function miembrosActivos(Ciudadano $titular): array
    {
        $uc = $titular->unidadesConvivenciaActivas()->first();

        return $uc instanceof UnidadConvivencia ? $uc->miembrosActivos()->pluck('ciudadano_id')->map(fn ($id) => (int) $id)->all() : [];
    }
}
