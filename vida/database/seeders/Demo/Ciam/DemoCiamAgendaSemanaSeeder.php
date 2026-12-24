<?php

namespace Database\Seeders\Demo\Ciam;

use App\Models\Ciudadano;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Modules\Agenda\Enums\EstadoCuadrante;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\CuadranteMes;
use Modules\Agenda\Models\PerfilHorarioProfesional;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Agenda\Services\Citas\ProfesionalesConCita;
use Modules\Agenda\Services\CuadranteGeneratorService;
use Modules\Agenda\Services\CuadrantePublicadorService;
use Modules\Agenda\Services\PerfilHorarioPorDefectoService;
use Modules\Centro\Models\Centro;
use RuntimeException;

/**
 * Tres citas por profesional y día laborable de la semana de referencia del mundo.
 * Conserva huecos libres, excluye urgencias y utiliza los servicios de cuadrantes y citación.
 */
class DemoCiamAgendaSemanaSeeder extends EscenasCiam
{
    private const CITAS_POR_DIA = 3;

    /** Margen para no citar hoy un hueco que empieza ya. */
    private const MINUTOS_MARGEN_HOY = 60;

    /** Personas ficticias del CIAM, mujeres adultas. */
    private const PERSONAS_CIAM = [
        ['Ana', 'Castro', 'Vega', '1979-05-14'], ['Marisol', 'Benito', 'Rey', '1965-11-02'],
        ['Patricia', 'Romero', 'Santos', '1990-01-27'], ['Lorena', 'Pascual', 'Hidalgo', '1986-08-19'],
        ['Fátima', 'El Amrani', 'Bouzid', '1992-03-08'], ['Sandra', 'Molina', 'Arias', '1983-12-11'],
        ['Gloria', 'Cabrera', 'León', '1958-06-30'], ['Verónica', 'Esteban', 'Rojas', '1995-09-04'],
        ['Daniela', 'Quintero', 'Patiño', '1988-02-21'], ['Raquel', 'Marcos', 'Sanz', '1976-10-16'],
        ['Susana', 'Peña', 'Carrasco', '1969-04-09'], ['Yasmina', 'Rahmani', 'Saidi', '1998-07-25'],
        ['Milagros', 'Vargas', 'Huamán', '1981-01-13'], ['Cristina', 'Lorenzo', 'Blanco', '1993-05-29'],
        ['Eva', 'Montero', 'Aguado', '1972-08-07'], ['Mónica', 'Vicente', 'Bravo', '1985-11-23'],
        ['Rosa María', 'Caballero', 'Mora', '1961-03-17'], ['Andrea', 'Ibáñez', 'Cortés', '1997-12-02'],
    ];

    /** Personas ficticias del CSS. */
    private const PERSONAS_CSS = [
        ['José Luis', 'Parra', 'Toledo', '1955-02-18', 'M'], ['Encarnación', 'Rivas', 'Gómez', '1949-09-12', 'F'],
        ['Manuel', 'Soler', 'Ramos', '1971-06-05', 'M'], ['Rocío', 'Méndez', 'Calero', '1987-04-28', 'F'],
        ['Ahmed', 'Benali', 'Haddad', '1984-10-01', 'M'], ['Josefa', 'Cano', 'Bermejo', '1952-01-20', 'F'],
        ['Francisco', 'Gallardo', 'Pozo', '1966-07-14', 'M'], ['Ionela', 'Popescu', 'Stan', '1991-03-03', 'F'],
        ['Antonio', 'Herranz', 'Villa', '1960-12-09', 'M'], ['Lidia', 'Serrano', 'Polo', '1994-08-22', 'F'],
        ['Rafael', 'Domingo', 'Cuesta', '1978-05-31', 'M'], ['Concepción', 'Arroyo', 'Luna', '1957-11-27', 'F'],
    ];

    /** Motivos de la solicitud, por el cargo de la profesional; el resto, el genérico. */
    private const MOTIVOS = [
        'ts' => ['Seguimiento del plan', 'Valoración social', 'Tramitación de prestación', 'Primera acogida'],
        'psicologo' => ['Sesión de seguimiento psicológico', 'Valoración psicológica inicial', 'Sesión individual'],
        'abogado' => ['Asesoría jurídica', 'Seguimiento del procedimiento judicial', 'Orientación sobre medidas civiles'],
        'coordinador' => ['Entrevista de acogida', 'Revisión del caso con la usuaria'],
        'educadorsocial' => ['Seguimiento socioeducativo', 'Visita de seguimiento familiar', 'Orientación socioeducativa'],
    ];

