<?php

namespace Modules\Agenda\Observers;

use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Services\IncorporacionCuadranteService;

/**
 * B16 (DS-2026-12-03-08): cuando la supervisión verifica un perfil horario (lo guarda, o crea uno
 * ya verificado), el profesional se añade al cuadrante publicado. Un perfil por defecto, pendiente
 * de verificar, no añade nada: lo dice el aviso de PerfilHorarioPorDefectoService.
 */
class PerfilHorarioIncorporacionObserver implements ShouldHandleEventsAfterCommit
{
    public function __construct(private readonly IncorporacionCuadranteService $incorporacion) {}

    public function saved(PerfilHorarioProfesional $perfil): void
    {
        if (! $perfil->activo || $perfil->pendiente_verificar) {
            return;
        }
        if (! $perfil->wasRecentlyCreated && ! $perfil->wasChanged('pendiente_verificar')) {
            return;
        }
        if ($perfil->usuario === null || $perfil->centro === null || ! $this->incorporacion->hayPublicado($perfil->centro)) {
            return;
        }

        $this->incorporacion->incorporar($perfil->usuario, $perfil->centro);
    }
}
