{{-- Campo de selección múltiple de una ficha: casillas (12 o menos) o selector con búsqueda, y «Otros» --}}
<div id="{{ $idCampo }}" role="group" aria-label="{{ $campo['etiqueta'] ?? 'Opciones' }}">
    @if($this->conCasillas())
        @foreach($this->opciones as $valorOpcion => $etiqueta)
            <div class="form-check" wire:key="opcion-{{ $valorOpcion }}">
                <input class="form-check-input" type="checkbox" id="{{ $idCampo }}-{{ $loop->index }}"
                       value="{{ $valorOpcion }}" wire:model.live="seleccion" @disabled($deshabilitado)>
                <label class="form-check-label small" for="{{ $idCampo }}-{{ $loop->index }}">{{ $etiqueta }}</label>
            </div>
        @endforeach
    @else
        @if($seleccion !== [])
            <div class="d-flex flex-wrap gap-1 mb-1">
                @foreach($seleccion as $elegido)
                    @continue($elegido === \App\Support\Fichas\ValidadorDatosFicha::VALOR_OTRO)
                    <span class="badge text-bg-light border d-inline-flex align-items-center gap-1 fw-normal" wire:key="elegido-{{ $elegido }}">
                        {{ $this->opciones[$elegido] ?? $elegido }}
                        @unless($deshabilitado)
                            <button type="button" class="btn-close" aria-label="Quitar {{ $this->opciones[$elegido] ?? $elegido }}"
                                    wire:click="quitar(@js($elegido))"></button>
                        @endunless
                    </span>
                @endforeach
            </div>
        @endif
        @unless($deshabilitado)
            <input id="{{ $idCampo }}-buscar" type="search" wire:model.live.debounce.300ms="busqueda" class="form-control form-control-sm"
                   placeholder="Escribe para buscar y añadir" autocomplete="off" aria-label="Buscar opciones" />
            @if(count($this->resultados) > 0)
                <div class="list-group op-lista-scroll mt-1" role="listbox" aria-label="Opciones">
                    @foreach($this->resultados as $opcion)
                        <button type="button" class="list-group-item list-group-item-action py-1 small" role="option"
                                wire:key="resultado-{{ $opcion['valor'] }}" wire:click="anadir(@js($opcion['valor']))">
                            {{ $opcion['etiqueta'] }}
                        </button>
                    @endforeach
                </div>
            @elseif(trim($busqueda) !== '')
                <div class="form-text">Ninguna opción contiene «{{ $busqueda }}».</div>
            @endif
        @endunless
    @endif

    @if($this->permiteOtro())
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="{{ $idCampo }}-otro"
                   value="{{ \App\Support\Fichas\ValidadorDatosFicha::VALOR_OTRO }}" wire:model.live="seleccion" @disabled($deshabilitado)>
            <label class="form-check-label small" for="{{ $idCampo }}-otro">Otros</label>
        </div>
        @if($this->otroMarcado())
            <label for="{{ $idCampo }}-otro-texto" class="visually-hidden">Especifique</label>
            <input id="{{ $idCampo }}-otro-texto" type="text" wire:model.live.debounce.300ms="otro" placeholder="Especifique"
                   class="form-control form-control-sm mt-1" @disabled($deshabilitado)>
        @endif
    @endif
</div>
