{{-- Marco de los modales de la tarjeta «Consentimientos»: título, cuerpo ($cuerpo, una vista), cancelar y enviar ($accion). --}}
<div class="modal fade show d-block" wire:click.self="cerrar" x-data x-on:keydown.escape.window="$wire.cerrar()"
     role="dialog" aria-modal="true" aria-labelledby="{{ $idModal }}-titulo" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <form class="modal-content border-0 shadow" wire:submit="{{ $accion }}">
            <div class="modal-header">
                <h2 id="{{ $idModal }}-titulo" class="modal-title fs-6">{{ $titulo }}</h2>
                <button type="button" wire:click="cerrar" aria-label="Cerrar" class="btn-close"></button>
            </div>

            <div class="modal-body d-flex flex-column gap-3">
                @include($cuerpo)
            </div>

            <div class="modal-footer">
                <button type="button" wire:click="cerrar" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                @if($peligro ?? false)
                    <button type="submit" class="btn btn-danger btn-sm" wire:loading.attr="disabled">{{ $boton }}</button>
                @else
                    <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">{{ $boton }}</button>
                @endif
            </div>
        </form>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
