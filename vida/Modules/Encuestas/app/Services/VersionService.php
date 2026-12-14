<?php

namespace Modules\Encuestas\Services;

use App\Enums\AccionAuditEnum;
use App\Models\User;
use App\Services\AuditService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Encuestas\Enums\EstadoVersion;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Models\EncuestaPregunta;
use Modules\Encuestas\Models\EncuestaVersion;

/**
 * Versiones de la encuesta (RN-01 a RN-03): borradores, preguntas, publicación y borrado de
 * borradores. Único camino de escritura de `encuesta_versiones` y `encuesta_preguntas`.
 *
 * @phpstan-type DatosPregunta array{codigo: string, tipo: string, texto: string, ayuda: string|null, opciones: list<array{valor: string, etiqueta: string}>|null}
 */
class VersionService
{
    public const PATRON_CODIGO = '/^[a-z][a-z0-9]*(_[a-z0-9]+)*$/';

    public function __construct(private readonly AuditService $auditoria) {}

    /** Borrador nuevo, en blanco o con las preguntas de otra versión. */
    public function crearBorrador(?EncuestaVersion $origen, User $actor): EncuestaVersion
    {
        Gate::forUser($actor)->authorize('create', EncuestaVersion::class);

        return DB::transaction(function () use ($origen, $actor): EncuestaVersion {
            $version = EncuestaVersion::create([
                'numero' => (int) EncuestaVersion::query()->orderByDesc('numero')->lockForUpdate()->value('numero') + 1,
                'estado' => EstadoVersion::Borrador,
                'creada_por_id' => $actor->id,
                'notas' => $origen !== null ? "Copia de la versión {$origen->numero}." : null,
            ]);

            foreach ($origen === null ? [] : $origen->preguntas as $pregunta) {
                $version->preguntas()->create($pregunta->only(['codigo', 'orden', 'tipo', 'texto', 'ayuda', 'opciones']));
            }

            return $version;
        });
    }

    /**
     * Guarda las notas y las preguntas de un borrador, en el orden recibido.
     *
     * @param array{notas?: string|null, preguntas?: array<array-key, array<string, mixed>>} $datos
     *
     * @throws DomainException Si no es un borrador o las preguntas no son válidas.
     */
    public function guardar(EncuestaVersion $version, array $datos, User $actor): EncuestaVersion
    {
        $this->exigirBorrador($version);
        Gate::forUser($actor)->authorize('update', $version);
        $preguntas = $this->validarPreguntas($datos['preguntas'] ?? []);

        return DB::transaction(function () use ($version, $datos, $preguntas): EncuestaVersion {
            if (array_key_exists('notas', $datos)) {
                $version->update(['notas' => $datos['notas']]);
            }

            $version->preguntas()->delete();
            foreach ($preguntas as $i => $pregunta) {
                $version->preguntas()->create([...$pregunta, 'orden' => $i + 1]);
            }

            return $version->fresh() ?? $version;
        });
    }

    /**
     * Publica el borrador; la vigente pasa a retirada en la misma transacción (RN-02). La auditoría
     * va dentro: si no se registra, no se publica, y los códigos auditados son los de la vigente
     * bloqueada que se retira (correcciones 11-14, tarea 12.1).
     *
     * @throws DomainException Si no es un borrador, no tiene preguntas o alguna no es válida.
     */
    public function publicar(EncuestaVersion $version, User $actor): EncuestaVersion
    {
        $this->exigirBorrador($version);
        Gate::forUser($actor)->authorize('publicar', $version);

        $preguntas = $version->preguntas()->get();
        if ($preguntas->isEmpty()) {
            throw new DomainException('Una versión sin preguntas no se puede publicar.');
        }
        $this->validarPreguntas($preguntas->map(fn (EncuestaPregunta $p) => $this->datosDe($p))->all());

        DB::transaction(function () use ($version, $actor): void {
            $vigentes = EncuestaVersion::vigente()->lockForUpdate()->get();
            $cambios = $this->cambiosRespectoVigente($version);

            $vigentes->each(fn (EncuestaVersion $vigente) => $vigente->update(['estado' => EstadoVersion::Retirada, 'retirada_en' => now()]));
            $version->update(['estado' => EstadoVersion::Publicada, 'publicada_en' => now(), 'publicada_por_id' => $actor->id]);

            $this->auditoria->registrarEvento(AccionAuditEnum::Editar, $actor, $version, [
                'evento' => 'publicar_encuesta',
                'resumen' => "Publicó la versión {$version->numero} de la encuesta de satisfacción",
                'codigos_desaparecidos' => $cambios['desaparecidos'],
                'codigos_cambian_tipo' => array_column($cambios['cambios_tipo'], 'codigo'),
            ]);
        });

        return $version->fresh() ?? $version;
    }

    /** @throws DomainException Si no es un borrador. */
    public function borrarBorrador(EncuestaVersion $version, User $actor): void
    {
        $this->exigirBorrador($version);
        Gate::forUser($actor)->authorize('delete', $version);

        $version->delete();
    }

