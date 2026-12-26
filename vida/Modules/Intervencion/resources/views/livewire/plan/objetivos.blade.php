{{-- Sección «Objetivos» del plan: objetivos, indicadores y modales de alta y edición (páginas grandes, fase 6) --}}
<div>
{{-- SECCIÓN 2: Objetivos --}}
<div class="card" id="ps-objetivos"     x-on:focusin="seccionActiva = 'objetivos'"     x-on:click="seccionActiva = 'objetivos'">
    <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2 fw-semibold">
            <x-heroicon-o-viewfinder-circle class="icon-16"/>
            Objetivos
        </div>
        @if($this->editable)
        <button wire:click="abrirModalObjetivo" class="btn btn-outline-secondary btn-sm">
            <x-heroicon-o-plus class="icon-14"/>
            Añadir objetivo
        </button>
        @endif
    </div>
    <div class="card-body">
        @php
            $tieneObjetivos = $this->objetivosConIndicadores->isNotEmpty()
                || $this->objetivosEspecificosIndependientes->isNotEmpty();
        @endphp
        @if(! $tieneObjetivos)
        <p class="text-body-secondary fst-italic mb-0">Ningún objetivo definido aún.</p>
        @else

        {{-- Objetivos generales --}}
        @if($this->objetivosConIndicadores->isNotEmpty())
        <div class="row row-cols-1 row-cols-lg-2 g-3 mb-3">
            @foreach($this->objetivosConIndicadores as $og)
            <div class="col" wire:key="og-{{ $og->id }}">
            <div class="card h-100">
                <div class="card-body pb-2">
                    <p class="mb-2">{{ $og->texto }}</p>

                    @if($og->indicador)
                    <div class="mt-2 p-2 rounded bg-body-tertiary border-start border-2" wire:key="ind-og-{{ $og->indicador->id }}">
                        <div class="small fst-italic text-body-secondary mb-1">{{ $og->indicador->descripcion }}</div>
                        <div class="d-flex gap-2 flex-wrap">
                            @foreach($og->indicador->valoresPosibles() as $valor => $etiqueta)
                            <input
                                type="radio"
                                class="btn-check"
                                name="indicador-{{ $og->indicador->id }}"
                                id="indicador-{{ $og->indicador->id }}-{{ $valor }}"
                                autocomplete="off"
                                wire:click="guardarValoracionIndicador({{ $og->indicador->id }}, '{{ $valor }}')"
                                {{ $og->indicador->valoracion_actual === $valor ? 'checked' : '' }}
                                @if(! $this->editable || $this->plan?->estado->value === 'cerrado') disabled @endif
                            >
                            <label for="indicador-{{ $og->indicador->id }}-{{ $valor }}"
                                   class="btn btn-sm rounded-pill py-0 {{ $og->indicador->valoracion_actual === $valor ? 'btn-dark' : 'btn-outline-secondary' }}">
                                {{ $etiqueta }}
                            </label>
                            @endforeach
                        </div>
                        @if($og->indicador->valoraciones->isNotEmpty())
                        <div class="small text-body-secondary mt-2">
                            <span class="fw-semibold">Evolución:</span>
                            @foreach($og->indicador->valoraciones as $valoracionHistorica)
                            <span class="text-nowrap" wire:key="val-{{ $valoracionHistorica->id }}">{{ $valoracionHistorica->fecha->format('d/m/Y') }} {{ $og->indicador->valoresPosibles()[$valoracionHistorica->valoracion] ?? $valoracionHistorica->valoracion }}@if(! $loop->last) → @endif</span>
                            @endforeach
                        </div>
                        @endif
                    </div>
                    @endif

                    {{-- Derivaciones hechas desde este objetivo (fase 3, TF-CIR-27) --}}
                    @foreach($this->derivacionesPorObjetivo->get($og->id, collect()) as $derivacionObjetivo)
                    <div class="small mt-2" wire:key="deriv-og-{{ $derivacionObjetivo->id }}">
                        <span class="badge rounded-pill {{ $derivacionObjetivo->estado->tono()->clasesSuave() }}">{{ $derivacionObjetivo->estado->label() }}</span>
                        {{ $derivacionObjetivo->esEncargo() ? 'Encargo profesional a' : 'Derivación a' }} {{ $derivacionObjetivo->centroDestino->nombre }}
                    </div>
                    @endforeach

                    {{-- Solicitudes y prestaciones de la persona de este objetivo (fase 3 bis) --}}
                    @foreach($this->prestacionesPorObjetivo->get($og->id, collect()) as $vinculo)
                    <div class="small mt-1">
                        <span class="badge rounded-pill {{ $vinculo['tono']->clasesSuave() }}">{{ $vinculo['estado'] }}</span>
                        @if($vinculo['url'])
                        <a href="{{ $vinculo['url'] }}" wire:navigate>{{ $vinculo['nombre'] }}</a>
                        @else
                        {{ $vinculo['nombre'] }}
                        @endif
                    </div>
                    @endforeach
                </div>
                <div class="card-footer d-flex justify-content-end gap-2">
                    @if($this->plan && $this->plan->estado->value !== 'cerrado' && $this->editable && auth()->user()->can('solicitud.crear'))
                    @livewire('prestaciones.solicitar-prestacion', ['historiaId' => $this->plan->historia_id, 'planId' => $this->plan->id, 'objetivoId' => $og->id, 'etiqueta' => 'Prestación'], key('solicitar-og-'.$og->id))
                    @endif
                    @if($this->plan?->esPrincipal() && $this->plan->estado->value === 'activo' && $this->editable)
                    <button type="button" wire:click="$dispatch('abrir-derivacion', { objetivoId: {{ $og->id }} })" class="btn btn-outline-secondary btn-sm">
                        <x-heroicon-o-arrow-right-circle class="icon-14"/>
                        Derivar
                    </button>
                    <button type="button" wire:click="$dispatch('abrir-encargo', { objetivoId: {{ $og->id }} })" class="btn btn-outline-secondary btn-sm">
                        <x-heroicon-o-briefcase class="icon-14"/>
                        Encargo
                    </button>
                    @endif
                    @if($this->editable)
                    <button wire:click="abrirEditarObjetivo({{ $og->id }})" class="btn btn-outline-secondary btn-sm">
                        <x-heroicon-o-pencil-square class="icon-14"/>
                        Editar
                    </button>
                    @endif
                </div>
            </div>
            </div>
            @endforeach
        </div>
        @endif

        {{-- Objetivos específicos independientes --}}
        @if($this->objetivosEspecificosIndependientes->isNotEmpty())
        @if($this->objetivosConIndicadores->isNotEmpty())
        <div class="small text-secondary fw-semibold text-uppercase mb-2">Objetivos específicos</div>
        @endif
        <div class="row row-cols-1 row-cols-lg-2 g-3">
            @foreach($this->objetivosEspecificosIndependientes as $oe)
            <div class="col" wire:key="oe-ind-{{ $oe->id }}">
            <div class="card h-100">
                <div class="card-body pb-2">
                    @if($oe->tipoFicha)
                    <div class="badge bg-primary-subtle text-primary-emphasis font-monospace fw-normal mb-1">{{ $oe->tipoFicha->nombre }}</div>
                    @endif
                    <p class="mb-2">{{ $oe->texto }}</p>

                    @if($oe->indicador)
                    <div class="mt-2 ms-2 p-2 rounded bg-body-tertiary border-start border-2 border-primary" wire:key="ind-oe-ind-{{ $oe->indicador->id }}">
                        <div class="small fst-italic text-body-secondary mb-1">{{ $oe->indicador->descripcion }}</div>
                        <div class="d-flex gap-2 flex-wrap">
                            @foreach($oe->indicador->valoresPosibles() as $valor => $etiqueta)
                            <input
                                type="radio"
                                class="btn-check"
                                name="indicador-{{ $oe->indicador->id }}"
                                id="indicador-{{ $oe->indicador->id }}-{{ $valor }}"
                                autocomplete="off"
                                wire:click="guardarValoracionIndicador({{ $oe->indicador->id }}, '{{ $valor }}')"
                                {{ $oe->indicador->valoracion_actual === $valor ? 'checked' : '' }}
                                @if(! $this->editable || $this->plan?->estado->value === 'cerrado') disabled @endif
                            >
                            <label for="indicador-{{ $oe->indicador->id }}-{{ $valor }}"
                                   class="btn btn-sm rounded-pill py-0 {{ $oe->indicador->valoracion_actual === $valor ? 'btn-dark' : 'btn-outline-secondary' }}">
                                {{ $etiqueta }}
                            </label>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
                <div class="card-footer d-flex justify-content-end">
                    @if($this->editable)
                    <button wire:click="abrirEditarObjetivo({{ $oe->id }})" class="btn btn-outline-secondary btn-sm">
                        <x-heroicon-o-pencil-square class="icon-14"/>
                        Editar
                    </button>
                    @endif
                </div>
            </div>
            </div>
            @endforeach
        </div>
        @endif

        @endif
    </div>
