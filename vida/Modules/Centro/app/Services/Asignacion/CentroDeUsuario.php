<?php

namespace Modules\Centro\Services\Asignacion;

use App\Exceptions\ActuacionNoPermitida;
use App\Models\User;
use App\Services\AmbitoUsuario;
use DomainException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Session;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Centro\Models\Centro;

/**
 * Centro de trabajo de un usuario y supervisión de centros (RN-16, D1.6 y D1.8
 * de docs/modulo-tipo-centro.md).
 *
 * Los centros de un usuario son los de sus adscripciones directas vigentes (no
 * los de su ámbito). Las operaciones toman el centro de su contexto; sin
 * contexto, el centro activo: el elegido en la sesión o, por defecto, el de su
 * perfil horario de hoy, o el único que tenga.
 *
 * Las pantallas de supervisión trabajan sobre el centro supervisado, que puede
 * ser cualquiera de los de su ámbito (D1.8): por defecto el activo, y si no,
 * el que elija en el selector de supervisión.
 */
class CentroDeUsuario
{
    /** Clave de sesión con el centro elegido. */
    public const CLAVE_SESION = 'centro_activo_id';

    /** Clave de sesión con el centro elegido en las pantallas de supervisión. */
    public const CLAVE_SESION_SUPERVISION = 'centro_supervisado_id';

    public function __construct(private readonly AmbitoUsuario $ambito) {}

    /**
     * Centros por usuario, cacheados por petición: una página pregunta muchas veces
     * (menú, barra superior, policies) y cada vez era una consulta (techo de consultas).
     *
     * @var array<int, Collection<int, Centro>>
     */
    private array $centros = [];

    /**
     * Centro activo por usuario, centro elegido en la sesión y minuto.
     *
     * @var array<string, Centro|null>
     */
    private array $activos = [];

    /** Generación de AmbitoUsuario con la que se calculó lo guardado. */
    private int $generacionAmbito = 0;

    /**
     * Olvida lo calculado. Lo llama AppServiceProvider al cambiar perfiles horarios;
     * los cambios de adscripciones, centros y tipos llegan por AmbitoUsuario::olvidar(),
     * que es también lo que llaman los tests tras actualizaciones masivas sin eventos.
     */
    public function olvidar(): void
    {
        $this->centros = [];
        $this->activos = [];
    }

    private function vigilarAmbito(): void
    {
        if ($this->generacionAmbito !== $this->ambito->generacion()) {
            $this->olvidar();
            $this->generacionAmbito = $this->ambito->generacion();
        }
    }

    /**
     * Centros activos cuya UO es una adscripción vigente directa del usuario.
     *
     * @return Collection<int, Centro>
     */
    public function centros(?User $usuario): Collection
    {
        if ($usuario === null) {
            return new Collection;
        }

        $this->vigilarAmbito();

        return $this->centros[$usuario->id] ??= Centro::whereIn('unidad_organizativa_id', $usuario->adscripcionesVigentes()->select('unidad_organizativa_id'))
            ->where('activo', true)
            ->orderBy('nombre')
            ->get();
    }

    /**
     * Centro en que trabaja el usuario cuando la operación no tiene centro de contexto.
     *
     * Orden: el elegido en la sesión si sigue entre sus centros; el de su perfil
     * horario de hoy (con varios, el de la franja de la hora actual); el único que
     * tenga; si no, null.
     */
    public function centroActivo(?User $usuario): ?Centro
    {
        if ($usuario === null) {
            return null;
        }

        $this->vigilarAmbito();
        $elegido = Session::get(self::CLAVE_SESION);
        $clave = $usuario->id.'|'.$elegido.'|'.now()->format('Y-m-d H:i');
        if (! array_key_exists($clave, $this->activos)) {
            $this->activos[$clave] = $this->calcularCentroActivo($usuario, $elegido);
        }

        return $this->activos[$clave];
    }

