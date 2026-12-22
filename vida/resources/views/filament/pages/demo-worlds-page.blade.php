<x-filament-panels::page>

    {{-- Aviso de entorno: solo se muestra, no bloquea --}}
    <x-filament::section>
        <x-slot name="heading">Entornos de demostración</x-slot>
        <x-slot name="description">
            Puedes añadir mundos aditivos a los datos existentes. El reset antiguo está deshabilitado
            hasta disponer del reemplazo desde una instantánea limpia.
        </x-slot>

        <x-filament::badge color="warning" icon="heroicon-m-exclamation-triangle">
            Solo disponible en entornos no productivos
        </x-filament::badge>
    </x-filament::section>

    @if (empty($worlds))

        <x-filament::section>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                No hay mundos YAML disponibles en
                <code class="rounded bg-gray-100 px-1 py-0.5 text-xs dark:bg-gray-800">
                    database/seeders/worlds/
                </code>.
            </p>
        </x-filament::section>

    @else

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($worlds as $world)
                <x-filament::section>

                    {{-- Cabecera de la tarjeta --}}
                    <x-slot name="heading">
                        {{ $world['nombre'] }}
                    </x-slot>
                    <x-slot name="description">
                        {{ $world['descripcion'] }}
                    </x-slot>

                    @if ($world['modo'] === 'aditivo')
                        <div class="mb-3 flex flex-wrap gap-2">
                            <x-filament::badge color="info" icon="heroicon-m-plus-circle">
                                Aditivo
                            </x-filament::badge>
                            <x-filament::badge color="gray" icon="heroicon-m-tag">
                                {{ $world['etiqueta'] }}
                            </x-filament::badge>
                        </div>
                    @endif

                    {{-- Estadísticas del mundo --}}
                    <dl class="mb-4 grid grid-cols-3 gap-3 text-center">
                        <div>
                            <dt class="text-xs font-medium text-gray-400 dark:text-gray-500">
                                Centros
                            </dt>
                            <dd class="mt-0.5 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                                {{ $world['centros'] }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400 dark:text-gray-500">
                                Profesionales
                            </dt>
                            <dd class="mt-0.5 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                                {{ $world['profesionales'] }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400 dark:text-gray-500">
                                Ciudadanos
                            </dt>
                            <dd class="mt-0.5 text-2xl font-semibold tabular-nums text-gray-900 dark:text-white">
                                ~{{ $world['ciudadanos'] }}
                            </dd>
                        </div>
                    </dl>

                    {{-- Carga aditiva o aviso de indisponibilidad --}}
                    @if ($world['modo'] === 'aditivo')
                        <x-filament::button
                            wire:click="mountAction('cargar_{{ $world['id'] }}')"
                            color="primary"
                            icon="heroicon-o-plus-circle"
                            class="w-full"
                        >
                            Cargar (aditivo)
                        </x-filament::button>
                    @elseif ($world['valido'])
                        <x-filament::badge color="warning" icon="heroicon-m-exclamation-triangle" class="w-full justify-center">
                            Carga temporalmente deshabilitada
                        </x-filament::badge>
                    @else
                        {{-- YAML con errores: mostrar aviso en lugar de botón --}}
                        <x-filament::badge color="danger" icon="heroicon-m-exclamation-circle" class="w-full justify-center">
                            YAML con errores — no disponible
                        </x-filament::badge>
                    @endif

                </x-filament::section>
            @endforeach
        </div>

    @endif

    {{-- Contenedor de modales de Filament: obligatorio para que funcionen las confirmaciones --}}
    <x-filament-actions::modals />

</x-filament-panels::page>
