<?php

namespace App\Services\Api;

use App\Models\Ciudadano;
use App\Models\RevelacionIdentidad;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;

/**
 * Servicio de reversión controlada de seudonimización.
 *
 * Implementa la 'tabla de correspondencias' alias → ciudadano_id
 * sin almacenarla: recorre los ciudadanos activos calculando el alias
 * en vuelo hasta encontrar coincidencia. La operación requiere el permiso
 * atómico 'ciudadano.revelar_identidad' y queda registrada en auditoría
 * con justificación obligatoria.
 *
 * Ver docs/anonimizacion.md § 6.3.
 */
class RevelacionIdentidadService
{
    public function __construct(private readonly GeneradorSeudonimos $seudonimos) {}

    /**
     * Resuelve un alias seudonimizado al ciudadano real.
     *
     * @param  string  $alias  Alias actual o histórico de ciudadano.
     * @param  int  $usuarioId  ID del usuario que solicita la revelación
     * @param  string  $justificacion  Motivo obligatorio — queda en auditoría
     *
     * @throws ValidationException Si justificacion está vacía
     * @throws AuthorizationException Si el usuario no tiene permiso ciudadano.revelar_identidad
     * @throws ModelNotFoundException Si ningún ciudadano activo coincide con el alias
     */
    public function revelarPorAlias(string $alias, int $usuarioId, string $justificacion): Ciudadano
    {
        if (trim($justificacion) === '') {
            throw ValidationException::withMessages([
                'justificacion' => 'La justificación es obligatoria para revelar una identidad',
            ]);
        }

        $usuario = User::findOrFail($usuarioId);

        if (! $usuario->can('ciudadano.revelar_identidad')) {
            throw new AuthorizationException(
                "El usuario {$usuarioId} no tiene el permiso 'ciudadano.revelar_identidad'"
            );
        }

        $ciudadano = $this->buscarPorAlias($alias);

        RevelacionIdentidad::create([
            'usuario_id' => $usuarioId,
            'accion' => 'revelar_identidad',
            'alias' => $alias,
            'ciudadano_id' => $ciudadano->id,
            'justificacion' => $justificacion,
        ]);

        return $ciudadano;
    }

    /**
     * Itera sobre los ciudadanos activos y computa el alias en vuelo para cada uno.
     *
     * La búsqueda es O(n) sobre los ciudadanos activos — apropiada para la operación
     * de revelación que es excepcional y privilegiada, no un hot path.
     *
     * @throws ModelNotFoundException Si ningún ciudadano produce el alias buscado
     */
    private function buscarPorAlias(string $alias): Ciudadano
    {
        $encontrado = Ciudadano::where('activo', true)
            ->get()
            ->first(function (Ciudadano $ciudadano) use ($alias): bool {
                if ($this->seudonimos->generar(
                    'ciudadano',
                    (string) $ciudadano->id,
                    'anonimizacion:supervision_interna',
                    1,
                ) === $alias) {
                    return true;
                }

                // Los aliases de 32 bits ya emitidos siguen siendo revelables por la vía operacional histórica.
                if (preg_match('/^CIU-[a-f0-9]{8}$/', $alias) !== 1) {
                    return false;
                }
                $aliasHistorico = 'CIU-'.substr(
                    hash_hmac('sha256', (string) $ciudadano->id, config('app.pseudonym_key')),
                    0,
                    8,
                );

                return hash_equals($aliasHistorico, $alias);
            });

        if ($encontrado === null) {
            throw (new ModelNotFoundException)->setModel(Ciudadano::class);
        }

        return $encontrado;
    }
}
