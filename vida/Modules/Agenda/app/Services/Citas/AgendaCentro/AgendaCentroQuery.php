<?php

namespace Modules\Agenda\Services\Citas\AgendaCentro;

use App\Models\CatalogoSistema;
use App\Models\User;
use App\Services\PresentacionPersona;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Modules\Agenda\Enums\CategoriaBloqueAgenda;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Agenda\Models\LineaCuadrante;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Services\Citas\ProfesionalesConCita;
use Modules\Centro\Models\Centro;
use Modules\Centro\Services\ConfiguracionEfectivaCentro;

/**
 * Lectura de la agenda de un centro para la recepción (paso 2 de
 * docs/instrucciones-cli/2026-12-agenda-centro.md). Solo lectura.
 *
 * La privacidad de RN-AC-04 se aplica aquí y no en la vista: lo que no debe verse no llega a
 * la estructura. De una cita nunca se cargan el motivo, el nombre interno del tipo ni la
 * intervención vinculada; de un evento interno, ni el título ni los ciudadanos (AC-2); de una
 * ausencia, ni el tipo (AC-1).
 *
 * Número fijo de consultas por rango, sea cual sea el número de profesionales (TF-AGC-30): las
 * consultas por día (horario del centro) no dependen de los profesionales.
 */
class AgendaCentroQuery
{
    private const ESTADOS_ANULADA = [EstadoCita::Cancelada, EstadoCita::Reprogramada, EstadoCita::Reasignada, EstadoCita::NoShowProfesional];

    public function __construct(private readonly ConfiguracionEfectivaCentro $configuracion) {}

    public function cargar(Centro $centro, CarbonImmutable $desde, CarbonImmutable $hasta, User $usuario, FiltrosAgendaCentro $filtros = new FiltrosAgendaCentro): AgendaCentro
    {
        $dias = $this->diasAbiertos($centro, $desde, $hasta);
        $rango = [$desde->toDateString(), $hasta->toDateString()];

        $profesionales = $this->profesionales($centro, $rango, $filtros->perfilId);
        $ids = $profesionales->keys()->all();

        $lineas = LineaCuadrante::query()
            ->whereIn('usuario_id', $ids)
            ->whereBetween('fecha', $rango)
            ->whereHas('cuadranteMes', fn ($q) => $q->where('estado', EstadoCuadrante::Publicado->value))
            ->get(['id', 'usuario_id', 'centro_id', 'fecha', 'franjas', 'anulada'])
            ->groupBy(fn (LineaCuadrante $l) => $l->usuario_id.'|'.$l->fecha->toDateString());

        $slots = Slot::query()
            ->where('centro_id', $centro->id)
            ->whereIn('usuario_id', $ids)
            ->whereBetween('fecha', $rango)
            ->whereIn('estado', [EstadoSlot::Disponible, EstadoSlot::BloqueadoUrgencia, EstadoSlot::Anulado])
            ->when($filtros->tipoSlotId !== null, fn ($q) => $q->where('tipo_slot_id', $filtros->tipoSlotId))
            ->orderBy('hora_inicio')
            ->get(['id', 'usuario_id', 'centro_id', 'fecha', 'hora_inicio', 'hora_fin', 'estado', 'tipo_slot_id'])
            ->groupBy(fn (Slot $s) => $s->usuario_id.'|'.$s->fecha->toDateString());

        $estadosCita = [EstadoCita::Confirmada, EstadoCita::Completada, EstadoCita::NoShowCiudadano, ...($filtros->mostrarAnuladas ? self::ESTADOS_ANULADA : [])];
        // Solo las columnas que se pintan: ni `motivo` ni la solicitud (su motivo) llegan aquí
        $citas = $filtros->soloLibres ? collect() : Cita::query()
            ->where('centro_id', $centro->id)
            ->whereIn('profesional_id', $ids)
            ->whereBetween('fecha', $rango)
            ->whereIn('estado', $estadosCita)
            ->when($filtros->tipoSlotId !== null, fn ($q) => $q->where('tipo_slot_id', $filtros->tipoSlotId))
            ->with(['ciudadano', 'tipoCita:id,etiqueta_publica'])
            ->get(['id', 'ciudadano_id', 'profesional_id', 'centro_id', 'tipo_cita_id', 'fecha', 'hora_inicio', 'hora_fin', 'estado', 'modalidad', 'pendiente_cierre'])
            ->groupBy(fn (Cita $c) => $c->profesional_id.'|'.$c->fecha->toDateString());

        $eventos = $filtros->soloLibres ? collect() : $this->eventos($centro, $rango, $ids, $filtros->mostrarDinamizadora);
        $tiposEvento = CatalogoSistema::where('grupo', 'tipo_evento_agenda')->pluck('etiqueta', 'clave');

        $excepciones = ExcepcionProfesional::query()
            ->whereIn('usuario_id', $ids)
            ->where('afecta_disponibilidad', true)
            ->where('fecha_inicio', '<=', $rango[1])
            ->where('fecha_fin', '>=', $rango[0])
            ->get(['id', 'usuario_id', 'fecha_inicio', 'fecha_fin', 'franja_afectada'])
            ->groupBy('usuario_id');

        $permisos = new PermisosAgendaCentro($usuario, $centro);
        $resultado = [];
        $horas = [];

        foreach ($profesionales as $id => $profesional) {
            $porDia = [];
            foreach ($dias as $fecha => $horario) {
                $clave = $id.'|'.$fecha;
                $bloques = $this->bloquesDelDia(
                    $centro,
                    $fecha,
                    $horario,
                    $lineas->get($clave, collect()),
                    $slots->get($clave, collect()),
                    $citas->get($clave, collect()),
                    $eventos->get($clave, collect()),
                    $excepciones->get($id, collect()),
                    $tiposEvento,
                    $usuario,
                    $permisos,
                    $filtros,
                );
                $porDia[$fecha] = $bloques;
                foreach ($bloques as $bloque) {
                    $horas[] = $bloque->inicio;
                    $horas[] = $bloque->fin;
                }
            }

            $resultado[] = new ProfesionalAgenda($id, $profesional['nombre'], $profesional['perfil_id'], $profesional['perfil'], $porDia);
        }

        foreach ($dias as $horario) {
            $horas[] = $horario[0];
            $horas[] = $horario[1];
        }
        sort($horas);

        return new AgendaCentro(array_keys($dias), $horas[0] ?? '08:00', end($horas) ?: '15:00', $resultado);
    }

