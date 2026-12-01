{{-- Sección «Profesionales participantes» del plan y su modal (páginas grandes, fase 6) --}}
<div>
{{-- SECCIÓN 5: Participantes --}}
<div class="card" id="ps-participantes" x-on:focusin="seccionActiva = 'participantes'" x-on:click="seccionActiva = 'participantes'">
    <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 fw-semibold">
            <x-heroicon-o-users class="icon-16"/>
            Profesionales participantes
        </div>
        @if($this->editable)
        <button wire:click="abrirModalParticipante" class="btn btn-outline-secondary btn-sm">
            <x-heroicon-o-plus class="icon-14"/>
            Añadir
        </button>
        @endif
    </div>
    <div class="card-body p-0">
        <ul class="list-group list-group-flush">
            @foreach($this->participantes as $p)
            <li class="list-group-item d-flex align-items-center gap-3 py-3 px-4" wire:key="part-{{ $p->id }}">
                <x-avatar pequeno :nombre="$p->profesional->nombre_completo" />
                <div class="flex-fill">
                    <div class="fw-medium">{{ $p->profesional->nombre_completo }}</div>
                    <div class="small text-secondary">
                        {{ $p->rol_en_plan }}
                        @if($p->servicio) · {{ $p->servicio->nombre }} @endif
                    </div>
                </div>
                @if($p->user_id === $this->plan?->profesional_responsable_id)
                <span class="badge rounded-pill bg-success-subtle text-success-emphasis">Responsable</span>
                @elseif($this->puedeQuitar)
                <button type="button"
                        wire:click="quitarParticipante({{ $p->id }})"
                        wire:confirm="¿Quitar a {{ $p->profesional->nombre_completo }} de los participantes del plan? Su participación queda cerrada con fecha de hoy."
                        class="btn btn-outline-secondary btn-sm p-1 lh-1"
                        title="Quitar del plan"
                        aria-label="Quitar a {{ $p->profesional->nombre_completo }} del plan">
                    <x-heroicon-o-x-mark class="icon-14"/>
                </button>
                @endif
            </li>
            @endforeach
        </ul>
    </div>
</div>

{{-- ============================================================
     MODAL: NUEVO PARTICIPANTE PROFESIONAL
     ============================================================ --}}
@if($modalParticipanteAbierto)
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Añadir profesional participante</h5>
                <button type="button" class="btn-close" wire:click="$set('modalParticipanteAbierto', false)"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <div>
                    <label class="form-label small">Profesional <span class="text-danger">*</span></label>
                    <select wire:model="nuevoParticipanteUserId"
                            class="form-select form-select-sm @error('nuevoParticipanteUserId') is-invalid @enderror">
                        <option value="">— Selecciona un profesional —</option>
                        @foreach($this->usuariosProfesionales as $u)
                        <option value="{{ $u->id }}">{{ $u->nombre_completo }}</option>
                        @endforeach
                    </select>
                    @error('nuevoParticipanteUserId')
                    <div class="invalid-feedback">Selecciona un profesional.</div>
                    @enderror
                </div>
                <div>
                    <label class="form-label small">Rol en el plan <span class="text-danger">*</span></label>
                    <input wire:model="nuevoParticipanteRol"
                           type="text"
                           class="form-control form-control-sm @error('nuevoParticipanteRol') is-invalid @enderror"
                           placeholder="Ej: Educador social de apoyo, Psicólogo…">
                    @error('nuevoParticipanteRol')
                    <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalParticipanteAbierto', false)" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="guardarParticipante" class="btn btn-primary btn-sm">
                    <x-heroicon-o-check class="icon-14"/>
                    Añadir participante
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif
</div>
