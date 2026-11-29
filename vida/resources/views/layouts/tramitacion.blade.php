@php
    $seccion = match(true) {
        request()->routeIs('prestaciones.bandeja')   => 'Bandeja de tramitación',
        request()->routeIs('prestaciones.solicitud') => 'Solicitud de prestación',
        request()->routeIs('agenda.citas*')          => 'Citación',
        request()->routeIs('intervencion.mensajes*') => 'Alertas y mensajes',
        request()->routeIs('ciudadania.buscar', 'intervencion.buscar*') => 'Buscar ciudadano/a',
        request()->routeIs('ciudadania.alta*')       => 'Alta de ciudadano/a',
        request()->routeIs('ciudadania.ciudadano*')  => 'Ficha del ciudadano',
        request()->routeIs('cuenta.contrasena')      => 'Mi cuenta',
        default                                      => '',
    };
@endphp

{{-- Superficie operativa del rol tramitacion (fase 3 bis) --}}
<x-layouts.operativo-shell
    :title="config('app.name') . ' — Tramitación'"
    area="Tramitación"
    :section="$seccion"
    sidebar="menu-operativo"
>
    {{ $slot }}
</x-layouts.operativo-shell>
