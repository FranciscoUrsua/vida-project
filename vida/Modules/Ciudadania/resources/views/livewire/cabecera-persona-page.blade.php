{{--
    Cabecera de la persona (Ciudadania\Http\Livewire\CabeceraPersonaPage), C1–C8.
    Los datos llegan ya decididos en un DTO (CabeceraPersonaDatos): de un menor no trae sus datos.
    Persona protegida que no se puede ver: vista enmascarada con «Solicitar acceso» (RN-18).
--}}
<div class="op-page">
@if($protegida)
    {{-- ===== Vista enmascarada (C8) ===== --}}
    <div class="px-3 py-4">
        <div class="card card-body">
            <h1 class="h5 fw-semibold d-flex align-items-center gap-2 mb-2">
                <x-heroicon-o-shield-exclamation class="icon-20 text-protected-emphasis" aria-hidden="true"/>
                Persona con protección especial
                @if($iniciales !== '')
                    <span class="text-body-secondary fw-normal">· {{ $iniciales }}</span>
                @endif
            </h1>
            <p class="text-body-secondary mb-3">
                Esta persona pertenece a un colectivo especialmente protegido. Para ver sus datos necesitas la aprobación de un responsable de su unidad.
            </p>
            @if($solicitudEnviada)
                <div class="alert alert-success py-2 small mb-0" role="status">Solicitud enviada. Te avisaremos cuando se resuelva.</div>
            @else
                <div>
                    <button type="button" wire:click="abrirModalSolicitud" class="btn btn-outline-protected btn-sm">Solicitar acceso</button>
                </div>
            @endif
        </div>
    </div>

    @if($modalSolicitud)
    <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modal-solicitud-titulo" wire:click.self="cerrarModalSolicitud">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h2 id="modal-solicitud-titulo" class="modal-title fs-6">Solicitar acceso a una persona protegida{{ $iniciales !== '' ? ' ('.$iniciales.')' : '' }}</h2>
                    <button wire:click="cerrarModalSolicitud" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <label for="cabecera-justificacion" class="form-label small fw-semibold">
                        Justificación <span class="fw-normal text-body-secondary">(mínimo 20 caracteres)</span>
                    </label>
                    <textarea id="cabecera-justificacion" wire:model="justificacion" rows="4"
                              class="form-control form-control-sm @error('justificacion') is-invalid @enderror"
                              placeholder="Describe el motivo asistencial que justifica el acceso…"></textarea>
                    @error('justificacion')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="modal-footer">
                    <button wire:click="cerrarModalSolicitud" type="button" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                    <button wire:click="solicitarAcceso" type="button" class="btn btn-primary btn-sm">Enviar solicitud</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

