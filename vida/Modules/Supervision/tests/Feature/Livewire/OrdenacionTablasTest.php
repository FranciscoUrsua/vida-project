<?php

namespace Modules\Supervision\Tests\Feature\Livewire;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Component;
use Livewire\Livewire;
use Modules\Agenda\Livewire\Supervisor\EventosSupervisorPage;
use Modules\Agenda\Livewire\Supervisor\ExcepcionesSupervisorPage;
use Modules\Agenda\Models\EventoAgenda;
use Modules\Agenda\Models\ExcepcionProfesional;
use Modules\Centro\Models\Actividad;
use Modules\Centro\Models\TipoActividad;
use Modules\Intervencion\Tests\Concerns\CircuitoTestSetup;
use Modules\Mensajes\Enums\DestinatarioType;
use Modules\Mensajes\Enums\EstadoAlerta;
use Modules\Mensajes\Enums\TipoAlerta;
use Modules\Mensajes\Http\Livewire\ControlAlertasPage;
use Modules\Mensajes\Models\AlertaDestinatario;
use Modules\Mensajes\Services\AlertaService;
use Modules\Supervision\Http\Livewire\ActividadesPage;
use Modules\Supervision\Http\Livewire\EquipoPage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Ordenación por cabecera de las tablas operativas de Supervisión (TF-LHF-38; fase 5 de low
 * hanging fruit): Actividades, Excepciones, Eventos, Control de alertas y Mi equipo.
 *
 * Cada caso monta tres filas cuyo orden cambia según la columna y comprueba los dos sentidos.
 * Fecha del escenario: lunes 2 nov 2026; supervisora: la directora del CIAM Vallecas.
 */
class OrdenacionTablasTest extends TestCase
{
    use CircuitoTestSetup;
    use RefreshDatabase;

    /** Profesionales del CIAM Vallecas con nombres que ordenan distinto que su alta. */
    private User $zoe;

    private User $bea;

    private User $mia;

    /**
     * Escenario del circuito con tres profesionales más en el CIAM Vallecas.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarCircuito();

        $this->zoe = $this->profesionalCon('zoe', 'intervencion', $this->ciamVallecas, 'Educador/a social');
        $this->bea = $this->profesionalCon('bea', 'intervencion', $this->ciamVallecas, 'Educador/a social');
        $this->mia = $this->profesionalCon('mia', 'intervencion', $this->ciamVallecas, 'Educador/a social');
    }

    /**
     * Tabla, columna y orden esperado de las filas en ascendente y en descendente.
     *
     * @return array<string, array{0: class-string<Component>, 1: string, 2: list<string>, 3: list<string>}>
     */
    public static function columnas(): array
    {
        return [
            'actividades: nombre' => [ActividadesPage::class, 'nombre', ['Taller Alfa', 'Taller Bravo', 'Taller Charlie'], ['Taller Charlie', 'Taller Bravo', 'Taller Alfa']],
            'actividades: tipo' => [ActividadesPage::class, 'tipo', ['Taller Bravo', 'Taller Charlie', 'Taller Alfa'], ['Taller Alfa', 'Taller Charlie', 'Taller Bravo']],
            'actividades: fecha de alta' => [ActividadesPage::class, 'fecha_alta', ['Taller Bravo', 'Taller Charlie', 'Taller Alfa'], ['Taller Alfa', 'Taller Charlie', 'Taller Bravo']],
            // Activas primero en ascendente; entre las activas, la más reciente primero
            'actividades: estado' => [ActividadesPage::class, 'estado', ['Taller Charlie', 'Taller Alfa', 'Taller Bravo'], ['Taller Bravo', 'Taller Charlie', 'Taller Alfa']],
            'excepciones: profesional' => [ExcepcionesSupervisorPage::class, 'profesional', ['Bea Prueba', 'Mia Prueba', 'Zoe Prueba'], ['Zoe Prueba', 'Mia Prueba', 'Bea Prueba']],
            'excepciones: inicio' => [ExcepcionesSupervisorPage::class, 'inicio', ['Mia Prueba', 'Zoe Prueba', 'Bea Prueba'], ['Bea Prueba', 'Zoe Prueba', 'Mia Prueba']],
            'excepciones: fin' => [ExcepcionesSupervisorPage::class, 'fin', ['Mia Prueba', 'Zoe Prueba', 'Bea Prueba'], ['Bea Prueba', 'Zoe Prueba', 'Mia Prueba']],
            'eventos: fecha' => [EventosSupervisorPage::class, 'fecha', ['Reunion Bravo', 'Reunion Charlie', 'Reunion Alfa'], ['Reunion Alfa', 'Reunion Charlie', 'Reunion Bravo']],
            'eventos: nombre' => [EventosSupervisorPage::class, 'nombre', ['Reunion Alfa', 'Reunion Bravo', 'Reunion Charlie'], ['Reunion Charlie', 'Reunion Bravo', 'Reunion Alfa']],
            'control de alertas: fecha' => [ControlAlertasPage::class, 'fecha', ['Aviso Bravo', 'Aviso Charlie', 'Aviso Alfa'], ['Aviso Alfa', 'Aviso Charlie', 'Aviso Bravo']],
            'control de alertas: atendidas' => [ControlAlertasPage::class, 'atendidas', ['Aviso Bravo', 'Aviso Charlie', 'Aviso Alfa'], ['Aviso Alfa', 'Aviso Charlie', 'Aviso Bravo']],
            'mi equipo: nombre' => [EquipoPage::class, 'nombre', ['Bea Prueba', 'Mia Prueba', 'Zoe Prueba'], ['Zoe Prueba', 'Mia Prueba', 'Bea Prueba']],
        ];
    }

