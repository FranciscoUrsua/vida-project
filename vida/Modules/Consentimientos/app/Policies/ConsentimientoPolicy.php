<?php

namespace Modules\Consentimientos\Policies;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Support\Facades\Gate;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Support\AccesoHistoriaPersona;
use Modules\Consentimientos\Support\PropietariosDeUsuario;

/**
 * Consentimientos de una persona (§8 del diseño, DS-2026-12-12-01).
 * - Ver, revisar, revocar y anular: quien tiene a la persona en su ámbito (su Historia Social o un
 *   plan en curso), lo sea o no el propietario, y el personal del centro o servicio propietario. La
 *   consulta libre de una persona de fuera del ámbito no basta.
 * - Generar y registrar: tipos de sus centros o servicios (RN-16) para una persona que puede ver.
 * - Lo reservado, solo con acceso a la Historia Social (RN-13).
 */
class ConsentimientoPolicy
{
    public const PERMISO_GENERAR = 'consentimientos.generar';

    public const PERMISO_REVISAR = 'consentimientos.revisar';

    public const PERMISO_ANULAR = 'consentimientos.anular';

    public function __construct(
        private readonly PropietariosDeUsuario $propietarios,
        private readonly AccesoHistoriaPersona $historia,
        private readonly AmbitoUsuario $ambito,
    ) {}

    /** La bandeja de pendientes: quien genera o revisa; cada fila pasa después por view(). */
    public function verPendientes(User $usuario): bool
    {
        return $usuario->can(self::PERMISO_GENERAR) || $usuario->can(self::PERMISO_REVISAR);
    }

    public function view(User $usuario, Consentimiento $consentimiento): bool
    {
        return $this->alcanza($usuario, $consentimiento);
    }

    /**
     * Si el usuario genera algún consentimiento: la lista de tipos y el botón «Generar» lo
     * preguntan aquí, no al permiso (correcciones 11-14, tarea 13). Lo de cada tipo y persona,
     * en `generar()`.
     */
    public function generarAlguno(User $usuario): bool
    {
        return $usuario->can(self::PERMISO_GENERAR);
    }

    /** Generar la hoja, o registrar uno firmado fuera de VIDA, de un tipo para una persona. */
    public function generar(User $usuario, TipoConsentimiento $tipo, Ciudadano $persona): bool
    {
        return $usuario->can(self::PERMISO_GENERAR)
            && $tipo->activo
            && $this->propietarios->incluye($usuario, $tipo)
            && Gate::forUser($usuario)->allows('view', $persona)
            && (! $tipo->reservado || $this->historia->ve($usuario, $persona));
    }

    /** Subir el firmado de una hoja generada. */
    public function registrar(User $usuario, Consentimiento $consentimiento): bool
    {
        return $this->generar($usuario, $consentimiento->tipo, $consentimiento->titularSinAmbito());
    }

    public function revisar(User $usuario, Consentimiento $consentimiento): bool
    {
        return $usuario->can(self::PERMISO_REVISAR) && $this->alcanza($usuario, $consentimiento);
    }

    public function revocar(User $usuario, Consentimiento $consentimiento): bool
    {
        return $this->revisar($usuario, $consentimiento);
    }

    /**
     * Supervisión del centro o servicio propietario, o quien lo creó, el mismo día, si es de quienes
     * revisan (consulta_basica genera, pero no anula: §8).
     */
    public function anular(User $usuario, Consentimiento $consentimiento): bool
    {
        if ($consentimiento->creado_por === $usuario->id && $consentimiento->created_at->isToday() && $this->revisar($usuario, $consentimiento)) {
            return true;
        }

        return $usuario->can(self::PERMISO_ANULAR)
            && $this->propietarios->incluye($usuario, $consentimiento->tipo)
            && $this->alcanza($usuario, $consentimiento);
    }

    /** La persona en su ámbito, o el tipo de uno de sus centros o servicios; y, si es reservado, acceso a la HS. */
    private function alcanza(User $usuario, Consentimiento $consentimiento): bool
    {
        $persona = $consentimiento->titularSinAmbito();

        if (! $this->enAmbito($usuario, $persona) && ! $this->propietarios->incluye($usuario, $consentimiento->tipo)) {
            return false;
        }
        if (! Gate::forUser($usuario)->allows('view', $persona)) {
            return false;
        }

        return ! $consentimiento->reservado || $this->historia->ve($usuario, $persona);
    }

    /**
     * Por la historia vigente, como `CiudadanoPolicy`: con la historia cerrada la persona sale del
     * ámbito. No es la de `AccesoHistoriaPersona`, que cae a la cerrada para los reservados
     * (DS-2026-12-14-05).
     */
    private function enAmbito(User $usuario, Ciudadano $persona): bool
    {
        $historia = $this->ambito->historiaPrincipalDe($persona->id);

        return $historia !== null && ($this->ambito->gestionaHistoria($usuario, $historia) || $this->ambito->leePorPlan($usuario, $historia));
    }
}
