{{-- «Generar documento» de la tarjeta «Consentimientos»: el botón y su modal. --}}
<div>
    @if($this->tiposDisponibles->isNotEmpty())
        <button type="button" wire:click="abrirGenerar" class="btn btn-outline-primary btn-sm">Generar documento</button>
    @endif

    @if($abierto)
        @include('consentimientos::livewire.partials.modal', [
            'idModal' => 'modal-generar-consentimiento',
            'titulo' => 'Generar documento de consentimiento',
            'accion' => 'generar',
            'boton' => 'Generar e imprimir',
            'cuerpo' => 'consentimientos::livewire.partials.cuerpo-generar',
        ])
    @endif
</div>
