{{-- Herramienta «Anotación» de la Historia Social (páginas grandes, fase 5) --}}
<div>
    @include('intervencion::partials.vincular-cita')
    <div class="card card-body mb-3">
        <h3 class="h6 fw-bold mb-3">Guardar anotación</h3>
        <div class="mb-3">
            <label for="anotacion-contenido" class="visually-hidden">Anotación</label>
            <textarea id="anotacion-contenido" wire:model="formAnotacion.contenido" rows="4" class="form-control form-control-sm" placeholder="Escribe la anotación..."></textarea>
        </div>
        <div class="mb-3">
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="anotacion-profesionales" wire:model="formAnotacion.visibilidad" value="profesionales">
                <label class="form-check-label small" for="anotacion-profesionales">Para profesionales</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" id="anotacion-privada" wire:model="formAnotacion.visibilidad" value="privada">
                <label class="form-check-label small" for="anotacion-privada">Privada (solo yo)</label>
            </div>
        </div>
        <div class="d-flex gap-2">
            <button type="button" wire:click="guardarAnotacion" class="btn btn-primary btn-sm">Guardar anotación</button>
            <button type="button" wire:click="cancelar" class="btn btn-outline-secondary btn-sm">Cancelar</button>
        </div>
    </div>
</div>
