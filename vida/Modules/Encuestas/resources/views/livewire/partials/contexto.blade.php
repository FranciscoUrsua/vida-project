{{-- Prestación o actividad opcional, del catálogo del centro (RN-06) --}}
<label class="form-label" for="contexto">Prestación o actividad <span class="text-body-secondary">(opcional)</span></label>
<select id="contexto" class="form-select" wire:model="contexto" aria-describedby="contexto-ayuda">
    <option value="">Ninguna</option>
    @if($this->opciones['prestaciones'])
        <optgroup label="Prestaciones">
            @foreach($this->opciones['prestaciones'] as $valor => $nombre)
                <option value="{{ $valor }}">{{ $nombre }}</option>
            @endforeach
        </optgroup>
    @endif
    @if($this->opciones['actividades'])
        <optgroup label="Actividades">
            @foreach($this->opciones['actividades'] as $valor => $nombre)
                <option value="{{ $valor }}">{{ $nombre }}</option>
            @endforeach
        </optgroup>
    @endif
</select>
<div id="contexto-ayuda" class="form-text">{{ $ayuda }}</div>
