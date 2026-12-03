<?php

namespace App\Filament\Pages\Auth;

use App\Services\Auth\LimiteIntentosAcceso;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as LoginBase;
use Illuminate\Validation\ValidationException;

/**
 * Login del backoffice con el mismo bloqueo por intentos que el operativo (B2): si no, `/admin`
 * dejaría probar contraseñas de cualquier cuenta al ritmo de su propio límite (5 por minuto).
 * Los fallos se cuentan por el evento `Failed`, que Filament dispara.
 */
class Login extends LoginBase
{
    public function authenticate(): ?LoginResponse
    {
        $email = $this->data['email'] ?? null;

        if (app(LimiteIntentosAcceso::class)->bloqueado(is_string($email) ? $email : null, request()->ip())) {
            throw ValidationException::withMessages(['data.email' => LimiteIntentosAcceso::MENSAJE]);
        }

        return parent::authenticate();
    }
}
