{{-- Semana del centro (diseño §3.1 A): filas = profesionales, columnas = días. Cada celda resume el día sin dibujar los huecos, que no caben (DS-2026-12-03-01); el clic abre el día de ese profesional en una ventana. Sin nombres de ciudadanos. --}}
@php
    use Carbon\CarbonImmutable;
@endphp
<div class="table-responsive">
    <table class="table table-sm align-middle mb-0" data-vista="semana">
        <thead>
            <tr>
                <th scope="col" class="op-agenda-fija small fw-semibold">Profesional</th>
                @foreach($agenda->dias as $dia)
                    @php
                        $d = CarbonImmutable::parse($dia);
                    @endphp
                    <th scope="col" class="small fw-semibold {{ $d->isToday() ? 'text-primary' : '' }}">
                        <button type="button" wire:click="verDia('{{ $dia }}')" class="btn btn-link btn-sm p-0 text-reset text-decoration-none text-capitalize">
                            {{ $d->locale('es')->isoFormat('ddd D') }}
                        </button>
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach($agenda->profesionales as $profesional)
                <tr wire:key="sem-prof-{{ $profesional->id }}">
                    <th scope="row" class="op-agenda-fija small fw-normal text-nowrap">
                        <button type="button" wire:click="verProfesional({{ $profesional->id }})" class="btn btn-link btn-sm p-0 text-start text-decoration-none">{{ $profesional->nombre }}</button>
                        <span class="d-block text-body-secondary">{{ $profesional->perfil }}</span>
                    </th>
                    @foreach($agenda->dias as $dia)
                        @php
                            $resumen = $profesional->resumen($dia);
                            $propuestos = $profesional->propuestos($dia, $resaltados);
                            $fechaLarga = CarbonImmutable::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM');
                        @endphp
                        <td>
                            <button type="button" wire:click="abrirDiaProfesional({{ $profesional->id }}, '{{ $dia }}')" class="btn btn-link btn-sm p-0 w-100 text-start text-reset text-decoration-none small" aria-label="{{ $profesional->nombre }}, {{ $fechaLarga }}: {{ $resumen->titulo }}. Ver su día">
                                <span class="d-block fw-semibold" data-contador="{{ $profesional->id }}-{{ $dia }}">{{ $resumen->titulo }}</span>
                                @if($resumen->ocupacion !== null)
                                    <span class="d-flex align-items-center gap-2">
                                        <span class="progress op-agenda-ocupacion flex-grow-1" role="progressbar" aria-label="Ocupación" aria-valuenow="{{ $resumen->ocupacion }}" aria-valuemin="0" aria-valuemax="100">
                                            <span class="progress-bar" style="width: {{ $resumen->ocupacion }}%"></span>
                                        </span>
                                        <span class="text-body-secondary text-nowrap">{{ $resumen->citas }} {{ $resumen->citas === 1 ? 'cita' : 'citas' }}</span>
                                    </span>
                                @endif
                                @if($resumen->primerLibre !== null)
                                    <span class="d-block text-body-secondary">Primer hueco {{ $resumen->primerLibre }}</span>
                                @endif
                                @if($propuestos > 0)
                                    <span class="badge text-bg-primary" data-propuestos="{{ $profesional->id }}-{{ $dia }}">{{ $propuestos }} {{ $propuestos === 1 ? 'propuesto' : 'propuestos' }}</span>
                                @endif
                                @if($resumen->detalle !== null)
                                    <span class="d-block text-body-secondary">{{ $resumen->detalle }}</span>
                                @endif
                            </button>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
