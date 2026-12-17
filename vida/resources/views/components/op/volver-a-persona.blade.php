{{-- Vuelta a la cabecera de la persona (C7), la misma en la ficha, la Historia Social y el plan: arriba a la izquierda, tamaño medio. Uso: <x-op.volver-a-persona :ciudadano-id="$id"/> --}}
@props(['ciudadanoId'])
<a href="{{ route('ciudadania.ciudadano.cabecera', $ciudadanoId) }}" wire:navigate
   class="btn btn-outline-primary d-inline-flex align-items-center gap-1">
    <x-heroicon-o-arrow-left class="icon-16" aria-hidden="true"/> Volver a la persona
</a>
