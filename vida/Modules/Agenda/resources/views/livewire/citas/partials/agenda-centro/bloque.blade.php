{{-- Un bloque de la agenda del centro. Parámetros: $bloque (BloqueAgenda), $fecha, $estilo (posición en línea), $conNombre (vistas por horas), $resaltados. --}}
@php
    use Modules\Agenda\Services\Citas\AgendaCentro\BloqueAgenda;

    $categoria = $bloque->categoria;
    $resaltado = ($bloque->slotId !== null && in_array($bloque->slotId, $resaltados, true)) || ($bloque->citaId !== null && $bloque->citaId === $this->moviendoCitaId);
    $accion = match (true) {
        $bloque->slotId !== null && ($bloque->admite(BloqueAgenda::DAR_CITA) || $resaltado) => "elegirHueco({$bloque->slotId})",
        $bloque->citaId !== null => "abrirCita({$bloque->citaId})",
        $bloque->eventoId !== null => "abrirEvento({$bloque->eventoId}, '{$fecha}')",
        default => null,
    };
    $hora = $bloque->inicio.'–'.$bloque->fin;
    // En la semana del centro no van nombres de ciudadanos (diseño §3.1 A): solo hora y categoría
    $texto = $conNombre ? $bloque->etiqueta : $categoria->label();
    $descripcion = $hora.' · '.$categoria->label().($conNombre && $bloque->etiqueta !== $categoria->label() ? ' · '.$bloque->etiqueta : '').($conNombre && $bloque->detalle ? ' · '.$bloque->detalle : '');
@endphp
@if($accion !== null)
    <button type="button" wire:click="{{ $accion }}" wire:key="b-{{ $fecha }}-{{ $bloque->inicio }}-{{ $bloque->slotId ?? 0 }}-{{ $bloque->citaId ?? 0 }}-{{ $bloque->eventoId ?? 0 }}-{{ $categoria->value }}"
            class="op-agenda-bloque text-start p-1 {{ $categoria->clasesBloque() }} {{ $resaltado ? 'op-agenda-resaltado' : '' }}"
            style="{{ $estilo }}" title="{{ $descripcion }}" aria-label="{{ $descripcion }}" data-categoria="{{ $categoria->value }}">
@else
    <div wire:key="b-{{ $fecha }}-{{ $bloque->inicio }}-{{ $categoria->value }}" class="op-agenda-bloque p-1 {{ $categoria->clasesBloque() }}"
         style="{{ $estilo }}" title="{{ $descripcion }}" data-categoria="{{ $categoria->value }}">
        <span class="visually-hidden">{{ $descripcion }}</span>
@endif
    @if($conNombre)
        <span class="d-flex align-items-center gap-1" aria-hidden="true">
            <x-dynamic-component :component="'heroicon-o-' . $bloque->icono" class="icon-16 flex-shrink-0"/>
            <span class="fw-semibold">{{ $bloque->inicio }}</span>
            <span class="text-truncate">{{ $texto }}</span>
        </span>
        @if($bloque->detalle)
            <span class="d-block text-truncate small" aria-hidden="true">{{ $bloque->detalle }}</span>
        @endif
    @else
        <x-dynamic-component :component="'heroicon-o-' . $bloque->icono" class="icon-16" aria-hidden="true"/>
    @endif
@if($accion !== null)
    </button>
@else
    </div>
@endif