    /**
     * TF-LHF-38 — Cada tabla ordena por cada columna nueva en los dos sentidos.
     *
     * @param class-string<Component> $componente
     * @param string $columna
     * @param list<string> $ascendente Filas en orden ascendente.
     * @param list<string> $descendente Filas en orden descendente.
     *
     * @return void
     */
    #[Test]
    #[DataProvider('columnas')]
    public function tf_lhf_38_ordenacion(string $componente, string $columna, array $ascendente, array $descendente): void
    {
        $this->montarFilas($componente);

        $tabla = Livewire::actingAs($this->directoraVallecas)->test($componente);
        if ($componente === ActividadesPage::class) {
            $tabla->set('verBajas', true);
        }

        // El primer clic aplica la dirección inicial de la columna (o invierte si ya era la activa)
        $tabla->call('ordenar', $columna)->assertSet('ordenarPor', $columna);
        $primera = $tabla->get('direccion');
        $tabla->assertSeeInOrder($primera === 'asc' ? $ascendente : $descendente);

        $tabla->call('ordenar', $columna)->assertSet('direccion', $primera === 'asc' ? 'desc' : 'asc');
        $tabla->assertSeeInOrder($primera === 'asc' ? $descendente : $ascendente);
    }

    /**
     * Una columna fuera de la lista blanca no cambia el orden [negativo].
     *
     * @return void
     */
    #[Test]
    public function tf_lhf_38_columna_no_ordenable(): void
    {
        $this->montarFilas(ActividadesPage::class);

        Livewire::actingAs($this->directoraVallecas)->test(ActividadesPage::class)
            ->call('ordenar', 'aforo_total; DROP TABLE actividades')
            ->assertSet('ordenarPor', 'fecha_alta')
            ->assertSet('direccion', 'desc');
    }

    /**
     * Crea las tres filas de la tabla del componente.
     *
     * @param class-string<Component> $componente
     *
     * @return void
     */
    private function montarFilas(string $componente): void
    {
        match ($componente) {
            ActividadesPage::class => $this->montarActividades(),
            ExcepcionesSupervisorPage::class => $this->montarExcepciones(),
            EventosSupervisorPage::class => $this->montarEventos(),
            ControlAlertasPage::class => $this->montarAlertas(),
            default => null, // Mi equipo: los tres profesionales del setUp
        };
    }

