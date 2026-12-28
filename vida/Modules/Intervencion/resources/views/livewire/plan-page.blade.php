@use('Modules\Intervencion\Support\Ui\Tonos')
@php
    // R1 y policy: quien no puede editar el plan (de otra profesional, o sin adscripción a su
    // centro) lo ve en lectura, sin acciones de edición
    $editable = $this->puedeEditar;
@endphp
<div
    class="op-page d-flex flex-column"
    x-data="{ seccionActiva: '' }"
    x-on:keydown.escape.window="
        $wire.drawerAbierto && $wire.cerrarDrawer();
        $wire.modalMotivoAbierto && $wire.cancelarCambio();
    "
>

{{-- ============================================================
     VUELTA A LA PERSONA + ACCIONES (sticky)
     ============================================================ --}}
<div class="sticky-top d-flex align-items-center gap-3 px-3 py-2 bg-body border-bottom">
    @if($this->ciudadano)
    <x-op.volver-a-persona :ciudadano-id="$this->ciudadano->id"/>
    @endif

    <div class="d-flex gap-2 align-items-center ms-auto">
        @if($this->plan)
        @include('mensajes::partials.boton-escribir-mensaje', ['tipo' => 'plan', 'id' => $this->plan->id])
        <span class="badge rounded-pill {{ $this->plan->estado->tono()->clasesSuave() }}">
            {{ $this->plan->estado->label() }}
        </span>
        <span class="badge rounded-pill bg-body-tertiary text-body-secondary border">v{{ $this->plan->version }}</span>
        <button wire:click="generarPdf" class="btn btn-outline-secondary btn-sm">
            <x-heroicon-o-arrow-down-tray class="icon-14"/>
            Generar PDF
        </button>
        @endif

        @if($editable && $this->plan?->estado->value === 'borrador')
        <button
            wire:click="activarPlan"
            class="btn btn-primary btn-sm"
            @if(! $this->puedeActivarse) disabled title="Marca ambas firmas para activar" @endif
        >
            <x-heroicon-o-check class="icon-14"/>
            Activar plan
        </button>
        @endif

        @if($editable && $this->plan?->estado->value === 'activo')
        <button wire:click="abrirModalCierre" class="btn btn-outline-secondary btn-sm">
            <x-heroicon-o-x-circle class="icon-14"/>
            Cerrar plan
        </button>
        @endif
    </div>
</div>

{{-- Mensaje de éxito --}}
@if($mensajeExito)
<div class="alert alert-success d-flex align-items-center gap-2 py-2 rounded-0 mb-0 border-0 border-bottom"
     x-init="setTimeout(() => $wire.set('mensajeExito', ''), 3000)">
    <x-heroicon-o-check-circle class="icon-14"/>
    {{ $mensajeExito }}
</div>
@endif

{{-- ============================================================
     CUERPO + ÍNDICE
     ============================================================ --}}
