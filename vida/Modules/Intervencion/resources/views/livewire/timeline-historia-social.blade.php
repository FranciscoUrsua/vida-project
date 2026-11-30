{{-- Línea de tiempo de la Historia Social (páginas grandes, fase 5): filtros, apuntes y detalle de solo lectura --}}
<div>
    {{-- Filtros del timeline --}}
    <div class="d-flex flex-wrap gap-1 mb-3">
        @foreach($this->filtros() as $filtroKey => $filtroLabel)
            @php
                $esActivo   = $filtroHS === $filtroKey;
                $esSugerido = ! $esActivo && $filtroSugerido === $filtroKey;
            @endphp
            <button type="button" wire:click="setFiltroHS('{{ $filtroKey }}')"
                    @class([
                        'btn btn-sm',
                        'btn-primary' => $esActivo,
                        'btn-outline-primary' => $esSugerido,
                        'btn-outline-secondary' => ! $esActivo && ! $esSugerido,
                    ])>
                {{ $filtroLabel }}@if($esSugerido)<span class="small opacity-75 ms-1" title="Filtrar por este tipo">↑</span>@endif
            </button>
        @endforeach
    </div>

    {{-- Apuntes --}}
    @if($this->apuntes->isNotEmpty())
        <div class="list-group list-group-flush">
            @foreach($this->apuntes as $apunte)
                <div wire:click="verApunte({{ $apunte->id }})" wire:key="apunte-{{ $apunte->id }}"
                     role="button"
                     class="list-group-item list-group-item-action bg-transparent d-flex gap-2 px-2 rounded">
                    <span class="d-inline-block rounded-circle p-1 mt-2 flex-shrink-0 align-self-start {{ $apunte->tipo->tono()->clasesPunto() }}" aria-hidden="true"></span>
                    <div class="flex-grow-1 text-break">
                        <div class="small fw-semibold">
                            {{ $apunte->tipo->label() }}
                        </div>
                        <div class="small text-body-secondary">
                            {{ $apunte->fecha->format('d/m/Y') }} · {{ $apunte->autor?->nombreVisible() ?? '' }}
                        </div>
                        @if($marcaEncargo = $apunte->marcaEncargo())
                            <span class="badge rounded-pill text-bg-light border fw-normal">{{ $marcaEncargo }}</span>
                        @endif
                        @if($apunte->contenido)
                            <div class="small text-truncate">{{ $apunte->contenido }}</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="small text-body-secondary text-center py-4 mb-0">
            Sin registros en la historia social.
        </p>
    @endif

    {{-- Detalle de apunte — genérico (entrevista, anotación, etc.) --}}
    @if($modalApunteAbierto && ! in_array($modalApunteTipo, ['escala', 'valoracion']))
    <div class="modal fade show d-block"
         wire:click.self="cerrarModalApunte"
         x-data x-on:keydown.escape.window="$wire.cerrarModalApunte()"
         role="dialog" aria-modal="true" aria-label="Detalle del apunte" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 shadow">
                <div class="modal-header gap-2">
                    <span class="fw-semibold">{{ $modalApunteDatos['tipo_label'] ?? '' }}</span>
                    <span class="small text-body-secondary">{{ $modalApunteDatos['fecha'] ?? '' }}</span>
                    <button wire:click="cerrarModalApunte" type="button" class="btn-close" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <p class="small"><strong>Profesional:</strong> {{ $modalApunteDatos['autor'] ?? '—' }}</p>
                    @if($modalApunteDatos['contenido'] ?? null)
                        <div>{!! nl2br(e($modalApunteDatos['contenido'])) !!}</div>
                    @endif
                    @include('intervencion::partials.cita-de-apunte', ['datos' => $modalApunteDatos])
                </div>
                <div class="modal-footer justify-content-between">
                    <span class="small text-body-tertiary">Solo lectura · El pasado es inmutable</span>
                    <button type="button" wire:click="cerrarModalApunte" class="btn btn-outline-secondary btn-sm">Cerrar</button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- Panel lateral de detalle — escala y valoración (ancho amplio) --}}
    @if($modalApunteAbierto && in_array($modalApunteTipo, ['escala', 'valoracion']))
    <div class="modal-backdrop fade show"></div>
    <div class="offcanvas offcanvas-end show d-block border-start shadow"
         wire:click.self="cerrarModalApunte"
         x-data x-on:keydown.escape.window="$wire.cerrarModalApunte()"
         role="dialog" aria-modal="true" tabindex="-1">
        <div class="offcanvas-header gap-2">
            <span class="fw-semibold">{{ $modalApunteDatos['tipo_label'] ?? '' }}</span>
            <span class="small text-body-secondary">{{ $modalApunteDatos['fecha'] ?? '' }}</span>
            <button wire:click="cerrarModalApunte" type="button" class="btn-close ms-auto" aria-label="Cerrar"></button>
        </div>
        <div class="offcanvas-body d-flex flex-column gap-3">
            <p class="small mb-0"><strong>Profesional:</strong> {{ $modalApunteDatos['autor'] ?? '—' }}</p>

            @if($modalApunteTipo === 'escala')
                @if($modalApunteDatos['escala_nombre'] ?? null)
                    <h3 class="h6 fw-bold mb-0">{{ $modalApunteDatos['escala_nombre'] }}</h3>
                @endif
                @if(isset($modalApunteDatos['escala_score']))
                    <div class="d-flex align-items-baseline gap-2">
                        <span class="fs-2 fw-bold text-primary">{{ $modalApunteDatos['escala_score'] }}</span>
                        @if($modalApunteDatos['escala_interpretacion'] ?? null)
                            <span class="text-body-secondary">{{ $modalApunteDatos['escala_interpretacion'] }}</span>
                        @endif
                    </div>
                @endif
                @if(! empty($modalApunteDatos['escala_secciones']))
                    <ul class="list-group">
                        @foreach($modalApunteDatos['escala_secciones'] as $sec => $score)
                            <li class="list-group-item d-flex justify-content-between small">
                                <span>{{ $sec }}</span>
                                <span class="fw-semibold">{{ $score }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            @endif

            @if($modalApunteTipo === 'valoracion' && ! empty($modalApunteDatos['ficha_campos']))
                <div class="d-flex flex-column gap-2">
                    @foreach($modalApunteDatos['ficha_campos'] as $campo)
                        <div class="bg-body-tertiary border rounded p-2">
                            <p class="small text-uppercase fw-semibold text-body-secondary mb-1">{{ $campo['etiqueta'] }}</p>
                            @if($campo['texto'] !== '')
                                <p class="mb-0">
                                    {{ $campo['texto'] }}{{ $campo['unidad'] && ! in_array($campo['tipo'], ['booleano', 'fecha'], true) ? ' '.$campo['unidad'] : '' }}
                                </p>
                            @else
                                <p class="small text-body-tertiary fst-italic mb-0">Sin respuesta</p>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if($modalApunteDatos['ficha_notas'] ?? null)
                    <div class="border-top pt-2">
                        <p class="small text-uppercase fw-semibold text-body-secondary mb-1">Notas</p>
                        <p class="mb-0">{{ $modalApunteDatos['ficha_notas'] }}</p>
                    </div>
                @endif
            @endif

            @if($modalApunteDatos['contenido'] ?? null)
                <div class="border-top pt-2">{!! nl2br(e($modalApunteDatos['contenido'])) !!}</div>
            @endif
        </div>
        <div class="border-top d-flex align-items-center justify-content-between gap-3 px-4 py-3">
            <span class="small text-body-tertiary">Solo lectura · El pasado es inmutable</span>
            <div class="d-flex align-items-center gap-2 flex-wrap justify-content-end">
                @if(($modalApunteDatos['ficha_url'] ?? null))
                    <a href="{{ $modalApunteDatos['ficha_url'] }}" wire:navigate
                       class="btn btn-link btn-sm text-decoration-none px-0 d-inline-flex align-items-center gap-1">
                        <x-heroicon-o-arrow-top-right-on-square class="icon-14" aria-hidden="true"/>
                        Ver ficha completa
                    </a>
                @endif
                <button type="button" wire:click="cerrarModalApunte" class="btn btn-outline-secondary btn-sm">Cerrar</button>
            </div>
        </div>
    </div>
    @endif
</div>
