{{-- Vistas por horas (diseño §3.1 B y C): día del centro (columnas = profesionales) o semana de un profesional ($porDias: columnas = días). Los bloques se colocan por su hora. --}}
@php
    use Carbon\CarbonImmutable;
    use Modules\Agenda\Services\Citas\AgendaCentro\AgendaCentro;

    $pxMinuto = 1.2;
    $inicio = AgendaCentro::minutosDelDia($agenda->horaInicio);
    $fin = AgendaCentro::minutosDelDia($agenda->horaFin);
    $alto = max(60, ($fin - $inicio) * $pxMinuto);
    $horas = range((int) ceil($inicio / 60), (int) floor($fin / 60));

    $columnas = [];
    if ($porDias) {
        $profesional = $agenda->profesionales[0];
        foreach ($agenda->dias as $dia) {
            $columnas[] = ['clave' => $dia, 'titulo' => CarbonImmutable::parse($dia)->locale('es')->isoFormat('ddd D'), 'subtitulo' => null, 'fecha' => $dia, 'bloques' => $profesional->bloques($dia), 'accion' => "verDia('{$dia}')"];
        }
    } else {
        $dia = $agenda->dias[0] ?? $this->fecha;
        foreach ($agenda->profesionales as $p) {
            $columnas[] = ['clave' => $p->id, 'titulo' => $p->nombre, 'subtitulo' => $p->perfil, 'fecha' => $dia, 'bloques' => $p->bloques($dia), 'accion' => "verProfesional({$p->id})"];
        }
    }
    $ahora = now();
    $minutoAhora = $ahora->hour * 60 + $ahora->minute;
@endphp
@if($columnas === [])
    <x-op.empty icono="calendar">El centro no abre este día.</x-op.empty>
@else
<div class="overflow-x-auto" data-vista="{{ $porDias ? 'profesional' : 'dia' }}">
    <div class="d-flex">
        <div class="op-agenda-fija flex-shrink-0 pe-2">
            <div class="small fw-semibold py-2">&nbsp;<br>&nbsp;</div>
            <div class="position-relative" style="height: {{ $alto }}px">
                <span class="invisible small" aria-hidden="true">00:00</span>
                @foreach($horas as $h)
                    <span class="position-absolute small text-body-secondary" style="top: {{ ($h * 60 - $inicio) * $pxMinuto }}px">{{ sprintf('%02d:00', $h) }}</span>
                @endforeach
            </div>
        </div>
        @foreach($columnas as $columna)
            <div class="flex-fill" wire:key="col-{{ $columna['clave'] }}">
                <div class="small fw-semibold py-2 px-1 text-truncate">
                    <button type="button" wire:click="{{ $columna['accion'] }}" class="btn btn-link btn-sm p-0 text-reset text-decoration-none text-capitalize">{{ $columna['titulo'] }}</button>
                    <span class="d-block fw-normal text-body-secondary">{{ $columna['subtitulo'] ?? ' ' }}</span>
                </div>
                <div class="op-agenda-columna" style="height: {{ $alto }}px">
                    @foreach($horas as $h)
                        <div class="position-absolute start-0 end-0 border-top" style="top: {{ ($h * 60 - $inicio) * $pxMinuto }}px"></div>
                    @endforeach
                    @if(CarbonImmutable::parse($columna['fecha'])->isToday() && $minutoAhora >= $inicio && $minutoAhora <= $fin)
                        <div class="op-agenda-ahora" style="top: {{ ($minutoAhora - $inicio) * $pxMinuto }}px" aria-hidden="true"></div>
                    @endif
                    @foreach($columna['bloques'] as $bloque)
                        @php
                            $top = (AgendaCentro::minutosDelDia($bloque->inicio) - $inicio) * $pxMinuto;
                            $altoBloque = max(18, $bloque->minutos() * $pxMinuto - 2);
                        @endphp
                        @include('agenda::livewire.citas.partials.agenda-centro.bloque', ['bloque' => $bloque, 'fecha' => $columna['fecha'], 'conNombre' => true, 'resaltados' => $resaltados, 'estilo' => "top: {$top}px; height: {$altoBloque}px"])
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
@endif
