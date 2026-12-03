@php
    use Carbon\CarbonImmutable;
    use Modules\Agenda\Enums\CategoriaBloqueAgenda;

    $agenda = $this->agenda;
    $fecha = CarbonImmutable::parse($this->fecha);
    $titulo = match ($vista) {
        'dia' => $fecha->locale('es')->isoFormat('dddd D [de] MMMM YYYY'),
        default => 'Semana del '.$fecha->startOfWeek()->locale('es')->isoFormat('D [de] MMMM YYYY'),
    };
    $resaltados = $this->huecosResaltados;
@endphp

<div class="op-page d-flex flex-column gap-3 p-3"
     wire:poll.60s.visible="refrescar"
     x-data
     x-on:visibilitychange.document="if (! document.hidden) $wire.refrescar()"
     x-on:keydown.window="
        const escribiendo = ['INPUT', 'SELECT', 'TEXTAREA'].includes($event.target.tagName);
        if ($event.key === 'Escape') { $wire.escape(); return; }
        if (escribiendo || $event.ctrlKey || $event.metaKey || $event.altKey) return;
        if ($event.key === 'ArrowLeft') { $event.preventDefault(); $wire.anterior(); }
        if ($event.key === 'ArrowRight') { $event.preventDefault(); $wire.siguiente(); }
        if ($event.key === 'h' || $event.key === 'H') $wire.hoy();
     ">

    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <p class="small text-uppercase fw-semibold text-body-secondary mb-0">Agenda del centro</p>
            <h1 class="h4 fw-bold mb-0">{{ $this->centro->nombre }}</h1>
        </div>

        <div class="d-flex flex-wrap align-items-end gap-2">
            @if($this->centros->count() > 1)
                <div>
                    <label for="agenda-centro-selector" class="form-label small mb-1">Centro</label>
                    <select id="agenda-centro-selector" class="form-select form-select-sm" wire:change="elegirCentro($event.target.value)">
                        @foreach($this->centros as $opcion)
                            <option value="{{ $opcion->id }}" @selected($opcion->id === $this->centro->id)>{{ $opcion->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="button" wire:click="abrirBuscador" class="btn btn-outline-secondary btn-sm">
                <x-heroicon-o-magnifying-glass class="icon-16 me-1" aria-hidden="true"/>Buscar cita
            </button>
            <button type="button" wire:click="abrirNuevaCita" class="btn btn-primary btn-sm">
                <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>Nueva cita
            </button>
        </div>
    </header>

    {{-- Navegación y vistas --}}
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="btn-group btn-group-sm" role="group" aria-label="Cambiar de periodo">
            <button type="button" wire:click="anterior" class="btn btn-outline-secondary" title="Anterior (flecha izquierda)">
                <x-heroicon-o-chevron-left class="icon-16" aria-hidden="true"/><span class="visually-hidden">Anterior</span>
            </button>
            <button type="button" wire:click="hoy" class="btn btn-outline-secondary" title="Hoy (H)">Hoy</button>
            <button type="button" wire:click="siguiente" class="btn btn-outline-secondary" title="Siguiente (flecha derecha)">
                <x-heroicon-o-chevron-right class="icon-16" aria-hidden="true"/><span class="visually-hidden">Siguiente</span>
            </button>
        </div>
        <label for="agenda-centro-fecha" class="visually-hidden">Fecha</label>
        <input id="agenda-centro-fecha" type="date" class="form-control form-control-sm w-auto" value="{{ $this->fecha }}" wire:change="irAFecha($event.target.value)">
        <h2 class="h6 mb-0 ms-1 text-capitalize">{{ $titulo }}</h2>

        <ul class="nav nav-pills ms-auto" role="tablist">
            @foreach(['semana' => 'Semana del centro', 'dia' => 'Día del centro', 'profesional' => 'Semana de un profesional'] as $clave => $etiqueta)
                <li class="nav-item" role="presentation">
                    <button type="button" role="tab" wire:click="verVista('{{ $clave }}')" aria-selected="{{ $vista === $clave ? 'true' : 'false' }}"
                            class="nav-link py-1 px-2 small {{ $vista === $clave ? 'active' : '' }}">{{ $etiqueta }}</button>
                </li>
            @endforeach
        </ul>
    </div>

    {{-- Filtros --}}
    <div class="d-flex flex-wrap align-items-center gap-3 small">
        @if($vista === 'profesional')
            <div class="d-flex align-items-center gap-2">
                <label for="agenda-centro-profesional" class="mb-0">Profesional</label>
                <select id="agenda-centro-profesional" class="form-select form-select-sm w-auto" wire:model.live="profesionalId">
                    @foreach($this->opcionesProfesional as $id => $nombre)
                        <option value="{{ $id }}">{{ $nombre }}</option>
                    @endforeach
                </select>
                <button type="button" wire:click="primerHuecoLibre" class="btn btn-outline-primary btn-sm">Primer hueco libre</button>
            </div>
        @else
            <div class="d-flex align-items-center gap-2">
                <label for="agenda-centro-perfil" class="mb-0">Perfil</label>
                <select id="agenda-centro-perfil" class="form-select form-select-sm w-auto" wire:model.live="perfilId">
                    <option value="">Todos</option>
                    @foreach($this->opcionesPerfil as $id => $nombre)
                        <option value="{{ $id }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        {{-- La semana del centro solo resume: no lleva el tipo de hueco ni los interruptores, que solo cambian los bloques del día --}}
        @if($vista !== 'semana')
        @if(! $this->modoBasico && $this->opcionesTipoSlot !== [])
            <div class="d-flex align-items-center gap-2" data-filtro="tipo-slot">
                <label for="agenda-centro-tipo-slot" class="mb-0">Tipo de hueco</label>
                <select id="agenda-centro-tipo-slot" class="form-select form-select-sm w-auto" wire:model.live="tipoSlotId">
                    <option value="">Todos</option>
                    @foreach($this->opcionesTipoSlot as $id => $nombre)
                        <option value="{{ $id }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="agenda-centro-libres" wire:model.live="soloLibres">
            <label class="form-check-label" for="agenda-centro-libres">Solo huecos libres</label>
        </div>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="agenda-centro-anuladas" wire:model.live="mostrarAnuladas">
            <label class="form-check-label" for="agenda-centro-anuladas">Mostrar anuladas</label>
        </div>
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="agenda-centro-dinamizadora" wire:model.live="mostrarDinamizadora">
            <label class="form-check-label" for="agenda-centro-dinamizadora">Agenda dinamizadora</label>
        </div>
        @endif
    </div>

    {{-- Leyenda en las vistas por horas, que pintan bloques de color; el color nunca va solo (RN-AC-03) --}}
    @if($vista !== 'semana')
    <ul class="list-inline small mb-0 d-flex flex-wrap gap-2" aria-label="Leyenda de colores">
        @foreach(CategoriaBloqueAgenda::leyenda() as $categoria)
            <li class="list-inline-item m-0 d-inline-flex align-items-center gap-1 px-2 py-1 op-agenda-bloque {{ $categoria->clasesBloque() }}">
                <x-dynamic-component :component="'heroicon-o-' . $categoria->icono()" class="icon-16" aria-hidden="true"/>
                {{ $categoria->label() }}
            </li>
        @endforeach
    </ul>
    @endif

    @if($aviso)
        <div class="alert alert-success py-2 mb-0 d-flex justify-content-between align-items-center" role="status">
            <span>{{ $aviso }}</span>
            <button type="button" class="btn-close" wire:click="$set('aviso', null)" aria-label="Cerrar"></button>
        </div>
    @endif
    @error('dar')
        @if($panel !== 'dar')
            <div class="alert alert-warning py-2 mb-0" role="alert">{{ $message }}</div>
        @endif
    @enderror

    @if($moviendoCitaId !== null)
        <div class="alert alert-warning py-2 mb-0 d-flex flex-wrap align-items-center gap-3" role="status">
            <x-heroicon-o-arrows-pointing-out class="icon-16" aria-hidden="true"/>
            <strong>Elige el nuevo hueco</strong>
            <span class="small">Los huecos compatibles están resaltados. Puedes cambiar de semana.</span>
            <div class="form-check form-switch mb-0 small">
                <input class="form-check-input" type="checkbox" role="switch" id="agenda-centro-alcance"
                       wire:click="$set('alcanceMover', '{{ $alcanceMover === 'mismo' ? 'perfil' : 'mismo' }}')" @checked($alcanceMover === 'perfil')>
                <label class="form-check-label" for="agenda-centro-alcance">Cualquier profesional del perfil</label>
            </div>
            <button type="button" wire:click="salirModoMover" class="btn btn-sm btn-outline-secondary ms-auto">Cancelar</button>
            @error('mover') <span class="w-100 small text-danger-emphasis">{{ $message }}</span> @enderror
        </div>
    @endif

    <div class="row g-3">
        <div class="{{ $panel !== null ? 'col-xl-8' : 'col-12' }}">
            @if($agenda->profesionales === [])
                <x-op.empty icono="calendar">No hay profesionales con horario en este centro en el periodo.</x-op.empty>
            @elseif($vista === 'semana')
                @include('agenda::livewire.citas.partials.agenda-centro.semana', ['agenda' => $agenda, 'resaltados' => $resaltados])
            @else
                @include('agenda::livewire.citas.partials.agenda-centro.horas', ['agenda' => $agenda, 'resaltados' => $resaltados, 'porDias' => $vista === 'profesional'])
            @endif
        </div>

        @if($panel !== null)
            <aside class="col-xl-4" aria-label="Panel de la agenda">
                @include('agenda::livewire.citas.partials.agenda-centro.panel')
            </aside>
        @endif
    </div>

    @if($this->diaProfesional !== null)
        @include('agenda::livewire.citas.partials.agenda-centro.dia-profesional', ['profesional' => $this->diaProfesional, 'dia' => $diaProfesionalFecha, 'resaltados' => $resaltados])
    @endif
</div>
