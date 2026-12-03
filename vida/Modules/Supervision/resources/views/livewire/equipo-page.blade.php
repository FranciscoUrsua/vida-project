<div class="op-page">

    <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
        {{-- Filtro «Desactivados» (L9 bis): ahí se reactiva --}}
        <div class="btn-group btn-group-sm" role="group" aria-label="Qué profesionales ver">
            <button type="button" wire:click="filtrar(false)"
                    class="btn btn-outline-secondary {{ ! $verDesactivados ? 'active' : '' }}"
                    aria-pressed="{{ $verDesactivados ? 'false' : 'true' }}">Equipo</button>
            <button type="button" wire:click="filtrar(true)"
                    class="btn btn-outline-secondary {{ $verDesactivados ? 'active' : '' }}"
                    aria-pressed="{{ $verDesactivados ? 'true' : 'false' }}">Desactivados</button>
        </div>
        <button type="button" class="btn btn-primary btn-sm ms-auto" wire:click="abrirModalAlta">
            <x-heroicon-o-user-plus class="icon-16 me-1" aria-hidden="true"/>
            Añadir profesional
        </button>
    </div>

    @if($avisoAlta)
    <div class="alert alert-info d-flex align-items-start gap-2 mx-3 mt-3" role="alert">
        <x-heroicon-o-information-circle class="icon-20 flex-shrink-0 mt-1" aria-hidden="true"/>
        <span>{{ $avisoAlta }}</span>
    </div>
    @endif

    @if($avisoReactivacion)
    <div class="alert alert-success d-flex align-items-start gap-2 mx-3 mt-3" role="status">
        <x-heroicon-o-check-circle class="icon-20 flex-shrink-0 mt-1" aria-hidden="true"/>
        <span>{{ $avisoReactivacion }}</span>
    </div>
    @endif
    @error('reactivar')
    <div class="alert alert-danger mx-3 mt-3" role="alert">{{ $message }}</div>
    @enderror

    @if($verDesactivados)
    <section class="p-3 mt-2">
        @if($this->desactivados->isEmpty())
            <x-op.empty icono="users">No hay profesionales desactivados que puedas reactivar.</x-op.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-op.th-orden columna="nombre" :actual="$ordenarPor" :direccion="$direccion">Profesional</x-op.th-orden>
                            <th>Cargo</th>
                            <th>Desactivado</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->desactivados as $prof)
                        <tr wire:key="desactivado-{{ $prof->id }}">
                            <td class="fw-medium">{{ $prof->nombre_completo }}</td>
                            <td class="text-body-secondary small">{{ $prof->cargo?->nombre ?? '—' }}</td>
                            <td class="text-body-secondary small">{{ $prof->usuario?->desactivado_en?->format('d/m/Y') ?? $prof->fecha_fin?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-end">
                                <button type="button" class="btn btn-outline-success btn-sm"
                                        wire:click="reactivar({{ $prof->id }})"
                                        wire:confirm="¿Reactivar a {{ $prof->nombre_completo }}? Podrá volver a iniciar sesión, pero no recupera sus adscripciones ni sus horarios: hay que adscribirlo de nuevo.">
                                    Reactivar
                                </button>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    @else
    <section class="p-3 mt-2">
        @if($this->profesionales->isEmpty())
            <x-op.empty icono="users">No hay profesionales en este centro.</x-op.empty>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <x-op.th-orden columna="nombre" :actual="$ordenarPor" :direccion="$direccion">Profesional</x-op.th-orden>
                            <th>Cargo</th>
                            <th class="text-end">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($this->profesionales as $prof)
                        <tr wire:key="profesional-{{ $prof->id }}">
                            <td>
                                <button type="button"
                                        class="btn btn-link p-0 text-start fw-medium text-decoration-none text-body"
                                        wire:click="abrirEdicion({{ $prof->id }})">
                                    {{ $prof->nombre_completo }}
                                </button>
                                @if($prof->usuario?->id === auth()->id())
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">Tú</span>
                                @endif
                                {{-- El perfil horario se asocia a la cuenta: sin ella no hay horario ni sorteo --}}
                                @if($prof->usuario === null)
                                    <span class="badge bg-danger-subtle text-danger-emphasis ms-1"
                                          title="Sin cuenta no puede tener horario ni recibir casos. Pide su alta como usuario.">Sin cuenta de usuario</span>
                                @endif
                                @switch($this->estadosHorario[$prof->usuario?->id] ?? null)
                                    @case('no_personalizado')
                                        <span class="badge bg-warning-subtle text-warning-emphasis ms-1">Horario no personalizado</span>
                                        @break
                                    @case('sin_horario')
                                        <span class="badge bg-danger-subtle text-danger-emphasis ms-1">Sin horario en el centro</span>
                                        @break
                                @endswitch
                            </td>
                            <td class="text-body-secondary small">{{ $prof->cargo?->nombre ?? '—' }}</td>
                            <td class="text-end">
                                <div class="d-flex gap-2 justify-content-end">
                                    {{-- Casos de los que es referencia, con «Cambiar referencia» (0.9 bis) --}}
                                    @if($prof->usuario !== null && $this->centroActivo !== null)
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm"
                                            wire:click="verCasos({{ $prof->id }})"
                                            aria-expanded="{{ $casosDeProfesionalId === $prof->id ? 'true' : 'false' }}">
                                        <x-heroicon-o-folder-open class="icon-14 me-1" aria-hidden="true"/>
                                        Casos
                                    </button>
                                    @endif
                                    @if($prof->usuario !== null)
                                    <button type="button"
                                            class="btn btn-outline-secondary btn-sm"
                                            wire:click="abrirModalHorario({{ $prof->id }})">
                                        <x-heroicon-o-clock class="icon-14 me-1" aria-hidden="true"/>
                                        Perfil horario
                                    </button>
                                    @endif
                                    @if($prof->usuario?->id !== auth()->id())
                                    <button type="button"
                                            class="btn btn-outline-danger btn-sm"
                                            wire:click="iniciarBaja({{ $prof->id }})">
                                        Desactivar
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @if($casosDeProfesionalId === $prof->id && $prof->usuario !== null && $this->centroActivo !== null)
                        <tr wire:key="casos-{{ $prof->id }}">
                            <td colspan="3" class="bg-body-tertiary">
                                @livewire('supervision.casos-profesional', ['usuarioId' => $prof->usuario->id, 'centroId' => $this->centroActivo->id], key('casos-equipo-'.$prof->id))
                            </td>
                        </tr>
                        @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
    @endif

    {{-- Modal alta de profesional --}}
    @if($modalAltaAbierto)
    <div class="modal fade show d-block" tabindex="-1" aria-modal="true" role="dialog"
         aria-labelledby="modal-alta-titulo">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-alta-titulo">Añadir profesional</h5>
                    <button type="button" class="btn-close" wire:click="$set('modalAltaAbierto', false)" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="nuevoNombre">Nombre completo <span class="text-danger">*</span></label>
                        <input id="nuevoNombre" type="text"
                               class="form-control @error('nuevoNombre') is-invalid @enderror"
                               wire:model="nuevoNombre" maxlength="255" autofocus>
                        @error('nuevoNombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nuevoCargo">Cargo <span class="text-danger">*</span></label>
                        <select id="nuevoCargo"
                                class="form-select @error('nuevoCargo') is-invalid @enderror"
                                wire:model="nuevoCargo">
                            <option value="">Selecciona un cargo…</option>
                            @foreach($this->cargos as $cargo)
                                <option value="{{ $cargo->id }}">{{ $cargo->nombre }}</option>
                            @endforeach
                        </select>
                        @error('nuevoCargo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nuevoDni">DNI o NIE</label>
                        <input id="nuevoDni" type="text"
                               class="form-control @error('nuevoDni') is-invalid @enderror"
                               wire:model="nuevoDni" maxlength="20" aria-describedby="nuevoDni-ayuda">
                        <div id="nuevoDni-ayuda" class="form-text">Necesario para firmar informes: se compara con el certificado de firma.</div>
                        @error('nuevoDni') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nuevaFechaIncorporacion">Fecha de incorporación <span class="text-danger">*</span></label>
                        <input id="nuevaFechaIncorporacion" type="date"
                               class="form-control @error('nuevaFechaIncorporacion') is-invalid @enderror"
                               wire:model="nuevaFechaIncorporacion">
                        @error('nuevaFechaIncorporacion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                            wire:click="$set('modalAltaAbierto', false)">Cancelar</button>
                    <button type="button" class="btn btn-primary btn-sm"
                            wire:click="crearProfesional" wire:loading.attr="disabled">
                        <span wire:loading wire:target="crearProfesional"
                              class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                        Crear profesional
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- Modal edición de profesional --}}
    @if($modalEdicionAbierto)
    <div class="modal fade show d-block" tabindex="-1" aria-modal="true" role="dialog"
         aria-labelledby="modal-edicion-titulo">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-edicion-titulo">Editar profesional</h5>
                    <button type="button" class="btn-close" wire:click="$set('modalEdicionAbierto', false)" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">

                    {{-- Identidad --}}
                    <div class="row g-3 mb-3">
                        <div class="col-sm-4">
                            <label class="form-label" for="edit-nombre">Nombre <span class="text-danger">*</span></label>
                            <input id="edit-nombre" type="text"
                                   class="form-control @error('editNombre') is-invalid @enderror"
                                   wire:model="editNombre" maxlength="100" autofocus>
                            @error('editNombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="edit-apellido1">Primer apellido <span class="text-danger">*</span></label>
                            <input id="edit-apellido1" type="text"
                                   class="form-control @error('editApellido1') is-invalid @enderror"
                                   wire:model="editApellido1" maxlength="100">
                            @error('editApellido1') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="edit-apellido2">Segundo apellido</label>
                            <input id="edit-apellido2" type="text"
                                   class="form-control @error('editApellido2') is-invalid @enderror"
                                   wire:model="editApellido2" maxlength="100">
                            @error('editApellido2') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-3">
                            <label class="form-label" for="edit-sexo">Sexo <span class="text-danger">*</span></label>
                            <select id="edit-sexo"
                                    class="form-select @error('editSexo') is-invalid @enderror"
                                    wire:model="editSexo">
                                <option value="D">Sin especificar</option>
                                <option value="M">Hombre</option>
                                <option value="F">Mujer</option>
                            </select>
                            @error('editSexo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-5">
                            <label class="form-label" for="edit-cargo">Cargo <span class="text-danger">*</span></label>
                            <select id="edit-cargo"
                                    class="form-select @error('editCargoId') is-invalid @enderror"
                                    wire:model="editCargoId">
                                <option value="">Selecciona…</option>
                                @foreach($this->cargos as $cargo)
                                    <option value="{{ $cargo->id }}">{{ $cargo->nombre }}</option>
                                @endforeach
                            </select>
                            @error('editCargoId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="edit-fecha">Fecha de incorporación <span class="text-danger">*</span></label>
                            <input id="edit-fecha" type="date"
                                   class="form-control @error('editFechaInicio') is-invalid @enderror"
                                   wire:model="editFechaInicio">
                            @error('editFechaInicio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    {{-- Relación y titulación --}}
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="edit-relacion">Tipo de relación <span class="text-danger">*</span></label>
                            <select id="edit-relacion"
                                    class="form-select @error('editTipoRelacionId') is-invalid @enderror"
                                    wire:model="editTipoRelacionId">
                                <option value="">Selecciona…</option>
                                @foreach($this->tiposRelacion as $rel)
                                    <option value="{{ $rel->id }}">{{ $rel->nombre }}</option>
                                @endforeach
                            </select>
                            @error('editTipoRelacionId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="edit-titulacion">Titulación</label>
                            <select id="edit-titulacion"
                                    class="form-select @error('editTitulacionId') is-invalid @enderror"
                                    wire:model="editTitulacionId">
                                <option value="">Sin especificar</option>
                                @foreach($this->titulaciones as $tit)
                                    <option value="{{ $tit->id }}">{{ $tit->nombre }}</option>
                                @endforeach
                            </select>
                            @error('editTitulacionId') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label" for="edit-categoria">Categoría profesional</label>
                            <input id="edit-categoria" type="text"
                                   class="form-control @error('editCategoriaProfesional') is-invalid @enderror"
                                   wire:model="editCategoriaProfesional" maxlength="150"
                                   placeholder="Ej: Nivel A1, Grupo II…">
                            @error('editCategoriaProfesional') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label" for="edit-organizacion">Organización externa</label>
                            <input id="edit-organizacion" type="text"
                                   class="form-control @error('editOrganizacion') is-invalid @enderror"
                                   wire:model="editOrganizacion" maxlength="200"
                                   placeholder="Solo si es empresa externa o voluntario">
                            @error('editOrganizacion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    {{-- Contacto profesional --}}
                    <div class="row g-3">
                        <div class="col-sm-5">
                            <label class="form-label" for="edit-email">Correo profesional</label>
                            <input id="edit-email" type="email"
                                   class="form-control @error('editEmailProfesional') is-invalid @enderror"
                                   wire:model="editEmailProfesional" maxlength="150">
                            @error('editEmailProfesional') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label" for="edit-telefono">Teléfono profesional</label>
                            <input id="edit-telefono" type="text"
                                   class="form-control @error('editTelefonoProfesional') is-invalid @enderror"
                                   wire:model="editTelefonoProfesional" maxlength="30">
                            @error('editTelefonoProfesional') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-sm-3">
                            <label class="form-label" for="edit-extension">Extensión</label>
                            <input id="edit-extension" type="text"
                                   class="form-control @error('editExtension') is-invalid @enderror"
                                   wire:model="editExtension" maxlength="10">
                            @error('editExtension') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                            wire:click="$set('modalEdicionAbierto', false)">Cancelar</button>
                    <button type="button" class="btn btn-primary btn-sm"
                            wire:click="guardarEdicion" wire:loading.attr="disabled">
                        <span wire:loading wire:target="guardarEdicion"
                              class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                        Guardar cambios
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- Modal de desactivación del profesional (RN-20 y RN-22) --}}
    @if($modalBajaAbierto)
    <div class="modal fade show d-block" tabindex="-1" aria-modal="true" role="dialog"
         aria-labelledby="modal-baja-titulo">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-baja-titulo">Desactivar al profesional</h5>
                    <button type="button" class="btn-close" wire:click="$set('modalBajaAbierto', false)" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @if($this->pendientesBaja !== [])
                    <div class="alert alert-warning d-flex align-items-start gap-2 mb-0">
                        <x-heroicon-o-exclamation-triangle class="icon-20 flex-shrink-0 mt-1" aria-hidden="true"/>
                        <div>
                            <p class="mb-2">No se puede desactivar mientras tenga casos o citas pendientes:</p>
                            <ul class="mb-2">
                                @foreach($this->pendientesBaja as $pendiente)
                                <li>{{ $pendiente->descripcion() }}</li>
                                @endforeach
                            </ul>
                            <p class="mb-2">Reparte antes sus casos y reasigna sus citas.</p>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($this->enlacesBaja as $etiqueta => $url)
                                <a href="{{ $url }}" class="btn btn-outline-secondary btn-sm">{{ $etiqueta }}</a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    @else
                    <p class="mb-0">El profesional queda inactivo y, si tiene cuenta, no podrá iniciar sesión. Se cierran sus adscripciones y se conservan todos sus registros.</p>
                    @endif
                    @error('baja') <div class="alert alert-danger mt-3 mb-0">{{ $message }}</div> @enderror
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary btn-sm"
                            wire:click="$set('modalBajaAbierto', false)">Cancelar</button>
                    <button type="button" class="btn btn-danger btn-sm"
                            wire:click="confirmarBaja"
                            @if($this->pendientesBaja !== []) disabled @endif>
                        Desactivar
                    </button>
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

    {{-- Modal perfil horario --}}
    @if($modalHorarioAbierto && $horarioUserId && $this->centroActivo)
    <div class="modal fade show d-block" tabindex="-1" aria-modal="true" role="dialog"
         aria-labelledby="modal-horario-titulo">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header">
                    <h5 class="modal-title" id="modal-horario-titulo">
                        Perfil horario — {{ $horarioNombreProfesional }}
                    </h5>
                    <button type="button" class="btn-close"
                            wire:click="cerrarModalHorario" aria-label="Cerrar"></button>
                </div>
                <div class="modal-body">
                    @livewire('agenda.perfil-horario', [
                        'profesional' => \App\Models\User::find($horarioUserId),
                        'centro'      => $this->centroActivo,
                    ], key('ph-' . $horarioUserId))
                </div>
            </div>
        </div>
    </div>
    <div class="modal-backdrop fade show"></div>
    @endif

</div>
