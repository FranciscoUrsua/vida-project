<?php

namespace Modules\Comunitaria\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Comunitaria\Data\DatosEventoComunitario;
use Modules\Comunitaria\Data\PreparacionReunion;
use Modules\Comunitaria\Data\ResultadoAgenda;
use Modules\Comunitaria\Models\ContactoComunitario;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;

/**
 * Reuniones comunitarias (paso 4.3): programar, previsualizar, cambiar, cancelar y cerrar. Cada
 * reunión es un evento de la agenda dinamizadora enlazado a un vínculo activo del centro; la
 * reunión, el evento, los convocados y el bloqueo se guardan juntos o no se guarda nada. Único
 * camino que escribe reuniones.
 */
class ReunionComunitariaService
{
    /** Cómo se nombra en los avisos. */
    private const QUE_ES = 'la reunión comunitaria';

    /**
     * @param AgendaDinamizadoraService $agenda
     * @param VinculoService $vinculos
     */
    public function __construct(
        private readonly AgendaDinamizadoraService $agenda,
        private readonly VinculoService $vinculos,
    ) {}

    /**
     * Programa una reunión y bloquea la agenda de sus convocados (RN-05, RN-07, RN-08).
     *
     * @param VinculoComunitario $vinculo
     * @param DatosEventoComunitario $datos
     * @param User $actor
     * @param PreparacionReunion|null $preparacion Objetivos y orden del día (opcionales).
     *
     * @return ResultadoAgenda<ReunionComunitaria> Con las citas afectadas por convocado.
     *
     * @throws DomainException
     */
    public function programar(VinculoComunitario $vinculo, DatosEventoComunitario $datos, User $actor, ?PreparacionReunion $preparacion = null): ResultadoAgenda
    {
        $evento = $this->construir($vinculo, $datos, $actor);

        return DB::transaction(function () use ($vinculo, $datos, $evento, $preparacion): ResultadoAgenda {
            $conflictos = $this->agenda->crear($evento, $datos->profesionalIds, self::QUE_ES);
            $reunion = ReunionComunitaria::create(['evento_agenda_id' => $evento->id, 'vinculo_comunitario_id' => $vinculo->id]
                + ($preparacion?->atributos() ?? []));

            return new ResultadoAgenda($reunion, $evento, $conflictos);
        });
    }

    /**
     * Calcula, sin guardar, las citas confirmadas de cada convocado que caerían en la franja.
     *
     * @param VinculoComunitario $vinculo
     * @param DatosEventoComunitario $datos
     * @param User $actor
     *
     * @return array<int, Collection<int, Cita>>
     *
     * @throws DomainException
     */
    public function previsualizar(VinculoComunitario $vinculo, DatosEventoComunitario $datos, User $actor): array
    {
        return $this->agenda->citasAfectadas($this->construir($vinculo, $datos, $actor), $datos->profesionalIds);
    }

    /**
     * Cambia una reunión programada: fecha, hora, lugar, desplazamiento, convocados y, si se
     * pasa, la preparación (objetivos y orden del día). Celebrada o cancelada, nada cambia.
     *
     * @param ReunionComunitaria $reunion
     * @param DatosEventoComunitario $datos
     * @param User $actor
     * @param PreparacionReunion|null $preparacion Null deja la preparación como está.
     *
     * @return ResultadoAgenda<ReunionComunitaria>
     *
     * @throws DomainException
     */
    public function modificar(ReunionComunitaria $reunion, DatosEventoComunitario $datos, User $actor, ?PreparacionReunion $preparacion = null): ResultadoAgenda
    {
        Gate::forUser($actor)->authorize('update', $reunion);
        $this->exigirTipoReunion($datos);
        $vinculo = $reunion->vinculo;

        return DB::transaction(function () use ($reunion, $datos, $vinculo, $preparacion): ResultadoAgenda {
            $evento = $reunion->evento()->lockForUpdate()->firstOrFail();
            // La agenda rechaza el evento que no está programado: la preparación tampoco cambia
            $conflictos = $this->agenda->modificar($evento, $vinculo->centro, $datos, $this->titulo($vinculo), $this->vinculos->desplazamientoPorDefecto($vinculo), $vinculo->vinculable->direccion, self::QUE_ES);
            if ($preparacion !== null) {
                $reunion->update($preparacion->atributos());
            }

            return new ResultadoAgenda($reunion, $evento, $conflictos);
        });
    }

