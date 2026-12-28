@props([
    'title' => config('app.name', 'VIDA'),
    'area' => '',
    'section' => '',
    'sidebar' => null,
])

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }}</title>
    @livewireStyles
    @vite(['resources/scss/app-operativo.scss', 'resources/js/app.js'])
</head>
<body>
<div class="op-layout">
    @if($sidebar)
        @livewire($sidebar)
    @endif

    <header class="op-topbar">
        {{-- El logo lleva a la página de inicio del usuario (DestinoInicial, R4.7) --}}
        <a href="{{ route('inicio') }}" class="topbar__logo text-decoration-none text-reset" aria-label="Ir al inicio">
            @php
                $logoUrl = \Modules\Organizacion\Models\Configuracion::logoUrl();
                $nombreApp = \Modules\Organizacion\Models\Configuracion::nombreAplicacion();
            @endphp
            @if($logoUrl)
                <img src="{{ $logoUrl }}"
                     alt="{{ $nombreApp ?? 'VIDA360' }}"
                     class="topbar__logo-img">
            @elseif($nombreApp)
                <span class="topbar__logo-text">{{ $nombreApp }}</span>
            @else
                <x-heroicon-o-heart class="icon-20" aria-hidden="true"/>
                <span class="topbar__logo-text">VIDA360</span>
            @endif
        </a>

        {{-- Un solo h1 por página (DS-2026-12-27-03): el de la pantalla o, si no trae, este --}}
        @php $titulo = str_contains((string) $slot, '<h1') ? 'div' : 'h1'; @endphp
        <div class="flex-grow-1 d-flex align-items-center justify-content-center px-3 overflow-hidden" aria-label="Sección actual">
            <{{ $titulo }} class="d-inline-flex align-items-center gap-2 mw-100 overflow-hidden text-nowrap mb-0 fw-semibold text-body">
                <span>{{ $area }}</span>
                @if($section)
                    <span class="flex-shrink-0 text-body-secondary" aria-hidden="true">-</span>
                    <span>{{ $section }}</span>
                @endif
            </{{ $titulo }}>
        </div>

        @auth
            <livewire:centro-trabajo />
        @endauth

        <div class="dropdown d-flex align-items-center flex-shrink-0 pe-2">
            <button type="button"
                    class="btn btn-sm btn-light d-flex align-items-center gap-2 px-2 py-1 border-0 shadow-none"
                    data-bs-toggle="dropdown"
                    data-bs-offset="[0,8]"
                    aria-expanded="false">
                <x-avatar pequeno :usuario="Auth::user()" />

                <span class="topbar__user-nombre text-truncate">
                    {{ Auth::user()->nombreVisible() }}
                </span>

                <x-heroicon-o-chevron-down class="icon-16 op-toggle-icon" aria-hidden="true"/>
            </button>

            <div class="dropdown-menu dropdown-menu-end p-0 overflow-hidden">
                <div class="px-3 py-2">
                    <div class="small fw-semibold">
                        {{ Auth::user()->nombreVisible() }}
                    </div>
                    {{-- El puesto (cargo del profesional), no el rol técnico; los perfiles técnicos sin profesional no lo tienen --}}
                    @if($puestoUsuario = Auth::user()->profesional?->cargo?->nombre)
                        <div class="small text-body-secondary">{{ $puestoUsuario }}</div>
                    @endif
                </div>

                <hr class="dropdown-divider m-0">

                @php
                    $usuarioMenu = Auth::user();
                    $opcionesInicio = \App\Support\Superficie\DestinoInicial::opcionesPreferencia($usuarioMenu);
                @endphp

                {{-- Preferencia de página de inicio (R4.6): solo con más de una superficie --}}
                @if($opcionesInicio !== [])
                    <div class="px-3 pt-2 pb-1 small fw-semibold text-body-secondary" id="menu-pagina-inicio">Página de inicio</div>
                    <form method="POST" action="{{ route('preferencias.pagina-inicio') }}" aria-labelledby="menu-pagina-inicio">
                        @csrf
                        @foreach([\App\Http\Controllers\PaginaInicioController::AUTOMATICA => 'Automática'] + collect($opcionesInicio)->mapWithKeys(fn ($s) => [$s->value => $s->etiqueta()])->all() as $valor => $etiqueta)
                            @php $elegida = ($usuarioMenu->pagina_inicio ?? \App\Http\Controllers\PaginaInicioController::AUTOMATICA) === $valor; @endphp
                            <button type="submit" name="pagina_inicio" value="{{ $valor }}"
                                    @class(['dropdown-item d-flex align-items-center gap-2 py-1 small', 'active' => $elegida])
                                    @if($elegida) aria-current="true" @endif>
                                {{ $etiqueta }}
                            </button>
                        @endforeach
                    </form>
                    <hr class="dropdown-divider m-0">
                @endif

                {{-- La administración va aparte del menú operativo (R4.3) --}}
                @if($usuarioMenu->canAccessPanel(filament()->getPanel('admin')))
                    <a href="{{ url('/admin') }}" class="dropdown-item d-flex align-items-center gap-2 py-2">
                        <x-heroicon-o-wrench-screwdriver class="icon-16" aria-hidden="true"/>
                        Administración
                    </a>
                    <hr class="dropdown-divider m-0">
                @endif

                <a href="{{ route('cuenta.contrasena') }}" wire:navigate class="dropdown-item d-flex align-items-center gap-2 py-2">
                    <x-heroicon-o-key class="icon-16" aria-hidden="true"/>
                    Cambiar contraseña
                </a>
                <hr class="dropdown-divider m-0">

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2 py-2">
                        <x-heroicon-o-arrow-right-on-rectangle class="icon-16" aria-hidden="true"/>
                        Cerrar sesión
                    </button>
                </form>
            </div>
        </div>
    </header>

    <main class="op-main">
        {{ $slot }}
    </main>
</div>

{{-- Toasts de alertas pendientes y panel de redacción, disponibles desde cualquier pantalla --}}
@auth
    <livewire:mensajes-alerta-toast />
    <livewire:mensajes-panel-redaccion />
@endauth
<x-avisos-toast />

@livewireScripts
</body>
</html>