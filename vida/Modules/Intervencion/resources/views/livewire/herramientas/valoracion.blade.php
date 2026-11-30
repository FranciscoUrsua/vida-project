{{-- Herramienta «Valoración» de la Historia Social (páginas grandes, fase 5): abre RegistrarValoracionPage --}}
<div>
    @include('intervencion::partials.vincular-cita')
    <div class="card card-body mb-3">
        <h3 class="h6 fw-bold mb-1">Valoración</h3>
        <p class="small text-body-secondary mb-3">La ficha se abrirá en pantalla completa.</p>
        <div class="mb-3">
            <label for="valoracion-tipo-ficha" class="form-label small fw-semibold mb-1">Tipo de ficha</label>
            <select id="valoracion-tipo-ficha" wire:model.live="tipoFichaId" class="form-select form-select-sm">
                <option value="">Selecciona...</option>
                @foreach($this->tiposFicha as $tf)
                    <option value="{{ $tf->id }}">{{ $tf->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            @if($tipoFichaId)
                <a href="{{ route('intervencion.valoracion.nueva', ['historia' => $historiaId, 'tipo_ficha' => $tipoFichaId, 'cita' => $vincularCita ? $this->citaVinculable?->id : null]) }}"
                   wire:navigate
                   class="btn btn-primary btn-sm">Abrir en pantalla completa</a>
            @endif
            <button type="button" wire:click="cancelar" class="btn btn-outline-secondary btn-sm">Cancelar</button>
        </div>
    </div>
</div>
