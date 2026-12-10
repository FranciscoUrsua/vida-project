{{--
    Unidad de convivencia (Ciudadania\Http\Livewire\UnidadConvivenciaPanel).
    Superficies: historia (acordeón y modal de gestión), ficha (tarjeta y, con `gestionarConvivencia`,
    el mismo modal; también en el alta) y plan (insignias, solo lectura).
    Un conviviente protegido que no se puede ver sale como «Persona con protección especial»,
    sin enlace ni acciones (CLAUDE.md §3, PresentacionPersona).
--}}
<div>
@php
    $miembros  = $this->ucMiembrosActivos;
    $personas  = $this->personasUc;
    $etiquetas = $this->relacionesMiembrosUc;
@endphp

@if($superficie === 'plan')
    @if($miembros->isNotEmpty())
    <div class="mt-3 pt-3 border-top">
        <div class="small text-uppercase fw-semibold text-body-secondary mb-2">Unidad de convivencia</div>
        @foreach($miembros as $miembro)
        <span class="badge rounded-pill border border-secondary-subtle text-body fw-normal me-1 mb-1" wire:key="uc-plan-{{ $miembro->id }}">
            {{ $personas[$miembro->ciudadano_id]['nombre'] }}
            @if($etiquetas->get($miembro->ciudadano_id))
            <span class="text-secondary ms-1">{{ $etiquetas->get($miembro->ciudadano_id) }}</span>
            @endif
        </span>
        @endforeach
    </div>
    @endif

@elseif($superficie === 'ficha')
    {{-- Quien edita relaciones gestiona también aquí la unidad (padrón D1, `gestionarConvivencia`) --}}
    @php $gestionaFicha = $this->puedeGestionar; @endphp
    @if($miembros->isNotEmpty() || $gestionaFicha)
    <div class="card card-body mb-3">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
            <h2 class="h6 fw-semibold d-flex align-items-center gap-2 mb-0">
                <x-heroicon-o-home class="icon-16" aria-hidden="true"/>
                Unidad de convivencia
            </h2>
            @if($gestionaFicha)
                <button type="button" wire:click="abrirModalUc" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1">
                    <x-heroicon-o-users class="icon-14" aria-hidden="true"/>
                    Gestionar UC
                </button>
            @endif
        </div>
        @if($miembros->isEmpty())
            <p class="small text-body-secondary fst-italic mb-0">Sin unidad de convivencia registrada.</p>
        @endif
        <div class="list-group list-group-flush">
            @foreach($miembros as $miembro)
            @php $persona = $personas[$miembro->ciudadano_id]; @endphp
            <div class="list-group-item d-flex align-items-center gap-2 px-0" wire:key="uc-ficha-{{ $miembro->id }}">
                @if($etiquetas->get($miembro->ciudadano_id))
                    <span class="badge bg-primary-subtle text-primary-emphasis">{{ $etiquetas->get($miembro->ciudadano_id) }}</span>
                @endif
                @if($persona['url'])
                    <a wire:navigate href="{{ $persona['url'] }}" class="fw-semibold">{{ $persona['nombre'] }}</a>
                @else
                    <span @class(['fw-semibold', 'text-body-secondary' => ! $persona['visible']])>{{ $persona['nombre'] }}</span>
                @endif
            </div>
            @endforeach
        </div>
    </div>
    @endif

