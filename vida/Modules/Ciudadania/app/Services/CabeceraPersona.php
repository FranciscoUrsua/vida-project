<?php

namespace Modules\Ciudadania\Services;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\Scopes\AmbitoUoScope;
use App\Models\User;
use App\Services\PresentacionPersona;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\InscripcionCentro;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Ciudadania\Enums\ImplicacionFuncional;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\TipoRelacion;
use Modules\Ciudadania\Support\ColectivosCalculados;
use Modules\Intervencion\Models\AsignacionProfesional;
use Modules\Intervencion\Models\PlanDeIntervencion;

/**
 * Reúne los datos de la cabecera de una persona para un usuario (cabecera de la persona, C1–C6).
 *
 * Quien llama ya ha autorizado a la persona (`AccesoExpediente`). Aquí se decide qué se muestra:
 * nada reservado de la Historia Social ni de los planes (C1: ni apuntes, ni valoraciones, ni
 * objetivos, ni motivos de cita, ni prestaciones); los colectivos calculados, nunca violencia de
 * género (C3); centros, citas y planes del CIAM con normalidad (C4); de un menor, solo iniciales y
 * los datos de su padre, madre o tutor, que se dejan fuera del DTO y no solo de la vista (C5); y
 * cada botón solo si el usuario pasaría la comprobación de la pantalla de destino (C6).
 *
 * Restricción de dominio (CLAUDE.md §3): un representante de un colectivo protegido que el usuario
 * no puede ver sale como «Representante con protección especial», sin datos (C8).
 */
class CabeceraPersona
{
    /** Implicaciones que cuentan como representante legal de un adulto. */
    private const REPRESENTANTE_ADULTO = [ImplicacionFuncional::Representante, ImplicacionFuncional::TutorLegal];

    /** De un menor, además, el padre o la madre (decisión del desarrollador, 30 nov 2026). */
    private const REPRESENTANTE_MENOR = [ImplicacionFuncional::Representante, ImplicacionFuncional::TutorLegal, ImplicacionFuncional::Progenitor];

    /**
     * Datos de la cabecera.
     *
     * @param Ciudadano $ciudadano Persona ya autorizada.
     * @param User $usuario Quien consulta.
     * @param CarbonInterface|null $hoy Fecha de referencia (para los tests).
     *
     * @return CabeceraPersonaDatos
     */
    public function para(Ciudadano $ciudadano, User $usuario, ?CarbonInterface $hoy = null): CabeceraPersonaDatos
    {
        $hoy ??= Carbon::now();
        $esMenor = ColectivosCalculados::esMenor($ciudadano, $hoy);
        $historia = $this->historia($ciudadano);
        $documento = $esMenor ? null : $ciudadano->documentoVigente()->first();

        return new CabeceraPersonaDatos(
            ciudadanoId: $ciudadano->id,
            esMenor: $esMenor,
            nombre: $esMenor ? $this->iniciales($ciudadano) : $ciudadano->nombre_completo,
            fechaNacimiento: $esMenor || blank($ciudadano->fecha_nacimiento) ? null : Carbon::parse($ciudadano->fecha_nacimiento)->format('d/m/Y'),
            edad: $esMenor ? null : ColectivosCalculados::edad($ciudadano, $hoy),
            documento: $documento ? mb_strtoupper($documento->tipo).' '.$documento->valor : null,
            documentoVerificado: (bool) $documento?->verificado,
            direccion: $esMenor ? null : ($ciudadano->direccion_texto ?: null),
            direccionVerificada: ! $esMenor && $ciudadano->tieneResidenciaVerificada(),
            telefono: $esMenor ? null : ($ciudadano->telefono ?: null),
            email: $esMenor ? null : ($ciudadano->email ?: null),
            colectivos: ColectivosCalculados::de($ciudadano, $hoy),
            representantes: $this->representantes($ciudadano, $usuario, $esMenor),
            centrosAsignados: $this->centrosAsignados($ciudadano),
            inscripciones: $this->inscripciones($ciudadano),
            referencia: $historia ? $this->referencia($historia) : null,
            historia: $historia ? $this->estadoHistoria($historia, $usuario) : null,
            planes: $historia ? $this->planes($historia, $usuario) : [],
            proximaCita: $this->proximaCita($ciudadano, $hoy),
            urlFicha: $usuario->can('view', $ciudadano) ? route('ciudadania.ciudadano.ficha', $ciudadano->id) : null,
            urlCita: $this->puedeDarCita($usuario) ? route('agenda.citas.nueva', ['ciudadano' => $ciudadano->id]) : null,
        );
    }

