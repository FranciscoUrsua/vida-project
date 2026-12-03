@php
    use Carbon\Carbon;
    use Modules\Intervencion\Support\Ui\Tonos;

    $ciudadano = $this->ciudadano;

    $estadoEtiqueta = match($historia->estado) {
        'en_seguimiento' => 'En seguimiento',
        'cerrada'        => 'Cerrada',
        default          => 'Abierta',
    };

    // Caja de herramientas: constante del componente (no se reconstruye en cada render)
    $herramientas = $this::HERRAMIENTAS;
    $historiaAbierta = $historia->estado !== 'cerrada';
    // R1: sin ningún centro, la Historia Social se consulta sin ninguna actuación
    $modoLectura = $this->modoLectura;
    if ($modoLectura) {
        // Informes y encargos se consultan; encargar exige poder actuar (lo decide el componente)
        $herramientas = array_values(array_filter($herramientas, fn (array $h): bool => in_array($h['id'], ['informes', 'encargo'], true)));
    }
@endphp

<div class="op-page op-page--fill">

    {{-- Escribir un mensaje sobre este expediente (panel de redacción global) --}}
    <div class="d-flex justify-content-end px-3 pt-2">
        @include('mensajes::partials.boton-escribir-mensaje', ['tipo' => 'historia', 'id' => $historia->id])
    </div>

    {{-- ------------------------------------------------------------------ --}}
    {{-- Planes de la persona — ancho completo (fase 3, A3.5)              --}}
    {{-- El principal (PISO) primero; enlace solo a quien puede ver el plan --}}
    {{-- ------------------------------------------------------------------ --}}
    <section class="px-3 py-2 border-bottom bg-primary-subtle small" aria-labelledby="titulo-planes-persona">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <h2 id="titulo-planes-persona" class="small fw-bold text-primary-emphasis mb-0">Planes de la persona</h2>
            {{-- U1: solo si hay algún tipo de plan que se pueda abrir aquí para esta persona --}}
            @if($this->puedeAbrirPlan)
            <a href="{{ route('intervencion.plan.crear', ['historia' => $this->historia->id]) }}" wire:navigate
               class="btn btn-sm btn-outline-primary ms-auto">
                + Abrir plan
            </a>
            @endif
        </div>
        @forelse($this->planesDeLaPersona as $fila)
            <div class="d-flex flex-wrap align-items-center gap-3 pt-2" wire:key="plan-persona-{{ $fila['plan']->id }}">
                <span class="fw-semibold">
                    {{ $fila['tipo'] }}
                    @if($fila['principal'])
                        <span class="badge rounded-pill text-bg-primary ms-1">Principal</span>
                    @endif
                </span>
                <span class="text-body-secondary">{{ $fila['centro'] }} · {{ $fila['responsable'] }}</span>
                <span class="text-body-secondary">{{ $fila['estado'] }} · v{{ $fila['plan']->version }}</span>
                @if($fila['proximo_seguimiento'])
                    <span class="text-body-secondary">Próximo seguimiento {{ Carbon::parse($fila['proximo_seguimiento'])->format('d/m/Y') }}</span>
                @endif
                @if($fila['url'])
                    <a href="{{ $fila['url'] }}" wire:navigate class="btn btn-sm btn-link p-0 ms-auto">Ver plan →</a>
                @endif
            </div>
        @empty
            <p class="text-body-secondary mb-0 pt-2">Sin planes en curso.</p>
        @endforelse
    </section>

    {{-- Recursos prescritos en curso: banda, resumen y cancelación (U2; hijo desde la fase 5) --}}
    <livewire:intervencion.prescripciones-historia :historia="$historia" :historia-id="$historia->id" :key="'prescripciones-'.$historia->id" />

    {{-- ------------------------------------------------------------------ --}}
    {{-- Cabecera: datos del ciudadano (izquierda) + herramientas (derecha) --}}
    {{-- ------------------------------------------------------------------ --}}
    <div class="row g-0 bg-white border-bottom">

        {{-- ZONA SUPERIOR IZQUIERDA — datos del ciudadano + UC colapsable --}}
        <div class="col-4 border-end p-3">

            {{-- Fila superior: retorno + acciones --}}
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                {{-- Vuelta a la cabecera de la persona (C7) --}}
                <a href="{{ route('ciudadania.ciudadano.cabecera', $historia->ciudadano_id) }}" wire:navigate
                   class="link-secondary small text-decoration-none d-inline-flex align-items-center gap-1">
                    <x-heroicon-o-arrow-left class="icon-12" aria-hidden="true"/> Volver a la persona
                </a>
                <div>
                    @if($ciudadano)
                        <a href="{{ route('ciudadania.ciudadano.ficha', $ciudadano->id) }}"
                           wire:navigate
                           class="btn btn-sm btn-outline-primary">
                            Ficha completa
                        </a>
                    @endif
                    {{-- TODO: menú ⋯ con acciones adicionales del expediente --}}
                </div>
            </div>

            {{-- Resumen de la persona: el mismo bloque que la cabecera del plan (páginas grandes, fase 4) --}}
            @if($this->resumenPersona)
                @include('ciudadania::partials.resumen-persona', ['resumen' => $this->resumenPersona])
            @else
                <div class="fs-5 fw-bold mb-1">Ciudadano #{{ $historia->ciudadano_id }}</div>
            @endif

            {{-- HS + UO + Estado HS --}}
            <div class="d-flex flex-wrap align-items-center gap-1 small text-body-secondary mb-1">
                <span>HS #{{ $historia->id }}</span>
                <span aria-hidden="true">·</span>
                @if($this->uoNombre)
                    <span>{{ $this->uoNombre }}</span>
                @else
                    <span>UO #{{ $historia->unidad_organizativa_id }}</span>
                @endif
                <span class="badge rounded-pill {{ Tonos::estadoHistoria($historia->estado)->clasesSuave() }}">
                    Estado HS: {{ $estadoEtiqueta }}
                </span>
                {{-- B19: cerrar y reabrir (rol intervencion, DS-2026-12-03-05) --}}
                @can('cerrar', $historia)
                    <button type="button" class="btn btn-link btn-sm p-0 ms-1"
                            wire:click="cerrarHistoria"
                            wire:confirm="¿Cerrar la Historia Social? Sus documentos quedarán retenidos hasta que se reabra o venza su plazo de conservación.">
                        Cerrar historia
                    </button>
                @endcan
                @can('reabrir', $historia)
                    <button type="button" class="btn btn-link btn-sm p-0 ms-1"
                            wire:click="reabrirHistoria"
                            wire:confirm="¿Reabrir la Historia Social?">
                        Reabrir historia
                    </button>
                @endcan
            </div>
            @if($avisoEstadoHistoria)
                <div @class(['alert py-2 small mb-1', 'alert-danger' => $errorEstadoHistoria, 'alert-success' => ! $errorEstadoHistoria]) role="status">
                    {{ $avisoEstadoHistoria }}
                </div>
            @endif

            {{-- Centro de la persona: la misma fuente que «Centro y referencia» de la ficha --}}
            <div class="small mb-1">
                <span class="text-body-secondary">Centro:</span>
                {{ $this->centrosDeLaPersona !== [] ? implode(' · ', $this->centrosDeLaPersona) : 'Sin centro asignado' }}
            </div>

            {{-- Representante y relaciones (consulta) y unidad de convivencia: componentes de Ciudadanía (fase 3 de páginas grandes) --}}
            <livewire:ciudadania.relaciones-persona :titular="$this->ciudadano" :ciudadano-id="$historia->ciudadano_id" :solo-lectura="true" :key="'relaciones-'.$historia->ciudadano_id" />
            <livewire:ciudadania.unidad-convivencia-panel :titular="$this->ciudadano" :ciudadano-id="$historia->ciudadano_id" superficie="historia" :key="'uc-'.$historia->ciudadano_id" />

        </div>

        {{-- ZONA SUPERIOR DERECHA — toolbox de herramientas --}}
        <div class="col-8 p-3">

            {{-- Tras registrar un seguimiento: nuevas prestaciones desde él (fase 3 bis, paso 7) --}}
            @if($ultimoSeguimientoId && ! $modoLectura && auth()->user()->can('solicitud.crear'))
                <div class="alert alert-light border d-flex flex-wrap align-items-center gap-2 py-2 small">
                    Seguimiento registrado. ¿Hay nuevas prestaciones?
                    @livewire('prestaciones.solicitar-prestacion', ['historiaId' => $historia->id, 'planId' => $this->planActivo?->id, 'seguimientoId' => $ultimoSeguimientoId], key('solicitar-seguimiento-'.$ultimoSeguimientoId))
                </div>
            @endif

            @if($modoLectura)
                <div class="alert alert-info d-flex align-items-start gap-2 py-2 small" role="status">
                    <x-heroicon-o-eye class="icon-16 flex-shrink-0 mt-1" aria-hidden="true"/>
                    <span>Consulta en modo lectura. Para atender a ciudadanos tienes que estar adscrito a un centro.</span>
                </div>
            @endif

            <div wire:key="toolbox-grid" class="row row-cols-4 g-2">
                @foreach($herramientas as $h)
                    <div class="col">
                        <button wire:key="tool-{{ $h['id'] }}"
                                type="button"
                                wire:click="seleccionarHerramienta('{{ $h['id'] }}')"
                                @if($herramientaActiva === $h['id']) aria-pressed="true" @endif
                                @class([
                                    'btn w-100 h-100 d-flex flex-column align-items-center justify-content-center gap-1 py-3',
                                    'btn-primary fw-bold' => $herramientaActiva === $h['id'],
                                    'btn-outline-secondary' => $herramientaActiva !== $h['id'],
                                ])>
                            <x-dynamic-component :component="'heroicon-o-' . $h['icon']" class="icon-20" aria-hidden="true"/>
                            <span class="small lh-sm">
                                {{ $h['label'] }}
                                @if($h['fullpage'])
                                    <span class="d-block small fw-normal opacity-75">↗ pantalla completa</span>
                                @endif
                            </span>
                        </button>
                    </div>
                @endforeach

                {{-- «Solicitar prestación»: una sola puerta para todas las vías (fase 3 bis) --}}
                @if($historiaAbierta && ! $modoLectura && auth()->user()->can('solicitud.crear'))
                    <div class="col">
                        @livewire('prestaciones.solicitar-prestacion', ['historiaId' => $historia->id, 'herramienta' => true], key('solicitar-prestacion-'.$historia->id))
                    </div>
                @endif

                {{-- Herramienta «Prescribir recurso» — visible solo con Historia Social abierta --}}
                @if($historiaAbierta && ! $modoLectura)
                    <div class="col">
                        <button type="button"
                                wire:click="abrirPrescribirRecurso"
                                class="btn btn-outline-secondary w-100 h-100 d-flex flex-column align-items-center justify-content-center gap-1 py-3">
                            <x-heroicon-o-building-storefront class="icon-20" aria-hidden="true"/>
                            <span class="small lh-sm">Prescribir recurso</span>
                        </button>
                    </div>
                @endif

                {{-- Herramienta «Solicitar cita»: la solicitud cae en la bandeja de citación del centro --}}
                @if($historiaAbierta && ! $modoLectura && $this->puedeSolicitarCita)
                    <div class="col">
                        <button type="button"
                                wire:click="seleccionarHerramienta('cita')"
                                @if($herramientaActiva === 'cita') aria-pressed="true" @endif
                                @class([
                                    'btn w-100 h-100 d-flex flex-column align-items-center justify-content-center gap-1 py-3',
                                    'btn-primary fw-bold' => $herramientaActiva === 'cita',
                                    'btn-outline-secondary' => $herramientaActiva !== 'cita',
                                ])>
                            <x-heroicon-o-calendar-days class="icon-20" aria-hidden="true"/>
                            <span class="small lh-sm">Solicitar cita</span>
                        </button>
                    </div>
                @endif
            </div>

        </div>
    </div>

    {{-- ------------------------------------------------------------------ --}}
    {{-- Cuerpo: línea de tiempo (izquierda) + área de trabajo (derecha)    --}}
    {{-- ------------------------------------------------------------------ --}}
    <div class="row g-0 flex-grow-1 overflow-hidden">

        {{-- ZONA INFERIOR IZQUIERDA — filtros + timeline --}}
        <div class="col-4 h-100 overflow-auto border-end p-3">

            {{-- Línea de tiempo: hijo con su filtro y el detalle de cada apunte (fase 5) --}}
            <livewire:intervencion.timeline-historia-social
                :historia="$historia" :historia-id="$historia->id"
                :etiqueta-plan="$this->planNombreCorto" :filtro-sugerido="$filtroSugerido"
                :apunte-inicial="$apunteInicial" :key="'timeline-'.$historia->id" />

        </div>

        {{-- ZONA INFERIOR DERECHA — área de trabajo activa + estadísticas --}}
        <div class="col-8 h-100 d-flex flex-column">

            {{-- Área de trabajo de la herramienta activa --}}
            <div class="flex-grow-1 overflow-auto p-3">

                @if($avisoCita)
                    <div class="alert alert-info d-flex align-items-center gap-2 py-2" role="status">
                        <x-heroicon-o-calendar-days class="icon-16 flex-shrink-0" aria-hidden="true"/>
                        {{ $avisoCita }}
                        <button type="button" class="btn-close btn-sm ms-auto" wire:click="$set('avisoCita', null)" aria-label="Cerrar aviso"></button>
                    </div>
                @endif

                @if($herramientaActiva === 'cita')
                    <div class="card card-body mb-3">
                        <h3 class="h6 fw-bold mb-1">Solicitar cita</h3>
                        <p class="small text-body-secondary mb-3">La solicitud llega a la bandeja de citación del centro; quien da las citas contacta con la persona.</p>
                        @include('agenda::livewire.citas.partials.formulario-solicitud', ['prefijo' => 'ficha-cita', 'conMotivo' => true])
                        <div class="d-flex gap-2 mt-3">
                            <button type="button" wire:click="solicitarCita" class="btn btn-primary btn-sm">Enviar solicitud</button>
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        </div>
                    </div>
                @endif

                {{-- Herramientas de actuación: cada una es un hijo que escribe por su servicio (fase 5) --}}
                @if($herramientaActiva === 'entrevista')
                    <livewire:intervencion.herramienta-entrevista :historia="$historia" :historia-id="$historia->id" :tipo="$tipoEntrevista" :key="'herramienta-entrevista-'.$historia->id" />

                @elseif($herramientaActiva === 'anotacion')
                    <livewire:intervencion.herramienta-anotacion :historia="$historia" :historia-id="$historia->id" :key="'herramienta-anotacion-'.$historia->id" />

                @elseif($herramientaActiva === 'gestion')
                    <livewire:intervencion.herramienta-gestion :historia="$historia" :historia-id="$historia->id" :key="'herramienta-gestion-'.$historia->id" />

                @elseif($herramientaActiva === 'valoracion')
                    <livewire:intervencion.herramienta-valoracion :historia="$historia" :historia-id="$historia->id" :key="'herramienta-valoracion-'.$historia->id" />

                @elseif($herramientaActiva === 'escala')
                    <livewire:intervencion.herramienta-escala :historia="$historia" :historia-id="$historia->id" :key="'herramienta-escala-'.$historia->id" />

                @elseif($herramientaActiva === 'encargo')
                    {{-- Encargos profesionales de la persona (encargo profesional, bloque B) --}}
                    <div class="mb-3">
                        <livewire:intervencion.encargos-profesionales :historia="$historia" :historia-id="$historia->id" :key="'encargos-hs-'.$historia->id" />
                        <div class="mt-2">
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cerrar</button>
                        </div>
                    </div>

                @elseif($herramientaActiva === 'informes')
                    {{-- Historial de informes de la persona (módulo Documentos, fase 5) --}}
                    <div class="card card-body mb-3">
                        <livewire:documentos.informes-historial :historia-id="$historia->id" :key="'informes-'.$historia->id" />
                        <div class="mt-2">
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cerrar</button>
                        </div>
                    </div>

                @endif

                {{-- ── Últimos accesos al expediente (widget con su drawer; no audita otra apertura) ── --}}
                <livewire:intervencion.accesos-recientes :historia-id="$historia->id" :key="'accesos-'.$historia->id" />

            </div>

        </div>

    </div>

    {{-- Modal de prescripción de recurso --}}
    @livewire('intervencion.prescribir-recurso-modal', ['historiaId' => $historia->id], key('prescribir-'.$historia->id))

</div>
