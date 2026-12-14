<?php

namespace Modules\Ciudadania\Services;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\PresentacionPersona;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use LogicException;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Models\UnidadConvivenciaMiembro;

/**
 * Escrituras de la unidad de convivencia: constituirla, añadir y dar de baja miembros y
 * verificar su residencia.
 *
 * Quien llama ya ha autorizado la operación (`CiudadanoPolicy::gestionarUnidadConvivencia` con su
 * superficie: `update` en la Historia Social, `gestionarConvivencia` en la ficha y el alta; y RN-15). El servicio
 * guarda las reglas del dominio: una sola UC vigente por titular, el miembro pertenece a la UC
 * sobre la que se actúa y la restricción de colectivos protegidos (CLAUDE.md §3): de un
 * conviviente protegido que el usuario no puede ver solo se sabe que forma parte de la UC; no
 * se le añade, da de baja ni verifica.
 */
class UnidadConvivenciaService
{
    /**
     * Si el usuario puede ver a la persona con id dado (que puede ser de otra UO).
     *
     * @param int $ciudadanoId Persona conviviente.
     */
    public function personaVisible(User $usuario, int $ciudadanoId): bool
    {
        // Sin AmbitoUoScope: un conviviente puede ser de otra UO
        $persona = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)->find($ciudadanoId);

        return $persona !== null && PresentacionPersona::visible($persona, $usuario);
    }

    /**
     * Constituye la UC con el domicilio del titular y lo añade como primer miembro.
     *
     * @param Ciudadano $titular Titular (ya autorizado).
     *
     * @throws DomainException Si el titular ya tiene una UC vigente.
     */
    public function crear(Ciudadano $titular): UnidadConvivencia
    {
        if ($titular->unidadesConvivenciaActivas()->exists()) {
            throw new DomainException('Esta persona ya tiene una unidad de convivencia vigente.');
        }

        $uc = UnidadConvivencia::create([
            'domicilio' => $titular->direccion_texto,
            'latitud' => $titular->coordenadas_lat,
            'longitud' => $titular->coordenadas_lng,
            'fecha_constitucion' => now()->toDateString(),
        ]);

        $uc->agregarMiembro($titular->id, fuente: 'manual');

        return $uc;
    }

    /**
     * Añade una persona como miembro activo de la UC.
     *
     * @param UnidadConvivencia $uc Unidad vigente.
     * @param int $ciudadanoId Persona que se incorpora.
     * @param string $fuente manual | padron (PAD-7: lo del Padrón entra sin verificar).
     *
     * @throws AuthorizationException Si es un colectivo protegido que el usuario no puede ver.
     * @throws LogicException Si ya es miembro activo.
     */
    public function anadirMiembro(User $usuario, UnidadConvivencia $uc, int $ciudadanoId, string $fuente = 'manual'): UnidadConvivenciaMiembro
    {
        if (! $this->personaVisible($usuario, $ciudadanoId)) {
            throw new AuthorizationException('No puedes añadir a esta persona.');
        }

        return $uc->agregarMiembro($ciudadanoId, fuente: $fuente);
    }

    /**
     * Da de baja a un miembro de la UC con fecha de hoy.
     *
     * @param UnidadConvivencia $uc Unidad vigente.
     * @param UnidadConvivenciaMiembro $miembro Membresía activa de esa unidad.
     *
     * @throws AuthorizationException Si el miembro es de otra UC o un protegido que no puede ver.
     */
    public function darDeBaja(User $usuario, UnidadConvivencia $uc, UnidadConvivenciaMiembro $miembro): void
    {
        $this->exigirMiembroVisible($usuario, $uc, $miembro);

        $uc->darDeBajaMiembro($miembro->ciudadano_id);
    }

    /**
     * Marca como verificada la residencia de un miembro.
     *
     * @param User $usuario Profesional que verifica.
     * @param UnidadConvivencia $uc Unidad vigente.
     * @param UnidadConvivenciaMiembro $miembro Membresía de esa unidad.
     *
     * @throws AuthorizationException Si el miembro es de otra UC o un protegido que no puede ver.
     */
    public function verificar(User $usuario, UnidadConvivencia $uc, UnidadConvivenciaMiembro $miembro): void
    {
        $this->exigirMiembroVisible($usuario, $uc, $miembro);

        $miembro->verificar($usuario);
    }

    /**
     * Rechaza actuar sobre un miembro de otra UC o un conviviente protegido que no se puede ver.
     *
     * @param UnidadConvivencia $uc Unidad sobre la que se actúa.
     * @param UnidadConvivenciaMiembro $miembro Membresía.
     *
     * @throws AuthorizationException
     */
    private function exigirMiembroVisible(User $usuario, UnidadConvivencia $uc, UnidadConvivenciaMiembro $miembro): void
    {
        if ($miembro->unidad_convivencia_id !== $uc->id || ! $this->personaVisible($usuario, $miembro->ciudadano_id)) {
            throw new AuthorizationException('No puedes modificar a este miembro.');
        }
    }
}