    /**
     * Iniciales del menor: primera letra del nombre y de cada apellido, en mayúsculas y con punto
     * («J. P. G.»).
     *
     * @param Ciudadano $ciudadano
     *
     * @return string
     */
    private function iniciales(Ciudadano $ciudadano): string
    {
        return collect([$ciudadano->nombre, $ciudadano->apellido1, $ciudadano->apellido2])
            ->filter(fn (?string $parte) => filled($parte))
            ->map(fn (string $parte) => mb_strtoupper(mb_substr(trim($parte), 0, 1)).'.')
            ->implode(' ');
    }

    /**
     * Historia Social de la persona (puede ser de otra UO: solo se lee su estado).
     *
     * @param Ciudadano $ciudadano
     *
     * @return HistoriaSocial|null
     */
    private function historia(Ciudadano $ciudadano): ?HistoriaSocial
    {
        return HistoriaSocial::withoutGlobalScope(AmbitoUoScope::class)
            ->where('ciudadano_id', $ciudadano->id)
            ->orderByRaw("estado = 'cerrada'")
            ->latest()
            ->first();
    }

    /**
     * Representantes vigentes. De un adulto basta nombre y relación; de un menor, sus datos de
     * contacto (C5). Uno protegido que no se puede ver, sin datos (C8).
     *
     * @param Ciudadano $ciudadano
     * @param User $usuario
     * @param bool $esMenor
     *
     * @return list<array<string, mixed>>
     */
    private function representantes(Ciudadano $ciudadano, User $usuario, bool $esMenor): array
    {
        $implicaciones = array_map(fn (ImplicacionFuncional $i) => $i->value, $esMenor ? self::REPRESENTANTE_MENOR : self::REPRESENTANTE_ADULTO);
        $slugs = TipoRelacion::whereIn('implicacion_funcional', $implicaciones)->pluck('slug');

        if ($slugs->isEmpty()) {
            return [];
        }

        return CiudadanoRelacion::where('ciudadano_id', $ciudadano->id)
            ->whereIn('tipo_relacion', $slugs)
            ->whereNull('fecha_fin')
            ->with([
                'ciudadanoRelacionado' => fn ($q) => $q->withoutGlobalScope(AmbitoUoScope::class)->with('documentoVigente'),
                'tipoRelacion',
            ])
            ->orderBy('fecha_inicio')
            ->get()
            ->filter(fn (CiudadanoRelacion $r) => $r->ciudadanoRelacionado !== null)
            ->map(function (CiudadanoRelacion $r) use ($usuario, $esMenor): array {
                $persona = $r->ciudadanoRelacionado;
                $relacion = $r->tipoRelacion->etiqueta ?? $r->tipo_relacion;

                if (! PresentacionPersona::visible($persona, $usuario)) {
                    return ['visible' => false, 'relacion' => $relacion];
                }

                $datos = ['visible' => true, 'relacion' => $relacion, 'nombre' => $persona->nombre_completo];

                if ($esMenor) {
                    $documento = $persona->documentoVigente;
                    $datos += [
                        'documento' => $documento ? mb_strtoupper($documento->tipo).' '.$documento->valor : null,
                        'documentoVerificado' => (bool) $documento?->verificado,
                        'direccion' => $persona->direccion_texto ?: null,
                        'direccionVerificada' => $persona->tieneResidenciaVerificada(),
                        'telefono' => $persona->telefono ?: null,
                        'email' => $persona->email ?: null,
                    ];
                }

                return $datos;
            })
            ->values()
            ->all();
    }

    /**
     * Centro asignado vigente por tipo de centro.
     *
     * @param Ciudadano $ciudadano
     *
     * @return list<array{tipo: string, centro: string}>
     */
    private function centrosAsignados(Ciudadano $ciudadano): array
    {
        return AsignacionCentro::vigentes()
            ->where('ciudadano_id', $ciudadano->id)
            ->with(['centro', 'tipoCentro'])
            ->get()
            ->map(fn (AsignacionCentro $a) => [
                'tipo' => (string) ($a->tipoCentro->nombre ?? ''),
                'centro' => (string) ($a->centro->nombre ?? '—'),
            ])
            ->values()
            ->all();
    }

