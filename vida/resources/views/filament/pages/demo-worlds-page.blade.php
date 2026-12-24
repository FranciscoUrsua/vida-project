<x-filament-panels::page>
    <div class="space-y-6" @if ($ocupada) wire:poll.5s @endif>
        <x-filament::section>
            <x-slot name="heading">Destino</x-slot>
            @if ($destino)
                <p class="text-sm">Base <strong>{{ $destino['base']['base'] }}</strong> · {{ $destino['base']['servidor'] }}:{{ $destino['base']['puerto'] }} · {{ $destino['entorno'] }}</p>
                <p class="mt-2 text-sm text-gray-500">Carpetas gestionadas: {{ implode(', ', $destino['carpetas']) }}</p>
            @else
                <p>No se pudo verificar el destino real.</p>
            @endif
            <div class="mt-3 flex flex-wrap gap-2">
                <x-filament::badge color="warning">Entorno no productivo</x-filament::badge>
                <x-filament::badge :color="$habilitada ? 'success' : 'gray'">
                    {{ $habilitada ? 'Operaciones globales habilitadas' : 'Operaciones globales deshabilitadas' }}
                </x-filament::badge>
                @if ($ocupada)
                    <x-filament::badge color="warning" icon="heroicon-m-clock">Operación pendiente o en curso</x-filament::badge>
                @endif
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Definiciones de mundos</x-slot>
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                @forelse ($mundos as $mundo)
                    <x-filament::section>
                        <x-slot name="heading">{{ $mundo['nombre'] }}</x-slot>
                        <x-slot name="description">{{ $mundo['descripcion'] }}</x-slot>
                        @if ($mundo['valido'])
                            <div class="flex flex-wrap gap-2">
                                <x-filament::badge color="info">{{ ucfirst($mundo['finalidad']) }}</x-filament::badge>
                                <x-filament::badge :color="$mundo['compatible'] ? 'success' : 'warning'">{{ $mundo['compatible'] ? 'Compatible' : 'Preparación pendiente' }}</x-filament::badge>
                                <x-filament::badge :color="$mundo['cargado'] ? 'success' : 'gray'">{{ $mundo['cargado'] ? 'Carga registrada' : 'Sin cargar' }}</x-filament::badge>
                            </div>
                            <dl class="mt-4 space-y-2 text-sm">
                                <div><dt class="inline font-medium">Identidad</dt> <dd class="inline">{{ $mundo['id'] }} · {{ $mundo['etiqueta'] }}</dd></div>
                                <div><dt class="font-medium">Paquete {{ $mundo['municipio'] }}</dt><dd class="text-gray-500">{{ implode(', ', $mundo['requisitos']) }}</dd></div>
                            </dl>
                            <div class="mt-4 flex flex-wrap gap-2">
                                <x-filament::button color="gray" :disabled="$ocupada" wire:click="mountAction('validar_{{ $mundo['id'] }}')">Validar</x-filament::button>
                                <x-filament::button color="gray" :disabled="$ocupada" wire:click="mountAction('simular_{{ $mundo['id'] }}')">Simular</x-filament::button>
                                <x-filament::button :disabled="$ocupada" wire:click="mountAction('cargar_{{ $mundo['id'] }}')" icon="heroicon-o-plus-circle">Añadir o completar</x-filament::button>
                            </div>
                        @else
                            <x-filament::badge color="danger">Definición inválida</x-filament::badge>
                        @endif
                    </x-filament::section>
                @empty
                    <p class="text-sm text-gray-500">No hay definiciones de mundos disponibles.</p>
                @endforelse
            </div>
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Puntos de restauración</x-slot>
            <p class="text-sm">Restaurar un punto devuelve toda la base y los ficheros al estado capturado. Se perderán los datos y la configuración posterior.</p>
            @if ($habilitada)
                <div class="mt-3 flex flex-wrap gap-2">
                    <x-filament::button :disabled="$ocupada" wire:click="mountAction('crear_punto')" icon="heroicon-o-archive-box-arrow-down">Guardar punto</x-filament::button>
                    <x-filament::button color="danger" :disabled="$ocupada" wire:click="mountAction('restaurar_punto')">Restaurar punto</x-filament::button>
                    <x-filament::button color="danger" :disabled="$ocupada" wire:click="mountAction('reemplazar_mundo')">Reemplazar todos los mundos</x-filament::button>
                </div>
            @endif
            @if (count($puntos) === 0)
                <p class="mt-3 text-sm text-gray-500">No hay puntos registrados.</p>
            @else
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead><tr class="border-b"><th class="p-2">Punto</th><th class="p-2">Tipo</th><th class="p-2">Fecha</th><th class="p-2">Configuración municipal</th></tr></thead>
                        <tbody>
                            @foreach ($puntos as $punto)
                                <tr class="border-b">
                                    <td class="p-2 font-medium">{{ $punto['nombre'] }}</td>
                                    <td class="p-2"><x-filament::badge :color="($punto['tipo'] ?? '') === 'limpia' ? 'success' : 'gray'">{{ ucfirst($punto['tipo'] ?? 'Antigua sin certificar') }}</x-filament::badge></td>
                                    <td class="p-2">{{ \Illuminate\Support\Carbon::parse($punto['fecha'])->format('d/m/Y H:i') }}</td>
                                    <td class="p-2">{{ implode(', ', array_keys($punto['paquetes'] ?? [])) ?: 'Sin información' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>

        <x-filament::section>
            <x-slot name="heading">Operaciones y resultados</x-slot>
            @forelse ($solicitudes as $solicitud)
                <div class="border-b py-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <strong>{{ ucfirst($solicitud['accion']) }} {{ $solicitud['mundo'] ?? $solicitud['punto'] }}</strong>
                        <x-filament::badge :color="match($solicitud['estado']) { 'completada' => 'success', 'fallida', 'interrumpida' => 'danger', default => 'warning' }">{{ str_replace('_', ' ', ucfirst($solicitud['estado'])) }}</x-filament::badge>
                        <span class="text-sm text-gray-500">{{ \Illuminate\Support\Carbon::parse($solicitud['fecha'])->format('d/m/Y H:i') }}</span>
                    </div>
                    @if (isset($solicitud['resultado']['mensaje']))
                        <p class="mt-2 text-sm">{{ $solicitud['resultado']['mensaje'] }}</p>
                    @endif
                    @if (isset($solicitud['resultado']['creados']))
                        <dl class="mt-2 grid grid-cols-3 gap-3 text-sm">
                            @foreach (['creados' => $solicitud['accion'] === 'simular' ? 'Se crearían' : 'Creados', 'existentes' => 'Reutilizados', 'referenciados' => 'Referenciados'] as $clave => $titulo)
                                <div><dt class="font-medium">{{ $titulo }}</dt><dd>{{ array_sum($solicitud['resultado'][$clave] ?? []) }}</dd></div>
                            @endforeach
                        </dl>
                    @endif
                    @if (isset($solicitud['resultado']['recuperacion']))
                        <p class="mt-2 text-sm">Estado de recuperación: {{ $solicitud['resultado']['recuperacion']['estado'] }}. Punto {{ $solicitud['resultado']['recuperacion']['recuperacion'] }}.</p>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">No hay operaciones registradas.</p>
            @endforelse
        </x-filament::section>
    </div>
    <x-filament-actions::modals />
</x-filament-panels::page>
