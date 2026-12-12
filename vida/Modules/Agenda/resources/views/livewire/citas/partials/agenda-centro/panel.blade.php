{{-- Panel lateral de la agenda del centro: detalle, dar cita, nueva cita, reprogramar, cancelar y buscador de citas. --}}
<div class="card shadow-sm sticky-top" data-panel="{{ $panel }}">
    <div class="card-header d-flex align-items-center justify-content-between py-2">
        <h2 class="h6 mb-0">
            @switch($panel)
                @case('cita') Cita @break
                @case('evento') Evento @break
                @case('dar') Dar cita en este hueco @break
                @case('dada') Cita dada @break
                @case('nueva') Nueva cita @break
                @case('mover') Reprogramar @break
                @case('reprogramar') Confirmar el cambio @break
                @case('cancelar') Cancelar la cita @break
                @case('buscar') Buscar la cita de una persona @break
            @endswitch
        </h2>
        <button type="button" class="btn-close" wire:click="escape" aria-label="Cerrar (Esc)"></button>
    </div>
    <div class="card-body small">

        @if($panel === 'cita' && ($d = $this->detalleCita))
            @error('cita') <div class="alert alert-danger py-2" role="alert">{{ $message }}</div> @enderror
            <dl class="row mb-3">
                <dt class="col-5">Fecha</dt><dd class="col-7 text-capitalize">{{ $d['fecha'] }}</dd>
                <dt class="col-5">Hora</dt><dd class="col-7">{{ $d['hora'] }}</dd>
                <dt class="col-5">Profesional</dt><dd class="col-7">{{ $d['profesional'] }}</dd>
                <dt class="col-5">Persona</dt>
                <dd class="col-7">
                    @if($d['protegida'])
                        Persona con protección especial
                    @elseif($d['pendiente_identificar'])
                        Pendiente de identificar
                    @else
                        {{ $d['ciudadano'] }}
                        @if($d['telefono'])<span class="d-block text-body-secondary">{{ $d['telefono'] }}</span>@endif
                    @endif
                </dd>
                <dt class="col-5">Cita</dt><dd class="col-7">{{ $d['etiqueta'] }}</dd>
                <dt class="col-5">Modalidad</dt><dd class="col-7">{{ $d['modalidad'] }}</dd>
                <dt class="col-5">Estado</dt><dd class="col-7">{{ $d['estado'] }}</dd>
                @if($d['canal'])<dt class="col-5">Pedida por</dt><dd class="col-7">{{ $d['canal'] }}</dd>@endif
                @if($d['observaciones'])<dt class="col-5">Observaciones</dt><dd class="col-7">{{ $d['observaciones'] }}</dd>@endif
                <dt class="col-5">Reprogramaciones</dt><dd class="col-7">{{ $d['reprogramaciones'] }}</dd>
            </dl>
            <div class="d-flex flex-wrap gap-2">
                @if($d['puede_reprogramar'])
                    <button type="button" wire:click="empezarModoMover({{ $d['id'] }})" class="btn btn-primary btn-sm">Reprogramar</button>
                @endif
                @if($d['puede_cancelar'])
                    <button type="button" wire:click="abrirCancelar({{ $d['id'] }})" class="btn btn-outline-danger btn-sm">Cancelar</button>
                @endif
                @if($d['ciudadano_id'])
                    <a href="{{ route('ciudadania.ciudadano.ficha', $d['ciudadano_id']) }}" wire:navigate class="btn btn-outline-secondary btn-sm">Abrir ficha</a>
                @endif
            </div>

        @elseif($panel === 'evento' && ($b = $this->bloqueEvento))
            {{-- Lo de RN-AC-04 y nada más: tipo, franja y, si es dinamizador, el lugar --}}
            <dl class="row mb-0">
                <dt class="col-5">Tipo</dt><dd class="col-7">{{ $b->etiqueta }}</dd>
                <dt class="col-5">Horario</dt><dd class="col-7">{{ $b->inicio }}–{{ $b->fin }}</dd>
                @if($b->detalle)<dt class="col-5">Lugar</dt><dd class="col-7">{{ $b->detalle }}</dd>@endif
            </dl>

        @elseif($panel === 'dar' && ($h = $this->hueco))
            <p class="mb-2">
                <span class="fw-semibold">{{ $h['profesional'] }}</span><br>
                <span class="text-capitalize">{{ $h['fecha'] }}</span> a las {{ $h['hora'] }}
                @if($h['tipo']) · {{ $h['tipo'] }} @endif
                @if($h['urgencias']) <span class="badge bg-danger-subtle text-danger-emphasis">Reserva urgencias</span> @endif
            </p>
            @error('dar') <div class="alert alert-danger py-2" role="alert">{{ $message }}</div> @enderror

            @if($this->personaDar === null)
                <p class="fw-semibold mb-1">Persona</p>
                @include('agenda::livewire.citas.partials.buscar-persona', ['accion' => 'elegirPersonaDar', 'etiqueta' => 'Elegir'])
            @else
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold">{{ $this->personaDar->nombre_completo }}</span>
                    <button type="button" wire:click="cambiarPersonaDar" class="btn btn-link btn-sm p-0">Cambiar</button>
                </div>
                @error('ciudadanoDarId') <div class="text-danger-emphasis mb-2">{{ $message }}</div> @enderror

                <div class="mb-2">
                    <label for="dar-tipo" class="form-label fw-semibold mb-1">Tipo de cita</label>
                    <select id="dar-tipo" wire:model.live="dar.tipo_cita_id" class="form-select form-select-sm">
                        <option value="">Elige…</option>
                        @foreach($this->tiposDelHueco as $id => $etiqueta)
                            <option value="{{ $id }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                    @error('dar.tipo_cita_id') <div class="text-danger-emphasis">{{ $message }}</div> @enderror
                </div>
                <div class="mb-2">
                    <label for="dar-urgencia" class="form-label fw-semibold mb-1">Urgencia</label>
                    <select id="dar-urgencia" wire:model.live="dar.urgencia" class="form-select form-select-sm">
                        {{-- En una reserva de urgencias solo cabe una cita urgente (RN-AC-06) --}}
                        @if(! $h['urgencias'])
                            <option value="ordinaria">Ordinaria</option>
                            <option value="preferente">Preferente</option>
                        @endif
                        <option value="urgente">Urgente</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label for="dar-observaciones" class="form-label fw-semibold mb-1">Observaciones para quien cita</label>
                    <textarea id="dar-observaciones" wire:model="dar.observaciones" rows="2" class="form-control form-control-sm" maxlength="500"></textarea>
                    <div class="form-text">Sin datos de salud ni de la situación de la persona.</div>
                </div>
                <fieldset class="mb-3">
                    <legend class="form-label fw-semibold mb-1 fs-6">Canal</legend>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" id="dar-canal-presencial" value="presencial" wire:model="dar.canal">
                        <label class="form-check-label" for="dar-canal-presencial">Presencial</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" id="dar-canal-telefono" value="telefonico" wire:model="dar.canal">
                        <label class="form-check-label" for="dar-canal-telefono">Teléfono</label>
                    </div>
                </fieldset>

                @if($avisosVistos)
                    @php
                        $avisos = $this->avisosDar;
                    @endphp
                    <div class="alert alert-warning py-2" role="alert" data-avisos>
                        @if($avisos['solicitud'])
                            <p class="mb-2">Esta persona ya tiene una solicitud de cita en la bandeja ({{ $avisos['solicitud']['etiqueta'] }}).</p>
                            @if($avisos['solicitud']['citable'])
                                <button type="button" wire:click="citarSolicitudExistente" class="btn btn-sm btn-warning mb-2">Citar esa solicitud</button>
                            @else
                                <p class="mb-2">La está gestionando otra persona.</p>
                            @endif
                        @endif
                        @if($avisos['referencia'])
                            <p class="mb-1">Su profesional de referencia es {{ $avisos['referencia'] }}. ¿Seguir?</p>
                        @endif
                        @if($avisos['otra_cita'])
                            <p class="mb-1">Ya tiene otra cita ese día a las {{ $avisos['otra_cita'] }}.</p>
                        @endif
                    </div>
                @endif
                <x-requisitos::resultado :resultado="$this->requisitosDar" />
                <button type="button" wire:click="confirmarDar" class="btn btn-primary btn-sm">{{ $avisosVistos ? 'Dar la cita de todos modos' : 'Dar la cita' }}</button>
            @endif

        @elseif($panel === 'dada' && $citaDada)
            <p class="mb-2">Dígale o anote a la persona:</p>
            <dl class="row mb-3">
                <dt class="col-5">Día</dt><dd class="col-7 text-capitalize">{{ $citaDada['fecha'] }}</dd>
                <dt class="col-5">Hora</dt><dd class="col-7">{{ $citaDada['hora'] }}</dd>
                <dt class="col-5">Profesional</dt><dd class="col-7">{{ $citaDada['profesional'] }}</dd>
                <dt class="col-5">Cita</dt><dd class="col-7">{{ $citaDada['etiqueta'] }}</dd>
                <dt class="col-5">Modalidad</dt><dd class="col-7">{{ $citaDada['modalidad'] }}</dd>
                <dt class="col-5">Dónde</dt><dd class="col-7">{{ $citaDada['centro'] }}<span class="d-block text-body-secondary">{{ $citaDada['direccion'] }}</span></dd>
            </dl>
            <a href="{{ route('ciudadania.ciudadano.ficha', $citaDada['ciudadano_id']) }}" wire:navigate class="btn btn-outline-secondary btn-sm">Abrir ficha</a>

        @elseif($panel === 'nueva')
            @error('nueva') <div class="alert alert-danger py-2" role="alert">{{ $message }}</div> @enderror
            @if($this->personaDar === null)
                <p class="fw-semibold mb-1">Persona</p>
                @include('agenda::livewire.citas.partials.buscar-persona', ['accion' => 'elegirPersonaDar', 'etiqueta' => 'Elegir'])
            @else
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="fw-semibold">{{ $this->personaDar->nombre_completo }}</span>
                    <button type="button" wire:click="cambiarPersonaDar" class="btn btn-link btn-sm p-0">Cambiar</button>
                </div>
                @include('agenda::livewire.citas.partials.formulario-solicitud', ['prefijo' => 'agenda-nueva', 'conMotivo' => false])
                <div class="d-flex align-items-center gap-3 my-2">
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" id="nueva-canal-presencial" value="presencial" wire:model="canalNueva">
                        <label class="form-check-label" for="nueva-canal-presencial">Presencial</label>
                    </div>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" id="nueva-canal-telefono" value="telefonico" wire:model="canalNueva">
                        <label class="form-check-label" for="nueva-canal-telefono">Teléfono</label>
                    </div>
                    <button type="button" wire:click="buscarHuecosNueva" class="btn btn-primary btn-sm ms-auto">Buscar huecos</button>
                </div>
                @if($propuestas !== null)
                    @if($propuestas === [])
                        <p class="text-body-secondary mb-0">{{ $sinAgendaNueva ? 'El centro no tiene agenda publicada en ese periodo.' : 'No hay huecos con estos datos.' }}</p>
                    @else
                        <x-requisitos::resultado :resultado="$this->requisitosDar" />
                        <p class="mb-1">Elige un hueco aquí o en la agenda (resaltados):</p>
                        <div class="list-group">
                            @foreach($propuestas as $p)
                                <button type="button" wire:key="prop-{{ $p['slot_id'] }}" wire:click="citarPropuesta({{ $p['slot_id'] }})" class="list-group-item list-group-item-action small">
                                    <span class="fw-semibold text-capitalize">{{ $p['fecha'] }} · {{ $p['hora'] }}</span>
                                    <span class="d-block text-body-secondary">{{ $p['profesional'] }} · {{ $p['modo'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                @endif
            @endif

        @elseif($panel === 'mover')
            <p class="mb-0">Elige en la agenda uno de los huecos resaltados. Puedes cambiar de semana sin salir.</p>

        @elseif($panel === 'reprogramar' && ($cambio = $this->cambioPropuesto()))
            @error('reprogramar') <div class="alert alert-danger py-2" role="alert">{{ $message }}</div> @enderror
            <p class="mb-1"><span class="text-body-secondary">Antes:</span> {{ $cambio['antes'] }}</p>
            <p class="mb-3"><span class="text-body-secondary">Después:</span> <strong>{{ $cambio['despues'] }}</strong></p>
            <fieldset class="mb-2">
                <legend class="form-label fw-semibold mb-1 fs-6">A petición de</legend>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="mover-ciudadano" value="ciudadano" wire:model="mover.pedido_por">
                    <label class="form-check-label" for="mover-ciudadano">La persona</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="mover-centro" value="centro" wire:model="mover.pedido_por">
                    <label class="form-check-label" for="mover-centro">El centro</label>
                </div>
            </fieldset>
            <fieldset class="mb-2">
                <legend class="form-label fw-semibold mb-1 fs-6">Canal</legend>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="mover-canal-presencial" value="presencial" wire:model="mover.canal">
                    <label class="form-check-label" for="mover-canal-presencial">Presencial</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="mover-canal-telefono" value="telefonico" wire:model="mover.canal">
                    <label class="form-check-label" for="mover-canal-telefono">Teléfono</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="mover-canal-interno" value="interno" wire:model="mover.canal">
                    <label class="form-check-label" for="mover-canal-interno">Sin la persona</label>
                </div>
            </fieldset>
            <div class="mb-3">
                <label for="mover-motivo" class="form-label fw-semibold mb-1">Motivo</label>
                <input id="mover-motivo" type="text" wire:model="mover.motivo" class="form-control form-control-sm" maxlength="500">
                @error('mover.motivo') <div class="text-danger-emphasis">{{ $message }}</div> @enderror
            </div>
            <div class="d-flex gap-2">
                <button type="button" wire:click="confirmarReprogramar" class="btn btn-primary btn-sm">Reprogramar</button>
                <button type="button" wire:click="$set('panel', 'mover')" class="btn btn-outline-secondary btn-sm">Elegir otro hueco</button>
            </div>

        @elseif($panel === 'cancelar')
            @error('cancelar') <div class="alert alert-danger py-2" role="alert">{{ $message }}</div> @enderror
            <div class="mb-2">
                <label for="cancelar-motivo" class="form-label fw-semibold mb-1">Motivo</label>
                <input id="cancelar-motivo" type="text" wire:model="cancelacion.motivo" class="form-control form-control-sm" maxlength="500">
                @error('cancelacion.motivo') <div class="text-danger-emphasis">{{ $message }}</div> @enderror
            </div>
            <fieldset class="mb-2">
                <legend class="form-label fw-semibold mb-1 fs-6">A petición de</legend>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="cancelar-ciudadano" value="ciudadano" wire:model="cancelacion.pedido_por">
                    <label class="form-check-label" for="cancelar-ciudadano">La persona</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="cancelar-centro" value="centro" wire:model="cancelacion.pedido_por">
                    <label class="form-check-label" for="cancelar-centro">El centro</label>
                </div>
            </fieldset>
            <fieldset class="mb-2">
                <legend class="form-label fw-semibold mb-1 fs-6">Canal</legend>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="cancelar-canal-presencial" value="presencial" wire:model="cancelacion.canal">
                    <label class="form-check-label" for="cancelar-canal-presencial">Presencial</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="cancelar-canal-telefono" value="telefonico" wire:model="cancelacion.canal">
                    <label class="form-check-label" for="cancelar-canal-telefono">Teléfono</label>
                </div>
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="radio" id="cancelar-canal-interno" value="interno" wire:model="cancelacion.canal">
                    <label class="form-check-label" for="cancelar-canal-interno">Sin la persona</label>
                </div>
            </fieldset>
            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" id="cancelar-solicitud" wire:model="cancelacion.abrir_solicitud">
                <label class="form-check-label" for="cancelar-solicitud">Abrir solicitud nueva en la bandeja</label>
            </div>
            <button type="button" wire:click="confirmarCancelar" class="btn btn-danger btn-sm">Cancelar la cita</button>

        @elseif($panel === 'buscar')
            <form wire:submit="buscarCitas" class="d-flex gap-2 mb-2" role="search">
                <label for="buscar-citas" class="visually-hidden">Nombre, documento o teléfono</label>
                <input id="buscar-citas" type="search" wire:model="busquedaCitas" class="form-control form-control-sm" placeholder="Nombre, documento o teléfono" autocomplete="off">
                <button type="submit" class="btn btn-outline-primary btn-sm">Buscar</button>
            </form>
            @if($resultadosCitas !== null)
                @forelse($resultadosCitas as $persona)
                    <div class="border-top pt-2 mt-2" wire:key="res-{{ $persona['id'] }}">
                        @if($persona['restringido'])
                            <p class="text-body-secondary mb-0">Persona con protección especial. Sus citas se consultan desde su centro.</p>
                        @else
                            <p class="fw-semibold mb-1">{{ $persona['nombre'] }}</p>
                            @forelse($persona['citas'] as $c)
                                <div class="mb-2" wire:key="res-cita-{{ $c['id'] }}">
                                    <span class="text-capitalize">{{ $c['fecha'] }}</span> · {{ $c['hora'] }} · {{ $c['etiqueta'] }} · {{ $c['modalidad'] }}
                                    <span class="d-block text-body-secondary">{{ $c['profesional'] }}</span>
                                    @if($c['de_este_centro'])
                                        <button type="button" wire:click="verCitaEnAgenda({{ $c['id'] }})" class="btn btn-link btn-sm p-0">Ver en la agenda</button>
                                    @else
                                        <span class="d-block">{{ $c['centro'] }} · {{ $c['direccion'] }}</span>
                                    @endif
                                </div>
                            @empty
                                <p class="text-body-secondary mb-0">No tiene citas próximas.</p>
                            @endforelse
                        @endif
                    </div>
                @empty
                    <p class="text-body-secondary mb-0">No se ha encontrado a nadie.</p>
                @endforelse
            @endif
        @endif
    </div>
</div>
