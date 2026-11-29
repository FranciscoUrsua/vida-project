@php
    $seccion = match(true) {
        request()->routeIs('supervision.inicio')             => 'Inicio',
        request()->routeIs('supervision.bandeja')            => 'Alertas y mensajes',
        request()->routeIs('supervision.control-alertas')    => 'Control de alertas',
        request()->routeIs('supervision.cuadrante')         => 'Cuadrante del centro',
        request()->routeIs('agenda.cuadrante')               => 'Cuadrante del centro',
        request()->routeIs('agenda.supervisor.ausencias')    => 'Ausencias del día',
        request()->routeIs('agenda.supervisor.excepciones')  => 'Excepciones',
        request()->routeIs('agenda.supervisor.eventos')      => 'Eventos internos',
        request()->routeIs('supervision.actividades*')       => 'Actividades grupales',
        request()->routeIs('supervision.plazas')             => 'Plazas',
        request()->routeIs('supervision.equipo*')            => 'Mi equipo',
        request()->routeIs('supervision.asignaciones*')      => 'Asignaciones',
        request()->routeIs('supervision.derivaciones')       => 'Derivaciones',
        request()->routeIs('agenda.citas*')                  => 'Citación',
        request()->routeIs('supervision.auditoria')          => 'Accesos',
        request()->routeIs('supervision.aprobaciones')       => 'Aprobaciones',
        request()->routeIs('supervision.configuracion')      => 'Configuración',
        request()->routeIs('ciudadania.buscar', 'intervencion.buscar*') => 'Buscar ciudadano/a',
        request()->routeIs('ciudadania.alta*')               => 'Alta de ciudadano/a',
        request()->routeIs('ciudadania.ciudadano*')          => 'Ficha del ciudadano',
        default                                              => '',
    };
@endphp

<x-layouts.operativo-shell
    :title="config('app.name') . ' — Supervisión'"
    area="Supervisión"
    :section="$seccion"
    sidebar="menu-operativo"
>
    {{ $slot }}
</x-layouts.operativo-shell>