    /**
     * Días del rango en que abre el centro, con su apertura y su cierre (sábado y domingo solo
     * si el centro tiene horario esos días).
     *
     * @return array<string, array{0: string, 1: string}>
     */
    private function diasAbiertos(Centro $centro, CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $dias = [];
        for ($dia = $desde; $dia->lte($hasta); $dia = $dia->addDay()) {
            $calendario = $this->configuracion->dia($centro, $dia);
            if ($calendario->abierto) {
                $dias[$dia->toDateString()] = [(string) $calendario->apertura, (string) $calendario->cierre];
            }
        }

        return $dias;
    }

    /**
     * Profesionales con cita en el centro (DS-2026-12-02-12) y perfil horario vigente algún día
     * del rango, por perfil y nombre.
     *
     * @param array{0: string, 1: string} $rango
     *
     * @return Collection<int, array{nombre: string, perfil_id: int|null, perfil: string}>
     */
    private function profesionales(Centro $centro, array $rango, ?int $perfilId): Collection
    {
        $profesionales = PerfilHorarioProfesional::query()
            ->where('centro_id', $centro->id)
            ->where('activo', true)
            ->whereIn('usuario_id', app(ProfesionalesConCita::class)->ids($centro))
            ->whereDate('vigente_desde', '<=', $rango[1])
            ->where(fn ($q) => $q->whereNull('vigente_hasta')->orWhereDate('vigente_hasta', '>=', $rango[0]))
            ->with('usuario.profesional.cargo')
            ->get()
            ->map(fn (PerfilHorarioProfesional $perfil) => $perfil->usuario)
            ->filter()
            ->unique('id')
            ->mapWithKeys(fn (User $u) => [$u->id => [
                'nombre' => $u->nombreVisible(),
                'perfil_id' => $u->profesional?->cargo_id,
                'perfil' => $u->profesional?->cargo->nombre ?? 'Sin perfil',
            ]])
            ->sortBy(fn (array $p) => mb_strtolower($p['perfil'].' '.$p['nombre']));

        return $perfilId === null ? $profesionales : $profesionales->filter(fn (array $p) => $p['perfil_id'] === $perfilId);
    }

