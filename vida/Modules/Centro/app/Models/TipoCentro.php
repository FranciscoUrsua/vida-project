<?php

namespace Modules\Centro\Models;

use App\Models\UnidadOrganizativa;
use App\Traits\Versionable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use LogicException;
use Modules\Agenda\Enums\ModoAgenda;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Enums\ModoAsignacionReferenciaCentro;
use Modules\Centro\Traits\TieneDenominaciones;
use Modules\Intervencion\Models\TipoFicha;
use Modules\Intervencion\Models\TipoPlan;
use Modules\Prestaciones\Models\Prestacion;

/**
 * Tipo de centro: la fuente de la configuración común a todos sus centros.
 *
 * Define la UO funcional de la que dependen sus centros (RN-03), su público,
 * su catálogo y sus reglas de asignación (RN-09). El centro solo personaliza
 * lo que el tipo permite; la configuración se lee siempre por
 * ConfiguracionEfectivaCentro (RN-05).
 *
 * Restricciones de dominio: el código es inmutable (RN-02) y un tipo con centros
 * activos no se da de baja (RN-11). Los tipos nunca se borran: la baja es lógica.
 *
 * @property int $id
 * @property string $codigo Clave interna inmutable.
 * @property string $nombre Caché de la denominación vigente.
 * @property string $siglas Caché de la denominación vigente.
 * @property int $unidad_organizativa_id UO funcional.
 * @property bool $inscripcion_libre
 * @property ModoAsignacionReferenciaCentro $modo_asignacion_referencia
 * @property int $ventana_reparto_meses
 * @property int $meses_inactividad_caso
 * @property bool $permite_restriccion_en_centro
 * @property string|null $protocolo
 * @property bool $intervencion_comunitaria Valor del tipo de la intervención comunitaria (sobrescribible).
 * @property int $duracion_maxima_evento_min Parámetros de la intervención comunitaria (sobrescribibles, DS-2026-12-02-01 a 07).
 * @property int $desplazamiento_maximo_min Por trayecto: la ida y la vuelta, cada una.
 * @property int $desplazamiento_ida_defecto_min
 * @property int $desplazamiento_vuelta_defecto_min
 * @property int $ventana_portada_dias
 * @property int $duracion_reunion_defecto_min
 * @property int $duracion_sesion_defecto_min
 * @property int $duracion_cita_min Duración de cada hueco de la rejilla de citas (DS-2026-12-03-07).
 * @property int $porcentaje_urgencias Huecos de cada franja reservados para urgencias.
 * @property int|null $tipo_slot_citas_id Tipo de slot de la rejilla; sin él no se generan huecos.
 * @property bool $usa_encuestas_satisfaccion Si sus centros usan las encuestas de satisfacción de VIDA (solo tipo, RN-04 de encuestas).
 * @property ModoAgenda $modo_agenda Modo de agenda de sus centros (P1 del cierre de la 1.0: el tipo manda).
 * @property int|null $tipo_slot_resto_id Tipo del resto de un hueco que un ajuste cubre solo en parte.
 * @property list<string> $roles_con_cita Nombres de los roles que tienen cita en sus centros (DS-2026-12-02-12).
 * @property bool $activo
 * @property Carbon $fecha_alta
 * @property Carbon|null $fecha_baja
 * @property-read UnidadOrganizativa $unidadOrganizativa
 */
class TipoCentro extends Model
{
    /** Configuración de un tipo de centro nuevo cuando no se dice otra (addenda §6.1). */
    public const CONFIGURACION_COMUN = [
        'inscripcion_libre' => false,
        'modo_asignacion_referencia' => 'quien_abre',
        'ventana_reparto_meses' => 12,
        'meses_inactividad_caso' => 6,
        'permite_restriccion_en_centro' => false,
    ];

    use TieneDenominaciones;
    use Versionable;

    protected $table = 'tipos_centro';

