<?php

namespace Modules\Comunitaria\Services;

use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;

/**
 * Directorio comunitario común (paso 4.1): altas con primer contacto (RN-04), aviso de posibles
 * duplicados (RN-02), edición, bajas y personas de contacto con una sola referencia activa. Es
 * el único camino que escribe en espacios, entidades y contactos; cada método autoriza al actor.
 */
class DirectorioService
{
    /** Campos editables de un espacio. */
    private const CAMPOS_ESPACIO = ['nombre', 'tipo_espacio', 'ambito_tipo', 'ambito_id', 'convoca_texto', 'convoca_entidad_id', 'periodicidad_texto', 'direccion', 'descripcion'];

    /** Campos editables de una entidad. */
    private const CAMPOS_ENTIDAD = ['nombre', 'tipo_entidad', 'sector', 'nif', 'direccion', 'telefono', 'email', 'web', 'ambito_tipo', 'ambito_id', 'descripcion'];

    /** Campos editables de un contacto. */
    private const CAMPOS_CONTACTO = ['nombre', 'apellidos', 'cargo', 'telefono', 'email', 'observaciones'];

    /**
     * Posibles duplicados de un alta: por nombre parecido (sin tildes ni mayúsculas), por NIF
     * normalizado (entidades) y por dirección. Solo informa: no impide guardar (RN-02).
     *
     * @param string $tipo `espacio` o `entidad`.
     * @param array<string, mixed> $datos
     *
     * @return list<EspacioComunitario|EntidadComunitaria>
     */
    public function posiblesDuplicados(string $tipo, array $datos): array
    {
        $modelo = $tipo === 'entidad' ? EntidadComunitaria::class : EspacioComunitario::class;
        $nombre = $this->normalizar((string) ($datos['nombre'] ?? ''));
        $direccion = $this->normalizar((string) ($datos['direccion'] ?? ''));
        $nif = $tipo === 'entidad' ? EntidadComunitaria::normalizarNif($datos['nif'] ?? null) : null;

        return array_values(array_filter($modelo::query()->get()->all(), function (Model $candidato) use ($nombre, $direccion, $nif): bool {
            $suNombre = $this->normalizar((string) $candidato->getAttribute('nombre'));

            return ($nif !== null && $candidato->getAttribute('nif') === $nif)
                || ($nombre !== '' && ($suNombre === $nombre || str_contains($suNombre, $nombre) || str_contains($nombre, $suNombre) || similar_text($suNombre, $nombre) / max(strlen($suNombre), strlen($nombre), 1) >= 0.85))
                || ($direccion !== '' && $this->normalizar((string) $candidato->getAttribute('direccion')) === $direccion);
        }));
    }

    /**
     * Da de alta un espacio con su primer contacto, que pasa a ser la referencia (RN-04).
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $primerContacto
     * @param User $actor
     * @param list<string> $tematicas
     *
     * @return EspacioComunitario
     *
     * @throws DomainException
     */
    public function crearEspacio(array $datos, array $primerContacto, User $actor, array $tematicas = []): EspacioComunitario
    {
        Gate::forUser($actor)->authorize('create', EspacioComunitario::class);
        $this->exigir($datos, ['nombre', 'tipo_espacio']);

        return DB::transaction(function () use ($datos, $primerContacto, $actor, $tematicas): EspacioComunitario {
            $espacio = new EspacioComunitario;
            $espacio->fill($this->solo($datos, self::CAMPOS_ESPACIO))->fill(['activo' => true, 'creado_por_id' => $actor->id])->save();
            $espacio->sincronizarTematicas($tematicas);
            $this->guardarPrimerContacto($espacio, $primerContacto);

            return $espacio;
        });
    }

