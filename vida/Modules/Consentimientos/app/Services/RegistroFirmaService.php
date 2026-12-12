<?php

namespace Modules\Consentimientos\Services;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Support\FolioGenerator;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\ApartadoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\DocumentoConsentimiento;
use Modules\Consentimientos\Models\OtorganteConsentimiento;
use Modules\Consentimientos\Models\ResultadoApartado;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Support\Indeterminado;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Modules\Documentos\Data\DatosIngesta;
use Modules\Documentos\Enums\CanalCaptura;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Services\CicloVidaDocumentoService;
use Throwable;

/**
 * Registrar lo firmado, revisarlo, revocarlo y anularlo (§6.2 y §6.3 del diseño). Todo pasa por la
 * ConsentimientoPolicy; el modelo impide además lo que nadie puede hacer.
 */
class RegistroFirmaService
{
    public function __construct(
        private readonly ResolutorOtorgantes $resolutor,
        private readonly CicloVidaDocumentoService $documentos,
        private readonly AlmacenDocumentos $almacen,
    ) {}

    /**
     * Sube el escaneo de una hoja generada y registra lo que figura en ella. Los registros de la hoja
     * pasan a pendientes de revisión aunque falte una firma: lo dirá la verificación.
     *
     * @return Collection<int, Consentimiento>
     *
     * @throws DomainException
     */
    public function subirFirmado(string $codigoHoja, UploadedFile|string|null $escaneo, DatosFirma $datos, User $usuario): Collection
    {
        $codigo = FolioGenerator::normalizar($codigoHoja) ?? throw new DomainException('El código de hoja no es válido.');
        $hoja = Consentimiento::deHoja($codigo)->with(['tipo', 'version.apartados', 'otorgantes'])->orderBy('id')->get();

        if ($hoja->isEmpty()) {
            throw new DomainException('No hay ninguna hoja con ese código.');
        }
        foreach ($hoja as $consentimiento) {
            Gate::forUser($usuario)->authorize('registrar', $consentimiento);
            if ($consentimiento->estado !== EstadoConsentimiento::PendienteFirma) {
                throw new DomainException("Esta hoja ya no está pendiente de firma ({$consentimiento->estado->etiqueta()}).");
            }
        }

        /** @var Consentimiento $primero */
        $primero = $hoja->first();
        $this->validar($primero->tipo, ($primero->version === null ? collect() : $primero->version->apartados), $datos, $primero->via, $escaneo, $primero->created_at->copy()->startOfDay());

        $previstos = $hoja->flatMap(fn (Consentimiento $c) => $c->otorgantes->pluck('ciudadano_id'))->filter()->unique()->all();
        foreach ($datos->firmantes as $firmante) {
            if (! in_array($firmante, $previstos, true)) {
                throw new DomainException('Ha firmado alguien que no es ninguno de los otorgantes previstos en la hoja.');
            }
        }

        return $this->registrar($hoja, $escaneo, $datos, $usuario, function (Consentimiento $consentimiento) use ($datos): void {
            foreach ($consentimiento->otorgantes as $otorgante) {
                $firmo = $otorgante->entidad !== null ? $datos->firmaEntidad : in_array($otorgante->ciudadano_id, $datos->firmantes, true);
                $otorgante->update([
                    'firmo' => $firmo,
                    'datos_informado' => $firmo && $consentimiento->via === ViaAlternativa::Art156 ? $datos->informado : null,
                ]);
            }
        });
    }