    /**
     * Eventos no cancelados del centro en el rango, uno por convocado y día.
     *
     * @param array{0: string, 1: string} $rango
     * @param list<int> $ids
     *
     * @return Collection<string, Collection<int, EventoAgenda>>
     */
    private function eventos(Centro $centro, array $rango, array $ids, bool $mostrarDinamizadora): Collection
    {
        $eventos = EventoAgenda::query()
            ->where('centro_id', $centro->id)
            ->whereBetween('fecha', $rango)
            ->where('estado', '!=', EstadoEvento::Cancelado->value)
            ->when(! $mostrarDinamizadora, fn ($q) => $q->where('categoria', '!=', 'dinamizadora'))
            ->whereHas('profesionales', fn ($q) => $q->whereIn('users.id', $ids))
            // Sin el título ni los ciudadanos referenciados: no se cargan (AC-2)
            ->with(['profesionales:users.id', 'reunionComunitaria.vinculo.vinculable'])
            ->get(['id', 'centro_id', 'tipo_evento', 'fecha', 'hora_inicio', 'hora_fin', 'categoria', 'estado', 'modalidad', 'ubicacion_externa', 'desplazamiento_ida_min', 'desplazamiento_vuelta_min']);

        $porClave = [];
        foreach ($eventos as $evento) {
            foreach ($evento->profesionales as $profesional) {
                $porClave[$profesional->id.'|'.$evento->fecha->toDateString()][] = $evento;
            }
        }

        return collect($porClave)->map(fn (array $lista) => collect($lista));
    }

