<?php

namespace Modules\Consentimientos\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Servicio;
use Modules\Consentimientos\Enums\EstadoVersion;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Documentos\Enums\FamiliaDocumental;
use Modules\Documentos\Enums\OrigenEni;
use Modules\Documentos\Enums\PoliticaVersiones;
use Modules\Documentos\Models\TipoDocumental;

/**
 * Escrituras del catálogo de consentimientos (RN-01, RN-02): alta de un tipo con su tipo documental,
 * borradores de texto y publicación. Lo usa Filament (paso 4); los permisos los pone su policy.
 */
class CatalogoConsentimientosService
{
    /** Longitud máxima del código del tipo: cabe en el código de su tipo documental (100). */
    public const MAX_CODIGO = 60;

    /**
     * Crea el tipo y, en la misma transacción, su tipo documental de la custodia (familia «aportado
     * por el ciudadano», origen ciudadano, vinculable a la persona; DS-2026-12-11-02, decisión 1).
     *
     * @param array<model-property<TipoConsentimiento>, mixed> $datos Campos de TipoConsentimiento, sin propietario ni tipo documental.
     */
    public function crearTipo(Centro|Servicio $propietario, array $datos): TipoConsentimiento
    {
        $codigo = (string) ($datos['codigo'] ?? '');
        if (mb_strlen($codigo) > self::MAX_CODIGO) {
            throw new DomainException('El código tiene como máximo '.self::MAX_CODIGO.' caracteres.');
        }

        return DB::transaction(function () use ($propietario, $datos, $codigo): TipoConsentimiento {
            $prefijo = $propietario instanceof Centro ? 'centro' : 'servicio';

            $tipoDocumental = TipoDocumental::create([
                'codigo' => "consentimiento_{$prefijo}_{$propietario->id}_{$codigo}",
                'nombre' => mb_substr("Consentimiento: {$datos['nombre']} ({$propietario->nombre})", 0, 200),
                'familia' => FamiliaDocumental::AportadoCiudadano,
                'origen_eni' => OrigenEni::Ciudadano,
                'caduca' => false,
                'politica_versiones' => PoliticaVersiones::Conservar,
                'conservacion_anyos' => null,
                'requiere_firma' => false,
                'vinculables' => ['ciudadano'],
                'activo' => true,
            ]);

            return TipoConsentimiento::create([
                ...$datos,
                'propietario_type' => $propietario->getMorphClass(),
                'propietario_id' => $propietario->id,
                'tipo_documental_id' => $tipoDocumental->id,
            ]);
        });
    }

    /**
     * Borrador nuevo, en blanco o copia de otra versión del tipo (texto y apartados). Un tipo tiene a
     * lo sumo un borrador. Sin usuario, lo crea el sistema (los datos iniciales).
     */
    public function crearBorrador(TipoConsentimiento $tipo, ?User $usuario, ?VersionConsentimiento $origen = null, string $texto = ''): VersionConsentimiento
    {
        if ($origen !== null && $origen->tipo_consentimiento_id !== $tipo->id) {
            throw new DomainException('Solo se copia una versión del mismo tipo.');
        }

        return DB::transaction(function () use ($tipo, $usuario, $origen, $texto): VersionConsentimiento {
            TipoConsentimiento::whereKey($tipo->id)->lockForUpdate()->first();

            if ($tipo->versiones()->where('estado', EstadoVersion::Borrador->value)->exists()) {
                throw new DomainException('El tipo ya tiene un borrador: edítalo o bórralo.');
            }

            $borrador = $tipo->versiones()->create([
                'texto' => $origen !== null ? $origen->texto : $texto,
                'creada_por_id' => $usuario?->id,
            ]);

            foreach ($origen === null ? [] : $origen->apartados as $apartado) {
                $borrador->apartados()->create($apartado->only(['codigo', 'texto', 'orden']));
            }

            return $borrador;
        });
    }

    /**
     * Guarda el texto y los apartados de un borrador; los apartados se sustituyen enteros, en el
     * orden recibido.
     *
     * @param list<array{codigo: string, texto: string}> $apartados
     */
    public function guardarBorrador(VersionConsentimiento $version, string $texto, array $apartados): VersionConsentimiento
    {
        if (! $version->esBorrador()) {
            throw new DomainException('Solo se edita un borrador.');
        }
        $codigos = array_column($apartados, 'codigo');
        if (count($codigos) !== count(array_unique($codigos))) {
            throw new DomainException('Dos apartados no pueden tener el mismo código.');
        }

        return DB::transaction(function () use ($version, $texto, $apartados): VersionConsentimiento {
            $version->update(['texto' => $texto]);
            $version->apartados()->get()->each->delete();
            foreach ($apartados as $orden => $apartado) {
                $version->apartados()->create(['codigo' => $apartado['codigo'], 'texto' => $apartado['texto'], 'orden' => $orden]);
            }

            return $version->fresh() ?? $version;
        });
    }

    public function borrarBorrador(VersionConsentimiento $version): void
    {
        if (! $version->esBorrador()) {
            throw new DomainException('Solo se borra un borrador.');
        }

        DB::transaction(function () use ($version): void {
            $version->apartados()->get()->each->delete();
            $version->delete();
        });
    }

    /**
     * Publica un borrador y retira la versión publicada anterior (RN-02). `validada` se decide aquí
     * y no cambia después (RN-18); por defecto, no validada y sin exigir renovación. Sin usuario, la
     * publica el sistema (los datos iniciales).
     */
    public function publicar(VersionConsentimiento $version, ?User $usuario, bool $validada = false, bool $exigeRenovar = false): VersionConsentimiento
    {
        return DB::transaction(function () use ($version, $usuario, $validada, $exigeRenovar): VersionConsentimiento {
            TipoConsentimiento::whereKey($version->tipo_consentimiento_id)->lockForUpdate()->first();
            $version->refresh();

            if (! $version->esBorrador()) {
                throw new DomainException('Solo se publica un borrador.');
            }
            if (trim($version->texto) === '') {
                throw new DomainException('El texto de la versión está vacío.');
            }

            $ahora = Carbon::now();

            VersionConsentimiento::where('tipo_consentimiento_id', $version->tipo_consentimiento_id)
                ->where('estado', EstadoVersion::Publicada->value)
                ->get()
                ->each(fn (VersionConsentimiento $anterior) => $anterior->update(['estado' => EstadoVersion::Retirada, 'retirada_at' => $ahora]));

            $version->update([
                'estado' => EstadoVersion::Publicada,
                'validada' => $validada,
                'exige_renovar' => $exigeRenovar,
                'publicada_at' => $ahora,
                'publicada_por_id' => $usuario?->id,
            ]);

            return $version;
        });
    }
}
