{{-- Tarjeta «Consentimientos» de la ficha (paso 7.1 y 7.2 de consentimientos): lista, requisitos en sus centros y circuito en papel. --}}
<div class="card card-body mb-3" id="ficha-consentimientos">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h6 fw-semibold d-flex align-items-center gap-2 mb-0">
            <x-heroicon-o-document-check class="icon-16" aria-hidden="true"/>
            Consentimientos
        </h2>
        @if($this->tiposDisponibles->isNotEmpty())
            <div class="d-flex flex-wrap gap-2">
                <button type="button" wire:click="abrirGenerar" class="btn btn-outline-primary btn-sm">Generar documento</button>
                @if($this->hojasPendientes->isNotEmpty())
                    <button type="button" wire:click="abrirSubir" class="btn btn-outline-secondary btn-sm">Subir firmado</button>
                @endif
                <button type="button" wire:click="abrirExistente" class="btn btn-outline-secondary btn-sm">Registrar existente</button>
            </div>
        @endif
    </div>

    @if($aviso)
        <div class="alert alert-success py-2 small" role="status">{{ $aviso }}</div>
    @endif
    @error('accion') <div class="alert alert-danger py-2 small" role="alert">{{ $message }}</div> @enderror

    @if($this->consentimientos->isEmpty())
        <x-op.empty icono="document-check">No hay consentimientos registrados de esta persona.</x-op.empty>
    @else
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <caption class="visually-hidden">Consentimientos de la persona</caption>
                <thead>
                    <tr>
                        <th scope="col">Tipo</th>
                        <th scope="col">Propietario</th>
                        <th scope="col">Estado</th>
                        <th scope="col">Vigencia</th>
                        <th scope="col">Otorgantes</th>
                        <th scope="col"><span class="visually-hidden">Acciones</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($this->consentimientos as $consentimiento)
                        @php($url = $this->urlFirmado($consentimiento))
                        <tr wire:key="consentimiento-{{ $consentimiento->id }}">
                            <td>
                                {{ $consentimiento->tipo->nombre }}
                                @if($consentimiento->version !== null && ! $consentimiento->version->validada)
                                    <span class="badge text-bg-warning">Borrador</span>
                                @elseif($consentimiento->esModeloExterno())
                                    <span class="badge text-bg-light">Modelo externo</span>
                                @endif
                                @if($consentimiento->via !== null)
                                    <span class="d-block small text-body-secondary">{{ $consentimiento->via->etiqueta() }}</span>
                                @endif
                            </td>
                            <td class="small text-body-secondary">{{ $consentimiento->tipo->nombrePropietario() }}</td>
                            <td><span class="badge {{ $consentimiento->estado->tono()->clasesSuave() }}">{{ $consentimiento->estado->etiqueta() }}</span></td>
                            <td class="small text-nowrap">
                                @if($consentimiento->estado === \Modules\Consentimientos\Enums\EstadoConsentimiento::PendienteFirma && $consentimiento->pendiente_hasta)
                                    Hasta el {{ $consentimiento->pendiente_hasta->format('d/m/Y') }}
                                    <span class="d-block text-body-secondary">Hoja {{ \App\Support\FolioGenerator::formatear((string) $consentimiento->codigo_hoja) }}</span>
                                @elseif($consentimiento->vigente_desde)
                                    Desde el {{ $consentimiento->vigente_desde->format('d/m/Y') }}
                                    @if($consentimiento->vigente_hasta)
                                        <span class="d-block">hasta el {{ $consentimiento->vigente_hasta->copy()->subDay()->format('d/m/Y') }}</span>
                                    @endif
                                @else
                                    —
                                @endif
                            </td>
                            <td class="small">
                                @foreach($consentimiento->otorgantes as $otorgante)
                                    <span class="d-block">
                                        {{ $otorgante->entidad ?? $this->nombre($otorgante->ciudadano) }}
                                        @if($otorgante->firmo === false)
                                            <span class="text-body-secondary">(no firmó)</span>
                                        @endif
                                    </span>
                                @endforeach
                            </td>
                            <td class="text-end text-nowrap">
                                @if($url)
                                    <a href="{{ $url }}" target="_blank" rel="noopener" class="btn btn-link btn-sm">Documento</a>
                                @endif
                                @if($consentimiento->estado === \Modules\Consentimientos\Enums\EstadoConsentimiento::PendienteFirma && $this->hojasPendientes->has($consentimiento->codigo_hoja))
                                    <button type="button" wire:click="abrirSubir('{{ $consentimiento->codigo_hoja }}')" class="btn btn-outline-secondary btn-sm">Subir firmado</button>
                                @endif
                                @can('revisar', $consentimiento)
                                    @if($consentimiento->estado === \Modules\Consentimientos\Enums\EstadoConsentimiento::PendienteRevision)
                                        <button type="button" wire:click="revisar({{ $consentimiento->id }})" wire:confirm="¿Marcar la hoja como revisada? Pasará a otorgado o denegado según lo registrado." class="btn btn-primary btn-sm">Revisar</button>
                                    @endif
                                @endcan
                                @if($consentimiento->estado === \Modules\Consentimientos\Enums\EstadoConsentimiento::Otorgado && $consentimiento->tipo->naturaleza !== \Modules\Consentimientos\Enums\NaturalezaConsentimiento::Informacion)
                                    @can('revocar', $consentimiento)
                                        <button type="button" wire:click="abrirRevocar({{ $consentimiento->id }})" class="btn btn-outline-secondary btn-sm">Revocar</button>
                                    @endcan
                                @endif
                                @if(in_array($consentimiento->estado, [\Modules\Consentimientos\Enums\EstadoConsentimiento::PendienteFirma, \Modules\Consentimientos\Enums\EstadoConsentimiento::PendienteRevision, \Modules\Consentimientos\Enums\EstadoConsentimiento::Otorgado, \Modules\Consentimientos\Enums\EstadoConsentimiento::Denegado], true))
                                    @can('anular', $consentimiento)
                                        <button type="button" wire:click="abrirAnular({{ $consentimiento->id }})" class="btn btn-outline-danger btn-sm">Anular</button>
                                    @endcan
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    @if($this->requisitos !== [])
        <h3 class="h6 fw-semibold mt-4 mb-2">Requisitos en sus centros</h3>
        <ul class="list-group list-group-flush">
            @foreach($this->requisitos as $fila)
                <li class="list-group-item px-0 d-flex flex-wrap align-items-start gap-2" wire:key="requisito-{{ $fila->centro->id }}-{{ $fila->detalle->requisito->id }}">
                    <span class="badge {{ $fila->detalle->tono()->clasesSuave() }}">{{ $fila->detalle->resultado->estado->etiqueta() }}</span>
                    <span class="flex-grow-1">
                        {{ app(\Modules\Requisitos\Services\VerificadorRequisitos::class)->descripcion($fila->detalle, auth()->user(), $this->persona) }}
                        @if($fila->detalle->resultado->borrador)
                            <span class="badge text-bg-warning">Borrador</span>
                        @endif
                        <span class="d-block small text-body-secondary">{{ $fila->centro->nombre }} · {{ $fila->detalle->requisito->accion->etiqueta() }} · {{ $fila->detalle->requisito->nivel->etiqueta() }}</span>
                        @if($fila->detalle->resultado->motivo)
                            <span class="d-block small text-body-secondary">{{ $fila->detalle->resultado->motivo }}</span>
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    @endif

    {{-- ===== MODALES ===== --}}
    @if($modal !== null)
        <div class="modal fade show d-block" wire:click.self="cerrar" x-data x-on:keydown.escape.window="$wire.cerrar()"
             role="dialog" aria-modal="true" aria-labelledby="modal-consentimiento-titulo" tabindex="-1">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
                <form class="modal-content border-0 shadow" wire:submit="{{ ['generar' => 'generar', 'subir' => 'subir', 'existente' => 'registrarExistente', 'revocar' => 'revocar', 'anular' => 'anular'][$modal] }}">
                    <div class="modal-header">
                        <h2 id="modal-consentimiento-titulo" class="modal-title fs-6">
                            {{ ['generar' => 'Generar documento de consentimiento', 'subir' => 'Subir hoja firmada', 'existente' => 'Registrar consentimiento firmado fuera de VIDA', 'revocar' => 'Revocar consentimiento', 'anular' => 'Anular consentimiento'][$modal] }}
                        </h2>
                        <button type="button" wire:click="cerrar" aria-label="Cerrar" class="btn-close"></button>
                    </div>

                    <div class="modal-body d-flex flex-column gap-3">
                        @error('generar') <div class="alert alert-danger py-2 mb-0" role="alert">{{ $message }}</div> @enderror
                        @error('registro') <div class="alert alert-danger py-2 mb-0" role="alert">{{ $message }}</div> @enderror

                        @if(in_array($modal, ['generar', 'existente'], true))
                            @include('consentimientos::livewire.partials.tipo-y-via')
                        @endif

                        @if($modal === 'generar' && $this->propuesta !== null)
                            @include('consentimientos::livewire.partials.propuesta')
                        @endif

                        @if($modal === 'subir')
                            <div>
                                <label class="form-label" for="cons-hoja">Hoja</label>
                                <select id="cons-hoja" wire:model.live="codigoHoja" class="form-select form-select-sm @error('codigoHoja') is-invalid @enderror">
                                    <option value="">Elige la hoja pendiente…</option>
                                    @foreach($this->hojasPendientes as $codigo => $registros)
                                        <option value="{{ \App\Support\FolioGenerator::formatear((string) $codigo) }}">
                                            {{ \App\Support\FolioGenerator::formatear((string) $codigo) }} · {{ $registros->first()->tipo->nombre }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('codigoHoja') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        @endif

                        @if(($modal === 'subir' && $this->hojaElegida->isNotEmpty()) || ($modal === 'existente' && $this->propuesta instanceof \Modules\Consentimientos\Support\OtorgantesEsperados))
                            @include('consentimientos::livewire.partials.lo-firmado')
                        @elseif($modal === 'existente' && $this->propuesta instanceof \Modules\Consentimientos\Support\Indeterminado)
                            <div class="alert alert-secondary py-2 mb-0" role="status">No se puede saber quién debe firmar: {{ $this->propuesta->motivo }}.</div>
                        @endif

                        @if(in_array($modal, ['revocar', 'anular'], true))
                            <div>
                                <label class="form-label" for="cons-motivo">Motivo</label>
                                <textarea id="cons-motivo" wire:model="motivo" rows="3" class="form-control form-control-sm @error('motivo') is-invalid @enderror"></textarea>
                                @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            @if($modal === 'revocar')
                                <div>
                                    <label class="form-label" for="cons-revocacion">Documento de revocación (opcional)</label>
                                    <input type="file" id="cons-revocacion" wire:model="soporte" class="form-control form-control-sm">
                                </div>
                            @endif
                        @endif
                    </div>

                    <div class="modal-footer">
                        <button type="button" wire:click="cerrar" class="btn btn-outline-secondary btn-sm">Cancelar</button>
                        @if($modal === 'anular')
                            <button type="submit" class="btn btn-danger btn-sm" wire:loading.attr="disabled">Anular</button>
                        @else
                            <button type="submit" class="btn btn-primary btn-sm" wire:loading.attr="disabled">
                                {{ ['generar' => 'Generar e imprimir', 'subir' => 'Registrar la hoja', 'existente' => 'Registrar', 'revocar' => 'Revocar'][$modal] }}
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        </div>
        <div class="modal-backdrop fade show"></div>
    @endif
</div>
