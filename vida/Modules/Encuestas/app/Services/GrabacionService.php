<?php

namespace Modules\Encuestas\Services;

use App\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Models\Centro;
use Modules\Encuestas\Enums\CanalEncuesta;
use Modules\Encuestas\Enums\EstadoFolio;
use Modules\Encuestas\Enums\TipoPregunta;
use Modules\Encuestas\Models\EncuestaFolio;
use Modules\Encuestas\Models\EncuestaPregunta;
use Modules\Encuestas\Models\EncuestaVersion;
use Modules\Encuestas\Models\RespuestaEncuesta;
use Modules\Encuestas\Support\ContextoEncuesta;
use Modules\Encuestas\Support\DatosGrabacion;
use Modules\Encuestas\Support\FolioGenerator;
use RuntimeException;

/**
 * Grabación de una respuesta (paso 4.3). El anonimato manda (RN-05, §5.1 del diseño):
 * - la respuesta no apunta al folio, al usuario ni a la hora; solo al mes;
 * - el folio pasa a «grabado» con una actualización sin eventos de modelo (sin auditoría);
 * - la actividad del profesional queda como recuento diario, sin enlace con la respuesta (§6);
 * - no devuelve el id de la respuesta ni lo deja en logs, eventos ni sesión.
 *
 * Cada pregunta tiene que llevar un valor o NS/NC marcado (DS-2026-12-11-01).
 *
 * Todo se valida antes de insertar: una QueryException llevaría los valores al log. Si aun así
 * salta una, se sustituye por un error sin ellos.
 */
class GrabacionService
{
    private const SI_NO = ['si', 'no'];

    /**
     * @throws AuthorizationException Si no puede grabar en el centro.
     * @throws DomainException Si algo de lo grabado no es válido; no se guarda nada.
     */
    public function grabar(Centro $centro, DatosGrabacion $datos, User $actor): void
    {
        Gate::forUser($actor)->authorize('grabar', [EncuestaFolio::class, $centro]);

        $folio = $this->validarCanalYFolio($datos);
        $contexto = ContextoEncuesta::validar($centro, $datos->prestacionId, $datos->actividadId);
        // La vigente al grabar, no la de la impresión (paso 4.3)
        $version = EncuestaVersion::vigente()->with('preguntas')->first()
            ?? throw new DomainException('No hay ninguna versión de la encuesta publicada.');
        $items = $this->validarRespuestas($version, $datos);

        try {
            DB::transaction(function () use ($centro, $datos, $actor, $folio, $contexto, $version, $items): void {
                if ($folio !== null) {
                    $this->marcarGrabado($centro, $folio);
                }

                $respuesta = RespuestaEncuesta::create([
                    'encuesta_version_id' => $version->id,
                    'centro_id' => $centro->id,
                    'canal' => $datos->canal,
                    'responde' => $datos->responde,
                    'prestacion_id' => $contexto->prestacion?->id,
                    'actividad_id' => $contexto->actividad?->id,
                    'periodo' => now()->startOfMonth()->toDateString(),
                ]);
                $respuesta->items()->createMany($items);

                DB::table('encuesta_grabaciones_diarias')->upsert(
                    [['fecha' => today()->toDateString(), 'centro_id' => $centro->id, 'usuario_id' => $actor->id, 'canal' => $datos->canal->value, 'total' => 1]],
                    ['fecha', 'centro_id', 'usuario_id', 'canal'],
                    ['total' => DB::raw('encuesta_grabaciones_diarias.total + 1')],
                );
            });
        } catch (QueryException) {
            // Sin la excepción original: su mensaje lleva los valores de la consulta
            throw new RuntimeException('No se ha podido guardar la encuesta.');
        }
    }

    /**
     * @return string|null Código normalizado del folio, en papel.
     *
     * @throws DomainException
     */
    private function validarCanalYFolio(DatosGrabacion $datos): ?string
    {
        return match ($datos->canal) {
            CanalEncuesta::Autorrelleno => throw new DomainException('El autorrelleno no se graba desde aquí: llegará con el portal del ciudadano.'),
            CanalEncuesta::Entrevista => $datos->folio !== null && trim($datos->folio) !== ''
                ? throw new DomainException('Una entrevista no lleva folio.')
                : null,
            CanalEncuesta::Papel => FolioGenerator::normalizar((string) $datos->folio)
                ?? throw new DomainException('Folio no válido: revisa el código de la hoja.'),
        };
    }

