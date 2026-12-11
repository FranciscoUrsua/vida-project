{{-- Imprimir hojas de la encuesta de satisfacción (paso 6.1) --}}
<div class="op-page">
    @include('encuestas::livewire.partials.cabecera', ['centro' => $this->centro->nombre])

    <section class="p-3">
        <div class="card">
            <div class="card-body">
                <p class="text-body-secondary">Cada hoja lleva un folio único que no se vincula con ninguna persona. La persona la rellena a mano y la deposita en el buzón; después se graba en «Grabar».</p>

                @error('imprimir') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror

                <form wire:submit="imprimir" class="row g-3 align-items-end">
                    <div class="col-sm-3">
                        <label class="form-label" for="cantidad">Número de hojas</label>
                        <input id="cantidad" type="number" min="1" max="{{ \Modules\Encuestas\Services\ImpresionService::MAXIMO_HOJAS }}" @class(['form-control', 'is-invalid' => $errors->has('cantidad')]) wire:model="cantidad" aria-describedby="cantidad-ayuda">
                        <div id="cantidad-ayuda" class="form-text">Entre 1 y {{ \Modules\Encuestas\Services\ImpresionService::MAXIMO_HOJAS }}.</div>
                        @error('cantidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-sm-6">
                        @include('encuestas::livewire.partials.contexto', ['ayuda' => 'Si se indica, se imprime en la cabecera de la hoja.'])
                    </div>
                    <div class="col-sm-3">
                        <button type="submit" class="btn btn-primary w-100 mb-4" wire:loading.attr="disabled" wire:target="imprimir">
                            <x-heroicon-o-printer class="me-1" width="18" height="18" aria-hidden="true" />
                            Imprimir
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</div>
