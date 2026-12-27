<?php

namespace App\Services\Auth;

use App\Enums\AccionAuditEnum;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Modules\Organizacion\Models\Configuracion;
use Modules\Organizacion\Services\ConfiguracionService;

/**
 * Única política de contraseñas de la aplicación, configurable por la administración del sistema
 * (Usuarios y permisos §2.10). La usan el alta, la asignación, el cambio propio, la recuperación
 * y el administrador inicial.
 *
 * Sin configuración guardada rige `INICIAL`: una instalación que se actualiza no tiene que hacer
 * nada. Los 12 caracteres son también el suelo configurable (DS-2026-12-27-05). `Configuracion`
 * llama a `normalizar()` al guardar, así que ninguna vía deja una política inválida.
 *
 * @phpstan-type Parametros array{longitud_minima: int, letras: bool, numeros: bool, mayusculas_minusculas: bool, simbolos: bool}
 */
class PoliticaContrasenas
{
    public const CLAVE = 'politica_contrasenas';

    public const LONGITUD_SUELO = 12;

    /** Bcrypt solo tiene en cuenta 72 bytes; un mínimo mayor no añadiría seguridad. */
    public const LONGITUD_TECHO = 64;

    /** @var Parametros */
    public const INICIAL = [
        'longitud_minima' => self::LONGITUD_SUELO,
        'letras' => true,
        'numeros' => true,
        'mayusculas_minusculas' => false,
        'simbolos' => false,
    ];

    private const LONGITUD_GENERADA = 16;

    public function __construct(
        private readonly ConfiguracionService $configuracion,
        private readonly AuditService $auditoria,
    ) {}

    /** @return Parametros */
    public function parametros(): array
    {
        $guardada = $this->configuracion->get(self::CLAVE);
        if ($guardada === null) {
            return self::INICIAL;
        }

        try {
            return self::normalizar($guardada);
        } catch (ValidationException $e) {
            // Solo si se escribió en la tabla sin pasar por el modelo
            report($e);

            return self::INICIAL;
        }
    }

    public function regla(): Password
    {
        $parametros = $this->parametros();
        $regla = Password::min($parametros['longitud_minima']);

        if ($parametros['letras']) {
            $regla->letters();
        }
        if ($parametros['numeros']) {
            $regla->numbers();
        }
        if ($parametros['mayusculas_minusculas']) {
            $regla->mixedCase();
        }
        if ($parametros['simbolos']) {
            $regla->symbols();
        }

        return $regla;
    }

    /** Requisitos en lenguaje natural: «mínimo 12 caracteres, con letras y números». */
    public function descripcion(): string
    {
        $parametros = $this->parametros();
        $requisitos = array_keys(array_filter([
            'letras' => $parametros['letras'] && ! $parametros['mayusculas_minusculas'],
            'mayúsculas, minúsculas' => $parametros['mayusculas_minusculas'] && ($parametros['numeros'] || $parametros['simbolos']),
            'mayúsculas y minúsculas' => $parametros['mayusculas_minusculas'] && ! $parametros['numeros'] && ! $parametros['simbolos'],
            'números' => $parametros['numeros'],
            'símbolos' => $parametros['simbolos'],
        ]));
        $longitud = "mínimo {$parametros['longitud_minima']} caracteres";

        return $requisitos === [] ? $longitud : $longitud.', con '.collect($requisitos)->join(', ', ' y ');
    }

    /** Contraseña aleatoria que cumple la política vigente, por exigente que sea. */
    public function generar(): string
    {
        $parametros = $this->parametros();
        $longitud = max(self::LONGITUD_GENERADA, $parametros['longitud_minima']);

        // `Str::password()` no garantiza mayúsculas y minúsculas a la vez: se repite hasta que cumpla
        do {
            $contrasena = Str::password($longitud, symbols: $parametros['simbolos']);
        } while (Validator::make(['password' => $contrasena], ['password' => [$this->regla()]])->fails());

        return $contrasena;
    }

    /**
     * Guarda la política y deja constancia de quién la cambió. No obliga a nadie a cambiar su
     * contraseña: rige desde la siguiente que se establezca.
     *
     * @param array<string, mixed> $parametros
     *
     * @throws ValidationException Si la política no es válida.
     */
    public function guardar(User $actor, array $parametros): void
    {
        Gate::forUser($actor)->authorize('gestionarPoliticaContrasenas');

        $nueva = self::normalizar($parametros);
        $anterior = $this->parametros();

        DB::transaction(function () use ($actor, $nueva, $anterior): void {
            $registro = Configuracion::updateOrCreate(['clave' => self::CLAVE], [
                'valor' => json_encode($nueva, JSON_THROW_ON_ERROR),
                'tipo' => 'json',
                'descripcion' => 'Política de contraseñas: se cambia con el botón «Política de contraseñas»',
            ]);

            if ($nueva !== $anterior) {
                $this->auditoria->registrarEvento(AccionAuditEnum::CambioPoliticaContrasenas, $actor, $registro, [
                    'antes' => $anterior,
                    'despues' => $nueva,
                ]);
            }
        });
    }

    /**
     * @return Parametros
     *
     * @throws ValidationException Si falta algún parámetro o no es válido.
     */
    public static function normalizar(mixed $parametros): array
    {
        $datos = Validator::make(is_array($parametros) ? $parametros : [], [
            'longitud_minima' => ['required', 'integer', 'min:'.self::LONGITUD_SUELO, 'max:'.self::LONGITUD_TECHO],
            'letras' => ['required', 'boolean'],
            'numeros' => ['required', 'boolean'],
            'mayusculas_minusculas' => ['required', 'boolean'],
            'simbolos' => ['required', 'boolean'],
        ], attributes: [
            'longitud_minima' => 'longitud mínima',
            'numeros' => 'números',
            'mayusculas_minusculas' => 'mayúsculas y minúsculas',
            'simbolos' => 'símbolos',
        ])->validate();

        if ($datos['mayusculas_minusculas'] && ! $datos['letras']) {
            throw ValidationException::withMessages([
                'mayusculas_minusculas' => 'Para exigir mayúsculas y minúsculas hay que exigir letras.',
            ]);
        }

        return [
            'longitud_minima' => (int) $datos['longitud_minima'],
            'letras' => (bool) $datos['letras'],
            'numeros' => (bool) $datos['numeros'],
            'mayusculas_minusculas' => (bool) $datos['mayusculas_minusculas'],
            'simbolos' => (bool) $datos['simbolos'],
        ];
    }
}