    /**
     * Un ítem por pregunta de la versión. Cada pregunta lleva un valor o NS/NC marcado: una sin
     * nada se rechaza, porque puede ser un olvido al grabar y no una pregunta sin contestar
     * (DS-2026-12-11-01; RN-10 se cumple: NS/NC siempre vale). Los códigos que no son de la
     * versión vigente (una hoja impresa con otra versión) no se guardan.
     *
     * @return list<array{encuesta_pregunta_id: int, codigo: string, valor_escala: int|null, valor_opcion: string|null, nsnc: bool}>
     *
     * @throws DomainException
     */
    private function validarRespuestas(EncuestaVersion $version, DatosGrabacion $datos): array
    {
        $items = [];
        $sinMarcar = [];
        foreach ($version->preguntas as $pregunta) {
            $valor = $datos->respuestas[$pregunta->codigo] ?? null;
            $nsnc = in_array($pregunta->codigo, $datos->nsnc, true);

            if ($valor !== null && $valor !== '' && $nsnc) {
                throw new DomainException("«{$pregunta->texto}»: marca un valor o NS/NC, no los dos.");
            }

            $item = ['encuesta_pregunta_id' => $pregunta->id, 'codigo' => $pregunta->codigo, 'valor_escala' => null, 'valor_opcion' => null, 'nsnc' => false];
            if ($nsnc) {
                $item['nsnc'] = true;
            } elseif ($valor === null || $valor === '') {
                $sinMarcar[] = $pregunta->orden;
            } elseif ($pregunta->tipo === TipoPregunta::Escala010) {
                $item['valor_escala'] = $this->valorEscala($pregunta, $valor);
            } else {
                $item['valor_opcion'] = $this->valorOpcion($pregunta, $valor);
            }
            $items[] = $item;
        }

        if ($sinMarcar !== []) {
            throw new DomainException((count($sinMarcar) === 1 ? 'Falta por marcar la pregunta ' : 'Faltan por marcar las preguntas ')
                .implode(', ', $sinMarcar).': marca un valor o NS/NC.');
        }

        return $items;
    }

    /** @throws DomainException */
    private function valorEscala(EncuestaPregunta $pregunta, int|string $valor): int
    {
        if (is_string($valor) && preg_match('/^\d{1,2}$/', $valor) !== 1) {
            throw new DomainException("«{$pregunta->texto}»: el valor tiene que estar entre 0 y 10.");
        }
        $numero = (int) $valor;
        if ($numero < 0 || $numero > 10) {
            throw new DomainException("«{$pregunta->texto}»: el valor tiene que estar entre 0 y 10.");
        }

        return $numero;
    }

    /** @throws DomainException */
    private function valorOpcion(EncuestaPregunta $pregunta, int|string $valor): string
    {
        $validos = $pregunta->tipo === TipoPregunta::SiNo ? self::SI_NO : array_column($pregunta->opciones ?? [], 'valor');
        if (! in_array((string) $valor, $validos, true)) {
            throw new DomainException("«{$pregunta->texto}»: la respuesta no es una de las opciones.");
        }

        return (string) $valor;
    }

    /**
     * Bloquea el folio para que dos grabaciones simultáneas de la misma hoja no prosperen las dos.
     *
     * @throws DomainException
     */
    private function marcarGrabado(Centro $centro, string $codigo): void
    {
        $folio = EncuestaFolio::query()->where('codigo', $codigo)->lockForUpdate()->first();

        if ($folio === null || $folio->centro_id !== $centro->id) {
            throw new DomainException('El folio no es de una hoja impresa en este centro.');
        }
        if ($folio->estado !== EstadoFolio::Pendiente) {
            throw new DomainException($folio->estado === EstadoFolio::Grabado
                ? 'Esta hoja ya está grabada.'
                : 'El folio está anulado: la hoja no se puede grabar.');
        }

        // Por el constructor de consultas: sin eventos de modelo, el cambio no deja rastro (RN-05)
        EncuestaFolio::query()->whereKey($folio->id)->toBase()->update([
            'estado' => EstadoFolio::Grabado->value,
            'periodo_grabacion' => now()->startOfMonth()->toDateString(),
        ]);
    }
}