    protected $fillable = [
        'codigo',
        'nombre',
        'siglas',
        'unidad_organizativa_id',
        'inscripcion_libre',
        'modo_asignacion_referencia',
        'ventana_reparto_meses',
        'meses_inactividad_caso',
        'permite_restriccion_en_centro',
        'protocolo',
        'intervencion_comunitaria',
        'duracion_maxima_evento_min',
        'desplazamiento_maximo_min',
        'desplazamiento_ida_defecto_min',
        'desplazamiento_vuelta_defecto_min',
        'ventana_portada_dias',
        'duracion_reunion_defecto_min',
        'duracion_sesion_defecto_min',
        'roles_con_cita',
        'duracion_cita_min',
        'porcentaje_urgencias',
        'tipo_slot_citas_id',
        'tipo_slot_resto_id',
        'modo_agenda',
        'usa_encuestas_satisfaccion',
        'activo',
        'fecha_alta',
        'fecha_baja',
    ];

    /** @var array<string, mixed> Valores por defecto en memoria, iguales a los de la columna */
    protected $attributes = [
        'inscripcion_libre' => false,
        'modo_asignacion_referencia' => 'sorteo',
        'ventana_reparto_meses' => 12,
        'meses_inactividad_caso' => 6,
        'permite_restriccion_en_centro' => false,
        'intervencion_comunitaria' => false,
        'duracion_maxima_evento_min' => 240,
        'desplazamiento_maximo_min' => 60,
        'desplazamiento_ida_defecto_min' => 30,
        'desplazamiento_vuelta_defecto_min' => 30,
        'ventana_portada_dias' => 14,
        'duracion_reunion_defecto_min' => 60,
        'duracion_sesion_defecto_min' => 120,
        'roles_con_cita' => '["intervencion","consulta_profesional"]',
        'duracion_cita_min' => 30,
        'porcentaje_urgencias' => 20,
        'modo_agenda' => 'estandar',
        'usa_encuestas_satisfaccion' => false,
        'activo' => true,
    ];

    protected $casts = [
        'inscripcion_libre' => 'boolean',
        'modo_asignacion_referencia' => ModoAsignacionReferenciaCentro::class,
        'ventana_reparto_meses' => 'integer',
        'meses_inactividad_caso' => 'integer',
        'permite_restriccion_en_centro' => 'boolean',
        'intervencion_comunitaria' => 'boolean',
        'duracion_maxima_evento_min' => 'integer',
        'desplazamiento_maximo_min' => 'integer',
        'desplazamiento_ida_defecto_min' => 'integer',
        'desplazamiento_vuelta_defecto_min' => 'integer',
        'ventana_portada_dias' => 'integer',
        'duracion_reunion_defecto_min' => 'integer',
        'duracion_sesion_defecto_min' => 'integer',
        'roles_con_cita' => 'array',
        'duracion_cita_min' => 'integer',
        'porcentaje_urgencias' => 'integer',
        'modo_agenda' => ModoAgenda::class,
        'usa_encuestas_satisfaccion' => 'boolean',
        'activo' => 'boolean',
        'fecha_alta' => 'date',
        'fecha_baja' => 'date',
    ];

    /**
     * Protege el código (RN-02) y la baja con centros activos (RN-11).
     *
     * @throws LogicException
     */
    protected static function booted(): void
    {
        static::updating(function (self $tipo): void {
            $tipo->impedirCambioDeCodigo();
            $tipo->impedirBajaConCentrosActivos();
        });

        static::deleting(function (): void {
            throw new LogicException('Los tipos de centro no se borran: se dan de baja (RN-11).');
        });
    }

    /** @return array{0: model-property<static>, 1: model-property<static>} */
    public function columnasCacheDenominacion(): array
    {
        return ['nombre', 'siglas'];
    }

    // -------------------------------------------------------------------------
    // Relaciones
    // -------------------------------------------------------------------------

