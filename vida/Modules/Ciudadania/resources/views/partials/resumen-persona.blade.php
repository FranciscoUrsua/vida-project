{{--
    Resumen de solo lectura de una persona (Modules\Ciudadania\Support\ResumenPersona), compartido por la
    cabecera de la Historia Social y la del plan (páginas grandes, fase 4). Sin consultas ni edición.
    Parámetro: $resumen (array de ResumenPersona::de).
--}}
<div class="fs-5 fw-bold mb-1">{{ $resumen['nombre'] }}</div>
@if($resumen['nacimiento'])
    <div class="small">{{ $resumen['nacimiento'] }}</div>
@endif
@if($resumen['domicilio'])
    <div class="small">{{ $resumen['domicilio'] }}</div>
@endif
@if($resumen['contacto'] !== [])
    <p class="small text-body-secondary mb-1">{{ implode(' · ', $resumen['contacto']) }}</p>
@endif