</div>

{{-- ============================================================
     MODAL: NUEVO OBJETIVO GENERAL
     ============================================================ --}}
@if($modalObjetivoAbierto)
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Añadir objetivo</h5>
                <button type="button" class="btn-close" wire:click="$set('modalObjetivoAbierto', false)"></button>
            </div>

            {{-- Selector de modo --}}
            <div class="modal-body pb-0">
                <div class="d-flex gap-2 mb-3">
                    <button wire:click="$set('modoObjetivo', 'catalogo')"
                            class="btn btn-sm {{ $modoObjetivo === 'catalogo' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <x-heroicon-o-list-bullet class="icon-14"/>
                        Del catálogo
                    </button>
                    <button wire:click="$set('modoObjetivo', 'libre')"
                            class="btn btn-sm {{ $modoObjetivo === 'libre' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        <x-heroicon-o-pencil class="icon-14"/>
                        Objetivo libre
                    </button>
                </div>
            </div>

            {{-- Modo catálogo --}}
            @if($modoObjetivo === 'catalogo')
            <div class="modal-body pt-0">
                @if(! $this->plan?->tipo_plan_id)
                    {{-- El plan no tiene tipo asignado: mostrar selector inline --}}
                    <div class="alert alert-warning mb-0">
                        <p class="mb-2 small fw-semibold">El plan no tiene un tipo de plan asignado.</p>
                        <p class="mb-3 small text-body-secondary">Selecciona el tipo de plan para acceder al catálogo de objetivos.</p>
                        <select wire:model.live="tipoPlanId" class="form-select form-select-sm mb-2">
                            <option value="">— Elige un tipo de plan —</option>
                            @foreach($this->tiposPlanes as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                            @endforeach
                        </select>
                        @if($tipoPlanId)
                        <button wire:click="asignarTipoPlan" class="btn btn-sm btn-warning">
                            <x-heroicon-o-check class="icon-14"/>
                            Asignar tipo y ver objetivos
                        </button>
                        @endif
                    </div>
                @elseif($this->objetivosCatalogo->isEmpty() && $this->objetivosEspecificosCatalogo->isEmpty())
                    <p class="text-body-secondary fst-italic mb-0">
                        No hay objetivos activos configurados en el catálogo para este tipo de plan.
                        Usa "Objetivo libre" para redactar uno manualmente, o configura los objetivos del catálogo en Configuración.
                    </p>
                @else
                    {{-- Mapa por id: una búsqueda por clave en cada fila, sin recorrer la lista --}}
                    @php $yaEnPlan = array_flip($this->catalogoIdsEnPlan); @endphp

                    {{-- Objetivos generales --}}
                    @if($this->objetivosCatalogo->isNotEmpty())
                    <p class="text-body-secondary small mb-2 fw-semibold">Objetivos generales</p>
                    <div class="d-flex flex-column gap-2 mb-4">
                        @foreach($this->objetivosCatalogo as $oc)
                        @php $yaAñadido = isset($yaEnPlan[(int) $oc->id]); @endphp
                        <div class="border rounded p-3 {{ $yaAñadido ? 'opacity-50' : '' }}">
                            <div class="form-check">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="oc-{{ $oc->id }}"
                                       wire:model="objetivosCatalogoSeleccionados"
                                       value="{{ $oc->id }}"
                                       {{ $yaAñadido ? 'disabled' : '' }}>
                                <label class="form-check-label fw-semibold" for="oc-{{ $oc->id }}">
                                    {{ $oc->texto }}
                                    @if($yaAñadido)
                                    <span class="badge bg-secondary ms-1 fw-normal">ya añadido</span>
                                    @endif
                                </label>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif

                    {{-- Objetivos específicos (solo si hay fichas con área temática coincidente) --}}
                    @if($this->objetivosEspecificosCatalogo->isNotEmpty())
                    <p class="text-body-secondary small mb-2 fw-semibold">Objetivos específicos</p>
                    <p class="text-body-secondary small mb-2">Derivados de las fichas incluidas en el diagnóstico:</p>
                    <div class="d-flex flex-column gap-2">
                        @foreach($this->objetivosEspecificosCatalogo as $esp)
                        @php $espYaAñadido = isset($yaEnPlan[(int) $esp->id]); @endphp
                        <div class="border rounded p-3 {{ $espYaAñadido ? 'opacity-50' : '' }}">
                            <div class="form-check">
                                <input class="form-check-input"
                                       type="checkbox"
                                       id="esp-{{ $esp->id }}"
                                       wire:model="objetivosCatalogoSeleccionados"
                                       value="{{ $esp->id }}"
                                       {{ $espYaAñadido ? 'disabled' : '' }}>
                                <label class="form-check-label" for="esp-{{ $esp->id }}">
                                    {{ $esp->texto }}
                                    @if($esp->tipoFicha)
                                    <span class="badge bg-primary-subtle text-primary-emphasis font-monospace fw-normal ms-1">{{ $esp->tipoFicha->nombre }}</span>
                                    @endif
                                    @if($espYaAñadido)
                                    <span class="badge bg-secondary ms-1 fw-normal">ya añadido</span>
                                    @endif
                                </label>
                            </div>
                        </div>
                        @endforeach
                    </div>
                    @endif
                @endif
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalObjetivoAbierto', false)" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="guardarObjetivosDesdeCatalogo"
                        class="btn btn-primary btn-sm"
                        x-bind:disabled="$wire.objetivosCatalogoSeleccionados.length === 0">
                    <x-heroicon-o-check class="icon-14"/>
                    Añadir seleccionados
                </button>
            </div>

            {{-- Modo libre --}}
            @else
            <div class="modal-body pt-0">
                <label class="form-label small">Descripción del objetivo</label>
                <textarea wire:model="nuevoObjetivoTexto"
                          class="form-control form-control-sm @error('nuevoObjetivoTexto') is-invalid @enderror"
                          rows="3"
                          placeholder="Ej: Mejorar la autonomía económica de la unidad familiar…"
                          autofocus></textarea>
                @error('nuevoObjetivoTexto')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalObjetivoAbierto', false)" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="guardarObjetivo" class="btn btn-primary btn-sm">
                    <x-heroicon-o-check class="icon-14"/>
                    Guardar objetivo
                </button>
            </div>
            @endif

        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif

{{-- Modal: Editar objetivo --}}
@if($modalEditarObjetivoAbierto)
<div class="modal fade show d-block" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Editar objetivo</h5>
                <button type="button" class="btn-close"
                        wire:click="$set('modalEditarObjetivoAbierto', false)"
                        aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small">Texto del objetivo</label>
                <textarea wire:model="editarObjetivoTexto"
                          class="form-control form-control-sm @error('editarObjetivoTexto') is-invalid @enderror"
                          rows="3"></textarea>
                @error('editarObjetivoTexto')
                <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="modal-footer">
                <button wire:click="$set('modalEditarObjetivoAbierto', false)"
                        class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="eliminarObjetivo"
                        class="btn btn-outline-danger btn-sm">
                    <x-heroicon-o-trash class="icon-14"/>
                    Eliminar
                </button>
                <button wire:click="guardarEdicionObjetivo"
                        class="btn btn-primary btn-sm">
                    <x-heroicon-o-check class="icon-14"/>
                    Guardar cambios
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif
</div>
