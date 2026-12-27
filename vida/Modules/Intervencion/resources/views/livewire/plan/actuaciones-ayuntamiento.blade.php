@use('Modules\Intervencion\Support\Ui\Tonos')
{{-- Sección «Compromisos del Ayuntamiento» del plan: actuaciones y sus modales (páginas grandes, fase 6) --}}
<div>
{{-- SECCIÓN 3: Compromisos del Ayuntamiento --}}
<div class="card" id="ps-ayto"          x-on:focusin="seccionActiva = 'ayto'"          x-on:click="seccionActiva = 'ayto'">
    <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 fw-semibold">
            <x-heroicon-o-building-office class="icon-16"/>
            Compromisos {{ $deLaEntidad }}
        </div>
        @if($this->editable)
        <button wire:click="abrirModalActuacionAyto" class="btn btn-outline-secondary btn-sm">
            <x-heroicon-o-plus class="icon-14"/>
            Añadir
        </button>
        @endif
    </div>
    <div class="card-body p-0">
        @if($this->actuacionesAyuntamiento->isEmpty())
        <p class="text-body-secondary fst-italic p-4 mb-0">Ninguna actuación definida.</p>
        @else
        <div class="table-responsive"><table class="table table-sm align-middle mb-0">
            <thead class="table-light small text-uppercase">
                <tr>
                    <th>Prestación</th>
                    <th>Concreción</th>
                    <th>Responsable</th>
                    <th>Inicio previsto</th>
                    <th>Estado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach($this->actuacionesAyuntamiento as $act)
                <tr wire:key="aact-{{ $act->id }}">
                    <td>
                        <div class="fw-medium">{{ $act->prestacion->nombre }}</div>
                        <div class="font-monospace small text-secondary">{{ $act->prestacion->codigo }}</div>
                    </td>
                    <td class="text-secondary">{{ $act->descripcion_especifica ?? '—' }}</td>
                    <td>
                        @if($act->responsable)
                        <x-avatar pequeno :nombre="$act->responsable->nombre_completo" />
                        @else —
                        @endif
                    </td>
                    <td class="text-secondary">{{ $act->fecha_inicio_prevista?->format('d/m/Y') ?? '—' }}</td>
                    <td><span class="badge rounded-pill {{ Tonos::estadoActuacion($act->estado)->clasesSuave() }}">{{ ucfirst($act->estado) }}</span></td>
                    <td>@if($this->editable)<button wire:click="abrirEditarActuacionAyto({{ $act->id }})" class="btn btn-outline-secondary btn-sm"><x-heroicon-o-pencil-square class="icon-14"/> Editar</button>@endif</td>
                </tr>
                @endforeach
            </tbody>
        </table></div>
        @endif
    </div>
</div>

{{-- ============================================================
     MODAL: NUEVA ACTUACIÓN DEL AYUNTAMIENTO
     ============================================================ --}}
@if($modalActuacionAytoAbierto)
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Nueva actuación {{ $deLaEntidad }}</h5>
                <button type="button" class="btn-close" wire:click="$set('modalActuacionAytoAbierto', false)"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <div>
                    <label class="form-label small">Prestación <span class="text-danger">*</span></label>
                    <select wire:model="nuevaActuacionPrestacionId"
                            class="form-select form-select-sm @error('nuevaActuacionPrestacionId') is-invalid @enderror">
                        <option value="">— Selecciona una prestación —</option>
                        @foreach($this->prestacionesCatalogo as $p)
                        <option value="{{ $p->id }}">{{ $p->nombre }}
                            @if($p->codigo) ({{ $p->codigo }}) @endif
                        </option>
                        @endforeach
                    </select>
                    @error('nuevaActuacionPrestacionId')
                    <div class="invalid-feedback">Selecciona una prestación.</div>
                    @enderror
                </div>
                <div>
                    <label class="form-label small">Concreción específica <span class="text-secondary fw-normal">(opcional)</span></label>
                    <textarea wire:model="nuevaActuacionDescripcion"
                              class="form-control form-control-sm"
                              rows="2"
                              placeholder="Detalle concreto de la actuación…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalActuacionAytoAbierto', false)" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="guardarActuacionAyto" class="btn btn-primary btn-sm">
                    <x-heroicon-o-check class="icon-14"/>
                    Guardar actuación
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif

{{-- ============================================================
     MODAL: EDITAR ACTUACIÓN DEL AYUNTAMIENTO
     ============================================================ --}}
@if($modalEditarActuacionAytoAbierto)
<div class="modal fade show d-block" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Editar actuación {{ $deLaEntidad }}</h5>
                <button type="button" class="btn-close"
                        wire:click="$set('modalEditarActuacionAytoAbierto', false)"
                        aria-label="Cerrar"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <div>
                    <label class="form-label small">Prestación <span class="text-danger">*</span></label>
                    <select wire:model="editarActuacionAytoPrestacionId"
                            class="form-select form-select-sm @error('editarActuacionAytoPrestacionId') is-invalid @enderror">
                        <option value="">— Selecciona una prestación —</option>
                        @foreach($this->prestacionesCatalogo as $p)
                        <option value="{{ $p->id }}">{{ $p->nombre }}
                            @if($p->codigo) ({{ $p->codigo }}) @endif
                        </option>
                        @endforeach
                    </select>
                    @error('editarActuacionAytoPrestacionId')
                    <div class="invalid-feedback">Selecciona una prestación.</div>
                    @enderror
                </div>
                <div>
                    <label class="form-label small">Concreción específica <span class="text-secondary fw-normal">(opcional)</span></label>
                    <textarea wire:model="editarActuacionAytoDescripcion"
                              class="form-control form-control-sm"
                              rows="2"
                              placeholder="Detalle concreto de la actuación…"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalEditarActuacionAytoAbierto', false)"
                        class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="eliminarActuacionAyto"
                        class="btn btn-outline-danger btn-sm">
                    <x-heroicon-o-trash class="icon-14"/>
                    Eliminar
                </button>
                <button wire:click="guardarEdicionActuacionAyto"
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