    /**
     * Da de alta una entidad con su primer contacto, que pasa a ser la referencia (RN-04).
     *
     * @param array<string, mixed> $datos
     * @param array<string, mixed> $primerContacto
     * @param User $actor
     *
     * @return EntidadComunitaria
     *
     * @throws DomainException
     */
    public function crearEntidad(array $datos, array $primerContacto, User $actor): EntidadComunitaria
    {
        Gate::forUser($actor)->authorize('create', EntidadComunitaria::class);
        $this->exigir($datos, ['nombre', 'tipo_entidad', 'sector']);

        return DB::transaction(function () use ($datos, $primerContacto, $actor): EntidadComunitaria {
            $entidad = new EntidadComunitaria;
            $entidad->fill($this->solo($datos, self::CAMPOS_ENTIDAD))->fill(['activo' => true, 'creado_por_id' => $actor->id])->save();
            $this->guardarPrimerContacto($entidad, $primerContacto);

            return $entidad;
        });
    }

    /**
     * Edita los datos de un espacio o una entidad activos.
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     * @param array<string, mixed> $datos
     * @param User $actor
     *
     * @return EspacioComunitario|EntidadComunitaria
     */
    public function actualizar(EspacioComunitario|EntidadComunitaria $elemento, array $datos, User $actor): EspacioComunitario|EntidadComunitaria
    {
        Gate::forUser($actor)->authorize('update', $elemento);

        $campos = $elemento instanceof EntidadComunitaria ? self::CAMPOS_ENTIDAD : self::CAMPOS_ESPACIO;
        $elemento->update($this->solo($datos, $campos));

        return $elemento;
    }

    /**
     * Da de baja un espacio o una entidad del directorio (solo `comunitaria.directorio_baja`).
     * Los vínculos existentes no se tocan; no admite vínculos nuevos.
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     * @param string $motivo
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException Si falta el motivo.
     */
    public function darDeBaja(EspacioComunitario|EntidadComunitaria $elemento, string $motivo, User $actor): void
    {
        Gate::forUser($actor)->authorize('darDeBaja', $elemento);
        $this->exigirMotivo($motivo);

        $elemento->update(['activo' => false, 'fecha_baja' => today()->toDateString(), 'motivo_baja' => trim($motivo)]);
    }

    /**
     * Añade un contacto a un espacio o una entidad activos.
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     * @param array<string, mixed> $datos
     * @param User $actor
     *
     * @return ContactoComunitario
     */
    public function anadirContacto(EspacioComunitario|EntidadComunitaria $elemento, array $datos, User $actor): ContactoComunitario
    {
        Gate::forUser($actor)->authorize('create', ContactoComunitario::class);
        $this->exigirActivo($elemento);
        $this->exigir($datos, ['nombre']);

        return $this->guardarContacto($elemento, $datos, false);
    }

    /**
     * Edita un contacto activo.
     *
     * @param ContactoComunitario $contacto
     * @param array<string, mixed> $datos
     * @param User $actor
     *
     * @return ContactoComunitario
     */
    public function actualizarContacto(ContactoComunitario $contacto, array $datos, User $actor): ContactoComunitario
    {
        Gate::forUser($actor)->authorize('update', $contacto);
        $contacto->update($this->solo($datos, self::CAMPOS_CONTACTO));

        return $contacto;
    }

    /**
     * Marca un contacto como la referencia y desmarca la anterior, en la misma transacción.
     *
     * @param ContactoComunitario $contacto
     * @param User $actor
     *
     * @return void
     */
    public function marcarReferencia(ContactoComunitario $contacto, User $actor): void
    {
        Gate::forUser($actor)->authorize('update', $contacto);

        DB::transaction(function () use ($contacto): void {
            ContactoComunitario::where('contactable_type', $contacto->contactable_type)
                ->where('contactable_id', $contacto->contactable_id)
                ->where('es_referencia', true)
                ->whereKeyNot($contacto->id)
                ->get()
                ->each(fn (ContactoComunitario $c) => $c->update(['es_referencia' => false]));
            $contacto->update(['es_referencia' => true]);
        });
    }

