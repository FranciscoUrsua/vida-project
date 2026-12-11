<?php

namespace Modules\Ciudadania\Services;

use App\Models\Ciudadano;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Ciudadania\Models\TutelaEntidadPublica;
use Modules\Documentos\Models\Documento;

/**
 * Alta y cierre de la tutela de una persona por una entidad pública (docs/modulo-consentimientos.md
 * §5). Quien llama ya ha autorizado la operación sobre la persona (`CiudadanoPolicy::editarRelaciones`,
 * DS-2026-12-11-02).
 */
class TutelaEntidadPublicaService
{
    /**
     * @param int|null $documentoId Documento disponible vinculado a la persona.
     *
     * @throws DomainException Si falta el órgano, ya hay una vigente o el documento no es de la persona.
     */
    public function registrar(Ciudadano $persona, string $organo, Carbon $fechaInicio, ?int $documentoId, ?string $observaciones): TutelaEntidadPublica
    {
        $organo = trim($organo);
        if ($organo === '') {
            throw new DomainException('Indica el órgano que ejerce la tutela.');
        }

        if ($documentoId !== null && ! Documento::whereKey($documentoId)->disponibles()->vinculadosA($persona)->exists()) {
            throw new DomainException('El documento tiene que ser un documento de la persona.');
        }

        return DB::transaction(function () use ($persona, $organo, $fechaInicio, $documentoId, $observaciones): TutelaEntidadPublica {
            // El índice parcial lo garantiza; esto da el mensaje legible
            if (TutelaEntidadPublica::where('ciudadano_id', $persona->id)->whereNull('fecha_fin')->lockForUpdate()->exists()) {
                throw new DomainException('La persona ya tiene una tutela de entidad pública vigente.');
            }

            return TutelaEntidadPublica::create([
                'ciudadano_id' => $persona->id,
                'organo' => $organo,
                'fecha_inicio' => $fechaInicio->toDateString(),
                'documento_id' => $documentoId,
                'observaciones' => trim((string) $observaciones) ?: null,
            ]);
        });
    }

    /**
     * Cierra la tutela: deja de tener efecto desde la fecha de fin.
     *
     * @throws DomainException Si ya está cerrada o la fecha es anterior al inicio.
     */
    public function cerrar(TutelaEntidadPublica $tutela, Carbon $fechaFin): void
    {
        if ($tutela->fecha_fin !== null) {
            throw new DomainException('La tutela ya está cerrada.');
        }

        if ($fechaFin->lt($tutela->fecha_inicio)) {
            throw new DomainException('La fecha de fin no puede ser anterior a la de inicio.');
        }

        $tutela->update(['fecha_fin' => $fechaFin->toDateString()]);
    }
}
