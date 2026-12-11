<?php

namespace Modules\Requisitos\Models;

use App\Traits\Auditable;
use DomainException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Services\RegistroTiposRequisito;
use Modules\Requisitos\Support\Condicion;

/**
 * «Para hacer esta acción en este ámbito, si la persona cumple esta condición, debe cumplirse este
 * requisito, con este nivel» (docs/modulo-consentimientos.md §7.1). Lo gestiona adm_sistema en
 * Filament. Un requisito nunca da acceso a nada (RN-12).
 *
 * Toda escritura se valida aquí (ámbito admitido por la acción, condición del catálogo, tipo
 * registrado y sus parámetros), venga de Filament o de un seeder.
 *
 * @property int $id
 * @property AccionRequisito $accion
 * @property AmbitoRequisito $ambito_tipo
 * @property int|null $ambito_id
 * @property array<string, mixed>|null $condicion
 * @property string $tipo_requisito
 * @property array<string, mixed> $parametros
 * @property NivelRequisito $nivel
 * @property string|null $descripcion
 * @property bool $activo
 * @property Carbon $created_at
 */
class RequisitoAccion extends Model
{
    use Auditable;

    protected $table = 'requisitos_accion';

    protected $fillable = [
        'accion',
        'ambito_tipo',
        'ambito_id',
        'condicion',
        'tipo_requisito',
        'parametros',
        'nivel',
        'descripcion',
        'activo',
    ];

    protected $casts = [
        'accion' => AccionRequisito::class,
        'ambito_tipo' => AmbitoRequisito::class,
        'condicion' => 'array',
        'parametros' => 'array',
        'nivel' => NivelRequisito::class,
        'activo' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $requisito): void {
            $requisito->validar();
        });
    }

    /**
     * @param Builder<self> $query
     *
     * @return Builder<self>
     */
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    /**
     * Condición como objeto; null si no tiene (aplica siempre).
     *
     * @throws DomainException Si la guardada no es del catálogo.
     */
    public function condicionObjeto(): ?Condicion
    {
        return $this->condicion ? Condicion::desdeArray($this->condicion) : null;
    }

    /** @throws DomainException */
    private function validar(): void
    {
        if (! $this->accion->admiteAmbito($this->ambito_tipo)) {
            throw new DomainException("La acción «{$this->accion->etiqueta()}» no admite el ámbito «{$this->ambito_tipo->etiqueta()}».");
        }

        if ($this->ambito_tipo->exigeId() !== ($this->ambito_id !== null)) {
            throw new DomainException($this->ambito_tipo->exigeId() ? 'Elige a qué se aplica el ámbito.' : 'Un requisito global no se limita a nada.');
        }

        if ($this->condicion) {
            $this->condicion = Condicion::desdeArray($this->condicion)->aArray();
        } else {
            $this->condicion = null;
        }

        $tipo = app(RegistroTiposRequisito::class)->tipo($this->tipo_requisito)
            ?? throw new DomainException('Tipo de requisito desconocido.');
        $tipo->validarParametros($this->parametros ?? [], $this->ambito_tipo, $this->ambito_id);
    }
}
