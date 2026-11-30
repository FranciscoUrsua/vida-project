@php
    use Carbon\Carbon;
    use Modules\Intervencion\Enums\TipoApunte;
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

    {{-- ------------------------------------------------------------------ --}}
    {{-- Banda de recursos prescritos — visible si hay prescripciones activas --}}
    {{-- ------------------------------------------------------------------ --}}
    @if($historiaAbierta && $this->prescripcionesActivas->isNotEmpty())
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
                    @if(! $cancelandoPrescripcion && ! $modoLectura)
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

            {{-- Nombre completo --}}
            <div class="fs-5 fw-bold mb-1">
                {{ $ciudadano ? ($ciudadano->nombre . ' ' . $ciudadano->apellido1 . ($ciudadano->apellido2 ? ' ' . $ciudadano->apellido2 : '')) : 'Ciudadano #' . $historia->ciudadano_id }}
            </div>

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
            </div>

            {{-- Centro de la persona: la misma fuente que «Centro y referencia» de la ficha --}}
            <div class="small mb-1">
                <span class="text-body-secondary">Centro:</span>
                {{ $this->centrosDeLaPersona !== [] ? implode(' · ', $this->centrosDeLaPersona) : 'Sin centro asignado' }}
            </div>

            {{-- Fecha de nacimiento · edad --}}
            @if($ciudadano?->fecha_nacimiento)
                <div class="small">
                    {{ Carbon::parse($ciudadano->fecha_nacimiento)->format('d/m/Y') }} · {{ Carbon::parse($ciudadano->fecha_nacimiento)->age }} años
                </div>
            @endif

            {{-- Domicilio --}}
            @if($ciudadano?->direccion_texto)
                <div class="small">
                    {{ $ciudadano->direccion_texto }}
                </div>
            @endif

            {{-- Documento · Teléfono · Email --}}
            @php
                $contacto = array_filter([$this->ciudadanoDocumento, $this->ciudadanoTelefono, $this->ciudadanoEmail]);
            @endphp
            @if($contacto)
                <p class="small text-body-secondary mb-1">{{ implode(' · ', $contacto) }}</p>
            @endif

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

            {{-- Filtros del timeline --}}
            <div class="d-flex flex-wrap gap-1 mb-3">
                @foreach([
                    ['todos',      'Todos'],
                    ['plan',       $this->planNombreCorto],
                    ['entrevista', 'Entrevista'],
                    ['anotacion',  'Anotación'],
                    ['derivacion', 'Derivación'],
                    ['gestion',    'Gestión'],
                    ['valoracion', 'Valoración'],
                    ['escala',     'Escala'],
                ] as [$filtroKey, $filtroLabel])
                    @php
                        $esActivo   = $filtroHS === $filtroKey;
                        $esSugerido = ! $esActivo && $filtroSugerido === $filtroKey;
                    @endphp
                    <button type="button" wire:click="setFiltroHS('{{ $filtroKey }}')"
                            class="btn btn-sm {{ $esActivo ? 'btn-primary' : ($esSugerido ? 'btn-outline-primary' : 'btn-outline-secondary') }}">
                        {{ $filtroLabel }}@if($esSugerido)<span class="small opacity-75 ms-1" title="Filtrar por este tipo">↑</span>@endif
                    </button>
                @endforeach
            </div>

            {{-- Timeline de apuntes --}}
            @if($this->apuntesHS->isNotEmpty())
                <div class="list-group list-group-flush">
                    @foreach($this->apuntesHS as $apunte)
                        <div wire:click="verApunte({{ $apunte->id }})"
                             role="button"
                             class="list-group-item list-group-item-action bg-transparent d-flex gap-2 px-2 rounded">
                            <span class="d-inline-block rounded-circle p-1 mt-2 flex-shrink-0 align-self-start {{ $apunte->tipo->tono()->clasesPunto() }}" aria-hidden="true"></span>
                            <div class="flex-grow-1 text-break">
                                <div class="small fw-semibold">
                                    {{ $apunte->tipo->label() }}
                                </div>
                                <div class="small text-body-secondary">
                                    {{ $apunte->fecha->format('d/m/Y') }} · {{ $apunte->autor?->nombreVisible() ?? '' }}
                                </div>
                                @if($marcaEncargo = $apunte->marcaEncargo())
                                    <span class="badge rounded-pill text-bg-light border fw-normal">{{ $marcaEncargo }}</span>
                                @endif
                                @if($apunte->contenido)
                                    <div class="small text-truncate">{{ $apunte->contenido }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="small text-body-secondary text-center py-4 mb-0">
                    Sin registros en la historia social.
                </p>
            @endif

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

                @if(in_array($herramientaActiva, ['entrevista', 'anotacion', 'gestion', 'valoracion'], true))
                    @include('intervencion::partials.vincular-cita')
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

                @if($herramientaActiva === 'entrevista')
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
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        </div>
                    </div>

                @elseif($herramientaActiva === 'anotacion')
                    <div class="card card-body mb-3">
                        <h3 class="h6 fw-bold mb-3">Guardar anotación</h3>
                        <div class="mb-3">
                            <label for="anotacion-contenido" class="visually-hidden">Anotación</label>
                            <textarea id="anotacion-contenido" wire:model="formAnotacion.contenido" rows="4" class="form-control form-control-sm" placeholder="Escribe la anotación..."></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" id="anotacion-profesionales" wire:model="formAnotacion.visibilidad" value="profesionales">
                                <label class="form-check-label small" for="anotacion-profesionales">Para profesionales</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="radio" id="anotacion-privada" wire:model="formAnotacion.visibilidad" value="privada">
                                <label class="form-check-label small" for="anotacion-privada">Privada (solo yo)</label>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" wire:click="guardarAnotacion" class="btn btn-primary btn-sm">Guardar anotación</button>
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        </div>
                    </div>

                @elseif($herramientaActiva === 'gestion')
                    <div class="card card-body mb-3">
                        <h3 class="h6 fw-bold mb-3">Guardar gestión</h3>
                        <div class="mb-3">
                            <label for="gestion-tipo" class="form-label small fw-semibold mb-1">Tipo de gestión</label>
                            <select id="gestion-tipo" wire:model="formGestion.tipo_gestion" class="form-select form-select-sm">
                                <option value="">Selecciona...</option>
                                <option value="coordinacion">Coordinación con otro servicio</option>
                                <option value="tramite">Trámite administrativo</option>
                                <option value="mesa_trabajo">Mesa de trabajo</option>
                                <option value="contacto_familia">Contacto con familia</option>
                                <option value="otro">Otro</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="gestion-interlocutor" class="form-label small fw-semibold mb-1">Recurso / interlocutor</label>
                            <input id="gestion-interlocutor" type="text" wire:model="formGestion.recurso_interlocutor" class="form-control form-control-sm" placeholder="Nombre del recurso o persona...">
                        </div>
                        <div class="mb-3">
                            <label for="gestion-descripcion" class="form-label small fw-semibold mb-1">Descripción</label>
                            <textarea id="gestion-descripcion" wire:model="formGestion.descripcion" rows="3" class="form-control form-control-sm" placeholder="Describe la gestión realizada..."></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" wire:click="guardarGestion" class="btn btn-primary btn-sm">Guardar gestión</button>
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        </div>
                    </div>

                @elseif($herramientaActiva === 'valoracion')
                    <div class="card card-body mb-3">
                        <h3 class="h6 fw-bold mb-1">Valoración</h3>
                        <p class="small text-body-secondary mb-3">La ficha se abrirá en pantalla completa.</p>
                        <div class="mb-3">
                            <label for="valoracion-tipo-ficha" class="form-label small fw-semibold mb-1">Tipo de ficha</label>
                            <select id="valoracion-tipo-ficha" wire:model.live="formValoracion.tipo_ficha_id" class="form-select form-select-sm">
                                <option value="">Selecciona...</option>
                                @foreach($this->tiposFicha as $tf)
                                    <option value="{{ $tf->id }}">{{ $tf->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            @if($formValoracion['tipo_ficha_id'])
                                <a href="{{ route('intervencion.valoracion.nueva', ['historia' => $historia->id, 'tipo_ficha' => $formValoracion['tipo_ficha_id'], 'cita' => $vincularCita ? $this->citaVinculable?->id : null]) }}"
                                   wire:navigate
                                   class="btn btn-primary btn-sm">Abrir en pantalla completa</a>
                            @endif
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        </div>
                    </div>

                @elseif($herramientaActiva === 'escala')
                    <div class="card card-body mb-3">
                        <h3 class="h6 fw-bold mb-1">Escala</h3>
                        <p class="small text-body-secondary mb-3">La escala se abrirá en pantalla completa.</p>
                        <div class="mb-3">
                            <label for="escala-instrumento" class="form-label small fw-semibold mb-1">Instrumento</label>
                            <select id="escala-instrumento" wire:model.live="formEscala.tipo_escala_id" class="form-select form-select-sm">
                                <option value="">Selecciona...</option>
                                @foreach($this->tiposEscala as $te)
                                    <option value="{{ $te->id }}">{{ $te->nombre }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="d-flex gap-2">
                            @if($formEscala['tipo_escala_id'])
                                <a href="{{ route('intervencion.escala.nueva', ['historia' => $historia->id, 'tipo_escala' => $formEscala['tipo_escala_id']]) }}"
                                   class="btn btn-primary btn-sm">Abrir en pantalla completa</a>
                            @endif
                            <button type="button" wire:click="cancelarHerramienta" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        </div>
                    </div>

                @elseif($herramientaActiva === 'encargo')
                    {{-- Encargos profesionales de la persona (encargo profesional, bloque B) --}}
                    <div class="mb-3">
                        @livewire('intervencion.encargos-profesionales', ['historiaId' => $historia->id], key('encargos-hs-'.$historia->id))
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

    {{-- ================================================================== --}}
    {{-- Modal de detalle de apunte — genérico (entrevista, anotación, etc.) --}}
    {{-- ================================================================== --}}
    @if($modalApunteAbierto && ! in_array($modalApunteTipo, ['escala', 'valoracion']))
    <div class="modal fade show d-block"
         wire:click.self="cerrarModalApunte"
         x-data x-on:keydown.escape.window="$wire.cerrarModalApunte()"
         role="dialog" aria-modal="true" aria-label="Detalle del apunte" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header gap-2">
                    <span class="fw-semibold">{{ $modalApunteDatos['tipo_label'] ?? '' }}</span>
                    <span class="small text-body-secondary">{{ $modalApunteDatos['fecha'] ?? '' }}</span>
                    <button wire:click="cerrarModalApunte" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small"><strong>Profesional:</strong> {{ $modalApunteDatos['autor'] ?? '—' }}</p>
                    @if($modalApunteDatos['contenido'] ?? null)
                        <div>{!! nl2br(e($modalApunteDatos['contenido'])) !!}</div>
                    @endif
                    @include('intervencion::partials.cita-de-apunte', ['datos' => $modalApunteDatos])
                </div>
                <div class="modal-footer justify-content-between">
                    <span class="small text-body-tertiary">Solo lectura · El pasado es inmutable</span>
                    <button type="button" wire:click="cerrarModalApunte" class="btn btn-outline-secondary btn-sm">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- ================================================================== --}}
    {{-- Panel lateral de detalle — escala y valoración (ancho amplio)       --}}
    {{-- ================================================================== --}}
    @if($modalApunteAbierto && in_array($modalApunteTipo, ['escala', 'valoracion']))
    <div class="modal-backdrop fade show"></div>
    <div class="offcanvas offcanvas-end show d-block border-start shadow"
         wire:click.self="cerrarModalApunte"
         x-data x-on:keydown.escape.window="$wire.cerrarModalApunte()"
         role="dialog" aria-modal="true" tabindex="-1">
        <div class="offcanvas-header gap-2">
            <span class="fw-semibold">{{ $modalApunteDatos['tipo_label'] ?? '' }}</span>
            <span class="small text-body-secondary">{{ $modalApunteDatos['fecha'] ?? '' }}</span>
            <button wire:click="cerrarModalApunte" type="button" class="btn-close ms-auto" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-3">
            <p class="small mb-0"><strong>Profesional:</strong> {{ $modalApunteDatos['autor'] ?? '—' }}</p>

            @if($modalApunteTipo === 'escala')
                @if($modalApunteDatos['escala_nombre'] ?? null)
                    <h3 class="h6 fw-bold mb-0">{{ $modalApunteDatos['escala_nombre'] }}</h3>
                @endif
                @if(isset($modalApunteDatos['escala_score']))
                    <div class="d-flex align-items-baseline gap-2">
                        <span class="fs-2 fw-bold text-primary">{{ $modalApunteDatos['escala_score'] }}</span>
                        @if($modalApunteDatos['escala_interpretacion'] ?? null)
                            <span class="text-body-secondary">{{ $modalApunteDatos['escala_interpretacion'] }}</span>
                        @endif
                    </div>
                @endif
                @if(! empty($modalApunteDatos['escala_secciones']))
                    <ul class="list-group">
                        @foreach($modalApunteDatos['escala_secciones'] as $sec => $score)
                            <li class="list-group-item d-flex justify-content-between small">
                                <span>{{ $sec }}</span>
                                <span class="fw-semibold">{{ $score }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif

            @if($modalApunteTipo === 'valoracion' && ! empty($modalApunteDatos['ficha_campos']))
                <div class="d-flex flex-column gap-2">
                    @foreach($modalApunteDatos['ficha_campos'] as $campo)
                        <div class="bg-body-tertiary border rounded p-2">
                            <p class="small text-uppercase fw-semibold text-body-secondary mb-1">{{ $campo['etiqueta'] }}</p>
                            @if($campo['texto'] !== '')
                                <p class="mb-0">
                                    {{ $campo['texto'] }}{{ $campo['unidad'] && ! in_array($campo['tipo'], ['booleano', 'fecha'], true) ? ' '.$campo['unidad'] : '' }}
                                </p>
                            @else
                                <p class="small text-body-tertiary fst-italic mb-0">Sin respuesta</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if($modalApunteDatos['ficha_notas'] ?? null)
                    <div class="border-top pt-2">
                        <p class="small text-uppercase fw-semibold text-body-secondary mb-1">Notas</p>
                        <p class="mb-0">{{ $modalApunteDatos['ficha_notas'] }}</p>
                    </div>
                @endif
            @endif

            @if($modalApunteDatos['contenido'] ?? null)
                <div class="border-top pt-2">{!! nl2br(e($modalApunteDatos['contenido'])) !!}</div>
            @endif
        </div>
        <div class="border-top d-flex align-items-center justify-content-between gap-3 px-4 py-3">
            <span class="small text-body-tertiary">Solo lectura · El pasado es inmutable</span>
            <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @if(($modalApunteDatos['ficha_url'] ?? null))
                    <a href="{{ $modalApunteDatos['ficha_url'] }}" wire:navigate
                       class="btn btn-link btn-sm text-decoration-none px-0 d-inline-flex align-items-center gap-1">
                        <x-heroicon-o-arrow-top-right-on-square class="icon-14" aria-hidden="true"/>
                        Ver ficha completa
                    </a>
                @endif
                <button type="button" wire:click="cerrarModalApunte" class="btn btn-outline-secondary btn-sm">Cerrar</button>
            </div>
        </div>
    </div>
    @endif

    {{-- Modal de prescripción de recurso --}}
    @livewire('intervencion.prescribir-recurso-modal', ['historiaId' => $historia->id], key('prescribir-'.$historia->id))

</div>
