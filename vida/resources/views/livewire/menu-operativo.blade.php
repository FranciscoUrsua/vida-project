{{-- Menú lateral único de la superficie operativa (R4.2): App\Support\Menu\RegistroMenu --}}
{{-- Se refresca cada 60 segundos para mantener los contadores al día --}}
<aside class="op-sidebar" wire:poll.60s>
    <nav class="op-nav" aria-label="Navegación principal">
        @foreach($this->secciones as $seccion => $entradas)
            {{-- Grupo desplegable: el estado se guarda en el navegador por grupo ($persist), así
                 sobrevive a la navegación y al sondeo; el grupo de la página actual se abre siempre --}}
            @php
                $seccionActiva = collect($entradas)->contains(fn ($e) => $e->activa());
                // Pendientes del grupo, para no perderlos de vista con el grupo plegado
                $pendientesSeccion = collect($entradas)->filter(fn ($e) => $e->contador !== null)
                    ->sum(fn ($e) => $this->contador($e->contador));
            @endphp
            <div role="group" aria-labelledby="menu-seccion-{{ $seccion }}"
                 wire:key="menu-seccion-{{ $seccion }}"
                 x-data="{ abierta: $persist(true).as('vida.menu.{{ $seccion }}') }"
                 @if($seccionActiva) x-init="abierta = true" @endif>
                <button type="button" id="menu-seccion-{{ $seccion }}"
                        class="btn btn-link w-100 d-flex align-items-center justify-content-between rounded-0 border-0 small fw-semibold text-uppercase text-body-secondary text-decoration-none px-3 pt-3 pb-1"
                        x-on:click="abierta = ! abierta"
                        x-bind:aria-expanded="abierta.toString()"
                        aria-controls="menu-entradas-{{ $seccion }}">
                    <span>{{ \App\Support\Menu\RegistroMenu::SECCIONES[$seccion] }}</span>
                    @if($pendientesSeccion > 0)
                        <span class="op-nav-badge me-2" x-show="! abierta" x-cloak>
                            {{ $pendientesSeccion }}<span class="visually-hidden"> pendientes</span>
                        </span>
                    @endif
                    <x-heroicon-o-chevron-down class="icon-14" aria-hidden="true" x-show="abierta"/>
                    <x-heroicon-o-chevron-right class="icon-14" aria-hidden="true" x-show="! abierta" x-cloak/>
                </button>

                <div id="menu-entradas-{{ $seccion }}" x-show="abierta" x-collapse>
                    {{-- Centro supervisado (componente aparte: el sondeo no lo vuelve a pintar) --}}
                    @if($seccion === 'supervision')
                        <livewire:supervision.selector-centro />
                    @endif

                    @foreach($entradas as $entrada)
                        @php $activa = $entrada->activa(); @endphp
                        <a href="{{ $entrada->url($usuario) }}"
                           @class(['op-nav-item', 'op-nav-item--activo' => $activa])
                           aria-current="{{ $activa ? 'page' : 'false' }}"
                           data-menu="{{ $entrada->clave }}">
                            <x-dynamic-component :component="'heroicon-o-' . $entrada->icono" class="op-nav-icon icon-18" aria-hidden="true"/>
                            <span>{{ $entrada->etiqueta }}</span>
                            @if($entrada->contador !== null && ($total = $this->contador($entrada->contador)) > 0)
                                <span @class(['op-nav-badge', 'op-nav-badge--alerta' => $entrada->contadorAlerta])>
                                    {{ $total }}<span class="visually-hidden"> pendientes</span>
                                </span>
                            @endif
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>
</aside>
