<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Modules\Usuarios\Models\UsuarioRol;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Administrador inicial de un despliegue: ningún seeder crea usuarios con contraseña, porque el
 * repositorio es público (tarea 1 de `grok/2026-12-correcciones-informes-11-14.md`). Funciona
 * también en producción. No pisa nunca a un usuario que ya existe. Solo pide el correo: el
 * administrador se ve por él, como cualquier perfil técnico sin Profesional (DS-2026-12-14-01).
 */
class CrearAdminCommand extends Command
{
    public const ROL = 'adm_sistema';

    /** @var string */
    protected $signature = 'vida:crear-admin
        {--email= : Correo del administrador (si falta, se pregunta)}
        {--generar : Genera la contraseña y la muestra una vez, en vez de preguntarla}';

    /** @var string */
    protected $description = 'Crea el usuario adm_sistema inicial con la contraseña que se le da (o una generada).';

    public function handle(): int
    {
        $email = trim((string) ($this->option('email') ?? $this->ask('Correo del administrador')));
        $generar = (bool) $this->option('generar');

        $datos = Validator::make(['email' => $email], ['email' => ['required', 'email', 'max:255']]);
        if ($datos->fails()) {
            $this->error(implode(' ', $datos->errors()->all()));

            return self::FAILURE;
        }

        // También los dados de baja lógica: sus registros siguen apuntando a ellos
        if (User::withTrashed()->where('email', $email)->exists()) {
            $this->error("Ya existe un usuario con el correo {$email}. No se crea otro ni se cambia su contraseña.");

            return self::FAILURE;
        }

        $rol = Role::where('name', self::ROL)->where('guard_name', 'web')->first();
        if ($rol === null) {
            $this->error('No existe el rol '.self::ROL.'. Carga antes los datos iniciales: php artisan db:seed --class=DatosInicialesSeeder --force');

            return self::FAILURE;
        }

        $contrasena = $generar ? Str::password(16, symbols: false) : $this->pedirContrasena();
        if ($contrasena === null) {
            return self::FAILURE;
        }

        DB::transaction(function () use ($email, $contrasena, $rol): void {
            // Como en el alta del backoffice: el primer acceso obliga a cambiarla (puesta-en-produccion §8)
            $usuario = User::create([
                'email' => $email,
                'password' => $contrasena,
                'email_verified_at' => now(),
                'debe_cambiar_contrasena' => true,
            ]);

            // Por usuario_rol, con historial; el observer sincroniza Spatie
            UsuarioRol::create([
                'usuario_id' => $usuario->id,
                'rol_id' => $rol->id,
                'fecha_inicio' => today()->toDateString(),
                'estado' => 'activo',
            ]);
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->info("Creado {$email} con el rol ".self::ROL.'. Tendrá que cambiar la contraseña en el primer acceso.');
        if ($generar) {
            $this->warn("Contraseña (solo se muestra ahora): {$contrasena}");
        }

        return self::SUCCESS;
    }

    /** La misma regla que el cambio de contraseña (`CambiarContrasena`). */
    private function pedirContrasena(): ?string
    {
        if (! $this->input->isInteractive()) {
            $this->error('Sin terminal no se puede preguntar la contraseña: usa --generar.');

            return null;
        }

        $contrasena = (string) $this->secret('Contraseña (mínimo 12 caracteres, con letras y números)');
        $confirmacion = (string) $this->secret('Repite la contraseña');

        $validacion = Validator::make(
            ['password' => $contrasena, 'password_confirmation' => $confirmacion],
            ['password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()]],
        );
        if ($validacion->fails()) {
            $this->error(implode(' ', $validacion->errors()->all()));

            return null;
        }

        return $contrasena;
    }
}
