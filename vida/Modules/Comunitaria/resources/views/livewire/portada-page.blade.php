{{-- Portada de intervención comunitaria del centro (paso 6.1) --}}
@php
    use Modules\Comunitaria\Support\EnlaceComunitario;
@endphp
<div class="op-page">
    @include('comunitaria::livewire.partials.cabecera', ['titulo' => 'Intervención comunitaria'])

    <section class="p-3 border-bottom" aria-labelledby="vinculos-heading">
        <div class="d-flex align-items-center gap-2 mb-2">
            <h2 class="h6 fw-semibold mb-0" id="vinculos-heading">Espacios y entidades con vínculo</h2>
            <a href="{{ route('comunitaria.directorio') }}" wire:navigate class="btn btn-outline-primary btn-sm ms-auto">
                <x-heroicon-o-magnifying-glass class="icon-16 me-1" aria-hidden="true"/>Directorio
            </a>
        </div>
        @if($this->vinculos->isEmpty())
            <x-op.empty icono="building-office-2">El centro aún no tiene vínculos. Busca en el directorio para crear uno.</x-op.empty>
        @else
            <ul class="list-group">
                @foreach($this->vinculos as $vinculo)
                    <li class="list-group-item d-flex flex-wrap align-items-center gap-2" wire:key="v-{{ $vinculo->id }}">
                        <a href="{{ EnlaceComunitario::deElemento($vinculo->vinculable) }}" wire:navigate class="fw-semibold">{{ $vinculo->vinculable->nombre }}</a>
                        <span class="badge text-bg-light border">{{ $vinculo->esDeEspacio() ? 'Espacio' : 'Entidad' }}</span>
                        @if($vinculo->referente)
                            <span class="small text-body-secondary ms-auto">Referente: {{ $vinculo->referente->nombreVisible() }}</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="p-3 border-bottom" aria-labelledby="proximos-heading">
        <h2 class="h6 fw-semibold mb-2" id="proximos-heading">Próximas reuniones y sesiones ({{ $this->ventanaDias }} días)</h2>
        @include('comunitaria::livewire.partials.lista-eventos', ['eventos' => $this->proximos, 'vacio' => 'No hay reuniones ni sesiones en los próximos '.$this->ventanaDias.' días.'])
    </section>

    <section class="p-3 border-bottom" aria-labelledby="pendientes-heading">
        <h2 class="h6 fw-semibold mb-2" id="pendientes-heading">Pendientes de cerrar</h2>
        @include('comunitaria::livewire.partials.lista-eventos', ['eventos' => $this->pendientesCerrar, 'vacio' => 'No hay reuniones ni sesiones pendientes de cerrar.'])
    </section>

    <section class="p-3" aria-labelledby="actividades-heading">
        <div class="d-flex align-items-center gap-2 mb-2">
            <h2 class="h6 fw-semibold mb-0" id="actividades-heading">Actividades comunitarias</h2>
            @if($this->gestiona)
                <a href="{{ route('comunitaria.actividad.nueva') }}" wire:navigate class="btn btn-primary btn-sm ms-auto">
                    <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>Nueva actividad
                </a>
            @endif
        </div>
        @if($this->actividades->isEmpty())
            <x-op.empty icono="user-group">El centro no tiene actividades comunitarias.</x-op.empty>
        @else
            <div class="row g-3">
                @foreach($this->estados() as $estado)
                    @php $deEstado = $this->actividades->where('estado', $estado); @endphp
                    <div class="col-md-6 col-xl-3">
                        <h3 class="small fw-semibold text-body-secondary text-uppercase">{{ $estado->label() }} ({{ $deEstado->count() }})</h3>
                        <ul class="list-unstyled mb-0">
                            @foreach($deEstado as $actividad)
                                <li wire:key="a-{{ $actividad->id }}"><a href="{{ route('comunitaria.actividad', $actividad) }}" wire:navigate>{{ $actividad->titulo }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        @endif
    </section>
</div>
