{{-- Tabla de pendientes. Variables: $filas, $titulo, $firma (pendientes de firma: días que quedan). La persona protegida que no se ve sale sin enlace. --}}
<div class="card">
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <caption class="visually-hidden">{{ $titulo }}</caption>
            <thead>
                <tr>
                    <th scope="col">Persona</th>
                    <th scope="col">Tipo</th>
                    <th scope="col">Propietario</th>
                    <th scope="col">Hoja</th>
                    <th scope="col">{{ $firma ? 'Quedan' : 'Subida' }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach($filas as $fila)
                    @php($c = $fila['consentimiento'])
                    <tr wire:key="pendiente-{{ $c->id }}">
                        <td>
                            @if($fila['persona']['visible'])
                                <a href="{{ route('ciudadania.ciudadano.ficha', $fila['persona']['id']) }}#ficha-consentimientos" wire:navigate>{{ $fila['persona']['nombre'] }}</a>
                            @else
                                <span class="text-body-secondary fst-italic">{{ $fila['persona']['nombre'] }}</span>
                            @endif
                        </td>
                        <td>
                            {{ $c->tipo->nombre }}
                            @if($c->version !== null && ! $c->version->validada)
                                <span class="badge text-bg-warning">Borrador</span>
                            @endif
                        </td>
                        <td class="small text-body-secondary">{{ $c->tipo->nombrePropietario() }}</td>
                        <td class="small font-monospace">{{ $c->codigo_hoja ? \App\Support\FolioGenerator::formatear($c->codigo_hoja) : '—' }}</td>
                        <td class="small text-nowrap">
                            @if($firma)
                                @php($dias = $c->pendiente_hasta ? (int) today()->diffInDays($c->pendiente_hasta, false) : null)
                                {{ $dias === null ? '—' : ($dias === 1 ? '1 día' : $dias.' días') }}
                            @else
                                {{ $c->updated_at->format('d/m/Y') }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
