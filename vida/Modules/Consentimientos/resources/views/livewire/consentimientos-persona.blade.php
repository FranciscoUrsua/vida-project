{{-- Tarjeta «Consentimientos» de la ficha (paso 7.1 y 7.2 de consentimientos): lista con revisar, revocar y anular; generar, registrar y requisitos van en sus componentes. --}}
<div class="card card-body mb-3" id="ficha-consentimientos">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h6 fw-semibold d-flex align-items-center gap-2 mb-0">
            <x-heroicon-o-document-check class="icon-16" aria-hidden="true"/>
            Consentimientos
        </h2>
        <div class="d-flex flex-wrap gap-2">
            <livewire:consentimientos.generar-consentimiento :ciudadano-id="$ciudadanoId" wire:key="generar-{{ $ciudadanoId }}" />
            <livewire:consentimientos.registrar-firmado :ciudadano-id="$ciudadanoId" wire:key="registrar-{{ $ciudadanoId }}" />
        </div>
    </div>

    @if($aviso)
        <div class="alert alert-success py-2 small" role="status">{{ $aviso }}</div>
    @endif
    @error('accion') <div class="alert alert-danger py-2 small" role="alert">{{ $message }}</div> @enderror

    @if($this->candidatosProteccion->isNotEmpty())
        <section class="border rounded p-3 mb-3" aria-labelledby="propuesta-proteccion-titulo">
            <h3 id="propuesta-proteccion-titulo" class="fs-6 fw-semibold">Valore la protección especial</h3>
            <p class="small text-body-secondary">El consentimiento ya está revisado. Se registró por la vía del art. 156: valore si estas personas necesitan protección especial. Con ella, solo quien gestiona a la persona en su centro la verá con sus datos.</p>
            @foreach($this->candidatosProteccion as $candidato)
                <form wire:key="proteger-{{ $candidato->id }}" wire:submit="proteger({{ $candidato->id }})" class="mb-3">
                    <label for="proteger-motivo-{{ $candidato->id }}" class="form-label">Motivo para proteger a {{ $this->nombre($candidato) }}</label>
                    <textarea id="proteger-motivo-{{ $candidato->id }}" wire:model="motivosProteccion.{{ $candidato->id }}" rows="2" class="form-control form-control-sm @error('motivosProteccion.'.$candidato->id) is-invalid @enderror"></textarea>
                    @error('motivosProteccion.'.$candidato->id) <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <button type="submit" class="btn btn-outline-danger btn-sm mt-2" wire:loading.attr="disabled">Marcar protección especial</button>
                </form>
            @endforeach
            <button type="button" wire:click="cerrarPropuesta" class="btn btn-outline-secondary btn-sm">Continuar sin marcar</button>
        </section>
    @endif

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
                                    <button type="button" wire:click="$dispatchTo('consentimientos.registrar-firmado', 'abrir-subir', { codigo: '{{ $consentimiento->codigo_hoja }}' })" class="btn btn-outline-secondary btn-sm">Subir firmado</button>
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

    <livewire:consentimientos.requisitos-persona-card :ciudadano-id="$ciudadanoId" wire:key="requisitos-{{ $ciudadanoId }}" />

    @if($modal === 'revocar')
        @include('consentimientos::livewire.partials.modal', [
            'idModal' => 'modal-revocar-consentimiento',
            'titulo' => 'Revocar consentimiento',
            'accion' => 'revocar',
            'boton' => 'Revocar',
            'cuerpo' => 'consentimientos::livewire.partials.cuerpo-motivo',
        ])
    @elseif($modal === 'anular')
        @include('consentimientos::livewire.partials.modal', [
            'idModal' => 'modal-anular-consentimiento',
            'titulo' => 'Anular consentimiento',
            'accion' => 'anular',
            'boton' => 'Anular',
            'peligro' => true,
            'cuerpo' => 'consentimientos::livewire.partials.cuerpo-motivo',
        ])
    @endif
</div>
