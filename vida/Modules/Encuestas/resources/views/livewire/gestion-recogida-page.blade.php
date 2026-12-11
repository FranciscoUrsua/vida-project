{{-- Gestión de la recogida de encuestas (paso 6.3): recuentos sin ningún resultado de satisfacción --}}
<div class="op-page">
    @include('encuestas::livewire.partials.cabecera', $this->centros->count() > 1 ? [] : ['centro' => $this->centro->nombre])

    @if($this->centros->count() > 1)
        <section class="p-3 border-bottom" aria-label="Centro">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label small" for="selector-centro">Centro</label>
                <select id="selector-centro" class="form-select form-select-sm" wire:model.live="centroId">
                    @foreach($this->centros as $opcion)
                        <option value="{{ $opcion->id }}" @selected($opcion->id === $this->centro->id)>{{ $opcion->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </section>
    @endif

    <section class="p-3 border-bottom">
        <h2 class="h6 fw-semibold">Por mes</h2>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle mb-0">
                <caption class="visually-hidden">Hojas y encuestas por mes, los últimos 12 meses</caption>
                <thead class="table-light">
                    <tr>
                        <th>Mes</th>
                        <th class="text-end">Hojas impresas</th>
                        <th class="text-end">Grabadas</th>
                        <th class="text-end">Pendientes</th>
                        <th class="text-end">Anuladas</th>
                        <th class="text-end">Encuestas en papel</th>
                        <th class="text-end">Entrevistas</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($this->resumen as $fila)
                        <tr wire:key="mes-{{ $fila['periodo'] }}">
                            <td class="text-nowrap">{{ $this->etiquetaMes($fila['periodo']) }}</td>
                            <td class="text-end">{{ $fila['impresos'] }}</td>
                            <td class="text-end">{{ $fila['grabados'] }}</td>
                            <td class="text-end">{{ $fila['pendientes'] }}</td>
                            <td class="text-end">{{ $fila['anulados'] }}</td>
                            <td class="text-end">{{ $fila['por_canal']['papel'] }}</td>
                            <td class="text-end">{{ $fila['por_canal']['entrevista'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="small text-body-secondary mt-2 mb-0">Pendientes y anuladas cuentan en el mes de impresión de la hoja; grabadas, en el mes en que se grabaron.</p>
    </section>

    <section class="p-3 border-bottom">
        <div class="d-flex flex-wrap align-items-end gap-2 mb-2">
            <h2 class="h6 fw-semibold mb-0">Por profesional</h2>
            <div class="ms-auto">
                <label class="visually-hidden" for="mes">Mes</label>
                <select id="mes" class="form-select form-select-sm" wire:model.live="mes">
                    @foreach($this->mesesElegibles() as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        @if($this->profesionales->isEmpty())
            <x-op.empty icono="users">Nadie imprimió ni grabó encuestas ese mes.</x-op.empty>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <caption class="visually-hidden">Hojas impresas y encuestas grabadas por profesional en el mes</caption>
                    <thead class="table-light">
                        <tr><th>Profesional</th><th class="text-end">Hojas impresas</th><th class="text-end">Encuestas en papel</th><th class="text-end">Entrevistas</th></tr>
                    </thead>
                    <tbody>
                        @foreach($this->profesionales as $fila)
                            <tr wire:key="prof-{{ $fila['usuario']->id }}">
                                <td>{{ $fila['usuario']->nombreVisible() }}</td>
                                <td class="text-end">{{ $fila['hojas_impresas'] }}</td>
                                <td class="text-end">{{ $fila['por_canal']['papel'] }}</td>
                                <td class="text-end">{{ $fila['por_canal']['entrevista'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="p-3">
        <h2 class="h6 fw-semibold">Folios pendientes de grabar <span class="badge text-bg-light border">{{ $this->totalPendientes }}</span></h2>
        @if($aviso)
            <div class="alert alert-success" role="status">{{ $aviso }}</div>
        @endif
        @if($this->pendientes->isEmpty())
            <x-op.empty icono="document-check">No hay folios pendientes.</x-op.empty>
        @else
            @if($this->totalPendientes > $this->pendientes->count())
                <p class="small text-body-secondary">Se muestran los {{ $this->pendientes->count() }} más antiguos.</p>
            @endif
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <caption class="visually-hidden">Folios impresos y aún no grabados</caption>
                    <thead class="table-light"><tr><th>Folio</th><th>Impreso en</th><th class="text-end"><span class="visually-hidden">Acciones</span></th></tr></thead>
                    <tbody>
                        @foreach($this->pendientes as $folio)
                            <tr wire:key="folio-{{ $folio->id }}">
                                <td class="font-monospace">{{ \Modules\Encuestas\Support\FolioGenerator::formatear($folio->codigo) }}</td>
                                <td class="text-nowrap">{{ $this->etiquetaMes($folio->periodo_impresion->toDateString()) }}</td>
                                <td class="text-end">
                                    @can('anular', $folio)
                                        <button type="button" class="btn btn-outline-danger btn-sm" wire:click="pedirAnulacion({{ $folio->id }})">Anular</button>
                                    @endcan
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if($anulandoId)
        <div class="modal-backdrop fade show"></div>
        <div class="modal fade show d-block" tabindex="-1" role="dialog" aria-modal="true" aria-labelledby="modal-anular-titulo">
            <div class="modal-dialog modal-dialog-centered">
                <form class="modal-content border-0 shadow" wire:submit="anular">
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="modal-anular-titulo">Anular folio</h2>
                        <button type="button" class="btn-close" wire:click="cancelarAnulacion" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <p>La hoja se da por perdida o estropeada y ya no se podrá grabar.</p>
                        <label class="form-label" for="motivo">Motivo</label>
                        <textarea id="motivo" rows="3" maxlength="{{ \Modules\Encuestas\Services\FolioService::MAXIMO_MOTIVO }}" @class(['form-control', 'is-invalid' => $errors->has('motivo')]) wire:model="motivo"></textarea>
                        @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" wire:click="cancelarAnulacion">Volver</button>
                        <button type="submit" class="btn btn-danger">Anular folio</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
