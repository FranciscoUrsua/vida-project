<?php

namespace Modules\Consentimientos\Services;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Support\FolioGenerator;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\OtorganteConsentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Support\AccesoHistoriaPersona;
use Modules\Consentimientos\Support\DatosHoja;
use Modules\Consentimientos\Support\HuecoFirma;
use Modules\Consentimientos\Support\Indeterminado;
use Modules\Consentimientos\Support\OtorgantesElegidos;
use Modules\Consentimientos\Support\OtorgantesEsperados;
use Modules\Consentimientos\Support\PdfGenerado;
use Modules\Consentimientos\Support\PropietariosDeUsuario;

/** Generar la hoja en papel de un consentimiento (§6.1 del diseño). */
class GeneracionConsentimientoService
{
    /** Un pendiente de firma caduca a los 30 días si no se sube (D10). */
    public const DIAS_PENDIENTE = 30;

    public function __construct(
        private readonly ResolutorOtorgantes $resolutor,
        private readonly HojaConsentimientoPdf $hoja,
        private readonly PropietariosDeUsuario $propietarios,
        private readonly AccesoHistoriaPersona $historia,
    ) {}

    /**
     * Tipos activos y publicados de los centros y servicios del usuario (RN-16). Los reservados, solo
     * para una persona cuya Historia Social ve (RN-13).
     *
     * @return Collection<int, TipoConsentimiento>
     */
    public function tiposDisponibles(User $usuario, ?Ciudadano $persona = null): Collection
    {
        if (! $usuario->can('consentimientos.generar')) {
            return collect();
        }

        $query = $this->propietarios->restringir(TipoConsentimiento::query()->activos(), $usuario)
            ->whereHas('versionPublicada')
            ->orderBy('nombre');

        if ($persona === null || ! $this->historia->ve($usuario, $persona)) {
            $query->where('reservado', false);
        }

        return $query->get();
    }

    /** Quién debe firmar hoy por la persona, para proponerlo antes de generar. */
    public function propuesta(TipoConsentimiento $tipo, Ciudadano $persona, User $usuario, ?ViaAlternativa $via = null): OtorgantesEsperados|Indeterminado
    {
        Gate::forUser($usuario)->authorize('generar', [Consentimiento::class, $tipo, $persona]);

        return $this->resolutor->otorgantesEsperados($tipo, $persona, Carbon::today(), $via);
    }

    /**
     * Una hoja para uno o varios titulares con los mismos otorgantes (hermanos, RN-04): un registro
     * pendiente de firma por titular, todos con el mismo código de hoja.
     *
     * @param list<Ciudadano> $titulares
     *
     * @throws DomainException Si algún titular no admite la hoja o los firmantes elegidos no son los esperados.
     */
    public function generar(TipoConsentimiento $tipo, array $titulares, OtorgantesElegidos $elegidos, ?ViaAlternativa $via, User $usuario): PdfGenerado
    {
        if ($titulares === []) {
            throw new DomainException('Elige al menos una persona.');
        }

        $version = $tipo->versionPublicada ?? throw new DomainException('El tipo no tiene ningún texto publicado.');
        $hoy = Carbon::today();

        $esperados = [];
        foreach ($titulares as $titular) {
            Gate::forUser($usuario)->authorize('generar', [Consentimiento::class, $tipo, $titular]);

            $otorgantes = $this->resolutor->otorgantesEsperados($tipo, $titular, $hoy, $via);
            if ($otorgantes instanceof Indeterminado) {
                throw new DomainException("No se puede generar para {$titular->nombre_completo}: {$otorgantes->motivo}.");
            }
            if ($esperados !== [] && ! $otorgantes->equivaleA($esperados[0])) {
                throw new DomainException('Las personas de una misma hoja deben tener los mismos otorgantes.');
            }
            $esperados[] = $otorgantes;
        }

        $firmantes = $this->firmantes($esperados[0], $elegidos);

        $consentimientos = DB::transaction(function () use ($tipo, $titulares, $esperados, $firmantes, $via, $usuario, $version, $hoy): Collection {
            $codigo = $this->codigoLibre();

            return collect($titulares)->map(function (Ciudadano $titular, int $i) use ($tipo, $esperados, $firmantes, $via, $usuario, $version, $hoy, $codigo): Consentimiento {
                $consentimiento = Consentimiento::create([
                    'codigo_hoja' => $codigo,
                    'tipo_consentimiento_id' => $tipo->id,
                    'version_id' => $version->id,
                    'titular_id' => $titular->id,
                    'estado' => EstadoConsentimiento::PendienteFirma,
                    'via' => $via,
                    'pendiente_hasta' => $hoy->copy()->addDays(self::DIAS_PENDIENTE),
                    'creado_por' => $usuario->id,
                ]);

                foreach ($esperados[$i]->huecos as $n => $hueco) {
                    OtorganteConsentimiento::create([
                        'consentimiento_id' => $consentimiento->id,
                        'rol_otorgante' => $hueco->rol,
                        'ciudadano_id' => $firmantes[$n],
                        'entidad' => $hueco->entidad,
                        'relacion_id' => $firmantes[$n] === null ? null : $hueco->candidato($firmantes[$n])?->relacion?->id,
                    ]);
                }

                return $consentimiento;
            });
        });

        $codigo = FolioGenerator::formatear((string) $consentimientos->first()?->codigo_hoja);

        return new PdfGenerado(
            codigoHoja: $codigo,
            contenido: $this->hoja->generar($version, $this->datosHoja($titulares, $esperados[0], $firmantes, $codigo)),
            nombreFichero: "consentimiento-{$tipo->codigo}-{$codigo}.pdf",
            consentimientos: $consentimientos,
        );
    }

