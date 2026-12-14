<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Una carga de un paquete municipal (`vida:municipio:cargar`). La última dice qué paquete tiene la
 * instalación; la consultan `vida:municipio:estado` y los mundos de demo.
 *
 * @property int $id
 * @property string $slug
 * @property int $version
 * @property string $usuario
 * @property int|null $user_id
 * @property list<string> $modulos
 * @property array<string, mixed> $resumen
 * @property Carbon $created_at
 */
class MunicipioPaquete extends Model
{
    protected $table = 'municipio_paquetes';

    protected $fillable = ['slug', 'version', 'usuario', 'user_id', 'modulos', 'resumen'];

    protected $casts = [
        'version' => 'integer',
        'modulos' => 'array',
        'resumen' => 'array',
    ];

    public static function ultimo(): ?self
    {
        return self::query()->latest('id')->first();
    }
}
