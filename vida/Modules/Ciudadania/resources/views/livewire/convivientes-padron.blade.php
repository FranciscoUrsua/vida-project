{{--
    Convivientes según el Padrón (Ciudadania\Http\Livewire\ConvivientesPadron).
    El ciudadano marca quién vive de verdad con él; lo no marcado no se guarda (PAD-5).
    Los protegidos del Padrón y las personas que el usuario no puede ver no aparecen.
--}}
<div>
@if($this->puedeGestionar)
    @if($anadidas !== null)
        <div class="alert alert-success" role="status">
            <p class="mb-1 fw-semibold">
                {{ count($anadidas) === 1 ? 'Añadida 1 persona a la unidad de convivencia.' : 'Añadidas '.count($anadidas).' personas a la unidad de convivencia.' }}
            </p>
            @if($anadidas !== [])
                <ul class="mb-0 small">
                    @foreach($anadidas as $persona)
                        <li wire:key="anadida-{{ $persona['id'] }}">
                            <a wire:navigate href="{{ route('ciudadania.ciudadano.cabecera', $persona['id']) }}">{{ $persona['nombre'] }}</a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @else
        <p class="text-body-secondary small mb-3">
            El Padrón puede estar desfasado. Marca solo a quien vive de verdad con {{ $this->titular->nombre }} e indica qué es para {{ $this->titular->nombre }}.
            Las personas que no marques no se guardan.
        </p>

        @if($this->filas === [])
            <p class="small text-body-secondary fst-italic">No hay convivientes que proponer.</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th scope="col" class="w-auto"><span class="visually-hidden">Vive con la persona</span></th>
                            <th scope="col">Persona</th>
                            <th scope="col">Edad</th>
                            <th scope="col">Documento</th>
                            <th scope="col">¿Qué es para {{ $this->titular->nombre }}?</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->filas as $fila)
                            @php $i = $fila['indice']; @endphp
                            <tr wire:key="conviviente-padron-{{ $i }}">
                                <td>
                                    <input type="checkbox" class="form-check-input" id="conviviente-{{ $i }}"
                                           wire:model.live="marcadas.{{ $i }}"
                                           @checked($fila['yaConviviente']) @disabled($fila['yaConviviente'])>
                                </td>
                                <td>
                                    <label for="conviviente-{{ $i }}" class="fw-semibold">{{ $fila['nombre'] }}</label>
                                    @if($fila['yaConviviente'])
                                        <span class="badge rounded-pill bg-secondary-subtle text-secondary-emphasis ms-1">Ya es conviviente</span>
                                    @elseif($fila['yaEnVida'])
                                        <span class="badge rounded-pill bg-info-subtle text-info-emphasis ms-1">Ya está en VIDA</span>
                                    @endif
                                </td>
                                <td>{{ $fila['edad'] !== null ? $fila['edad'].' años' : '—' }}</td>
                                <td class="font-monospace small">{{ $fila['documento'] }}</td>
                                <td>
                                    @unless($fila['yaConviviente'])
                                        <select class="form-select form-select-sm @error('relaciones.'.$i) is-invalid @enderror"
                                                aria-label="Qué es {{ $fila['nombre'] }} para {{ $this->titular->nombre }}"
                                                wire:model="relaciones.{{ $i }}" @disabled(empty($marcadas[$i]))>
                                            <option value="">Elige…</option>
                                            @foreach($this->opcionesRelacion as $valor => $etiqueta)
                                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                                            @endforeach
                                        </select>
                                        @error('relaciones.'.$i) <div class="invalid-feedback">{{ $message }}</div> @enderror
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @error('confirmar') <div class="alert alert-danger py-2 small" role="alert">{{ $message }}</div> @enderror

        {{-- PAD-8 y padrón D2: el Padrón puede ir atrasado, también en el alta --}}
        <button type="button" wire:click="anadirManual" class="btn btn-link btn-sm px-0 mb-3 d-inline-flex align-items-center gap-1">
            <x-heroicon-o-user-plus class="icon-14" aria-hidden="true"/>
            Añadir conviviente que no figura en el Padrón
        </button>

        <div class="d-flex gap-2">
            <button type="button" wire:click="confirmar" class="btn btn-primary btn-sm">Confirmar convivientes</button>
            <button type="button" wire:click="omitir" class="btn btn-outline-secondary btn-sm">Omitir</button>
        </div>
    @endif
@endif
</div>
