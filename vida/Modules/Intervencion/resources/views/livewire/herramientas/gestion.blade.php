{{-- Herramienta «Gestión» de la Historia Social (páginas grandes, fase 5) --}}
<div>
    @include('intervencion::partials.vincular-cita')
    <div class="card card-body mb-3">
        <h3 class="h6 fw-bold mb-3">Guardar gestión</h3>
        <div class="mb-3">
            <label for="gestion-tipo" class="form-label small fw-semibold mb-1">Tipo de gestión</label>
            <select id="gestion-tipo" wire:model="formGestion.tipo_gestion" class="form-select form-select-sm">
                <option value="">Selecciona...</option>
                <option value="coordinacion">Coordinación con otro servicio</option>
                <option value="tramite">Trámite administrativo</option>
                <option value="mesa_trabajo">Mesa de trabajo</option>
                <option value="contacto_familia">Contacto con familia</option>
                <option value="otro">Otro</option>
            </select>
        </div>
        <div class="mb-3">
            <label for="gestion-interlocutor" class="form-label small fw-semibold mb-1">Recurso / interlocutor</label>
            <input id="gestion-interlocutor" type="text" wire:model="formGestion.recurso_interlocutor" class="form-control form-control-sm" placeholder="Nombre del recurso o persona...">
        </div>
        <div class="mb-3">
            <label for="gestion-descripcion" class="form-label small fw-semibold mb-1">Descripción</label>
            <textarea id="gestion-descripcion" wire:model="formGestion.descripcion" rows="3" class="form-control form-control-sm" placeholder="Describe la gestión realizada..."></textarea>
        </div>
        <div class="d-flex gap-2">
            <button type="button" wire:click="guardarGestion" class="btn btn-primary btn-sm">Guardar gestión</button>
            <button type="button" wire:click="cancelar" class="btn btn-outline-secondary btn-sm">Cancelar</button>
        </div>
    </div>
</div>
