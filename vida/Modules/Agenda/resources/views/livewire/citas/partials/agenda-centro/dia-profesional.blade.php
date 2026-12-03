{{-- Ventana con el día de un profesional, desde una celda de la semana del centro: una cita abre su detalle; un hueco libre, dar cita. Parámetros: $profesional (ProfesionalAgenda), $dia, $resaltados. --}}
@php
    use Carbon\CarbonImmutable;

    $bloques = $profesional->bloques($dia);
    $resumen = $profesional->resumen($dia);
@endphp
<div class="modal d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="dia-profesional-titulo"
     data-dia-profesional="{{ $profesional->id }}-{{ $dia }}" wire:click.self="cerrarDiaProfesional">
    <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <h2 class="modal-title h5" id="dia-profesional-titulo">{{ $profesional->nombre }}</h2>
                    <p class="small text-body-secondary mb-0">
                        <span class="text-capitalize">{{ CarbonImmutable::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM') }}</span>
                        · {{ $profesional->perfil }} · {{ $resumen->titulo }}
                    </p>
                </div>
                <button type="button" class="btn-close" wire:click="cerrarDiaProfesional" aria-label="Cerrar (Esc)"></button>
            </div>
            <div class="modal-body">
                @if($bloques === [])
                    <x-op.empty icono="calendar">Sin jornada en este centro este día.</x-op.empty>
                @else
                    <div class="d-flex flex-column gap-1">
                        @foreach($bloques as $bloque)
                            @php
                                $accion = $this->accionBloque($bloque, $dia, $resaltados);
                                $resaltado = $this->bloqueResaltado($bloque, $resaltados);
                                $categoria = $bloque->categoria;
                            @endphp
                            @if($accion !== null)
                                <button type="button" wire:click="{{ $accion }}" wire:key="dp-{{ $bloque->inicio }}-{{ $bloque->slotId ?? 0 }}-{{ $bloque->citaId ?? 0 }}-{{ $bloque->eventoId ?? 0 }}"
                                        class="op-agenda-bloque d-flex align-items-center gap-2 w-100 text-start px-2 py-1 {{ $categoria->clasesBloque() }} {{ $resaltado ? 'op-agenda-resaltado' : '' }}"
                                        data-categoria="{{ $categoria->value }}">
                            @else
                                <div wire:key="dp-{{ $bloque->inicio }}-{{ $categoria->value }}"
                                     class="op-agenda-bloque d-flex align-items-center gap-2 px-2 py-1 {{ $categoria->clasesBloque() }}"
                                     data-categoria="{{ $categoria->value }}">
                            @endif
                                <x-dynamic-component :component="'heroicon-o-' . $bloque->icono" class="icon-16 flex-shrink-0" aria-hidden="true"/>
                                <span class="fw-semibold text-nowrap">{{ $bloque->inicio }}–{{ $bloque->fin }}</span>
                                <span class="text-truncate">
                                    {{ $bloque->etiqueta }}
                                    @if($bloque->detalle && $bloque->detalle !== $bloque->etiqueta)
                                        <span class="text-body-secondary">· {{ $bloque->detalle }}</span>
                                    @endif
                                </span>
                                @if($accion !== null && $bloque->slotId !== null && str_starts_with($accion, 'elegirHueco'))
                                    <span class="ms-auto small text-nowrap">{{ $resaltado && $moviendoCitaId !== null ? 'Mover aquí' : 'Dar cita' }}</span>
                                @endif
                            @if($accion !== null)
                                </button>
                            @else
                                </div>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" wire:click="verDia('{{ $dia }}')" class="btn btn-outline-secondary btn-sm">Ver el día del centro</button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
