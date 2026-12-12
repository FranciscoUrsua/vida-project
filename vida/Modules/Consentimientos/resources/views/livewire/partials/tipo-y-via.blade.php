{{-- Tipo de consentimiento (agrupado por propietario, con «Borrador») y vía alternativa. --}}
<div>
    <label class="form-label" for="cons-tipo">Tipo</label>
    <select id="cons-tipo" wire:model.live="tipoId" class="form-select form-select-sm @error('tipoId') is-invalid @enderror">
        <option value="">Elige el tipo…</option>
        @foreach($this->tiposDisponibles->groupBy(fn ($t) => $t->nombrePropietario()) as $propietario => $tipos)
            <optgroup label="{{ $propietario }}">
                @foreach($tipos as $tipo)
                    <option value="{{ $tipo->id }}">{{ $tipo->nombre }}{{ $tipo->versionPublicada && ! $tipo->versionPublicada->validada ? ' (Borrador)' : '' }}</option>
                @endforeach
            </optgroup>
        @endforeach
    </select>
    @error('tipoId') <div class="invalid-feedback">{{ $message }}</div> @enderror
    @if($this->tipoElegido?->versionPublicada && ! $this->tipoElegido->versionPublicada->validada)
        <div class="form-text"><span class="badge text-bg-warning">Borrador</span> Texto pendiente de validación: el documento lleva la marca BORRADOR.</div>
    @endif
</div>

@if($this->tipoElegido && $this->tipoElegido->vias->isNotEmpty())
    <div>
        <label class="form-label" for="cons-via">Vía alternativa</label>
        <select id="cons-via" wire:model.live="via" class="form-select form-select-sm">
            <option value="">Ninguna: la regla general</option>
            @foreach($this->tipoElegido->vias as $via)
                <option value="{{ $via->via->value }}">{{ $via->via->etiqueta() }}</option>
            @endforeach
        </select>
    </div>
@endif
