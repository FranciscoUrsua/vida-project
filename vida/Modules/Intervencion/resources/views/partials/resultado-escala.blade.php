{{-- Resultado de un pase de escala (Modules\Escalas\Support\ResultadoEscala): la valoración profesional
     primero; debajo, el total y las secciones con su interpretación. La escala sustenta la valoración, no la sustituye. --}}
<div class="d-flex flex-column gap-2">
    @if($resultado['valoracion'])
        <div class="bg-body-tertiary border rounded p-2">
            <p class="small text-uppercase fw-semibold text-body-secondary mb-1">Valoración profesional</p>
            <p class="mb-0">{!! nl2br(e($resultado['valoracion'])) !!}</p>
        </div>
    @endif

    @if($resultado['total'] !== null)
        <div class="d-flex align-items-baseline gap-2">
            <span class="fs-2 fw-bold text-primary">{{ $resultado['total'] }}</span>
            @if($resultado['total_etiqueta'])
                @if($resultado['total_tono'])
                    <span class="badge {{ $resultado['total_tono']->clasesSuave() }}">{{ $resultado['total_etiqueta'] }}</span>
                @else
                    <span class="text-body-secondary">{{ $resultado['total_etiqueta'] }}</span>
                @endif
            @endif
        </div>
    @endif

    @if($resultado['secciones'] !== [])
        <ul class="list-group">
            @foreach($resultado['secciones'] as $fila)
                @php
                    $partes = [$fila['titulo'], $fila['maximo'] === null ? (string) $fila['puntuacion'] : $fila['puntuacion'].'/'.$fila['maximo']];
                    if ($fila['porcentaje'] !== null) {
                        $partes[] = $fila['porcentaje'].' %';
                    }
                @endphp
                <li class="list-group-item d-flex justify-content-between align-items-center gap-2 small">
                    <span>{{ implode(' · ', $partes) }}</span>
                    @if($fila['etiqueta'] && $fila['tono'])
                        <span class="badge {{ $fila['tono']->clasesSuave() }}">{{ $fila['etiqueta'] }}</span>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</div>
