@php
    $seccion = match(true) {
        request()->routeIs('intervencion.agenda*')     => 'Agenda',
        request()->routeIs('agenda.citas*')            => 'Citación',
        request()->routeIs('intervencion.casos*')      => 'Mis casos',
        request()->routeIs('intervencion.encargos*')   => 'Mis derivaciones',
        request()->routeIs('intervencion.mensajes*')   => 'Alertas y mensajes',
        request()->routeIs('intervencion.buscar*')     => 'Buscar ciudadano/a',
        request()->routeIs('ciudadania.buscar')        => 'Buscar ciudadano/a',
        request()->routeIs('intervencion.valoracion*') => 'Valoración',
        request()->routeIs('intervencion.escala*')     => 'Escala',
        request()->routeIs('intervencion.plan*')       => 'Plan de Intervención',
        request()->routeIs('intervencion.ciudadano*')  => 'Expediente',
        request()->routeIs('ciudadania.alta*')         => 'Alta de ciudadano/a',
        request()->routeIs('ciudadania.ciudadano*')    => 'Ficha del ciudadano',
        request()->routeIs('intervencion.fichas-persona*') => 'Ficha del ciudadano',
        request()->routeIs('cuenta.contrasena')        => 'Mi cuenta',
        default                                        => '',
    };
@endphp

@php
    // «Intervención» o «Consulta» según el usuario (User::areaOperativa)
    $area = auth()->user()?->areaOperativa() ?? 'Intervención';
@endphp

<x-layouts.operativo-shell
    :title="config('app.name') . ' — ' . $area"
    :area="$area"
    :section="$seccion"
    sidebar="menu-operativo"
>
    {{ $slot }}
</x-layouts.operativo-shell>