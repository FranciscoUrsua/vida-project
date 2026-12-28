<?php

namespace Modules\Usuarios\Services;

use App\Models\User;
use App\Models\UsuarioUo;
use Closure;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Modules\Usuarios\Models\AmpliacionAdscripcion;
use Modules\Usuarios\Models\ConfiguracionRol;
use Modules\Usuarios\Support\ResultadoAdscripcion;
use Spatie\Permission\Models\Role;

/**
 * Una adscripción nueva no extiende un rol con aprobación previa hasta que se aprueba
 * (DS-2026-12-27-02). `UsuarioUo` llama a `exigirAutorizada()` al guardar, así que ninguna gestión
 * hecha por una persona se lo salta; las cargas sin usuario autenticado (mundos, consola) no pasan.
 */
class AmpliacionAdscripcionService
{
    private static bool $autorizada = false;

    public function __construct(private readonly SolicitudesAprobacion $solicitudes) {}

    /**
     * Si guardar la adscripción llevaría un rol con aprobación previa a una UO que el usuario no
     * tiene, o más allá de la fecha de fin que tiene en ella.
     */
    public function amplia(UsuarioUo $adscripcion): bool
    {
        if ($adscripcion->fecha_fin !== null && $adscripcion->fecha_fin->lt(today())) {
            return false;
        }

        $yaLaTiene = UsuarioUo::query()->vigentes()
            ->where('usuario_id', $adscripcion->usuario_id)
            ->where('unidad_organizativa_id', $adscripcion->unidad_organizativa_id)
            ->where(fn ($q) => $q->whereNull('fecha_fin')
                ->when($adscripcion->fecha_fin !== null, fn ($q) => $q->orWhereDate('fecha_fin', '>=', $adscripcion->fecha_fin)))
            ->exists();

        return ! $yaLaTiene && $this->tieneRolConAprobacionPrevia($adscripcion->usuario_id);
    }

    /**
     * @throws DomainException Si una persona intenta hacer efectiva una ampliación sin aprobar.
     */
    public function exigirAutorizada(UsuarioUo $adscripcion): void
    {
        if (self::$autorizada || ! auth()->user() instanceof User) {
            return;
        }

        // Espera a una aprobación de rol en curso para el mismo usuario y ve su resultado
        User::withTrashed()->whereKey($adscripcion->usuario_id)->lockForUpdate()->first();

        if ($this->amplia($adscripcion)) {
            throw new DomainException('Esta adscripción amplía el alcance de un rol con aprobación previa: hay que solicitarla.');
        }
    }

    /**
     * Ejecuta la activación de una ampliación aprobada.
     *
     * @template T
     *
     * @param Closure(): T $activacion
     *
     * @return T
     */
    public function autorizada(Closure $activacion): mixed
    {
        self::$autorizada = true;
        try {
            return $activacion();
        } finally {
            self::$autorizada = false;
        }
    }

    /**
     * Adscripción nueva desde un formulario: si no amplía nada, los datos para crearla; si amplía,
     * queda solicitada y no hay que crearla.
     *
     * @param array<string, mixed> $datos
     */
    public function crearOSolicitar(User $usuario, array $datos, User $autor, ?int $uoOrigenId = null): ResultadoAdscripcion
    {
        return $this->amplia(new UsuarioUo(['usuario_id' => $usuario->id] + $datos))
            ? ResultadoAdscripcion::solicitada($this->solicitar($usuario, $datos, $autor, $uoOrigenId))
            : ResultadoAdscripcion::creada($datos);
    }

    /**
     * Registra la ampliación como pendiente. Pedir otra vez la misma devuelve la que ya hay.
     *
     * @param array{unidad_organizativa_id: int|string, tipo_vinculo: string, fecha_inicio: mixed, fecha_fin?: mixed} $datos
     */
    public function solicitar(User $usuario, array $datos, User $autor, ?int $uoOrigenId = null): AmpliacionAdscripcion
    {
        return DB::transaction(function () use ($usuario, $datos, $autor, $uoOrigenId): AmpliacionAdscripcion {
            User::withTrashed()->whereKey($usuario->id)->lockForUpdate()->first();

            $abierta = AmpliacionAdscripcion::pendientes()
                ->where('usuario_id', $usuario->id)
                ->where('unidad_organizativa_id', $datos['unidad_organizativa_id'])
                ->first();
            if ($abierta !== null) {
                return $abierta;
            }

            $ampliacion = AmpliacionAdscripcion::create([
                'usuario_id' => $usuario->id,
                'unidad_organizativa_id' => (int) $datos['unidad_organizativa_id'],
                'tipo_vinculo' => $datos['tipo_vinculo'],
                'fecha_inicio' => $datos['fecha_inicio'],
                'fecha_fin' => $datos['fecha_fin'] ?? null,
                'solicitada_por' => $autor->id,
                'estado' => AmpliacionAdscripcion::PENDIENTE,
            ]);
            $this->solicitudes->emitirRevision($ampliacion, $autor, $uoOrigenId);

            return $ampliacion;
        });
    }

    public function tieneRolConAprobacionPrevia(int $usuarioId): bool
    {
        return User::withTrashed()->find($usuarioId)?->roles()->get()
            ->contains(fn (Model $rol) => $rol instanceof Role && ConfiguracionRol::nivelPara($rol) === ConfiguracionRol::APROBACION_PREVIA) ?? false;
    }
}
