<div class="op-page d-flex flex-column gap-3 p-3">

    <header class="d-flex flex-wrap align-items-end justify-content-between gap-3">
        <div>
            <p class="small text-uppercase fw-semibold text-body-secondary mb-0">Agenda del centro</p>
            <h1 class="h4 fw-bold mb-0">{{ $this->centro->nombre }}</h1>
        </div>

        @if($this->centros->count() > 1)
            <div>
                <label for="agenda-centro-selector" class="form-label small mb-1">Centro</label>
                <select id="agenda-centro-selector" class="form-select form-select-sm"
                        wire:change="elegirCentro($event.target.value)">
                    @foreach($this->centros as $opcion)
                        <option value="{{ $opcion->id }}" @selected($opcion->id === $this->centro->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
            </div>
        @endif
    </header>

    <x-op.empty icono="calendar">La agenda del centro está en preparación.</x-op.empty>
</div>
