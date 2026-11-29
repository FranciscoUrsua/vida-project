{{-- Casos de un profesional en el centro, con «Cambiar referencia» en cada uno (pieza compartida de Mi equipo y la bandeja) --}}
<div>
    @if($this->autorizado)
        @if($this->casos->isEmpty())
            <p class="text-body-secondary small mb-0">No es referencia de ningún caso en este centro.</p>
        @else
            <ul class="list-group list-group-flush">
                @foreach($this->casos as $caso)
                    <li class="list-group-item bg-transparent px-0" wire:key="caso-{{ $caso['historia_id'] }}">
                        @if($caso['url'])
                            <a href="{{ $caso['url'] }}" wire:navigate class="fw-medium">{{ $caso['nombre'] }}</a>
                        @else
                            <span class="fw-medium">{{ $caso['nombre'] }}</span>
                        @endif
                        @livewire('intervencion.cambio-referencia', ['historiaId' => $caso['historia_id']], key('casos-cambio-referencia-'.$caso['historia_id']))
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
