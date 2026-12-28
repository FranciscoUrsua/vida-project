<?php

namespace App\Services\Municipios\Carga\Modulos;

use App\Models\UnidadOrganizativa;
use App\Services\Municipios\Carga\CodigosPaquete;
use App\Services\Municipios\Carga\InformeCarga;
use App\Services\Municipios\PaqueteMunicipal;
use BackedEnum;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;

/**
 * Centros del paquete (D1). Un centro existente se reconoce por su código del paquete y luego por
 * su nombre (también dado de baja: no se vuelve a crear).
 *
 * Cada centro tiene su propia UO (RN-14, índice `centros_una_por_uo`) y el paquete agrupa muchos
 * centros bajo una misma UO: se crea la UO instrumental del centro, de tipo `centro`, como hija de
 * la UO del paquete (DS-2026-12-14-14), salvo que ya exista una UO con su nombre y sin centro.
 *
 * Se crea sin eventos: el `DireccionObserver` geocodificaría la dirección y cambiaría los datos de
 * referencia (dirección, coordenadas, distrito y barrio) por los del geocodificador activo.
 */
class CargaCentros implements ModuloPaquete
{
    use ComparaConPaquete;

    public const MODULO = 'centros';

    public const ENTIDAD = 'centro';

    /** Claves del paquete que son columnas de `centros`; las demás son metadatos y no se escriben. */
    private const COLUMNAS = [
        'nombre', 'tipo_gestion', 'direccion_texto', 'tipo_via', 'nombre_via', 'tipo_numeracion', 'numero', 'escalera', 'piso',
        'puerta', 'codigo_postal', 'municipio', 'coordenadas_lat', 'coordenadas_lng', 'distrito_codigo', 'barrio_codigo',
        'telefono', 'email', 'web',
    ];

    /** @var array{longitudes: array<string, int>, escalas: array<string, int>}|null Longitud de las columnas de texto y decimales de las numéricas de `centros`. */
    private ?array $columnas = null;

    public function __construct(private readonly CodigosPaquete $codigos) {}

    public function cargar(PaqueteMunicipal $paquete, InformeCarga $informe): void
    {
        if (! $paquete->existe('centros/centros.yaml')) {
            return;
        }
        $tipos = TipoCentro::pluck('id', 'codigo');
        $sinGestion = 0;
        /** @var array<string, list<string>> $valoresFuera motivo => códigos de los centros cuyo valor no se carga */
        $valoresFuera = [];

        $contenido = $paquete->yaml('centros/centros.yaml');
        $tiposNumeracion = $contenido['tipos_numeracion'] ?? [];

        foreach ($contenido['centros'] ?? [] as $centro) {
            // Los códigos de la fuente municipal, según la equivalencia que declara el propio paquete
            if (isset($centro['tipo_numeracion'])) {
                $centro['tipo_numeracion'] = $tiposNumeracion[$centro['tipo_numeracion']] ?? $centro['tipo_numeracion'];
            }
            $codigo = (string) $centro['codigo'];
            $nombre = "centro {$codigo} «{$centro['nombre']}»";
            if (! empty($centro['pendiente_verificar'])) {
                $informe->pendienteVerificar($nombre);
            }
            [$datos, $motivos] = $this->datos($centro);
            foreach ($motivos as $motivo) {
                $valoresFuera[$motivo][] = $codigo;
            }

            $existente = $this->existente($paquete->slug, $codigo, $centro['nombre']);
            if ($existente !== null) {
                $this->codigos->registrar($paquete->slug, self::ENTIDAD, $codigo, $existente->id);
                $informe->existente(self::MODULO);
                $esperado = [...$datos, 'tipo_centro_id' => $tipos[$centro['tipo_centro']] ?? null];
                $diferencias = $this->diferencias($esperado, $existente->only(array_keys($esperado)));
                if ($diferencias !== []) {
                    $informe->distinto(self::MODULO, $nombre, $diferencias);
                }

                continue;
            }

            $tipoId = $tipos[$centro['tipo_centro']] ?? null;
            if ($tipoId === null) {
                $informe->omitido(self::MODULO, $nombre, "no existe el tipo de centro {$centro['tipo_centro']}");

                continue;
            }
            if (! array_key_exists('tipo_gestion', $datos)) {
                $sinGestion++;
            }

            $uoPadre = isset($centro['uo']) ? $this->codigos->id($paquete->slug, CargaOrganizacion::ENTIDAD, (string) $centro['uo']) : null;
            if (isset($centro['uo']) && $uoPadre === null) {
                $informe->aviso(self::MODULO, "{$nombre}: su UO {$centro['uo']} no está cargada; el centro queda sin UO");
            }
            $uo = $this->uoDelCentro($centro['nombre'], $uoPadre, $nombre, $informe);

            $alta = Carbon::today()->toDateString();
            $nuevo = Centro::withoutEvents(fn () => Centro::create([
                ...$datos,
                'tipo_centro_id' => $tipoId,
                'unidad_organizativa_id' => $uo?->id,
                'origen_direccion' => null,
                'activo' => true,
                'fecha_alta' => $alta,
            ]));
            $nuevo->denominaciones()->create([
                'nombre' => $nuevo->nombre,
                'nombre_corto' => mb_substr($nuevo->nombre_corto ?? $nuevo->nombre, 0, 50),
                'vigente_desde' => $alta,
            ]);
            $this->codigos->registrar($paquete->slug, self::ENTIDAD, $codigo, $nuevo->id);
            $informe->creado(self::MODULO, $nombre);
        }

        foreach ($valoresFuera as $motivo => $centros) {
            $informe->omitido(self::MODULO, 'valor de '.count($centros).' centros', $motivo.' (no se carga): '.implode(', ', $centros));
        }
        if ($sinGestion > 0) {
            $informe->aviso(self::MODULO, "{$sinGestion} centros sin tipo_gestion en el paquete: llevan el valor por defecto de la columna (municipal_directo)");
        }
    }