<div class="row g-3 align-items-start mx-0 p-3 p-lg-4">
<div class="col d-flex flex-column gap-3">

    {{-- Origen de un plan especializado nacido de una derivación (fase 3, B4.3) --}}
    @if($this->origenDerivacion)
    <div class="alert alert-info d-flex flex-wrap align-items-center gap-2 mb-0 small">
        <x-heroicon-o-arrow-right-circle class="icon-16" aria-hidden="true"/>
        Nace de la derivación del plan principal de {{ $this->origenDerivacion['centro'] }}.
        @if($this->origenDerivacion['url'])
        <a href="{{ $this->origenDerivacion['url'] }}" wire:navigate class="alert-link">Ver el plan principal</a>
        @endif
    </div>
    @endif

    @if($editable && $this->plan?->estado === \Modules\Intervencion\Enums\EstadoPlan::Borrador && $this->plan->tipoPlan?->propone_proteccion)
    <livewire:intervencion.plan.propuesta-proteccion :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'plan-proteccion-'.$this->plan->id" />
    @endif

    {{-- SECCIÓN 0: Datos de la persona --}}
    <div class="card" id="ps-datos"         x-on:focusin="seccionActiva = 'datos'"         x-on:click="seccionActiva = 'datos'">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 fw-semibold">
                <x-heroicon-o-user class="icon-16"/>
                Datos de la persona
            </div>
            <span class="badge rounded-pill border text-secondary fw-normal">Solo lectura · Historia Social</span>
        </div>
        <div class="card-body">
            {{-- Resumen de la persona: el mismo bloque que la cabecera de la Historia Social (páginas grandes, fase 4) --}}
            @if($this->resumenPersona)
                @include('ciudadania::partials.resumen-persona', ['resumen' => $this->resumenPersona])
            @endif

            {{-- Unidad de convivencia en solo lectura (componente de Ciudadanía, fase 3 de páginas grandes) --}}
            @if($this->ciudadano)
            <livewire:ciudadania.unidad-convivencia-panel :titular="$this->ciudadano" :ciudadano-id="$this->ciudadano->id" :uc-id="$this->plan?->unidad_convivencia_id" superficie="plan" :key="'uc-plan-'.$this->ciudadano->id" />
            @endif
        </div>
    </div>

    {{-- SELECTOR TIPO DE PLAN (solo visible en modo creación) --}}
    @if(! $this->plan)
    <div class="card border-primary border-2" id="ps-tipo-plan">
        <div class="card-header bg-transparent d-flex align-items-center gap-2">
            <x-heroicon-o-clipboard-document-list class="icon-16 text-primary"/>
            <span class="d-flex align-items-center gap-2 fw-semibold">Tipo de plan</span>
            <span class="badge bg-primary-subtle text-primary ms-auto">Obligatorio</span>
        </div>
        <div class="card-body">
            <label class="form-label small fw-semibold" for="tipo-plan-select">
                Elige el tipo de plan para comenzar
            </label>
            <select id="tipo-plan-select"
                    wire:model.live="tipoPlanId"
                    class="form-select @error('tipoPlanId') is-invalid @enderror"
                    wire:loading.attr="disabled">
                <option value="">— Selecciona un tipo —</option>
                @foreach($this->tiposPlanes as $id => $nombre)
                <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
            <div class="form-text" wire:loading wire:target="updatedTipoPlanId,crearNuevoPlan">
                Creando borrador…
            </div>
            @error('tipoPlanId')
            <div class="invalid-feedback">{{ $message }}</div>
            @enderror
            <x-requisitos::resultado :resultado="$this->requisitosPlan" class="mt-3" />
            @if(empty($this->tiposPlanes))
            <p class="form-text mb-0">No hay ningún tipo de plan que puedas abrir en este centro para esta persona.</p>
            @if($historiaId)
            <a href="{{ route('intervencion.ciudadano.show', $historiaId) }}" wire:navigate class="btn btn-link btn-sm px-0 mt-2">Volver a la Historia Social</a>
            @endif
            @elseif($tipoPlanId)
            <button type="button" wire:click="crearNuevoPlan" class="btn btn-primary btn-sm mt-3" wire:loading.attr="disabled">
                Crear plan
            </button>
            @endif
        </div>
    </div>
    @endif

    {{-- SECCIÓN 1: Diagnóstico social --}}
    <div class="card" id="ps-diagnostico" x-on:focusin="seccionActiva = 'diagnostico'" x-on:click="seccionActiva = 'diagnostico'">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 fw-semibold">
                <x-heroicon-o-document-text class="icon-16"/>
                Diagnóstico social
            </div>
            @if($editable)
            <button wire:click="abrirDrawer" class="btn btn-outline-secondary btn-sm">
                <x-heroicon-o-circle-stack class="icon-14"/>
                Añadir fichas
            </button>
            @endif
        </div>
        <div class="card-body">

            {{-- Bloque A: Evidencia de fichas --}}
            <div class="d-flex flex-column gap-2 mb-4">
                @forelse($this->fichasDiagnostico as $pfd)
                <div class="card" wire:key="pfd-{{ $pfd->id }}">
                    <div class="card-header d-flex align-items-center gap-2 py-2 px-3">
                        <button type="button"
                                class="btn btn-link p-0 text-start text-decoration-none d-flex align-items-center gap-2 flex-fill text-secondary small fw-semibold collapsed"
                                data-bs-toggle="collapse"
                                data-bs-target="#pfd-content-{{ $pfd->id }}"
                                aria-expanded="false"
                                aria-controls="pfd-content-{{ $pfd->id }}">
                            <x-heroicon-o-lock-closed class="icon-12 opacity-50"/>
                            {{ $pfd->ficha?->tipoFicha?->nombre ?? 'Ficha' }}
                            <span class="text-secondary fw-normal ms-1">
                                {{ $pfd->ficha?->created_at?->format('d/m/Y') }}
                            </span>
                            <x-heroicon-o-chevron-down class="icon-12 op-toggle-icon ms-auto"/>
                        </button>
                        @if($editable)
                        <button
                            wire:click="eliminarFichaDiagnostico({{ $pfd->ficha_id }})"
                            class="btn btn-outline-danger btn-sm p-1 lh-1 flex-shrink-0"
                            title="Eliminar del diagnóstico"
                        >
                            <x-heroicon-o-x-mark class="icon-12"/>
                        </button>
                        @endif
                    </div>
                    <div class="collapse" id="pfd-content-{{ $pfd->id }}">
                    <div class="card-body py-2 px-3">
                        {{-- Campos del schema con respuesta, con su etiqueta y el valor formateado (SD-5) --}}
                        @forelse($this->camposConDatoPorFicha[$pfd->ficha_id] ?? [] as $campo)
                        <div class="d-flex gap-2 mb-1">
                            <span class="fw-semibold text-nowrap">{{ $campo['etiqueta'] }}</span>
                            <span class="text-secondary">{{ $campo['valor'] }}</span>
                        </div>
                        @empty
                        <span class="text-body-secondary">Sin datos registrados.</span>
                        @endforelse
                    </div>
                    </div>
                </div>
                @empty
                <p class="text-body-secondary mb-0">
                    Ninguna ficha añadida aún.
                    @if($editable)
                    <button wire:click="abrirDrawer" class="btn btn-link btn-sm p-0 align-baseline">Añadir fichas del historial</button>
                    @endif
                </p>
                @endforelse

                @if($editable && $this->fichasDiagnostico->isNotEmpty())
                <button wire:click="abrirDrawer" class="btn btn-outline-secondary btn-sm w-100 d-flex align-items-center justify-content-center gap-1">
                    <x-heroicon-o-plus class="icon-14"/>
                    Añadir otra ficha
                </button>
                @endif
            </div>

            {{-- Bloque B: Síntesis profesional --}}
            <div>
                <div class="d-flex align-items-center gap-1 small text-secondary mb-2">
                    <x-heroicon-o-pencil class="icon-14"/>
                    Síntesis profesional
                </div>
                <div class="btn-toolbar gap-1 p-1 border border-bottom-0 rounded-top bg-body-tertiary" role="toolbar" aria-label="Formato del texto">
                    <button type="button" class="btn btn-outline-secondary btn-sm p-1 lh-1" onclick="document.execCommand('bold')"
                            title="Negrita"><strong>B</strong></button>
                    <button type="button" class="btn btn-outline-secondary btn-sm p-1 lh-1" onclick="document.execCommand('italic')"
                            title="Cursiva"><em>I</em></button>
                    <button type="button" class="btn btn-outline-secondary btn-sm p-1 lh-1" onclick="document.execCommand('insertUnorderedList')"
                            title="Lista">
                        <x-heroicon-o-list-bullet class="icon-14"/>
                    </button>
                </div>
                <div
                    class="form-control rounded-top-0 plan-editor-area"
                    contenteditable="{{ $editable && $this->plan?->estado !== 'cerrado' ? 'true' : 'false' }}"
                    x-data
                    x-on:blur="$wire.guardarDiagnosticoDesdeEditor($el.innerHTML)"
                >{!! $diagnosticoTexto !!}</div>
            </div>

        </div>
    </div>

    {{-- Instrumentos recomendados por el tipo del plan, junto al diagnóstico (paso 5; sin instrumentos, nada) --}}
    @if($this->plan && app(\Modules\Intervencion\Services\Planes\InstrumentosPlanService::class)->tieneInstrumentos($this->plan))
    <livewire:intervencion.plan.instrumentos :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'plan-instrumentos-'.$this->plan->id" />
    @endif

    {{-- SECCIÓN 2: Objetivos (componente propio desde la fase 6 de páginas grandes) --}}
    @if($this->plan)
    <livewire:intervencion.plan.objetivos :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'plan-objetivos-'.$this->plan->id" />
    <livewire:intervencion.plan.prescripciones :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'plan-prescripciones-'.$this->plan->id" />
    @endif

    {{-- Prescripción de plaza desde «Solicitar prestación» en un objetivo (fase 3 bis) --}}
    @if($this->plan)
    @livewire('intervencion.prescribir-recurso-modal', ['historiaId' => $this->plan->historia_id, 'planContextoId' => $this->plan->id], key('prescribir-plan-'.$this->plan->id))
    @endif

    {{-- Derivaciones del plan principal (fase 3, B4.1) --}}
    @if($this->plan?->esPrincipal())
    <livewire:intervencion.derivaciones-plan :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'derivaciones-'.$this->plan->id" />
    {{-- Encargos profesionales desde el plan principal (encargo profesional, bloque B) --}}
    <livewire:intervencion.encargos-profesionales :plan="$this->plan" :historia-id="$this->plan->historia_id" :plan-id="$this->plan->id" :key="'encargos-'.$this->plan->id" />
    @endif

    {{-- SECCIONES 3 a 5: compromisos y participantes (componentes propios desde la fase 6) --}}
    @if($this->plan)
    <livewire:intervencion.plan.actuaciones-ayuntamiento :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'plan-ayto-'.$this->plan->id" />
    <livewire:intervencion.plan.compromisos-persona :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'plan-compromisos-'.$this->plan->id" />
    <livewire:intervencion.plan.participantes :plan="$this->plan" :plan-id="$this->plan->id" :estado-plan="$this->plan->estado->value" :editable="$editable" :key="'plan-participantes-'.$this->plan->id" />
    @endif

    {{-- SECCIÓN 6: Seguimiento y firmas --}}
    <div class="card" id="ps-firmas"        x-on:focusin="seccionActiva = 'firmas'"        x-on:click="seccionActiva = 'firmas'">
        <div class="card-header bg-transparent d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-2 fw-semibold">
                <x-heroicon-o-pencil class="icon-16"/>
                Seguimiento y firmas
            </div>
        </div>
        <div class="card-body">

            {{-- Condiciones de seguimiento --}}
            <p class="text-uppercase text-secondary fw-semibold small mb-3">Condiciones de seguimiento</p>
            <div class="row g-3">
                <div class="col-md-4 col-lg-3">
                    <label class="form-label small">Frecuencia de seguimiento</label>
                    <select
                        wire:model.live="periodicidadSeguimiento"
                        class="form-select form-select-sm"
                        @disabled(! $editable)
                    >
                        @foreach(\Modules\Intervencion\Enums\PeriodicidadSeguimiento::opciones() as $valor => $etiqueta)
                            <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label small">Observaciones sobre el seguimiento</label>
                    <textarea
                        wire:model.lazy="observacionesSeguimiento"
                        @disabled(! $editable)
                        class="form-control form-control-sm"
                        rows="2"
                        placeholder="Acuerdos sobre el seguimiento, condiciones especiales…"
                    ></textarea>
                </div>
            </div>

            <hr class="my-4">

            {{-- Firmas --}}
            <div class="row row-cols-1 row-cols-md-2 g-3">
                <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="fw-semibold mb-1">{{ $this->plan?->profesionalResponsable?->nombre_completo }}</div>
                        <div class="small text-secondary mb-3">Profesional responsable</div>
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="firma-profesional"
                                wire:model.live="profesionalFirmado"
                                wire:change="marcarFirmaProfesional($event.target.checked)"
                                @if(! $editable || $this->plan?->estado->value === 'cerrado') disabled @endif
                            >
                            <label class="form-check-label" for="firma-profesional">Ha firmado en papel</label>
                        </div>
                        @if($profesionalFirmado)
                        <div class="form-text">
                            Registrado: {{ $this->firmaVigente?->profesional_firmado_en?->format('d/m/Y H:i') }}
                        </div>
                        @endif
                    </div>
                </div>
                </div>

                <div class="col">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="fw-semibold mb-1">{{ $this->ciudadano?->nombre_completo }}</div>
                        <div class="small text-secondary mb-3">Persona interesada</div>
                        <div class="form-check">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="firma-ciudadano"
                                wire:model.live="ciudadanoFirmado"
                                wire:change="marcarFirmaCiudadano($event.target.checked)"
                                @if(! $editable || $this->plan?->estado->value === 'cerrado') disabled @endif
                            >
                            <label class="form-check-label" for="firma-ciudadano">Ha firmado en papel</label>
                        </div>
                        @if($ciudadanoFirmado)
                        <div class="form-text">
                            Registrado: {{ $this->firmaVigente?->ciudadano_firmado_en?->format('d/m/Y H:i') }}
                        </div>
                        @endif
                    </div>
                </div>
                </div>
            </div>

            {{-- Fecha de firma presencial --}}
            <div class="mt-3">
                <label class="form-label small">Fecha de la firma presencial</label>
                <input
                    type="date"
                    wire:model.lazy="fechaFirmaPresencial"
                    wire:change="guardarFechaFirma"
                    @disabled(! $editable)
                    class="form-control form-control-sm w-auto"
                >
            </div>

            @if($this->puedeActivarse)
            <div class="alert alert-success d-flex align-items-center gap-2 mt-3">
                <x-heroicon-o-check-circle class="icon-14"/>
                Ambas partes han firmado. El plan puede activarse desde el botón superior.
            </div>
            @endif

            <p class="small text-secondary mt-3 mb-0">
                Una vez activado el plan, cualquier cambio requerirá indicar el motivo.
                El PDF puede generarse en cualquier momento desde el botón superior.
            </p>

            {{-- PISO firmado escaneado (módulo Documentos, fase 5, F5-4); solo en el plan principal --}}
            @if($this->plan)
                <div class="mt-4">
                    <livewire:documentos.piso-firmado-upload :plan-id="$this->plan->id" :key="'piso-firmado-'.$this->plan->id" />
                </div>
            @endif

        </div>
    </div>

    {{-- Informes de la persona (módulo Documentos, fase 5) --}}
    @if($this->plan)
    <div class="card" id="ps-informes">
        <div class="card-body">
            <livewire:documentos.informes-historial :historia-id="$this->plan->historia_id" :key="'informes-plan-'.$this->plan->id" />
        </div>
    </div>
    @endif

    {{-- BOTÓN PRINCIPAL --}}
    @if($editable && $this->plan && $this->plan->estado->value !== 'cerrado')
    <div class="d-flex justify-content-end py-2">
        <button wire:click="guardarPlan" class="btn btn-primary">
            <x-heroicon-o-check class="icon-14"/>
            Guardar plan
        </button>
    </div>
    @endif

