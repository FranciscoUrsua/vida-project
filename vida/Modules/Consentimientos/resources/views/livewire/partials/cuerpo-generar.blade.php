{{-- Cuerpo del modal «Generar documento»: tipo, vía y quién firma. --}}
@error('generar') <div class="alert alert-danger py-2 mb-0" role="alert">{{ $message }}</div> @enderror
@include('consentimientos::livewire.partials.tipo-y-via')
@if($this->propuesta !== null)
    @include('consentimientos::livewire.partials.propuesta')
@endif
