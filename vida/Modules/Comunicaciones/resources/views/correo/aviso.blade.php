<x-mail::message>
@foreach($correo->lineas as $linea)
{{ $linea }}

@endforeach
@if($correo->accionUrl !== null)
<x-mail::button :url="$correo->accionUrl">
{{ $correo->accionTexto ?? 'Abrir VIDA' }}
</x-mail::button>

Si el botón no funciona, copia esta dirección en el navegador: {{ $correo->accionUrl }}
@endif

Este es un aviso automático de VIDA; no respondas a este correo.
</x-mail::message>