</div>{{-- fin plan-body --}}

{{-- ÍNDICE LATERAL --}}
@php
$plan = $this->plan;
$nc = [
    'datos'         => true,
    'diagnostico'   => (bool) ($plan?->diagnostico_social || $this->fichasDiagnostico->isNotEmpty()),
    'objetivos'     => $plan?->objetivosGenerales->isNotEmpty() ?? false,
    'ayto'          => $plan?->actuacionesAyuntamiento->isNotEmpty() ?? false,
    'ciudadano'     => $plan?->actuacionesCiudadano->isNotEmpty() ?? false,
    'participantes' => $plan?->participantesActivos->isNotEmpty() ?? false,
    'firmas'        => $profesionalFirmado || $ciudadanoFirmado,
];
@endphp
<nav class="col-auto d-none d-xl-flex flex-column gap-1 plan-index" aria-label="Secciones del plan" x-on:click.stop>
    <div class="small text-uppercase text-secondary fw-semibold mb-2 px-2">Secciones</div>

    @foreach([
        'datos'         => 'Datos',
        'diagnostico'   => 'Diagnóstico',
        'objetivos'     => 'Objetivos',
        'ayto'          => $entidad,
        'ciudadano'     => 'Ciudadano',
        'participantes' => 'Participantes',
        'firmas'        => 'Firmas',
    ] as $id => $label)
    <a href="#ps-{{ $id }}"
       class="nav-link link-secondary rounded small d-flex align-items-center gap-2 py-1 px-2"
       x-on:click="seccionActiva = '{{ $id }}'">
        <span class="d-inline-block rounded-circle p-1 flex-shrink-0"
              :class="seccionActiva === '{{ $id }}' ? 'bg-primary' : (@json($nc[$id]) ? 'bg-success' : 'bg-secondary-subtle')"></span>
        {{ $label }}
    </a>
    @endforeach

    <div class="mt-4 px-2">
        <div class="small text-uppercase text-secondary">Seguimiento</div>
        <div class="fw-semibold small">{{ \Modules\Intervencion\Enums\PeriodicidadSeguimiento::tryFrom($periodicidadSeguimiento)?->etiqueta() }}</div>
    </div>
