<div class="op-page">

    <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
        <div class="form-check form-switch mb-0">
            <input class="form-check-input" type="checkbox" role="switch" id="act-ver-bajas" wire:model.live="verBajas">
            <label class="form-check-label small" for="act-ver-bajas">Ver también las dadas de baja</label>
        </div>
        <button type="button" class="btn btn-primary btn-sm ms-auto" wire:click="abrirModal">
            <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>
            Nueva actividad
        </button>
    </div>

    <section class="p-3">
        @if($this->actividades->isEmpty())
            <x-op.empty icono="user-group">No hay actividades programadas.</x-op.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-op.th-orden columna="nombre" :actual="$ordenarPor" :direccion="$direccion">Nombre</x-op.th-orden>
                            <x-op.th-orden columna="tipo" :actual="$ordenarPor" :direccion="$direccion">Tipo</x-op.th-orden>
                            <th>Modo de acceso</th>
                            <th>Aforo</th>
                            <x-op.th-orden columna="fecha_alta" :actual="$ordenarPor" :direccion="$direccion">Fecha alta</x-op.th-orden>
                            <x-op.th-orden columna="estado" :actual="$ordenarPor" :direccion="$direccion">Estado</x-op.th-orden>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->actividades as $actividad)
                        <tr wire:key="actividad-{{ $actividad->id }}">
                            <td>
                                <button type="button" class="btn btn-link p-0 text-start fw-medium text-decoration-none text-body"
                                        wire:click="abrirEdicion({{ $actividad->id }})">
                                    {{ $actividad->nombre }}
                                </button>
                            </td>
                            <td class="text-body-secondary small">{{ $actividad->tipoActividad?->nombre ?? '—' }}</td>
                            <td>
                                @php $modos = ['libre' => 'Libre', 'prescripcion' => 'Prescripción', 'mixta' => 'Mixta']; @endphp
                                {{ $modos[$actividad->modo_acceso] ?? $actividad->modo_acceso }}
                            </td>
                            <td>{{ $actividad->aforo_total ?? '—' }}</td>
                            <td class="text-body-secondary small">{{ $actividad->fecha_alta?->format('d/m/Y') }}</td>
                            <td>
                                @if($actividad->admiteInscripciones())
                                    <span class="badge bg-success-subtle text-success-emphasis">Activa</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis"
                                          title="{{ $actividad->motivo_baja }}">De baja{{ $actividad->fecha_baja ? ' desde el '.$actividad->fecha_baja->format('d/m/Y') : '' }}</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                        wire:click="abrirSesiones({{ $actividad->id }})">
                                    <x-heroicon-o-calendar-days class="icon-14 me-1" aria-hidden="true"/>
                                    Sesiones
                                </button>
                                @if($actividad->admiteInscripciones())
                                    <button type="button" class="btn btn-outline-danger btn-sm ms-1"
                                            wire:click="abrirBaja({{ $actividad->id }})">
                                        Dar de baja
                                    </button>
                                @endif
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if($this->actividades->hasPages())
                <div class="mt-3">{{ $this->actividades->onEachSide(1)->links() }}</div>
            @endif
        @endif
    </section>

    {{-- ================================================================ --}}
    {{-- Modal actividad (alta y edición)                                 --}}
    {{-- ================================================================ --}}
    @if($modalAbierto)
    <div class="modal fade show d-block" tabindex="-1" aria-modal="true" role="dialog"
         aria-labelledby="modal-actividad-titulo">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-actividad-titulo">
                        {{ $editandoId ? 'Editar actividad' : 'Nueva actividad' }}
                    </h5>
                    <button type="button" class="btn-close" wire:click="$set('modalAbierto', false)" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">

                    <div class="mb-3">
                        <label class="form-label" for="act-nombre">Nombre <span class="text-danger">*</span></label>
                        <input id="act-nombre" type="text" class="form-control @error('nombre') is-invalid @enderror"
                               wire:model="nombre" maxlength="200" autofocus>
                        @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="act-tipo">Tipo de actividad <span class="text-danger">*</span></label>
                            <select id="act-tipo" class="form-select @error('tipoActividadId') is-invalid @enderror"
                                    wire:model="tipoActividadId">
                                <option value="">Selecciona un tipo…</option>
                                @foreach($this->tiposActividad as $tipo)
                                    <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                                @endforeach
                            </select>
                            @error('tipoActividadId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="act-modo">Modo de acceso <span class="text-danger">*</span></label>
                            <select id="act-modo" class="form-select @error('modoAcceso') is-invalid @enderror"
                                    wire:model.live="modoAcceso">
                                <option value="libre">Libre</option>
                                <option value="prescripcion">Prescripción</option>
                                <option value="mixta">Mixta</option>
                            </select>
                            @error('modoAcceso') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label class="form-label" for="act-aforo">Aforo total</label>
                            <input id="act-aforo" type="number" min="1" class="form-control @error('aforoTotal') is-invalid @enderror"
                                   wire:model="aforoTotal" placeholder="Sin límite">
                            @error('aforoTotal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        @if($modoAcceso !== 'libre')
                        <div class="col-sm-4">
                            <label class="form-label" for="act-aforo-presc">Aforo prescripción</label>
                            <input id="act-aforo-presc" type="number" min="0" class="form-control @error('aforoPresc') is-invalid @enderror"
                                   wire:model="aforoPresc">
                            @error('aforoPresc') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        @endif
                        <div class="col-sm-4">
                            <label class="form-label" for="act-fecha">Fecha de alta <span class="text-danger">*</span></label>
                            <input id="act-fecha" type="date" class="form-control @error('fechaAlta') is-invalid @enderror"
                                   wire:model="fechaAlta">
                            @error('fechaAlta') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="act-prestacion">Prestación vinculada</label>
                        <select id="act-prestacion" class="form-select @error('prestacionId') is-invalid @enderror"
                                wire:model="prestacionId">
                            <option value="">Sin prestación</option>
                            @foreach($this->prestacionesDelCentro as $prestacion)
                                <option value="{{ $prestacion->id }}">{{ $prestacion->nombre }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Al inscribir a una persona se le registra esta prestación como activa.</div>
                        @error('prestacionId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" id="act-inscripcion"
                               wire:model="requiereInscripcion">
                        <label class="form-check-label" for="act-inscripcion">
                            Requiere inscripción previa al centro
                        </label>
                    </div>

                    {{-- Picker profesionales actividad --}}
                    @include('supervision::livewire.partials.picker-profesionales', [
                        'prefijo'        => 'act',
                        'asignados'      => $this->profesionalesAsignados,
                        'paraSelector'   => $this->profesionalesParaSelector,
                        'buscarEnTodo'   => $buscarEnTodo,
                        'busqueda'       => $busquedaProfesional,
                        'agregarAction'  => 'agregarProfesional',
                        'quitarAction'   => 'quitarProfesional',
                        'toggleId'       => 'act-buscar-todo',
                        'toggleModel'    => 'buscarEnTodo',
                        'busquedaModel'  => 'busquedaProfesional',
                        'errorKey'       => 'profesionalesIds',
                        'requerido'      => true,
                    ])

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                            wire:click="$set('modalAbierto', false)">Cancelar</button>
                    <button type="button" class="btn btn-primary btn-sm"
                            wire:click="guardar" wire:loading.attr="disabled">
                        <span wire:loading wire:target="guardar"
                              class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                        {{ $editandoId ? 'Guardar cambios' : 'Crear actividad' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- ================================================================ --}}
    {{-- Modal baja de actividad                                           --}}
    {{-- ================================================================ --}}
    @if($bajaActividadId)
    <div class="modal fade show d-block" tabindex="-1" aria-modal="true" role="dialog"
         aria-labelledby="modal-baja-titulo">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-baja-titulo">Dar de baja la actividad</h5>
                    <button type="button" class="btn-close" wire:click="$set('bajaActividadId', null)" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-body-secondary">
                        La actividad dejará de admitir inscripciones y sus sesiones programadas futuras se cancelarán:
                        las personas inscritas se darán de baja y se avisará a quien las inscribió o prescribió.
                        La actividad no se borra.
                    </p>
                    <label class="form-label" for="baja-motivo">Motivo <span class="text-danger">*</span></label>
                    <textarea id="baja-motivo" class="form-control @error('motivoBaja') is-invalid @enderror"
                              wire:model="motivoBaja" rows="2" maxlength="500"></textarea>
                    @error('motivoBaja') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                            wire:click="$set('bajaActividadId', null)">Volver</button>
                    <button type="button" class="btn btn-danger btn-sm" wire:click="confirmarBaja">Dar de baja</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- ================================================================ --}}
    {{-- Modal sesiones                                                    --}}
    {{-- ================================================================ --}}
    @if($modalSesionesAbierto)
    <div class="modal fade show d-block" tabindex="-1" aria-modal="true" role="dialog"
         aria-labelledby="modal-sesiones-titulo">
        <div class="modal-dialog modal-dialog-centered modal-xl">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    @if($sesionesModo !== 'lista')
                    <button type="button" class="btn btn-link p-0 me-2 text-body"
                            wire:click="volverALista" aria-label="Volver al listado">
                        <x-heroicon-o-arrow-left class="icon-20" aria-hidden="true"/>
                    </button>
                    @endif
                    <h5 class="modal-title" id="modal-sesiones-titulo">
                        @if($sesionesModo === 'lista')
                            Sesiones — {{ $this->actividadParaSesiones?->nombre }}
                        @elseif($sesionesModo === 'inscritos')
                            Inscritos — {{ $this->sesionInscritos?->fecha->format('d/m/Y') }}, {{ $this->actividadParaSesiones?->nombre }}
                        @else
                            {{ $editandoSesionId ? 'Editar sesión' : 'Nueva sesión' }}
                        @endif
                    </h5>
                    <button type="button" class="btn-close ms-auto"
                            wire:click="$set('modalSesionesAbierto', false)" aria-label="Cerrar"></button>
                </div>

                {{-- Vista: lista de sesiones --}}
                @if($sesionesModo === 'lista')
                <div class="modal-body p-0">
                    @error('sesiones')
                        <div class="alert alert-danger m-3 mb-0" role="alert">{{ $message }}</div>
                    @enderror
                    <div class="p-3 border-bottom d-flex justify-content-end">
                        <button type="button" class="btn btn-primary btn-sm"
                                wire:click="nuevaSesion"
                                @disabled(! $this->actividadParaSesiones?->admiteInscripciones())>
                            <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>
                            Nueva sesión
                        </button>
                    </div>

                    @if($this->sesiones->isEmpty())
                        <x-op.empty icono="calendar">No hay sesiones programadas para esta actividad.</x-op.empty>
                    @else
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Hora</th>
                                        <th>Sala</th>
                                        <th>Profesionales</th>
                                        <th>Inscritas</th>
                                        <th>Estado</th>
                                        <th class="text-end">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($this->sesiones as $sesion)
                                    @php
                                        $badgeLabel = ['programada' => 'Programada', 'celebrada' => 'Celebrada', 'cancelada' => 'Cancelada'][$sesion->estado] ?? $sesion->estado;
                                    @endphp
                                    <tr>
                                        <td class="fw-medium small">{{ $sesion->fecha->format('d/m/Y') }}</td>
                                        <td class="small text-body-secondary">
                                            {{ substr($sesion->hora_inicio, 0, 5) }}
                                            @if($sesion->hora_fin)
                                                — {{ substr($sesion->hora_fin, 0, 5) }}
                                            @endif
                                        </td>
                                        <td class="small text-body-secondary">{{ $sesion->sala?->nombre ?? '—' }}</td>
                                        <td class="small text-body-secondary">
                                            @if($sesion->profesionales->isNotEmpty())
                                                {{ $sesion->profesionales->map(fn($p) => $p->nombre_completo)->join(', ') }}
                                            @else
                                                <span class="text-body-tertiary">—</span>
                                            @endif
                                        </td>
                                        <td class="small">
                                            {{ $sesion->inscritas_count }}{{ $sesion->aforoEfectivo() !== null ? ' / '.$sesion->aforoEfectivo() : '' }}
                                        </td>
                                        <td>
                                            <span class="badge {{ \Modules\Supervision\Support\Ui\Tonos::estadoSesion($sesion->estado)->clasesSuave() }}"
                                                  title="{{ $sesion->motivo_cancelacion }}">{{ $badgeLabel }}</span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <button type="button"
                                                    class="btn btn-link btn-sm p-0 me-3"
                                                    wire:click="verInscritos({{ $sesion->id }})">
                                                Inscritos
                                            </button>
                                            @if($sesion->estado === 'programada')
                                                <button type="button"
                                                        class="btn btn-link btn-sm p-0 me-3"
                                                        wire:click="editarSesion({{ $sesion->id }})">
                                                    Editar
                                                </button>
                                                @if($sesion->inicio()->isPast())
                                                    <button type="button"
                                                            class="btn btn-link btn-sm p-0 me-3"
                                                            wire:click="marcarCelebrada({{ $sesion->id }})">
                                                        Marcar como celebrada
                                                    </button>
                                                @endif
                                                @if($sesion->tieneParticipantes())
                                                    <button type="button"
                                                            class="btn btn-link btn-sm p-0 text-danger"
                                                            wire:click="abrirCancelacion({{ $sesion->id }})">
                                                        Cancelar
                                                    </button>
                                                @else
                                                    <button type="button"
                                                            class="btn btn-link btn-sm p-0 me-3 text-danger"
                                                            wire:click="abrirCancelacion({{ $sesion->id }})">
                                                        Cancelar
                                                    </button>
                                                    <button type="button"
                                                            class="btn btn-link btn-sm p-0 text-danger"
                                                            wire:click="eliminarSesion({{ $sesion->id }})"
                                                            wire:confirm="¿Eliminar la sesión del {{ $sesion->fecha->format('d/m/Y') }}?">
                                                        Eliminar
                                                    </button>
                                                @endif
                                            @endif
                                        </td>
                                    </tr>
                                    @if($cancelandoSesionId === $sesion->id)
                                    <tr>
                                        <td colspan="7" class="bg-body-tertiary">
                                            <label class="form-label small" for="cancelar-motivo">
                                                Motivo de la cancelación <span class="text-danger">*</span>
                                            </label>
                                            <div class="d-flex gap-2 align-items-start">
                                                <input id="cancelar-motivo" type="text" maxlength="500"
                                                       class="form-control form-control-sm" wire:model="motivoCancelacion">
                                                <button type="button" class="btn btn-danger btn-sm text-nowrap"
                                                        wire:click="confirmarCancelacion">Cancelar la sesión</button>
                                                <button type="button" class="btn btn-outline-secondary btn-sm"
                                                        wire:click="$set('cancelandoSesionId', null)">Volver</button>
                                            </div>
                                            <div class="form-text">Las personas inscritas se darán de baja con «Sesión cancelada» y se avisará a quien las inscribió o prescribió.</div>
                                        </td>
                                    </tr>
                                    @endif
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                            wire:click="$set('modalSesionesAbierto', false)">Cerrar</button>
                </div>
                @endif

                {{-- Vista: inscritos de una sesión --}}
                @if($sesionesModo === 'inscritos')
                <div class="modal-body">
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        @foreach($this->ocupacionInscritos as $ocupacion)
                            <div class="small">
                                <span class="text-body-secondary">{{ $ocupacion['via']->label() }}:</span>
                                <span class="fw-medium">{{ $ocupacion['ocupadas'] }} / {{ $ocupacion['total'] ?? 'sin límite' }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if($this->inscritos === [])
                        <x-op.empty icono="user-group">No hay personas inscritas en esta sesión.</x-op.empty>
                    @else
                        <div class="table-responsive">
                            <table class="table align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Persona</th>
                                        <th>Vía</th>
                                        <th>Inscrita por</th>
                                        <th>Fecha</th>
                                        @if($this->sesionInscritos?->estado === 'celebrada')
                                            <th>Asistencia</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($this->inscritos as $fila)
                                    <tr>
                                        <td>
                                            @if($fila['persona']['visible'])
                                                <a href="{{ $fila['persona']['url'] }}" class="text-decoration-none">{{ $fila['persona']['nombre'] }}</a>
                                            @else
                                                <span class="fst-italic text-body-secondary">{{ $fila['persona']['nombre'] }}</span>
                                            @endif
                                        </td>
                                        <td class="small">{{ $fila['via']->label() }}</td>
                                        <td class="small text-body-secondary">{{ $fila['inscrita_por'] }}</td>
                                        <td class="small text-body-secondary">{{ $fila['fecha'] }}</td>
                                        @if($this->sesionInscritos?->estado === 'celebrada')
                                            <td>
                                                @if($fila['puede_registrar_asistencia'])
                                                    <label class="visually-hidden" for="asistencia-{{ $fila['id'] }}">Asistencia de {{ $fila['persona']['nombre'] }}</label>
                                                    <select id="asistencia-{{ $fila['id'] }}" class="form-select form-select-sm"
                                                            wire:change="registrarAsistencia({{ $fila['id'] }}, $event.target.value)">
                                                        <option value="" @selected($fila['asistencia'] === null)>Sin registrar</option>
                                                        @foreach(\Modules\Centro\Enums\AsistenciaSesion::cases() as $asistencia)
                                                            <option value="{{ $asistencia->value }}" @selected($fila['asistencia'] === $asistencia->value)>{{ $asistencia->etiqueta() }}</option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    {{ $fila['asistencia_etiqueta'] }}
                                                @endif
                                            </td>
                                        @endif
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm" wire:click="volverALista">Volver a las sesiones</button>
                </div>
                @endif

                {{-- Vista: formulario de sesión --}}
                @if($sesionesModo === 'formulario')
                <div class="modal-body">

                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label class="form-label" for="ses-fecha">Fecha <span class="text-danger">*</span></label>
                            <input id="ses-fecha" type="date"
                                   class="form-control @error('sesionFecha') is-invalid @enderror"
                                   wire:model="sesionFecha">
                            @error('sesionFecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="ses-inicio">Hora inicio <span class="text-danger">*</span></label>
                            <input id="ses-inicio" type="time"
                                   class="form-control @error('sesionHoraInicio') is-invalid @enderror"
                                   wire:model="sesionHoraInicio">
                            @error('sesionHoraInicio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="ses-fin">Hora fin</label>
                            <input id="ses-fin" type="time"
                                   class="form-control @error('sesionHoraFin') is-invalid @enderror"
                                   wire:model="sesionHoraFin">
                            @error('sesionHoraFin') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="ses-sala">Sala</label>
                            <select id="ses-sala"
                                    class="form-select @error('sesionSalaId') is-invalid @enderror"
                                    wire:model="sesionSalaId">
                                <option value="">Sin sala asignada</option>
                                @foreach($this->salasDelCentro as $sala)
                                    <option value="{{ $sala->id }}">
                                        {{ $sala->nombre }}{{ $sala->capacidad ? ' (cap. '.$sala->capacidad.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @if($this->salasDelCentro->isEmpty())
                                <div class="form-text">
                                    <a href="{{ route('supervision.configuracion') }}" class="text-decoration-none">
                                        Configura las salas del centro
                                    </a> para poder asignarlas a las sesiones.
                                </div>
                            @endif
                            @error('sesionSalaId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    @if($this->actividadParaSesiones?->modo_acceso !== 'libre')
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="ses-aforo">Aforo total (sobreescribe el de la actividad)</label>
                            <input id="ses-aforo" type="number" min="1"
                                   class="form-control @error('sesionAforoTotal') is-invalid @enderror"
                                   wire:model="sesionAforoTotal" placeholder="Hereda de la actividad">
                            @error('sesionAforoTotal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="ses-aforo-presc">Aforo prescripción</label>
                            <input id="ses-aforo-presc" type="number" min="0"
                                   class="form-control @error('sesionAforoPresc') is-invalid @enderror"
                                   wire:model="sesionAforoPresc" placeholder="Hereda de la actividad">
                            @error('sesionAforoPresc') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    @endif

                    <div class="mb-4">
                        <label class="form-label" for="ses-notas">Notas</label>
                        <textarea id="ses-notas" class="form-control @error('sesionNotas') is-invalid @enderror"
                                  wire:model="sesionNotas" rows="2" maxlength="1000"></textarea>
                        @error('sesionNotas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    {{-- Picker profesionales sesión --}}
                    @include('supervision::livewire.partials.picker-profesionales', [
                        'prefijo'        => 'ses',
                        'asignados'      => $this->sesionProfesionalesAsignados,
                        'paraSelector'   => $this->sesionProfesionalesParaSelector,
                        'buscarEnTodo'   => $sesionBuscarEnTodo,
                        'busqueda'       => $sesionBusquedaProfesional,
                        'agregarAction'  => 'agregarSesionProfesional',
                        'quitarAction'   => 'quitarSesionProfesional',
                        'toggleId'       => 'ses-buscar-todo',
                        'toggleModel'    => 'sesionBuscarEnTodo',
                        'busquedaModel'  => 'sesionBusquedaProfesional',
                        'errorKey'       => null,
                        'requerido'      => false,
                    ])

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                            wire:click="volverALista">Cancelar</button>
                    <button type="button" class="btn btn-primary btn-sm"
                            wire:click="guardarSesion" wire:loading.attr="disabled">
                        <span wire:loading wire:target="guardarSesion"
                              class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                        {{ $editandoSesionId ? 'Guardar cambios' : 'Crear sesión' }}
                    </button>
                </div>
                @endif

            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

</div>
