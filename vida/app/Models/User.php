<?php

namespace App\Models;

use App\Enums\AccionAuditEnum;
use App\Services\AuditService;
use App\Support\Superficie\Superficie;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use LogicException;
use Modules\Usuarios\Models\Profesional;
use Modules\Usuarios\Traits\TieneRoles;
use Modules\Usuarios\Traits\TieneUO;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

/**
 * Cuenta de acceso al sistema.
 *
 * Representa la identidad de autenticación: las credenciales que
 * dan acceso al sistema. Es el "quién ha hecho esto" en la auditoría.
 *
 * Un User casi siempre tiene un Profesional asociado (su perfil
 * organizativo), salvo los perfiles técnicos sin función asistencial
 * (rol adm_sistema). La FK profesional_id es nullable por eso.
 *
 * Los permisos se gestionan mediante Spatie laravel-permission (HasRoles).
 * El ámbito de datos lo delimita la adscripción a UO — ver TieneUO.
 * El historial de roles se gestiona mediante usuario_rol — ver TieneRoles.
 *
 * RN-20 (docs/modulo-tipo-centro.md): un usuario no se borra, ni siquiera con
 * borrado lógico; se desactiva (SalidaCentroService::desactivarUsuario()). Sus
 * registros siguen apuntando a él. El trait SoftDeletes se conserva solo por las
 * cuentas borradas antes de esa regla, que siguen ocultas (decisión del 13 nov 2026).
 *
 * @property int $id
 * @property int|null $profesional_id
 * @property int|null $cargo_roles_revisado_id Cargo para el que se revisaron sus roles (aviso de cambio de cargo, sección 2.9)
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $remember_token
 * @property bool $primer_acceso
 * @property bool $debe_cambiar_contrasena
 * @property string|null $pagina_inicio Superficie elegida como página de inicio (\App\Support\Superficie\Superficie); null = automática (R4.6)
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property Carbon|null $desactivado_en Desactivación (RN-20): sin acceso; null si está activo
 * @property int|null $desactivado_por_id
 * @property Carbon|null $deleted_at Solo cuentas borradas antes de RN-20 (13 nov 2026): ya no se borra ninguna
 * @property-read string $nombre_completo
 *
 * @see docs/modulo-usuarios-permisos.md sección 1.1
 */
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use SoftDeletes;
    use TieneRoles;
    use TieneUO;

    /** @var list<string> */
    protected $fillable = [
        'profesional_id',
        'email',
        'password',
        'primer_acceso',
        'debe_cambiar_contrasena',
    ];

    /** @var list<string> */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'desactivado_en' => 'datetime',
            'password' => 'hashed',
            'primer_acceso' => 'boolean',
            'debe_cambiar_contrasena' => 'boolean',
        ];
    }

    // -------------------------------------------------------------------------
    // Ciclo de vida
    // -------------------------------------------------------------------------

    /**
     * Asigna automáticamente el rol consulta_basica al crear un usuario sin roles.
     *
     * Solo aplica a usuarios con profesional_id (función asistencial).
     * Los perfiles técnicos sin profesional (adm_sistema) se gestionan manualmente.
     */
    protected static function booted(): void
    {
        // La columna name existe en el esquema pero no se expone en formularios.
        // Se rellena automáticamente con el email para mantener la restricción NOT NULL.
        static::creating(function (User $user): void {
            $user->name = $user->email;
        });

        // L5: toda contraseña que se guarda deja rastro, sin la contraseña ni su hash: la propia
        // (CambiarContrasena) o la asignada por otro (backoffice de adm_usuarios, alta incluida)
        static::created(fn (User $user) => self::auditarContrasena($user, alta: true));
        static::updated(function (User $user): void {
            if ($user->wasChanged('password')) {
                self::auditarContrasena($user, alta: false);
            }
        });

        static::created(function (User $user): void {
            if ($user->roles()->count() === 0
                && $user->profesional_id !== null
                && Role::where('name', 'consulta_basica')->exists()
            ) {
                $user->assignRole('consulta_basica');
            }
        });
    }

    /**
     * Registra en auditoría que se guardó la contraseña del usuario (L5).
     *
     * Sin usuario autenticado (seeders, consola) no hay nada que registrar; en un alta, solo
     * si la hace otro. Si quien la guarda es el propio usuario, es un cambio de contraseña;
     * si es otro, una contraseña asignada, con quién la asignó (`user_id`) y a quién (modelo).
     *
     * @param User $usuario Usuario cuya contraseña se ha guardado.
     * @param bool $alta Si se acaba de crear.
     *
     * @return void
     */
    private static function auditarContrasena(User $usuario, bool $alta): void
    {
        $actor = auth()->user();

        if (! $actor instanceof self || ($alta && $actor->is($usuario))) {
            return;
        }

        app(AuditService::class)->registrarEvento(
            $actor->is($usuario) ? AccionAuditEnum::CambioContrasena : AccionAuditEnum::ContrasenaAsignada,
            $actor,
            $usuario,
            $alta ? ['alta' => true] : [],
        );
    }

    // -------------------------------------------------------------------------
    // Filament
    // -------------------------------------------------------------------------

    /**
     * Rótulo del layout operativo en la barra superior y en el título de la página. Quien no
     * tiene agenda propia ni supervisión (p. ej. `consulta_basica`) no hace intervención: ve
     * «Consulta». No autoriza nada (DS-2026-12-01-20).
     *
     * @return string «Intervención» o «Consulta».
     */
    public function areaOperativa(): string
    {
        return $this->tieneSuperficieDeIntervencion() ? 'Intervención' : 'Consulta';
    }

    /**
     * Layout de las pantallas compartidas entre roles, como la citación. Solo cambia el título
     * de la barra superior: el menú es el mismo en todas las pantallas operativas (R4.2).
     *
     * @return string `layouts.supervision`, `layouts.operativo` o `layouts.tramitacion`.
     */
    public function layoutOperativo(): string
    {
        if (Superficie::Supervision->accesiblePara($this)) {
            return 'layouts.supervision';
        }

        if (! $this->tieneSuperficieDeIntervencion() && Superficie::Tramitacion->accesiblePara($this)) {
            return 'layouts.tramitacion';
        }

        return 'layouts.operativo';
    }

    /**
     * Criterio único de layout y rótulo, para que no se contradigan: lo deciden los permisos de
     * las superficies, no el nombre del rol (informe de calidad del 2026-12-02, hallazgo 5).
     */
    private function tieneSuperficieDeIntervencion(): bool
    {
        return Superficie::Supervision->accesiblePara($this) || Superficie::Agenda->accesiblePara($this);
    }

    /**
     * Solo roles de gestión y supervisión pueden acceder al panel de administración.
     *
     * @param Panel $panel Panel de Filament a evaluar.
     *
     * @return bool
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return ! $this->estaDesactivado() && $this->accedeAlBackoffice();
    }

    /**
     * Si el usuario entra al backoffice (permiso `backoffice.acceder`: gestión y supervisión,
     * D-0). Lo usan el panel y las policies de lectura del backoffice.
     *
     * @return bool
     */
    public function accedeAlBackoffice(): bool
    {
        return $this->can('backoffice.acceder');
    }

    // -------------------------------------------------------------------------
    // Desactivación (RN-20)
    // -------------------------------------------------------------------------

    /**
     * Si la cuenta está desactivada y, por tanto, sin acceso.
     *
     * @return bool
     */
    public function estaDesactivado(): bool
    {
        return $this->desactivado_en !== null;
    }

    /**
     * Usuarios no desactivados.
     *
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeNoDesactivados(Builder $query): Builder
    {
        return $query->whereNull('desactivado_en');
    }

    /**
     * Un usuario no se borra (RN-20). Restricción de dominio: el historial y la
     * auditoría apuntan a él; la baja es la desactivación.
     *
     * @return bool|null
     *
     * @throws LogicException Siempre.
     */
    public function delete(): ?bool
    {
        throw new LogicException('Los usuarios no se borran: se desactivan (RN-20).');
    }

    /**
     * Tampoco se borra físicamente (RN-20).
     *
     * @return bool|null
     *
     * @throws LogicException Siempre.
     */
    public function forceDelete(): ?bool
    {
        throw new LogicException('Los usuarios no se borran: se desactivan (RN-20).');
    }

    // -------------------------------------------------------------------------
    // Accesores
    // -------------------------------------------------------------------------

    /**
     * Nombre completo del profesional asociado, o email si no tiene perfil asistencial.
     */
    public function getNombreCompletoAttribute(): string
    {
        $profesional = $this->profesional;

        return $profesional !== null ? $profesional->nombre_completo : $this->email;
    }

    // -------------------------------------------------------------------------
    // Relaciones
    // -------------------------------------------------------------------------

    /**
     * Perfil organizativo del usuario.
     *
     * Null para perfiles estrictamente técnicos (adm_sistema sin
     * función asistencial directa).
     *
     * @return BelongsTo<Profesional, $this>
     */
    public function profesional(): BelongsTo
    {
        return $this->belongsTo(Profesional::class, 'profesional_id');
    }

    /**
     * Nombre con el que se muestra al usuario en la interfaz (topbar, avatar, portada, onboarding).
     *
     * `name` no sirve para esto: booted() lo rellena siempre con el email porque la
     * columna no se expone en formularios. La identidad visible es la del Profesional
     * vinculado; los perfiles técnicos sin Profesional se muestran por su email.
     *
     * @return string
     */
    public function nombreVisible(): string
    {
        $nombre = $this->profesional?->nombre_completo;

        return $nombre !== null && $nombre !== '' ? $nombre : $this->email;
    }
}