</nav>
</div>{{-- fin plan-body-wrap --}}

{{-- ============================================================
     MODAL: AÑADIR FICHAS DEL HISTORIAL
     ============================================================ --}}
@if($drawerAbierto)
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Fichas del historial social</h5>
                <button type="button" class="btn-close" wire:click="cerrarDrawer" aria-label="Cerrar"></button>
            </div>
            <div class="px-3 py-2 border-bottom d-flex gap-2 flex-wrap">
                <button wire:click="$set('drawerFiltroFecha','todas')"
                    class="btn btn-sm rounded-pill {{ $drawerFiltroFecha === 'todas' ? 'btn-secondary' : 'btn-outline-secondary' }}">Todas</button>
                <button wire:click="$set('drawerFiltroFecha','mes')"
                    class="btn btn-sm rounded-pill {{ $drawerFiltroFecha === 'mes' ? 'btn-secondary' : 'btn-outline-secondary' }}">Último mes</button>
                <button wire:click="$set('drawerFiltroFecha','anio')"
                    class="btn btn-sm rounded-pill {{ $drawerFiltroFecha === 'anio' ? 'btn-secondary' : 'btn-outline-secondary' }}">Último año</button>
            </div>
            <div class="modal-body p-0">
                @forelse($this->fichasHistorial as $ficha)
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom"
                     wire:key="df-{{ $ficha->id }}">
                    <input class="form-check-input mt-0 flex-shrink-0"
                           type="checkbox"
                           id="df{{ $ficha->id }}"
                           wire:model="fichasSeleccionadas"
                           value="{{ $ficha->id }}">
                    <label class="form-check-label flex-fill" for="df{{ $ficha->id }}">
                        <span class="d-block fw-medium small">{{ $ficha->tipoFicha?->nombre ?? 'Ficha' }}</span>
                        <span class="small text-secondary">{{ $ficha->created_at->format('d/m/Y') }}</span>
                    </label>
                    @if(in_array($ficha->id, $fichasSeleccionadas))
                    <span class="badge rounded-pill bg-success-subtle text-success-emphasis fw-normal flex-shrink-0">Añadida</span>
                    @endif
                </div>
                @empty
                <p class="text-body-secondary fst-italic p-4 mb-0">No hay fichas registradas en el historial social.</p>
                @endforelse
            </div>
            <div class="modal-footer">
                <button wire:click="cerrarDrawer" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button wire:click="aplicarSeleccionFichas" class="btn btn-primary btn-sm">
                    <x-heroicon-o-check class="icon-14"/>
                    Aplicar selección
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif

