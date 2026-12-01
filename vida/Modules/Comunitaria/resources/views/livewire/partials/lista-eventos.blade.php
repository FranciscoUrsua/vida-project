{{-- Lista de reuniones y sesiones (eventos dinamizadores) con su enlace al módulo --}}
@php
    use Modules\Comunitaria\Support\EnlaceComunitario;
@endphp
@if($eventos->isEmpty())
    <x-op.empty icono="calendar">{{ $vacio }}</x-op.empty>
@else
    <ul class="list-group">
        @foreach($eventos as $evento)
            <li class="list-group-item d-flex flex-wrap align-items-center gap-2" wire:key="e-{{ $evento->id }}">
                <span class="fw-semibold">{{ $evento->fecha->format('d/m/Y') }} {{ substr($evento->hora_inicio, 0, 5) }}–{{ substr($evento->hora_fin, 0, 5) }}</span>
                @php $url = EnlaceComunitario::deEvento($evento); @endphp
                @if($url)
                    <a href="{{ $url }}" wire:navigate>{{ EnlaceComunitario::contexto($evento) }}</a>
                @else
                    <span>{{ $evento->titulo }}</span>
                @endif
                <span class="small text-body-secondary ms-auto">{{ $evento->profesionales->map(fn ($p) => $p->nombreVisible())->implode(', ') }}</span>
            </li>
        @endforeach
    </ul>
@endif
