<?php

namespace Database\Seeders\Demo;

use App\Models\Ciudadano;
use App\Models\DemoWorldRegistro;
use App\Models\HistoriaSocial;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Modules\Agenda\Enums\EstadoSlot;
use Modules\Agenda\Enums\ModoAsignacionCita;
use Modules\Agenda\Enums\OrigenExcepcion;
use Modules\Agenda\Enums\TipoExcepcion;
use Modules\Agenda\Models\Cita;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Agenda\Models\Slot;
use Modules\Agenda\Models\SolicitudCita;
use Modules\Agenda\Models\TipoCita;
use Modules\Agenda\Services\BloqueoAgendaEventoService;
use Modules\Agenda\Services\Citas\CitacionService;
use Modules\Centro\Models\Centro;
use RuntimeException;

/**
 * Datos de prueba de la agenda del centro en staging (paso 4 de
 * docs/instrucciones-cli/2026-12-agenda-centro.md): en el CIAM Puente de Vallecas y en el CSS
 * Entrevías, una ausencia de varios días, un evento interno con título y ciudadano, una cita de
 * una persona protegida y, en el CIAM, una cita en la agenda de `aux1.ciam`. Las reservas de
 * urgencias ya existen en los dos centros.
 *
 * Aditivo e idempotente como el mundo «Prueba CIAM»: todo queda en demo_world_registros con la
 * etiqueta TEST_CIAM y una segunda ejecución no crea nada. Las personas son ficticias; de staging
 * solo se referencian los centros, los profesionales y, en el CIAM, dos usuarias del mundo.
 *
 * Efectos sobre datos que no son del mundo, los del propio dominio: la ausencia anula las líneas y
 * los huecos libres del profesional (por eso se eligen fechas sin citas suyas) y el evento bloquea
 * los huecos libres de los convocados en su franja.
 *
 * Se lanza con `php artisan db:seed --class="Database\Seeders\Demo\AgendaCentroPruebaSeeder"`;
 * con AGENDA_DRY_RUN=1 hace todo y lo deshace al final.
 */
class AgendaCentroPruebaSeeder extends Seeder
{
    private const ETIQUETA = 'TEST_CIAM';

    private const NOTAS = 'Datos de prueba de la agenda del centro (TEST_CIAM)';

    private DemoRegistrador $registrador;

    public function run(): void
    {
        $this->registrador = new DemoRegistrador(self::ETIQUETA);
        $dryRun = filter_var(getenv('AGENDA_DRY_RUN'), FILTER_VALIDATE_BOOL);

        DB::beginTransaction();

        try {
            $this->ciam();
            $this->css();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        }

        $dryRun ? DB::rollBack() : DB::commit();

        $this->command->info(($dryRun ? '[simulación, deshecha] ' : '').'Creados: '.json_encode($this->registrador->resumen()['creados'], JSON_UNESCAPED_UNICODE));
        $this->command->info('Ya existían: '.json_encode($this->registrador->resumen()['existentes'], JSON_UNESCAPED_UNICODE));
    }

    private function ciam(): void
    {
        $centro = $this->centro('CIAM Puente de Vallecas');
        $direccion = $this->usuario('dir.ciam@vida.local');
        $ventanilla = $this->usuario('adm1.ciam@vida.local');
        $usuarias = DemoWorldRegistro::de(self::ETIQUETA)->deTipo(Ciudadano::class)->orderBy('id')->limit(2)->pluck('registrable_id');
        if ($usuarias->count() < 2) {
            throw new RuntimeException('Faltan las usuarias del mundo «Prueba CIAM»: carga antes demo_ciam.');
        }

        $this->ausencia('agenda.ciam.ausencia', $centro, $this->usuario('ts2.ciam@vida.local'), '2026-12-14', '2026-12-16', $direccion);
        $this->eventoInterno('agenda.ciam.evento', $centro, '2026-12-10', 'Coordinación del caso de una usuaria', [
            $this->usuario('ts1.ciam@vida.local'), $this->usuario('psicologa.ciam@vida.local'),
        ], (int) $usuarias[0], $direccion);

        $protegida = $this->personaProtegida('agenda.ciam.protegida', 'Lucía', 'Prueba Protegida', $centro);
        $this->cita('agenda.ciam.cita_protegida', $centro, $this->usuario('ts1.ciam@vida.local'), '2026-12-11', $protegida->id, $ventanilla);

        // RN-05 bis: la ventanilla ve esta cita en su propia agenda sin poder moverla ni anularla
        $this->cita('agenda.ciam.cita_aux1', $centro, $this->usuario('aux1.ciam@vida.local'), '2026-12-11', (int) $usuarias[1], $ventanilla);
    }

    private function css(): void
    {
        $centro = $this->centro('Centro de Servicios Sociales Entrevías');
        $direccion = $this->usuario('dir.css@vida.local');
        $ventanilla = $this->usuario('adm1.css@vida.local');

        $this->ausencia('agenda.css.ausencia', $centro, $this->usuario('edu.css@vida.local'), '2026-12-14', '2026-12-16', $direccion);

        $referida = $this->registrador->obtenerOCrear('agenda.css.referida', Ciudadano::class, fn () => Ciudadano::withoutGlobalScopes()->create([
            'nombre' => 'Andrés', 'apellido1' => 'Prueba Agenda', 'sexo' => 'M', 'municipio' => 'Madrid', 'activo' => true,
        ]));
        $this->eventoInterno('agenda.css.evento', $centro, '2026-12-11', 'Coordinación del caso de Andrés', [
            $this->usuario('ts1.css@vida.local'), $direccion,
        ], $referida->id, $direccion);

        $protegida = $this->personaProtegida('agenda.css.protegida', 'Elena', 'Prueba Protegida', $centro);
        $this->cita('agenda.css.cita_protegida', $centro, $this->usuario('ts1.css@vida.local'), '2026-12-15', $protegida->id, $ventanilla);
    }

