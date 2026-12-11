{{-- Grabar una encuesta de satisfacción (paso 6.2). Sin ningún identificador de la respuesta (RN-05). --}}
<div class="op-page">
    @include('encuestas::livewire.partials.cabecera', ['centro' => $this->centro->nombre])

    <section class="p-3">
        @if($guardada)
            <div class="alert alert-success" role="status">Encuesta guardada. Puedes grabar la siguiente.</div>
        @endif
        @error('grabar') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror

        @if($this->preguntas->isEmpty())
            <x-op.empty icono="clipboard-document-list">No hay ninguna versión de la encuesta publicada.</x-op.empty>
        @elseif($enResumen)
            {{-- Resumen para comparar con la hoja antes de guardar (RN-12) --}}
            <div class="card">
                <div class="card-body">
                    <h2 class="h6 fw-semibold">Revisa lo grabado antes de guardar</h2>
                    <p class="text-body-secondary small">Compáralo con la hoja. Una vez guardada, la encuesta no se puede corregir.</p>
                    <dl class="row mb-3">
                        <dt class="col-sm-4">Canal</dt>
                        <dd class="col-sm-8">{{ \Modules\Encuestas\Enums\CanalEncuesta::from($canal)->label() }}</dd>
                        @if($canal === 'papel')
                            <dt class="col-sm-4">Folio</dt>
                            <dd class="col-sm-8 font-monospace">{{ $folio }}</dd>
                        @endif
                        <dt class="col-sm-4">Responde</dt>
                        <dd class="col-sm-8">{{ \Modules\Encuestas\Enums\QuienResponde::from($responde)->label() }}</dd>
                        <dt class="col-sm-4">Prestación o actividad</dt>
                        <dd class="col-sm-8">{{ $this->opciones['prestaciones'][$contexto] ?? $this->opciones['actividades'][$contexto] ?? 'Ninguna' }}</dd>
                    </dl>
                    <table class="table table-sm align-middle">
                        <caption class="visually-hidden">Respuestas grabadas</caption>
                        <thead class="table-light"><tr><th>Pregunta</th><th class="text-end">Respuesta</th></tr></thead>
                        <tbody>
                            @foreach($this->preguntas as $pregunta)
                                <tr wire:key="res-{{ $pregunta->codigo }}">
                                    <td>{{ $loop->iteration }}. {{ $pregunta->texto }}</td>
                                    <td class="text-end fw-semibold text-nowrap">{{ $this->textoRespuesta($pregunta) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div class="d-flex gap-2 justify-content-end">
                        <button type="button" class="btn btn-outline-secondary" wire:click="corregir">Corregir</button>
                        <button type="button" class="btn btn-primary" wire:click="confirmar" wire:loading.attr="disabled" wire:target="confirmar">Confirmar y guardar</button>
                    </div>
                </div>
            </div>
        @else
            <form wire:submit="continuar" class="card">
                <div class="card-body">
                    <fieldset class="mb-3">
                        <legend class="form-label fw-semibold fs-6">Canal</legend>
                        <div class="btn-group" role="group">
                            <input type="radio" class="btn-check" id="canal-papel" value="papel" wire:model.live="canal">
                            <label class="btn btn-outline-primary" for="canal-papel">Hoja en papel</label>
                            <input type="radio" class="btn-check" id="canal-entrevista" value="entrevista" wire:model.live="canal">
                            <label class="btn btn-outline-primary" for="canal-entrevista">Entrevista</label>
                        </div>
                    </fieldset>

                    @if($canal === 'papel')
                        <div class="mb-3 col-sm-4">
                            <label class="form-label fw-semibold" for="folio">Folio de la hoja</label>
                            <input id="folio" type="text" autocomplete="off" spellcheck="false" @class(['form-control font-monospace text-uppercase', 'is-invalid' => $errors->has('folio')]) wire:model.blur="folio" placeholder="XXXX-XXXX-X" aria-describedby="folio-ayuda">
                            @error('folio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            <div id="folio-ayuda" class="form-text">Está al pie de la hoja.</div>
                        </div>
                    @else
                        <div class="alert alert-info" role="note">
                            Lee cada pregunta y sus opciones tal como están escritas, sin interpretarlas ni explicarlas. Es preferible que la entrevista la haga un profesional distinto del que atiende habitualmente a la persona.
                        </div>
                    @endif

                    <div class="row g-3 mb-3">
                        <fieldset class="col-sm-6">
                            <legend class="form-label fw-semibold fs-6">Responde</legend>
                            @foreach(\Modules\Encuestas\Enums\QuienResponde::cases() as $opcion)
                                <div class="form-check">
                                    <input type="radio" @class(['form-check-input', 'is-invalid' => $errors->has('responde')]) id="responde-{{ $opcion->value }}" value="{{ $opcion->value }}" wire:model="responde">
                                    <label class="form-check-label" for="responde-{{ $opcion->value }}">{{ $opcion->label() }}</label>
                                </div>
                            @endforeach
                            @error('responde') <div class="text-danger small">{{ $message }}</div> @enderror
                        </fieldset>
                        <div class="col-sm-6">
                            @include('encuestas::livewire.partials.contexto', ['ayuda' => 'La que figure en la hoja, si la hay.'])
                        </div>
                    </div>

                    <p class="small text-body-secondary">Marca un valor o NS/NC en cada pregunta. Si en la hoja está en blanco, marca NS/NC.</p>
                    @error('preguntas') <div class="alert alert-danger" role="alert">{{ $message }}</div> @enderror
                    @foreach($this->preguntas as $pregunta)
                        <fieldset class="border-top pt-3 mb-3" wire:key="p-{{ $pregunta->codigo }}">
                            <legend class="fs-6 mb-2">{{ $loop->iteration }}. {{ $pregunta->texto }}</legend>
                            @if($pregunta->ayuda)
                                <p class="small text-body-secondary">{{ $pregunta->ayuda }}</p>
                            @endif
                            <div class="d-flex flex-wrap gap-1" role="radiogroup" aria-label="{{ $pregunta->texto }}" @error('respuestas.'.$pregunta->codigo) aria-invalid="true" aria-describedby="error-{{ $pregunta->codigo }}" @enderror>
                                @if($pregunta->tipo === \Modules\Encuestas\Enums\TipoPregunta::Escala010)
                                    @for($n = 0; $n <= 10; $n++)
                                        <input type="radio" class="btn-check" id="r-{{ $pregunta->codigo }}-{{ $n }}" name="r-{{ $pregunta->codigo }}" value="{{ $n }}" wire:model="respuestas.{{ $pregunta->codigo }}">
                                        <label class="btn btn-outline-primary" for="r-{{ $pregunta->codigo }}-{{ $n }}">{{ $n }}</label>
                                    @endfor
                                @else
                                    @foreach($this->opcionesDe($pregunta) as $opcion)
                                        <input type="radio" class="btn-check" id="r-{{ $pregunta->codigo }}-{{ $opcion['valor'] }}" name="r-{{ $pregunta->codigo }}" value="{{ $opcion['valor'] }}" wire:model="respuestas.{{ $pregunta->codigo }}">
                                        <label class="btn btn-outline-primary" for="r-{{ $pregunta->codigo }}-{{ $opcion['valor'] }}">{{ $opcion['etiqueta'] }}</label>
                                    @endforeach
                                @endif
                                <input type="radio" class="btn-check" id="r-{{ $pregunta->codigo }}-nsnc" name="r-{{ $pregunta->codigo }}" value="nsnc" wire:model="respuestas.{{ $pregunta->codigo }}">
                                <label class="btn btn-outline-secondary ms-sm-2" for="r-{{ $pregunta->codigo }}-nsnc">NS/NC</label>
                            </div>
                            @error('respuestas.'.$pregunta->codigo) <div id="error-{{ $pregunta->codigo }}" class="text-danger small mt-1">{{ $message }}</div> @enderror
                        </fieldset>
                    @endforeach

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Continuar</button>
                    </div>
                </div>
            </form>
        @endif
    </section>
</div>
