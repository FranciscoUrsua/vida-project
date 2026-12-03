<div class="op-page">

    {{-- Toolbar --}}
    <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom flex-wrap">
        <div class="fw-semibold">
            {{ ucfirst(\Carbon\Carbon::create($this->cuadrante?->anyo ?? now()->year, $this->cuadrante?->mes ?? now()->month, 1)->translatedFormat('F Y')) }}
        </div>
        @if($this->cuadrante)
            <span class="badge {{ $this->cuadrante->estado->tono()->clasesSuave() }}">{{ $this->cuadrante->estado->label() }}</span>
        @endif

        {{-- Selector de vista --}}
        <div class="btn-group btn-group-sm ms-2" role="group" aria-label="Vista">
            <button type="button"
                    class="btn {{ $vistaActiva === 'semana' ? 'btn-primary' : 'btn-outline-secondary' }}"
                    wire:click="$set('vistaActiva', 'semana')">
                Semana
            </button>
            <button type="button"
                    class="btn {{ $vistaActiva === 'mes' ? 'btn-primary' : 'btn-outline-secondary' }}"
                    wire:click="$set('vistaActiva', 'mes')">
                Mes
            </button>
        </div>

        <div class="ms-auto d-flex gap-2">
            @if($this->modoManual && $this->cuadrante?->estado->value === 'borrador')
                <button type="button" class="btn btn-outline-secondary btn-sm"
                        wire:click="regenerar"
                        wire:confirm="¿Regenerar el borrador? Se eliminarán las líneas actuales y se recalcularán desde los perfiles horarios.">
                    <x-heroicon-o-arrow-path class="icon-16 me-1" aria-hidden="true"/>
                    Regenerar
                </button>
                <button type="button" class="btn btn-primary btn-sm"
                        wire:click="publicar"
                        wire:confirm="¿Publicar el cuadrante? Se materializarán los slots y los profesionales podrán ver su agenda.">
                    <x-heroicon-o-check-circle class="icon-16 me-1" aria-hidden="true"/>
                    Publicar cuadrante
                </button>
            @endif
        </div>
    </div>

    {{-- Error de publicación --}}
    @if($errorPublicacion)
    <div class="alert alert-danger mx-3 mt-3 mb-0 d-flex align-items-center gap-2 py-2" role="alert">
        <x-heroicon-o-exclamation-circle class="icon-16 flex-shrink-0" aria-hidden="true"/>
        {{ $errorPublicacion }}
    </div>
    @endif

    {{-- Publicado sin huecos: horario, tipos de slot o perfiles --}}
    @if($avisoPublicacion)
    <div class="alert alert-warning mx-3 mt-3 mb-0 d-flex align-items-start gap-2 py-2" role="alert">
        <x-heroicon-o-exclamation-triangle class="icon-16 flex-shrink-0 mt-1" aria-hidden="true"/>
        <span>{{ $avisoPublicacion }}</span>
    </div>
    @endif

    @if($avisoIncorporacion)
    <div class="alert alert-info mx-3 mt-3 mb-0 py-2" role="status">{{ $avisoIncorporacion }}</div>
    @endif

    {{-- Sin cuadrante --}}
    @if(! $this->cuadrante)
    <x-op.empty icono="calendar-days">No hay cuadrante para este mes. Genera uno desde la configuración.</x-op.empty>
    @else

    {{-- Grid del cuadrante --}}
    <div class="p-3 overflow-auto">
        @php
            $hoy = now()->toDateString();
        @endphp
        <table class="table table-bordered table-sm align-middle text-nowrap mb-0">
            <thead class="table-light">
                <tr>
                    <th class="fw-semibold">Profesional</th>
                    @foreach($this->diasEnVista as $dia)
                    <th class="text-center small {{ $dia->toDateString() === $hoy ? 'table-primary' : '' }}">
                        {{ $dia->translatedFormat('D') }}<br>
                        <span class="fw-bold">{{ $dia->format('d/m') }}</span>
                    </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse($this->profesionales as $prof)
                <tr>
                    <td class="fw-medium small">
                        {{ $prof->profesional?->nombre_completo ?? $prof->email }}
                        @if(in_array($prof->id, $this->sinLineas, true))
                        <button type="button" class="btn btn-outline-primary btn-sm d-block mt-1"
                                wire:click="anadirAlCuadrante({{ $prof->id }})">
                            Añadir al cuadrante publicado
                        </button>
                        @endif
                    </td>
                    @foreach($this->diasEnVista as $dia)
                    @php
                        $linea = $this->lineasIndexadas[$prof->id . '_' . $dia->toDateString()] ?? null;
                    @endphp
                    <td class="{{ $dia->toDateString() === $hoy ? 'bg-primary-subtle bg-opacity-10' : '' }}">
                        @if($linea === null)
                            <span class="text-body-tertiary small">—</span>
                        @elseif($linea->anulada)
                            <span class="badge bg-danger-subtle text-danger-emphasis w-100 text-center">
                                <x-heroicon-s-x-circle class="icon-12 me-1" aria-hidden="true"/>
                                Ausencia
                            </span>
                        @else
                            @foreach($linea->franjas as $franja)
                            <span class="badge {{ \Modules\Agenda\Support\Ui\Tonos::tipoFranja($franja['tipo'] ?? '')?->clasesSuave() ?? 'bg-light text-body-secondary' }} d-block mb-1 text-start">
                                {{ substr($franja['inicio'], 0, 5) }}–{{ substr($franja['fin'], 0, 5) }}
                            </span>
                            @endforeach
                        @endif
                    </td>
                    @endforeach
                </tr>
                @empty
                <tr>
                    <td colspan="{{ count($this->diasEnVista) + 1 }}" class="text-center text-body-secondary small py-4">
                        Sin profesionales con perfil horario activo este mes.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Leyenda --}}
    <div class="px-3 pb-3 d-flex flex-wrap gap-3">
        <span class="badge bg-primary-subtle text-primary-emphasis">Atención ciudadana</span>
        <span class="badge bg-success-subtle text-success-emphasis">Actividad colectiva</span>
        <span class="badge bg-secondary-subtle text-secondary-emphasis">Reserva imprevistos</span>
        <span class="badge bg-danger-subtle text-danger-emphasis">Ausencia</span>
    </div>

    {{-- Ajustes de la supervisión sobre la rejilla de citas (DS-2026-12-03-07) --}}
    @if($this->puedeAjustar)
    <div class="card mx-3 mb-3">
        <div class="card-header fw-semibold">Ajustes del cuadrante</div>
        <div class="card-body">
            <p class="small text-body-secondary mb-3">
                El sistema da toda la jornada en huecos de cita. Aquí cambias, para un profesional y los días que elijas de este mes, una hora por otro tipo de slot (descanso, trabajo propio…). Se aplica desde mañana; las citas ya dadas se quedan y se te listan para reprogramarlas.
            </p>

            @if($errorAjuste)
            <div class="alert alert-danger py-2" role="alert">{{ $errorAjuste }}</div>
            @endif
            @if($conflictosAjuste !== [])
            <div class="alert alert-warning py-2" role="alert">
                Ajuste guardado, salvo los días con cita en esa hora. Reprograma estas citas para que se aplique: {{ implode(', ', $conflictosAjuste) }}.
            </div>
            @endif

            <form wire:submit="anadirAjuste" class="row g-2 align-items-end mb-3">
                <div class="col-md-3">
                    <label for="ajuste-profesional" class="form-label small">Profesional</label>
                    <select id="ajuste-profesional" class="form-select form-select-sm" wire:model="ajusteUsuarioId">
                        <option value="">Elige…</option>
                        @foreach($this->profesionales as $prof)
                        <option value="{{ $prof->id }}">{{ $prof->profesional?->nombre_completo ?? $prof->email }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="ajuste-tipo" class="form-label small">Tipo de slot</label>
                    <select id="ajuste-tipo" class="form-select form-select-sm" wire:model="ajusteTipoSlotId">
                        <option value="">Elige…</option>
                        @foreach($this->tiposSlotAjuste as $tipo)
                        <option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <span class="form-label small d-block">Días</span>
                    @foreach([1 => 'L', 2 => 'M', 3 => 'X', 4 => 'J', 5 => 'V', 6 => 'S', 7 => 'D'] as $num => $letra)
                    <div class="form-check form-check-inline me-1">
                        <input class="form-check-input" type="checkbox" id="ajuste-dia-{{ $num }}" value="{{ $num }}" wire:model="ajusteDias">
                        <label class="form-check-label small" for="ajuste-dia-{{ $num }}">{{ $letra }}</label>
                    </div>
                    @endforeach
                </div>
                <div class="col-md-1">
                    <label for="ajuste-hora" class="form-label small">Hora</label>
                    <input id="ajuste-hora" type="time" step="300" class="form-control form-control-sm" wire:model="ajusteHora">
                </div>
                <div class="col-md-1">
                    <label for="ajuste-duracion" class="form-label small">Minutos</label>
                    <input id="ajuste-duracion" type="number" min="5" max="480" step="5" class="form-control form-control-sm" wire:model="ajusteDuracion">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary btn-sm w-100">Añadir ajuste</button>
                </div>
            </form>

            @if($this->ajustes->isEmpty())
            <p class="small text-body-secondary mb-0">Sin ajustes este mes.</p>
            @else
            <table class="table table-sm align-middle mb-0">
                <thead>
                    <tr><th>Profesional</th><th>Tipo de slot</th><th>Días y hora</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach($this->ajustes as $ajuste)
                    <tr wire:key="ajuste-{{ $ajuste->id }}">
                        <td class="small">{{ $ajuste->usuario?->profesional?->nombre_completo ?? $ajuste->usuario?->email }}</td>
                        <td class="small">{{ $ajuste->tipoSlot?->nombre }}</td>
                        <td class="small">{{ $ajuste->resumen() }}</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-outline-danger btn-sm"
                                    wire:click="quitarAjuste({{ $ajuste->id }})"
                                    wire:confirm="¿Quitar el ajuste? Desde mañana vuelven los huecos de cita en esa hora.">
                                Quitar
                            </button>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>
    @endif

    @endif

</div>