@else
    {{-- Historia Social: acordeón de Bootstrap; la apertura la gobierna Livewire (toggleUC).
         `puedeGestionar` (centro activo y policy) solo se calcula con el acordeón o el modal abiertos. --}}
    <div class="accordion mt-3">
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button type="button" wire:click="toggleUC"
                        @class(['accordion-button py-2 px-3 small', 'collapsed' => ! $ucExpandida])
                        aria-expanded="{{ $ucExpandida ? 'true' : 'false' }}">
                    <span>
                        Unidad de convivencia
                        @if($this->ucVigente)
                            <span class="text-body-secondary ms-1">{{ $miembros->count() }} miembro{{ $miembros->count() !== 1 ? 's' : '' }}</span>
                        @endif
                    </span>
                </button>
            </h2>
            @if($ucExpandida)
                <div class="accordion-collapse collapse show">
                    <div class="accordion-body p-2">
                        @if($this->ucVigente)
                            <ul class="list-unstyled small mb-2">
                                @foreach($miembros as $miembro)
                                    @php $persona = $personas[$miembro->ciudadano_id]; @endphp
                                    <li class="d-flex align-items-center gap-1 py-1" wire:key="uc-hs-{{ $miembro->id }}">
                                        @if($miembro->verificado)
                                            <x-heroicon-o-shield-check class="icon-14 text-success flex-shrink-0" aria-hidden="true"/>
                                        @else
                                            <x-heroicon-o-shield-exclamation class="icon-14 text-warning flex-shrink-0" aria-hidden="true"/>
                                        @endif
                                        @if($persona['visible'])
                                            <a href="{{ $persona['url'] }}" class="text-decoration-none">{{ $persona['nombre'] }}</a>
                                        @else
                                            <span class="text-body-secondary">{{ $persona['nombre'] }}</span>
                                        @endif
                                        @if($etiquetas->get($miembro->ciudadano_id))
                                            <span class="text-body-secondary">{{ $etiquetas->get($miembro->ciudadano_id) }}</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="small text-body-secondary fst-italic mb-2">Sin unidad de convivencia registrada.</p>
                        @endif
                        @if($this->puedeGestionar)
                            <button type="button" wire:click="abrirModalUc" class="btn btn-sm btn-outline-primary d-inline-flex align-items-center gap-1" title="Gestionar unidad de convivencia">
                                <x-heroicon-o-users class="icon-14" aria-hidden="true"/>
                                Gestionar UC
                            </button>
                        @endif
                    </div>
                </div>
            @endif
        </div>
    </div>
