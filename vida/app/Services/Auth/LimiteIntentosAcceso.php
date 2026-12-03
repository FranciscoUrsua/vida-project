<?php

namespace App\Services\Auth;

use App\Enums\AccionAuditEnum;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Events\Dispatcher;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Bloqueo temporal por intentos fallidos (B2 de los bloqueantes de la 1.0): 5 fallos en 15
 * minutos con el mismo identificador desde la misma IP bloquean ese identificador en esa IP
 * durante 15 minutos, aunque después se escriba la contraseña correcta.
 *
 * Vale para el login operativo y el del backoffice: los dos cuentan los fallos por el evento
 * `Failed` y consultan `bloqueado()` antes de comprobar la contraseña. El identificador cuenta
 * exista o no la cuenta, y el mensaje es el mismo, para no revelar qué usuarios existen.
 */
class LimiteIntentosAcceso
{
    public const MAX_FALLOS = 5;

    public const MINUTOS = 15;

    public const MENSAJE = 'Demasiados intentos fallidos. Vuelve a intentarlo dentro de 15 minutos.';

    public function __construct(private readonly AuditService $auditoria) {}

    public function bloqueado(?string $identificador, ?string $ip): bool
    {
        return RateLimiter::tooManyAttempts($this->clave($identificador, $ip), self::MAX_FALLOS);
    }

    /**
     * Cuenta un fallo. El que agota el cupo deja en auditoría el inicio del bloqueo, una sola
     * vez: los intentos rechazados durante el bloqueo no cuentan ni se repiten.
     */
    public function registrarFallo(?string $identificador, ?string $ip, ?User $usuario): void
    {
        $clave = $this->clave($identificador, $ip);
        if (RateLimiter::tooManyAttempts($clave, self::MAX_FALLOS)) {
            return;
        }

        if (RateLimiter::hit($clave, self::MINUTOS * 60) >= self::MAX_FALLOS) {
            $this->auditoria->registrarEvento(AccionAuditEnum::AccesoBloqueado, $usuario, $usuario, [
                'identificador' => mb_substr((string) $identificador, 0, 255),
                'minutos' => self::MINUTOS,
            ]);
        }
    }

    public function limpiar(?string $identificador, ?string $ip): void
    {
        RateLimiter::clear($this->clave($identificador, $ip));
    }

    private function clave(?string $identificador, ?string $ip): string
    {
        return 'acceso:'.hash('sha256', mb_strtolower(trim((string) $identificador)).'|'.$ip);
    }

    public function alFallar(Failed $evento): void
    {
        $identificador = $evento->credentials['email'] ?? null;
        $this->registrarFallo(
            is_string($identificador) ? $identificador : null,
            request()->ip(),
            $evento->user instanceof User ? $evento->user : null,
        );
    }

    /** Un acceso correcto (antes del bloqueo) borra los fallos acumulados. */
    public function alIniciarSesion(Login $evento): void
    {
        if ($evento->user instanceof User) {
            $this->limpiar($evento->user->email, request()->ip());
        }
    }

    /**
     * @return array<class-string, string>
     */
    public function subscribe(Dispatcher $eventos): array
    {
        return [
            Failed::class => 'alFallar',
            Login::class => 'alIniciarSesion',
        ];
    }
}
