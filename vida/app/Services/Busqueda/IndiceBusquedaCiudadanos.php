<?php

namespace App\Services\Busqueda;

use App\Models\Ciudadano;
use App\Support\Busqueda\NormalizadorBusqueda;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Índice de búsqueda ciego de las personas (B15 de los bloqueantes de la 1.0).
 *
 * Por cada palabra normalizada del nombre y los apellidos guarda la huella HMAC-SHA256 de la
 * palabra completa y de sus prefijos de 3 o más letras, y la huella de la fecha de nacimiento.
 * La clave es propia (`VIDA_INDICE_BUSQUEDA_CLAVE`), distinta de la de cifrado. La huella no
 * lleva el campo: quien busca no dice si escribe nombre o apellido (el campo va en su columna).
 *
 * Qué revela: que dos personas comparten una palabra o un prefijo (misma huella), nunca el texto.
 * Rotar la clave: cambiar la variable y lanzar `busqueda:reindexar`.
 */
class IndiceBusquedaCiudadanos
{
    public const TABLA = 'ciudadano_tokens_busqueda';

    public const CAMPO_FECHA = 'fecha_nacimiento';

    /** @var list<string> */
    public const CAMPOS_NOMBRE = ['nombre', 'apellido1', 'apellido2'];

    private ?string $clave = null;

    /** Huella de una palabra ya normalizada. */
    public function huella(string $palabra): string
    {
        return hash_hmac('sha256', 'p:'.$palabra, $this->clave());
    }

    /** Huella de una fecha de nacimiento (Y-m-d), o null si no es una fecha. */
    public function huellaFecha(?string $fecha): ?string
    {
        $normalizada = $this->fechaNormalizada($fecha);

        return $normalizada === null ? null : hash_hmac('sha256', 'f:'.$normalizada, $this->clave());
    }

    /**
     * Huellas de un texto (palabras completas y prefijos), ordenadas: base de la comparación.
     *
     * @return list<string>
     */
    public function huellasDeTexto(string $texto): array
    {
        $huellas = [];
        foreach (NormalizadorBusqueda::palabras($texto) as $palabra) {
            foreach ([...NormalizadorBusqueda::prefijos($palabra), $palabra] as $parte) {
                if (strlen($parte) >= NormalizadorBusqueda::MINIMO) {
                    $huellas[] = $this->huella($parte);
                }
            }
        }
        sort($huellas);

        return array_values(array_unique($huellas));
    }

    /** Rehace las filas de la persona en una transacción; sin filas si está dada de baja. */
    public function indexar(Ciudadano $ciudadano): void
    {
        $filas = $ciudadano->trashed() ? [] : $this->filasDe($ciudadano);

        DB::transaction(function () use ($ciudadano, $filas): void {
            DB::table(self::TABLA)->where('ciudadano_id', $ciudadano->id)->delete();
            foreach (array_chunk($filas, 500) as $lote) {
                DB::table(self::TABLA)->insert($lote);
            }
        });
    }

    public function quitar(int $ciudadanoId): void
    {
        DB::table(self::TABLA)->where('ciudadano_id', $ciudadanoId)->delete();
    }

    /**
     * Si el texto tiene algo que buscar: una palabra de 3 letras o más, o una fecha.
     */
    public function buscable(string $texto, ?string $fecha = null): bool
    {
        return NormalizadorBusqueda::buscables($texto) !== [] || $this->huellaFecha($fecha) !== null;
    }

    /**
     * Personas de la consulta base que tienen todas las palabras buscadas (AND, cada una como
     * palabra o prefijo en cualquier campo) y, si se da, la fecha de nacimiento. Orden: más
     * palabras completas primero; después, por apellidos y nombre descifrados, solo sobre las
     * personas devueltas.
     *
     * @param Builder<Ciudadano> $base Consulta de partida (scopes, activas, excluidos…).
     *
     * @return Collection<int, Ciudadano>
     */
    public function buscar(Builder $base, string $texto, ?string $fecha = null, int $limite = 50): Collection
    {
        $ranking = $this->ranking($texto, $fecha);
        if ($ranking === null) {
            return new Collection;
        }

        $tabla = $base->getModel()->getTable();

        return $base
            ->joinSub($ranking, 'indice', 'indice.ciudadano_id', '=', $tabla.'.id')
            ->select($tabla.'.*', 'indice.completas')
            ->orderByDesc('indice.completas')
            ->orderBy($tabla.'.id')
            ->limit($limite)
            ->get()
            ->sortBy([
                fn (Ciudadano $a, Ciudadano $b) => (int) $b->getAttribute('completas') <=> (int) $a->getAttribute('completas'),
                fn (Ciudadano $a, Ciudadano $b) => $this->claveOrden($a) <=> $this->claveOrden($b),
            ])
            ->values();
    }

