{{-- Últimos accesos al expediente (Historia Social). Visibilidad: AccesosExpedienteQuery::paraUsuario. --}}
<div>
    <section class="border-top pt-3" aria-labelledby="titulo-accesos">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <h3 id="titulo-accesos" class="small text-uppercase fw-bold text-body-secondary mb-0">Últimos accesos</h3>
            @if($this->puedeVerTodos)
                {{-- U3.3: historial completo paginado en el drawer --}}
                <button type="button" wire:click="$dispatch('abrir-historial-accesos')" class="btn btn-link btn-sm text-decoration-none px-0">Ver todo</button>
            @endif
        </div>

        @if($this->accesos->isNotEmpty())
            <div class="list-group list-group-flush">
                @foreach($this->accesos as $acceso)
                    @php $claseAcceso = \App\Support\Auditoria\ClasificacionAcceso::de($acceso, $this->historia); @endphp
                    {{-- U3: cada entrada abre su detalle en el drawer --}}
                    <button type="button" wire:click="$dispatch('abrir-detalle-acceso', { id: {{ $acceso->id }} })"
                            data-acceso="{{ $claseAcceso->tipo() }}" @class([
                        'list-group-item list-group-item-action px-2 py-2 small text-start',
                        'bg-transparent' => ! $claseAcceso->esOtraUo,
                        'opacity-75' => $claseAcceso->esPropio,
                        'bg-warning-subtle rounded' => $claseAcceso->esSospechoso(),
                        'bg-danger-subtle border-start border-3 border-danger rounded' => $claseAcceso->esAnomalo(),
                    ])>
                        <span class="d-flex align-items-center gap-2">
                            <span class="fw-semibold">{{ $acceso->user?->nombreVisible() ?? '—' }}</span>
                            @if($claseAcceso->esOtraUo)
                                <span @class(['badge', 'bg-danger-subtle text-danger-emphasis' => $claseAcceso->esAnomalo(), 'bg-warning-subtle text-warning-emphasis' => ! $claseAcceso->esAnomalo()]) title="Profesional de otra UO">Otra UO</span>
                            @endif
                        </span>
                        <span class="d-flex align-items-center gap-2">
                            <span @class(['fw-semibold' => $claseAcceso->esCambio, 'text-body-secondary' => ! $claseAcceso->esCambio])>
                                {{ \App\Support\Auditoria\ClasificacionAcceso::texto($acceso) }}
                            </span>
                            @if($claseAcceso->esAnomalo())
                                <span class="text-danger" title="Modificación desde otra UO — revisar">
                                    <x-heroicon-o-exclamation-triangle class="icon-14" aria-hidden="true"/>
                                    <span class="visually-hidden">Modificación desde otra UO — revisar</span>
                                </span>
                            @endif
                            <span class="text-body-secondary ms-auto">{{ $acceso->created_at->diffForHumans() }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        @else
            <p class="small text-body-secondary mb-0">Sin accesos registrados.</p>
        @endif
    </section>
    @livewire('intervencion.detalle-acceso-drawer', ['historiaId' => $historiaId], key('drawer-accesos-'.$historiaId))
</div>
