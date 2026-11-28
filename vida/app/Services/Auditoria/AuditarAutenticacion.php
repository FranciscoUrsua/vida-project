<?php

namespace App\Services\Auditoria;

use App\Enums\AccionAuditEnum;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Events\Dispatcher;

/**
 * Deja en `audits` los eventos de autenticación (L5 de
 * docs/instrucciones-cli/2026-11-low-hanging-fruit.md): inicio de sesión correcto, fallido
 * (con el identificador escrito, nunca la contraseña) y cierre de sesión, más el
 * restablecimiento de contraseña si algún día se usa. Los cambios de contraseña los registra
 * `User` al guardarla (propia o asignada por otro). IP, agente y fecha los pone `AuditService`.
 */
class AuditarAutenticacion
{
    /**
     * Inyecta el servicio de auditoría.
     *
     * @param AuditService $auditoria
     */
    public function __construct(private readonly AuditService $auditoria) {}

    /**
     * Inicio de sesión correcto.
     *
     * @param Login $evento
     *
     * @return void
     */
    public function alIniciarSesion(Login $evento): void
    {
        $usuario = $evento->user instanceof User ? $evento->user : null;
        $this->auditoria->registrarEvento(AccionAuditEnum::InicioSesion, $usuario, $usuario, ['recordar' => $evento->remember]);
    }

    /**
     * Intento fallido: el identificador escrito y, si existe, el usuario; la contraseña nunca.
     *
     * @param Failed $evento
     *
     * @return void
     */
    public function alFallar(Failed $evento): void
    {
        $usuario = $evento->user instanceof User ? $evento->user : null;
        $identificador = $evento->credentials['email'] ?? null;

        $this->auditoria->registrarEvento(AccionAuditEnum::InicioSesionFallido, $usuario, $usuario, [
            'identificador' => is_string($identificador) ? mb_substr($identificador, 0, 255) : null,
        ]);
    }

    /**
     * Cierre de sesión.
     *
     * @param Logout $evento
     *
     * @return void
     */
    public function alCerrarSesion(Logout $evento): void
    {
        $usuario = $evento->user instanceof User ? $evento->user : null;
        if ($usuario !== null) {
            $this->auditoria->registrarEvento(AccionAuditEnum::CierreSesion, $usuario, $usuario);
        }
    }

    /**
     * Restablecimiento de contraseña por el flujo estándar de Laravel (hoy no se usa).
     *
     * @param PasswordReset $evento
     *
     * @return void
     */
    public function alRestablecer(PasswordReset $evento): void
    {
        $usuario = $evento->user instanceof User ? $evento->user : null;
        $this->auditoria->registrarEvento(AccionAuditEnum::CambioContrasena, $usuario, $usuario, ['via' => 'restablecimiento']);
    }

    /**
     * Suscribe los métodos a sus eventos.
     *
     * @param Dispatcher $eventos
     *
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $eventos): array
    {
        return [
            Login::class => 'alIniciarSesion',
            Failed::class => 'alFallar',
            Logout::class => 'alCerrarSesion',
            PasswordReset::class => 'alRestablecer',
        ];
    }
}