    private const MOTIVOS_GENERICOS = ['Entrevista de seguimiento', 'Atención social', 'Revisión de documentación'];

    private TipoCita $tipo;

    private CarbonImmutable $ahora;

    protected function cargar(): void
    {
        $this->ahora = CarbonImmutable::now();
        $this->tipo = TipoCita::activos()->where('codigo', 'cita')->firstOrFail();
        $lunes = $this->ahora->startOfWeek();

        $this->prepararCuadrantes($this->ciam, 'ciam', $this->usuario('dir.ciam@vida.local'));
        $this->prepararCuadrantes($this->css, 'css', $this->usuario('dir.css@vida.local'));
        $this->centro($this->ciam, 'ciam', $this->usuario('adm1.ciam@vida.local'), $this->personas('ciam', self::PERSONAS_CIAM), $lunes);
        $this->centro($this->css, 'css', $this->usuario('adm1.css@vida.local'), $this->personas('css', self::PERSONAS_CSS), $lunes);
    }

    private function prepararCuadrantes(Centro $centro, string $claveCentro, User $supervision): void
    {
        $profesionales = $this->profesionales($centro);
        foreach ($profesionales as $profesional) {
            $this->registrador->obtenerOCrear("ciam_demo.agenda.{$profesional->email}.perfil", PerfilHorarioProfesional::class, function () use ($profesional, $centro): PerfilHorarioProfesional {
                $perfil = PerfilHorarioProfesional::activos()->delCentro($centro->id)->where('usuario_id', $profesional->id)->first()
                    ?? app(PerfilHorarioPorDefectoService::class)->asignar($profesional, $centro, today());
                if ($perfil === null) {
                    throw new RuntimeException("Falta el perfil horario de {$profesional->email}.");
                }
                $perfil->update(['pendiente_verificar' => false]);

                return $perfil;
            });
        }

        $fechas = collect([today(), today()->addWeekdays(3)])->unique(fn (Carbon $fecha) => $fecha->format('Y-m'));
        foreach ($fechas as $fecha) {
            $clave = "ciam_demo.agenda.{$claveCentro}.{$fecha->format('Y-m')}";
            $this->registrador->obtenerOCrear($clave, CuadranteMes::class, function () use ($centro, $supervision, $profesionales, $fecha): CuadranteMes {
                if (CuadranteMes::where('centro_id', $centro->id)->where('anyo', $fecha->year)->where('mes', $fecha->month)->exists()) {
                    throw new RuntimeException("Ya existe un cuadrante ajeno al mundo en {$centro->nombre} para ese mes.");
                }
                $cuadrante = CuadranteMes::create([
                    'centro_id' => $centro->id, 'anyo' => $fecha->year, 'mes' => $fecha->month,
                    'estado' => EstadoCuadrante::Borrador, 'generado_con_ia' => false, 'generado_automaticamente' => false,
                ]);
                Gate::forUser($supervision)->authorize('ajustar', $cuadrante);
                // Las líneas y los huecos materializados son parte del cuadrante propio del mundo.
                foreach ($profesionales as $profesional) {
                    app(CuadranteGeneratorService::class)->generarBorrador($cuadrante, today(), $profesional->id);
                }
                $aviso = app(CuadrantePublicadorService::class)->publicar($cuadrante, $supervision->id);
                if ($aviso !== null) {
                    throw new RuntimeException($aviso);
                }

                return $cuadrante;
            });
        }
    }

    /** @return Collection<int, User> */
    private function profesionales(Centro $centro): Collection
    {
        return User::whereIn('id', app(ProfesionalesConCita::class)->ids($centro))
            ->whereHas('adscripcionesVigentes', fn ($consulta) => $consulta->where('unidad_organizativa_id', $centro->unidad_organizativa_id))
            ->with('profesional.cargo')->orderBy('email')->get()
            ->filter(fn (User $usuario) => $this->registrador->esDelMundo($usuario));
    }

