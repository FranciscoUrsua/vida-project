<?php

namespace Modules\Comunitaria\Services;

use App\Models\CatalogoSistema;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Agenda\Enums\CategoriaEvento;
use Modules\Agenda\Enums\EstadoEvento;
use Modules\Agenda\Enums\ModalidadEvento;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Sala;
use Modules\Centro\Services\Asignacion\CentroDeUsuario;
use Modules\Centro\Services\TipoCentro\ReglasParametrosComunitarios;
use Modules\Comunitaria\Data\DatosEventoComunitario;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Services\AlertaService;

/**
 * Eventos de la agenda dinamizadora de reuniones y sesiones comunitarias (paso 4): validar,
 * previsualizar las citas afectadas, crear, cambiar y cancelar el evento con el bloqueo de slots
 * de sus convocados y los avisos. No autoriza ni abre transacción: lo hacen los servicios de
 * reunión y de actividad, que son los únicos que lo llaman.
 */
class AgendaDinamizadoraService
{
    /**
     * @param AlertaService $alertas Única vía para crear avisos.
     * @param CentroDeUsuario $centros Adscripción de los convocados.
     */
    public function __construct(
        private readonly AlertaService $alertas,
        private readonly CentroDeUsuario $centros,
        private readonly BloqueoAgendaEventoService $bloqueo,
    ) {}

    /**
     * Evento sin guardar con los datos ya completados con los valores por defecto y validados.
     *
     * @param Centro $centro
     * @param DatosEventoComunitario $datos
     * @param string $titulo Título por defecto.
     * @param array{ida: int, vuelta: int} $desplazamientoDefecto
     * @param string|null $ubicacionDefecto Dirección por defecto en la modalidad externa.
     * @param User $actor
     *
     * @return EventoAgenda
     *
     * @throws DomainException
     */
    public function construir(Centro $centro, DatosEventoComunitario $datos, string $titulo, array $desplazamientoDefecto, ?string $ubicacionDefecto, User $actor): EventoAgenda
    {
        $evento = new EventoAgenda([
            'centro_id' => $centro->id,
            'creado_por_id' => $actor->id,
            'categoria' => CategoriaEvento::Dinamizadora->value,
            'estado' => EstadoEvento::Programado->value,
        ]);

        $this->aplicar($evento, $centro, $datos, $titulo, $desplazamientoDefecto, $ubicacionDefecto);

        return $evento;
    }

    /**
     * Citas confirmadas de cada convocado que caen en la franja del evento (sin guardar nada).
     *
     * @param EventoAgenda $evento Evento construido o guardado.
     * @param list<int> $profesionalIds
     *
     * @return array<int, Collection<int, Cita>>
     */
    public function citasAfectadas(EventoAgenda $evento, array $profesionalIds): array
    {
        $mapa = [];
        foreach ($profesionalIds as $id) {
            $citas = $this->bloqueo->citasAfectadas($evento, $id);
            if ($citas->isNotEmpty()) {
                $mapa[$id] = $citas;
            }
        }

        return $mapa;
    }

    /**
     * Guarda el evento construido, convoca y bloquea, y avisa a los convocados.
     *
     * @param EventoAgenda $evento
     * @param list<int> $profesionalIds
     * @param string $queEs «la reunión comunitaria» o «la sesión»…, para los avisos.
     *
     * @return array<int, Collection<int, Cita>> Citas afectadas por convocado.
     */
    public function crear(EventoAgenda $evento, array $profesionalIds, string $queEs): array
    {
        $evento->save();
        $conflictos = $this->bloqueo->agregarProfesionales($evento, $profesionalIds);

        $this->avisar($evento, $profesionalIds, 'Te han convocado', "Te han convocado a {$queEs} «{$evento->titulo}» el {$this->cuando($evento)}.");

        return $conflictos;
    }

