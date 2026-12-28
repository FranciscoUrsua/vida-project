<?php

namespace Modules\Usuarios\Services;

use App\Enums\AccionAuditEnum;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use App\Services\AmbitoUsuario;
use App\Services\AuditService;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Usuarios\Models\AmpliacionOrganigrama;

/**
 * Mover una UO no extiende un rol con aprobación previa hasta que se aprueba (§2.8, 28 dic 2026).
 * `UnidadOrganizativa::save()` pasa por aquí al cambiar `parent_id`, también sin usuario
 * autenticado, así que da igual que el cambio venga de Filament o de otro sitio.
 */
class AmpliacionOrganigramaService
{
    public function __construct(
        private readonly AmbitoUsuario $ambito,
        private readonly AmpliacionAdscripcionService $adscripciones,
        private readonly SolicitudesAprobacion $solicitudes,
        private readonly AuditService $auditoria,
    ) {}

    /**
     * Guarda el movimiento y, en la misma transacción, deja pendiente lo que amplíe a cada usuario.
     *
     * @param Closure(): bool $guardar
     */
    public function mover(UnidadOrganizativa $uo, Closure $guardar): bool
    {
        return DB::transaction(function () use ($uo, $guardar): bool {
            // Dos movimientos a la vez calcularían la ampliación sin ver el otro
            UnidadOrganizativa::query()->orderBy('id')->lockForUpdate()->pluck('id');

            $usuarios = $this->afectables($uo->parent_id);
            $this->ambito->olvidar();
            $antes = $usuarios->mapWithKeys(fn (User $u) => [$u->id => $this->ambito->uoIds($u)]);

            if (! $guardar()) {
                return false;
            }

            $this->ambito->olvidar();
            $autor = auth()->user();
            foreach ($usuarios as $usuario) {
                $this->revisar($usuario, $uo, $antes[$usuario->id], $autor instanceof User ? $autor : null);
            }
            $this->ambito->olvidar();

            return true;
        });
    }

    /**
     * Solo ganan ámbito quienes están adscritos al padre nuevo o por encima; los que tienen
     * ampliaciones pendientes se revisan siempre, por si el movimiento las deja sin efecto.
     *
     * @return Collection<int, User>
     */
    private function afectables(?int $padreId): Collection
    {
        $superiores = $padreId === null ? [] : UnidadOrganizativa::find($padreId)?->ancestorsAndSelf()->pluck('id')->all() ?? [];

        return User::withTrashed()
            ->where(fn ($q) => $q
                ->whereIn('id', UsuarioUo::query()->vigentes()->whereIn('unidad_organizativa_id', $superiores)->select('usuario_id'))
                ->orWhereIn('id', AmpliacionOrganigrama::pendientes()->select('usuario_id')))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->toBase();
    }

    /** @param list<int> $antes Ámbito efectivo antes del movimiento */
    private function revisar(User $usuario, UnidadOrganizativa $uo, array $antes, ?User $autor): void
    {
        $segunOrganigrama = $this->ambito->uoIdsSegunOrganigrama($usuario);
        $pendientes = AmpliacionOrganigrama::pendientes()->where('usuario_id', $usuario->id)->get();

        foreach ($pendientes as $i => $pendiente) {
            if (! in_array($pendiente->unidad_organizativa_id, $segunOrganigrama, true)) {
                $pendiente->update(['estado' => AmpliacionOrganigrama::SIN_EFECTO]);
                $this->auditoria->registrarEvento(AccionAuditEnum::ResolucionAprobacionRol, $autor, $pendiente, [
                    'destinatario_id' => $usuario->id,
                    'solicitud' => $pendiente->descripcion(),
                    'resultado' => AmpliacionOrganigrama::SIN_EFECTO,
                ]);
                $pendientes->forget($i);
            }
        }

        if (! $this->adscripciones->tieneRolConAprobacionPrevia($usuario->id)) {
            return;
        }

        $this->conservar($pendientes, $uo, $antes, $segunOrganigrama);
        $this->ambito->olvidar();

        if (array_diff($this->ambito->uoIds($usuario), $antes) !== []) {
            $ampliacion = AmpliacionOrganigrama::create([
                'usuario_id' => $usuario->id,
                'unidad_organizativa_id' => $uo->id,
                'solicitada_por' => $autor?->id,
                'estado' => AmpliacionOrganigrama::PENDIENTE,
            ]);
            $this->solicitudes->emitirRevision($ampliacion, $autor, exigirOrigen: false);
        }
    }

    /**
     * Una UO que el usuario ya tenía y se mueve dentro de una pendiente sigue siendo suya; las que
     * salen de su ámbito dejan de estar conservadas.
     *
     * @param Collection<int, AmpliacionOrganigrama> $pendientes
     * @param list<int> $antes
     * @param list<int> $segunOrganigrama
     */
    private function conservar(Collection $pendientes, UnidadOrganizativa $uo, array $antes, array $segunOrganigrama): void
    {
        foreach ($pendientes as $pendiente) {
            $conservadas = in_array($uo->id, $antes, true) && $uo->id !== $pendiente->unidad_organizativa_id
                ? [...$pendiente->uo_conservadas, $uo->id]
                : $pendiente->uo_conservadas;
            $pendiente->update(['uo_conservadas' => array_values(array_unique(array_intersect($conservadas, $segunOrganigrama)))]);
        }
    }
}
