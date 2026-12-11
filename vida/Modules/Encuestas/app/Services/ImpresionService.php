<?php

namespace Modules\Encuestas\Services;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Models\Centro;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Models\ImpresionEncuesta;
use Modules\Encuestas\Support\ContextoEncuesta;
use Modules\Encuestas\Support\FolioGenerator;
use RuntimeException;

/**
 * Impresión de hojas (paso 4.2, §2.2 del diseño): crea los folios pendientes y deja el registro de
 * la impresión (quién, cuántas, cuándo; §6). El registro no guarda los códigos impresos y el folio
 * no guarda quién lo imprimió ni la versión.
 */
class ImpresionService
{
    public const MAXIMO_HOJAS = 50;

    private const INTENTOS_POR_FOLIO = 5;

    public function __construct(private readonly HojaEncuestaPdf $hoja) {}

    /**
     * @return string Contenido del PDF, una hoja por folio con la versión vigente.
     *
     * @throws AuthorizationException Si no puede imprimir en el centro.
     * @throws DomainException Si la cantidad o el contexto no son válidos o no hay versión vigente.
     */
    public function imprimir(Centro $centro, int $cantidad, ?int $prestacionId, ?int $actividadId, User $actor): string
    {
        Gate::forUser($actor)->authorize('imprimir', [EncuestaFolio::class, $centro]);

        if ($cantidad < 1 || $cantidad > self::MAXIMO_HOJAS) {
            throw new DomainException('Se pueden imprimir entre 1 y '.self::MAXIMO_HOJAS.' hojas cada vez.');
        }
        $contexto = ContextoEncuesta::validar($centro, $prestacionId, $actividadId);
        $version = EncuestaVersion::vigente()->first()
            ?? throw new DomainException('No hay ninguna versión de la encuesta publicada.');

        $codigos = DB::transaction(function () use ($centro, $cantidad, $contexto, $actor): array {
            $periodo = now()->startOfMonth()->toDateString();
            $codigos = [];
            for ($i = 0; $i < $cantidad; $i++) {
                $codigos[] = $this->nuevoFolio($centro, $periodo);
            }

            ImpresionEncuesta::create([
                'centro_id' => $centro->id,
                'usuario_id' => $actor->id,
                'cantidad' => $cantidad,
                'prestacion_id' => $contexto->prestacion?->id,
                'actividad_id' => $contexto->actividad?->id,
            ]);

            return $codigos;
        });

        return $this->hoja->generar($version, $centro->nombre, $contexto->nombre(), array_map(FolioGenerator::formatear(...), $codigos));
    }

    /** Folio pendiente con un código nuevo; si choca con uno existente, otro (punto de guardado). */
    private function nuevoFolio(Centro $centro, string $periodo): string
    {
        for ($intento = 0; $intento < self::INTENTOS_POR_FOLIO; $intento++) {
            $codigo = FolioGenerator::nuevo();
            try {
                DB::transaction(fn () => EncuestaFolio::create([
                    'codigo' => $codigo,
                    'centro_id' => $centro->id,
                    'periodo_impresion' => $periodo,
                    'estado' => EstadoFolio::Pendiente,
                ]));

                return $codigo;
            } catch (UniqueConstraintViolationException) {
                continue;
            }
        }

        throw new RuntimeException('No se ha podido generar un folio único.');
    }
}
