{{--
    Tutela de entidad pública de la persona en la ficha (Ciudadania\Http\Livewire\TutelaEntidadPublicaForm),
    dentro de la tarjeta de relaciones: la vigente, «Registrar tutela» y «Cerrar tutela» con su modal.
--}}
<div>
    {{-- Tutela de entidad pública (docs/modulo-consentimientos.md §5) --}}
    @if($this->tutelaVigente || $this->puedeEditar)
        <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-2 border-top small">
            <span class="fw-semibold">Tutela de entidad pública</span>
            @if($this->tutelaVigente)
                <span>{{ $this->tutelaVigente->organo }}, desde el {{ $this->tutelaVigente->fecha_inicio->format('d/m/Y') }}</span>
                @if($this->puedeEditar)
                    <button wire:click="cerrarTutela" type="button"
                        wire:confirm="¿Cerrar la tutela de entidad pública? Deja de tener efecto desde hoy."
                        class="btn btn-sm btn-outline-danger ms-auto">Cerrar tutela</button>
                @endif
            @else
                <span class="text-body-secondary">No consta.</span>
                <button wire:click="abrirModalTutela" type="button" class="btn btn-sm btn-outline-secondary ms-auto">Registrar tutela</button>
            @endif
        </div>
        @error('tutelaOrgano')
            @unless($modalTutelaAbierto)<div class="text-danger small mt-1">{{ $message }}</div>@endunless
        @enderror
    @endif

    {{-- Modal: alta de la tutela de entidad pública --}}
    @if($modalTutelaAbierto)
    <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modal-tutela-titulo"
         wire:click.self="cerrarModalTutela">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="modal-tutela-titulo" class="modal-title fs-6">Tutela de entidad pública</h2>
                    <button wire:click="cerrarModalTutela" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tutela-organo" class="form-label small fw-semibold">Órgano <span class="text-danger">*</span></label>
                        <input id="tutela-organo" type="text" wire:model="tutelaOrgano" placeholder="P. ej. Comisión de Tutela del Menor"
                            class="form-control form-control-sm @error('tutelaOrgano') is-invalid @enderror">
                        @error('tutelaOrgano')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="tutela-fecha" class="form-label small fw-semibold">Fecha de inicio <span class="text-danger">*</span></label>
                        <input id="tutela-fecha" type="date" wire:model="tutelaFechaInicio"
                            class="form-control form-control-sm @error('tutelaFechaInicio') is-invalid @enderror">
                        @error('tutelaFechaInicio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="tutela-documento" class="form-label small fw-semibold">Documento</label>
                        <select id="tutela-documento" wire:model="tutelaDocumento" class="form-select form-select-sm">
                            <option value="">— Ninguno —</option>
                            @foreach($this->documentosPersona as $id => $etiqueta)
                                <option value="{{ $id }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tutela-observaciones" class="form-label small fw-semibold">Observaciones</label>
                        <textarea id="tutela-observaciones" wire:model="tutelaObservaciones" rows="2" placeholder="Opcional…" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button wire:click="cerrarModalTutela" type="button" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                    <button wire:click="guardarTutela" type="button" class="btn btn-primary btn-sm">Guardar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif
</div>
