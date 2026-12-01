<?php

namespace Modules\Intervencion\Models;

use App\Enums\AccionAuditEnum;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Services\AmbitoUsuario;
use App\Support\Ambito\AmbitoGestionUsuarios;
use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Intervencion\Database\Factories\ApunteFactory;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\VisibilidadApunte;

/**
 * Apunte de una Historia Social.
 *
 * Nodo de conexión entre la Historia Social y entidades heterogéneas: entrevistas,
 * documentos, derivaciones, seguimientos o anotaciones sin entidad vinculada.
 * El apunte pertenece a la Historia Social directamente; el plan es un vínculo
 * opcional que se establece cuando existe un plan en curso.
 *
 * Tres niveles de visibilidad (docs/modulo-intervencion.md §7.2):
 * - privada: solo el autor. Regla con precedencia absoluta.
 * - profesionales: cualquier profesional con acceso a la historia.
 * - ciudadano: visible también en la carpeta ciudadana.
 *
 * @property int $id
 * @property int $historia_id
 * @property int|null $plan_id Vínculo opcional al plan en curso cuando se creó el apunte.
 * @property int $autor_id
 * @property Carbon $fecha
 * @property Carbon $created_at
 * @property TipoApunte $tipo
 * @property string|null $apuntable_type
 * @property int|null $apuntable_id
 * @property string|null $contenido
 * @property VisibilidadApunte $visibilidad
 * @property int|null $cita_id Cita que atiende.
 * @property int|null $evento_agenda_id Evento de agenda del que nace.
 * @property string|null $fuente Origen de un apunte automático: gestor_expedientes | registro_manual (fase 3 bis).
 * @property int|null $derivacion_id Encargo profesional desde el que se registra (EA-5); con él, `plan_id` es null.
 */
class Apunte extends Model
{
    use Auditable;
    use HasFactory;

    /**
     * Factoría del modelo (vive en el módulo, no en database/factories).
     *
     * @return ApunteFactory
     */
    protected static function newFactory(): ApunteFactory
    {
        return ApunteFactory::new();
    }

    protected $table = 'plan_apuntes';

    // -------------------------------------------------------------------------
    // Ciclo de vida
    // -------------------------------------------------------------------------

    /**
     * Registra el Global Scope de ámbito de UO para filtrado automático.
     *
     * El filtro se aplica directamente vía historia_id → historias_sociales.unidad_organizativa_id.
     * Los apuntes privados del usuario autenticado siempre son visibles para él.
     */
    protected static function booted(): void
    {
        // RN-15: un apunte hecho por un usuario es atención individual. El centro es el
        // de la cita que atiende, si la hay; si no, el del encargo desde el que se registra
        // (D1.6, EA-4); si no, el centro activo del usuario.
        static::creating(function (self $apunte): void {
            $usuario = auth()->user();
            if (! $usuario instanceof User) {
                return;
            }
            $centros = app(CentroDeUsuario::class);
            $centro = match (true) {
                $apunte->cita_id !== null => Cita::find($apunte->cita_id)?->centro,
                $apunte->derivacion_id !== null => Derivacion::find($apunte->derivacion_id)?->centroDestino,
                default => $centros->centroActivo($usuario),
            };
            $centros->exigirAtencion($usuario, $centro);
        });

        static::addGlobalScope('ambito_uo', function (Builder $builder) {
            if (! auth()->check()) {
                return;
            }

            $usuario = auth()->user();

            if (app(AmbitoGestionUsuarios::class)->esGlobal($usuario)) {
                return;
            }

            $builder->where(function (Builder $q) use ($usuario) {
                // Condición A: el usuario gestiona la historia del apunte (ámbito y personas protegidas, RN-17)
                $q->whereIn('plan_apuntes.historia_id', function ($sub) use ($usuario) {
                    $sub->select('historias_sociales.id')
                        ->from('historias_sociales')
                        ->whereNull('historias_sociales.deleted_at');
                    app(AmbitoUsuario::class)->restringirHistoriasGestionables($sub, $usuario);
                });

                // Condición B: el apunte es del propio usuario (privados solo visibles para el autor)
                $q->orWhere('plan_apuntes.autor_id', $usuario->id);
            });
        });
    }

    protected $fillable = [
        'historia_id',
        'plan_id',
        'autor_id',
        'fecha',
        'tipo',
        'apuntable_type',
        'apuntable_id',
        'contenido',
        'visibilidad',
        'cita_id',
        'evento_agenda_id',
        'fuente',
        'derivacion_id',
    ];