    /**
     * Cambios que rompen la serie respecto a la vigente (RN-03): códigos que desaparecen y códigos
     * que cambian de tipo. Es un aviso, no un bloqueo.
     *
     * @return array{desaparecidos: list<string>, cambios_tipo: list<array{codigo: string, de: TipoPregunta, a: TipoPregunta}>}
     */
    public function cambiosRespectoVigente(EncuestaVersion $version): array
    {
        $vigente = EncuestaVersion::vigente()->first();
        if ($vigente === null || $vigente->is($version)) {
            return ['desaparecidos' => [], 'cambios_tipo' => []];
        }

        $nuevas = $version->preguntas()->get()->keyBy('codigo');
        $desaparecidos = [];
        $cambiosTipo = [];
        foreach ($vigente->preguntas as $anterior) {
            $nueva = $nuevas->get($anterior->codigo);
            if ($nueva === null) {
                $desaparecidos[] = $anterior->codigo;
            } elseif ($nueva->tipo !== $anterior->tipo) {
                $cambiosTipo[] = ['codigo' => $anterior->codigo, 'de' => $anterior->tipo, 'a' => $nueva->tipo];
            }
        }

        return ['desaparecidos' => $desaparecidos, 'cambios_tipo' => $cambiosTipo];
    }

    /**
     * Avisos legibles de cambiosRespectoVigente(), para la confirmación de publicar.
     *
     * @return list<string>
     */
    public function avisos(EncuestaVersion $version): array
    {
        $cambios = $this->cambiosRespectoVigente($version);

        return [
            ...array_map(fn (string $codigo) => "Desaparece el código «{$codigo}»: su serie se interrumpe.", $cambios['desaparecidos']),
            ...array_map(fn (array $c) => "El código «{$c['codigo']}» cambia de tipo ({$c['de']->label()} → {$c['a']->label()}): la serie se rompe.", $cambios['cambios_tipo']),
        ];
    }

    /**
     * @param array<array-key, array<string, mixed>> $preguntas
     *
     * @return list<DatosPregunta>
     *
     * @throws DomainException
     */
    private function validarPreguntas(array $preguntas): array
    {
        $validas = [];
        $codigos = [];
        foreach (array_values($preguntas) as $i => $pregunta) {
            $n = $i + 1;
            $codigo = trim((string) ($pregunta['codigo'] ?? ''));
            $texto = trim((string) ($pregunta['texto'] ?? ''));
            $tipo = TipoPregunta::tryFrom((string) ($pregunta['tipo'] ?? ''));

            if (preg_match(self::PATRON_CODIGO, $codigo) !== 1) {
                throw new DomainException("Pregunta {$n}: el código «{$codigo}» debe estar en minúsculas, con palabras separadas por guion bajo (p. ej. tiempo_espera).");
            }
            if (in_array($codigo, $codigos, true)) {
                throw new DomainException("El código «{$codigo}» está repetido en la versión.");
            }
            if ($tipo === null) {
                throw new DomainException("Pregunta {$n}: el tipo no es válido.");
            }
            if ($texto === '') {
                throw new DomainException("Pregunta {$n}: falta el texto.");
            }

            $opciones = null;
            if ($tipo === TipoPregunta::OpcionUnica) {
                $opciones = $this->validarOpciones($pregunta['opciones'] ?? [], $codigo);
            }

            $ayuda = trim((string) ($pregunta['ayuda'] ?? ''));
            $codigos[] = $codigo;
            $validas[] = ['codigo' => $codigo, 'tipo' => $tipo->value, 'texto' => $texto, 'ayuda' => $ayuda !== '' ? $ayuda : null, 'opciones' => $opciones];
        }

        return $validas;
    }

    /**
     * @return list<array{valor: string, etiqueta: string}>
     *
     * @throws DomainException
     */
    private function validarOpciones(mixed $opciones, string $codigo): array
    {
        $validas = [];
        foreach (is_array($opciones) ? array_values($opciones) : [] as $opcion) {
            $valor = trim((string) (is_array($opcion) ? ($opcion['valor'] ?? '') : ''));
            $etiqueta = trim((string) (is_array($opcion) ? ($opcion['etiqueta'] ?? '') : ''));
            if (preg_match(self::PATRON_CODIGO, $valor) !== 1 || $etiqueta === '') {
                throw new DomainException("«{$codigo}»: cada opción necesita un valor en minúsculas con guion bajo y una etiqueta.");
            }
            if (in_array($valor, array_column($validas, 'valor'), true)) {
                throw new DomainException("«{$codigo}»: el valor «{$valor}» está repetido.");
            }
            $validas[] = ['valor' => $valor, 'etiqueta' => $etiqueta];
        }

        if ($validas === []) {
            throw new DomainException("«{$codigo}»: una pregunta de opción única necesita opciones.");
        }

        return $validas;
    }

    /** @return array<string, mixed> */
    private function datosDe(EncuestaPregunta $pregunta): array
    {
        return ['codigo' => $pregunta->codigo, 'tipo' => $pregunta->tipo->value, 'texto' => $pregunta->texto, 'ayuda' => $pregunta->ayuda, 'opciones' => $pregunta->opciones];
    }

    /** @throws DomainException */
    private function exigirBorrador(EncuestaVersion $version): void
    {
        if ($version->estado !== EstadoVersion::Borrador) {
            throw new DomainException('Una versión publicada o retirada no se modifica ni se borra (RN-02): copia la versión como borrador.');
        }
    }
}
