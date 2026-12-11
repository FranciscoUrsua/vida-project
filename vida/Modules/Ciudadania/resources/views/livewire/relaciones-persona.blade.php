{{--
    Relaciones de una persona (Ciudadania\Http\Livewire\RelacionesPersona).
    Ficha: tarjeta con las vigentes, el historial y la gestión. Historia Social ($soloLectura):
    representante, enlace a todas las relaciones y sus dos modales.
    Una persona protegida que no se puede ver sale como «Persona con protección especial»,
    sin enlace, contacto ni acciones (CLAUDE.md §3, PresentacionPersona).
--}}
<div>
@php $personas = $this->personasRelacionadas; @endphp

@if($soloLectura)
    {{-- ——— Historia Social: consulta compacta ——— --}}
    @php $representante = $this->representante; @endphp
    <div class="d-flex flex-wrap align-items-center gap-2 small mt-1">
        @if($representante)
            @php $personaRepresentante = $personas[$representante->id]; @endphp
            <span class="text-body-secondary">Representante</span>
            @if($personaRepresentante['visible'])
                <button type="button" wire:click="abrirModalRepresentante"
                        class="btn btn-link btn-sm p-0 fw-semibold text-decoration-none d-inline-flex align-items-center gap-1"
                        title="Ver datos de contacto del representante">
                    {{ $personaRepresentante['nombre'] }}
                    <x-heroicon-o-chevron-right class="icon-12" aria-hidden="true"/>
                </button>
            @else
                <span class="fw-semibold text-body-secondary">{{ $personaRepresentante['nombre'] }}</span>
            @endif
            <span class="text-body-tertiary" aria-hidden="true">·</span>
        @endif
        <button type="button" wire:click="abrirModalRelaciones"
                class="btn btn-link btn-sm p-0 text-decoration-none d-inline-flex align-items-center gap-1"
                title="Ver todas las personas relacionadas">
            <x-heroicon-o-share class="icon-12" aria-hidden="true"/>
            Ver todas las relaciones
        </button>
    </div>

    {{-- Modal: contacto del representante (solo si se le puede ver) --}}
    @if($modalRepresentanteAbierto && $representante && $personas[$representante->id]['visible'])
    <div class="modal fade show d-block" wire:click.self="cerrarModalRepresentante" x-data
         x-on:keydown.escape.window="$wire.cerrarModalRepresentante()" role="dialog" aria-modal="true"
         aria-labelledby="modal-representante-titulo" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-sm">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="modal-representante-titulo" class="modal-title fs-6">Representante</h2>
                    <button wire:click="cerrarModalRepresentante" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body d-flex flex-column gap-2">
                    <span class="fw-semibold">{{ $personas[$representante->id]['nombre'] }}</span>
                    @if($representante->telefono)
                    <a href="tel:{{ $representante->telefono }}" class="d-inline-flex align-items-center gap-1 text-decoration-none">
                        <x-heroicon-o-phone class="icon-14" aria-hidden="true"/>
                        {{ $representante->telefono }}
                    </a>
                    @endif
                    @if($representante->email)
                    <a href="mailto:{{ $representante->email }}" class="d-inline-flex align-items-center gap-1 text-decoration-none">
                        <x-heroicon-o-envelope class="icon-14" aria-hidden="true"/>
                        {{ $representante->email }}
                    </a>
                    @endif
                    @if(! $representante->telefono && ! $representante->email)
                    <span class="small text-body-secondary fst-italic">Sin datos de contacto registrados.</span>
                    @endif
                    <a href="{{ $personas[$representante->id]['url'] }}" class="small d-inline-flex align-items-center gap-1 mt-2" wire:navigate>
                        <x-heroicon-o-arrow-top-right-on-square class="icon-12" aria-hidden="true"/>
                        Ver persona
                    </a>
                </div>
                <div class="modal-footer">
                    <button type="button" wire:click="cerrarModalRepresentante" class="btn btn-outline-secondary btn-sm">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- Modal: todas las relaciones vigentes, por tipo --}}
    @if($modalRelacionesAbierto)
    <div class="modal fade show d-block" wire:click.self="cerrarModalRelaciones" x-data
         x-on:keydown.escape.window="$wire.cerrarModalRelaciones()" role="dialog" aria-modal="true"
         aria-labelledby="modal-relaciones-titulo" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="modal-relaciones-titulo" class="modal-title fs-6">Personas relacionadas</h2>
                    <button wire:click="cerrarModalRelaciones" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @forelse($this->relacionesAgrupadas as $slug => $grupo)
                    <section class="mb-3" wire:key="grupo-{{ $slug }}">
                        <h3 class="h6 fw-semibold d-flex align-items-center gap-2">
                            {{ $grupo['etiqueta'] }}
                            <span class="badge rounded-pill text-bg-secondary">{{ $grupo['miembros']->count() }}</span>
                        </h3>
                        <ul class="list-group list-group-flush">
                            @foreach($grupo['miembros'] as $persona)
                            @php $presentada = $personas[$persona->id]; @endphp
                            {{-- La clave no usa el id: de una persona protegida que no se puede ver no sale ningún dato --}}
                            <li class="list-group-item d-flex align-items-center justify-content-between gap-2 px-0" wire:key="rel-{{ $slug }}-{{ $loop->index }}">
                                <div>
                                    <span @class(['fw-semibold', 'text-body-secondary' => ! $presentada['visible']])>{{ $presentada['nombre'] }}</span>
                                    @if($presentada['visible'] && $persona->telefono)
                                    <div class="small text-body-secondary">{{ $persona->telefono }}</div>
                                    @endif
                                </div>
                                @if($presentada['visible'])
                                <a href="{{ $presentada['url'] }}" class="btn btn-outline-secondary btn-sm" wire:navigate title="Ver persona" aria-label="Ver persona">
                                    <x-heroicon-o-arrow-top-right-on-square class="icon-12" aria-hidden="true"/>
                                </a>
                                @endif
                            </li>
                            @endforeach
                        </ul>
                    </section>
                    @empty
                    <div class="text-center py-3">
                        <p>No hay personas relacionadas registradas.</p>
                        <a href="{{ route('ciudadania.ciudadano.ficha', $ciudadanoId) }}" wire:navigate>
                            Gestionar relaciones en la ficha del ciudadano
                        </a>
                    </div>
                    @endforelse
                </div>
                <div class="modal-footer justify-content-between">
                    <a href="{{ route('ciudadania.ciudadano.ficha', $ciudadanoId) }}" class="small d-inline-flex align-items-center gap-1" wire:navigate>
                        <x-heroicon-o-arrow-top-right-on-square class="icon-12" aria-hidden="true"/>
                        Gestionar relaciones en la ficha
                    </a>
                    <button type="button" wire:click="cerrarModalRelaciones" class="btn btn-outline-secondary btn-sm">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