    /**
     * Cambia un evento programado: desconvoca y libera a quien sale, recalcula el bloqueo con
     * la franja nueva, convoca a quien entra y avisa a los que entran, salen y siguen.
     *
     * @param EventoAgenda $evento
     * @param Centro $centro
     * @param DatosEventoComunitario $datos
     * @param string $titulo
     * @param array{ida: int, vuelta: int} $desplazamientoDefecto
     * @param string|null $ubicacionDefecto
     * @param string $queEs
     *
     * @return array<int, Collection<int, Cita>>
     *
     * @throws DomainException Si no está programado o los datos no son válidos.
     */
    public function modificar(EventoAgenda $evento, Centro $centro, DatosEventoComunitario $datos, string $titulo, array $desplazamientoDefecto, ?string $ubicacionDefecto, string $queEs): array
    {
        $this->exigirProgramado($evento);

        $franjaAnterior = $evento->franjaBloqueo();
        $cuandoAntes = $this->cuando($evento);
        $antes = $evento->profesionales()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
        $salen = array_values(array_diff($antes, $datos->profesionalIds));
        $entran = array_values(array_diff($datos->profesionalIds, $antes));
        $siguen = array_values(array_intersect($antes, $datos->profesionalIds));

        // Quien sale recupera su franja (la anterior) antes de cambiar nada
        $this->bloqueo->liberar($evento, $salen);
        $evento->profesionales()->detach($salen);

        $this->aplicar($evento, $centro, $datos, $titulo, $desplazamientoDefecto, $ubicacionDefecto);
        $cambiaCuando = $evento->isDirty(['fecha', 'hora_inicio', 'hora_fin', 'desplazamiento_ida_min', 'desplazamiento_vuelta_min']);
        $evento->save();

        $evento->profesionales()->syncWithoutDetaching($entran);
        $conflictos = $this->bloqueo->recalcular($evento, $franjaAnterior);

        $this->avisar($evento, $entran, 'Te han convocado', "Te han convocado a {$queEs} «{$evento->titulo}» el {$this->cuando($evento)}.");
        $this->avisar($evento, $salen, 'Ya no estás convocado/a', "Ya no estás convocado/a a {$queEs} «{$evento->titulo}» del {$cuandoAntes}.");
        if ($cambiaCuando) {
            $this->avisar($evento, $siguen, 'Cambio de fecha u hora', "{$queEs} «{$evento->titulo}» pasa del {$cuandoAntes} al {$this->cuando($evento)}.");
        }

        return $conflictos;
    }

    /**
     * Cancela un evento programado: libera la agenda de sus convocados y les avisa.
     *
     * @param EventoAgenda $evento
     * @param string $motivo
     * @param string $queEs
     *
     * @return void
     *
     * @throws DomainException Si no está programado.
     */
    public function cancelar(EventoAgenda $evento, string $motivo, string $queEs): void
    {
        $this->exigirProgramado($evento);

        $evento->update(['estado' => EstadoEvento::Cancelado->value]);
        $this->bloqueo->liberarTodo($evento);

        $this->avisar($evento, $evento->profesionales()->pluck('users.id')->map(fn ($id) => (int) $id)->all(), 'Cancelación', "Se ha cancelado {$queEs} «{$evento->titulo}» del {$this->cuando($evento)}. Motivo: {$motivo}");
    }

    /**
     * Marca celebrado un evento que ya ha empezado.
     *
     * @param EventoAgenda $evento
     *
     * @return void
     *
     * @throws DomainException Si no está programado o aún no ha empezado.
     */
    public function marcarCelebrado(EventoAgenda $evento): void
    {
        $this->exigirProgramado($evento);

        $inicio = Carbon::parse($evento->fecha->toDateString().' '.$evento->hora_inicio);
        if ($inicio->isFuture()) {
            throw new DomainException('Solo se puede cerrar una reunión o sesión que ya ha empezado.');
        }

        $evento->update(['estado' => EstadoEvento::Celebrado->value]);
    }

    /**
     * Rechaza operar sobre un evento que no está programado.
     *
     * @param EventoAgenda $evento
     *
     * @return void
     *
     * @throws DomainException
     */
    public function exigirProgramado(EventoAgenda $evento): void
    {
        if ($evento->estado !== EstadoEvento::Programado->value) {
            throw new DomainException('Una reunión o sesión celebrada o cancelada ya no se puede mover ni cancelar.');
        }
    }

