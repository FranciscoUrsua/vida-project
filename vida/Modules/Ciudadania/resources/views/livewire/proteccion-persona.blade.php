{{-- Marcar o retirar la protección especial de la persona, con motivo (B11) --}}
<div>
    @if($puedeMarcar)
        <button type="button" wire:click="abrir('marcar')" class="btn btn-outline-danger btn-sm d-inline-flex align-items-center gap-1">
            <x-heroicon-o-shield-exclamation class="icon-14" aria-hidden="true"/>
            Marcar protección especial
        </button>
    @elseif($puedeDesmarcar)
        <span class="badge text-bg-danger me-1">Protección especial</span>
        <button type="button" wire:click="abrir('desmarcar')" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
            <x-heroicon-o-shield-check class="icon-14" aria-hidden="true"/>
            Retirar protección especial
        </button>
    @endif

    @if($accion !== null)
        <div class="modal d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="proteccion-titulo" wire:click.self="cerrar">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="proteccion-titulo">
                            {{ $accion === 'marcar' ? 'Marcar protección especial' : 'Retirar protección especial' }}
                        </h2>
                        <button type="button" class="btn-close" wire:click="cerrar" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-body-secondary">
                            @if($accion === 'marcar')
                                Desde ahora, solo quien gestiona a la persona en su centro la verá con sus datos; para el resto saldrá enmascarada en el buscador, la ficha y la agenda.
                            @else
                                La persona volverá a verse con sus datos fuera de su centro, con las reglas generales de acceso.
                            @endif
                        </p>
                        <label for="proteccion-motivo" class="form-label">Motivo</label>
                        <textarea id="proteccion-motivo" wire:model="motivo" rows="3" class="form-control @error('motivo') is-invalid @enderror" required></textarea>
                        @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" wire:click="cerrar" class="btn btn-outline-secondary">Cancelar</button>
                        <button type="button" wire:click="confirmar" class="btn {{ $accion === 'marcar' ? 'btn-danger' : 'btn-primary' }}">Confirmar</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