    /**
     * Registra uno firmado fuera de VIDA (§6.3): sin versión («modelo externo»). Los firmantes tienen
     * que ser otorgantes esperados en la fecha de la firma.
     *
     * @param list<Ciudadano> $titulares
     *
     * @return Collection<int, Consentimiento>
     *
     * @throws DomainException
     */
    public function registrarExistente(TipoConsentimiento $tipo, array $titulares, UploadedFile|string|null $escaneo, DatosFirma $datos, ?ViaAlternativa $via, User $usuario): Collection
    {
        if ($titulares === []) {
            throw new DomainException('Elige al menos una persona.');
        }

        $apartados = $tipo->versionPublicada === null ? collect() : $tipo->versionPublicada->apartados;
        $this->validar($tipo, $apartados, $datos, $via, $escaneo, null);

        $huecosPorTitular = [];
        foreach ($titulares as $titular) {
            Gate::forUser($usuario)->authorize('generar', [Consentimiento::class, $tipo, $titular]);
            $esperados = $this->resolutor->otorgantesEsperados($tipo, $titular, $datos->fechaFirma, $via);
            if ($esperados instanceof Indeterminado) {
                throw new DomainException("No se puede registrar para {$titular->nombre_completo}: {$esperados->motivo}.");
            }
            foreach ($datos->firmantes as $firmante) {
                if (! collect($esperados->huecos)->contains(fn ($h) => ! $h->libre && $h->admite($firmante))
                    && ! collect($esperados->huecos)->contains(fn ($h) => $h->libre)) {
                    throw new DomainException('Ha firmado alguien que no es otorgante de esa persona en la fecha de la firma.');
                }
            }
            $huecosPorTitular[] = $esperados->huecos;
        }

        $hoja = DB::transaction(function () use ($tipo, $titulares, $via, $usuario): Collection {
            // Agrupa la hoja para revisarla de una vez; el código no se imprime en ningún sitio
            do {
                $codigo = FolioGenerator::nuevo();
            } while (Consentimiento::deHoja($codigo)->exists());

            return collect($titulares)->map(fn (Ciudadano $titular) => Consentimiento::create([
                'codigo_hoja' => $codigo,
                'tipo_consentimiento_id' => $tipo->id,
                'version_id' => null,
                'titular_id' => $titular->id,
                'estado' => EstadoConsentimiento::PendienteRevision,
                'via' => $via,
                'creado_por' => $usuario->id,
            ]));
        });

        return $this->registrar($hoja, $escaneo, $datos, $usuario, function (Consentimiento $consentimiento, int $i) use ($huecosPorTitular, $datos, $via): void {
            $libres = $datos->firmantes;
            foreach ($huecosPorTitular[$i] as $hueco) {
                $firmante = null;
                if (! $hueco->esDeEntidad()) {
                    foreach ($libres as $k => $id) {
                        if ($hueco->admite($id)) {
                            $firmante = $id;
                            unset($libres[$k]);
                            break;
                        }
                    }
                }
                $firmo = $hueco->esDeEntidad() ? $datos->firmaEntidad : $firmante !== null;

                OtorganteConsentimiento::create([
                    'consentimiento_id' => $consentimiento->id,
                    'rol_otorgante' => $hueco->rol,
                    'ciudadano_id' => $firmante,
                    'entidad' => $hueco->entidad,
                    'relacion_id' => $firmante === null ? null : $hueco->candidato($firmante)?->relacion?->id,
                    'firmo' => $firmo,
                    'datos_informado' => $firmo && $via === ViaAlternativa::Art156 ? $datos->informado : null,
                ]);
            }
        }, $apartados);
    }

    /**
     * Revisa la hoja entera: otorgado si algún apartado se otorgó; si no, denegado. La vigencia
     * empieza el día de la firma.
     *
     * @return Collection<int, Consentimiento>
     */
    public function revisar(Consentimiento $consentimiento, User $usuario): Collection
    {
        $hoja = $consentimiento->codigo_hoja === null
            ? collect([$consentimiento])
            : Consentimiento::deHoja($consentimiento->codigo_hoja)->where('estado', EstadoConsentimiento::PendienteRevision->value)->orderBy('id')->get();

        foreach ($hoja as $registro) {
            Gate::forUser($usuario)->authorize('revisar', $registro);
            if ($registro->estado !== EstadoConsentimiento::PendienteRevision) {
                throw new DomainException('Solo se revisa lo que está pendiente de revisión.');
            }
        }

        return DB::transaction(fn () => $hoja->each(function (Consentimiento $registro) use ($usuario): void {
            $otorgado = $registro->resultados()->where('otorgado', true)->exists();
            $meses = $registro->tipo->vigencia_meses;

            $registro->update([
                'estado' => $otorgado ? EstadoConsentimiento::Otorgado : EstadoConsentimiento::Denegado,
                'vigente_desde' => $otorgado ? $registro->fecha_firma : null,
                'vigente_hasta' => $otorgado && $meses !== null ? $registro->fecha_firma?->copy()->addMonths($meses) : null,
                'revisado_por' => $usuario->id,
                'revisado_at' => now(),
            ]);
        }));
    }