    /**
     * Ids de las personas activas que coinciden, en el orden de `buscar()`.
     *
     * @return list<int>
     */
    public function buscarIds(string $texto, ?string $fecha = null, int $limite = 50): array
    {
        $base = Ciudadano::withoutGlobalScopes()->whereNull('deleted_at')->where('activo', true);

        return $this->buscar($base, $texto, $fecha, $limite)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Subconsulta (ciudadano_id, completas) de las personas que coinciden, sin límite: para
     * filtrar otras consultas (auditoría, casos). Null si no hay nada que buscar.
     */
    public function ranking(string $texto, ?string $fecha = null): ?\Illuminate\Database\Query\Builder
    {
        $palabras = NormalizadorBusqueda::buscables($texto);
        $huellaFecha = $this->huellaFecha($fecha);

        if ($palabras === [] && $huellaFecha === null) {
            return null;
        }

        if ($palabras === []) {
            return DB::table(self::TABLA)
                ->where('campo', self::CAMPO_FECHA)
                ->where('token', $huellaFecha)
                ->select('ciudadano_id', DB::raw('0 as completas'));
        }

        $huellas = array_map(fn (string $p) => $this->huella($p), $palabras);

        return DB::table(self::TABLA)
            ->whereIn('campo', self::CAMPOS_NOMBRE)
            ->whereIn('token', $huellas)
            ->when($huellaFecha !== null, fn ($q) => $q->whereIn('ciudadano_id', DB::table(self::TABLA)
                ->select('ciudadano_id')
                ->where('campo', self::CAMPO_FECHA)
                ->where('token', $huellaFecha)))
            ->groupBy('ciudadano_id')
            ->havingRaw('COUNT(DISTINCT token) = ?', [count($huellas)])
            ->select('ciudadano_id', DB::raw('COUNT(DISTINCT CASE WHEN completa THEN token END) as completas'));
    }

    /**
     * Ids de las personas con esa fecha de nacimiento (MotorMatching).
     *
     * @return list<int>
     */
    public function idsConFecha(?string $fecha): array
    {
        $huella = $this->huellaFecha($fecha);
        if ($huella === null) {
            return [];
        }

        return DB::table(self::TABLA)
            ->where('campo', self::CAMPO_FECHA)
            ->where('token', $huella)
            ->pluck('ciudadano_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Filas del índice de una persona.
     *
     * @return list<array{ciudadano_id: int, campo: string, token: string, completa: bool}>
     */
    private function filasDe(Ciudadano $ciudadano): array
    {
        /** @var array<string, array{ciudadano_id: int, campo: string, token: string, completa: bool}> $filas */
        $filas = [];
        foreach (self::CAMPOS_NOMBRE as $campo) {
            foreach (NormalizadorBusqueda::palabras($ciudadano->{$campo}) as $palabra) {
                if (strlen($palabra) < NormalizadorBusqueda::MINIMO) {
                    continue;
                }
                foreach (NormalizadorBusqueda::prefijos($palabra) as $prefijo) {
                    $token = $this->huella($prefijo);
                    $filas[$campo.$token] ??= ['ciudadano_id' => $ciudadano->id, 'campo' => $campo, 'token' => $token, 'completa' => false];
                }
                $token = $this->huella($palabra);
                $filas[$campo.$token] = ['ciudadano_id' => $ciudadano->id, 'campo' => $campo, 'token' => $token, 'completa' => true];
            }
        }

        $huellaFecha = $this->huellaFecha($ciudadano->fecha_nacimiento);
        if ($huellaFecha !== null) {
            $filas[self::CAMPO_FECHA] = ['ciudadano_id' => $ciudadano->id, 'campo' => self::CAMPO_FECHA, 'token' => $huellaFecha, 'completa' => true];
        }

        return array_values($filas);
    }

    private function claveOrden(Ciudadano $ciudadano): string
    {
        return implode(' ', NormalizadorBusqueda::palabras(($ciudadano->apellido1 ?? '').' '.($ciudadano->apellido2 ?? '').' '.($ciudadano->nombre ?? '')));
    }

    private function fechaNormalizada(?string $fecha): ?string
    {
        if ($fecha === null || trim($fecha) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($fecha)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function clave(): string
    {
        if ($this->clave !== null) {
            return $this->clave;
        }

        $configurada = (string) config('busqueda.clave');
        if ($configurada === '') {
            throw new RuntimeException('Falta VIDA_INDICE_BUSQUEDA_CLAVE: la búsqueda de personas no funciona sin la clave del índice.');
        }

        $bytes = str_starts_with($configurada, 'base64:') ? base64_decode(substr($configurada, 7), true) : false;
        if ($bytes === false || strlen($bytes) < 32) {
            throw new RuntimeException('VIDA_INDICE_BUSQUEDA_CLAVE debe ser «base64:» seguido de al menos 32 bytes en base64.');
        }

        if (in_array($configurada, [config('app.key'), config('documentos.clave_maestra')], true)) {
            throw new RuntimeException('VIDA_INDICE_BUSQUEDA_CLAVE no puede ser igual a APP_KEY ni a DOCUMENTOS_CLAVE_MAESTRA.');
        }

        return $this->clave = $bytes;
    }
}