    /**
     * Cancela una reunión programada con motivo: libera la agenda y avisa.
     *
     * @param ReunionComunitaria $reunion
     * @param string $motivo
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function cancelar(ReunionComunitaria $reunion, string $motivo, User $actor): void
    {
        Gate::forUser($actor)->authorize('cancelar', $reunion);
        if (trim($motivo) === '') {
            throw new DomainException('El motivo es obligatorio para cancelar.');
        }

        DB::transaction(function () use ($reunion, $motivo, $actor): void {
            $this->agenda->cancelar($reunion->evento, trim($motivo), self::QUE_ES);
            $reunion->update(['motivo_cancelacion' => trim($motivo), 'cancelada_por_id' => $actor->id, 'cancelada_en' => now()]);
        });
    }

    /**
     * Marca la reunión como celebrada con notas, acuerdos, acta y contactos asistentes (RN-12).
     *
     * @param ReunionComunitaria $reunion
     * @param string|null $notas Sin datos de ciudadanos (RN-14).
     * @param string|null $acuerdos
     * @param list<int> $contactoIds Contactos del espacio o la entidad.
     * @param User $actor
     * @param string|null $acta Sin datos de ciudadanos (RN-14).
     *
     * @return void
     *
     * @throws DomainException
     */
    public function cerrar(ReunionComunitaria $reunion, ?string $notas, ?string $acuerdos, array $contactoIds, User $actor, ?string $acta = null): void
    {
        Gate::forUser($actor)->authorize('cerrar', $reunion);

        DB::transaction(function () use ($reunion, $notas, $acuerdos, $contactoIds, $actor, $acta): void {
            $this->agenda->marcarCelebrado($reunion->evento);
            $reunion->update(['notas' => $notas, 'acuerdos' => $acuerdos, 'acta' => $acta, 'cerrada_por_id' => $actor->id, 'cerrada_en' => now()]);
            $reunion->contactosAsistentes()->sync($this->contactosDelVinculable($reunion, $contactoIds));
        });
    }

    /**
     * Corrige el cierre de una reunión celebrada; cada cambio queda auditado y versionado.
     *
     * @param ReunionComunitaria $reunion
     * @param string|null $notas
     * @param string|null $acuerdos
     * @param list<int> $contactoIds
     * @param User $actor
     * @param string|null $acta Sustituye al acta guardada (null la deja vacía, como notas y acuerdos).
     *
     * @return void
     *
     * @throws DomainException Si no está celebrada.
     */
    public function corregirCierre(ReunionComunitaria $reunion, ?string $notas, ?string $acuerdos, array $contactoIds, User $actor, ?string $acta = null): void
    {
        Gate::forUser($actor)->authorize('cerrar', $reunion);
        if ($reunion->cerrada_en === null) {
            throw new DomainException('La reunión aún no está cerrada.');
        }

        DB::transaction(function () use ($reunion, $notas, $acuerdos, $contactoIds, $acta): void {
            $reunion->update(['notas' => $notas, 'acuerdos' => $acuerdos, 'acta' => $acta]);
            $reunion->contactosAsistentes()->sync($this->contactosDelVinculable($reunion, $contactoIds));
        });
    }

    /**
     * Valida y construye el evento de una reunión nueva (también para previsualizar).
     *
     * @param VinculoComunitario $vinculo
     * @param DatosEventoComunitario $datos
     * @param User $actor
     *
     * @return EventoAgenda
     *
     * @throws DomainException
     */
    private function construir(VinculoComunitario $vinculo, DatosEventoComunitario $datos, User $actor): EventoAgenda
    {
        Gate::forUser($actor)->authorize('programar', [ReunionComunitaria::class, $vinculo->centro]);

        if (! $vinculo->activo) {
            throw new DomainException('El vínculo no está activo: las reuniones solo enlazan vínculos activos del centro (RN-03).');
        }
        $this->exigirTipoReunion($datos);

        return $this->agenda->construir($vinculo->centro, $datos, $this->titulo($vinculo), $this->vinculos->desplazamientoPorDefecto($vinculo), $vinculo->vinculable->direccion, $actor);
    }

    /**
     * Las sesiones de actividad tienen su propio tipo: una reunión no puede usarlo.
     *
     * @param DatosEventoComunitario $datos
     *
     * @return void
     *
     * @throws DomainException
     */
    private function exigirTipoReunion(DatosEventoComunitario $datos): void
    {
        if ($datos->tipoEvento === ActividadComunitariaService::TIPO_SESION) {
            throw new DomainException('Elige un tipo de reunión comunitaria.');
        }
    }

    /**
     * Título por defecto de la reunión.
     *
     * @param VinculoComunitario $vinculo
     *
     * @return string
     */
    private function titulo(VinculoComunitario $vinculo): string
    {
        return 'Reunión: '.$vinculo->vinculable->nombre;
    }

    /**
     * Ids de contactos que son del espacio o la entidad de la reunión.
     *
     * @param ReunionComunitaria $reunion
     * @param list<int> $contactoIds
     *
     * @return list<int>
     *
     * @throws DomainException Si alguno es de otro espacio o entidad.
     */
    private function contactosDelVinculable(ReunionComunitaria $reunion, array $contactoIds): array
    {
        $vinculo = $reunion->vinculo;
        $validos = ContactoComunitario::where('contactable_type', $vinculo->vinculable_type)
            ->where('contactable_id', $vinculo->vinculable_id)
            ->whereIn('id', $contactoIds)
            ->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (count($validos) !== count(array_unique($contactoIds))) {
            throw new DomainException('Los contactos asistentes tienen que ser del espacio o la entidad de la reunión.');
        }

        return $validos;
    }
}
