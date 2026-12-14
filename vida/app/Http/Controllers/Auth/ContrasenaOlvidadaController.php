<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AvisoContrasenaOlvidada;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Modules\Comunicaciones\Avisos\Destinatario;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Services\Comunicaciones;

/**
 * «¿Olvidaste tu contraseña?» de la pantalla de acceso. Con el correo activo y una cuenta con correo,
 * el enlace estándar de Laravel, enviado por el módulo Comunicaciones (P9d del cierre de la 1.0); si
 * el aviso no tiene canal, se avisa a la supervisión del centro y a la administración de usuarios
 * (`AvisoContrasenaOlvidada`, 27 nov 2026).
 *
 * La respuesta es la misma exista o no la cuenta y sea cual sea el camino, para no revelar qué
 * correos tienen acceso, y los intentos se limitan por IP.
 */
class ContrasenaOlvidadaController extends Controller
{
    /** Intentos por IP y hora. */
    private const INTENTOS_POR_HORA = 5;

    public function mostrar(): View
    {
        return view('auth.contrasena-olvidada');
    }

    /**
     * Envía el enlace o avisa a quien puede ayudar, y responde siempre lo mismo.
     *
     * @throws ValidationException Si el correo no es válido o se superan los intentos.
     */
    public function enviar(Request $request, AvisoContrasenaOlvidada $aviso, Comunicaciones $comunicaciones): RedirectResponse
    {
        $datos = $request->validate(['email' => ['required', 'email', 'max:255']], [
            'email.required' => 'Escribe tu correo electrónico.',
            'email.email' => 'Escribe un correo electrónico válido.',
        ]);

        $clave = 'contrasena-olvidada:'.$request->ip();
        if (RateLimiter::tooManyAttempts($clave, self::INTENTOS_POR_HORA)) {
            throw ValidationException::withMessages(['email' => 'Has hecho demasiados intentos. Vuelve a probar más tarde o habla con tu supervisor/a.']);
        }
        RateLimiter::hit($clave, 3600);

        $usuario = User::query()->noDesactivados()->whereRaw('lower(email) = ?', [mb_strtolower(trim($datos['email']))])->first();
        // El enlace solo va por correo (`AvisosContrasena::recuperacion`)
        $hayCorreo = $usuario !== null && $comunicaciones->puedeAvisarPor(Destinatario::deUsuario($usuario), CanalAviso::Correo);

        if ($hayCorreo) {
            Password::broker()->sendResetLink(['email' => $usuario->email]);
        } else {
            $aviso->avisar($datos['email']);
        }

        return redirect()->route('contrasena.olvidada')->with('contrasena-olvidada-enviada', true);
    }
}
