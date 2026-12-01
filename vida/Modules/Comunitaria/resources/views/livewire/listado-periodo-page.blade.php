{{-- Listado de reuniones y sesiones comunitarias por periodo (paso 6.7) --}}
<div class="op-page">
    <header class="d-flex flex-wrap align-items-center gap-2 p-3 border-bottom">
        <h1 class="h5 fw-semibold mb-0">Reuniones y sesiones por periodo</h1>
    </header>

    <section class="p-3 border-bottom" aria-label="Filtros">
        <div class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small" for="desde">Desde</label>
                <input id="desde" type="date" class="form-control form-control-sm" wire:model.live="desde">
            </div>
            <div class="col-md-3">
                <label class="form-label small" for="hasta">Hasta</label>
                <input id="hasta" type="date" class="form-control form-control-sm" wire:model.live="hasta">
            </div>
            @if($this->centrosLegibles()->count() > 1)
                <div class="col-md-4">
                    <label class="form-label small" for="centro">Centro</label>
                    <select id="centro" class="form-select form-select-sm" wire:model.live="centroId">
                        <option value="">Todos</option>
                        @foreach($this->centrosLegibles() as $centro)
                            <option value="{{ $centro->id }}">{{ $centro->nombre }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
        </div>
    </section>

    <section class="p-3">
        @if($this->filas->isEmpty())
            <x-op.empty icono="calendar">No hay reuniones ni sesiones en el periodo.</x-op.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Reuniones y sesiones comunitarias del periodo</caption>
                    <thead class="table-light">
                        <tr>
                            <th>Fecha</th><th>Centro</th><th>Tipo</th><th>Con quién o actividad</th><th>Profesionales</th>
                            <th class="text-end">Horas</th><th class="text-end">Desplazamiento</th><th class="text-end">Asistentes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->filas as $fila)
                            <tr wire:key="f-{{ $fila['evento']->id }}">
                                <td class="text-nowrap">{{ $fila['evento']->fecha->format('d/m/Y') }} {{ substr($fila['evento']->hora_inicio, 0, 5) }}</td>
                                <td>{{ $fila['centro'] }}</td>
                                <td>{{ $fila['tipo'] }}</td>
                                <td>@if($fila['url'])<a href="{{ $fila['url'] }}" wire:navigate>{{ $fila['contexto'] }}</a>@else{{ $fila['contexto'] }}@endif</td>
                                <td class="small">{{ $fila['profesionales'] }}</td>
                                <td class="text-end text-nowrap">{{ $this->horas($fila['minutos']) }}</td>
                                <td class="text-end text-nowrap">{{ $this->horas($fila['minutos_desplazamiento']) }}</td>
                                <td class="text-end">{{ $fila['asistentes'] ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <td colspan="5">Total</td>
                            <td class="text-end text-nowrap">{{ $this->horas($this->filas->sum('minutos')) }}</td>
                            <td class="text-end text-nowrap">{{ $this->horas($this->filas->sum('minutos_desplazamiento')) }}</td>
                            <td class="text-end">{{ $this->filas->sum('asistentes') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </section>
</div>
