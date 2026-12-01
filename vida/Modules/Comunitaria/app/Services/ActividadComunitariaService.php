<?php

namespace Modules\Comunitaria\Services;

use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Modules\Centro\Models\Centro;
use Modules\Comunitaria\Data\DatosEventoComunitario;
use Modules\Comunitaria\Data\ResultadoAgenda;
use Modules\Comunitaria\Enums\EstadoActividadComunitaria;
use Modules\Comunitaria\Enums\EstadoSesionComunitaria;
use Modules\Comunitaria\Models\ActividadComunitaria;
use Modules\Comunitaria\Models\ReunionComunitaria;
use Modules\Comunitaria\Models\SesionActividadComunitaria;
use Modules\Comunitaria\Models\VinculoComunitario;

/**
 * Actividades comunitarias y sus sesiones (paso 4.4). La actividad nace acordada; con su primera
 * sesión pasa a programada; cada sesión es un evento de la agenda dinamizadora (tipo
 * `sesion_actividad`) y se cierra con el recuento por sexo (RN-09, RN-12). Único camino que
 * escribe actividades y sesiones; lo que toca agenda va en transacción.
 */
class ActividadComunitariaService
{
    /** Tipo de evento de las sesiones de actividad (catálogo `tipo_evento_agenda`). */
    public const TIPO_SESION = 'sesion_actividad';

    /** Cómo se nombra en los avisos. */
    private const QUE_ES = 'la sesión de actividad comunitaria';

    /**
     * @param AgendaDinamizadoraService $agenda
     * @param VinculoService $vinculos
     */
    public function __construct(
        private readonly AgendaDinamizadoraService $agenda,
        private readonly VinculoService $vinculos,
    ) {}

    /**
     * Crea una actividad acordada (sin sesiones ni agenda).
     *
     * @param Centro $centro
     * @param array<string, mixed> $datos titulo, tipo_actividad, tematica_principal, tematicas_secundarias[], publicos[], descripcion, reunion_origen_id, vinculo_ids[]
     * @param User $actor
     *
     * @return ActividadComunitaria
     *
     * @throws DomainException
     */
    public function crear(Centro $centro, array $datos, User $actor): ActividadComunitaria
    {
        Gate::forUser($actor)->authorize('create', [ActividadComunitaria::class, $centro]);
        [$campos, $tematicas, $publicos, $vinculoIds] = $this->validar($centro, $datos);

        return DB::transaction(function () use ($centro, $campos, $tematicas, $publicos, $vinculoIds, $actor): ActividadComunitaria {
            $actividad = new ActividadComunitaria;
            $actividad->fill($campos);
            $actividad->fill(['centro_id' => $centro->id, 'estado' => EstadoActividadComunitaria::Acordada, 'creada_por_id' => $actor->id]);
            $actividad->save();
            $actividad->sincronizarClasificacion($tematicas, $publicos);
            $actividad->vinculos()->sync($vinculoIds);

            return $actividad;
        });
    }

    /**
     * Cambia los datos de una actividad acordada o programada.
     *
     * @param ActividadComunitaria $actividad
     * @param array<string, mixed> $datos
     * @param User $actor
     *
     * @return ActividadComunitaria
     *
     * @throws DomainException
     */
    public function actualizar(ActividadComunitaria $actividad, array $datos, User $actor): ActividadComunitaria
    {
        Gate::forUser($actor)->authorize('update', $actividad);
        $this->exigirAbierta($actividad);
        [$campos, $tematicas, $publicos, $vinculoIds] = $this->validar($actividad->centro, $datos);

        DB::transaction(function () use ($actividad, $campos, $tematicas, $publicos, $vinculoIds): void {
            $actividad->update($campos);
            $actividad->sincronizarClasificacion($tematicas, $publicos);
            $actividad->vinculos()->sync($vinculoIds);
        });

        return $actividad;
    }

