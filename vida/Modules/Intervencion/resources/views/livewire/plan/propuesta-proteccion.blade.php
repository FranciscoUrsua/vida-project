{{-- Propuesta de protección especial al abrir el plan (DS-2026-12-27-06) --}}
<div>
    @if(! $descartada && $this->persona)
        <section class="card border-danger-subtle" aria-labelledby="proteccion-plan-titulo">
            <form wire:submit="proteger" class="card-body">
                <h2 id="proteccion-plan-titulo" class="fs-6 fw-semibold">Valore la protección especial</h2>
                <p class="small text-body-secondary">En este tipo de plan conviene valorar si la persona necesita protección especial. Con ella, solo quien gestiona a la persona en su centro la verá con sus datos. El plan sigue adelante en los dos casos.</p>
                <label for="proteccion-plan-motivo" class="form-label">Motivo</label>
                <textarea id="proteccion-plan-motivo" wire:model="motivo" rows="2" class="form-control form-control-sm @error('motivo') is-invalid @enderror"></textarea>
                @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="d-flex gap-2 mt-2">
                    <button type="submit" class="btn btn-outline-danger btn-sm" wire:loading.attr="disabled">Marcar protección especial</button>
                    <button type="button" wire:click="descartar" class="btn btn-outline-secondary btn-sm">Continuar sin marcar</button>
                </div>
            </form>
        </section>
    @endif
</div>
