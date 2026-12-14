{{-- Pendientes de firma y de revisión de los centros y servicios del usuario (paso 7.4 de consentimientos). --}}
<div class="op-page">
    <section class="p-3">
        <h1 class="h5 fw-semibold mb-3">Consentimientos pendientes</h1>

        <div class="row g-2 mb-3">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label small" for="pend-tipo">Tipo</label>
                <select id="pend-tipo" wire:model.live="tipoId" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    @foreach($this->tipos as $tipo)
                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }} · {{ $tipo->nombrePropietario() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-4">
                <label class="form-label small" for="pend-propietario">Centro o servicio</label>
                <select id="pend-propietario" wire:model.live="propietario" class="form-select form-select-sm">
                    <option value="">Todos</option>
                    @foreach($this->propietarios as $clave => $nombre)
                        <option value="{{ $clave }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        @if($this->limiteAlcanzado)
            <div class="alert alert-warning py-2" role="status">
                Hay más de {{ $this::LIMITE }} pendientes en una de las listas y solo se muestran los primeros: acota por tipo o por centro.
            </div>
        @endif

        <h2 class="h6 fw-semibold mb-2">Pendientes de firma</h2>
        @if($this->pendientesFirma->isEmpty())
            <x-op.empty icono="document-check">No hay hojas pendientes de firma.</x-op.empty>
        @else
            @include('consentimientos::livewire.partials.tabla-pendientes', ['filas' => $this->pendientesFirma, 'titulo' => 'Pendientes de firma', 'firma' => true])
        @endif

        <h2 class="h6 fw-semibold mt-4 mb-2">Pendientes de revisión</h2>
        @if($this->pendientesRevision->isEmpty())
            <x-op.empty icono="document-check">No hay hojas pendientes de revisión.</x-op.empty>
        @else
            @include('consentimientos::livewire.partials.tabla-pendientes', ['filas' => $this->pendientesRevision, 'titulo' => 'Pendientes de revisión', 'firma' => false])
        @endif
    </section>
</div>