    /**
     * Borra una actividad acordada sin sesiones (la única que se borra, RN-13).
     *
     * @param ActividadComunitaria $actividad
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function borrar(ActividadComunitaria $actividad, User $actor): void
    {
        Gate::forUser($actor)->authorize('update', $actividad);

        if ($actividad->estado !== EstadoActividadComunitaria::Acordada || $actividad->sesiones()->exists()) {
            throw new DomainException('Solo se puede borrar una actividad acordada que no tenga sesiones: las demás se cancelan.');
        }

        DB::transaction(function () use ($actividad): void {
            $actividad->vinculos()->detach();
            $actividad->delete();
        });
    }

    /**
     * Profesionales que se proponen para una sesión nueva: los de la última sesión.
     *
     * @param ActividadComunitaria $actividad
     *
     * @return list<int>
     */
    public function profesionalesPropuestos(ActividadComunitaria $actividad): array
    {
        $ultima = $actividad->sesiones()->reorder()->orderByDesc('id')->first();

        return $ultima === null ? [] : $ultima->evento->profesionales()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Añade una sesión: crea su evento dinamizador y bloquea la agenda de sus profesionales; la
     * actividad acordada pasa a programada.
     *
     * @param ActividadComunitaria $actividad
     * @param DatosEventoComunitario $datos El tipo de evento se fija a `sesion_actividad`.
     * @param User $actor
     *
     * @return ResultadoAgenda<SesionActividadComunitaria>
     *
     * @throws DomainException
     */
    public function anadirSesion(ActividadComunitaria $actividad, DatosEventoComunitario $datos, User $actor): ResultadoAgenda
    {
        Gate::forUser($actor)->authorize('update', $actividad);
        $this->exigirAbierta($actividad);
        $datos = $this->conTipoSesion($datos);
        $vinculo = $this->vinculoPrincipal($actividad);
        $evento = $this->agenda->construir($actividad->centro, $datos, $actividad->titulo, $this->vinculos->desplazamientoPorDefecto($vinculo), $vinculo->vinculable->direccion, $actor);

        return DB::transaction(function () use ($actividad, $datos, $evento): ResultadoAgenda {
            $conflictos = $this->agenda->crear($evento, $datos->profesionalIds, self::QUE_ES);
            $sesion = SesionActividadComunitaria::create([
                'actividad_comunitaria_id' => $actividad->id,
                'evento_agenda_id' => $evento->id,
                'estado' => EstadoSesionComunitaria::Programada,
            ]);

            if ($actividad->estado === EstadoActividadComunitaria::Acordada) {
                $actividad->update(['estado' => EstadoActividadComunitaria::Programada]);
            }

            return new ResultadoAgenda($sesion, $evento, $conflictos);
        });
    }

    /**
     * Cambia una sesión programada.
     *
     * @param SesionActividadComunitaria $sesion
     * @param DatosEventoComunitario $datos
     * @param User $actor
     *
     * @return ResultadoAgenda<SesionActividadComunitaria>
     *
     * @throws DomainException
     */
    public function modificarSesion(SesionActividadComunitaria $sesion, DatosEventoComunitario $datos, User $actor): ResultadoAgenda
    {
        $actividad = $sesion->actividad;
        Gate::forUser($actor)->authorize('update', $actividad);
        $this->exigirSesionProgramada($sesion);
        $datos = $this->conTipoSesion($datos);
        $vinculo = $this->vinculoPrincipal($actividad);

        return DB::transaction(function () use ($sesion, $actividad, $datos, $vinculo): ResultadoAgenda {
            $evento = $sesion->evento()->lockForUpdate()->firstOrFail();
            $conflictos = $this->agenda->modificar($evento, $actividad->centro, $datos, $actividad->titulo, $this->vinculos->desplazamientoPorDefecto($vinculo), $vinculo->vinculable->direccion, self::QUE_ES);

            return new ResultadoAgenda($sesion, $evento, $conflictos);
        });
    }

    /**
     * Cancela una sesión programada con motivo; si era la última no cancelada, la actividad
     * vuelve a acordada.
     *
     * @param SesionActividadComunitaria $sesion
     * @param string $motivo
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function cancelarSesion(SesionActividadComunitaria $sesion, string $motivo, User $actor): void
    {
        $actividad = $sesion->actividad;
        Gate::forUser($actor)->authorize('update', $actividad);
        $this->exigirSesionProgramada($sesion);
        $this->exigirMotivo($motivo);

        DB::transaction(function () use ($sesion, $actividad, $motivo): void {
            $this->agenda->cancelar($sesion->evento, trim($motivo), self::QUE_ES);
            $sesion->update(['estado' => EstadoSesionComunitaria::Cancelada, 'motivo_cancelacion' => trim($motivo)]);

            $quedan = $actividad->sesiones()->where('estado', '!=', EstadoSesionComunitaria::Cancelada->value)->exists();
            if (! $quedan && $actividad->estado === EstadoActividadComunitaria::Programada) {
                $actividad->update(['estado' => EstadoActividadComunitaria::Acordada]);
            }
        });
    }

    /**
     * Cierra una sesión con el recuento de asistentes: las tres cifras, enteras y no negativas
     * (pueden ser 0). El evento pasa a celebrado.
     *
     * @param SesionActividadComunitaria $sesion
     * @param int|null $hombres
     * @param int|null $mujeres
     * @param int|null $otros Otro / no consta.
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function cerrarSesion(SesionActividadComunitaria $sesion, ?int $hombres, ?int $mujeres, ?int $otros, User $actor): void
    {
        Gate::forUser($actor)->authorize('cerrarSesion', [ActividadComunitaria::class, $sesion]);
        $this->exigirSesionProgramada($sesion);
        $this->validarRecuento($hombres, $mujeres, $otros);

        DB::transaction(function () use ($sesion, $hombres, $mujeres, $otros, $actor): void {
            $this->agenda->marcarCelebrado($sesion->evento);
            $sesion->update([
                'estado' => EstadoSesionComunitaria::Realizada,
                'asistentes_hombres' => $hombres, 'asistentes_mujeres' => $mujeres, 'asistentes_otros' => $otros,
                'cerrada_por_id' => $actor->id, 'cerrada_en' => now(),
            ]);
        });
    }

    /**
     * Corrige el recuento de una sesión realizada (auditado y versionado).
     *
     * @param SesionActividadComunitaria $sesion
     * @param int|null $hombres
     * @param int|null $mujeres
     * @param int|null $otros
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function corregirRecuento(SesionActividadComunitaria $sesion, ?int $hombres, ?int $mujeres, ?int $otros, User $actor): void
    {
        Gate::forUser($actor)->authorize('cerrarSesion', [ActividadComunitaria::class, $sesion]);
        if ($sesion->estado !== EstadoSesionComunitaria::Realizada) {
            throw new DomainException('Solo se corrige el recuento de una sesión realizada.');
        }
        $this->validarRecuento($hombres, $mujeres, $otros);

        $sesion->update(['asistentes_hombres' => $hombres, 'asistentes_mujeres' => $mujeres, 'asistentes_otros' => $otros]);
    }

    /**
     * Marca la actividad realizada: sin sesiones programadas pendientes y al menos una realizada.
     *
     * @param ActividadComunitaria $actividad
     * @param string|null $valoracion
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function marcarRealizada(ActividadComunitaria $actividad, ?string $valoracion, User $actor): void
    {
        Gate::forUser($actor)->authorize('update', $actividad);
        $this->exigirAbierta($actividad);

        if ($actividad->sesiones()->where('estado', EstadoSesionComunitaria::Programada->value)->exists()) {
            throw new DomainException('Quedan sesiones programadas: ciérralas o cancélalas antes.');
        }
        if (! $actividad->sesiones()->where('estado', EstadoSesionComunitaria::Realizada->value)->exists()) {
            throw new DomainException('La actividad necesita al menos una sesión realizada.');
        }

        $actividad->update(['estado' => EstadoActividadComunitaria::Realizada, 'valoracion' => $valoracion]);
    }

    /**
     * Cancela la actividad con motivo: cancela sus sesiones programadas (libera y avisa); las
     * realizadas no cambian.
     *
     * @param ActividadComunitaria $actividad
     * @param string $motivo
     * @param User $actor
     *
     * @return void
     *
     * @throws DomainException
     */
    public function cancelar(ActividadComunitaria $actividad, string $motivo, User $actor): void
    {
        Gate::forUser($actor)->authorize('update', $actividad);
        $this->exigirAbierta($actividad);
        $this->exigirMotivo($motivo);

        DB::transaction(function () use ($actividad, $motivo): void {
            foreach ($actividad->sesiones()->where('estado', EstadoSesionComunitaria::Programada->value)->get() as $sesion) {
                $this->agenda->cancelar($sesion->evento, trim($motivo), self::QUE_ES);
                $sesion->update(['estado' => EstadoSesionComunitaria::Cancelada, 'motivo_cancelacion' => trim($motivo)]);
            }

            $actividad->update(['estado' => EstadoActividadComunitaria::Cancelada, 'motivo_cancelacion' => trim($motivo)]);
        });
    }

    /**
     * Valida los datos de la actividad y devuelve campos, temáticas, públicos y vínculos.
     *
     * @param Centro $centro
     * @param array<string, mixed> $datos
     *
     * @return array{0: array<string, mixed>, 1: list<string>, 2: list<string>, 3: list<int>}
     *
     * @throws DomainException
     */
    private function validar(Centro $centro, array $datos): array
    {
        foreach (['titulo' => 'el título', 'tipo_actividad' => 'el tipo', 'tematica_principal' => 'la temática principal'] as $campo => $nombre) {
            if (blank($datos[$campo] ?? null)) {
                throw new DomainException("Falta {$nombre} de la actividad.");
            }
        }

        $publicos = array_values(array_filter((array) ($datos['publicos'] ?? []), 'filled'));
        if ($publicos === []) {
            throw new DomainException('Indica al menos un público objetivo.');
        }

        $vinculoIds = array_values(array_unique(array_map('intval', (array) ($datos['vinculo_ids'] ?? []))));
        if ($vinculoIds === []) {
            throw new DomainException('La actividad se organiza con al menos un espacio o entidad vinculado.');
        }
        $validos = VinculoComunitario::activos()->delCentro($centro->id)->whereIn('id', $vinculoIds)->count();
        if ($validos !== count($vinculoIds)) {
            throw new DomainException('Solo se puede organizar con vínculos activos del propio centro (RN-03).');
        }

        $reunionId = filled($datos['reunion_origen_id'] ?? null) ? (int) $datos['reunion_origen_id'] : null;
        if ($reunionId !== null && ReunionComunitaria::whereKey($reunionId)->first()?->evento?->centro_id !== $centro->id) {
            throw new DomainException('La reunión de origen tiene que ser del mismo centro.');
        }

        $campos = [
            'titulo' => trim((string) $datos['titulo']),
            'tipo_actividad' => (string) $datos['tipo_actividad'],
            'tematica_principal' => (string) $datos['tematica_principal'],
            'descripcion' => $datos['descripcion'] ?? null,
            'reunion_origen_id' => $reunionId,
        ];
        $tematicas = array_values(array_diff(array_filter((array) ($datos['tematicas_secundarias'] ?? []), 'filled'), [$campos['tematica_principal']]));

        return [$campos, $tematicas, $publicos, $vinculoIds];
    }

    /**
     * Vínculo del que salen el desplazamiento y la dirección por defecto de las sesiones: el
     * primero con el que se organiza.
     *
     * @param ActividadComunitaria $actividad
     *
     * @return VinculoComunitario
     */
    private function vinculoPrincipal(ActividadComunitaria $actividad): VinculoComunitario
    {
        return $actividad->vinculos()->orderBy('vinculos_comunitarios.id')->firstOrFail();
    }

    /**
     * Los mismos datos con el tipo de evento de las sesiones.
     *
     * @param DatosEventoComunitario $datos
     *
     * @return DatosEventoComunitario
     */
    private function conTipoSesion(DatosEventoComunitario $datos): DatosEventoComunitario
    {
        return new DatosEventoComunitario(self::TIPO_SESION, $datos->fecha, $datos->horaInicio, $datos->horaFin, $datos->modalidad, $datos->profesionalIds, $datos->titulo, $datos->ubicacionExterna, $datos->salaId, $datos->desplazamientoIda, $datos->desplazamientoVuelta);
    }

    /**
     * Exige una actividad acordada o programada.
     *
     * @param ActividadComunitaria $actividad
     *
     * @return void
     *
     * @throws DomainException
     */
    private function exigirAbierta(ActividadComunitaria $actividad): void
    {
        if (in_array($actividad->estado, [EstadoActividadComunitaria::Realizada, EstadoActividadComunitaria::Cancelada], true)) {
            throw new DomainException('La actividad ya está realizada o cancelada.');
        }
    }

    /**
     * Exige una sesión programada.
     *
     * @param SesionActividadComunitaria $sesion
     *
     * @return void
     *
     * @throws DomainException
     */
    private function exigirSesionProgramada(SesionActividadComunitaria $sesion): void
    {
        if ($sesion->estado !== EstadoSesionComunitaria::Programada) {
            throw new DomainException('La sesión ya está realizada o cancelada.');
        }
    }

    /**
     * Exige las tres cifras del recuento, no negativas.
     *
     * @param int|null $hombres
     * @param int|null $mujeres
     * @param int|null $otros
     *
     * @return void
     *
     * @throws DomainException
     */
    private function validarRecuento(?int $hombres, ?int $mujeres, ?int $otros): void
    {
        foreach ([$hombres, $mujeres, $otros] as $cifra) {
            if ($cifra === null || $cifra < 0) {
                throw new DomainException('Indica cuántos hombres, mujeres y otro / no consta asistieron (pueden ser 0, no negativos).');
            }
        }
    }

    /**
     * Exige un motivo no vacío.
     *
     * @param string $motivo
     *
     * @return void
     *
     * @throws DomainException
     */
    private function exigirMotivo(string $motivo): void
    {
        if (trim($motivo) === '') {
            throw new DomainException('El motivo es obligatorio.');
        }
    }
}