    /**
     * UO funcional que coordina el servicio (RN-03).
     *
     * @return BelongsTo<UnidadOrganizativa, $this>
     */
    public function unidadOrganizativa(): BelongsTo
    {
        return $this->belongsTo(UnidadOrganizativa::class, 'unidad_organizativa_id');
    }

    /** @return HasMany<Centro, $this> */
    public function centros(): HasMany
    {
        return $this->hasMany(Centro::class, 'tipo_centro_id');
    }

    /**
     * Público destinatario del tipo.
     *
     * @return BelongsToMany<SegmentoPoblacion, $this>
     */
    public function segmentos(): BelongsToMany
    {
        return $this->belongsToMany(SegmentoPoblacion::class, 'tipo_centro_segmento_poblacion', 'tipo_centro_id', 'segmento_poblacion_id');
    }

    /**
     * Tipos de plan de intervención que se pueden abrir en sus centros.
     *
     * @return BelongsToMany<TipoPlan, $this>
     */
    public function tiposPlan(): BelongsToMany
    {
        return $this->belongsToMany(TipoPlan::class, 'tipo_centro_tipo_plan', 'tipo_centro_id', 'tipo_plan_id');
    }

    /**
     * Fichas de valoración disponibles en sus centros; sin filas, todas.
     *
     * @return BelongsToMany<TipoFicha, $this>
     */
    public function tiposFicha(): BelongsToMany
    {
        return $this->belongsToMany(TipoFicha::class, 'tipo_centro_tipo_ficha', 'tipo_centro_id', 'tipo_ficha_id');
    }

    /**
     * Tipos de slot que pueden usar sus centros: los de los ajustes de la supervisión al
     * cuadrante (B8). Sin ninguno, el tipo no ofrece ajustes.
     *
     * @return BelongsToMany<TipoSlot, $this>
     */
    public function tiposSlot(): BelongsToMany
    {
        return $this->belongsToMany(TipoSlot::class, 'tipo_centro_tipo_slot', 'tipo_centro_id', 'tipo_slot_id')->withTimestamps();
    }

    /**
     * Tipo de slot con que se genera la rejilla de citas de sus centros.
     *
     * @return BelongsTo<TipoSlot, $this>
     */
    public function tipoSlotCitas(): BelongsTo
    {
        return $this->belongsTo(TipoSlot::class, 'tipo_slot_citas_id');
    }

    /**
     * Tipo de slot del resto de un hueco de cita que un ajuste de la supervisión cubre solo en
     * parte (DS-2026-12-03-07: «tiempo de trabajo personal»).
     *
     * @return BelongsTo<TipoSlot, $this>
     */
    public function tipoSlotResto(): BelongsTo
    {
        return $this->belongsTo(TipoSlot::class, 'tipo_slot_resto_id');
    }

    /**
     * Catálogo de prestaciones del tipo (`prestacion_tipo_centro`).
     *
     * @return BelongsToMany<Prestacion, $this>
     */
    public function prestaciones(): BelongsToMany
    {
        return $this->belongsToMany(Prestacion::class, 'prestacion_tipo_centro', 'tipo_centro_id', 'prestacion_id');
    }

    // -------------------------------------------------------------------------
    // Scopes
    // -------------------------------------------------------------------------

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    // -------------------------------------------------------------------------
    // Invariantes
    // -------------------------------------------------------------------------

    /**
     * El código identifica al tipo para siempre (RN-02).
     *
     * @throws LogicException
     */
    private function impedirCambioDeCodigo(): void
    {
        if ($this->isDirty('codigo')) {
            throw new LogicException('El código de un tipo de centro no se puede cambiar (RN-02).');
        }
    }

    /**
     * Un tipo con centros activos no se da de baja (RN-11).
     *
     * @throws LogicException
     */
    private function impedirBajaConCentrosActivos(): void
    {
        if ($this->isDirty('activo') && ! $this->activo && $this->centros()->where('activo', true)->exists()) {
            throw new LogicException('No se puede dar de baja un tipo de centro con centros activos (RN-11).');
        }
    }
}