{{-- ============================================================
     MODAL DE MOTIVO OBLIGATORIO
     ============================================================ --}}
@if($modalMotivoAbierto)
<div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h2 class="modal-title fs-6">Cambio en plan firmado</h2>
                <button wire:click="cancelarCambio" type="button" class="btn-close" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <p class="small text-secondary mb-0">
                    Para realizar este cambio en un plan activo, indica el motivo.
                    Quedará registrado en el historial del plan.
                </p>
                <textarea
                    wire:model.live="motivoTexto"
                    class="form-control form-control-sm"
                    rows="3"
                    placeholder="ej: se actualizó la ficha de vivienda tras visita domiciliaria…"
                    autofocus
                ></textarea>
            </div>
            <div class="modal-footer">
                <button wire:click="cancelarCambio" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button
                    wire:click="confirmarCambioConMotivo"
                    class="btn btn-primary btn-sm"
                    @if(empty(trim($motivoTexto))) disabled @endif
                >
                    <x-heroicon-o-check class="icon-14"/>
                    Confirmar cambio
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif

{{-- ============================================================
     MODAL: CIERRE DEL PLAN
     ============================================================ --}}
@if($modalCierreAbierto)
<div
    class="modal fade show d-block"
    tabindex="-1"
    role="dialog"
    aria-modal="true"
    x-data
    x-on:keydown.escape.window="$wire.cerrarModalCierre()"
