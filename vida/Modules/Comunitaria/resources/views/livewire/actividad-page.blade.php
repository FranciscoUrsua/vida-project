{{-- Actividad comunitaria: datos, sesiones y cierre (paso 6.5) --}}
@php
    $actividad = $this->actividad;
    $gestiona = $this->gestiona();
    $abierta = $actividad === null || in_array($actividad->estado->value, ['acordada', 'programada'], true);
@endphp
<div class="op-page">
    <header class="d-flex flex-wrap align-items-center gap-2 p-3 border-bottom">
        <a href="{{ route('comunitaria.inicio') }}" wire:navigate class="btn btn-link btn-sm px-0">
            <x-heroicon-o-arrow-left class="icon-16 me-1" aria-hidden="true"/>Comunitaria
        </a>
        <h1 class="h5 fw-semibold mb-0">{{ $actividad?->titulo ?? 'Nueva actividad comunitaria' }}</h1>
        @if($actividad)
            <span class="badge text-bg-light border">{{ $actividad->estado->label() }}</span>
            @if($gestiona && $abierta && ! $editando)
                <div class="ms-auto d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="$set('editando', true)">Editar datos</button>
                    <button type="button" class="btn btn-outline-primary btn-sm" wire:click="abrir('realizada')">Marcar realizada</button>
                    <button type="button" class="btn btn-outline-danger btn-sm" wire:click="abrir('cancelar_actividad')">Cancelar</button>
                    @if($actividad->estado->value === 'acordada' && $this->sesiones->isEmpty())
                        <button type="button" class="btn btn-outline-danger btn-sm" wire:click="borrar" wire:confirm="¿Borrar la actividad acordada?">Borrar</button>
                    @endif
                </div>
            @endif
        @endif
    </header>

    @if(session('aviso') || $aviso)
        <div class="alert alert-success m-3 mb-0" role="status">{{ session('aviso') ?? $aviso }}</div>
    @endif
    @error('form') <div class="alert alert-danger m-3 mb-0" role="alert">{{ $message }}</div> @enderror

    @if($editando)
        <form wire:submit="guardar">
            <section class="p-3 border-bottom">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="a-titulo">Título</label>
                        <input id="a-titulo" type="text" class="form-control" wire:model="form.titulo">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="a-tipo">Tipo</label>
                        <select id="a-tipo" class="form-select" wire:model="form.tipo_actividad">
                            @foreach($this->catalogo('tipo_actividad') as $clave => $etiqueta)
                                <option value="{{ $clave }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="a-tematica">Temática principal</label>
                        <select id="a-tematica" class="form-select" wire:model="form.tematica_principal">
                            <option value="">Elige…</option>
                            @foreach($this->catalogo('tematica') as $clave => $etiqueta)
                                <option value="{{ $clave }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset class="col-md-8">
                        <legend class="form-label">Otras temáticas</legend>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach($this->catalogo('tematica') as $clave => $etiqueta)
                                <div class="form-check">
                                    <input id="a-tem-{{ $clave }}" type="checkbox" class="form-check-input" value="{{ $clave }}" wire:model="form.tematicas_secundarias">
                                    <label class="form-check-label" for="a-tem-{{ $clave }}">{{ $etiqueta }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset class="col-12">
                        <legend class="form-label">Público objetivo</legend>
                        <div class="d-flex flex-wrap gap-3">
                            @foreach($this->catalogo('publico') as $clave => $etiqueta)
                                <div class="form-check">
                                    <input id="a-pub-{{ $clave }}" type="checkbox" class="form-check-input" value="{{ $clave }}" wire:model="form.publicos">
                                    <label class="form-check-label" for="a-pub-{{ $clave }}">{{ $etiqueta }}</label>
                                </div>
                            @endforeach
                        </div>
                    </fieldset>
                    <fieldset class="col-12">
                        <legend class="form-label">Organizada con</legend>
                        @forelse($this->vinculosCentro as $vinculo)
                            <div class="form-check">
                                <input id="a-vin-{{ $vinculo->id }}" type="checkbox" class="form-check-input" value="{{ $vinculo->id }}" wire:model="form.vinculo_ids">
                                <label class="form-check-label" for="a-vin-{{ $vinculo->id }}">{{ $vinculo->vinculable->nombre }}</label>
                            </div>
                        @empty
                            <p class="small text-body-secondary mb-0">El centro no tiene vínculos activos: créalos desde el directorio.</p>
                        @endforelse
                    </fieldset>
                    <div class="col-12">
                        <label class="form-label" for="a-descripcion">Descripción y objetivos</label>
                        <textarea id="a-descripcion" class="form-control" rows="3" wire:model="form.descripcion"></textarea>
                    </div>
                </div>
            </section>
            <div class="d-flex gap-2 p-3 border-bottom">
                <button type="submit" class="btn btn-primary">Guardar</button>
                @if($actividad)
                    <button type="button" class="btn btn-outline-secondary" wire:click="$set('editando', false)">Cancelar</button>
                @endif
            </div>
        </form>
    @elseif($actividad)
        <section class="p-3 border-bottom" aria-labelledby="datos-actividad">
            <h2 class="visually-hidden" id="datos-actividad">Datos</h2>
            @php $asistentes = $actividad->asistentes(); @endphp
            <dl class="row small mb-0">
                <dt class="col-sm-3">Tipo</dt><dd class="col-sm-9">{{ $this->catalogo('tipo_actividad')[$actividad->tipo_actividad] ?? $actividad->tipo_actividad }}</dd>
                <dt class="col-sm-3">Temática</dt><dd class="col-sm-9">{{ $this->catalogo('tematica')[$actividad->tematica_principal] ?? $actividad->tematica_principal }}</dd>
                <dt class="col-sm-3">Público</dt><dd class="col-sm-9">{{ collect($actividad->publicos())->map(fn ($p) => $this->catalogo('publico')[$p] ?? $p)->implode(', ') }}</dd>
                <dt class="col-sm-3">Organizada con</dt><dd class="col-sm-9">{{ $actividad->vinculos->map(fn ($v) => $v->vinculable->nombre)->implode(', ') }}</dd>
                @if($actividad->reunionOrigen)
                    <dt class="col-sm-3">Acordada en</dt><dd class="col-sm-9"><a href="{{ route('comunitaria.reunion', $actividad->reunionOrigen) }}" wire:navigate>reunión del {{ $actividad->reunionOrigen->evento->fecha->format('d/m/Y') }}</a></dd>
                @endif
                <dt class="col-sm-3">Duración total</dt><dd class="col-sm-9">{{ intdiv($actividad->duracionTotalMinutos(), 60) }} h {{ $actividad->duracionTotalMinutos() % 60 }} min</dd>
                <dt class="col-sm-3">Asistentes</dt><dd class="col-sm-9">{{ $asistentes['total'] }} ({{ $asistentes['hombres'] }} hombres, {{ $asistentes['mujeres'] }} mujeres, {{ $asistentes['otros'] }} otro / no consta)</dd>
                @if($actividad->valoracion)
                    <dt class="col-sm-3">Valoración</dt><dd class="col-sm-9">{{ $actividad->valoracion }}</dd>
                @endif
                @if($actividad->motivo_cancelacion)
                    <dt class="col-sm-3">Motivo de cancelación</dt><dd class="col-sm-9">{{ $actividad->motivo_cancelacion }}</dd>
                @endif
            </dl>
        </section>

        <section class="p-3" aria-labelledby="sesiones-heading">
            <div class="d-flex align-items-center gap-2 mb-2">
                <h2 class="h6 fw-semibold mb-0" id="sesiones-heading">Sesiones</h2>
                @if($gestiona && $abierta)
                    <button type="button" class="btn btn-primary btn-sm ms-auto" wire:click="abrir('nueva')">
                        <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>Añadir sesión
                    </button>
                @endif
            </div>
            @if($this->sesiones->isEmpty())
                <x-op.empty icono="calendar">Sin sesiones: la actividad está acordada y no ocupa agenda.</x-op.empty>
            @else
                <ul class="list-group">
                    @foreach($this->sesiones as $sesion)
                        @php $ev = $sesion->evento; @endphp
                        <li class="list-group-item" wire:key="s-{{ $sesion->id }}">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <span class="fw-semibold">{{ $ev->fecha->format('d/m/Y') }} {{ substr($ev->hora_inicio, 0, 5) }}–{{ substr($ev->hora_fin, 0, 5) }}</span>
                                <span class="badge text-bg-light border">{{ $sesion->estado->label() }}</span>
                                <span class="small text-body-secondary">{{ match ($ev->modalidad) { 'externa' => $ev->ubicacion_externa, 'en_linea' => 'En línea', default => 'En el centro' } }}</span>
                                <span class="small text-body-secondary">· {{ $ev->profesionales->map(fn ($p) => $p->nombreVisible())->implode(', ') }}</span>
                                @if($sesion->estado->value === 'realizada')
                                    <span class="small ms-1">Asistentes: {{ $sesion->totalAsistentes() }}</span>
                                @endif
                                <span class="ms-auto d-flex gap-2">
                                    @if($sesion->estado->value === 'programada' && $gestiona)
                                        <button type="button" class="btn btn-link btn-sm p-0" wire:click="abrir('editar', {{ $sesion->id }})">Cambiar</button>
                                        <button type="button" class="btn btn-link btn-sm p-0 text-danger" wire:click="abrir('cancelar', {{ $sesion->id }})">Cancelar</button>
                                    @endif
                                    @if($sesion->estado->value !== 'cancelada' && Gate::allows('cerrarSesion', [\Modules\Comunitaria\Models\ActividadComunitaria::class, $sesion]) && $this->empezada($sesion))
                                        <button type="button" class="btn btn-link btn-sm p-0" wire:click="abrir('cerrar', {{ $sesion->id }})">{{ $sesion->estado->value === 'realizada' ? 'Corregir recuento' : 'Cerrar con recuento' }}</button>
                                    @endif
                                </span>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif

    @if($modal)
        <div class="modal-backdrop fade show"></div>
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modal-actividad-titulo">
            <div @class(['modal-dialog modal-dialog-centered', 'modal-lg' => in_array($modal, ['nueva', 'editar'], true)])>
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-actividad-titulo">
                            {{ match ($modal) { 'nueva' => 'Nueva sesión', 'editar' => 'Cambiar sesión', 'cancelar' => 'Cancelar sesión', 'cerrar' => 'Recuento de asistentes', 'realizada' => 'Marcar realizada', 'cancelar_actividad' => 'Cancelar la actividad', default => '' } }}
                        </h2>
                        <button type="button" class="btn-close" wire:click="cerrarModal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @error('modal') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror
                        @if(in_array($modal, ['nueva', 'editar'], true))
                            @include('comunitaria::livewire.partials.form-evento', ['direccionDefecto' => $actividad?->vinculos->first()?->vinculable->direccion])
                        @elseif($modal === 'cerrar')
                            <p class="small text-body-secondary">Solo cuántas personas asistieron, sin identificar a nadie. Pueden ser 0.</p>
                            <div class="row g-3">
                                <div class="col-4">
                                    <label class="form-label" for="r-h">Hombres</label>
                                    <input id="r-h" type="number" min="0" class="form-control" wire:model.live="hombres">
                                </div>
                                <div class="col-4">
                                    <label class="form-label" for="r-m">Mujeres</label>
                                    <input id="r-m" type="number" min="0" class="form-control" wire:model.live="mujeres">
                                </div>
                                <div class="col-4">
                                    <label class="form-label" for="r-o">Otro / no consta</label>
                                    <input id="r-o" type="number" min="0" class="form-control" wire:model.live="otros">
                                </div>
                            </div>
                            <p class="fw-semibold mt-3 mb-0">Total: {{ (int) $hombres + (int) $mujeres + (int) $otros }}</p>
                        @else
                            <label class="form-label" for="m-texto">{{ $modal === 'realizada' ? 'Valoración u observaciones (opcional)' : 'Motivo' }}</label>
                            <textarea id="m-texto" class="form-control" rows="2" wire:model="texto"></textarea>
                        @endif
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" wire:click="cerrarModal">Volver</button>
                        @php $accion = match ($modal) { 'nueva', 'editar' => 'guardarSesion', 'cancelar' => 'cancelarSesion', 'cerrar' => 'cerrarSesion', 'realizada' => 'marcarRealizada', 'cancelar_actividad' => 'cancelarActividad', default => 'cerrarModal' }; @endphp
                        <button type="button" @class(['btn', 'btn-danger' => in_array($modal, ['cancelar', 'cancelar_actividad'], true), 'btn-primary' => ! in_array($modal, ['cancelar', 'cancelar_actividad'], true)]) wire:click="{{ $accion }}">Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