    private function calcularCentroActivo(User $usuario, mixed $elegido): ?Centro
    {
        $centros = $this->centros($usuario);
        if ($centros->isEmpty()) {
            return null;
        }

        if ($elegido !== null && ($centro = $centros->firstWhere('id', (int) $elegido)) !== null) {
            return $centro;
        }

        // Perfiles horarios con franjas hoy (los keys del JSON son el día ISO como cadena)
        $hoy = (string) today()->isoWeekday();
        $conFranjasHoy = PerfilHorarioProfesional::activos()
            ->where('usuario_id', $usuario->id)
            ->whereIn('centro_id', $centros->pluck('id'))
            ->whereDate('vigente_desde', '<=', today()->toDateString())
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', today()->toDateString()))
            // Orden fijo: «el primero» es el más antiguo, no el que devuelva la base de datos
            ->orderBy('id')
            ->get()
            ->filter(fn (PerfilHorarioProfesional $perfil) => ! empty($perfil->horario_habitual[$hoy] ?? null));

        // Con varios (mañana en un centro, tarde en otro), el de la franja que contiene la hora
        // actual; sin franja a esta hora, el primero con franjas hoy (bloque F2 del encargo profesional)
        $ahora = now()->format('H:i');
        $deHoy = $conFranjasHoy->first(fn (PerfilHorarioProfesional $perfil) => collect((array) $perfil->horario_habitual[$hoy])
            ->contains(fn ($franja) => is_array($franja)
                && isset($franja['inicio'], $franja['fin'])
                && $franja['inicio'] <= $ahora && $ahora < $franja['fin']))
            ?? $conFranjasHoy->first();
        if ($deHoy !== null) {
            return $centros->firstWhere('id', $deHoy->centro_id);
        }

        return $centros->count() === 1 ? $centros->first() : null;
    }

    /**
     * Guarda en la sesión el centro elegido por el usuario.
     *
     * @throws DomainException Si no es uno de sus centros.
     */
    public function elegir(User $usuario, Centro $centro): void
    {
        if (! $this->centros($usuario)->contains('id', $centro->id)) {
            throw new DomainException('Solo puedes trabajar en un centro al que estás adscrito.');
        }

        Session::put(self::CLAVE_SESION, $centro->id);
        // Cambiar de centro de trabajo arrastra a las pantallas de supervisión
        Session::forget(self::CLAVE_SESION_SUPERVISION);
    }

    /**
     * Centros sobre los que el usuario puede abrir las pantallas de supervisión:
     * los de su ámbito si tiene `centro.supervisar` (D1.8); si no, sus centros.
     *
     * @return Collection<int, Centro>
     */
    public function centrosSupervisables(?User $usuario): Collection
    {
        if ($usuario === null) {
            return new Collection;
        }

        return $usuario->can('centro.supervisar')
            ? $this->ambito->centrosEnAmbito($usuario)
            : $this->centros($usuario);
    }

    /**
     * Centro de las pantallas de supervisión (Mi equipo, cuadrante, asignaciones…).
     *
     * Orden: el elegido en el selector de supervisión si sigue siendo supervisable;
     * el centro activo si lo es; si no, el primero de los supervisables; si no, null.
     */
    public function centroSupervisado(?User $usuario): ?Centro
    {
        $candidatos = $this->centrosSupervisables($usuario);
        if ($candidatos->isEmpty()) {
            return null;
        }

        $elegido = Session::get(self::CLAVE_SESION_SUPERVISION);
        if ($elegido !== null && ($centro = $candidatos->firstWhere('id', (int) $elegido)) !== null) {
            return $centro;
        }

        $activo = $this->centroActivo($usuario);
        if ($activo !== null && $candidatos->contains('id', $activo->id)) {
            return $candidatos->firstWhere('id', $activo->id);
        }

        return $candidatos->first();
    }

    /**
     * Guarda en la sesión el centro elegido en el selector de supervisión.
     *
     * @throws DomainException Si no es un centro que pueda supervisar.
     */
    public function elegirSupervisado(User $usuario, Centro $centro): void
    {
        if (! $this->centrosSupervisables($usuario)->contains('id', $centro->id)) {
            throw new DomainException('Solo puedes supervisar centros de tu ámbito.');
        }

        Session::put(self::CLAVE_SESION_SUPERVISION, $centro->id);
    }

    /**
     * Elige como supervisado el centro que pide un enlace (`?centro=`). Sin él, sigue el que hubiera;
     * si no lo supervisa, 404, como el resto de pantallas de un centro ajeno.
     */
    public function abrirSupervisado(User $usuario, int|string|null $centroId): void
    {
        if ($centroId === null || $centroId === '') {
            return;
        }

        $centro = Centro::find((int) $centroId);
        abort_unless($centro !== null && $this->supervisa($usuario, $centro), 404);

        $this->elegirSupervisado($usuario, $centro);
    }

    /** Si el usuario supervisa el centro: `centro.supervisar` y el centro en su ámbito (D1.8). */
    public function supervisa(User $usuario, Centro $centro): bool
    {
        return $usuario->can('centro.supervisar') && $this->ambito->incluyeCentro($usuario, $centro);
    }

    /** Si el usuario está adscrito directamente a la UO del centro (RN-15). */
    public function adscritoA(User $usuario, Centro $centro): bool
    {
        return $this->centros($usuario)->contains('id', $centro->id);
    }

