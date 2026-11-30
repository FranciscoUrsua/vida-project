{{-- Sección «Compromisos de la persona» del plan y sus modales (páginas grandes, fase 6) --}}
<div>
{{-- SECCIÓN 4: Compromisos del ciudadano --}}
<div class="card" id="ps-ciudadano"    x-on:focusin="seccionActiva = 'ciudadano'"    x-on:click="seccionActiva = 'ciudadano'">
    <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 fw-semibold">
            <x-heroicon-o-check-badge class="icon-16"/>
            Compromisos de la persona
        </div>
        @if($this->editable)
        <button wire:click="abrirModalCompromiso" class="btn btn-outline-secondary btn-sm">
            <x-heroicon-o-plus class="icon-14"/>
            Añadir
        </button>
        @endif
    </div>
    <div class="card-body p-0">
        @if($this->actuacionesCiudadano->isEmpty())
        <p class="text-body-secondary fst-italic p-4 mb-0">Ningún compromiso definido.</p>
        @else
        <ul class="list-group list-group-flush">
            @foreach($this->actuacionesCiudadano as $act)
            <li class="list-group-item d-flex align-items-start gap-3 py-3 px-4" wire:key="aciu-{{ $act->id }}">
                <x-heroicon-o-check-circle class="icon-16 text-success flex-shrink-0 mt-1"/>
                <div class="flex-fill">
                    <div>{{ $act->descripcion }}</div>
                    @if($act->prestacion)
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis fw-normal mt-1">{{ $act->prestacion->nombre }}</span>
                    @endif
                </div>
                @if($this->editable)
                <button wire:click="abrirEditarCompromisoCiudadano({{ $act->id }})" class="btn btn-outline-secondary btn-sm ms-auto flex-shrink-0">
                    <x-heroicon-o-pencil-square class="icon-14"/>
                    Editar
                </button>
                @endif
            </li>
            @endforeach
        </ul>
        @endif
    </div>
</div>

{{-- ============================================================
     MODAL: NUEVO COMPROMISO DEL CIUDADANO
     ============================================================ --}}
@if($modalCompromisoAbierto)
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Nuevo compromiso de la persona</h5>
                <button type="button" class="btn-close" wire:click="$set('modalCompromisoAbierto', false)"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small">Descripción del compromiso</label>
                <textarea wire:model="nuevoCompromisoDescripcion"
                          class="form-control form-control-sm @error('nuevoCompromisoDescripcion') is-invalid @enderror"
                          rows="3"
                          placeholder="Ej: Asistir al taller de inserción laboral los martes…"
                          autofocus></textarea>
                @error('nuevoCompromisoDescripcion')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalCompromisoAbierto', false)" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="guardarCompromisoCiudadano" class="btn btn-primary btn-sm">
                    <x-heroicon-o-check class="icon-14"/>
                    Guardar compromiso
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif

{{-- ============================================================
     MODAL: EDITAR COMPROMISO DEL CIUDADANO
     ============================================================ --}}
@if($modalEditarCompromisoCiudadanoAbierto)
<div class="modal fade show d-block" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Editar compromiso</h5>
                <button type="button" class="btn-close"
                        wire:click="$set('modalEditarCompromisoCiudadanoAbierto', false)"
                        aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small">Descripción del compromiso</label>
                <textarea wire:model="editarCompromisoCiudadanoDescripcion"
                          class="form-control form-control-sm @error('editarCompromisoCiudadanoDescripcion') is-invalid @enderror"
                          rows="3"></textarea>
                @error('editarCompromisoCiudadanoDescripcion')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalEditarCompromisoCiudadanoAbierto', false)"
                        class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="eliminarCompromisoCiudadano"
                        class="btn btn-outline-danger btn-sm">
                    <x-heroicon-o-trash class="icon-14"/>
                    Eliminar
                </button>
                <button wire:click="guardarEdicionCompromisoCiudadano"
                        class="btn btn-primary btn-sm">
                    <x-heroicon-o-check class="icon-14"/>
                    Guardar cambios
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif
</div>