    /** Revocación por la persona o su representante: vale desde hoy, nunca hacia atrás (RN-08). */
    public function revocar(Consentimiento $consentimiento, User $usuario, string $motivo, UploadedFile|string|null $documento = null): Consentimiento
    {
        Gate::forUser($usuario)->authorize('revocar', $consentimiento);

        if (! $consentimiento->tipo->naturaleza->revocable()) {
            throw new DomainException('La información recibida no se revoca.');
        }
        if ($consentimiento->estado !== EstadoConsentimiento::Otorgado) {
            throw new DomainException('Solo se revoca un consentimiento otorgado.');
        }
        if (trim($motivo) === '') {
            throw new DomainException('Indica el motivo de la revocación.');
        }

        return $this->conDocumentos(function (callable $alta) use ($consentimiento, $usuario, $motivo, $documento): Consentimiento {
            if ($documento !== null) {
                DocumentoConsentimiento::create([
                    'consentimiento_id' => $consentimiento->id,
                    'documento_id' => $alta($documento, [$this->titular($consentimiento)], $consentimiento->tipo, $usuario, 'Revocación del consentimiento')->id,
                    'rol' => RolDocumentoConsentimiento::Revocacion,
                ]);
            }

            $consentimiento->update([
                'estado' => EstadoConsentimiento::Revocado,
                'revocado_at' => now(),
                'revocado_por' => $usuario->id,
                'motivo_revocacion' => trim($motivo),
            ]);

            return $consentimiento;
        });
    }

    /** Anulación por error: el registro y su documento se conservan (principio 4.2). */
    public function anular(Consentimiento $consentimiento, User $usuario, string $motivo): Consentimiento
    {
        Gate::forUser($usuario)->authorize('anular', $consentimiento);

        if (! $consentimiento->estado->puedePasarA(EstadoConsentimiento::Anulado)) {
            throw new DomainException("Un consentimiento «{$consentimiento->estado->etiqueta()}» no se anula.");
        }
        if (trim($motivo) === '') {
            throw new DomainException('Indica el motivo de la anulación.');
        }

        $consentimiento->update([
            'estado' => EstadoConsentimiento::Anulado,
            'anulado_at' => now(),
            'anulado_por' => $usuario->id,
            'motivo_anulacion' => trim($motivo),
        ]);

        return $consentimiento;
    }

    /**
     * Fecha, resultados por apartado, escaneo y soporte de la vía, antes de escribir nada.
     *
     * @param Collection<int, ApartadoConsentimiento> $apartados
     */
    private function validar(TipoConsentimiento $tipo, Collection $apartados, DatosFirma $datos, ?ViaAlternativa $via, UploadedFile|string|null $escaneo, ?Carbon $generada): void
    {
        if ($datos->fechaFirma->isAfter(Carbon::today())) {
            throw new DomainException('La fecha de firma no puede ser futura.');
        }
        if ($generada !== null && $datos->fechaFirma->isBefore($generada)) {
            throw new DomainException('La fecha de firma no puede ser anterior a la generación de la hoja.');
        }
        if ($escaneo === null && $tipo->exige_escaneo) {
            throw new DomainException('Falta el escaneo de la hoja firmada.');
        }

        $esperados = $apartados->isEmpty() ? [DatosFirma::SIN_APARTADOS] : $apartados->pluck('codigo')->all();
        $recibidos = array_keys($datos->resultados);
        sort($esperados);
        sort($recibidos);
        if ($esperados !== $recibidos) {
            throw new DomainException('Indica «Sí, otorgo» o «No otorgo» para cada apartado de la hoja, y solo para ellos.');
        }

        if ($via !== null && $datos->soporteVia === null) {
            throw new DomainException("La vía «{$via->etiqueta()}» exige su documento de soporte.");
        }
        if ($via === ViaAlternativa::Art156 && ($datos->informado === null || blank($datos->informado['fecha']) || blank($datos->informado['medio']))) {
            throw new DomainException('Por la vía del art. 156 hay que registrar cuándo y cómo se informó al otro progenitor.');
        }
    }