>
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title">Cerrar plan de intervención</h5>
                <button type="button" class="btn-close" wire:click="cerrarModalCierre" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body d-flex flex-column gap-3">
                <p class="small text-secondary mb-0">
                    Una vez cerrado, el plan queda en modo solo lectura.
                    Esta acción queda registrada en el historial.
                </p>

                <div>
                    <label class="form-label small">Motivo de cierre <span class="text-danger">*</span></label>
                    <select wire:model.live="motivoCierre" class="form-select form-select-sm">
                        <option value="">— Selecciona un motivo —</option>
                        @foreach($this->motivosCierre as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="form-label small">Observaciones <span class="text-secondary fw-normal">(opcional)</span></label>
                    <textarea
                        wire:model="notasCierre"
                        class="form-control form-control-sm"
                        rows="2"
                        placeholder="Se añadirán como apunte en la historia social si se rellenan…"
                    ></textarea>
                </div>

                @if(in_array($motivoCierre, ['negativa_firma', 'imposibilidad_localizacion']))
                <div class="alert alert-warning d-flex align-items-start gap-2 py-2 mb-0">
                    <x-heroicon-o-exclamation-triangle class="icon-14 flex-shrink-0 mt-1"/>
                    <span class="small">Este motivo de cierre requiere dejar constancia en el historial de apuntes.
                    Usa el campo de observaciones para documentarlo.</span>
                </div>
                @endif
            </div>
            <div class="modal-footer">
                <button wire:click="cerrarModalCierre" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                <button
                    wire:click="confirmarCierrePlan"
                    class="btn btn-danger btn-sm"
                    @if(empty($motivoCierre)) disabled @endif
                >
                    <x-heroicon-o-x-circle class="icon-14"/>
                    Confirmar cierre
                </button>
            </div>
        </div>
    </div>
</div>
<div class="modal-backdrop fade show"></div>
@endif

</div>{{-- fin plan-layout --}}
