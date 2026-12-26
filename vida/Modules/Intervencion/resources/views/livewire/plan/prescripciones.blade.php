{{-- Recursos prescritos desde este plan, en lectura (LHF-03): se prescribe y cancela desde la Historia Social --}}
<div class="card" id="ps-prescripciones">
    <div class="card-header bg-transparent d-flex align-items-center gap-2 fw-semibold">
        <x-heroicon-o-clipboard-document-check class="icon-16"/>
        Recursos prescritos desde este plan
    </div>
    @if($this->prescripciones->isEmpty())
        <div class="card-body">
            <p class="text-body-secondary mb-0">Este plan aún no tiene recursos prescritos.</p>
        </div>
    @else
        <ul class="list-group list-group-flush">
            @foreach($this->prescripciones as $prescripcion)
                <li class="list-group-item px-4" wire:key="plan-presc-{{ $prescripcion->id }}">
                    {{ $prescripcion->nombreRecurso() }} · {{ $prescripcion->etiquetaEstado() }}
                </li>
            @endforeach
        </ul>
    @endif
</div>