    private function ausencia(string $clave, Centro $centro, User $profesional, string $desde, string $hasta, User $creador): void
    {
        $this->registrador->obtenerOCrear($clave, ExcepcionProfesional::class, function () use ($centro, $profesional, $desde, $hasta, $creador) {
            // El observer cancelaría las citas confirmadas del rango: aquí no debe haber ninguna
            $citas = Cita::where('profesional_id', $profesional->id)->where('centro_id', $centro->id)
                ->whereBetween('fecha', [$desde, $hasta])->where('estado', 'confirmada')->count();
            if ($citas > 0) {
                throw new RuntimeException("{$profesional->email} tiene {$citas} citas entre {$desde} y {$hasta}: elige otras fechas.");
            }

            return ExcepcionProfesional::create([
                'usuario_id' => $profesional->id, 'centro_id' => $centro->id, 'tipo' => TipoExcepcion::BajaMedica->value,
                'fecha_inicio' => $desde, 'fecha_fin' => $hasta, 'afecta_disponibilidad' => true,
                'origen' => OrigenExcepcion::Manual->value, 'creado_por_id' => $creador->id, 'notas' => self::NOTAS,
            ]);
        });
    }

    /**
     * @param list<User> $convocados
     */
    private function eventoInterno(string $clave, Centro $centro, string $fecha, string $titulo, array $convocados, int $ciudadanoId, User $creador): void
    {
        $this->registrador->obtenerOCrear($clave, EventoAgenda::class, function () use ($centro, $fecha, $titulo, $convocados, $ciudadanoId, $creador) {
            $evento = EventoAgenda::create([
                'centro_id' => $centro->id, 'tipo_evento' => 'reunion_equipo', 'titulo' => $titulo, 'estado' => 'programado',
                'fecha' => $fecha, 'hora_inicio' => '12:00', 'hora_fin' => '12:45', 'creado_por_id' => $creador->id,
            ]);
            $evento->ciudadanos()->attach($ciudadanoId);
            app(BloqueoAgendaEventoService::class)->agregarProfesionales($evento, array_map(fn (User $u) => $u->id, $convocados));

            return $evento;
        });
    }

    private function personaProtegida(string $clave, string $nombre, string $apellido, Centro $centro): Ciudadano
    {
        $persona = $this->registrador->obtenerOCrear($clave, Ciudadano::class, fn () => Ciudadano::withoutGlobalScopes()->create([
            'nombre' => $nombre, 'apellido1' => $apellido, 'sexo' => 'F', 'municipio' => 'Madrid',
            'telefono' => '600000'.random_int(100, 999), 'colectivo_extra_protegido' => true, 'activo' => true,
        ]));

        // Con su Historia Social en el centro: solo su centro la ve (F4-1, RN-17)
        $this->registrador->obtenerOCrear("{$clave}.historia", HistoriaSocial::class, fn () => HistoriaSocial::withoutGlobalScopes()->create([
            'ciudadano_id' => $persona->id, 'unidad_organizativa_id' => $centro->unidad_organizativa_id,
            'ciudadano_protegido' => true, 'estado' => 'abierta',
        ]));

        return $persona;
    }

    private function cita(string $clave, Centro $centro, User $profesional, string $fecha, int $ciudadanoId, User $actor): void
    {
        $cita = $this->registrador->obtenerOCrear($clave, Cita::class, function () use ($centro, $profesional, $fecha, $ciudadanoId, $actor) {
            $tipo = TipoCita::activos()->where('codigo', 'cita')->firstOrFail();
            $slot = Slot::where('centro_id', $centro->id)->where('usuario_id', $profesional->id)->where('fecha', $fecha)
                ->where('estado', EstadoSlot::Disponible)->whereIn('tipo_slot_id', $tipo->idsTiposSlotCompatibles())
                ->orderBy('hora_inicio')->first()
                ?? throw new RuntimeException("{$profesional->email} no tiene huecos libres compatibles el {$fecha}.");

            return app(CitacionService::class)->citarDirecto([
                'ciudadano_id' => $ciudadanoId, 'centro_id' => $centro->id, 'tipo_cita_id' => $tipo->id,
                'urgencia' => 'ordinaria', 'destino' => 'profesional_concreto', 'profesional_destino_id' => $profesional->id,
                'observaciones_citacion' => self::NOTAS,
            ], $slot, ModoAsignacionCita::ProfesionalConcreto, $actor);
        });

        $this->registrador->obtenerOCrear("{$clave}.solicitud", SolicitudCita::class, fn () => $cita->solicitud ?? throw new RuntimeException('Cita sin solicitud.'));
    }

    private function centro(string $nombre): Centro
    {
        return Centro::where('nombre', $nombre)->firstOrFail();
    }

    private function usuario(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }
}
