<?php

namespace Modules\Consentimientos\Services;

use App\Models\Ciudadano;
use App\Models\User;
use DomainException;
use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Carbon;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\Centro;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\ResultadoApartado;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Consentimientos\Support\AccesoHistoriaPersona;
use Modules\Consentimientos\Support\Indeterminado;
use Modules\Consentimientos\Support\OtorgantesEsperados;
use Modules\Consentimientos\Support\TiposConsentimientoDePeticion;
use Modules\Requisitos\Contracts\ParametrosEnFilament;
use Modules\Requisitos\Contracts\TipoRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoRequisito;

/**
 * Requisito «consentimiento vigente» (§4.5 y §7.1 del diseño). Solo se exige en acciones del centro
 * propietario del tipo (RN-16); una versión sin validar no cambia el resultado, solo se señala (RN-18).
 */
class VerificadorConsentimiento implements ParametrosEnFilament, TipoRequisito
{
    public const CLAVE = 'consentimiento_vigente';

    public const DESCRIPCION_RESERVADA = 'Requisito pendiente: consulte con el profesional de referencia';

    public function __construct(
        private readonly ResolutorOtorgantes $resolutor,
        private readonly AccesoHistoriaPersona $historia,
    ) {}

    public function clave(): string
    {
        return self::CLAVE;
    }

    public function etiqueta(): string
    {
        return 'Consentimiento vigente';
    }

    public function validarParametros(array $p, AmbitoRequisito $a, ?int $ambitoId): void
    {
        $tipo = $this->tipo($p) ?? throw new DomainException('Elige un tipo de consentimiento.');

        if (! $tipo->activo) {
            throw new DomainException('El tipo de consentimiento está desactivado.');
        }
        if ($tipo->propietario_type !== Centro::class) {
            throw new DomainException('Los tipos de un servicio no se pueden exigir como requisito: ninguna acción ocurre en un servicio.');
        }

        $compatible = match ($a) {
            AmbitoRequisito::Centro => $ambitoId === $tipo->propietario_id,
            AmbitoRequisito::TipoPlan => $ambitoId !== null,
            AmbitoRequisito::Actividad => $ambitoId !== null && Actividad::whereKey($ambitoId)->value('centro_id') === $tipo->propietario_id,
            AmbitoRequisito::Global, AmbitoRequisito::TipoCentro => false,
        };
        if (! $compatible) {
            throw new DomainException("Un consentimiento solo se exige en su centro ({$tipo->nombrePropietario()}): elige ese centro, un tipo de plan o una de sus actividades.");
        }

        $apartado = $p['apartado'] ?? null;
        if (filled($apartado) && ! ($tipo->versionPublicada?->apartados->contains('codigo', $apartado) ?? false)) {
            throw new DomainException('El apartado no es de la versión publicada del tipo.');
        }
    }

    public function aplicaEnContexto(array $p, ContextoAccion $ctx): bool
    {
        $tipo = $this->tipo($p);

        return $tipo !== null && $tipo->propietario_type === Centro::class && $tipo->propietario_id === $ctx->centro->id;
    }

    /** Si no pasa, el atajo lleva a la tarjeta de consentimientos de la ficha, donde se genera o se sube. */
    public function evaluar(Ciudadano $persona, array $p, ContextoAccion $ctx): ResultadoRequisito
    {
        $resultado = $this->evaluarEnFecha($persona, $p, $ctx);

        return $resultado->estado->pasa() || $resultado->atajo !== null
            ? $resultado
            : new ResultadoRequisito($resultado->estado, $resultado->motivo, $resultado->borrador, route('ciudadania.ciudadano.ficha', $persona->id).'#ficha-consentimientos');
    }

