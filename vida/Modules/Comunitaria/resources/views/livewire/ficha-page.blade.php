{{-- Ficha de un espacio o una entidad del directorio comunitario (paso 6.3) --}}
@php
    use Modules\Comunitaria\Models\EspacioComunitario;
    use Modules\Comunitaria\Support\EnlaceComunitario;

    $elemento = $this->elemento;
    $esEspacio = $elemento instanceof EspacioComunitario;
    $puedeEditar = $this->puedeEditar();
@endphp
<div class="op-page">
    <header class="d-flex flex-wrap align-items-center gap-2 p-3 border-bottom">
        <a href="{{ route('comunitaria.directorio') }}" wire:navigate class="btn btn-link btn-sm px-0">
            <x-heroicon-o-arrow-left class="icon-16 me-1" aria-hidden="true"/>Directorio
        </a>
        <h1 class="h5 fw-semibold mb-0">{{ $elemento->nombre }}</h1>
        <span class="badge text-bg-light border">{{ $esEspacio ? 'Espacio comunitario' : 'Entidad' }}</span>
        @unless($elemento->activo)
            <span class="badge text-bg-secondary">De baja</span>
        @endunless
        <div class="ms-auto d-flex gap-2">
            @if($puedeEditar)
                <button type="button" class="btn btn-outline-primary btn-sm" wire:click="abrir('datos')">Editar datos</button>
            @endif
            @can('darDeBaja', $elemento)
                <button type="button" class="btn btn-outline-danger btn-sm" wire:click="abrir('baja')">Dar de baja</button>
            @endcan
        </div>
    </header>

    @if($aviso)
        <div class="alert alert-success m-3 mb-0" role="status">{{ $aviso }}</div>
    @endif

    <section class="p-3 border-bottom" aria-labelledby="datos-heading">
        <h2 class="h6 fw-semibold mb-2" id="datos-heading">Datos</h2>
        <dl class="row mb-0 small">
            @if($esEspacio)
                <dt class="col-sm-3">Tipo</dt><dd class="col-sm-9">{{ $this->catalogo('tipo_espacio')[$elemento->tipo_espacio] ?? $elemento->tipo_espacio }}</dd>
                <dt class="col-sm-3">Temáticas</dt><dd class="col-sm-9">{{ collect($elemento->tematicas())->map(fn ($t) => $this->catalogo('tematica')[$t] ?? $t)->implode(', ') ?: '—' }}</dd>
                <dt class="col-sm-3">Convoca o dinamiza</dt><dd class="col-sm-9">{{ $elemento->convocaEntidad?->nombre ?? $elemento->convoca_texto ?? '—' }}</dd>
                <dt class="col-sm-3">Periodicidad habitual</dt><dd class="col-sm-9">{{ $elemento->periodicidad_texto ?? '—' }}</dd>
            @else
                <dt class="col-sm-3">Tipo y sector</dt><dd class="col-sm-9">{{ $this->catalogo('tipo_entidad')[$elemento->tipo_entidad] ?? $elemento->tipo_entidad }} · {{ $this->catalogo('sector')[$elemento->sector] ?? $elemento->sector }}</dd>
                <dt class="col-sm-3">NIF</dt><dd class="col-sm-9 font-monospace">{{ $elemento->nif ?? '—' }}</dd>
                <dt class="col-sm-3">Contacto general</dt><dd class="col-sm-9">{{ collect([$elemento->telefono, $elemento->email, $elemento->web])->filter()->implode(' · ') ?: '—' }}</dd>
            @endif
            <dt class="col-sm-3">Dirección</dt><dd class="col-sm-9">{{ $elemento->direccion ?? '—' }}</dd>
            @if($elemento->descripcion)
                <dt class="col-sm-3">Descripción</dt><dd class="col-sm-9">{{ $elemento->descripcion }}</dd>
            @endif
        </dl>
        @if($esEspacio && $elemento->entidades->isNotEmpty())
            <h3 class="small fw-semibold mt-3 mb-1">Entidades participantes</h3>
            <ul class="mb-0 small">
                @foreach($elemento->entidades as $entidad)
                    <li><a href="{{ route('comunitaria.entidad', $entidad) }}" wire:navigate>{{ $entidad->nombre }}</a></li>
                @endforeach
            </ul>
        @endif
    </section>

    <section class="p-3 border-bottom" aria-labelledby="contactos-heading">
        <div class="d-flex align-items-center gap-2 mb-2">
            <h2 class="h6 fw-semibold mb-0" id="contactos-heading">Personas de contacto</h2>
            @if($puedeEditar)
                <button type="button" class="btn btn-outline-primary btn-sm ms-auto" wire:click="abrir('contacto')">
                    <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>Añadir contacto
                </button>
            @endif
        </div>
        <ul class="list-group">
            @foreach($this->contactos as $contacto)
                <li class="list-group-item d-flex flex-wrap align-items-center gap-2" wire:key="c-{{ $contacto->id }}">
                    <span class="fw-semibold">{{ $contacto->nombreCompleto() }}</span>
                    @if($contacto->es_referencia)
                        <span class="badge text-bg-primary">Referencia</span>
                    @endif
                    @if($contacto->cargo)
                        <span class="small text-body-secondary">{{ $contacto->cargo }}</span>
                    @endif
                    <span class="small">{{ collect([$contacto->telefono, $contacto->email])->filter()->implode(' · ') }}</span>
                    @if($puedeEditar)
                        <span class="ms-auto d-flex gap-2">
                            @unless($contacto->es_referencia)
                                <button type="button" class="btn btn-link btn-sm p-0" wire:click="marcarReferencia({{ $contacto->id }})">Hacer referencia</button>
                            @endunless
                            <button type="button" class="btn btn-link btn-sm p-0" wire:click="abrir('contacto', {{ $contacto->id }})">Editar</button>
                            <button type="button" class="btn btn-link btn-sm p-0 text-danger" wire:click="abrir('baja_contacto', {{ $contacto->id }})">Dar de baja</button>
                        </span>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    @if($this->centro)
        <section class="p-3" aria-labelledby="mi-centro-heading">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                <h2 class="h6 fw-semibold mb-0" id="mi-centro-heading">Mi centro · {{ $this->centro->nombre }}</h2>
                <div class="ms-auto d-flex gap-2">
                    @if($this->puedeVincular())
                        <button type="button" class="btn btn-outline-primary btn-sm" wire:click="abrir('vinculo')">{{ $this->vinculo ? 'Editar vínculo' : 'Crear vínculo' }}</button>
                        @if($this->vinculo)
                            <button type="button" class="btn btn-outline-danger btn-sm" wire:click="abrir('baja_vinculo')">Dar de baja el vínculo</button>
                        @endif
                    @endif
                    @if($this->vinculo && $this->puedeProgramar())
                        <a href="{{ route('comunitaria.reunion.nueva', ['vinculo' => $this->vinculo->id]) }}" wire:navigate class="btn btn-primary btn-sm">Nueva reunión</a>
                        <a href="{{ route('comunitaria.actividad.nueva', ['vinculo' => $this->vinculo->id]) }}" wire:navigate class="btn btn-outline-primary btn-sm">Nueva actividad</a>
                    @endif
                </div>
            </div>

            @if($this->vinculo === null)
                <x-op.empty icono="link">Tu centro no tiene vínculo activo con {{ $esEspacio ? 'este espacio' : 'esta entidad' }}.</x-op.empty>
            @else
                @php $vinculo = $this->vinculo; @endphp
                <dl class="row small mb-3">
                    <dt class="col-sm-3">Desde</dt><dd class="col-sm-9">{{ $vinculo->desde->format('d/m/Y') }}</dd>
                    @if($vinculo->rol_centro)
                        <dt class="col-sm-3">Rol del centro</dt><dd class="col-sm-9">{{ $this->catalogo('rol_centro')[$vinculo->rol_centro] ?? $vinculo->rol_centro }}</dd>
                    @endif
                    <dt class="col-sm-3">Referente</dt><dd class="col-sm-9">{{ $vinculo->referente?->nombreVisible() ?? '—' }}</dd>
                    <dt class="col-sm-3">Desplazamiento</dt><dd class="col-sm-9">{{ $vinculo->desplazamiento_ida_min !== null ? $vinculo->desplazamiento_ida_min.' + '.$vinculo->desplazamiento_vuelta_min.' min' : 'El del centro' }}</dd>
                </dl>

                <h3 class="small fw-semibold mb-1">Reuniones</h3>
                @if($this->reuniones->isEmpty())
                    <p class="small text-body-secondary">Sin reuniones.</p>
                @else
                    <ul class="list-group mb-3">
                        @foreach($this->reuniones as $reunion)
                            <li class="list-group-item" wire:key="r-{{ $reunion->id }}">
                                <a href="{{ route('comunitaria.reunion', $reunion) }}" wire:navigate class="fw-semibold">{{ $reunion->evento->fecha->format('d/m/Y') }} {{ substr($reunion->evento->hora_inicio, 0, 5) }}</a>
                                <span class="badge text-bg-light border ms-1">{{ $reunion->evento->estado === 'celebrado' ? 'Celebrada' : 'Programada' }}</span>
                                @if($reunion->acuerdos)
                                    <div class="small text-body-secondary mt-1">Acuerdos: {{ \Illuminate\Support\Str::limit($reunion->acuerdos, 160) }}</div>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                <h3 class="small fw-semibold mb-1">Actividades</h3>
                @if($this->actividadesVinculo->isEmpty())
                    <p class="small text-body-secondary mb-0">Sin actividades.</p>
                @else
                    <ul class="mb-0 small">
                        @foreach($this->actividadesVinculo as $actividad)
                            <li wire:key="act-{{ $actividad->id }}"><a href="{{ route('comunitaria.actividad', $actividad) }}" wire:navigate>{{ $actividad->titulo }}</a> · {{ $actividad->estado->label() }}</li>
                        @endforeach
                    </ul>
                @endif
            @endif
        </section>
    @endif

    @if($modal)
        <div class="modal-backdrop fade show"></div>
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modal-ficha-titulo">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-ficha-titulo">
                            {{ match ($modal) { 'datos' => 'Editar datos', 'contacto' => $contactoId ? 'Editar contacto' : 'Añadir contacto', 'baja_contacto' => 'Dar de baja el contacto', 'baja' => 'Dar de baja en el directorio', 'vinculo' => $this->vinculo ? 'Editar vínculo' : 'Crear vínculo', 'baja_vinculo' => 'Dar de baja el vínculo', default => '' } }}
                        </h2>
                        <button type="button" class="btn-close" wire:click="cerrar" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @error('form') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror

                        @if($modal === 'datos')
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label" for="f-nombre">Nombre</label>
                                    <input id="f-nombre" type="text" class="form-control @error('form.nombre') is-invalid @enderror" wire:model="form.nombre">
                                    @error('form.nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @unless($esEspacio)
                                    <div class="col-md-4">
                                        <label class="form-label" for="f-nif">NIF</label>
                                        <input id="f-nif" type="text" class="form-control" wire:model="form.nif">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="f-telefono">Teléfono general</label>
                                        <input id="f-telefono" type="tel" class="form-control" wire:model="form.telefono">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="f-email">Correo general</label>
                                        <input id="f-email" type="email" class="form-control @error('form.email') is-invalid @enderror" wire:model="form.email">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="f-web">Web</label>
                                        <input id="f-web" type="url" class="form-control" wire:model="form.web">
                                    </div>
                                @else
                                    <div class="col-md-6">
                                        <label class="form-label" for="f-convoca">Quién lo convoca o dinamiza</label>
                                        <input id="f-convoca" type="text" class="form-control" wire:model="form.convoca_texto">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="f-periodicidad">Periodicidad habitual</label>
                                        <input id="f-periodicidad" type="text" class="form-control" wire:model="form.periodicidad_texto">
                                    </div>
                                @endunless
                                <div class="col-12">
                                    <label class="form-label" for="f-direccion">Dirección</label>
                                    <input id="f-direccion" type="text" class="form-control" wire:model="form.direccion">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="f-descripcion">Descripción</label>
                                    <textarea id="f-descripcion" class="form-control" rows="2" wire:model="form.descripcion"></textarea>
                                </div>
                            </div>
                        @elseif($modal === 'contacto')
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="fc-nombre">Nombre</label>
                                    <input id="fc-nombre" type="text" class="form-control @error('form.nombre') is-invalid @enderror" wire:model="form.nombre">
                                    @error('form.nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fc-apellidos">Apellidos</label>
                                    <input id="fc-apellidos" type="text" class="form-control" wire:model="form.apellidos">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="fc-cargo">Cargo o función</label>
                                    <input id="fc-cargo" type="text" class="form-control" wire:model="form.cargo">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="fc-telefono">Teléfono</label>
                                    <input id="fc-telefono" type="tel" class="form-control" wire:model="form.telefono">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="fc-email">Correo</label>
                                    <input id="fc-email" type="email" class="form-control @error('form.email') is-invalid @enderror" wire:model="form.email">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="fc-obs">Observaciones</label>
                                    <textarea id="fc-obs" class="form-control" rows="2" wire:model="form.observaciones"></textarea>
                                    <div class="form-text">Sin datos personales sensibles.</div>
                                </div>
                            </div>
                        @elseif($modal === 'baja_contacto')
                            @php $contactoBaja = $this->contactos->firstWhere('id', $contactoId); @endphp
                            @if($contactoBaja?->es_referencia)
                                <div class="mb-3">
                                    <label class="form-label" for="fb-nueva">Nueva persona de referencia</label>
                                    <select id="fb-nueva" class="form-select" wire:model="form.nueva_referencia_id">
                                        <option value="">Elige…</option>
                                        @foreach($this->contactos->where('id', '!=', $contactoId) as $otro)
                                            <option value="{{ $otro->id }}">{{ $otro->nombreCompleto() }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <label class="form-label" for="fb-motivo">Motivo</label>
                            <input id="fb-motivo" type="text" class="form-control" wire:model="form.motivo">
                        @elseif($modal === 'baja' || $modal === 'baja_vinculo')
                            <label class="form-label" for="fbaja-motivo">Motivo</label>
                            <input id="fbaja-motivo" type="text" class="form-control" wire:model="form.motivo">
                        @elseif($modal === 'vinculo')
                            <div class="row g-3">
                                @if($esEspacio)
                                    <div class="col-md-6">
                                        <label class="form-label" for="fv-rol">Rol del centro</label>
                                        <select id="fv-rol" class="form-select" wire:model="form.rol_centro">
                                            <option value="">—</option>
                                            @foreach($this->catalogo('rol_centro') as $clave => $etiqueta)
                                                <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="col-md-6">
                                    <label class="form-label" for="fv-referente">Profesional referente</label>
                                    <select id="fv-referente" class="form-select" wire:model="form.referente_usuario_id">
                                        <option value="">—</option>
                                        @foreach($this->referentesPosibles() as $id => $nombre)
                                            <option value="{{ $id }}">{{ $nombre }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fv-ida">Desplazamiento de ida (min)</label>
                                    <input id="fv-ida" type="number" min="0" max="{{ $this->desplazamientoMaximo }}" class="form-control @error('form.desplazamiento_ida_min') is-invalid @enderror" wire:model="form.desplazamiento_ida_min">
                                    @error('form.desplazamiento_ida_min') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="fv-vuelta">Desplazamiento de vuelta (min)</label>
                                    <input id="fv-vuelta" type="number" min="0" max="{{ $this->desplazamientoMaximo }}" class="form-control @error('form.desplazamiento_vuelta_min') is-invalid @enderror" wire:model="form.desplazamiento_vuelta_min">
                                    @error('form.desplazamiento_vuelta_min') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-12 form-text mt-0">Vacíos: se usa el desplazamiento por defecto del centro.</div>
                                <div class="col-12">
                                    <label class="form-label" for="fv-obs">Observaciones</label>
                                    <textarea id="fv-obs" class="form-control" rows="2" wire:model="form.observaciones"></textarea>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" wire:click="cerrar">Cancelar</button>
                        @php
                            $accion = match ($modal) { 'datos' => 'guardarDatos', 'contacto' => 'guardarContacto', 'baja_contacto' => 'darDeBajaContacto', 'baja' => 'darDeBaja', 'vinculo' => 'guardarVinculo', 'baja_vinculo' => 'darDeBajaVinculo', default => 'cerrar' };
                            $peligro = in_array($modal, ['baja_contacto', 'baja', 'baja_vinculo'], true);
                        @endphp
                        <button type="button" @class(['btn', 'btn-danger' => $peligro, 'btn-primary' => ! $peligro]) wire:click="{{ $accion }}">{{ $peligro ? 'Dar de baja' : 'Guardar' }}</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