    /**
     * Tres actividades del CIAM Vallecas: nombre, tipo, fecha de alta y estado ordenan distinto.
     *
     * @return void
     */
    private function montarActividades(): void
    {
        $filas = [
            ['Taller Alfa', 'Tipo Zinc', '2026-03-01', true],
            ['Taller Bravo', 'Tipo Acero', '2026-01-01', false],
            ['Taller Charlie', 'Tipo Marmol', '2026-02-01', true],
        ];

        foreach ($filas as [$nombre, $tipo, $alta, $activa]) {
            Actividad::create([
                'centro_id' => $this->ciamVallecas->id,
                'tipo_actividad_id' => TipoActividad::create(['nombre' => $tipo, 'activo' => true])->id,
                'nombre' => $nombre,
                'modo_acceso' => 'libre',
                'aforo_total' => 10,
                'fecha_alta' => $alta,
                'activa' => $activa,
                'fecha_baja' => $activa ? null : '2026-10-01',
                'motivo_baja' => $activa ? null : 'Fin del programa',
            ]);
        }
    }

    /**
     * Tres excepciones en el CIAM Vallecas cuyo inicio, fin y nombre ordenan distinto.
     *
     * @return void
     */
    private function montarExcepciones(): void
    {
        foreach ([[$this->zoe, 5, 20], [$this->bea, 10, 30], [$this->mia, 2, 7]] as [$usuario, $inicio, $fin]) {
            ExcepcionProfesional::create([
                'usuario_id' => $usuario->id,
                'centro_id' => $this->ciamVallecas->id,
                'tipo' => 'vacaciones',
                'fecha_inicio' => now()->addDays($inicio)->toDateString(),
                'fecha_fin' => now()->addDays($fin)->toDateString(),
                'afecta_disponibilidad' => true,
                'origen' => 'manual',
                'creado_por_id' => $this->directoraVallecas->id,
            ]);
        }
    }

    /**
     * Tres eventos próximos del CIAM Vallecas cuya fecha no sigue el orden alfabético.
     *
     * @return void
     */
    private function montarEventos(): void
    {
        foreach (['Reunion Alfa' => 3, 'Reunion Bravo' => 1, 'Reunion Charlie' => 2] as $titulo => $dias) {
            EventoAgenda::create([
                'centro_id' => $this->ciamVallecas->id,
                'titulo' => $titulo,
                'fecha' => now()->addDays($dias)->toDateString(),
                'hora_inicio' => '10:00',
                'hora_fin' => '11:00',
                'tipo_evento' => 'coordinacion',
                'creado_por_id' => $this->directoraVallecas->id,
            ]);
        }
    }

    /**
     * Tres avisos al equipo: Alfa el más reciente y el más atendido, Bravo el más antiguo y sin atender.
     *
     * @return void
     */
    private function montarAlertas(): void
    {
        $servicio = app(AlertaService::class);

        foreach (['Aviso Alfa' => [1, 2], 'Aviso Bravo' => [3, 0], 'Aviso Charlie' => [2, 1]] as $titulo => [$diasAtras, $atendidas]) {
            $alerta = $servicio->crear([
                'tipo' => TipoAlerta::Aviso,
                'origen_type' => 'prueba',
                'origen_id' => 1,
                'titulo' => $titulo,
                'cuerpo' => 'Cuerpo',
                'destinatario_type' => DestinatarioType::Usuario,
                'destinatario_usuario_id' => $this->zoe->id,
            ]);
            $alerta->forceFill(['created_at' => now()->subDays($diasAtras)])->save();

            // Destinatarios que ya lo atendieron, además de Zoe (que lo tiene pendiente)
            foreach (array_slice([$this->bea, $this->mia], 0, $atendidas) as $usuario) {
                AlertaDestinatario::create(['alerta_id' => $alerta->id, 'usuario_id' => $usuario->id, 'estado' => EstadoAlerta::Reconocida]);
            }
        }
    }
}