    /**
     * Completa el evento con los datos y los valores por defecto, y lo valida.
     *
     * @param EventoAgenda $evento
     * @param Centro $centro
     * @param DatosEventoComunitario $datos
     * @param string $titulo
     * @param array{ida: int, vuelta: int} $desplazamientoDefecto
     * @param string|null $ubicacionDefecto
     *
     * @return void
     *
     * @throws DomainException
     */
    private function aplicar(EventoAgenda $evento, Centro $centro, DatosEventoComunitario $datos, string $titulo, array $desplazamientoDefecto, ?string $ubicacionDefecto): void
    {
        $this->validarTipo($datos->tipoEvento);

        if ($datos->horaFin <= $datos->horaInicio) {
            throw new DomainException('La hora de fin tiene que ser posterior a la de inicio.');
        }
        ReglasParametrosComunitarios::exigirDuracion($centro, $datos->horaInicio, $datos->horaFin);

        if ($datos->profesionalIds === []) {
            throw new DomainException('Convoca al menos a un profesional del centro.');
        }

        $convocados = User::whereIn('id', $datos->profesionalIds)->get();
        if ($convocados->count() !== count($datos->profesionalIds)
            || $convocados->contains(fn (User $u) => ! $this->centros->adscritoA($u, $centro))) {
            throw new DomainException('Solo se puede convocar a profesionales adscritos al centro.');
        }

        $externa = $datos->modalidad === ModalidadEvento::Externa;
        $ubicacion = $externa ? ($datos->ubicacionExterna ?? $ubicacionDefecto) : null;
        if ($externa && blank($ubicacion)) {
            throw new DomainException('Una reunión o sesión externa necesita la dirección donde se celebra.');
        }

        $salaId = $datos->modalidad === ModalidadEvento::Centro ? $datos->salaId : null;
        if ($salaId !== null && ! Sala::where('id', $salaId)->where('centro_id', $centro->id)->exists()) {
            throw new DomainException('La sala no es de este centro.');
        }

        $ida = $externa ? ($datos->desplazamientoIda ?? $desplazamientoDefecto['ida']) : 0;
        $vuelta = $externa ? ($datos->desplazamientoVuelta ?? $desplazamientoDefecto['vuelta']) : 0;
        ReglasParametrosComunitarios::exigirDesplazamiento($centro, $ida, $vuelta);

        $evento->fill([
            'tipo_evento' => $datos->tipoEvento,
            'titulo' => $datos->titulo ?? $titulo,
            'fecha' => $datos->fecha,
            'hora_inicio' => $datos->horaInicio,
            'hora_fin' => $datos->horaFin,
            'modalidad' => $datos->modalidad->value,
            'ubicacion_externa' => $ubicacion,
            'espacio_id' => $salaId,
            'desplazamiento_ida_min' => $ida,
            'desplazamiento_vuelta_min' => $vuelta,
        ]);
    }

    /**
     * Exige un tipo de evento de la categoría dinamizadora.
     *
     * @param string $tipo
     *
     * @return void
     *
     * @throws DomainException
     */
    private function validarTipo(string $tipo): void
    {
        $valor = CatalogoSistema::where('grupo', 'tipo_evento_agenda')->where('clave', $tipo)->where('activo', true)->first();

        if (($valor?->atributos['categoria'] ?? null) !== CategoriaEvento::Dinamizadora->value) {
            throw new DomainException('El tipo de evento tiene que ser de la agenda dinamizadora.');
        }
    }

    /**
     * Avisa a unos usuarios sobre el evento.
     *
     * @param EventoAgenda $evento
     * @param list<int> $usuarioIds
     * @param string $titulo
     * @param string $cuerpo
     *
     * @return void
     */
    private function avisar(EventoAgenda $evento, array $usuarioIds, string $titulo, string $cuerpo): void
    {
        foreach (array_unique($usuarioIds) as $usuarioId) {
            $this->alertas->crear([
                'tipo' => TipoAlerta::Aviso,
                'origen_type' => EventoAgenda::class,
                'origen_id' => $evento->id,
                'titulo' => $titulo,
                'cuerpo' => $cuerpo,
                'destinatario_type' => DestinatarioType::Usuario,
                'destinatario_usuario_id' => $usuarioId,
            ]);
        }
    }

    /**
     * Fecha y hora legibles del evento («15/12/2026 de 12:00 a 13:00»).
     *
     * @param EventoAgenda $evento
     *
     * @return string
     */
    private function cuando(EventoAgenda $evento): string
    {
        return Carbon::parse($evento->fecha)->format('d/m/Y').' de '.substr((string) $evento->hora_inicio, 0, 5).' a '.substr((string) $evento->hora_fin, 0, 5);
    }
}
