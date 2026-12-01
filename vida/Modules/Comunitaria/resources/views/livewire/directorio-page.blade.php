{{-- Directorio comunitario común (paso 6.2) --}}
@php
    use Modules\Comunitaria\Models\EspacioComunitario;
    use Modules\Comunitaria\Support\EnlaceComunitario;
@endphp
<div class="op-page">
    <header class="d-flex flex-wrap align-items-center gap-2 p-3 border-bottom">
        <h1 class="h5 fw-semibold mb-0">Directorio comunitario</h1>
        @if($this->puedeCrear)
            <div class="ms-auto d-flex gap-2">
                <button type="button" class="btn btn-outline-primary btn-sm" wire:click="abrirAlta('espacio')">
                    <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>Nuevo espacio
                </button>
                <button type="button" class="btn btn-primary btn-sm" wire:click="abrirAlta('entidad')">
                    <x-heroicon-o-plus class="icon-16 me-1" aria-hidden="true"/>Nueva entidad
                </button>
            </div>
        @endif
    </header>

    <section class="p-3 border-bottom" aria-label="Filtros">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small" for="busqueda">Buscar por nombre</label>
                <input id="busqueda" type="search" class="form-control form-control-sm" wire:model.live.debounce.300ms="busqueda">
            </div>
            <div class="col-md-2">
                <label class="form-label small" for="filtroTipo">Tipo</label>
                <select id="filtroTipo" class="form-select form-select-sm" wire:model.live="filtroTipo">
                    <option value="todos">Todos</option>
                    <option value="espacio">Espacios</option>
                    <option value="entidad">Entidades</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small" for="filtroSector">Sector</label>
                <select id="filtroSector" class="form-select form-select-sm" wire:model.live="filtroSector">
                    <option value="">Todos</option>
                    @foreach($this->catalogo('sector') as $clave => $etiqueta)
                        <option value="{{ $clave }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small" for="filtroTematica">Temática</label>
                <select id="filtroTematica" class="form-select form-select-sm" wire:model.live="filtroTematica">
                    <option value="">Todas</option>
                    @foreach($this->catalogo('tematica') as $clave => $etiqueta)
                        <option value="{{ $clave }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <div class="form-check">
                    <input id="soloMiCentro" type="checkbox" class="form-check-input" wire:model.live="soloMiCentro">
                    <label class="form-check-label small" for="soloMiCentro">Con vínculo de mi centro</label>
                </div>
            </div>
        </div>
    </section>

    <section class="p-3">
        @if($this->resultados->isEmpty())
            <x-op.empty icono="magnifying-glass">No hay espacios ni entidades con esos filtros.</x-op.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <caption class="visually-hidden">Espacios y entidades del directorio</caption>
                    <thead class="table-light">
                        <tr><th>Nombre</th><th>Tipo</th><th>Clasificación</th><th>Dirección</th></tr>
                    </thead>
                    <tbody>
                        @foreach($this->resultados as $elemento)
                            @php $esEspacio = $elemento instanceof EspacioComunitario; @endphp
                            <tr wire:key="{{ $esEspacio ? 'es' : 'en' }}-{{ $elemento->id }}">
                                <td><a href="{{ EnlaceComunitario::deElemento($elemento) }}" wire:navigate class="fw-semibold">{{ $elemento->nombre }}</a></td>
                                <td>{{ $esEspacio ? 'Espacio' : 'Entidad' }}</td>
                                <td class="small text-body-secondary">
                                    {{ $esEspacio ? ($this->catalogo('tipo_espacio')[$elemento->tipo_espacio] ?? $elemento->tipo_espacio) : ($this->catalogo('sector')[$elemento->sector] ?? $elemento->sector) }}
                                </td>
                                <td class="small text-body-secondary">{{ $elemento->direccion ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if($altaAbierta)
        <div class="modal-backdrop fade show"></div>
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="alta-titulo">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="alta-titulo">{{ $altaTipo === 'espacio' ? 'Nuevo espacio comunitario' : 'Nueva entidad' }} · paso {{ $paso }} de 2</h2>
                        <button type="button" class="btn-close" wire:click="cerrarAlta" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        @if($paso === 1)
                            <div class="row g-3">
                                <div class="col-md-8">
                                    <label class="form-label" for="alta-nombre">Nombre</label>
                                    <input id="alta-nombre" type="text" class="form-control @error('datos.nombre') is-invalid @enderror" wire:model="datos.nombre">
                                    @error('datos.nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                @if($altaTipo === 'espacio')
                                    <div class="col-md-4">
                                        <label class="form-label" for="alta-tipo-espacio">Tipo de espacio</label>
                                        <select id="alta-tipo-espacio" class="form-select @error('datos.tipo_espacio') is-invalid @enderror" wire:model="datos.tipo_espacio">
                                            <option value="">Elige…</option>
                                            @foreach($this->catalogo('tipo_espacio') as $clave => $etiqueta)
                                                <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                            @endforeach
                                        </select>
                                        @error('datos.tipo_espacio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="alta-convoca">Quién lo convoca o dinamiza</label>
                                        <input id="alta-convoca" type="text" class="form-control" wire:model="datos.convoca_texto">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label" for="alta-periodicidad">Periodicidad habitual</label>
                                        <input id="alta-periodicidad" type="text" class="form-control" wire:model="datos.periodicidad_texto" placeholder="Primer martes de mes">
                                    </div>
                                    <fieldset class="col-12">
                                        <legend class="form-label">Temáticas</legend>
                                        <div class="d-flex flex-wrap gap-3">
                                            @foreach($this->catalogo('tematica') as $clave => $etiqueta)
                                                <div class="form-check">
                                                    <input id="tem-{{ $clave }}" type="checkbox" class="form-check-input" value="{{ $clave }}" wire:model="tematicas">
                                                    <label class="form-check-label" for="tem-{{ $clave }}">{{ $etiqueta }}</label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </fieldset>
                                @else
                                    <div class="col-md-4">
                                        <label class="form-label" for="alta-tipo-entidad">Tipo de entidad</label>
                                        <select id="alta-tipo-entidad" class="form-select @error('datos.tipo_entidad') is-invalid @enderror" wire:model="datos.tipo_entidad">
                                            <option value="">Elige…</option>
                                            @foreach($this->catalogo('tipo_entidad') as $clave => $etiqueta)
                                                <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                            @endforeach
                                        </select>
                                        @error('datos.tipo_entidad') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="alta-sector">Sector</label>
                                        <select id="alta-sector" class="form-select @error('datos.sector') is-invalid @enderror" wire:model="datos.sector">
                                            <option value="">Elige…</option>
                                            @foreach($this->catalogo('sector') as $clave => $etiqueta)
                                                <option value="{{ $clave }}">{{ $etiqueta }}</option>
                                            @endforeach
                                        </select>
                                        @error('datos.sector') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="alta-nif">NIF</label>
                                        <input id="alta-nif" type="text" class="form-control" wire:model="datos.nif">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="alta-telefono">Teléfono general</label>
                                        <input id="alta-telefono" type="tel" class="form-control" wire:model="datos.telefono">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="alta-email">Correo general</label>
                                        <input id="alta-email" type="email" class="form-control @error('datos.email') is-invalid @enderror" wire:model="datos.email">
                                        @error('datos.email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    </div>
                                @endif
                                <div class="col-md-8">
                                    <label class="form-label" for="alta-direccion">Dirección</label>
                                    <input id="alta-direccion" type="text" class="form-control" wire:model="datos.direccion">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="alta-ambito">Ámbito territorial</label>
                                    <select id="alta-ambito" class="form-select" wire:model.live="datos.ambito_tipo">
                                        <option value="">Ciudad</option>
                                        <option value="distrito">Distrito</option>
                                        <option value="barrio">Barrio</option>
                                    </select>
                                </div>
                                @if(filled($datos['ambito_tipo'] ?? null))
                                    <div class="col-md-6">
                                        <label class="form-label" for="alta-ambito-id">{{ $datos['ambito_tipo'] === 'barrio' ? 'Barrio' : 'Distrito' }}</label>
                                        <select id="alta-ambito-id" class="form-select" wire:model="datos.ambito_id">
                                            <option value="">Elige…</option>
                                            @foreach($this->ambitos()[$datos['ambito_tipo']] ?? [] as $id => $nombre)
                                                <option value="{{ $id }}">{{ $nombre }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                <div class="col-12">
                                    <label class="form-label" for="alta-descripcion">Descripción</label>
                                    <textarea id="alta-descripcion" class="form-control" rows="2" wire:model="datos.descripcion"></textarea>
                                </div>
                            </div>
                        @else
                            @if($duplicados !== [])
                                <div class="alert alert-warning" role="status">
                                    <p class="fw-semibold mb-1">Puede que ya exista en el directorio:</p>
                                    <ul class="mb-1">
                                        @foreach($duplicados as $duplicado)
                                            <li><a href="{{ $duplicado['url'] }}" target="_blank" rel="noopener">{{ $duplicado['nombre'] }}</a></li>
                                        @endforeach
                                    </ul>
                                    <p class="small mb-0">Si es el mismo, usa la ficha que ya existe. Si no, puedes seguir.</p>
                                </div>
                            @endif
                            <p class="small text-body-secondary">Primera persona de contacto: será la de referencia. Datos de contacto profesional, sin datos personales sensibles.</p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label" for="c-nombre">Nombre</label>
                                    <input id="c-nombre" type="text" class="form-control @error('contacto.nombre') is-invalid @enderror" wire:model="contacto.nombre">
                                    @error('contacto.nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="c-apellidos">Apellidos</label>
                                    <input id="c-apellidos" type="text" class="form-control" wire:model="contacto.apellidos">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="c-cargo">Cargo o función</label>
                                    <input id="c-cargo" type="text" class="form-control" wire:model="contacto.cargo">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="c-telefono">Teléfono</label>
                                    <input id="c-telefono" type="tel" class="form-control" wire:model="contacto.telefono">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="c-email">Correo</label>
                                    <input id="c-email" type="email" class="form-control @error('contacto.email') is-invalid @enderror" wire:model="contacto.email">
                                    @error('contacto.email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                            </div>
                            @error('contacto') <div class="alert alert-danger mt-3 mb-0" role="alert">{{ $message }}</div> @enderror
                        @endif
                    </div>
                    <div class="modal-footer">
                        @if($paso === 1)
                            <button type="button" class="btn btn-outline-secondary" wire:click="cerrarAlta">Cancelar</button>
                            <button type="button" class="btn btn-primary" wire:click="siguiente">Siguiente</button>
                        @else
                            <button type="button" class="btn btn-outline-secondary" wire:click="anterior">Atrás</button>
                            <button type="button" class="btn btn-primary" wire:click="guardarAlta">Guardar</button>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
