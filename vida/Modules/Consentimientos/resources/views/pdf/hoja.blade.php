<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>{{ $tipo->nombre }}</title>
    <style>
        @page { margin: 16mm 16mm 18mm 16mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11pt; color: black; line-height: 1.35; }
        .cabecera { border-bottom: 1px solid black; padding-bottom: 2mm; margin-bottom: 3mm; }
        .cabecera table { width: 100%; border-collapse: collapse; }
        .cabecera td { vertical-align: middle; }
        .propietario { font-size: 13pt; font-weight: bold; }
        .datos-unidad { font-size: 9pt; }
        .banda { border: 2px solid black; text-align: center; font-weight: bold; padding: 1.5mm; margin: 0 0 3mm 0; }
        h1 { font-size: 14pt; margin: 0 0 3mm 0; }
        .titulares { margin: 0 0 3mm 0; }
        .texto { margin: 0 0 4mm 0; text-align: justify; }
        .apartado { margin: 0 0 2.5mm 0; page-break-inside: avoid; }
        .caja { display: inline-block; width: 4mm; height: 4mm; border: 1px solid black; margin-right: 1.5mm; }
        .opciones { margin-left: 4mm; }
        .opciones span.opcion { margin-right: 8mm; }
        .firmas { width: 100%; border-collapse: collapse; margin-top: 4mm; }
        .firmas td { border: 1px solid black; padding: 2mm; vertical-align: top; width: 50%; page-break-inside: avoid; }
        .firma-hueco { height: 18mm; }
        .pie { position: fixed; bottom: -10mm; left: 0; right: 0; font-size: 9pt; }
        .codigo { font-family: 'DejaVu Sans Mono', monospace; font-size: 12pt; font-weight: bold; letter-spacing: 1px; }
    </style>
</head>
<body>
    <div class="cabecera">
        <table>
            <tr>
                @if (! empty($estilo['logo_cabecera']))
                    <td style="width: 30mm;"><img src="{{ $estilo['logo_cabecera'] }}" style="max-height: 16mm;" alt="Logo"></td>
                @endif
                <td>
                    <div class="propietario">{{ $propietario }}</div>
                    <div class="datos-unidad">
                        @if (! empty($estilo['nombre_unidad_cabecera'])){{ $estilo['nombre_unidad_cabecera'] }}@endif
                        @if (! empty($estilo['direccion_cabecera'])) · {{ $estilo['direccion_cabecera'] }}@endif
                        @if (! empty($estilo['telefono_cabecera'])) · Tel: {{ $estilo['telefono_cabecera'] }}@endif
                    </div>
                </td>
            </tr>
        </table>
    </div>

    @if ($borrador)
        <div class="banda">{{ $borrador }}</div>
    @endif

    <h1>{{ $tipo->nombre }}</h1>

    <div class="titulares">
        <strong>{{ count($datos->titulares) > 1 ? 'Personas' : 'Persona' }}:</strong>
        @foreach ($datos->titulares as $titular)
            {{ $titular['nombre'] }}@if ($titular['documento']) ({{ $titular['documento'] }})@endif{{ $loop->last ? '' : ';' }}
        @endforeach
    </div>

    <div class="texto">{!! nl2br(e($texto)) !!}</div>

    @forelse ($apartados as $apartado)
        <div class="apartado">
            <div>{{ $apartado->texto }}</div>
            <div class="opciones">
                <span class="opcion"><span class="caja"></span>Sí, otorgo</span>
                <span class="opcion"><span class="caja"></span>No otorgo</span>
            </div>
        </div>
    @empty
        <div class="apartado">
            <div class="opciones">
                <span class="opcion"><span class="caja"></span>Sí, otorgo</span>
                <span class="opcion"><span class="caja"></span>No otorgo</span>
            </div>
        </div>
    @endforelse

    <table class="firmas">
        @foreach (array_chunk($datos->firmas, 2) as $fila)
            <tr>
                @foreach ($fila as $firma)
                    <td>
                        <strong>{{ $firma['rol'] }}</strong><br>
                        Nombre: {{ $firma['nombre'] ?? '' }}<br>
                        Documento: {{ $firma['documento'] ?? '' }}<br>
                        @if ($firma['relacion'])Relación: {{ $firma['relacion'] }}<br>@endif
                        Fecha: ____/____/________<br>
                        Firma:
                        <div class="firma-hueco"></div>
                    </td>
                @endforeach
                @if (count($fila) === 1)
                    <td></td>
                @endif
            </tr>
        @endforeach
    </table>

    <div class="pie">
        Código de hoja: <span class="codigo">{{ $datos->codigoHoja }}</span> · Generado el {{ $datos->fecha }}
    </div>
</body>
</html>
