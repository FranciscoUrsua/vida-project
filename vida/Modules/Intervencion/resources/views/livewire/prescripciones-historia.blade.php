{{-- Recursos prescritos en curso de la persona: banda, resumen y cancelación motivada (U2; páginas grandes, fase 5) --}}
<div>
    @if($this->prescripcionesActivas->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-3 px-3 py-2 border-bottom bg-body-tertiary small">
            <span class="fw-bold d-inline-flex align-items-center gap-1">
                <x-heroicon-o-building-storefront class="icon-16" aria-hidden="true"/>
                Recursos prescritos ({{ $this->prescripcionesActivas->count() }})
            </span>
            <div class="d-flex gap-2 flex-wrap">
                {{-- U2: cada recurso con su nombre; la modal da el resumen y la cancelación --}}
                @foreach($this->prescripcionesActivas as $presc)
                    <button type="button" wire:click="verPrescripcion({{ $presc->id }})"
                            class="btn btn-sm btn-outline-secondary py-0">
                        {{ $presc->nombreRecurso() }} · {{ $presc->etiquetaEstado() }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Modal de resumen de una prescripción (U2) con la cancelación motivada (U2.1, U2.2) --}}
    @if($presc = $this->prescripcionAbierta)
    @php
        $destinoPresc = $presc->destino();
        $centroDestino = $presc->centroDestino();
        $planPresc = $presc->planIntervencion;
        $esperaActiva = $presc->listaEspera?->estado === 'activa' ? $presc->listaEspera : null;
    @endphp
    <div class="modal fade show d-block"
         wire:click.self="cerrarPrescripcion"
         x-data x-init="$nextTick(() => $el.focus())" x-on:keydown.escape.window="$wire.cerrarPrescripcion()"
         role="dialog" aria-modal="true" aria-labelledby="titulo-prescripcion" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 class="modal-title h6 fw-semibold" id="titulo-prescripcion">{{ $presc->nombreRecurso() }}</h2>
                    <button wire:click="cerrarPrescripcion" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <dl class="row small mb-0">
                        <dt class="col-5 text-body-secondary fw-normal">Prestación</dt>
                        <dd class="col-7">{{ $presc->prestacion?->nombre ?? '—' }}</dd>
                        <dt class="col-5 text-body-secondary fw-normal">Destino</dt>
                        <dd class="col-7">
                            @if($destinoPresc instanceof \Modules\Centro\Models\SesionActividad)
                                {{ $destinoPresc->actividad?->nombre }}
                                <span class="d-block text-body-secondary">Sesión del {{ $destinoPresc->fecha->format('d/m/Y') }} a las {{ \Illuminate\Support\Str::of($destinoPresc->hora_inicio)->substr(0, 5) }}</span>
                            @elseif($destinoPresc)
                                {{ $destinoPresc->nombre }}
                            @else
                                —
                            @endif
                            @if($centroDestino)
                                <span class="d-block text-body-secondary">{{ $centroDestino->nombre }}</span>
                            @endif
                        </dd>
                        @if($presc->plaza)
                            <dt class="col-5 text-body-secondary fw-normal">Plaza asignada</dt>
                            <dd class="col-7">{{ $presc->plaza->nombre }}</dd>
                        @endif
                        <dt class="col-5 text-body-secondary fw-normal">Estado</dt>
                        <dd class="col-7">{{ $presc->etiquetaEstado() }}</dd>
                        @if($esperaActiva)
                            <dt class="col-5 text-body-secondary fw-normal">Lista de espera</dt>
                            <dd class="col-7">Posición {{ $esperaActiva->posicion }}</dd>
                        @endif
                        <dt class="col-5 text-body-secondary fw-normal">Prescripción</dt>
                        <dd class="col-7">{{ $presc->fecha_prescripcion?->format('d/m/Y') ?? '—' }}</dd>
                        @if($presc->fecha_asignacion)
                            <dt class="col-5 text-body-secondary fw-normal">Asignación</dt>
                            <dd class="col-7">{{ $presc->fecha_asignacion->format('d/m/Y') }}</dd>
                        @endif
                        <dt class="col-5 text-body-secondary fw-normal">Inicio y fin</dt>
                        <dd class="col-7">{{ $presc->fecha_inicio?->format('d/m/Y') ?? '—' }} – {{ $presc->fecha_fin?->format('d/m/Y') ?? '—' }}</dd>
                        <dt class="col-5 text-body-secondary fw-normal">Plan</dt>
                        <dd class="col-7">
                            @if($planPresc)
                                @can('view', $planPresc)
                                    <a href="{{ route('intervencion.plan.show', $planPresc) }}" wire:navigate>{{ $planPresc->tipoPlan?->nombre ?? 'Plan' }}</a>
                                @else
                                    {{ $planPresc->tipoPlan?->nombre ?? 'Plan' }}
                                @endcan
                            @else
                                Sin plan vinculado
                            @endif
                        </dd>
                        @if($presc->compromiso)
                            <dt class="col-5 text-body-secondary fw-normal">Compromiso</dt>
                            <dd class="col-7">{{ $presc->compromiso->prestacion?->nombre }}@if($presc->compromiso->descripcion_especifica) · {{ $presc->compromiso->descripcion_especifica }}@endif</dd>
                        @endif
                        <dt class="col-5 text-body-secondary fw-normal">Prescrita por</dt>
                        <dd class="col-7">{{ $presc->profesional?->nombre_completo ?? '—' }}</dd>
                        @if($presc->notas)
                            <dt class="col-5 text-body-secondary fw-normal">Notas</dt>
                            <dd class="col-7">{!! nl2br(e($presc->notas)) !!}</dd>
                        @endif
                    </dl>

                    @if($cancelandoPrescripcion)
                        <form wire:submit="cancelarPrescripcion" class="border-top pt-3 mt-3">
                            <label for="motivo-cancelacion" class="form-label small fw-semibold">Motivo de la cancelación</label>
                            <textarea id="motivo-cancelacion" wire:model="motivoCancelacion" rows="3"
                                      class="form-control @error('motivoCancelacion') is-invalid @enderror"
                                      aria-describedby="motivo-cancelacion-ayuda"></textarea>
                            <div id="motivo-cancelacion-ayuda" class="form-text">Obligatorio, al menos 10 caracteres. Queda en la auditoría.</div>
                            @error('motivoCancelacion')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="d-flex justify-content-end gap-2 mt-2">
                                <button type="button" wire:click="$set('cancelandoPrescripcion', false)" class="btn btn-outline-secondary btn-sm">Volver</button>
                                <button type="submit" class="btn btn-danger btn-sm" wire:loading.attr="disabled">Confirmar la cancelación</button>
                            </div>
                        </form>
                    @endif
                </div>
                <div class="modal-footer justify-content-between">
                    @if(! $cancelandoPrescripcion && ! $this->modoLectura)
                        @can('cancel', $presc)
                            <button type="button" wire:click="iniciarCancelacionPrescripcion" class="btn btn-outline-danger btn-sm">Cancelar prescripción</button>
                        @endcan
                    @endif
                    <button type="button" wire:click="cerrarPrescripcion" class="btn btn-outline-secondary btn-sm ms-auto">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif
</div>