@else
    {{-- ——— Ficha: tarjeta con gestión ——— --}}
    @php
        $relacionesActivas = $this->relacionesActivas;
        $relacionesHist    = $this->relacionesHistoricas->filter(fn ($r) => $r->fecha_fin !== null);
        $puedeEditarRel    = $this->puedeEditarRelaciones;
    @endphp
    <div class="card card-body mb-3">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h6 fw-semibold d-flex align-items-center gap-2 mb-0">
                <x-heroicon-o-users class="icon-16" aria-hidden="true"/>
                Relaciones
            </h2>
            @if($puedeEditarRel)
                <button wire:click="abrirModalNuevaRelacion" type="button" class="btn btn-outline-secondary btn-sm d-inline-flex align-items-center gap-1">
                    <x-heroicon-o-plus class="icon-14" aria-hidden="true"/>
                    Añadir relación
                </button>
            @endif
        </div>

        @if($relacionMensaje)
            <div class="alert alert-success py-2 small" role="status">{{ $relacionMensaje }}</div>
        @endif

        @if($relacionesActivas->isEmpty())
            <p class="small text-body-secondary mb-0">Sin relaciones registradas.</p>
        @else
            <div class="list-group list-group-flush">
                @foreach($relacionesActivas as $rel)
                @php
                    $etiquetaTipo = $rel->tipoRelacion?->etiqueta ?? $rel->tipo_relacion;
                    $persona      = $personas[$rel->ciudadano_relacionado_id] ?? ['visible' => false, 'nombre' => '—', 'url' => null];
                    $editable     = $puedeEditarRel && $persona['visible'];
                @endphp
                <div @class(['list-group-item d-flex align-items-center gap-2 px-0', 'list-group-item-action' => $editable])
                     wire:key="relacion-{{ $rel->id }}"
                     @if($editable) wire:click="abrirModalEditarRelacion({{ $rel->id }})" role="button" @endif>
                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ $etiquetaTipo }}</span>
                    @if($persona['url'])
                        <a wire:navigate href="{{ $persona['url'] }}" class="fw-semibold" wire:click.stop>{{ $persona['nombre'] }}</a>
                    @else
                        <span @class(['fw-semibold', 'text-body-secondary' => ! $persona['visible']])>{{ $persona['nombre'] }}</span>
                    @endif
                    @if($rel->patria_potestad_limitada)
                        <span class="badge bg-warning-subtle text-warning-emphasis">Patria potestad limitada</span>
                    @endif
                    @if($rel->alcance_representacion)
                        <span class="small text-body-secondary">Alcance: {{ collect($rel->alcance_representacion)->map(fn ($a) => \Modules\Ciudadania\Enums\AmbitoRepresentacion::tryFrom($a)?->etiqueta())->filter()->implode(', ') }}</span>
                    @endif
                    @if($editable)
                        <x-heroicon-o-chevron-right class="icon-14 ms-auto text-body-tertiary" aria-hidden="true"/>
                    @endif
                </div>
                @endforeach
            </div>
        @endif

        {{-- Tutela de entidad pública (docs/modulo-consentimientos.md §5) --}}
        @php $tutela = $this->tutelaVigente; @endphp
        @if($tutela || $puedeEditarRel)
            <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-2 border-top small">
                <span class="fw-semibold">Tutela de entidad pública</span>
                @if($tutela)
                    <span>{{ $tutela->organo }}, desde el {{ $tutela->fecha_inicio->format('d/m/Y') }}</span>
                    @if($puedeEditarRel)
                        <button wire:click="cerrarTutela" type="button"
                            wire:confirm="¿Cerrar la tutela de entidad pública? Deja de tener efecto desde hoy."
                            class="btn btn-sm btn-outline-danger ms-auto">Cerrar tutela</button>
                    @endif
                @else
                    <span class="text-body-secondary">No consta.</span>
                    <button wire:click="abrirModalTutela" type="button" class="btn btn-sm btn-outline-secondary ms-auto">Registrar tutela</button>
                @endif
            </div>
            @error('tutelaOrgano')
                @unless($modalTutelaAbierto)<div class="text-danger small mt-1">{{ $message }}</div>@endunless
            @enderror
        @endif

        @if($relacionesHist->isNotEmpty())
            <div class="mt-2">
                <button wire:click="toggleHistorialRelaciones" type="button"
                    class="btn btn-link btn-sm text-decoration-none px-0 d-inline-flex align-items-center gap-1">
                    <x-dynamic-component :component="$mostrarHistorialRelaciones ? 'heroicon-o-chevron-up' : 'heroicon-o-chevron-down'" class="icon-14" aria-hidden="true"/>
                    {{ $mostrarHistorialRelaciones ? 'Ocultar historial' : "Ver historial ({$relacionesHist->count()})" }}
                </button>
                @if($mostrarHistorialRelaciones)
                    <div class="list-group list-group-flush">
                        @foreach($relacionesHist as $rel)
                        <div class="list-group-item d-flex align-items-center gap-2 px-0 small text-body-secondary" wire:key="relacion-hist-{{ $rel->id }}">
                            <span class="badge bg-secondary-subtle text-secondary-emphasis">{{ $rel->tipoRelacion?->etiqueta ?? $rel->tipo_relacion }}</span>
                            <span>{{ ($personas[$rel->ciudadano_relacionado_id] ?? null)['nombre'] ?? '—' }}</span>
                            <span class="ms-auto">hasta {{ $rel->fecha_fin?->format('d/m/Y') }}</span>
                        </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif
    </div>

    {{-- Modal: alta o edición de una relación --}}
    @if($modalRelacionAbierto)
    <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modal-relacion-titulo"
         wire:click.self="cerrarModalRelacion">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="modal-relacion-titulo" class="modal-title fs-6">{{ $relacionId ? 'Editar relación' : 'Nueva relación' }}</h2>
                    <button wire:click="cerrarModalRelacion" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    @if(! $relacionId)
                    {{-- Tipo, persona y fecha: solo en el alta --}}
                    <div class="mb-3">
                        <label for="relacion-tipo" class="form-label small fw-semibold">Tipo de relación <span class="text-danger">*</span></label>
                        <select id="relacion-tipo" wire:model="relacionTipo" class="form-select form-select-sm @error('relacionTipo') is-invalid @enderror">
                            <option value="">— Seleccionar —</option>
                            @foreach($this->tiposRelacion as $slug => $etiqueta)
                                <option value="{{ $slug }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @error('relacionTipo')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="relacion-busqueda" class="form-label small fw-semibold">Ciudadano <span class="text-danger">*</span></label>
                        @php $seleccionado = $this->ciudadanoSeleccionadoRelacion; @endphp
                        @if($seleccionado)
                            <div class="d-flex align-items-center gap-2">
                                <span class="fw-semibold">{{ $seleccionado->nombre_completo }}</span>
                                <button type="button" wire:click="$set('relacionCiudadanoSeleccionado', null)"
                                    class="btn btn-sm btn-outline-secondary p-1" aria-label="Quitar ciudadano seleccionado">
                                    <x-heroicon-o-x-mark class="icon-14" aria-hidden="true"/>
                                </button>
                            </div>
                        @else
                            <input id="relacion-busqueda" type="text" wire:model.live.debounce.300ms="relacionBusqueda"
                                placeholder="Escribir nombre (mín. 2 caracteres)…" class="form-control form-control-sm" autocomplete="off">
                            @if($this->relacionResultadosBusqueda->isNotEmpty())
                                <div class="list-group mt-1">
                                    @foreach($this->relacionResultadosBusqueda as $sug)
                                        <button type="button" wire:click="seleccionarCiudadanoRelacion({{ $sug->id }})"
                                            class="list-group-item list-group-item-action small" wire:key="sugerencia-{{ $sug->id }}">
                                            {{ $sug->nombre_completo }}
                                        </button>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                        @error('relacionCiudadanoSeleccionado')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="relacion-fecha" class="form-label small fw-semibold">Fecha de inicio <span class="text-danger">*</span></label>
                        <input id="relacion-fecha" type="date" wire:model="relacionFechaInicio"
                            class="form-control form-control-sm @error('relacionFechaInicio') is-invalid @enderror">
                        @error('relacionFechaInicio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    @endif

                    @php $implicacion = $this->implicacionEnEdicion; @endphp
                    @if($implicacion?->llevaAlcance())
                    <fieldset class="mb-3">
                        <legend class="form-label small fw-semibold">Alcance de la representación</legend>
                        <p class="form-text mt-0">Sin ningún ámbito marcado, no se considera que represente a la persona en nada.</p>
                        @foreach($this->ambitosRepresentacion() as $valor => $etiqueta)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="alcance-{{ $valor }}" value="{{ $valor }}" wire:model="relacionAlcance">
                                <label class="form-check-label small" for="alcance-{{ $valor }}">{{ $etiqueta }}</label>
                            </div>
                        @endforeach
                        @error('relacionAlcance')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </fieldset>
                    @elseif($implicacion === \Modules\Ciudadania\Enums\ImplicacionFuncional::Progenitor)
                    <div class="mb-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" role="switch" id="relacion-limitada" wire:model.live="relacionLimitada">
                            <label class="form-check-label small fw-semibold" for="relacion-limitada">Patria potestad limitada</label>
                        </div>
                        <p class="form-text mt-0">Privación, suspensión o atribución exclusiva al otro progenitor.</p>
                        @if($relacionLimitada)
                            <label for="relacion-motivo" class="form-label small fw-semibold">Motivo <span class="text-danger">*</span></label>
                            <textarea id="relacion-motivo" wire:model="relacionMotivoLimitacion" rows="2"
                                class="form-control form-control-sm @error('relacionMotivoLimitacion') is-invalid @enderror"></textarea>
                            @error('relacionMotivoLimitacion')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        @endif
                        @error('relacionAlcance')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    @endif
                    @if($implicacion?->llevaAlcance() || $implicacion === \Modules\Ciudadania\Enums\ImplicacionFuncional::Progenitor)
                    <div class="mb-3">
                        <label for="relacion-documento" class="form-label small fw-semibold">Documento de soporte</label>
                        <select id="relacion-documento" wire:model="relacionDocumentoSoporte" class="form-select form-select-sm">
                            <option value="">— Ninguno —</option>
                            @foreach($this->documentosPersona as $id => $etiqueta)
                                <option value="{{ $id }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Un documento ya subido a la carpeta de la persona (resolución, sentencia…).</div>
                    </div>
                    @endif

                    <div>
                        <label for="relacion-observaciones" class="form-label small fw-semibold">Observaciones</label>
                        <textarea id="relacion-observaciones" wire:model="relacionObservaciones" rows="3" placeholder="Opcional…"
                            class="form-control form-control-sm @error('relacionObservaciones') is-invalid @enderror"></textarea>
                        @error('relacionObservaciones')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="modal-footer justify-content-between">
                    <div>
                        @if($relacionId)
                            <button wire:click="cerrarRelacion({{ $relacionId }})" type="button"
                                wire:confirm="¿Confirmar el cierre de esta relación? Se establecerá fecha de fin hoy."
                                class="btn btn-sm btn-outline-danger">
                                Cerrar relación
                            </button>
                        @endif
                    </div>
                    <div class="d-flex gap-2">
                        <button wire:click="cerrarModalRelacion" type="button" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        <button wire:click="guardarRelacion" type="button" class="btn btn-primary btn-sm">Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- Modal: alta de la tutela de entidad pública --}}
    @if($modalTutelaAbierto)
    <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modal-tutela-titulo"
         wire:click.self="cerrarModalTutela">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="modal-tutela-titulo" class="modal-title fs-6">Tutela de entidad pública</h2>
                    <button wire:click="cerrarModalTutela" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label for="tutela-organo" class="form-label small fw-semibold">Órgano <span class="text-danger">*</span></label>
                        <input id="tutela-organo" type="text" wire:model="tutelaOrgano" placeholder="P. ej. Comisión de Tutela del Menor"
                            class="form-control form-control-sm @error('tutelaOrgano') is-invalid @enderror">
                        @error('tutelaOrgano')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="tutela-fecha" class="form-label small fw-semibold">Fecha de inicio <span class="text-danger">*</span></label>
                        <input id="tutela-fecha" type="date" wire:model="tutelaFechaInicio"
                            class="form-control form-control-sm @error('tutelaFechaInicio') is-invalid @enderror">
                        @error('tutelaFechaInicio')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="mb-3">
                        <label for="tutela-documento" class="form-label small fw-semibold">Documento</label>
                        <select id="tutela-documento" wire:model="tutelaDocumento" class="form-select form-select-sm">
                            <option value="">— Ninguno —</option>
                            @foreach($this->documentosPersona as $id => $etiqueta)
                                <option value="{{ $id }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="tutela-observaciones" class="form-label small fw-semibold">Observaciones</label>
                        <textarea id="tutela-observaciones" wire:model="tutelaObservaciones" rows="2" placeholder="Opcional…" class="form-control form-control-sm"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button wire:click="cerrarModalTutela" type="button" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                    <button wire:click="guardarTutela" type="button" class="btn btn-primary btn-sm">Guardar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif
@endif
</div>
