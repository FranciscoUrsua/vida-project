{{-- Requisitos de la persona en sus centros, dentro de la tarjeta «Consentimientos» de la ficha. --}}
<div>
    @if($this->requisitos !== [])
        <h3 class="h6 fw-semibold mt-4 mb-2">Requisitos en sus centros</h3>
        <ul class="list-group list-group-flush">
            @foreach($this->requisitos as $fila)
                <li class="list-group-item px-0 d-flex flex-wrap align-items-start gap-2" wire:key="requisito-{{ $fila->centro->id }}-{{ $fila->detalle->requisito->id }}">
                    <span class="badge {{ $fila->detalle->tono()->clasesSuave() }}">{{ $fila->detalle->resultado->estado->etiqueta() }}</span>
                    <span class="flex-grow-1">
                        {{ $fila->detalle->descripcion }}
                        @if($fila->detalle->resultado->borrador)
                            <span class="badge text-bg-warning">Borrador</span>
                        @endif
                        <span class="d-block small text-body-secondary">{{ $fila->centro->nombre }} · {{ $fila->detalle->requisito->accion->etiqueta() }} · {{ $fila->detalle->requisito->nivel->etiqueta() }}</span>
                        @if($fila->detalle->resultado->motivo)
                            <span class="d-block small text-body-secondary">{{ $fila->detalle->resultado->motivo }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    @endif
</div>
