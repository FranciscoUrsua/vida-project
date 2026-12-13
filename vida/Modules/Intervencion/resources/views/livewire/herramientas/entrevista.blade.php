{{-- Herramienta «Entrevista» de la Historia Social (páginas grandes, fase 5): entrevista, seguimiento y evaluación de objetivos --}}
<div>
    @include('intervencion::partials.vincular-cita')
        <div class="card card-body mb-3">
            <h3 class="h6 fw-bold mb-3">Registrar entrevista</h3>
            <div class="row g-2 mb-3">
                <div class="col-md-6">
                    <label for="entrevista-tipo" class="form-label small fw-semibold mb-1">Tipo</label>
                    <select id="entrevista-tipo" wire:model="formEntrevista.tipo" class="form-select form-select-sm">
                        <option value="seguimiento">Seguimiento</option>
                        <option value="inicial">Inicial</option>
                        <option value="urgencia">Urgencia</option>
                        <option value="informativa">Informativa</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label for="entrevista-modalidad" class="form-label small fw-semibold mb-1">Modalidad</label>
                    <select id="entrevista-modalidad" wire:model="formEntrevista.modalidad" class="form-select form-select-sm">
                        <option value="presencial">Presencial</option>
                        <option value="telefonica">Telefónica</option>
                        <option value="videollamada">Videollamada</option>
                        <option value="domicilio">Domicilio</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label for="entrevista-notas" class="form-label small fw-semibold mb-1">Notas generales</label>
                <textarea id="entrevista-notas" wire:model="formEntrevista.notas" rows="3" class="form-control form-control-sm" placeholder="Observaciones de la entrevista..."></textarea>
            </div>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="entrevista-programar" wire:model.live="formEntrevista.programar_seguimiento">
                <label class="form-check-label small" for="entrevista-programar">Programar siguiente seguimiento</label>
            </div>
            @if($formEntrevista['programar_seguimiento'])
                <div class="mb-3">
                    <label for="entrevista-fecha-seguimiento" class="form-label small fw-semibold mb-1">Fecha siguiente seguimiento</label>
                    <input id="entrevista-fecha-seguimiento" type="date" wire:model="formEntrevista.fecha_siguiente_seguimiento" class="form-control form-control-sm w-auto">
                </div>

                {{-- Evaluación de objetivos en el seguimiento (fase 3, bloque C) --}}
                @if($this->objetivosParaEvaluar->isNotEmpty())
                    <fieldset class="mb-3">
                        <legend class="small fw-semibold mb-2">Evaluación de objetivos <span class="fw-normal text-body-secondary">(opcional)</span></legend>
                        @foreach($this->objetivosParaEvaluar as $objetivo)
                            <div class="border rounded p-2 mb-2" wire:key="evaluar-objetivo-{{ $objetivo->id }}">
                                <p class="small mb-1">{{ $objetivo->texto }}</p>
                                @if($objetivo->indicador)
                                    <p class="small text-body-secondary mb-1">
                                        {{ $objetivo->indicador->descripcion }}
                                        @if($objetivo->indicador->valoracion_actual)
                                            · Ahora: {{ $objetivo->indicador->valoresPosibles()[$objetivo->indicador->valoracion_actual] ?? $objetivo->indicador->valoracion_actual }}
                                            ({{ $objetivo->indicador->fecha_valoracion?->format('d/m/Y') }})
                                        @endif
                                    </p>
                                    <label for="valorar-{{ $objetivo->indicador->id }}" class="visually-hidden">Valoración del indicador</label>
                                    <select id="valorar-{{ $objetivo->indicador->id }}" wire:model.live="valoracionesSeguimiento.{{ $objetivo->indicador->id }}" class="form-select form-select-sm w-auto d-inline-block">
                                        <option value="">Sin valorar</option>
                                        @foreach($objetivo->indicador->valoresPosibles() as $valor => $etiqueta)
                                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                        @endforeach
                                    </select>
                                @endif
                                <label for="estado-objetivo-{{ $objetivo->id }}" class="form-label small mb-0 ms-2">Estado</label>
                                <select id="estado-objetivo-{{ $objetivo->id }}" wire:model="estadosObjetivos.{{ $objetivo->id }}" class="form-select form-select-sm w-auto d-inline-block">
                                    <option value="">Sin cambio ({{ str_replace('_', ' ', $objetivo->estado) }})</option>
                                    <option value="pendiente">Pendiente</option>
                                    <option value="en_proceso">En proceso</option>
                                    <option value="conseguido">Conseguido</option>
                                    <option value="abandonado">Abandonado</option>
                                </select>
                            </div>
                        @endforeach
                    </fieldset>
                @endif
                @error('evaluacion') <div class="alert alert-danger py-2 small">{{ $message }}</div> @enderror
                {{-- Escalas recomendadas por el tipo del plan (paso 5.5): recomiendan, no obligan --}}
                @if($this->escalasRecomendadas !== [])
                    <div class="mb-3">
                        <p class="small fw-semibold mb-2">Escalas recomendadas para este plan</p>
                        <ul class="list-group">
                            @foreach($this->escalasRecomendadas as $escala)
                                <li class="list-group-item d-flex align-items-center gap-2 small" wire:key="seguimiento-escala-{{ $escala['tipo']->id }}">
                                    <span class="flex-fill">
                                        {{ $escala['tipo']->nombre }}
                                        <span class="text-body-secondary">· {{ $escala['pases']->first()?->fecha ? 'Último pase: '.$escala['pases']->first()->fecha->format('d/m/Y') : 'Sin pases' }}</span>
                                    </span>
                                    <a href="{{ route('intervencion.escala.nueva', ['historia' => $historiaId, 'tipo_escala' => $escala['tipo']->id]) }}" class="btn btn-outline-secondary btn-sm">Aplicar</a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if($this->planActivo && $this->puedeSolicitarCita)
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="entrevista-solicitar-cita" wire:model.live="formEntrevista.solicitar_cita">
                        <label class="form-check-label small" for="entrevista-solicitar-cita">Solicitar cita para ese seguimiento</label>
                    </div>
                    @if($formEntrevista['solicitar_cita'])
                        <div class="mb-3">
                            <label for="entrevista-tipo-cita" class="form-label small fw-semibold mb-1">Tipo de cita</label>
                            <select id="entrevista-tipo-cita" wire:model="formEntrevista.tipo_cita_id" class="form-select form-select-sm w-auto">
                                <option value="">Elige…</option>
                                @foreach($this->tiposCitaSeguimiento as $id => $nombre)
                                    <option value="{{ $id }}">{{ $nombre }}</option>
                                @endforeach
                            </select>
                            <div class="form-text">Contigo, a partir de la fecha del seguimiento.</div>
                        </div>
                    @endif
                @endif
            @endif
            <div class="d-flex gap-2">
                <button type="button" wire:click="guardarEntrevista" class="btn btn-primary btn-sm">Guardar entrevista</button>
                <button type="button" wire:click="cancelar" class="btn btn-outline-secondary btn-sm">Cancelar</button>
            </div>
        </div>
</div>