    /**
     * Ingesta, documentos, resultados y otorgantes de la hoja, en una transacción. Si algo falla, los
     * ficheros ya guardados se borran (DS-2026-12-11-02, D8).
     *
     * @param Collection<int, Consentimiento> $hoja
     * @param callable(Consentimiento, int): void $otorgantes
     * @param Collection<int, ApartadoConsentimiento>|null $apartados Los de la versión de la hoja, si no se indican.
     *
     * @return Collection<int, Consentimiento>
     */
    private function registrar(Collection $hoja, UploadedFile|string|null $escaneo, DatosFirma $datos, User $usuario, callable $otorgantes, ?Collection $apartados = null): Collection
    {
        /** @var Consentimiento $primero */
        $primero = $hoja->first();
        $titulares = $hoja->map(fn (Consentimiento $c) => $this->titular($c))->all();
        $apartados ??= ($primero->version === null ? collect() : $primero->version->apartados);

        return $this->conDocumentos(function (callable $alta) use ($hoja, $escaneo, $datos, $usuario, $otorgantes, $apartados, $primero, $titulares): Collection {
            $firmado = $escaneo === null ? null : $alta($escaneo, $titulares, $primero->tipo, $usuario, "{$primero->tipo->nombre} (firmado)");
            $soporte = $datos->soporteVia === null ? null : $alta($datos->soporteVia, $titulares, $primero->tipo, $usuario, 'Soporte de la vía: '.$primero->via?->etiqueta());

            foreach ($hoja->values() as $i => $consentimiento) {
                foreach ([[$firmado, RolDocumentoConsentimiento::Firmado], [$soporte, RolDocumentoConsentimiento::SoporteVia]] as [$documento, $rol]) {
                    if ($documento !== null) {
                        DocumentoConsentimiento::create(['consentimiento_id' => $consentimiento->id, 'documento_id' => $documento->id, 'rol' => $rol]);
                    }
                }

                if ($apartados->isEmpty()) {
                    ResultadoApartado::create(['consentimiento_id' => $consentimiento->id, 'apartado_id' => null, 'otorgado' => $datos->resultados[DatosFirma::SIN_APARTADOS]]);
                } else {
                    foreach ($apartados as $apartado) {
                        ResultadoApartado::create(['consentimiento_id' => $consentimiento->id, 'apartado_id' => $apartado->id, 'otorgado' => $datos->resultados[$apartado->codigo]]);
                    }
                }

                $otorgantes($consentimiento, $i);

                if ($consentimiento->estado === EstadoConsentimiento::PendienteFirma) {
                    $consentimiento->estado = EstadoConsentimiento::PendienteRevision;
                }
                $consentimiento->fecha_firma = $datos->fechaFirma->copy()->startOfDay();
                $consentimiento->save();
            }

            return $hoja;
        });
    }

    /**
     * Ejecuta en una transacción con una función que da de alta documentos en la custodia; si la
     * transacción falla, borra del almacén los ficheros que se llegaron a guardar.
     *
     * @template T
     *
     * @param callable(callable(UploadedFile|string, list<Ciudadano>, TipoConsentimiento, User, string): Documento): T $trabajo
     *
     * @return T
     */
    private function conDocumentos(callable $trabajo): mixed
    {
        $guardados = [];
        $alta = function (UploadedFile|string $fichero, array $titulares, TipoConsentimiento $tipo, User $usuario, string $titulo) use (&$guardados): Documento {
            $documento = $this->documentos->altaDocumento($fichero, new DatosIngesta(
                tipo: $tipo->tipoDocumental,
                usuario: $usuario,
                canal: CanalCaptura::Escaneo,
                vinculos: $titulares,
                nombreOriginal: $fichero instanceof UploadedFile ? $fichero->getClientOriginalName() : basename($fichero),
                titulo: $titulo,
            ));
            foreach ($documento->versiones as $version) {
                $guardados[] = [$version->clave_almacenamiento, $version->disco];
            }

            return $documento;
        };

        try {
            return DB::transaction(fn () => $trabajo($alta));
        } catch (Throwable $e) {
            foreach ($guardados as [$clave, $disco]) {
                $this->almacen->eliminar($clave, $disco);
            }

            throw $e;
        }
    }

    private function titular(Consentimiento $consentimiento): Ciudadano
    {
        return Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->findOrFail($consentimiento->titular_id);
    }
}
