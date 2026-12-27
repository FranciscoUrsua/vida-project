<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Auth\AvisoContrasenaCambiada;
use App\Services\Auth\PoliticaContrasenas;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** El enlace de recuperación (P9d del cierre de la 1.0): contraseña nueva con el token del broker de Laravel. */
class RestablecerContrasenaController extends Controller
{
    public function __construct(private readonly PoliticaContrasenas $politica) {}

    public function mostrar(Request $request, string $token): View
    {
        return view('auth.restablecer-contrasena', ['token' => $token, 'email' => (string) $request->query('email', ''), 'requisitos' => $this->politica->descripcion()]);
    }

    /**
     * @throws ValidationException Si los datos no son válidos o el enlace ha caducado.
     */
    public function guardar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', $this->politica->regla()],
        ], [
            'email.required' => 'Escribe tu correo electrónico.',
            'password.required' => 'Escribe la contraseña nueva.',
            'password.confirmed' => 'Las dos contraseñas no coinciden.',
        ]);

        $estado = Password::broker()->reset($datos + ['password_confirmation' => $request->input('password_confirmation')], function (User $usuario, string $contrasena): void {
            $usuario->forceFill(['password' => $contrasena, 'debe_cambiar_contrasena' => false])->setRememberToken(Str::random(60));
            $usuario->save();

            // Quien tuviera la contraseña anterior pierde las sesiones que hubiera abierto con ella
            DB::table('sessions')->where('user_id', $usuario->id)->delete();
            event(new PasswordReset($usuario));
            app(AvisoContrasenaCambiada::class)->avisar($usuario);
        });

        if ($estado !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'El enlace no es válido o ha caducado. Pide otro desde «¿Olvidaste tu contraseña?».']);
        }

        return redirect()->route('login')->with('status', 'Contraseña cambiada. Ya puedes entrar con la nueva.');
    }
}
