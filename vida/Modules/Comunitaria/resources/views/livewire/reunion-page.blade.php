{{-- Reunión comunitaria: alta, edición, vista, cierre y cancelación (paso 6.4) --}}
@php
    use Modules\Comunitaria\Support\EnlaceComunitario;

    $vinculo = $this->vinculo;
    $reunion = $this->reunion;
    $evento = $reunion?->evento;
@endphp
<div class="op-page">
    <header class="d-flex flex-wrap align-items-center gap-2 p-3 border-bottom">
        <a href="{{ EnlaceComunitario::deElemento($vinculo->vinculable) }}" wire:navigate class="btn btn-link btn-sm px-0">
            <x-heroicon-o-arrow-left class="icon-16 me-1" aria-hidden="true"/>{{ $vinculo->vinculable->nombre }}
        </a>
        <h1 class="h5 fw-semibold mb-0">{{ $reunion ? 'Reunión comunitaria' : 'Nueva reunión comunitaria' }}</h1>
        @if($evento)
            <span class="badge text-bg-light border">{{ match ($evento->estado) { 'celebrado' => 'Celebrada', 'cancelado' => 'Cancelada', default => 'Programada' } }}</span>
            @if(! $editando && $evento->estado === 'programado')
                @can('update', $reunion)
                    <button type="button" class="btn btn-outline-primary btn-sm ms-auto" wire:click="$set('editando', true)">Cambiar</button>
                @endcan
            @endif
        @endif
    </header>

    @if(session('aviso') || $aviso)
        <div class="alert alert-success m-3 mb-0" role="status">{{ session('aviso') ?? $aviso }}</div>
    @endif

    @if($editando)
        <form wire:submit="guardar">
            <section class="p-3 border-bottom">
                @include('comunitaria::livewire.partials.form-evento', ['direccionDefecto' => $vinculo->vinculable->direccion])
            </section>
            <section class="p-3 border-bottom" aria-labelledby="preparacion-heading">
                <h2 class="h6 fw-semibold mb-2" id="preparacion-heading">Preparación</h2>
                <div class="alert alert-info small" role="note">Lo ven todos los profesionales del centro. No escribas datos de ciudadanos.</div>
                <div class="mb-3">
                    <label class="form-label" for="prep-objetivos">Objetivos</label>
                    <textarea id="prep-objetivos" class="form-control" rows="3" wire:model="objetivos"></textarea>
                </div>
                <div>
                    <label class="form-label" for="prep-orden">Orden del día</label>
                    <textarea id="prep-orden" class="form-control" rows="4" wire:model="ordenDelDia"></textarea>
                </div>
            </section>
            <div class="d-flex gap-2 p-3 border-bottom">
                <button type="button" class="btn btn-outline-primary" wire:click="previsualizar">Ver citas afectadas</button>
                <button type="submit" class="btn btn-primary">{{ $reunion ? 'Guardar cambios' : 'Programar reunión' }}</button>
                @if($reunion)
                    <button type="button" class="btn btn-outline-secondary" wire:click="$set('editando', false)">Cancelar</button>
                @endif
            </div>
        </form>
    @elseif($evento)
        <section class="p-3 border-bottom" aria-labelledby="datos-reunion">
            <h2 class="visually-hidden" id="datos-reunion">Datos de la reunión</h2>
            <dl class="row small mb-0">
                <dt class="col-sm-3">Fecha y hora</dt><dd class="col-sm-9">{{ $evento->fecha->format('d/m/Y') }}, de {{ substr($evento->hora_inicio, 0, 5) }} a {{ substr($evento->hora_fin, 0, 5) }}</dd>
                <dt class="col-sm-3">Lugar</dt>
                <dd class="col-sm-9">
                    {{ match ($evento->modalidad) { 'externa' => 'Externa · '.$evento->ubicacion_externa, 'en_linea' => 'En línea', default => 'En el centro'.($evento->espacio ? ' · '.$evento->espacio->nombre : '') } }}
                    @if($evento->desplazamiento_ida_min || $evento->desplazamiento_vuelta_min)
                        <span class="text-body-secondary">(desplazamiento {{ $evento->desplazamiento_ida_min }} + {{ $evento->desplazamiento_vuelta_min }} min)</span>
                    @endif
                </dd>
                <dt class="col-sm-3">Convocados</dt><dd class="col-sm-9">{{ $evento->profesionales->map(fn ($p) => $p->nombreVisible())->implode(', ') }}</dd>
                <dt class="col-sm-3">Objetivos</dt><dd class="col-sm-9 text-break">{!! $reunion->objetivos !== null ? nl2br(e($reunion->objetivos)) : '—' !!}</dd>
                <dt class="col-sm-3">Orden del día</dt><dd class="col-sm-9 text-break">{!! $reunion->orden_del_dia !== null ? nl2br(e($reunion->orden_del_dia)) : '—' !!}</dd>
                @if($reunion->motivo_cancelacion)
                    <dt class="col-sm-3">Motivo de cancelación</dt><dd class="col-sm-9">{{ $reunion->motivo_cancelacion }}</dd>
                @endif
                @if($reunion->cerrada_en)
                    <dt class="col-sm-3">Cerrada</dt><dd class="col-sm-9">{{ $reunion->cerradaPor?->nombreVisible() }}, {{ $reunion->cerrada_en->format('d/m/Y H:i') }}</dd>
                @endif
            </dl>
        </section>

        @if($evento->estado !== 'cancelado')
            @can('cerrar', $reunion)
                @if($this->empezada())
                    <form wire:submit="cerrarReunion">
                        <section class="p-3 border-bottom" aria-labelledby="cierre-heading">
                            <h2 class="h6 fw-semibold mb-2" id="cierre-heading">{{ $reunion->cerrada_en ? 'Notas, acuerdos y acta' : 'Marcar como celebrada' }}</h2>
                            @error('cierre') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror
                            <div class="alert alert-info small" role="note">Lo ven todos los profesionales del centro. No escribas datos de ciudadanos: la coordinación sobre una persona va a su Historia Social.</div>
                            <div class="mb-3">
                                <label class="form-label" for="cierre-notas">Notas</label>
                                <textarea id="cierre-notas" class="form-control" rows="3" wire:model="notas"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="cierre-acuerdos">Acuerdos</label>
                                <textarea id="cierre-acuerdos" class="form-control" rows="3" wire:model="acuerdos"></textarea>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="cierre-acta">Acta</label>
                                <textarea id="cierre-acta" class="form-control" rows="6" wire:model="acta"></textarea>
                            </div>
                            <fieldset>
                                <legend class="form-label">Contactos asistentes</legend>
                                @foreach($vinculo->vinculable->contactosActivos as $contacto)
                                    <div class="form-check">
                                        <input id="asist-{{ $contacto->id }}" type="checkbox" class="form-check-input" value="{{ $contacto->id }}" wire:model="contactoIds">
                                        <label class="form-check-label" for="asist-{{ $contacto->id }}">{{ $contacto->nombreCompleto() }}</label>
                                    </div>
                                @endforeach
                            </fieldset>
                            <button type="submit" class="btn btn-primary mt-3">{{ $reunion->cerrada_en ? 'Guardar corrección' : 'Marcar celebrada' }}</button>
                        </section>
                    </form>
                @endif
            @else
                @if($reunion->cerrada_en)
                    <section class="p-3 border-bottom">
                        <h2 class="h6 fw-semibold">Notas</h2>
                        <p class="small">{{ $reunion->notas ?? '—' }}</p>
                        <h2 class="h6 fw-semibold">Acuerdos</h2>
                        <p class="small">{{ $reunion->acuerdos ?? '—' }}</p>
                        <h2 class="h6 fw-semibold">Acta</h2>
                        <p class="small mb-0 text-break">{!! $reunion->acta !== null ? nl2br(e($reunion->acta)) : '—' !!}</p>
                    </section>
                @endif
            @endcan

            @if($reunion->cerrada_en && Gate::allows('create', [\Modules\Comunitaria\Models\ActividadComunitaria::class, $vinculo->centro]))
                <div class="p-3 border-bottom">
                    <a href="{{ route('comunitaria.actividad.nueva', ['vinculo' => $vinculo->id, 'reunion' => $reunion->id]) }}" wire:navigate class="btn btn-outline-primary btn-sm">Crear una actividad acordada en esta reunión</a>
                </div>
            @endif

            @if($evento->estado === 'programado')
                @can('cancelar', $reunion)
                    <form wire:submit="cancelar" class="p-3">
                        <h2 class="h6 fw-semibold mb-2">Cancelar la reunión</h2>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8">
                                <label class="form-label" for="motivo">Motivo</label>
                                <input id="motivo" type="text" class="form-control @error('motivo') is-invalid @enderror" wire:model="motivo">
                                @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-outline-danger w-100" wire:confirm="Se liberará la agenda de los convocados y se les avisará. ¿Cancelar la reunión?">Cancelar la reunión</button>
                            </div>
                        </div>
                    </form>
                @endcan
            @endif
        @endif
    @endif
</div>
