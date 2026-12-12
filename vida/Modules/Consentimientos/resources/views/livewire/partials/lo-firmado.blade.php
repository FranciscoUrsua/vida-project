{{-- Lo que figura en la hoja firmada (§6.2): resultado por apartado, quién firmó, fecha, escaneo y soporte de la vía. --}}
<fieldset>
    <legend class="form-label">Resultado</legend>
    @forelse($this->apartados as $apartado)
        <div class="mb-2" wire:key="apartado-{{ $apartado->codigo }}">
            <span class="small d-block">{{ $apartado->texto }}</span>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="res-{{ $apartado->codigo }}-si" value="si" wire:model="resultados.{{ $apartado->codigo }}">
                <label class="form-check-label" for="res-{{ $apartado->codigo }}-si">Sí, otorgo</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="res-{{ $apartado->codigo }}-no" value="no" wire:model="resultados.{{ $apartado->codigo }}">
                <label class="form-check-label" for="res-{{ $apartado->codigo }}-no">No otorgo</label>
            </div>
        </div>
    @empty
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" id="res-unico-si" value="si" wire:model="resultados.sin_apartados">
            <label class="form-check-label" for="res-unico-si">Sí, otorgo</label>
        </div>
        <div class="form-check form-check-inline">
            <input class="form-check-input" type="radio" id="res-unico-no" value="no" wire:model="resultados.sin_apartados">
            <label class="form-check-label" for="res-unico-no">No otorgo</label>
        </div>
    @endforelse
</fieldset>

<fieldset>
    <legend class="form-label">Quién firmó</legend>
    @foreach($this->firmantesPosibles as $i => $firmante)
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="cons-firmo-{{ $i }}" value="{{ $i }}" wire:model="firmaron">
            <label class="form-check-label" for="cons-firmo-{{ $i }}">{{ $firmante['nombre'] }} <span class="text-body-secondary small">· {{ $firmante['rol'] }}</span></label>
        </div>
    @endforeach
    @if($this->hayEntidad)
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="cons-firma-entidad" wire:model="firmaEntidad">
            <label class="form-check-label" for="cons-firma-entidad">Consta el documento de la entidad pública tutora</label>
        </div>
    @endif
</fieldset>

<div class="row g-3">
    <div class="col-sm-6">
        <label class="form-label" for="cons-fecha">Fecha de la firma</label>
        <input type="date" id="cons-fecha" wire:model="fechaFirma" max="{{ today()->toDateString() }}" class="form-control form-control-sm">
    </div>
    <div class="col-sm-6">
        <label class="form-label" for="cons-escaneo">Escaneo de la hoja firmada</label>
        <input type="file" id="cons-escaneo" wire:model="escaneo" class="form-control form-control-sm">
        <div wire:loading wire:target="escaneo" class="form-text">Cargando el fichero…</div>
    </div>
</div>

@if($this->viaDelRegistro !== null)
    <div>
        <label class="form-label" for="cons-soporte">Documento de soporte de la vía ({{ $this->viaDelRegistro->etiqueta() }})</label>
        <input type="file" id="cons-soporte" wire:model="soporte" class="form-control form-control-sm">
    </div>
    @if($this->viaDelRegistro === \Modules\Consentimientos\Enums\ViaAlternativa::Art156)
        <div class="row g-3">
            <div class="col-sm-6">
                <label class="form-label" for="cons-informado-fecha">Se informó al otro progenitor el</label>
                <input type="date" id="cons-informado-fecha" wire:model="informadoFecha" class="form-control form-control-sm">
            </div>
            <div class="col-sm-6">
                <label class="form-label" for="cons-informado-medio">Por qué medio</label>
                <input type="text" id="cons-informado-medio" wire:model="informadoMedio" class="form-control form-control-sm">
            </div>
        </div>
    @endif
@endif
