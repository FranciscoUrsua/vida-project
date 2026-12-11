<?php

namespace App\Services;

use App\Contracts\AuditableModel;
use App\Enums\AccionAuditEnum;
use App\Models\Audit;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;

/**
 * Servicio centralizado de registro de auditoría.
 *
 * Es el único punto desde el que se crea un registro en `audits`.
 * Ningún componente debe llamar directamente a Audit::create() — todo pasa
 * por este servicio para garantizar la resolución de ciudadano_id y contexto.
 *
 * Las escrituras (crear/editar/eliminar) se registran automáticamente a través
 * de AuditObserver. Las lecturas deben registrarse explícitamente llamando
 * a registrarAcceso() desde el componente Livewire o Resource de Filament.
 *
 * @see docs/modulo-auditoria.md §3.3
 * @see AuditObserver
 */
class AuditService
{
    /**
     * Registra un acceso a datos de ciudadano.
     *
     * La resolución de ciudadano_id sigue este orden de prioridad:
     *   1. El parámetro $ciudadanoId si se pasa explícitamente.
     *   2. $modelo->getCiudadanoId() si el modelo usa el trait Auditable.
     *   3. null si ninguno de los anteriores está disponible.
     *
     * @param User $user Profesional que realiza la acción
     * @param Model $modelo Entidad afectada
     * @param AccionAuditEnum|string $accion Tipo de acción (default: ver)
     * @param int|null $ciudadanoId FK explícita — tiene prioridad
     * @param array<string, mixed> $contexto Metadatos adicionales
     * @param array<string, mixed>|null $datosAntes Snapshot previo (editar/eliminar)
     * @param array<string, mixed>|null $datosDespues Snapshot posterior (crear/editar)
     */
    public function registrarAcceso(
        User $user,
        Model $modelo,
        AccionAuditEnum|string $accion = AccionAuditEnum::Ver,
        ?int $ciudadanoId = null,
        array $contexto = [],
        ?array $datosAntes = null,
        ?array $datosDespues = null,
    ): void {
        $accionEnum = $accion instanceof AccionAuditEnum
            ? $accion
            : AccionAuditEnum::from($accion);

        $resolvedCiudadanoId = $ciudadanoId
            ?? ($this->esAuditable($modelo)
                ? $modelo->getCiudadanoId()
                : null);

        $contextoCompleto = array_merge($this->contextoBase(), $contexto);
        $request = request();

        Audit::withoutEvents(function () use (
            $user, $modelo, $accionEnum, $resolvedCiudadanoId,
            $datosAntes, $datosDespues, $contextoCompleto, $request
        ): void {
            Audit::create([
                'user_id' => $user->id,
                'accion' => $accionEnum->value,
                'auditable_type' => get_class($modelo),
                'auditable_id' => $modelo->getKey(),
                'ciudadano_id' => $resolvedCiudadanoId,
                'datos_antes' => $datosAntes,
                'datos_despues' => $datosDespues,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'contexto' => $contextoCompleto ?: null,
            ]);
        });
    }

    /**
     * Registra un evento sin ciudadano: autenticación y cambios de permisos (L5 y L6).
     *
     * El modelo es opcional (un intento fallido con un identificador que no existe no
     * tiene usuario). Nunca debe llevar contraseñas ni hashes: el detalle va en `contexto`.
     * Sin `ciudadano_id`, estas entradas no aparecen en la auditoría de Supervisión, solo en
     * el backoffice.
     *
     * @param AccionAuditEnum $accion Evento.
     * @param User|null $actor Quien lo hace (null en un intento fallido sin usuario).
     * @param Model|null $sujeto Usuario o rol afectado.
     * @param array<string, mixed> $contexto Detalle del evento.
     */
    public function registrarEvento(AccionAuditEnum $accion, ?User $actor, ?Model $sujeto = null, array $contexto = []): void
    {
        $request = request();

        Audit::withoutEvents(function () use ($accion, $actor, $sujeto, $contexto, $request): void {
            Audit::create([
                'user_id' => $actor?->id,
                'accion' => $accion->value,
                'auditable_type' => $sujeto !== null ? get_class($sujeto) : null,
                'auditable_id' => $sujeto?->getKey(),
                'ciudadano_id' => null,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'contexto' => array_merge($this->contextoBase(), $contexto) ?: null,
            ]);
        });
    }

    /**
     * Registra un evento sin escritura de modelo sobre una persona (p. ej. una verificación de
     * requisito no cumplida), para que salga en la auditoría de la persona y en la de Supervisión.
     *
     * @param Model|null $sujeto Lo que se comprobó (el requisito).
     * @param array<string, mixed> $contexto Detalle del evento, sin datos personales.
     */
    public function registrarEventoDeCiudadano(AccionAuditEnum $accion, ?User $actor, int $ciudadanoId, ?Model $sujeto = null, array $contexto = []): void
    {
        $request = request();

        Audit::withoutEvents(function () use ($accion, $actor, $ciudadanoId, $sujeto, $contexto, $request): void {
            Audit::create([
                'user_id' => $actor?->id,
                'accion' => $accion->value,
                'auditable_type' => $sujeto !== null ? get_class($sujeto) : null,
                'auditable_id' => $sujeto?->getKey(),
                'ciudadano_id' => $ciudadanoId,
                'ip' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'contexto' => array_merge($this->contextoBase(), $contexto) ?: null,
            ]);
        });
    }

    /**
     * @phpstan-assert-if-true Model&AuditableModel $modelo
     */
    private function esAuditable(Model $modelo): bool
    {
        return in_array(Auditable::class, class_uses_recursive($modelo), true);
    }

    /**
     * Contexto base derivado automáticamente de la petición actual.
     *
     * @return array<string, string>
     */
    private function contextoBase(): array
    {
        $request = request();
        $path = $request->path();

        if ($path === '') {
            return [];
        }

        if ($path === '/') {
            return [];
        }

        return [
            'canal' => $request->expectsJson() ? 'api' : 'web',
            'ruta' => $path,
        ];
    }
}
