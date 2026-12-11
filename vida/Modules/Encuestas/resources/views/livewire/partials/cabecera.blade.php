{{-- Cabecera de las pantallas de encuestas: título, centro y pestañas que el usuario puede usar --}}
<header class="p-3 pb-0 border-bottom">
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <h1 class="h5 fw-semibold mb-0">Encuestas de satisfacción</h1>
        @isset($centro)
            <span class="badge text-bg-light border ms-auto">{{ $centro }}</span>
        @endisset
    </div>
    <nav aria-label="Encuestas de satisfacción">
        <ul class="nav nav-tabs border-bottom-0">
            @can('encuestas-recoger')
                <li class="nav-item">
                    <a href="{{ route('encuestas.grabar') }}" wire:navigate @class(['nav-link', 'active' => request()->routeIs('encuestas.grabar')]) @if(request()->routeIs('encuestas.grabar')) aria-current="page" @endif>Grabar</a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('encuestas.imprimir') }}" wire:navigate @class(['nav-link', 'active' => request()->routeIs('encuestas.imprimir')]) @if(request()->routeIs('encuestas.imprimir')) aria-current="page" @endif>Imprimir hojas</a>
                </li>
            @endcan
            @can('encuestas-gestion-usar')
                <li class="nav-item">
                    <a href="{{ route('encuestas.gestion') }}" wire:navigate @class(['nav-link', 'active' => request()->routeIs('encuestas.gestion')]) @if(request()->routeIs('encuestas.gestion')) aria-current="page" @endif>Gestión de la recogida</a>
                </li>
            @endcan
        </ul>
    </nav>
</header>
