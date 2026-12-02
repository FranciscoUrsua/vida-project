{{-- Semana del centro (diseño §3.1 A): filas = profesionales, columnas = días; cada celda, una tira de la jornada con los bloques proporcionales a su duración. Sin nombres de ciudadanos. --}}
@php
    use Carbon\CarbonImmutable;
    use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentro;

    $inicio = AgendaCentro::minutosDelDia($agenda->horaInicio);
    $total = max(1, AgendaCentro::minutosDelDia($agenda->horaFin) - $inicio);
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
                            $bloques = $profesional->bloques($dia);
                            $libres = $profesional->libres($dia);
                            $contador = match (true) {
                                $bloques === [] => '—',
                                $libres === 0 => 'Completo',
                                default => $libres.' '.($libres === 1 ? 'libre' : 'libres'),
                            };
                        @endphp
                        <td>
                            <div class="op-agenda-tira">
                                @foreach($bloques as $bloque)
                                    @php
                                        $izquierda = round((AgendaCentro::minutosDelDia($bloque->inicio) - $inicio) / $total * 100, 3);
                                        $ancho = round($bloque->minutos() / $total * 100, 3);
                                    @endphp
                                    @include('agenda::livewire.citas.partials.agenda-centro.bloque', ['bloque' => $bloque, 'fecha' => $dia, 'conNombre' => false, 'resaltados' => $resaltados, 'estilo' => "left: {$izquierda}%; width: {$ancho}%"])
                                @endforeach
                            </div>
                            <span class="d-block small text-body-secondary" data-contador="{{ $profesional->id }}-{{ $dia }}">{{ $contador }}</span>
                        </td>
                    @endforeach
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
