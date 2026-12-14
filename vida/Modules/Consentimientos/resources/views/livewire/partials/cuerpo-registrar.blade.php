{{-- Cuerpo de «Subir firmado» (la hoja pendiente) y de «Registrar existente» (tipo y vía), con lo firmado. --}}
@error('registro') <div class="alert alert-danger py-2 mb-0" role="alert">{{ $message }}</div> @enderror

@if($modal === 'existente')
    @include('consentimientos::livewire.partials.tipo-y-via')
@else
    <div>
        <label class="form-label" for="cons-hoja">Hoja</label>
        <select id="cons-hoja" wire:model.live="codigoHoja" class="form-select form-select-sm @error('codigoHoja') is-invalid @enderror">
            <option value="">Elige la hoja pendiente…</option>
            @foreach($this->hojasPendientes as $codigo => $registros)
                <option value="{{ \App\Support\FolioGenerator::formatear((string) $codigo) }}">
                    {{ \App\Support\FolioGenerator::formatear((string) $codigo) }} · {{ $registros->first()->tipo->nombre }}
                </option>
            @endforeach
        </select>
        @error('codigoHoja') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
@endif

@if(($modal === 'subir' && $this->hojaElegida->isNotEmpty()) || ($modal === 'existente' && $this->propuesta instanceof \Modules\Consentimientos\Support\OtorgantesEsperados))
    @include('consentimientos::livewire.partials.lo-firmado')
@elseif($modal === 'existente' && $this->propuesta instanceof \Modules\Consentimientos\Support\Indeterminado)
    <div class="alert alert-secondary py-2 mb-0" role="status">No se puede saber quién debe firmar: {{ $this->propuesta->motivo }}.</div>
@endif
