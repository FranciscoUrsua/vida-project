@php
    use Modules\Ciudadania\Support\Ui\Tonos;
@endphp
{{-- Atenciones de la persona en su ficha: historial y registro (páginas grandes, fase 5) --}}
<div>
    {{-- Tras registrar una atención, quien da citas puede darla desde ella (cita generada) --}}
    @if($atencionMensaje !== '')
        <div class="alert alert-success d-flex flex-wrap align-items-center gap-2 py-2 small" role="status">
            {{ $atencionMensaje }}
            @if($ultimaAtencionId && $this->puedeDarCita)
                <a href="{{ route('agenda.citas.nueva', ['ciudadano' => $ciudadanoId, 'atencion' => $ultimaAtencionId]) }}" wire:navigate class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 ms-auto">
                    <x-heroicon-o-calendar-days class="icon-14" aria-hidden="true"/>
                    Dar cita
                </a>
            @endif
        </div>
    @endif

    {{-- ——— Historial de atenciones ——— --}}
    @if($this->historialAtenciones->isNotEmpty() || $this->puedeCrearAtencion)
    <div class="card mb-3" id="ficha-atencion-historial">
        <div class="card-header d-flex align-items-center gap-2">
            <x-heroicon-o-arrow-path class="icon-14" aria-hidden="true"/>
            <h2 class="h6 fw-semibold mb-0">Historial de atenciones</h2>
            <span class="badge rounded-pill text-bg-secondary">{{ $this->historialAtenciones->count() }}</span>
        </div>

        @if($this->historialAtenciones->isEmpty())
            <div class="card-body small text-body-secondary">Sin atenciones registradas.</div>
        @else
        <div class="list-group list-group-flush">
            @foreach($this->historialAtenciones as $registro)
            @php
                $tipoLabel = match($registro->tipo) {
                    'informacion' => 'Información',
                    'actividad'   => 'Actividad',
                    'contacto'    => 'Contacto',
                    default       => $registro->tipo,
                };
            @endphp
            <div class="list-group-item" wire:key="ra-{{ $registro->id }}">
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="fw-semibold">{{ $registro->fecha->format('d/m/Y') }}</span>
                    <span class="badge {{ Tonos::tipoRegistroAtencion($registro->tipo)->clasesSuave() }}">{{ $tipoLabel }}</span>
                    @if($registro->profesional)
                    <span class="text-body-secondary">{{ $registro->profesional?->nombreVisible() }}</span>
                    @endif
                    @if($registro->prestacion)
                    <span class="text-body-secondary">{{ $registro->prestacion->nombre }}</span>
                    @endif
                </div>
                <div class="small mt-1">
                    {{ $registro->resumenHistorial() }}
                </div>
                @if($registro->demanda || $registro->respuesta)
                <button
                    type="button"
                    class="btn btn-link btn-sm p-0 d-inline-flex align-items-center gap-1 collapsed"
                    data-bs-toggle="collapse"
                    data-bs-target="#atencion-{{ $registro->id }}"
                    aria-expanded="false"
                    aria-controls="atencion-{{ $registro->id }}"
                >
                    Detalle
                    <x-heroicon-o-chevron-down class="icon-12 op-toggle-icon" aria-hidden="true"/>
                </button>
                <div class="collapse" id="atencion-{{ $registro->id }}">
                    <dl class="small mt-2 mb-0">
                        @if($registro->demanda)
                        <dt class="text-uppercase text-body-secondary">Demanda</dt>
                        <dd>{{ $registro->demanda }}</dd>
                        @endif
                        @if($registro->respuesta)
                        <dt class="text-uppercase text-body-secondary">Respuesta</dt>
                        <dd class="mb-0">{{ $registro->respuesta }}</dd>
                        @endif
                    </dl>
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @endif
    </div>
    @endif

{{-- ===== MODAL NUEVA ATENCIÓN ===== --}}
@if($modalAtencionAbierto)
<div
    class="modal fade show d-block"
    wire:click.self="cerrarModalAtencion"
    x-data
    x-on:keydown.escape.window="$wire.cerrarModalAtencion()"
    role="dialog"
    aria-modal="true"
    aria-labelledby="modal-atencion-titulo"
    tabindex="-1"
>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h2 id="modal-atencion-titulo" class="modal-title fs-6">Nueva atención</h2>
                <button wire:click="cerrarModalAtencion" aria-label="Cerrar" class="btn-close" type="button"></button>
            </div>

            <div class="modal-body d-flex flex-column gap-3">

                <div>
                    <label class="form-label small fw-semibold" for="at-fecha">Fecha</label>
                    <input
                        type="date"
                        id="at-fecha"
                        wire:model="atencionFecha"
                        class="form-control form-control-sm @error('atencionFecha') is-invalid @enderror"
                        max="{{ now()->toDateString() }}"
                    >
                    @error('atencionFecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <fieldset>
                    <legend class="form-label small fw-semibold">Tipo de atención</legend>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" id="at-tipo-informacion" wire:model="atencionTipo" value="informacion">
                        <label class="form-check-label" for="at-tipo-informacion">Información / orientación</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" id="at-tipo-contacto" wire:model="atencionTipo" value="contacto">
                        <label class="form-check-label" for="at-tipo-contacto">Contacto (llamada, email…)</label>
                    </div>
                </fieldset>

                <div>
                    <label class="form-label small fw-semibold" for="at-demanda">Demanda del ciudadano</label>
                    <textarea
                        id="at-demanda"
                        wire:model="atencionDemanda"
                        class="form-control form-control-sm @error('atencionDemanda') is-invalid @enderror"
                        rows="3"
                        placeholder="Qué solicita o comunica el ciudadano…"
                    ></textarea>
                    @error('atencionDemanda') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                @include('intervencion::partials.vincular-cita')

                <div>
                    <label class="form-label small fw-semibold" for="at-respuesta">Respuesta / actuación</label>
                    <textarea
                        id="at-respuesta"
                        wire:model="atencionRespuesta"
                        class="form-control form-control-sm"
                        rows="2"
                        placeholder="Qué se le informa, orienta o tramita…"
                    ></textarea>
                </div>

                <x-requisitos::resultado :resultado="$this->requisitosAtencion" class="mt-3" />
            </div>

            <div class="modal-footer">
                @error('atencion')
                <div class="alert alert-danger py-2 small w-100 mb-2" role="alert">{{ $message }}</div>
                @enderror
                <button wire:click="cerrarModalAtencion" class="btn btn-outline-secondary btn-sm" type="button">Cancelar</button>
                <button wire:click="guardarAtencion" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1" type="button">
                    <x-heroicon-o-check class="icon-14" aria-hidden="true"/>
                    Guardar atención
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif
</div>
