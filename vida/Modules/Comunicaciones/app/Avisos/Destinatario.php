<?php

namespace Modules\Comunicaciones\Avisos;

use App\Models\User;
use Modules\Comunicaciones\Enums\CanalAviso;

/**
 * A quién va un aviso y por dónde se le puede llegar. El canal preferido existe para cuando VIDA
 * avise a ciudadanos; en la 1.0 nadie lo pide ni lo guarda (P9e).
 */
final readonly class Destinatario
{
    public function __construct(
        public ?int $userId = null,
        public ?string $referencia = null,
        public ?string $correo = null,
        public ?string $telefono = null,
        public ?CanalAviso $preferido = null,
    ) {}

    public static function deUsuario(User $usuario): self
    {
        return new self(
            userId: $usuario->id,
            correo: filled($usuario->email) ? $usuario->email : null,
            telefono: $usuario->profesional?->telefono_profesional ?: null,
        );
    }

    public function datoPara(CanalAviso $canal): ?string
    {
        $dato = $canal === CanalAviso::Correo ? $this->correo : $this->telefono;

        return filled($dato) ? $dato : null;
    }
}
