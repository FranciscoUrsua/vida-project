<?php

namespace Modules\Comunicaciones\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Modules\Comunicaciones\Enums\CanalAviso;
use Modules\Comunicaciones\Enums\EstadoEnvio;

/**
 * Registro auxiliar de un aviso: sin versionado ni baja lógica, los simulados se purgan.
 *
 * @property int $id
 * @property string $tipo
 * @property CanalAviso|null $canal
 * @property int|null $user_id
 * @property string|null $referencia
 * @property EstadoEnvio $estado
 * @property string|null $texto
 * @property string|null $error
 * @property Carbon|null $enviado_en
 * @property Carbon $created_at
 * @property-read User|null $usuario
 */
class EnvioAviso extends Model
{
    protected $table = 'envios_aviso';

    /** @var list<string> */
    protected $fillable = ['tipo', 'canal', 'user_id', 'referencia', 'estado', 'texto', 'error', 'enviado_en'];

    /** @var array<string, string> */
    protected $casts = [
        'canal' => CanalAviso::class,
        'estado' => EstadoEnvio::class,
        'enviado_en' => 'datetime',
    ];

    /** @return BelongsTo<User, $this> */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * El texto con los enlaces enmascarados: un token o una firma en una URL no se enseña ni en la
     * bandeja de pruebas.
     */
    public function textoVisible(): ?string
    {
        if ($this->texto === null) {
            return null;
        }

        return (string) preg_replace_callback('~https?://\S+~', function (array $url): string {
            $enmascarada = preg_replace('~((?:token|signature|firma|codigo)=)[^&\s]+~i', '$1••••', $url[0]);

            return (string) preg_replace('~[A-Za-z0-9_\-]{20,}~', '••••', (string) $enmascarada);
        }, $this->texto);
    }
}