    /**
     * Último centro activo de un usuario, sin depender de la sesión ni de su horario de hoy: el de su
     * adscripción vigente de inicio más reciente y, a igual fecha, la creada después (DS-2026-12-17-01).
     */
    public function ultimoCentro(User $usuario): ?Centro
    {
        $centros = $this->centros($usuario)->keyBy('unidad_organizativa_id');
        $ultima = $usuario->adscripcionesVigentes()
            ->whereIn('unidad_organizativa_id', $centros->keys())
            ->orderByDesc('fecha_inicio')
            ->orderByDesc('id')
            ->first();

        return $ultima === null ? null : $centros->get($ultima->unidad_organizativa_id);
    }

    /**
     * Rechaza una operación de atención individual si el usuario no está adscrito
     * al centro en que se hace (RN-15). Ocultar el botón no basta.
     *
     * @param Centro|null $centro Centro de la operación; null si no lo hay.
     *
     * @throws DomainException
     */
    public function exigirAtencion(User $usuario, ?Centro $centro): void
    {
        if ($centro !== null && $this->adscritoA($usuario, $centro)) {
            return;
        }

        throw new DomainException($this->motivoSinActuacion($usuario, $centro));
    }

    /**
     * Si el usuario puede hacer una actuación sobre una persona en el centro de la operación
     * (RN-15 ampliada por R1, 23 nov 2026): valoraciones, escalas, planes, seguimientos,
     * derivaciones, solicitudes de prestación, prescripciones, informes, subida de documentos,
     * además de abrir historias, citas, atención, apuntes e inscripciones.
     *
     * El centro de la operación es el de su contexto (el del plan, la cita, la actividad…) y, sin
     * contexto, el centro activo del usuario (RN-16). Es la única comprobación de R1: la usan la
     * interfaz, para no ofrecer la actuación, y el servidor, al abrir el formulario y al guardar.
     *
     * @param Centro|null $contexto Centro del contexto de la operación, si lo tiene.
     */
    public function puedeActuar(?User $usuario, ?Centro $contexto = null): bool
    {
        if ($usuario === null) {
            return false;
        }

        $centro = $contexto ?? $this->centroActivo($usuario);

        return $centro !== null && $this->adscritoA($usuario, $centro);
    }

    /**
     * Rechaza la actuación si el usuario no puede hacerla en el centro de la operación (R1).
     *
     * @param Centro|null $contexto Centro del contexto de la operación, si lo tiene.
     *
     * @throws DomainException Con el mensaje de RN-15.
     */
    public function exigirActuacion(User $usuario, ?Centro $contexto = null): void
    {
        $this->exigirAtencion($usuario, $contexto ?? $this->centroActivo($usuario));
    }

    /**
     * Rechaza la apertura de una pantalla de actuación (R1: «al abrir el formulario») con un 403
     * que muestra el mensaje de RN-15.
     *
     * @param Centro|null $contexto Centro del contexto de la operación, si lo tiene.
     *
     * @throws ActuacionNoPermitida
     */
    public function exigirActuacionAlAbrir(User $usuario, ?Centro $contexto = null): void
    {
        $centro = $contexto ?? $this->centroActivo($usuario);

        if (! $this->puedeActuar($usuario, $centro)) {
            throw new ActuacionNoPermitida($this->motivoSinActuacion($usuario, $centro));
        }
    }

    /**
     * Si el usuario no está adscrito a ningún centro: la Historia Social y la ficha se le
     * muestran en modo lectura, sin ninguna actuación (R1).
     */
    public function sinCentro(?User $usuario): bool
    {
        return $this->centros($usuario)->isEmpty();
    }

    /**
     * Mensaje de RN-15 para un usuario que no puede actuar en un centro.
     *
     * Sin ningún centro, o con centros pero no este, los dos mensajes de la regla. Con varios
     * centros y ninguno activo (sin perfil horario hoy ni elección en la sesión), se le pide
     * que elija el centro de trabajo en la barra superior.
     *
     * @param Centro|null $centro Centro de la operación (null si no se ha podido resolver).
     */
    public function motivoSinActuacion(?User $usuario, ?Centro $centro): string
    {
        if ($this->centros($usuario)->isEmpty()) {
            return 'Para atender a ciudadanos tienes que estar adscrito a un centro.';
        }

        return $centro === null
            ? 'Elige en la barra superior el centro en el que estás trabajando.'
            : 'Para atender a ciudadanos tienes que estar adscrito a este centro.';
    }
}
