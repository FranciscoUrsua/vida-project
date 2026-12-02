{{-- Campos de agenda de una reunión o una sesión comunitaria, con la previsualización de citas afectadas (RN-08) --}}
@error('evento') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror
<div class="row g-3">
    @isset($tipos)
        <div class="col-md-6">
            <label class="form-label" for="ev-tipo">Tipo de reunión</label>
            <select id="ev-tipo" class="form-select" wire:model="tipoEvento">
                @foreach($tipos as $clave => $etiqueta)
                    <option value="{{ $clave }}">{{ $etiqueta }}</option>
                @endforeach
            </select>
        </div>
    @endisset
    <div class="col-md-3">
        <label class="form-label" for="ev-fecha">Fecha</label>
        <input id="ev-fecha" type="date" class="form-control" wire:model="fecha">
    </div>
    <div class="col-md-3 col-6">
        <label class="form-label" for="ev-inicio">De</label>
        <input id="ev-inicio" type="time" class="form-control" wire:model.blur="horaInicio">
    </div>
    <div class="col-md-3 col-6">
        <label class="form-label" for="ev-fin">A</label>
        <input id="ev-fin" type="time" class="form-control" wire:model.blur="horaFin">
        @if($this->avisoDuracion)
            <div class="form-text text-danger">{{ $this->avisoDuracion }}</div>
        @endif
    </div>
    <div class="col-md-4">
        <label class="form-label" for="ev-modalidad">Modalidad</label>
        <select id="ev-modalidad" class="form-select" wire:model.live="modalidad">
            <option value="centro">En el centro</option>
            <option value="externa">Externa</option>
            <option value="en_linea">En línea</option>
        </select>
    </div>
    @if($modalidad === 'centro')
        <div class="col-md-5">
            <label class="form-label" for="ev-sala">Sala (opcional)</label>
            <select id="ev-sala" class="form-select" wire:model="salaId">
                <option value="">Sin sala</option>
                @foreach($salas as $sala)
                    <option value="{{ $sala->id }}">{{ $sala->nombre }}</option>
                @endforeach
            </select>
        </div>
    @elseif($modalidad === 'externa')
        <div class="col-md-8">
            <label class="form-label" for="ev-ubicacion">Dirección</label>
            <input id="ev-ubicacion" type="text" class="form-control" wire:model="ubicacion" placeholder="{{ $direccionDefecto ?? '' }}">
            <div class="form-text">Vacía: la dirección del espacio o la entidad.</div>
        </div>
        <div class="col-md-3 col-6">
            <label class="form-label" for="ev-ida">Ida (min)</label>
            <input id="ev-ida" type="number" min="0" max="{{ $this->topesEvento['desplazamiento'] }}" class="form-control" wire:model="desplazamientoIda" placeholder="Por defecto">
        </div>
        <div class="col-md-3 col-6">
            <label class="form-label" for="ev-vuelta">Vuelta (min)</label>
            <input id="ev-vuelta" type="number" min="0" max="{{ $this->topesEvento['desplazamiento'] }}" class="form-control" wire:model="desplazamientoVuelta" placeholder="Por defecto">
        </div>
        <div class="col-12 form-text mt-0">El desplazamiento también ocupa la agenda de cada convocado.</div>
    @endif
    <fieldset class="col-12">
        <legend class="form-label">Profesionales convocados</legend>
        <div class="row row-cols-1 row-cols-md-2 g-1">
            @foreach($convocables as $profesional)
                <div class="col">
                    <div class="form-check">
                        <input id="ev-prof-{{ $profesional->id }}" type="checkbox" class="form-check-input" value="{{ $profesional->id }}" wire:model="profesionalIds">
                        <label class="form-check-label" for="ev-prof-{{ $profesional->id }}">{{ $profesional->nombreVisible() }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </fieldset>
</div>

@if($citasAfectadas !== [])
    <div class="alert alert-warning mt-3 mb-0" role="status">
        <p class="fw-semibold mb-1">Citas confirmadas en la franja (no se moverán):</p>
        <ul class="mb-0">
            @foreach($citasAfectadas as $usuarioId => $citas)
                <li>{{ $nombresAfectados[$usuarioId] ?? '' }}: {{ implode(', ', $citas) }}</li>
            @endforeach
        </ul>
    </div>
@endif