    protected $casts = [
        'fecha' => 'date',
        'tipo' => TipoApunte::class,
        'visibilidad' => VisibilidadApunte::class,
    ];

    // -------------------------------------------------------------------------
    // Relaciones
    // -------------------------------------------------------------------------

    /**
     * Cita que atiende este apunte (la completa si es el primero).
     *
     * @return BelongsTo<Cita, $this>
     */
    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'cita_id');
    }

    /**
     * Encargo profesional desde el que se registró el apunte (EA-5).
     *
     * @return BelongsTo<Derivacion, $this>
     */
    public function derivacion(): BelongsTo
    {
        return $this->belongsTo(Derivacion::class, 'derivacion_id');
    }

    /**
     * Marca del timeline para un apunte registrado desde un encargo profesional (EA-6):
     * «Encargo · {área} · {centro}». Null si no viene de un encargo.
     *
     * Conviene cargar antes `derivacion.area` y `derivacion.centroDestino`.
     *
     * @return string|null
     */
    public function marcaEncargo(): ?string
    {
        $encargo = $this->derivacion_id !== null ? $this->derivacion : null;
        if ($encargo === null) {
            return null;
        }

        return implode(' · ', array_filter([
            'Encargo',
            $encargo->area->nombre ?? 'Sin área',
            $encargo->centroDestino?->nombre,
        ]));
    }

    /**
     * Evento de agenda (mesa de caso, coordinación) del que nace el apunte.
     *
     * @return BelongsTo<EventoAgenda, $this>
     */
    public function eventoAgenda(): BelongsTo
    {
        return $this->belongsTo(EventoAgenda::class, 'evento_agenda_id');
    }

    /**
     * Historia Social a la que pertenece el apunte.
     *
     * @return BelongsTo<HistoriaSocial, $this>
     */
    public function historia(): BelongsTo
    {
        return $this->belongsTo(HistoriaSocial::class, 'historia_id');
    }

    /**
     * Plan de intervención en curso cuando se creó el apunte (opcional).
     *
     * @return BelongsTo<PlanDeIntervencion, $this>
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(PlanDeIntervencion::class, 'plan_id');
    }

    /**
     * Autor del apunte.
     *
     * @return BelongsTo<User, $this>
     */
    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autor_id');
    }

    /**
     * Entidad concreta vinculada (polimórfica).
     */
    public function apuntable(): MorphTo
    {
        return $this->morphTo();
    }

    // -------------------------------------------------------------------------
    // Métodos
    // -------------------------------------------------------------------------

    /**
     * ID del ciudadano titular de la historia social asociada al apunte.
     * Resuelve directamente vía historia_id para evitar dependencia del plan.
     */
    public function getCiudadanoId(): ?int
    {
        return HistoriaSocial::withoutGlobalScopes()
            ->where('id', $this->historia_id)
            ->value('ciudadano_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * Devuelve los apuntes visibles para un usuario dado.
     *
     * Los apuntes privados solo son visibles para su autor.
     * Los apuntes de visibilidad profesionales o ciudadano son visibles para todos.
     *
     * @param Builder<self> $query
     * @param int $usuarioId ID del usuario que consulta.
     *
     * @return Builder<self>
     */
    public function scopeVisiblesParaUsuario(Builder $query, int $usuarioId): Builder
    {
        return $query->where(function (Builder $q) use ($usuarioId) {
            $q->where('visibilidad', '!=', VisibilidadApunte::Privada->value)
                ->orWhere('autor_id', $usuarioId);
        });
    }

    /**
     * Resumen de auditoría según el tipo de apunte, sin el contenido (U3).
     *
     * @param AccionAuditEnum $accion
     * @param array<string, mixed> $antes
     * @param array<string, mixed> $despues
     *
     * @return string|null
     */
    public function resumenAuditoria(AccionAuditEnum $accion, array $antes, array $despues): ?string
    {
        $tipo = $this->tipo?->conArticulo() ?? 'un apunte';

        return match ($accion) {
            AccionAuditEnum::Crear => "Registró {$tipo}",
            AccionAuditEnum::Editar => "Modificó {$tipo}",
            AccionAuditEnum::Eliminar => "Eliminó {$tipo}",
            default => null,
        };
    }
}
