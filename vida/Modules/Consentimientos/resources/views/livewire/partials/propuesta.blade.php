{{-- Quién firma la hoja: un selector por hueco con varios candidatos, y los hermanos con los mismos otorgantes. --}}
@if($this->propuesta instanceof \Modules\Consentimientos\Support\Indeterminado)
    <div class="alert alert-secondary py-2 mb-0" role="status">No se puede saber quién debe firmar: {{ $this->propuesta->motivo }}.</div>
@else
    <fieldset>
        <legend class="form-label">Quién firma</legend>
        @foreach($this->propuesta->huecos as $n => $hueco)
            <div class="mb-2" wire:key="hueco-{{ $n }}">
                <span class="small fw-semibold d-block">{{ $hueco->etiqueta() }}</span>
                @if($hueco->esDeEntidad())
                    <span class="small">{{ $hueco->entidad }}</span>
                @elseif($hueco->libre)
                    <select wire:model="libres.{{ $n }}" class="form-select form-select-sm" aria-label="{{ $hueco->etiqueta() }}">
                        <option value="">Elige la persona…</option>
                        @foreach($this->relacionados() as $i => $persona)
                            <option value="{{ $i }}">{{ $this->nombre($persona) }}</option>
                        @endforeach
                    </select>
                @elseif(count($hueco->candidatos) === 1)
                    <span class="small">{{ $this->nombre($hueco->candidatos[0]->persona) }}@if($hueco->candidatos[0]->relacionEtiqueta()) · {{ $hueco->candidatos[0]->relacionEtiqueta() }}@endif</span>
                @else
                    <select wire:model="elegidos.{{ $n }}" class="form-select form-select-sm" aria-label="{{ $hueco->etiqueta() }}">
                        <option value="">Elige quién firma…</option>
                        @foreach($hueco->candidatos as $i => $candidato)
                            <option value="{{ $i }}">{{ $this->nombre($candidato->persona) }}{{ $candidato->relacionEtiqueta() ? ' · '.$candidato->relacionEtiqueta() : '' }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        @endforeach
    </fieldset>

    @if($this->hermanosPosibles->isNotEmpty())
        <fieldset>
            <legend class="form-label">Añadir hermanos con los mismos otorgantes</legend>
            @foreach($this->hermanosPosibles as $i => $hermano)
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="cons-hermano-{{ $i }}" value="{{ $i }}" wire:model="hermanos">
                    <label class="form-check-label" for="cons-hermano-{{ $i }}">{{ $this->nombre($hermano) }}</label>
                </div>
            @endforeach
        </fieldset>
    @endif
@endif
