{{-- Un bloque de las vistas por horas de la agenda del centro. Parámetros: $bloque (BloqueAgenda), $fecha, $estilo (posición en línea), $resaltados. El texto no repite la categoría, que dicen el color, el icono y la leyenda (DS-2026-12-03-03); la descripción sí la lleva. --}}
@php
    $categoria = $bloque->categoria;
    $resaltado = $this->bloqueResaltado($bloque, $resaltados);
    $accion = $this->accionBloque($bloque, $fecha, $resaltados);
    $texto = $bloque->texto();
    $detalle = $bloque->detalleVisible();
    $descripcion = $bloque->descripcion();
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
    <span class="d-flex align-items-center gap-1" aria-hidden="true">
        <x-dynamic-component :component="'heroicon-o-' . $bloque->icono" class="icon-16 flex-shrink-0"/>
        <span class="fw-semibold">{{ $bloque->inicio }}</span>
        @if($texto !== null)
            <span class="text-truncate">{{ $texto }}</span>
        @endif
    </span>
    @if($detalle !== null)
        <span class="d-block text-truncate small" aria-hidden="true">{{ $detalle }}</span>
    @endif
@if($accion !== null)
    </button>
@else
    </div>
@endif