@endif

    {{-- Modal de gestión (Historia Social y ficha) --}}
    @if($modalUcAbierto && $this->puedeGestionar)
    <div class="modal fade show d-block" wire:click.self="cerrarModalUc" x-data
         x-on:keydown.escape.window="$wire.cerrarModalUc()" role="dialog" aria-modal="true"
         aria-labelledby="uc-modal-titulo" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="uc-modal-titulo" class="modal-title fs-6">Unidad de convivencia</h2>
                    <button wire:click="cerrarModalUc" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>

                <div class="modal-body">
                    @if($ucError)
                    <div class="alert alert-danger py-2 small" role="alert" wire:key="uc-error">{{ $ucError }}</div>
                    @elseif($ucMensaje)
                    <div class="alert alert-success py-2 small d-flex align-items-center gap-2" role="status" wire:key="uc-mensaje">
                        <x-heroicon-o-check-circle class="icon-14" aria-hidden="true"/>
                        {{ $ucMensaje }}
                    </div>
                    @endif

                    @if($padronPropuestos !== '')
                        <section class="mb-4 border-bottom pb-3" wire:key="uc-padron-lista">
                            <h3 class="h6 fw-semibold">Convivientes según el Padrón</h3>
                            <livewire:ciudadania.convivientes-padron :titular-id="$ciudadanoId" :propuestos="$padronPropuestos" :key="'convivientes-padron-panel-'.md5($padronPropuestos)" />
                        </section>
                    @else
                        @if($padronMensaje)
                            <div class="alert alert-secondary py-2 small" role="status" wire:key="uc-padron-mensaje">{{ $padronMensaje }}</div>
                        @endif
                        @if($this->puedeConsultarPadron)
                            <button type="button" wire:click="consultarConvivientesPadron" class="btn btn-outline-primary btn-sm d-inline-flex align-items-center gap-1 mb-3">
                                <x-heroicon-o-magnifying-glass class="icon-14" aria-hidden="true"/>
                                Consultar convivientes en el Padrón
                            </button>
                        @endif
                    @endif

                    @if(! $this->ucVigente)
                        <div class="text-center py-3">
                            <p>Este ciudadano no tiene unidad de convivencia registrada.</p>
                            <button type="button" wire:click="crearUc" class="btn btn-primary btn-sm d-inline-flex align-items-center gap-1">
                                <x-heroicon-o-plus class="icon-14" aria-hidden="true"/>
                                Crear unidad de convivencia
                            </button>
                        </div>
                    @else
                        <section class="mb-4">
                            <h3 class="h6 fw-semibold d-flex align-items-center gap-2">
                                Miembros activos
                                <span class="badge rounded-pill text-bg-secondary">{{ $miembros->count() }}</span>
                            </h3>

                            <ul class="list-group list-group-flush">
                                @forelse($miembros as $miembro)
                                @php $persona = $personas[$miembro->ciudadano_id]; @endphp
                                <li class="list-group-item d-flex align-items-center justify-content-between gap-2 px-0" wire:key="miembro-{{ $miembro->id }}">
                                    <div>
                                        @if($persona['visible'])
                                        <a href="{{ $persona['url'] }}" class="fw-semibold text-decoration-none">{{ $persona['nombre'] }}</a>
                                        @else
                                        <span class="fw-semibold text-body-secondary">{{ $persona['nombre'] }}</span>
                                        @endif
                                        <div class="small text-body-secondary">Desde {{ $miembro->fecha_inicio?->format('d/m/Y') }}</div>
                                    </div>

                                    @if($persona['visible'])
                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                        @if($miembro->verificado)
                                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle d-inline-flex align-items-center gap-1" title="Residencia verificada">
                                                <x-heroicon-o-shield-check class="icon-12" aria-hidden="true"/>
                                                Verificado
                                            </span>
                                        @else
                                            <button type="button" wire:click="verificarMiembro({{ $miembro->id }})"
                                                    class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-1 py-0"
                                                    title="Verificar residencia manualmente">
                                                <x-heroicon-o-shield-exclamation class="icon-12" aria-hidden="true"/>
                                                Sin verificar
                                            </button>
                                        @endif

                                        @if($ucMiembroParaBaja === $miembro->id)
                                            <span class="d-inline-flex align-items-center gap-1 small">
                                                ¿Confirmar baja?
                                                <button type="button" wire:click="confirmarBajaMiembro" class="btn btn-danger btn-sm">Sí</button>
                                                <button type="button" wire:click="cancelarBajaMiembro" class="btn btn-outline-secondary btn-sm">No</button>
                                            </span>
                                        @else
                                            <button type="button" wire:click="iniciarBajaMiembro({{ $miembro->id }})"
                                                    class="btn btn-outline-secondary btn-sm" title="Dar de baja como miembro" aria-label="Dar de baja como miembro">
                                                <x-heroicon-o-user-minus class="icon-14" aria-hidden="true"/>
                                            </button>
                                        @endif
                                    </div>
                                    @endif
                                </li>
                                @empty
                                <li class="list-group-item px-0 small text-body-secondary">No hay miembros activos.</li>
                                @endforelse
                            </ul>
                        </section>

                        <section>
                            <h3 class="h6 fw-semibold">Añadir miembro</h3>

                            @if($ucCiudadanoSeleccionado)
                                @php $seleccionado = $this->ciudadanoSeleccionadoUc; @endphp
                                <div class="alert alert-primary d-flex flex-wrap align-items-center justify-content-between gap-2 small">
                                    <span>¿Añadir a <strong>{{ $seleccionado?->nombre }} {{ $seleccionado?->apellido1 }}</strong> como miembro de esta unidad?</span>
                                    <div class="d-flex gap-2">
                                        <button type="button" wire:click="confirmarAnadirMiembro" class="btn btn-primary btn-sm">Confirmar</button>
                                        <button type="button" wire:click="cancelarSeleccionUc" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                                    </div>
                                </div>
                            @else
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text" aria-hidden="true">
                                        <x-heroicon-o-magnifying-glass class="icon-14"/>
                                    </span>
                                    <input type="text" wire:model.live.debounce.300ms="ucBusqueda" placeholder="Buscar por nombre…"
                                           aria-label="Buscar ciudadano por nombre" class="form-control" autocomplete="off"/>
                                </div>

                                @if($this->ucResultadosBusqueda->isNotEmpty())
                                <div class="list-group mt-2">
                                    @foreach($this->ucResultadosBusqueda as $resultado)
                                    <button type="button" wire:click="seleccionarCiudadanoUc({{ $resultado->id }})"
                                            class="list-group-item list-group-item-action d-flex align-items-center justify-content-between small"
                                            wire:key="resultado-{{ $resultado->id }}">
                                        <span>{{ $resultado->nombre }} {{ $resultado->apellido1 }} {{ $resultado->apellido2 }}</span>
                                        @if(! $resultado->tieneResidenciaVerificada())
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Sin verificar</span>
                                        @endif
                                    </button>
                                    @endforeach
                                </div>
                                @elseif(mb_strlen(trim($ucBusqueda)) >= 2)
                                <p class="small text-body-secondary mt-2 mb-0">
                                    No se encontró ningún ciudadano con ese nombre.
                                    <a href="{{ route('ciudadania.alta') }}">Dar de alta ciudadano nuevo</a>
                                </p>
                                @endif
                            @endif
                        </section>
                    @endif
                </div>

                <div class="modal-footer">
                    <button type="button" wire:click="cerrarModalUc" class="btn btn-outline-secondary btn-sm">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif
</div>
