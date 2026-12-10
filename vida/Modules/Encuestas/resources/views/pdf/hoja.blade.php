<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Encuesta de satisfacción</title>
    <style>
        @page { margin: 14mm 14mm 12mm 14mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 12pt; color: black; line-height: 1.25; }
        .hoja { page-break-after: always; position: relative; }
        .hoja:last-child { page-break-after: auto; }
        h1 { font-size: 15pt; margin: 0 0 2mm 0; }
        .centro { font-size: 12pt; margin: 0; }
        .instrucciones { border: 1px solid black; padding: 2mm 3mm; margin: 3mm 0 3mm 0; font-size: 12pt; }
        .pregunta { margin: 0 0 2.6mm 0; page-break-inside: avoid; }
        .texto { margin: 0 0 1mm 0; }
        .ayuda { font-size: 12pt; font-style: italic; margin: 0 0 1mm 0; }
        table.casillas { border-collapse: collapse; }
        table.casillas td { text-align: center; padding: 0 1.2mm; font-size: 12pt; vertical-align: bottom; }
        .caja { display: inline-block; width: 4.6mm; height: 4.6mm; border: 1px solid black; }
        .opcion { padding-right: 5mm !important; text-align: left !important; }
        .separador { padding-left: 4mm !important; }
        .pie { position: fixed; bottom: -4mm; left: 0; right: 0; font-size: 12pt; }
        .folio { font-family: 'DejaVu Sans Mono', monospace; font-size: 13pt; font-weight: bold; letter-spacing: 1px; }
    </style>
</head>
<body>
@foreach ($folios as $folio)
    <div class="hoja">
        <h1>Encuesta de satisfacción</h1>
        <p class="centro"><strong>{{ $centro }}</strong>@if ($contexto) · {{ $contexto }}@endif</p>

        <div class="instrucciones">
            Marque una casilla por pregunta. Si no sabe o no quiere contestar, marque NS/NC. No escriba su nombre.
        </div>

        <div class="pregunta">
            <p class="texto"><strong>Responde:</strong></p>
            <table class="casillas"><tr>
                <td class="opcion"><span class="caja"></span> La persona atendida</td>
                <td class="opcion"><span class="caja"></span> Un familiar o persona cuidadora</td>
            </tr></table>
        </div>

        @foreach ($preguntas as $pregunta)
            <div class="pregunta">
                <p class="texto">{{ $loop->iteration }}. {{ $pregunta->texto }}</p>
                @if ($pregunta->ayuda)
                    <p class="ayuda">{{ $pregunta->ayuda }}</p>
                @endif
                <table class="casillas">
                    @if ($pregunta->tipo === \Modules\Encuestas\Enums\TipoPregunta::Escala010)
                        <tr>
                            @for ($n = 0; $n <= 10; $n++)<td>{{ $n }}</td>@endfor
                            <td class="separador">NS/NC</td>
                        </tr>
                        <tr>
                            @for ($n = 0; $n <= 10; $n++)<td><span class="caja"></span></td>@endfor
                            <td class="separador"><span class="caja"></span></td>
                        </tr>
                    @else
                        <tr>
                            @foreach ($pregunta->tipo === \Modules\Encuestas\Enums\TipoPregunta::SiNo ? [['etiqueta' => 'Sí'], ['etiqueta' => 'No']] : $pregunta->opciones ?? [] as $opcion)
                                <td class="opcion"><span class="caja"></span> {{ $opcion['etiqueta'] }}</td>
                            @endforeach
                            <td class="opcion"><span class="caja"></span> NS/NC</td>
                        </tr>
                    @endif
                </table>
            </div>
        @endforeach

        <div class="pie">Folio: <span class="folio">{{ $folio }}</span> · Gracias por su opinión.</div>
    </div>
@endforeach
</body>
</html>
