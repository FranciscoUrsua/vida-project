{{-- «Instrumentos recomendados para este plan» (paso 5): recomiendan, no obligan. Sin instrumentos, no se pinta. --}}
<div>
@if($this->valoraciones !== [] || $this->escalas !== [])
<div class="card" id="ps-instrumentos">
    <div class="card-header bg-transparent d-flex align-items-center gap-2 fw-semibold">
        <x-heroicon-o-clipboard-document-list class="icon-16"/>
        Instrumentos recomendados para este plan
    </div>
    <div class="card-body d-flex flex-column gap-4">
        @if($this->valoraciones !== [])
            <section aria-labelledby="instrumentos-valoraciones">
                <h3 id="instrumentos-valoraciones" class="small text-uppercase text-secondary fw-semibold mb-2">Fichas de valoración</h3>
                <ul class="list-group">
                    @foreach($this->valoraciones as $valoracion)
                        <li class="list-group-item d-flex flex-wrap align-items-center gap-2" wire:key="instrumento-ficha-{{ $valoracion['tipo']->id }}">
                            <div class="flex-fill">
                                <div class="fw-semibold">{{ $valoracion['tipo']->nombre }}</div>
                                <div class="small text-body-secondary">
                                    @if($valoracion['ultima'])
                                        Última: {{ $valoracion['fecha']?->format('d/m/Y') }}
                                        @if($valoracion['en_diagnostico']) · En el diagnóstico @endif
                                    @else
                                        Sin registrar
                                    @endif
                                </div>
                            </div>
                            @if($this->puedeActuar)
                                @if($valoracion['ultima'] && ! $valoracion['en_diagnostico'])
                                    <button type="button" wire:click="incluirEnDiagnostico({{ $valoracion['ultima']->id }})" class="btn btn-outline-primary btn-sm">
                                        Incluir en el diagnóstico
                                    </button>
                                @endif
                                <a href="{{ route('intervencion.valoracion.nueva', ['historia' => $this->plan->historia_id, 'tipo_ficha' => $valoracion['tipo']->id]) }}"
                                   class="btn btn-outline-secondary btn-sm">Registrar</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if($this->escalas !== [])
            <section aria-labelledby="instrumentos-escalas">
                <h3 id="instrumentos-escalas" class="small text-uppercase text-secondary fw-semibold mb-2">Escalas</h3>
                <ul class="list-group">
                    @foreach($this->escalas as $escala)
                        <li class="list-group-item" wire:key="instrumento-escala-{{ $escala['tipo']->id }}">
                            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                                <div class="fw-semibold flex-fill">{{ $escala['tipo']->nombre }}</div>
                                @if($this->puedeActuar)
                                    <a href="{{ route('intervencion.escala.nueva', ['historia' => $this->plan->historia_id, 'tipo_escala' => $escala['tipo']->id]) }}"
                                       class="btn btn-outline-secondary btn-sm">Aplicar</a>
                                @endif
                            </div>
                            @forelse($escala['pases'] as $pase)
                                @php $resultado = \Modules\Escalas\Support\ResultadoEscala::dePase($pase); @endphp
                                <div class="border-top pt-2 mt-2" wire:key="instrumento-pase-{{ $pase->id }}">
                                    <p class="small text-body-secondary mb-1">{{ $loop->first ? 'Último pase' : 'Pase anterior' }} · {{ $pase->fecha?->format('d/m/Y') }}</p>
                                    @if($resultado['valoracion'] && mb_strlen($resultado['valoracion']) > 200)
                                        <details class="mb-2">
                                            <summary class="small"><strong>Valoración profesional:</strong> {{ \Illuminate\Support\Str::limit($resultado['valoracion'], 200) }} <span class="link-primary">Ver más</span></summary>
                                            <p class="small mb-0 mt-1">{!! nl2br(e($resultado['valoracion'])) !!}</p>
                                        </details>
                                        @php $resultado['valoracion'] = null; @endphp
                                    @endif
                                    @include('intervencion::partials.resultado-escala', ['resultado' => $resultado])
                                </div>
                            @empty
                                <p class="small text-body-secondary mb-0">Sin pases completados.</p>
                            @endforelse
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</div>
@endif
</div>
