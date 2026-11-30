{{-- Herramienta «Escala» de la Historia Social (páginas grandes, fase 5): abre RegistrarEscalaPage --}}
<div>
    <div class="card card-body mb-3">
        <h3 class="h6 fw-bold mb-1">Escala</h3>
        <p class="small text-body-secondary mb-3">La escala se abrirá en pantalla completa.</p>
        <div class="mb-3">
            <label for="escala-instrumento" class="form-label small fw-semibold mb-1">Instrumento</label>
            <select id="escala-instrumento" wire:model.live="tipoEscalaId" class="form-select form-select-sm">
                <option value="">Selecciona...</option>
                @foreach($this->tiposEscala as $te)
                    <option value="{{ $te->id }}">{{ $te->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div class="d-flex gap-2">
            @if($tipoEscalaId)
                <a href="{{ route('intervencion.escala.nueva', ['historia' => $historiaId, 'tipo_escala' => $tipoEscalaId]) }}"
                   class="btn btn-primary btn-sm">Abrir en pantalla completa</a>
            @endif
            <button type="button" wire:click="cancelar" class="btn btn-outline-secondary btn-sm">Cancelar</button>
        </div>
    </div>
</div>