    /** @param array<string, mixed> $p */
    private function evaluarEnFecha(Ciudadano $persona, array $p, ContextoAccion $ctx): ResultadoRequisito
    {
        $tipo = $this->tipo($p);
        if ($tipo === null) {
            return ResultadoRequisito::indeterminado('El tipo de consentimiento ya no existe');
        }

        $fecha = $ctx->fecha->copy()->startOfDay();
        $esperados = $this->resolutor->otorgantesEsperados($tipo, $persona, $fecha);
        if ($esperados instanceof Indeterminado) {
            return ResultadoRequisito::indeterminado($esperados->motivo);
        }

        $vigentes = Consentimiento::deTipo($tipo)
            ->where('titular_id', $persona->id)
            ->vigentesEn($fecha)
            ->with(['otorgantes', 'resultados.apartado', 'documentos', 'version'])
            ->orderByDesc('fecha_firma')
            ->orderByDesc('id')
            ->get();

        $apartado = filled($p['apartado'] ?? null) ? (string) $p['apartado'] : null;
        $candidatos = $apartado === null ? $vigentes : $vigentes->filter(
            fn (Consentimiento $c) => $c->resultados->contains(fn (ResultadoApartado $r) => $r->otorgado && $r->apartado?->codigo === $apartado),
        );

        if ($candidatos->isEmpty()) {
            return $vigentes->isNotEmpty()
                ? ResultadoRequisito::noCumple("No se otorgó el apartado «{$apartado}»")
                : ResultadoRequisito::noCumple($this->motivoSinVigentes($tipo, $persona, $fecha));
        }

        $mejor = null;
        foreach ($candidatos as $candidato) {
            $resultado = $this->resultadoDe($candidato, $tipo, $persona, $fecha, $esperados);
            if ($resultado->estado === EstadoVerificacion::Cumple) {
                return $resultado;
            }
            if ($mejor === null || ($resultado->estado === EstadoVerificacion::CumpleConAviso && $mejor->estado !== EstadoVerificacion::CumpleConAviso)) {
                $mejor = $resultado;
            }
        }

        return $mejor;
    }

    public function descripcion(array $p, User $usuario, Ciudadano $persona): string
    {
        $tipo = $this->tipo($p);
        if ($tipo === null) {
            return 'Consentimiento vigente';
        }
        if ($tipo->reservado && ! $this->historia->ve($usuario, $persona)) {
            return self::DESCRIPCION_RESERVADA;
        }

        $apartado = filled($p['apartado'] ?? null)
            ? $tipo->versionPublicada?->apartados->firstWhere('codigo', $p['apartado'])?->texto
            : null;

        return "Consentimiento «{$tipo->nombre}»".($apartado ? " ({$apartado})" : '');
    }

    public function camposParametros(): array
    {
        return [
            Select::make('parametros.tipo_id')
                ->label('Tipo de consentimiento')
                ->options(fn () => TipoConsentimiento::activos()
                    ->where('propietario_type', Centro::class)
                    ->with('propietario')
                    ->orderBy('nombre')
                    ->get()
                    ->mapWithKeys(fn (TipoConsentimiento $t) => [$t->id => "{$t->nombre} ({$t->nombrePropietario()})"])
                    ->all())
                ->helperText('Solo tipos de un centro: el requisito se exige en las acciones de ese centro.')
                ->searchable()
                ->required()
                ->live(),
            Select::make('parametros.apartado')
                ->label('Apartado')
                ->placeholder('El consentimiento, sin exigir un apartado')
                ->options(fn (Get $get): array => $this->tipo(['tipo_id' => $get('parametros.tipo_id')])?->versionPublicada?->apartados->pluck('texto', 'codigo')->all() ?? []),
        ];
    }

    public function opcionesAmbito(array $p, AmbitoRequisito $ambito): ?array
    {
        $tipo = $this->tipo($p);
        if ($tipo === null || $tipo->propietario_type !== Centro::class) {
            return [];
        }

        return match ($ambito) {
            AmbitoRequisito::Centro => [$tipo->propietario_id => $tipo->nombrePropietario()],
            AmbitoRequisito::TipoPlan => null,
            AmbitoRequisito::Actividad => Actividad::where('centro_id', $tipo->propietario_id)->orderBy('nombre')->pluck('nombre', 'id')->all(),
            AmbitoRequisito::Global, AmbitoRequisito::TipoCentro => [],
        };
    }