    /**
     * @param list<Ciudadano> $personas
     */
    private function centro(Centro $centro, string $prefijo, User $ventanilla, array $personas, CarbonImmutable $lunes): void
    {
        $profesionales = $this->profesionales($centro);
        $turno = 0;

        for ($dia = $lunes; $dia->lte($lunes->addDays(4)); $dia = $dia->addDay()) {
            if ($dia->lt($this->ahora->startOfDay())) {
                continue;
            }

            foreach ($profesionales as $profesional) {
                foreach ($this->huecos($centro, $profesional, $dia) as $n => $slot) {
                    // Una persona no tiene dos citas el mismo día: hay más personas que citas por día
                    $persona = $personas[$turno++ % count($personas)];
                    $this->cita("ciam_demo.agenda_semana.{$prefijo}.{$profesional->email}.{$dia->toDateString()}.{$n}", $centro, $profesional, $slot, $persona, $ventanilla);
                }
            }
        }
    }

    /**
     * Tres huecos libres del día repartidos entre mañana y tarde, siempre los mismos para el mismo
     * profesional y día; ninguno de urgencias (no están en `disponible`).
     *
     * @return list<Slot>
     */
    private function huecos(Centro $centro, User $profesional, CarbonImmutable $dia): array
    {
        $desde = $dia->isSameDay($this->ahora) ? $this->ahora->addMinutes(self::MINUTOS_MARGEN_HOY)->format('H:i:s') : '00:00:00';

        $libres = Slot::where('centro_id', $centro->id)->where('usuario_id', $profesional->id)
            ->whereDate('fecha', $dia->toDateString())->where('hora_inicio', '>=', $desde)
            ->where('estado', EstadoSlot::Disponible)->whereIn('tipo_slot_id', $this->tipo->idsTiposSlotCompatibles())
            ->orderBy('hora_inicio')->get()->values();

        if ($libres->count() <= self::CITAS_POR_DIA) {
            return [];
        }

        // Un hueco en cada tercio del día, desplazado por profesional y día para que no coincidan
        $tercio = intdiv($libres->count(), self::CITAS_POR_DIA);
        $desplazamiento = ($profesional->id + $dia->dayOfWeek) % max(1, $tercio);

        return collect(range(0, self::CITAS_POR_DIA - 1))
            ->map(fn (int $i) => $libres[min($libres->count() - 1, $i * $tercio + $desplazamiento)])
            ->unique('id')->values()->all();
    }

    private function cita(string $clave, Centro $centro, User $profesional, Slot $slot, Ciudadano $persona, User $ventanilla): void
    {
        $cita = $this->registrador->obtenerOCrear($clave, Cita::class, function () use ($centro, $profesional, $slot, $persona, $ventanilla) {
            $motivos = self::MOTIVOS[$profesional->profesional?->cargo?->slug] ?? self::MOTIVOS_GENERICOS;

            return app(CitacionService::class)->citarDirecto([
                'ciudadano_id' => $persona->id,
                'centro_id' => $centro->id,
                'tipo_cita_id' => $this->tipo->id,
                'urgencia' => 'ordinaria',
                'destino' => 'profesional_concreto',
                'profesional_destino_id' => $profesional->id,
                'motivo' => $motivos[$slot->id % count($motivos)],
            ], $slot, ModoAsignacionCita::ProfesionalConcreto, $this->como($ventanilla));
        });

        $this->registrador->obtenerOCrear("{$clave}.solicitud", SolicitudCita::class, fn () => $cita->solicitud);
    }

    /**
     * @param list<array{0: string, 1: string, 2: string, 3: string, 4?: string}> $datos
     *
     * @return list<Ciudadano>
     */
    private function personas(string $prefijo, array $datos): array
    {
        return array_map(fn (array $p, int $n) => $this->persona("ciam_demo.agenda_semana.{$prefijo}.persona_{$n}", [
            'nombre' => $p[0],
            'apellido1' => $p[1],
            'apellido2' => $p[2],
            'fecha_nacimiento' => $p[3],
            'sexo' => $p[4] ?? 'F',
        ]), $datos, array_keys($datos));
    }
}
