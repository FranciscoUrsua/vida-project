<?php

namespace Modules\Comunitaria\Http\Livewire\Concerns;

use App\Models\CatalogoSistema;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Sala;
use Modules\Comunitaria\Data\DatosEventoComunitario;

/**
 * Campos de agenda de una reunión o una sesión comunitaria en un formulario Livewire (fecha,
 * horas, modalidad, lugar, desplazamiento y convocados), con la previsualización de las citas
 * afectadas por profesional (RN-08) y los catálogos que necesita.
 */
trait FormularioEventoComunitario
{
    /** @var string Tipo de evento dinamizador */
    public string $tipoEvento = '';

    /** @var string Fecha (Y-m-d) */
    public string $fecha = '';

    /** @var string Hora de inicio (H:i) */
    public string $horaInicio = '';

    /** @var string Hora de fin (H:i) */
    public string $horaFin = '';

    /** @var string centro / externa / en_linea */
    public string $modalidad = 'centro';

    /** @var string Dirección en la modalidad externa (vacía: la del espacio o la entidad) */
    public string $ubicacion = '';

    /** @var int|null Sala del centro */
    public ?int $salaId = null;

    /** @var int|string|null Minutos de ida (vacío: por defecto) */
    public int|string|null $desplazamientoIda = null;

    /** @var int|string|null Minutos de vuelta (vacío: por defecto) */
    public int|string|null $desplazamientoVuelta = null;

    /** @var list<int> Profesionales convocados */
    public array $profesionalIds = [];

    /** @var array<int, list<string>> Citas afectadas por profesional (nombre → «15/12 10:30») tras previsualizar o guardar */
    public array $citasAfectadas = [];

    /**
     * Datos del formulario para el servicio.
     *
     * @return DatosEventoComunitario
     */
    protected function datosEvento(): DatosEventoComunitario
    {
        return DatosEventoComunitario::desde([
            'tipo_evento' => $this->tipoEvento,
            'fecha' => $this->fecha,
            'hora_inicio' => $this->horaInicio,
            'hora_fin' => $this->horaFin,
            'modalidad' => $this->modalidad,
            'ubicacion_externa' => $this->ubicacion,
            'sala_id' => $this->salaId,
            'desplazamiento_ida_min' => $this->desplazamientoIda,
            'desplazamiento_vuelta_min' => $this->desplazamientoVuelta,
            'profesional_ids' => $this->profesionalIds,
        ]);
    }

    /**
     * Rellena el formulario con un evento existente.
     *
     * @param EventoAgenda $evento
     *
     * @return void
     */
    protected function cargarEvento(EventoAgenda $evento): void
    {
        $this->tipoEvento = $evento->tipo_evento;
        $this->fecha = $evento->fecha->toDateString();
        $this->horaInicio = substr((string) $evento->hora_inicio, 0, 5);
        $this->horaFin = substr((string) $evento->hora_fin, 0, 5);
        $this->modalidad = (string) ($evento->modalidad ?? 'centro');
        $this->ubicacion = (string) $evento->ubicacion_externa;
        $this->salaId = $evento->espacio_id;
        $this->desplazamientoIda = $evento->desplazamiento_ida_min;
        $this->desplazamientoVuelta = $evento->desplazamiento_vuelta_min;
        $this->profesionalIds = $evento->profesionales()->pluck('users.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Guarda en el formulario las citas afectadas, legibles.
     *
     * @param array<int, Collection<int, Cita>> $mapa usuarioId → citas
     *
     * @return void
     */
    protected function mostrarCitasAfectadas(array $mapa): void
    {
        $nombres = User::whereIn('id', array_keys($mapa))->get()->keyBy('id');
        $this->citasAfectadas = [];

        foreach ($mapa as $usuarioId => $citas) {
            $this->citasAfectadas[$usuarioId] = $citas->map(fn (Cita $c) => $c->fecha->format('d/m').' '.substr((string) $c->hora_inicio, 0, 5))->all();
        }

        $this->nombresAfectados = $nombres->map(fn (User $u) => $u->nombreVisible())->all();
    }

    /** @var array<int, string> Nombre de cada profesional con citas afectadas */
    public array $nombresAfectados = [];

    /**
     * Tipos de evento dinamizadores disponibles (sin el de las sesiones si se pide).
     *
     * @param bool $sinSesion
     *
     * @return array<string, string> clave => etiqueta
     */
    protected function tiposDinamizadores(bool $sinSesion = true): array
    {
        return CatalogoSistema::deGrupo('tipo_evento_agenda')->get()
            ->filter(fn (CatalogoSistema $c) => ($c->atributos['categoria'] ?? null) === 'dinamizadora' && (! $sinSesion || $c->clave !== 'sesion_actividad'))
            ->mapWithKeys(fn (CatalogoSistema $c) => [$c->clave => $c->etiqueta])
            ->all();
    }

    /**
     * Profesionales adscritos al centro que se pueden convocar.
     *
     * @param Centro $centro
     *
     * @return Collection<int, User>
     */
    protected function convocables(Centro $centro): Collection
    {
        return User::whereHas('adscripcionesVigentes', fn ($q) => $q->where('unidad_organizativa_id', $centro->unidad_organizativa_id))
            ->whereNull('desactivado_en')
            ->get()
            ->sortBy(fn (User $u) => $u->nombreVisible())
            ->values();
    }

    /**
     * Salas activas del centro.
     *
     * @param Centro $centro
     *
     * @return EloquentCollection<int, Sala>
     */
    protected function salasDe(Centro $centro): EloquentCollection
    {
        return Sala::where('centro_id', $centro->id)->where('activa', true)->orderBy('nombre')->get();
    }
}
