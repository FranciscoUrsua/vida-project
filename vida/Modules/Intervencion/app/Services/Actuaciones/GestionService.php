<?php

namespace Modules\Intervencion\Services\Actuaciones;

use DomainException;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Models\Apunte;

/**
 * Registra gestiones y coordinaciones (trámites, contactos con otros servicios o con la familia)
 * como apunte de la Historia Social (páginas grandes, fase 5). Es el único punto de escritura de
 * las gestiones de la caja de herramientas.
 */
class GestionService
{
    /**
     * Guarda la gestión como apunte para profesionales.
     *
     * @param ContextoActuacion $contexto Historia, autor, plan y cita.
     * @param string $tipoGestion Clave del tipo de gestión (coordinación, trámite…), tal como la elige el formulario.
     * @param string $interlocutor Recurso o persona con quien se gestiona.
     * @param string $descripcion Descripción de la gestión.
     *
     * @return Apunte
     *
     * @throws DomainException Si el autor no puede actuar en el centro de la operación (RN-15).
     */
    public function registrar(ContextoActuacion $contexto, string $tipoGestion, string $interlocutor, string $descripcion): Apunte
    {
        $contexto->exigirActuacion();

        return Apunte::create($contexto->datosApunte() + [
            'tipo' => TipoApunte::GestionCoordinacion,
            // Mismo formato de texto que antes de la fase 5: los apuntes ya guardados se leen igual
            'contenido' => trim("Tipo: {$tipoGestion}\nInterlocutor: {$interlocutor}\n{$descripcion}"),
            'visibilidad' => VisibilidadApunte::Profesionales,
        ]);
    }
}