@else
    @php $d = $this->datos; @endphp

    {{-- ===== Encabezado ===== --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 px-3 py-3 border-bottom bg-body">
        <div class="d-flex align-items-center gap-3">
            <x-avatar :nombre="$d->nombre" />
            <div>
                <h1 class="h4 fw-bold mb-0">{{ $d->nombre }}</h1>
                @if(! $d->esMenor)
                    <div class="small text-body-secondary">
                        @if($d->fechaNacimiento)
                            {{ $d->fechaNacimiento }} · {{ $d->edad }} años
                        @else
                            Sin fecha de nacimiento
                        @endif
                    </div>
                @endif
            </div>
        </div>
        @if($d->colectivos !== [])
            <ul class="list-inline mb-0" aria-label="Colectivos">
                @foreach($d->colectivos as $colectivo)
                    <li class="list-inline-item"><span class="badge rounded-pill text-bg-light border">{{ $colectivo }}</span></li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="px-3 py-3">

        {{-- ===== Identificación y contacto (adulto) / Padre, madre o tutor (menor) ===== --}}
        <section class="card card-body mb-3" aria-labelledby="titulo-identificacion">
            @if(! $d->esMenor)
                <h2 id="titulo-identificacion" class="h6 fw-semibold mb-3">Identificación y contacto</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-3 text-body-secondary fw-normal">Documento</dt>
                    <dd class="col-sm-3">
                        @if($d->documento)
                            <span class="font-monospace">{{ $d->documento }}</span>
                            @if($d->documentoVerificado)
                                <span class="badge bg-success-subtle text-success-emphasis">Verificado</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis">Sin verificar</span>
                            @endif
                        @else
                            <span class="text-body-secondary">Sin documento registrado</span>
                        @endif
                    </dd>
                    <dt class="col-sm-3 text-body-secondary fw-normal">Teléfono</dt>
                    <dd class="col-sm-3">{!! $d->telefono ? e($d->telefono) : '<span class="text-body-secondary">Sin teléfono</span>' !!}</dd>

                    <dt class="col-sm-3 text-body-secondary fw-normal">Dirección</dt>
                    <dd class="col-sm-3">
                        @if($d->direccion)
                            {{ $d->direccion }}
                            @if($d->direccionVerificada)
                                <span class="badge bg-success-subtle text-success-emphasis">Verificada</span>
                            @else
                                <span class="badge bg-warning-subtle text-warning-emphasis">Sin verificar</span>
                            @endif
                        @else
                            <span class="text-body-secondary">Sin dirección</span>
                        @endif
                    </dd>
                    <dt class="col-sm-3 text-body-secondary fw-normal">Correo</dt>
                    <dd class="col-sm-3">{!! $d->email ? e($d->email) : '<span class="text-body-secondary">Sin correo</span>' !!}</dd>

                    <dt class="col-sm-3 text-body-secondary fw-normal">Representante legal</dt>
                    <dd class="col-sm-9 mb-0">
                        @forelse($d->representantes as $rep)
                            <div>
                                @if($rep['visible'])
                                    {{ $rep['nombre'] }} <span class="text-body-secondary">· {{ $rep['relacion'] }}</span>
                                @else
                                    <span class="text-body-secondary">Representante con protección especial</span>
                                @endif
                            </div>
                        @empty
                            <span class="text-body-secondary">Sin representante legal</span>
                        @endforelse
                    </dd>
                </dl>
            @else
                <h2 id="titulo-identificacion" class="h6 fw-semibold mb-3">Padre, madre o tutor</h2>
                @forelse($d->representantes as $rep)
                    <div @class(['small', 'border-top pt-2 mt-2' => ! $loop->first])>
                        @if($rep['visible'])
                            <p class="fw-semibold mb-1">{{ $rep['nombre'] }} <span class="fw-normal text-body-secondary">· {{ $rep['relacion'] }}</span></p>
                            <dl class="row mb-0">
                                <dt class="col-sm-3 text-body-secondary fw-normal">Documento</dt>
                                <dd class="col-sm-3">
                                    @if($rep['documento'])
                                        <span class="font-monospace">{{ $rep['documento'] }}</span>
                                        @if($rep['documentoVerificado'])
                                            <span class="badge bg-success-subtle text-success-emphasis">Verificado</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Sin verificar</span>
                                        @endif
                                    @else
                                        <span class="text-body-secondary">Sin documento registrado</span>
                                    @endif
                                </dd>
                                <dt class="col-sm-3 text-body-secondary fw-normal">Teléfono</dt>
                                <dd class="col-sm-3">{!! $rep['telefono'] ? e($rep['telefono']) : '<span class="text-body-secondary">Sin teléfono</span>' !!}</dd>
                                <dt class="col-sm-3 text-body-secondary fw-normal">Dirección</dt>
                                <dd class="col-sm-3">
                                    @if($rep['direccion'])
                                        {{ $rep['direccion'] }}
                                        @if($rep['direccionVerificada'])
                                            <span class="badge bg-success-subtle text-success-emphasis">Verificada</span>
                                        @else
                                            <span class="badge bg-warning-subtle text-warning-emphasis">Sin verificar</span>
                                        @endif
                                    @else
                                        <span class="text-body-secondary">Sin dirección</span>
                                    @endif
                                </dd>
                                <dt class="col-sm-3 text-body-secondary fw-normal">Correo</dt>
                                <dd class="col-sm-3 mb-0">{!! $rep['email'] ? e($rep['email']) : '<span class="text-body-secondary">Sin correo</span>' !!}</dd>
                            </dl>
                        @else
                            <p class="text-body-secondary mb-0">Representante con protección especial</p>
                        @endif
                    </div>
                @empty
                    <p class="small text-body-secondary mb-0">Sin padre, madre o tutor registrado</p>
                @endforelse
            @endif
        </section>

        {{-- ===== Tres tarjetas ===== --}}
        <div class="row g-3 mb-3">
            <div class="col-lg-4">
                <section class="card card-body h-100" aria-labelledby="titulo-centros">
                    <h2 id="titulo-centros" class="h6 fw-semibold mb-2">Centros</h2>
                    <dl class="small mb-0">
                        <dt class="text-body-secondary fw-normal">Centro asignado</dt>
                        <dd>
                            @forelse($d->centrosAsignados as $asignado)
                                <div>{{ $asignado['centro'] }} @if($asignado['tipo'])<span class="text-body-secondary">· {{ $asignado['tipo'] }}</span>@endif</div>
                            @empty
                                <span class="text-body-secondary">Sin centro asignado</span>
                            @endforelse
                        </dd>
                        <dt class="text-body-secondary fw-normal">Inscrita en</dt>
                        <dd>{!! $d->inscripciones !== [] ? e(implode(' · ', $d->inscripciones)) : '<span class="text-body-secondary">Sin inscripciones</span>' !!}</dd>
                        <dt class="text-body-secondary fw-normal">Profesional de referencia</dt>
                        <dd class="mb-0">
                            @if($d->referencia)
                                {{ $d->referencia['nombre'] }}@if($d->referencia['puesto'])<span class="text-body-secondary"> · {{ $d->referencia['puesto'] }}</span>@endif
                            @else
                                <span class="text-body-secondary">Sin profesional de referencia</span>
                            @endif
                        </dd>
                    </dl>
                </section>
            </div>
            <div class="col-lg-4">
                <section class="card card-body h-100" aria-labelledby="titulo-historia">
                    <h2 id="titulo-historia" class="h6 fw-semibold mb-2">Historia Social y planes</h2>
                    <dl class="small mb-0">
                        <dt class="text-body-secondary fw-normal">Historia Social</dt>
                        <dd>{{ $d->historia['estado'] ?? 'Sin Historia Social' }}</dd>
                        <dt class="text-body-secondary fw-normal">Planes vigentes</dt>
                        <dd class="mb-0">{!! $d->planes !== [] ? e(collect($d->planes)->pluck('tipo')->implode(' · ')) : '<span class="text-body-secondary">Sin planes vigentes</span>' !!}</dd>
                    </dl>
                </section>
            </div>
            <div class="col-lg-4">
                <section class="card card-body h-100" aria-labelledby="titulo-cita">
                    <h2 id="titulo-cita" class="h6 fw-semibold mb-2">Próxima cita</h2>
                    @if($d->proximaCita)
                        <p class="small mb-1 fw-semibold">{{ $d->proximaCita['fecha'] }} · {{ $d->proximaCita['hora'] }}</p>
                        <p class="small mb-1">{{ $d->proximaCita['centro'] }}</p>
                        <p class="small mb-0">{{ $d->proximaCita['profesional'] }}@if($d->proximaCita['puesto'])<span class="text-body-secondary"> · {{ $d->proximaCita['puesto'] }}</span>@endif</p>
                    @else
                        <p class="small text-body-secondary mb-0">Sin citas programadas</p>
                    @endif
                </section>
            </div>
        </div>

        {{-- ===== Botones (C6): solo los que el usuario puede usar ===== --}}
        <nav class="d-flex flex-wrap gap-2" aria-label="Ir a">
            @if($d->urlFicha)
                <a href="{{ $d->urlFicha }}" wire:navigate class="btn btn-outline-secondary btn-sm">Ficha de datos</a>
            @endif
            @if($d->historia['url'] ?? null)
                <a href="{{ $d->historia['url'] }}" wire:navigate class="btn btn-outline-secondary btn-sm">Historia Social</a>
            @endif
            @foreach($d->planes as $plan)
                @if($plan['url'])
                    <a href="{{ $plan['url'] }}" wire:navigate class="btn btn-outline-secondary btn-sm" wire:key="plan-{{ $loop->index }}">Plan {{ $plan['tipo'] }}</a>
                @endif
            @endforeach
            @if($d->urlCita)
                <a href="{{ $d->urlCita }}" wire:navigate class="btn btn-primary btn-sm ms-auto d-inline-flex align-items-center gap-1">
                    <x-heroicon-o-calendar-days class="icon-14" aria-hidden="true"/>
                    Dar cita
                </a>
            @endif
        </nav>
    </div>
@endif
</div>
