<?php

namespace Modules\Comunitaria\Services;

use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;
use Modules\Centro\Services\TipoCentro\ReglasParametrosComunitarios;
use Modules\Comunitaria\Models\EntidadComunitaria;
use Modules\Comunitaria\Models\EspacioComunitario;
use Modules\Comunitaria\Models\VinculoComunitario;

/**
 * Vínculos de un centro con el directorio (paso 4.2, RN-03): uno activo por centro y espacio o
 * entidad, rol del centro solo en espacios, referente adscrito al centro, desplazamiento propio
 * opcional y baja que no deja reuniones ni sesiones futuras huérfanas. Único camino de escritura.
 */
class VinculoService
{
    /** Campos editables. */
    private const CAMPOS = ['rol_centro', 'referente_usuario_id', 'desplazamiento_ida_min', 'desplazamiento_vuelta_min', 'observaciones'];

    /**
     * Crea el vínculo de un centro con un espacio o una entidad activos.
     *
     * @param Centro $centro
     * @param EspacioComunitario|EntidadComunitaria $vinculable
     * @param array<string, mixed> $datos
     * @param User $actor
     *
     * @return VinculoComunitario
     *
     * @throws DomainException
     */
    public function crear(Centro $centro, EspacioComunitario|EntidadComunitaria $vinculable, array $datos, User $actor): VinculoComunitario
    {
        Gate::forUser($actor)->authorize('create', [VinculoComunitario::class, $centro]);

        if (! $vinculable->activo) {
            throw new DomainException('Está dado de baja en el directorio: no admite vínculos nuevos.');
        }

        $existe = VinculoComunitario::activos()->delCentro($centro->id)
            ->where('vinculable_type', $vinculable->getMorphClass())
            ->where('vinculable_id', $vinculable->id)
            ->exists();
        if ($existe) {
            throw new DomainException('El centro ya tiene un vínculo activo con este espacio o entidad.');
        }

        $vinculo = new VinculoComunitario(['centro_id' => $centro->id, 'desde' => $datos['desde'] ?? today()->toDateString(), 'activo' => true]);
        $vinculo->vinculable()->associate($vinculable);
        $this->rellenar($vinculo, $centro, $datos);
        $vinculo->save();

        return $vinculo;
    }

    /**
     * Edita un vínculo activo.
     *
     * @param VinculoComunitario $vinculo
     * @param array<string, mixed> $datos
     * @param User $actor
     *
     * @return VinculoComunitario
     *
     * @throws DomainException
     */
    public function actualizar(VinculoComunitario $vinculo, array $datos, User $actor): VinculoComunitario
    {
        Gate::forUser($actor)->authorize('update', $vinculo);

        $this->rellenar($vinculo, $vinculo->centro, $datos);
        $vinculo->save();

        return $vinculo;
    }

    /**
     * Da de baja el vínculo. Si tiene reuniones o sesiones futuras programadas, no deja: las
     * devuelve en la excepción para que se cancelen antes (§2.4).
     *
     * @param VinculoComunitario $vinculo
     * @param string $motivo
     * @param User $actor
     *
     * @return void
     *
     * @throws VinculoConProgramacion|DomainException
     */
    public function darDeBaja(VinculoComunitario $vinculo, string $motivo, User $actor): void
    {
        Gate::forUser($actor)->authorize('darDeBaja', $vinculo);

        if (trim($motivo) === '') {
            throw new DomainException('El motivo es obligatorio.');
        }

        $pendientes = $this->programacionFutura($vinculo);
        if ($pendientes->isNotEmpty()) {
            throw new VinculoConProgramacion($pendientes);
        }

        DB::transaction(fn () => $vinculo->update(['activo' => false, 'hasta' => today()->toDateString(), 'motivo_baja' => trim($motivo)]));
    }

    /**
     * Eventos futuros programados de reuniones o sesiones de actividades que usan el vínculo.
     *
     * @param VinculoComunitario $vinculo
     *
     * @return Collection<int, EventoAgenda>
     */
    public function programacionFutura(VinculoComunitario $vinculo): Collection
    {
        return EventoAgenda::query()
            ->where('estado', EstadoEvento::Programado->value)
            ->where('fecha', '>=', today()->toDateString())
            ->where(fn ($q) => $q
                ->whereHas('reunionComunitaria', fn ($r) => $r->where('vinculo_comunitario_id', $vinculo->id))
                ->orWhereHas('sesionActividadComunitaria.actividad.vinculos', fn ($v) => $v->whereKey($vinculo->id)))
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get();
    }

    /**
     * Desplazamiento por defecto de una reunión o sesión con el vínculo: el suyo si lo tiene; si
     * no, el del centro (RN-07).
     *
     * @param VinculoComunitario $vinculo
     *
     * @return array{ida: int, vuelta: int}
     */
    public function desplazamientoPorDefecto(VinculoComunitario $vinculo): array
    {
        $centro = $vinculo->centro;
        $config = app(ConfiguracionEfectivaCentro::class);

        return [
            'ida' => $vinculo->desplazamiento_ida_min ?? $config->desplazamientoIdaDefecto($centro),
            'vuelta' => $vinculo->desplazamiento_vuelta_min ?? $config->desplazamientoVueltaDefecto($centro),
        ];
    }

    /**
     * Rellena y valida los campos editables.
     *
     * @param VinculoComunitario $vinculo
     * @param Centro $centro
     * @param array<string, mixed> $datos
     *
     * @return void
     *
     * @throws DomainException
     */
    private function rellenar(VinculoComunitario $vinculo, Centro $centro, array $datos): void
    {
        $vinculo->fill(array_intersect_key($datos, array_flip(self::CAMPOS)));

        if (filled($vinculo->rol_centro) && ! $vinculo->esDeEspacio()) {
            throw new DomainException('El rol del centro solo se indica en los vínculos con espacios comunitarios.');
        }

        if ($vinculo->referente_usuario_id !== null) {
            $referente = User::find($vinculo->referente_usuario_id);
            if ($referente === null || ! app(CentroDeUsuario::class)->adscritoA($referente, $centro)) {
                throw new DomainException('El profesional referente tiene que estar adscrito al centro.');
            }
        }

        ReglasParametrosComunitarios::exigirDesplazamiento(
            $centro,
            $vinculo->desplazamiento_ida_min === null ? null : (int) $vinculo->desplazamiento_ida_min,
            $vinculo->desplazamiento_vuelta_min === null ? null : (int) $vinculo->desplazamiento_vuelta_min,
        );
    }
}