    /**
     * Pasos 3 y 4 de §4.5 para un consentimiento vigente: ¿cubren sus firmantes a los otorgantes de
     * hoy? Si solo cubrían los de la fecha de firma, decide el efecto del tipo (RN-07).
     */
    private function resultadoDe(Consentimiento $c, TipoConsentimiento $tipo, Ciudadano $persona, Carbon $fecha, OtorgantesEsperados $esperados): ResultadoRequisito
    {
        $firmantes = $c->otorgantes->where('firmo', true)->pluck('ciudadano_id')->filter()->values()->all();
        $entidad = $c->otorgantes->contains(fn ($o) => $o->firmo && $o->entidad !== null);
        $borrador = $c->version !== null && ! $c->version->validada;

        if ($c->via !== null) {
            if (! $c->documentos->contains('rol', RolDocumentoConsentimiento::SoporteVia)) {
                return ResultadoRequisito::noCumple('Falta el documento de soporte de la vía');
            }
            $esperados = $this->resolutor->otorgantesEsperados($tipo, $persona, $fecha, $c->via);
            if ($esperados instanceof Indeterminado) {
                return ResultadoRequisito::indeterminado($esperados->motivo);
            }
        }

        $renovarDesde = $this->renovacionPorVersion($c, $tipo, $fecha);

        if ($esperados->cubiertosPor($firmantes, $entidad)) {
            return $renovarDesde === null ? ResultadoRequisito::cumple($borrador) : $this->gracia($renovarDesde, $tipo, $fecha, $borrador);
        }

        $firma = $c->fecha_firma?->copy()->startOfDay() ?? $fecha;
        $cubre = fn (Carbon $dia): bool => ($e = $this->resolutor->otorgantesEsperados($tipo, $persona, $dia, $c->via)) instanceof OtorgantesEsperados && $e->cubiertosPor($firmantes, $entidad);

        if (! $cubre($firma)) {
            return ResultadoRequisito::noCumple("Falta la firma: {$esperados->primerHuecoSinCubrir($firmantes, $entidad)?->etiqueta()}");
        }

        return match ($tipo->efecto_cambio_otorgante) {
            EfectoCambioOtorgante::SigueVigente => $renovarDesde === null ? ResultadoRequisito::cumple($borrador) : $this->gracia($renovarDesde, $tipo, $fecha, $borrador),
            EfectoCambioOtorgante::Caduca => ResultadoRequisito::noCumple('Otorgante ya no válido'),
            EfectoCambioOtorgante::RequiereRenovacion => $this->gracia(
                $renovarDesde === null ? $this->primerDiaSinCubrir($firma, $fecha, $cubre) : min($renovarDesde, $this->primerDiaSinCubrir($firma, $fecha, $cubre)),
                $tipo, $fecha, $borrador,
            ),
        };
    }

    /** Dentro de los días de gracia desde el cambio, cumple con aviso; después, no cumple (RN-07). */
    private function gracia(Carbon $cambio, TipoConsentimiento $tipo, Carbon $fecha, bool $borrador): ResultadoRequisito
    {
        $limite = $cambio->copy()->addDays($tipo->dias_gracia);

        return $fecha->lte($limite)
            ? new ResultadoRequisito(EstadoVerificacion::CumpleConAviso, "Requiere renovación antes del {$limite->format('d/m/Y')}", $borrador)
            : ResultadoRequisito::noCumple('Requiere renovación');
    }

    /**
     * Primer día, entre la firma (cubierta) y la fecha (no cubierta), en que los firmantes dejan de
     * cubrir a los otorgantes: el cumpleaños umbral o el fin de una relación.
     *
     * @param callable(Carbon): bool $cubre
     */
    private function primerDiaSinCubrir(Carbon $desde, Carbon $hasta, callable $cubre): Carbon
    {
        $cubierto = $desde->copy();
        $sinCubrir = $hasta->copy();

        while ($cubierto->diffInDays($sinCubrir) > 1) {
            $medio = $cubierto->copy()->addDays(intdiv((int) $cubierto->diffInDays($sinCubrir), 2));
            $cubre($medio) ? $cubierto = $medio : $sinCubrir = $medio;
        }

        return $sinCubrir;
    }

    /** Publicación de una versión posterior a la firmada que exige renovar (RN-07). */
    private function renovacionPorVersion(Consentimiento $c, TipoConsentimiento $tipo, Carbon $fecha): ?Carbon
    {
        $publicada = VersionConsentimiento::where('tipo_consentimiento_id', $tipo->id)
            ->where('exige_renovar', true)
            ->whereNotNull('publicada_at')
            ->whereDate('publicada_at', '<=', $fecha)
            ->when(
                $c->version !== null,
                fn ($q) => $q->where('numero', '>', $c->version->numero),
                fn ($q) => $q->whereDate('publicada_at', '>', $c->fecha_firma ?? $fecha),
            )
            ->min('publicada_at');

        return $publicada === null ? null : Carbon::parse($publicada)->startOfDay();
    }

    /** Paso 4 de §4.5: sin consentimiento vigente, el motivo según el último registro del tipo. */
    private function motivoSinVigentes(TipoConsentimiento $tipo, Ciudadano $persona, Carbon $fecha): string
    {
        $ultimo = Consentimiento::deTipo($tipo)->where('titular_id', $persona->id)->latest('id')->first();

        return match ($ultimo?->estado) {
            null => 'No existe',
            EstadoConsentimiento::Otorgado => $ultimo->vigente_desde?->isAfter($fecha) ? 'Aún no está vigente' : 'Caducado',
            default => $ultimo->estado->etiqueta(),
        };
    }

    /** @param array<string, mixed> $p */
    private function tipo(array $p): ?TipoConsentimiento
    {
        $id = $p['tipo_id'] ?? null;

        return is_numeric($id) ? app(TiposConsentimientoDePeticion::class)->porId((int) $id) : null;
    }
}