    /**
     * Da de baja un contacto con motivo. No el último activo; si es la referencia, exige la nueva
     * referencia en el mismo paso (RN-04). No se borra.
     *
     * @param ContactoComunitario $contacto
     * @param string $motivo
     * @param ContactoComunitario|null $nuevaReferencia
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function darDeBajaContacto(ContactoComunitario $contacto, string $motivo, ?ContactoComunitario $nuevaReferencia, User $actor): void
    {
        Gate::forUser($actor)->authorize('darDeBaja', $contacto);
        $this->exigirMotivo($motivo);

        $otrosActivos = ContactoComunitario::where('contactable_type', $contacto->contactable_type)
            ->where('contactable_id', $contacto->contactable_id)
            ->where('activo', true)
            ->whereKeyNot($contacto->id);

        if (! $otrosActivos->exists()) {
            throw new DomainException('No se puede dar de baja el último contacto activo: añade otro antes.');
        }

        if ($contacto->es_referencia) {
            if ($nuevaReferencia === null) {
                throw new DomainException('Es la persona de referencia: elige quién pasa a serlo.');
            }
            if (! (clone $otrosActivos)->whereKey($nuevaReferencia->id)->exists()) {
                throw new DomainException('La nueva referencia tiene que ser otro contacto activo del mismo espacio o entidad.');
            }
        }

        DB::transaction(function () use ($contacto, $motivo, $nuevaReferencia): void {
            $eraReferencia = $contacto->es_referencia;
            $contacto->update(['activo' => false, 'es_referencia' => false, 'fecha_baja' => today()->toDateString(), 'motivo_baja' => trim($motivo)]);

            if ($eraReferencia && $nuevaReferencia !== null) {
                $nuevaReferencia->update(['es_referencia' => true]);
            }
        });
    }

    /**
     * Guarda el primer contacto como referencia.
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     * @param array<string, mixed> $datos
     *
     * @return void
     *
     * @throws DomainException Si falta el contacto (RN-04).
     */
    private function guardarPrimerContacto(EspacioComunitario|EntidadComunitaria $elemento, array $datos): void
    {
        if (blank($datos['nombre'] ?? null)) {
            throw new DomainException('El alta necesita una persona de contacto, que será la referencia.');
        }

        $this->guardarContacto($elemento, $datos, true);
    }

    /**
     * Crea un contacto activo del espacio o la entidad.
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     * @param array<string, mixed> $datos
     * @param bool $referencia
     *
     * @return ContactoComunitario
     */
    private function guardarContacto(EspacioComunitario|EntidadComunitaria $elemento, array $datos, bool $referencia): ContactoComunitario
    {
        $contacto = new ContactoComunitario;
        $contacto->fill($this->solo($datos, self::CAMPOS_CONTACTO))->fill(['es_referencia' => $referencia, 'activo' => true]);
        $contacto->contactable()->associate($elemento);
        $contacto->save();

        return $contacto;
    }

    /**
     * Rechaza operar sobre un elemento de baja.
     *
     * @param EspacioComunitario|EntidadComunitaria $elemento
     *
     * @return void
     *
     * @throws DomainException
     */
    private function exigirActivo(EspacioComunitario|EntidadComunitaria $elemento): void
    {
        if (! $elemento->activo) {
            throw new DomainException('Está dado de baja en el directorio.');
        }
    }

    /**
     * Exige datos obligatorios.
     *
     * @param array<string, mixed> $datos
     * @param list<string> $campos
     *
     * @return void
     *
     * @throws DomainException
     */
    private function exigir(array $datos, array $campos): void
    {
        foreach ($campos as $campo) {
            if (blank($datos[$campo] ?? null)) {
                throw new DomainException("Falta el dato obligatorio «{$campo}».");
            }
        }
    }

    /**
     * Exige un motivo no vacío.
     *
     * @param string $motivo
     *
     * @return void
     *
     * @throws DomainException
     */
    private function exigirMotivo(string $motivo): void
    {
        if (trim($motivo) === '') {
            throw new DomainException('El motivo es obligatorio.');
        }
    }

    /**
     * Los campos permitidos de un array.
     *
     * @param array<string, mixed> $datos
     * @param list<string> $campos
     *
     * @return array<string, mixed>
     */
    private function solo(array $datos, array $campos): array
    {
        return array_intersect_key($datos, array_flip($campos));
    }

    /**
     * Texto en minúsculas, sin tildes y con un solo espacio.
     *
     * @param string $texto
     *
     * @return string
     */
    private function normalizar(string $texto): string
    {
        return trim((string) preg_replace('/\s+/', ' ', Str::lower(Str::ascii($texto))));
    }
}
