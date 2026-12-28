<?php

namespace Modules\Agenda\Livewire\Citas\Concerns;

use App\Models\Ciudadano;
use App\Models\Scopes\AmbitoUoScope;
use App\Support\FechaCorta;
use Illuminate\Support\Facades\Auth;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Services\Citas\BuscadorPersonasCita;

/**
 * «Tengo cita y no sé cuándo» (diseño §3.5): próximas citas de una persona en cualquier centro,
 * con los datos del historial de la ficha (§6 bis). Las de este centro se abren en la agenda;
 * las de otros, en lectura con el centro y su dirección. Una persona protegida que el usuario no
 * puede ver sale sin datos ni citas (F4-1).
 */
trait BuscaCitasEnAgenda
{
    public string $busquedaCitas = '';

    /** @var list<array{id: int, nombre: string|null, restringido: bool, citas: list<array<string, mixed>>}>|null */
    public ?array $resultadosCitas = null;

    public function abrirBuscador(): void
    {
        $this->cerrarPanel();
        $this->panel = 'buscar';
    }

    public function buscarCitas(): void
    {
        $buscador = app(BuscadorPersonasCita::class);
        $usuario = Auth::user();

        $personas = $buscador->buscar($this->busquedaCitas, $usuario, 10);

        // Por teléfono exacto, con el mismo hash que el alta y el control de duplicados. Como por
        // documento, una persona protegida que no se puede ver sale sin datos (abajo)
        $telefono = (string) preg_replace('/\s+/', '', $this->busquedaCitas);
        if (preg_match('/^\+?\d{9,15}$/', $telefono) === 1) {
            $porTelefono = Ciudadano::withoutGlobalScope(AmbitoUoScope::class)
                ->where('activo', true)
                ->where('telefono_hash', hash('sha256', $telefono))
                ->limit(10)
                ->get();
            $personas = $personas->concat($porTelefono)->unique('id')->values();
        }
        $visibles = $personas->filter(fn (Ciudadano $c) => $buscador->visible($c, $usuario));

        $citas = Cita::query()
            ->whereIn('ciudadano_id', $visibles->pluck('id'))
            ->where('estado', EstadoCita::Confirmada)
            ->where('fecha', '>=', today()->toDateString())
            ->with(['centro', 'profesional.profesional', 'tipoCita:id,etiqueta_publica'])
            ->orderBy('fecha')->orderBy('hora_inicio')
            ->get(['id', 'ciudadano_id', 'centro_id', 'profesional_id', 'tipo_cita_id', 'fecha', 'hora_inicio', 'modalidad', 'estado'])
            ->groupBy('ciudadano_id');

        $this->resultadosCitas = $personas->map(fn (Ciudadano $c) => $buscador->visible($c, $usuario)
            ? [
                'id' => $c->id,
                'nombre' => $c->nombre_completo,
                'restringido' => false,
                'citas' => $citas->get($c->id, collect())->map(fn (Cita $cita) => [
                    'id' => $cita->id,
                    'fecha' => FechaCorta::de($cita->fecha, 'ddd D MMM YYYY'),
                    'hora' => substr((string) $cita->hora_inicio, 0, 5),
                    'profesional' => $cita->profesional?->nombreVisible(),
                    'etiqueta' => $cita->tipoCita->etiqueta_publica,
                    'modalidad' => $cita->modalidad->label(),
                    'de_este_centro' => $cita->centro_id === $this->centroId,
                    'centro' => $cita->centro->nombre,
                    'direccion' => $cita->centro->direccionFormateada(),
                ])->values()->all(),
            ]
            : ['id' => $c->id, 'nombre' => null, 'restringido' => true, 'citas' => []])
            ->values()
            ->all();
    }

    /** «Ver en la agenda»: el día de la cita con su detalle abierto. */
    public function verCitaEnAgenda(int $citaId): void
    {
        $cita = $this->citaDelCentro($citaId);

        $this->fecha = $cita->fecha->toDateString();
        $this->vista = 'dia';
        $this->abrirCita($cita->id);
    }
}
