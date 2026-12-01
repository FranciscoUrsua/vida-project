{{-- Cabecera de las pantallas del módulo: título y, si el usuario lee varios centros, selector (supervisión de UO superior) --}}
<header class="d-flex flex-wrap align-items-center gap-2 p-3 border-bottom">
    <h1 class="h5 fw-semibold mb-0">{{ $titulo }}</h1>
    @if($this->centrosLegibles()->count() > 1)
        <div class="ms-auto d-flex align-items-center gap-2">
            <label class="form-label small mb-0" for="selector-centro">Centro</label>
            <select id="selector-centro" class="form-select form-select-sm" wire:model.live="centroId">
                @foreach($this->centrosLegibles() as $opcion)
                    <option value="{{ $opcion->id }}">{{ $opcion->nombre }}</option>
                @endforeach
            </select>
        </div>
    @elseif($this->centroTrabajo())
        <span class="badge text-bg-light border ms-auto">{{ $this->centroTrabajo()->nombre }}</span>
    @endif
</header>