    /**
     * Columnas del centro con valor. Un valor que no cabe en su columna (longitud o enum) no se
     * recorta ni se traduce: se deja fuera y se lista.
     *
     * @param array<string, mixed> $centro
     *
     * @return array{0: array<model-property<Centro>, mixed>, 1: list<string>} columnas con valor y motivos de los valores que se dejan fuera
     */
    private function datos(array $centro): array
    {
        $casts = (new Centro)->getCasts();
        $datos = [];
        $fuera = [];
        foreach (self::COLUMNAS as $columna) {
            $valor = $centro[$columna] ?? null;
            if ($valor === null || $valor === '') {
                continue;
            }
            // Las coordenadas, con los decimales de la columna (numeric(10,7), un centímetro): así se guardan y así se comparan
            $escala = $this->columnas()['escalas'][$columna] ?? null;
            $valor = $escala !== null ? round((float) $valor, $escala) : (string) $valor;
            $maximo = $this->columnas()['longitudes'][$columna] ?? null;
            $enum = $casts[$columna] ?? null;
            $motivo = match (true) {
                is_string($valor) && $maximo !== null && mb_strlen($valor) > $maximo => "{$columna}: más de {$maximo} caracteres",
                is_string($enum) && is_subclass_of($enum, BackedEnum::class) && $enum::tryFrom($valor) === null => "{$columna}: «{$valor}» no es un valor de ".class_basename($enum),
                default => null,
            };
            if ($motivo !== null) {
                $fuera[] = $motivo;

                continue;
            }
            $datos[$columna] = $valor;
        }

        return [$datos, $fuera];
    }

    /**
     * La UO del centro: la que ya exista con su nombre y sin centro (staging la tiene, D1: no se
     * duplica, y no se modifica aunque cuelgue de otra UO), o una instrumental nueva.
     */
    private function uoDelCentro(string $nombreCentro, ?int $uoPadre, string $nombre, InformeCarga $informe): ?UnidadOrganizativa
    {
        $existente = UnidadOrganizativa::where('nombre', $nombreCentro)
            ->whereNotIn('id', Centro::withTrashed()->whereNotNull('unidad_organizativa_id')->select('unidad_organizativa_id'))
            ->orderBy('id')
            ->first();
        if ($existente !== null) {
            if ($uoPadre !== null && $existente->parent_id !== $uoPadre) {
                $informe->aviso(self::MODULO, "{$nombre}: usa la UO «{$existente->nombre}» que ya existía, que cuelga de otra UO que la del paquete");
            }

            return $existente;
        }

        return $uoPadre === null ? null : UnidadOrganizativa::create([
            'nombre' => $nombreCentro,
            'tipo' => 'centro',
            'parent_id' => $uoPadre,
            'activa' => true,
        ]);
    }

    private function existente(string $slug, string $codigo, string $nombre): ?Centro
    {
        $id = $this->codigos->id($slug, self::ENTIDAD, $codigo);

        return ($id === null ? null : Centro::withTrashed()->find($id))
            ?? Centro::withTrashed()->where('nombre', $nombre)->orderBy('id')->first();
    }

    /** @return array{longitudes: array<string, int>, escalas: array<string, int>} */
    private function columnas(): array
    {
        if ($this->columnas === null) {
            $this->columnas = ['longitudes' => [], 'escalas' => []];
            foreach (Schema::getColumns('centros') as $columna) {
                if (preg_match('/^character varying\((\d+)\)$/', $columna['type'], $m) === 1) {
                    $this->columnas['longitudes'][$columna['name']] = (int) $m[1];
                } elseif (preg_match('/^numeric\(\d+,(\d+)\)$/', $columna['type'], $m) === 1) {
                    $this->columnas['escalas'][$columna['name']] = (int) $m[1];
                }
            }
        }

        return $this->columnas;
    }
}
