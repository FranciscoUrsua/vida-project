<?php

namespace Modules\Requisitos\Livewire\Concerns;

use App\Models\Ciudadano;
use Modules\Requisitos\Exceptions\JustificacionRequeridaException;
use Modules\Requisitos\Exceptions\RequisitoNoCumplidoException;
use Modules\Requisitos\Services\VerificadorRequisitos;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoVerificacion;

/**
 * Pantallas de las acciones con requisitos (§7.3): muestran antes el resultado con
 * `<x-requisitos::resultado>`, recogen la justificación y enseñan el rechazo del servicio, que es
 * quien decide (una llamada directa a la acción rechaza igual), sin un 500.
 */
trait VerificaRequisitos
{
    public string $justificacionRequisitos = '';

    /** Resultado previo, sin auditar; null si a la persona no se le exige nada aquí. */
    protected function previaRequisitos(?ContextoAccion $contexto, ?Ciudadano $persona): ?ResultadoVerificacion
    {
        if ($contexto === null || $persona === null) {
            return null;
        }

        $resultado = app(VerificadorRequisitos::class)->verificar($contexto, $persona);

        return $resultado->detalles === [] ? null : $resultado;
    }

    protected function justificacionRequisitos(): ?string
    {
        return trim($this->justificacionRequisitos) === '' ? null : trim($this->justificacionRequisitos);
    }

    /**
     * Ejecuta la acción con la justificación escrita; si un requisito la rechaza, deja el mensaje en
     * el formulario y devuelve null.
     *
     * @template T
     *
     * @param callable(?string): T $accion
     *
     * @return T|null
     */
    protected function conRequisitos(callable $accion): mixed
    {
        $this->resetErrorBag(['justificacionRequisitos', 'requisitos']);

        try {
            return $accion($this->justificacionRequisitos());
        } catch (JustificacionRequeridaException $e) {
            $this->addError('justificacionRequisitos', $e->getMessage());
        } catch (RequisitoNoCumplidoException $e) {
            $this->addError('requisitos', $e->getMessage());
        }

        return null;
    }
}
