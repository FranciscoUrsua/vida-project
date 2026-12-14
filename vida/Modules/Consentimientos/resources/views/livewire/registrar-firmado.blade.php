{{-- «Subir firmado» y «Registrar existente» de la tarjeta «Consentimientos»: los botones y su modal. --}}
<div class="d-flex flex-wrap gap-2">
    @if($this->tiposDisponibles->isNotEmpty())
        @if($this->hojasPendientes->isNotEmpty())
            <button type="button" wire:click="abrirSubir" class="btn btn-outline-secondary btn-sm">Subir firmado</button>
        @endif
        <button type="button" wire:click="abrirExistente" class="btn btn-outline-secondary btn-sm">Registrar existente</button>
    @endif

    @if($modal === 'subir')
        @include('consentimientos::livewire.partials.modal', [
            'idModal' => 'modal-subir-firmado',
            'titulo' => 'Subir hoja firmada',
            'accion' => 'subir',
            'boton' => 'Registrar la hoja',
            'cuerpo' => 'consentimientos::livewire.partials.cuerpo-registrar',
        ])
    @elseif($modal === 'existente')
        @include('consentimientos::livewire.partials.modal', [
            'idModal' => 'modal-registrar-existente',
            'titulo' => 'Registrar consentimiento firmado fuera de VIDA',
            'accion' => 'registrarExistente',
            'boton' => 'Registrar',
            'cuerpo' => 'consentimientos::livewire.partials.cuerpo-registrar',
        ])
    @endif
</div>