    /**
     * La persona elegida para cada hueco, comprobando que puede cubrirlo.
     *
     * @return array<int, int|null>
     */
    private function firmantes(OtorgantesEsperados $esperados, OtorgantesElegidos $elegidos): array
    {
        $firmantes = [];
        foreach ($esperados->huecos as $n => $hueco) {
            if ($hueco->esDeEntidad()) {
                $firmantes[$n] = null;

                continue;
            }

            $id = $elegidos->de($n) ?? (count($hueco->candidatos) === 1 ? $hueco->candidatos[0]->persona->id : null);
            if ($id === null) {
                throw new DomainException("Elige quién firma como «{$hueco->etiqueta()}».");
            }
            if (! $hueco->admite($id) || ($hueco->libre && ! Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->whereKey($id)->exists())) {
                throw new DomainException("La persona elegida no puede firmar como «{$hueco->etiqueta()}».");
            }
            if (in_array($id, $firmantes, true)) {
                throw new DomainException('Una misma persona no firma dos bloques de la hoja.');
            }
            $firmantes[$n] = $id;
        }

        return $firmantes;
    }

    /**
     * @param list<Ciudadano> $titulares
     * @param array<int, int|null> $firmantes
     */
    private function datosHoja(array $titulares, OtorgantesEsperados $esperados, array $firmantes, string $codigo): DatosHoja
    {
        $documento = fn (Ciudadano $p): ?string => $p->documentoVigente?->valor;

        return new DatosHoja(
            titulares: array_map(fn (Ciudadano $t) => ['nombre' => $t->nombre_completo, 'documento' => $documento($t)], $titulares),
            firmas: array_map(function (HuecoFirma $hueco, int $n) use ($firmantes, $documento): array {
                if ($hueco->esDeEntidad()) {
                    return ['rol' => $hueco->etiqueta(), 'nombre' => $hueco->entidad, 'documento' => null, 'relacion' => null];
                }
                $persona = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->findOrFail($firmantes[$n]);

                return [
                    'rol' => $hueco->etiqueta(),
                    'nombre' => $persona->nombre_completo,
                    'documento' => $documento($persona),
                    'relacion' => $hueco->candidato($persona->id)?->relacionEtiqueta(),
                ];
            }, $esperados->huecos, array_keys($esperados->huecos)),
            codigoHoja: $codigo,
            fecha: Carbon::today()->format('d/m/Y'),
        );
    }

    /** Código de hoja que no esté en uso: el índice no es único porque los hermanos lo comparten. */
    private function codigoLibre(): string
    {
        do {
            $codigo = FolioGenerator::nuevo();
        } while (Consentimiento::deHoja($codigo)->exists());

        return $codigo;
    }
}