    /**
     * @param array{0: string, 1: string} $horario Apertura y cierre del centro ese día.
     * @param Collection<int, LineaCuadrante> $lineas Del profesional ese día, en cualquier centro.
     * @param Collection<int, Slot> $slots
     * @param Collection<int, Cita> $citas
     * @param Collection<int, EventoAgenda> $eventos
     * @param Collection<int, ExcepcionProfesional> $excepciones Del profesional en el rango.
     * @param Collection<string, string> $tiposEvento
     *
     * @return list<BloqueAgenda>
     */
    private function bloquesDelDia(
        Centro $centro,
        string $fecha,
        array $horario,
        Collection $lineas,
        Collection $slots,
        Collection $citas,
        Collection $eventos,
        Collection $excepciones,
        Collection $tiposEvento,
        User $usuario,
        PermisosAgendaCentro $permisos,
        FiltrosAgendaCentro $filtros,
    ): array {
        $aqui = $lineas->where('centro_id', $centro->id)->where('anulada', false);
        $bloques = [];

        // En otro centro: su jornada allí, sin decir cuál (RN-AC-02)
        if (! $filtros->soloLibres) {
            foreach ($lineas->where('centro_id', '!=', $centro->id)->where('anulada', false) as $linea) {
                foreach ($this->franjas($linea) as [$inicio, $fin]) {
                    $bloques[] = new BloqueAgenda($inicio, $fin, CategoriaBloqueAgenda::OtroCentro, 'En otro centro', icono: CategoriaBloqueAgenda::OtroCentro->icono());
                }
            }
        }

        $franjas = $aqui->flatMap(fn (LineaCuadrante $l) => $this->franjas($l))->sortBy(fn (array $f) => $f[0])->values()->all();
        $ausencia = $excepciones->first(fn (ExcepcionProfesional $e) => $e->fecha_inicio->toDateString() <= $fecha && $e->fecha_fin->toDateString() >= $fecha);
        // La ausencia anula las líneas de esos días, pero su tramo es la jornada que tenía
        $jornada = $lineas->where('centro_id', $centro->id)->flatMap(fn (LineaCuadrante $l) => $this->franjas($l))->sortBy(fn (array $f) => $f[0])->values()->all();
        $tramoAusencia = $ausencia !== null ? $this->tramoAusencia($ausencia, $jornada, $horario) : null;

        if ($tramoAusencia !== null && ! $filtros->soloLibres) {
            // Una baja médica es dato de salud: nunca el tipo de excepción (AC-1)
            $hasta = $ausencia->fecha_fin->gt($ausencia->fecha_inicio) ? 'hasta '.$ausencia->fecha_fin->format('d/m') : null;
            $bloques[] = new BloqueAgenda($tramoAusencia[0], $tramoAusencia[1], CategoriaBloqueAgenda::NoDisponible, 'No disponible', $hasta, CategoriaBloqueAgenda::NoDisponible->icono());
        }

        // Pausa: el hueco entre dos franjas de la jornada en este centro
        if (! $filtros->soloLibres) {
            for ($i = 1; $i < count($franjas); $i++) {
                if ($franjas[$i - 1][1] < $franjas[$i][0]) {
                    $bloques[] = new BloqueAgenda($franjas[$i - 1][1], $franjas[$i][0], CategoriaBloqueAgenda::Pausa, 'Pausa', icono: CategoriaBloqueAgenda::Pausa->icono());
                }
            }
        }

        foreach ($slots as $slot) {
            $inicio = substr((string) $slot->hora_inicio, 0, 5);
            $fin = substr((string) $slot->hora_fin, 0, 5);
            // Ni bajo una ausencia ni un hueco que ya empezó: no se pueden ofrecer
            if ($tramoAusencia !== null && $inicio < $tramoAusencia[1] && $fin > $tramoAusencia[0]) {
                continue;
            }
            if ($slot->estado !== EstadoSlot::Anulado && now()->gte(CarbonImmutable::parse($fecha.' '.$inicio))) {
                continue;
            }

            $bloque = match ($slot->estado) {
                EstadoSlot::Disponible => new BloqueAgenda($inicio, $fin, CategoriaBloqueAgenda::Libre, 'Libre', icono: CategoriaBloqueAgenda::Libre->icono(),
                    acciones: $permisos->citarEn($slot) ? [BloqueAgenda::DAR_CITA] : [], slotId: $slot->id),
                EstadoSlot::BloqueadoUrgencia => new BloqueAgenda($inicio, $fin, CategoriaBloqueAgenda::Urgencias, 'Reserva urgencias', icono: CategoriaBloqueAgenda::Urgencias->icono(),
                    acciones: $permisos->citarEn($slot) ? [BloqueAgenda::DAR_CITA] : [], slotId: $slot->id),
                default => $filtros->soloLibres ? null : new BloqueAgenda($inicio, $fin, CategoriaBloqueAgenda::NoDisponible, 'No disponible', icono: CategoriaBloqueAgenda::NoDisponible->icono()),
            };

            if ($bloque !== null && ($slot->estado === EstadoSlot::Disponible || ! $filtros->soloLibres)) {
                $bloques[] = $bloque;
            }
        }

        foreach ($citas as $cita) {
            $bloques[] = $this->bloqueDeCita($cita, $usuario, $permisos);
        }

        foreach ($eventos as $evento) {
            array_push($bloques, ...$this->bloquesDeEvento($evento, $tiposEvento));
        }

        usort($bloques, fn (BloqueAgenda $a, BloqueAgenda $b) => [$a->inicio, $a->fin] <=> [$b->inicio, $b->fin]);

        return $bloques;
    }

    private function bloqueDeCita(Cita $cita, User $usuario, PermisosAgendaCentro $permisos): BloqueAgenda
    {
        $inicio = substr((string) $cita->hora_inicio, 0, 5);
        $fin = substr((string) $cita->hora_fin, 0, 5);
        $pasada = now()->gte(CarbonImmutable::parse($cita->fecha->toDateString().' '.$fin));
        $futura = now()->lt(CarbonImmutable::parse($cita->fecha->toDateString().' '.$inicio));

        $categoria = match (true) {
            $cita->estado === EstadoCita::Completada => CategoriaBloqueAgenda::CitaAtendida,
            $cita->estado === EstadoCita::NoShowCiudadano => CategoriaBloqueAgenda::Incomparecencia,
            in_array($cita->estado, self::ESTADOS_ANULADA, true) => CategoriaBloqueAgenda::CitaAnulada,
            $cita->pendiente_cierre || $pasada => CategoriaBloqueAgenda::PendienteCierre,
            default => CategoriaBloqueAgenda::Cita,
        };

        $ciudadano = $cita->ciudadano;
        $visible = $ciudadano !== null && PresentacionPersona::visible($ciudadano, $usuario);
        $nombre = $visible ? $ciudadano->nombre_completo : null;

        $acciones = [];
        if ($categoria === CategoriaBloqueAgenda::Cita && $futura) {
            if ($permisos->reprogramar($cita)) {
                $acciones[] = BloqueAgenda::REPROGRAMAR;
            }
            if ($permisos->cancelar($cita)) {
                $acciones[] = BloqueAgenda::CANCELAR;
            }
        }
        if ($visible) {
            $acciones[] = BloqueAgenda::ABRIR_FICHA;
        }

        return new BloqueAgenda(
            $inicio,
            $fin,
            $categoria,
            $nombre ?? ($ciudadano === null ? 'Pendiente de identificar' : 'Cita'),
            $cita->tipoCita->etiqueta_publica,
            $categoria->icono(),
            $acciones,
            citaId: $cita->id,
            ciudadanoId: $visible ? $ciudadano->id : null,
            ciudadano: $nombre,
            modalidad: $cita->modalidad->value,
            protegida: $ciudadano !== null && ! $visible,
        );
    }