    /**
     * Centros en los que la persona está inscrita (activas).
     *
     * @param Ciudadano $ciudadano
     *
     * @return list<string>
     */
    private function inscripciones(Ciudadano $ciudadano): array
    {
        return InscripcionCentro::activas()
            ->where('ciudadano_id', $ciudadano->id)
            ->with('centro')
            ->get()
            ->map(fn (InscripcionCentro $i) => (string) ($i->centro->nombre ?? '—'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Profesional de referencia vigente: nombre y puesto (cargo).
     *
     * @param HistoriaSocial $historia
     *
     * @return array{nombre: string, puesto: string|null}|null
     */
    private function referencia(HistoriaSocial $historia): ?array
    {
        $asignacion = AsignacionProfesional::vigente()
            ->where('historia_id', $historia->id)
            ->with('profesional.profesional.cargo')
            ->first();

        return $asignacion?->profesional
            ? ['nombre' => $asignacion->profesional->nombreVisible(), 'puesto' => $asignacion->profesional->profesional?->cargo?->nombre]
            : null;
    }

    /**
     * Estado de la Historia Social y enlace si el usuario puede abrirla (la ruta exige además el
     * rol `intervencion`, como la ficha).
     *
     * @param HistoriaSocial $historia
     * @param User $usuario
     *
     * @return array{estado: string, url: string|null}
     */
    private function estadoHistoria(HistoriaSocial $historia, User $usuario): array
    {
        $puede = $usuario->hasRole('intervencion') && $usuario->can('view', $historia);

        return [
            'estado' => $historia->estado === 'cerrada' ? 'Cerrada' : 'Abierta',
            'url' => $puede ? route('intervencion.ciudadano.show', $historia->id) : null,
        ];
    }

    /**
     * Planes vigentes, uno por tipo: solo el nombre del tipo (C2) y si el usuario puede abrirlo.
     *
     * @param HistoriaSocial $historia
     * @param User $usuario
     *
     * @return list<array{tipo: string, url: string|null}>
     */
    private function planes(HistoriaSocial $historia, User $usuario): array
    {
        $intervencion = $usuario->hasRole('intervencion');

        return PlanDeIntervencion::withoutGlobalScopes()
            ->with('tipoPlan')
            ->where('historia_id', $historia->id)
            ->vigentes()
            ->latest()
            ->get()
            ->unique(fn (PlanDeIntervencion $p) => $p->tipo_plan_id ?? 'sin_tipo_'.$p->id)
            ->map(fn (PlanDeIntervencion $p) => [
                'tipo' => (string) ($p->tipoPlan->nombre ?? 'Plan'),
                'url' => $intervencion && $usuario->can('view', $p) ? route('intervencion.plan.show', $p) : null,
            ])
            ->values()
            ->all();
    }

    /**
     * Primera cita futura confirmada: fecha, hora, centro y profesional. Ni tipo, ni motivo, ni notas.
     *
     * @param Ciudadano $ciudadano
     * @param CarbonInterface $ahora
     *
     * @return array{fecha: string, hora: string, centro: string, profesional: string, puesto: string|null}|null
     */
    private function proximaCita(Ciudadano $ciudadano, CarbonInterface $ahora): ?array
    {
        $cita = Cita::query()
            ->where('ciudadano_id', $ciudadano->id)
            ->where('estado', EstadoCita::Confirmada->value)
            ->where(fn ($q) => $q->whereDate('fecha', '>', $ahora->toDateString())
                ->orWhere(fn ($h) => $h->whereDate('fecha', $ahora->toDateString())->where('hora_inicio', '>=', $ahora->format('H:i:s'))))
            ->orderBy('fecha')
            ->orderBy('hora_inicio')
            ->with(['centro', 'profesional.profesional.cargo'])
            ->first();

        if ($cita === null) {
            return null;
        }

        return [
            'fecha' => $cita->fecha->format('d/m/Y'),
            'hora' => substr((string) $cita->hora_inicio, 0, 5),
            'centro' => (string) ($cita->centro->nombre ?? '—'),
            'profesional' => $cita->profesional?->nombreVisible() ?? '—',
            'puesto' => $cita->profesional?->profesional?->cargo?->nombre,
        ];
    }

    /**
     * Si el usuario puede dar cita: la misma comprobación que `CitaDirectaPage` (centro activo,
     * RN-15, y `SolicitudCitaPolicy::verBandeja`).
     *
     * @param User $usuario
     *
     * @return bool
     */
    private function puedeDarCita(User $usuario): bool
    {
        $centro = app(CentroDeUsuario::class)->centroActivo($usuario);

        return $centro !== null && Gate::forUser($usuario)->allows('verBandeja', [SolicitudCita::class, $centro]);
    }
}
