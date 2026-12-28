{{-- Citas canceladas por ausencia, con reasignar y descartar. Espera $citas. --}}
<div class="table-responsive">
    <table class="table table-hover align-middle mb-0 small">
        <thead class="table-light">
            <tr>
                <th>Hora</th>
                <th>Ciudadano/a</th>
                <th>Tipo</th>
                <th>Estado</th>
                <th class="text-end">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @foreach($citas as $cita)
            @php
                $reasignada = $cita->reasignacion !== null;
                $descartada = str_contains($cita->motivo_cancelacion ?? '', 'descartada');
            @endphp
            <tr>
                <td class="fw-medium">{{ substr($cita->hora_inicio, 0, 5) }}</td>
                <td>{{ \App\Services\PresentacionPersona::nombreEnAgenda($cita->ciudadano, auth()->user()) }}</td>
                <td class="text-body-secondary">{{ $cita->tipoSlot?->nombre ?? '—' }}</td>
                <td>
                    @if($reasignada)
                        <span class="badge bg-success-subtle text-success-emphasis">Reasignada</span>
                    @elseif($descartada)
                        <span class="badge bg-secondary-subtle text-secondary-emphasis">Descartada</span>
                    @else
                        <span class="badge bg-warning-subtle text-warning-emphasis">Pendiente</span>
                    @endif
                </td>
                <td class="text-end">
                    @if(! $reasignada && ! $descartada)
                    <button type="button"
                            class="btn btn-primary btn-sm me-2"
                            wire:click="abrirReasignacion({{ $cita->id }})">
                        Reasignar
                    </button>
                    <button type="button"
                            class="btn btn-outline-secondary btn-sm"
                            wire:click="descartar({{ $cita->id }})"
                            wire:confirm="¿Descartar esta cita sin reasignarla?">
                        Descartar
                    </button>
                    @endif
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
