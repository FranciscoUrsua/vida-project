<?php

namespace Modules\Ciudadania\Services;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\PresentacionPersona;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TipoRelacion;

/**
 * Escrituras de las relaciones entre personas: alta, cambio de observaciones y cierre.
 *
 * Quien llama ya ha autorizado la operación sobre el titular (`CiudadanoPolicy::editarRelaciones`).
 * El servicio guarda las reglas del dominio que no dependen de la pantalla: tipo activo, sin
 * duplicados vigentes y, sobre todo, la restricción de colectivos protegidos (CLAUDE.md §3):
 * con una persona protegida que el usuario no puede ver no se crea, edita ni cierra ninguna
 * relación, aunque la llamada llegue directa sin pasar por el buscador.
 *
 * El registro recíproco lo crea y lo cierra el propio modelo `CiudadanoRelacion`.
 */
class RelacionCiudadanoService
{
    /**
     * Si el usuario puede ver a la persona con id dado (que puede ser de otra UO).
     *
     * @param User $usuario Usuario que actúa.
     * @param int $ciudadanoId Persona relacionada.
     *
     * @return bool
     */
    public function personaVisible(User $usuario, int $ciudadanoId): bool
    {
        // Sin AmbitoUoScope: la persona relacionada puede pertenecer a cualquier UO
        $persona = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($ciudadanoId);

        return $persona !== null && PresentacionPersona::visible($persona, $usuario);
    }

    /**
     * Crea una relación vigente del titular con otra persona.
     *
     * @param User $usuario Usuario que actúa.
     * @param Ciudadano $titular Titular de la relación (ya autorizado).
     * @param int $relacionadoId Persona relacionada.
     * @param string $tipo Slug del tipo de relación.
     * @param string $fechaInicio Fecha de inicio (Y-m-d).
     * @param string|null $observaciones Observaciones libres.
     *
     * @return CiudadanoRelacion
     *
     * @throws AuthorizationException Si la persona relacionada es un colectivo protegido que no puede ver.
     * @throws DomainException Si el tipo no está activo o ya hay una relación vigente de ese tipo.
     */
    public function crear(User $usuario, Ciudadano $titular, int $relacionadoId, string $tipo, string $fechaInicio, ?string $observaciones): CiudadanoRelacion
    {
        if ($relacionadoId === $titular->id || ! $this->personaVisible($usuario, $relacionadoId)) {
            throw new AuthorizationException('No puedes relacionar a esta persona.');
        }

        if (! TipoRelacion::activos()->where('slug', $tipo)->exists()) {
            throw new DomainException('El tipo de relación seleccionado no está activo.');
        }

        $duplicada = CiudadanoRelacion::where('ciudadano_id', $titular->id)
            ->where('ciudadano_relacionado_id', $relacionadoId)
            ->where('tipo_relacion', $tipo)
            ->whereNull('fecha_fin')
            ->exists();

        if ($duplicada) {
            throw new DomainException('Ya existe una relación activa de ese tipo con esta persona.');
        }

        return CiudadanoRelacion::create([
            'ciudadano_id' => $titular->id,
            'ciudadano_relacionado_id' => $relacionadoId,
            'tipo_relacion' => $tipo,
            'fecha_inicio' => $fechaInicio,
            'observaciones' => $observaciones ?: null,
        ]);
    }

    /**
     * Cambia las observaciones de una relación del titular (lo único editable de una relación).
     *
     * @param User $usuario Usuario que actúa.
     * @param CiudadanoRelacion $relacion Relación del titular.
     * @param string|null $observaciones Observaciones nuevas.
     *
     * @return void
     *
     * @throws AuthorizationException Si la persona relacionada es un colectivo protegido que no puede ver.
     */
    public function actualizarObservaciones(User $usuario, CiudadanoRelacion $relacion, ?string $observaciones): void
    {
        $this->exigirVisible($usuario, $relacion);

        $relacion->update(['observaciones' => $observaciones ?: null]);
    }

    /**
     * Cierra una relación vigente con fecha de hoy (el modelo cierra también la recíproca).
     *
     * @param User $usuario Usuario que actúa.
     * @param CiudadanoRelacion $relacion Relación vigente del titular.
     *
     * @return void
     *
     * @throws AuthorizationException Si la persona relacionada es un colectivo protegido que no puede ver.
     */
    public function cerrar(User $usuario, CiudadanoRelacion $relacion): void
    {
        $this->exigirVisible($usuario, $relacion);

        $relacion->update(['fecha_fin' => today()->toDateString()]);
    }

    /**
     * Rechaza la acción sobre una relación con una persona protegida que el usuario no puede ver.
     *
     * @param User $usuario Usuario que actúa.
     * @param CiudadanoRelacion $relacion Relación del titular.
     *
     * @return void
     *
     * @throws AuthorizationException
     */
    private function exigirVisible(User $usuario, CiudadanoRelacion $relacion): void
    {
        if (! $this->personaVisible($usuario, $relacion->ciudadano_relacionado_id)) {
            throw new AuthorizationException('No puedes modificar esta relación.');
        }
    }
}
