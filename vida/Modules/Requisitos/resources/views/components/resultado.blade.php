{{-- Resultado de los requisitos antes de una acción (§7.3 del diseño de consentimientos): verde, ámbar, rojo o gris; con salvables sin cumplir, la justificación. --}}
@props(['resultado' => null, 'modelo' => 'justificacionRequisitos'])

@if ($resultado !== null && $resultado->detalles !== [])
    @php
        $verificador = app(\Modules\Requisitos\Services\VerificadorRequisitos::class);
    @endphp
    <div {{ $attributes->merge(['class' => 'border rounded p-3 mb-3']) }} role="status">
        <p class="fw-semibold mb-2">Requisitos de esta acción</p>
        <ul class="list-unstyled mb-0">
            @foreach ($resultado->detalles as $detalle)
                <li class="d-flex flex-wrap align-items-start gap-2 mb-2">
                    <span class="badge {{ $detalle->tono()->clasesSuave() }}">{{ $detalle->resultado->estado->etiqueta() }}</span>
                    <span class="flex-grow-1">
                        {{ $verificador->descripcion($detalle, $resultado->contexto->usuario, $resultado->persona) }}
                        @if ($detalle->resultado->borrador)
                            <span class="badge text-bg-warning">Borrador</span>
                        @endif
                        @if ($detalle->resultado->motivo)
                            <span class="d-block small text-body-secondary">{{ $detalle->resultado->motivo }}</span>
                        @endif
                    </span>
                    @if ($detalle->falla() && $detalle->resultado->atajo)
                        <a href="{{ $detalle->resultado->atajo }}" class="btn btn-sm btn-outline-secondary">Resolver</a>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($resultado->bloquea())
            <div class="alert alert-danger mb-0 mt-2">No se puede hacer: hay un requisito obligatorio sin cumplir.</div>
        @elseif ($resultado->exigeJustificacion())
            <div class="mt-2">
                <label for="{{ $modelo }}" class="form-label">Justificación para hacerlo igualmente (mínimo 20 caracteres)</label>
                <textarea id="{{ $modelo }}" wire:model="{{ $modelo }}" rows="2" class="form-control @error($modelo) is-invalid @enderror"></textarea>
                @error($modelo)<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        @endif
    </div>
@endif
@error('requisitos')<div class="alert alert-danger">{{ $message }}</div>@enderror
