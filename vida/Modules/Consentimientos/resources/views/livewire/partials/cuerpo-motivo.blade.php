{{-- Cuerpo de «Revocar» y «Anular»: el motivo y, al revocar, el documento de revocación. --}}
<div>
    <label class="form-label" for="cons-motivo">Motivo</label>
    <textarea id="cons-motivo" wire:model="motivo" rows="3" class="form-control form-control-sm @error('motivo') is-invalid @enderror"></textarea>
    @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
</div>
@if($modal === 'revocar')
    <div>
        <label class="form-label" for="cons-revocacion">Documento de revocación (opcional)</label>
        <input type="file" id="cons-revocacion" wire:model="soporte" class="form-control form-control-sm">
    </div>
@endif