    /**
     * Un evento interno es su tipo y su franja; uno dinamizador, además el espacio o la entidad
     * y sus bandas de desplazamiento como bloques aparte.
     *
     * @param Collection<string, string> $tiposEvento
     *
     * @return list<BloqueAgenda>
     */
    private function bloquesDeEvento(EventoAgenda $evento, Collection $tiposEvento): array
    {
        $inicio = substr((string) $evento->hora_inicio, 0, 5);
        $fin = substr((string) $evento->hora_fin, 0, 5);
        $tipo = $tiposEvento->get($evento->tipo_evento) ?? 'Reunión';

        if (! $evento->esDinamizadora()) {
            return [new BloqueAgenda($inicio, $fin, CategoriaBloqueAgenda::EventoInterno, $tipo, icono: CategoriaBloqueAgenda::EventoInterno->icono(), eventoId: $evento->id)];
        }

        $lugar = $evento->reunionComunitaria?->vinculo->vinculable->nombre
            ?? ($evento->modalidad === 'externa' ? $evento->ubicacion_externa : null);
        $franja = $evento->franjaBloqueo();
        $bloques = [];

        if ($evento->desplazamiento_ida_min > 0) {
            $bloques[] = new BloqueAgenda($franja['inicio']->format('H:i'), $inicio, CategoriaBloqueAgenda::Desplazamiento, 'Desplazamiento', icono: CategoriaBloqueAgenda::Desplazamiento->icono(), eventoId: $evento->id);
        }
        $bloques[] = new BloqueAgenda($inicio, $fin, CategoriaBloqueAgenda::EventoDinamizador, $tipo, $lugar, CategoriaBloqueAgenda::EventoDinamizador->icono(), eventoId: $evento->id);
        if ($evento->desplazamiento_vuelta_min > 0) {
            $bloques[] = new BloqueAgenda($fin, $franja['fin']->format('H:i'), CategoriaBloqueAgenda::Desplazamiento, 'Desplazamiento', icono: CategoriaBloqueAgenda::Desplazamiento->icono(), eventoId: $evento->id);
        }

        return $bloques;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function franjas(LineaCuadrante $linea): array
    {
        return collect($linea->franjas ?? [])
            ->filter(fn ($f) => is_array($f) && isset($f['inicio'], $f['fin']))
            ->map(fn (array $f) => [substr((string) $f['inicio'], 0, 5), substr((string) $f['fin'], 0, 5)])
            ->values()
            ->all();
    }

    /**
     * Tramo que ocupa la ausencia ese día: su franja si es parcial; si no, la jornada en el
     * centro o, sin jornada, el horario del centro.
     *
     * @param list<array{0: string, 1: string}> $franjas
     * @param array{0: string, 1: string} $horario
     *
     * @return array{0: string, 1: string}
     */
    private function tramoAusencia(ExcepcionProfesional $ausencia, array $franjas, array $horario): array
    {
        $parcial = $ausencia->franja_afectada;
        if (is_array($parcial) && isset($parcial['inicio'], $parcial['fin'])) {
            return [substr((string) $parcial['inicio'], 0, 5), substr((string) $parcial['fin'], 0, 5)];
        }

        if ($franjas !== []) {
            return [$franjas[0][0], max(array_column($franjas, 1))];
        }

        return $horario;
    }
}
