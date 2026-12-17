<?php

namespace Modules\Ciudadania\Tests\Feature\Cabecera;

use App\Models\Ciudadano;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Modules\Agenda\Enums\EstadoCita;
use Modules\Centro\Enums\ModoAsignacionCentro;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\InscripcionCentro;
use Modules\Ciudadania\Database\Seeders\TipoRelacionSeeder;
use Modules\Ciudadania\Http\Livewire\CabeceraPersonaPage;
use Modules\Ciudadania\Http\Livewire\FichaCiudadanoPage;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Ciudadania\Services\CabeceraPersona;
use Modules\Ciudadania\Support\ColectivosCalculados;
use Modules\Ciudadania\Tests\Concerns\ConsultaBasicaTestSetup;
use Modules\Intervencion\Enums\TipoApunte;
use Modules\Intervencion\Enums\VisibilidadApunte;
use Modules\Intervencion\Http\Livewire\BuscarCiudadanoPage;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Intervencion\Http\Livewire\PlanPage;
use Modules\Intervencion\Models\Apunte;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Cabecera de la persona (TF-CAB-01 a 22): contenido, menores, botones por permiso, protección,
 * navegación y auditoría.
 *
 * Escenario de consulta básica (circuito + `ventanillaNorte`, `adminNorte`, citas de Ana) con la
 * fecha fijada el 2 nov 2026 a las 09:00: las citas del 5 (CSS Norte) y del 6 (CIAM) son futuras.
 *
 * @see docs/instrucciones-cli/2026-11-cabecera-persona.md
 */
class CabeceraPersonaTest extends TestCase
{
    use ConsultaBasicaTestSetup;
    use RefreshDatabase;

    /**
     * Escenario y fecha fija.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-02 09:00:00');
        $this->montarConsultaBasica();
        $this->seed(TipoRelacionSeeder::class);
        $this->ana->update(['fecha_nacimiento' => '1980-05-10', 'sexo' => 'F', 'telefono' => '600123123', 'email' => 'ana@example.org', 'direccion_texto' => 'Calle del Norte 12']);
    }

    /**
     * Restaura el reloj.
     *
     * @return void
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    // -------------------------------------------------------------------------
    // Grupo A — Contenido
    // -------------------------------------------------------------------------

    /** TF-CAB-01 — Adulto completo: se ven todos los datos de C2. */
    #[Test]
    public function tf_cab_01_adulto_completo(): void
    {
        $this->completarAna();

        $this->cabecera($this->tsNorte, $this->ana)
            ->assertSee($this->ana->nombre_completo)
            ->assertSee('10/05/1980')->assertSee('46 años')
            ->assertSee('NIF 12345678Z')->assertSee('Verificado')
            ->assertSee('Calle del Norte 12')->assertSee('Verificada')
            ->assertSee('600123123')->assertSee('ana@example.org')
            ->assertSee('CSS Norte')->assertSee('CIAM Puente de Vallecas')
            ->assertSee($this->tsNorte->nombreVisible())->assertSee('Trabajador/a social')
            ->assertSee('Abierta')
            ->assertSee($this->planPiso->nombre)
            ->assertSee('05/11/2026')->assertSee('10:00');
    }

    /** TF-CAB-02 — Nada reservado de la Historia Social, los planes, las prestaciones ni las citas. [negativo] */
    #[Test]
    public function tf_cab_02_nada_reservado(): void
    {
        Apunte::create([
            'historia_id' => $this->historiaAna->id, 'autor_id' => $this->tsNorte->id, 'fecha' => today(),
            'tipo' => TipoApunte::Anotacion, 'contenido' => 'Apunte reservado 9911', 'visibilidad' => VisibilidadApunte::Profesionales,
        ]);

        $html = $this->cabecera($this->tsNorte, $this->ana)->html();

        foreach (['Apunte reservado 9911', 'Mejorar la situación de vivienda', 'Escolarizar a los menores', 'Ayuda a domicilio de Ana', self::MOTIVO_SECRETO, self::TIPO_INTERNO, self::TIPO_PUBLICO] as $reservado) {
            $this->assertStringNotContainsString($reservado, $html, "La cabecera muestra «{$reservado}»");
        }
    }

    /** TF-CAB-03 — Del plan solo se ve el tipo: ni estado ni objetivos. */
    #[Test]
    public function tf_cab_03_solo_el_tipo_de_plan(): void
    {
        $this->cabecera($this->tsNorte, $this->ana)
            ->assertSee($this->planPiso->nombre)
            ->assertDontSee($this->pisoAna->estado->label())
            ->assertDontSee('Mejorar la situación de vivienda');
    }

    /**
     * Casos de colectivos calculados a 2 nov 2026.
     *
     * @return array<string, array{0: string, 1: string, 2: list<string>}>
     */
    public static function casosColectivos(): array
    {
        return [
            'mujer de 40' => ['F', '1986-01-15', ['Mujer']],
            'hombre de 70' => ['M', '1956-03-01', ['Mayor de 65']],
            'mujer que cumple 65 hoy' => ['F', '1961-11-02', ['Mujer', 'Mayor de 65']],
            'niña de 10' => ['F', '2016-06-01', ['Mujer', 'Menor']],
            'cumple 18 hoy' => ['M', '2008-11-02', []],
        ];
    }

    /**
     * TF-CAB-04 — Colectivos calculados por sexo y edad.
     *
     * @param string $sexo
     * @param string $nacimiento
     * @param list<string> $esperados
     *
     * @return void
     */
    #[Test]
    #[DataProvider('casosColectivos')]
    public function tf_cab_04_colectivos_calculados(string $sexo, string $nacimiento, array $esperados): void
    {
        $persona = new Ciudadano(['sexo' => $sexo, 'fecha_nacimiento' => $nacimiento]);

        $this->assertSame($esperados, ColectivosCalculados::de($persona, Carbon::parse('2026-11-02')));
    }

    /** TF-CAB-05 — Nunca violencia de género, aunque la persona sea VVG. [negativo] */
    #[Test]
    public function tf_cab_05_nunca_violencia_de_genero(): void
    {
        $this->ana->update(['es_vvg' => true]);

        $html = mb_strtolower($this->cabecera($this->tsNorte, $this->ana)->html());

        $this->assertStringNotContainsString('violencia', $html);
        $this->assertStringNotContainsString('vvg', $html);
        $this->assertStringNotContainsString('víctima', $html);
    }

    /** TF-CAB-06 — Centro, profesional y cita del CIAM se ven con normalidad. */
    #[Test]
    public function tf_cab_06_ciam_con_normalidad(): void
    {
        [$luisa] = $this->personaEnCentro($this->ciamVallecas, referencia: $this->psicologaVallecas);
        $this->asignar($luisa, $this->ciamVallecas);
        $this->cita($luisa, $this->psicologaVallecas, $this->ciamVallecas, '2026-11-10', '17:00', EstadoCita::Confirmada);

        $this->cabecera($this->psicologaVallecas, $luisa)
            ->assertSee('CIAM Puente de Vallecas')
            ->assertSee($this->psicologaVallecas->nombreVisible())
            ->assertSee('10/11/2026');
    }

    /** TF-CAB-07 — Estados vacíos en una persona sin nada registrado. */
    #[Test]
    public function tf_cab_07_estados_vacios(): void
    {
        $this->cabecera($this->tsNorte, $this->pedro)
            ->assertOk()
            ->assertSee('Sin documento registrado')
            ->assertSee('Sin centro asignado')
            ->assertSee('Sin Historia Social')
            ->assertSee('Sin planes vigentes')
            ->assertSee('Sin citas programadas');
    }

    /** TF-CAB-08 — Próxima cita: la futura más próxima no cancelada, con el profesional por su nombre. */
    #[Test]
    public function tf_cab_08_proxima_cita(): void
    {
        $this->cita($this->ana, $this->tsNorte2, $this->cssNorte, '2026-11-03', '09:30', EstadoCita::Cancelada);

        $this->cabecera($this->tsNorte, $this->ana)
            ->assertSee('05/11/2026')
            ->assertDontSee('03/11/2026')
            ->assertDontSee('06/11/2026')
            ->assertSee($this->tsNorte->nombreVisible())
            ->assertDontSee($this->tsNorte->email);
    }

    // -------------------------------------------------------------------------
    // Grupo B — Menores
    // -------------------------------------------------------------------------

    /** TF-CAB-09 — Un menor: iniciales y «Menor»; ninguno de sus datos en la página. [negativo] */
    #[Test]
    public function tf_cab_09_menor_con_iniciales_y_sin_datos(): void
    {
        $menor = $this->menor();

        $html = $this->cabecera($this->tsNorte, $menor)->assertSee('J. P. G.')->assertSee('Menor')->html();

        foreach (['Julia', 'Pérez', 'Gómez', '14/03/2015', '11 años', 'X1234567L', 'Calle Menor 3', '611222333', 'julia@example.org'] as $dato) {
            $this->assertStringNotContainsString($dato, $html, "La cabecera del menor muestra «{$dato}»");
        }
    }

    /** TF-CAB-10 — El DTO de un menor no lleva sus datos. [negativo] */
    #[Test]
    public function tf_cab_10_el_dto_del_menor_no_lleva_sus_datos(): void
    {
        $datos = app(CabeceraPersona::class)->para($this->menor(), $this->tsNorte);

        $this->assertTrue($datos->esMenor);
        $this->assertSame('J. P. G.', $datos->nombre);
        $this->assertNull($datos->fechaNacimiento);
        $this->assertNull($datos->edad);
        $this->assertNull($datos->documento);
        $this->assertNull($datos->direccion);
        $this->assertNull($datos->telefono);
        $this->assertNull($datos->email);
        $this->assertStringNotContainsString('Julia', serialize($datos));
    }

    /** TF-CAB-11 — Datos de la madre en «Padre, madre o tutor». */
    #[Test]
    public function tf_cab_11_datos_del_tutor(): void
    {
        $menor = $this->menor();
        $madre = $this->representanteDe($menor, 'Carmen', 'padre', ['telefono' => '622000111']);
        CiudadanoIdentificador::create(['ciudadano_id' => $madre->id, 'tipo' => 'nif', 'valor' => '87654321X', 'fecha_inicio' => '2020-01-01', 'verificado' => true]);

        $this->cabecera($this->tsNorte, $menor)
            ->assertSee('Padre, madre o tutor')
            ->assertSee($madre->nombre_completo)
            ->assertSee('Padre/Madre')
            ->assertSee('622000111')
            ->assertSee('NIF 87654321X');
    }

    /** TF-CAB-12 — Con padre y madre vigentes se muestran los dos. */
    #[Test]
    public function tf_cab_12_dos_representantes(): void
    {
        $menor = $this->menor();
        $madre = $this->representanteDe($menor, 'Carmen', 'padre');
        $padre = $this->representanteDe($menor, 'Andrés', 'padre');

        $this->cabecera($this->tsNorte, $menor)->assertSee($madre->nombre_completo)->assertSee($padre->nombre_completo);
    }

    /** TF-CAB-13 — Un menor sin representante: aviso. */
    #[Test]
    public function tf_cab_13_sin_tutor(): void
    {
        $this->cabecera($this->tsNorte, $this->menor())->assertSee('Sin padre, madre o tutor registrado');
    }

    /** TF-CAB-14 — Tutor protegido que el usuario no puede ver: sin sus datos. [negativo] */
    #[Test]
    public function tf_cab_14_tutor_protegido(): void
    {
        $menor = $this->menor();
        [$tutora] = $this->personaEnCentro($this->ciamVallecas, protegida: true);
        $tutora->update(['nombre' => 'Remedios', 'apellido1' => 'Oculta', 'telefono' => '699888777']);
        CiudadanoRelacion::create(['ciudadano_id' => $menor->id, 'ciudadano_relacionado_id' => $tutora->id, 'tipo_relacion' => 'tutor_legal', 'fecha_inicio' => '2024-01-01']);

        $this->cabecera($this->tsNorte, $menor)
            ->assertSee('Representante con protección especial')
            ->assertDontSee('Remedios')
            ->assertDontSee('699888777');
    }

    // -------------------------------------------------------------------------
    // Grupo C — Botones y permisos
    // -------------------------------------------------------------------------

    /**
     * TF-CAB-15 — Intervención: ficha, Historia Social y plan. «Dar cita» no: `intervencion` no
     * tiene `citas.gestionar`, que exige la cita directa (pide la cita desde la Historia Social);
     * por C6 el botón sigue el permiso de destino (TF-CAB-18).
     */
    #[Test]
    public function tf_cab_15_botones_de_intervencion(): void
    {
        $this->cabecera($this->tsNorte, $this->ana)
            ->assertSeeHtml(route('ciudadania.ciudadano.ficha', $this->ana->id))
            ->assertSeeHtml(route('intervencion.ciudadano.show', $this->historiaAna->id))
            ->assertSeeHtml(route('intervencion.plan.show', $this->pisoAna))
            ->assertSee('Plan '.$this->planPiso->nombre)
            ->assertDontSeeHtml(e(route('agenda.citas.nueva', ['ciudadano' => $this->ana->id])));
    }

    /** TF-CAB-16 — Consulta básica: ficha y dar cita; ni Historia Social ni planes. */
    #[Test]
    public function tf_cab_16_botones_de_consulta_basica(): void
    {
        $this->cabecera($this->ventanillaNorte, $this->ana)
            ->assertSeeHtml(route('ciudadania.ciudadano.ficha', $this->ana->id))
            ->assertSeeHtml(e(route('agenda.citas.nueva', ['ciudadano' => $this->ana->id])))
            ->assertDontSeeHtml(route('intervencion.ciudadano.show', $this->historiaAna->id))
            ->assertDontSeeHtml(route('intervencion.plan.show', $this->pisoAna));
    }

    /** TF-CAB-17 — Solo supervisión: la ficha; ni Historia Social, ni planes, ni dar cita. */
    #[Test]
    public function tf_cab_17_botones_de_solo_supervision(): void
    {
        $this->cabecera($this->coordIgualdad, $this->ana)
            ->assertSeeHtml(route('ciudadania.ciudadano.ficha', $this->ana->id))
            ->assertDontSeeHtml(route('intervencion.ciudadano.show', $this->historiaAna->id))
            ->assertDontSeeHtml(route('intervencion.plan.show', $this->pisoAna))
            ->assertDontSeeHtml(e(route('agenda.citas.nueva', ['ciudadano' => $this->ana->id])));
    }

    /** TF-CAB-18 — Cada botón visible abre su pantalla (200) y cada oculto da 403. [negativo] */
    #[Test]
    public function tf_cab_18_cada_boton_es_el_permiso_de_su_destino(): void
    {
        $destinos = [
            'ficha' => route('ciudadania.ciudadano.ficha', $this->ana->id),
            'historia' => route('intervencion.ciudadano.show', $this->historiaAna->id),
            'plan' => route('intervencion.plan.show', $this->pisoAna),
            'cita' => route('agenda.citas.nueva', ['ciudadano' => $this->ana->id]),
        ];

        foreach (['intervención' => $this->tsNorte, 'consulta básica' => $this->ventanillaNorte, 'supervisión' => $this->coordIgualdad] as $rol => $usuario) {
            $datos = app(CabeceraPersona::class)->para($this->ana->fresh(), $usuario);
            $visibles = [
                'ficha' => $datos->urlFicha !== null,
                'historia' => ($datos->historia['url'] ?? null) !== null,
                'plan' => collect($datos->planes)->contains(fn (array $p) => $p['url'] !== null),
                'cita' => $datos->urlCita !== null,
            ];

            foreach ($destinos as $clave => $url) {
                $estado = $this->actingAs($usuario)->get($url)->status();
                $this->assertSame($visibles[$clave] ? 200 : 403, $estado, "{$rol}: «{$clave}» ".($visibles[$clave] ? 'visible' : 'oculto')." y su pantalla da {$estado}");
            }
        }
    }

    /** TF-CAB-19 — «Dar cita» abre la cita directa con la persona ya elegida. */
    #[Test]
    public function tf_cab_19_dar_cita_con_la_persona_elegida(): void
    {
        $url = app(CabeceraPersona::class)->para($this->ana->fresh(), $this->ventanillaNorte)->urlCita;

        $this->assertNotNull($url);
        $this->actingAs($this->ventanillaNorte)->get($url)->assertOk()->assertSee($this->ana->nombre_completo);
    }

    // -------------------------------------------------------------------------
    // Grupo D — Protección, navegación y auditoría
    // -------------------------------------------------------------------------

    /** TF-CAB-20 — Protegida fuera de ámbito: enmascarada, sin datos ni botones, con «Solicitar acceso». [negativo] */
    #[Test]
    public function tf_cab_20_protegida_fuera_de_ambito(): void
    {
        $this->marta->update(['nombre' => 'Marta', 'apellido1' => 'Protegida', 'apellido2' => 'Sánchez', 'telefono' => '655444333']);

        $this->cabecera($this->coordIgualdad, $this->marta)
            ->assertSet('protegida', true)
            ->assertSee('Persona con protección especial')
            // Solo sus iniciales, para confirmar a quién se pide acceso (DS-2026-12-12-03)
            ->assertSet('iniciales', 'M. P. S.')
            ->assertSee('· M. P. S.')
            ->assertDontSee('Sánchez')
            ->assertSee('Solicitar acceso')
            ->assertDontSee('Marta')
            ->assertDontSee('655444333')
            ->assertDontSeeHtml(route('ciudadania.ciudadano.ficha', $this->marta->id))
            ->assertDontSee('Dar cita');
    }

    /** TF-CAB-21 — El buscador lleva a la cabecera para todos los roles; la ficha y la Historia vuelven a ella. */
    #[Test]
    public function tf_cab_21_el_buscador_lleva_a_la_cabecera(): void
    {
        $this->ana->update(['alias' => 'aliascab21']);

        foreach ([$this->tsNorte, $this->ventanillaNorte, $this->adminNorte, $this->coordIgualdad] as $usuario) {
            $this->actingAs($usuario);
            $busqueda = Livewire::test(BuscarCiudadanoPage::class)->set('campoBusqueda', 'alias')->set('query', 'aliascab21')->call('buscar');

            $this->assertSame('persona', collect($busqueda->get('resultados'))->firstWhere('ciudadano_id', $this->ana->id)['accion'] ?? null, $usuario->email);
            $busqueda->assertSeeHtml(route('ciudadania.ciudadano.cabecera', $this->ana->id));
        }

        $vuelta = route('ciudadania.ciudadano.cabecera', $this->ana->id);
        $this->actingAs($this->tsNorte);
        Livewire::test(FichaCiudadanoPage::class, ['ciudadano' => $this->ana->id])->assertSeeHtml($vuelta);
        Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna])->assertSeeHtml($vuelta);
    }

    /**
     * TF-CAB-21 bis — La ficha, la Historia Social y el plan vuelven a la cabecera igual: el primer
     * enlace de la página es el botón «Volver a la persona» (outline primario, tamaño medio), sin
     * migas de pan en el plan ni «Ficha completa» en la Historia Social. En la ficha, el nombre es el
     * `h1`, sin clase de otro encabezado.
     */
    #[Test]
    public function tf_cab_21_bis_volver_a_la_persona_igual_en_las_tres_paginas(): void
    {
        $vuelta = route('ciudadania.ciudadano.cabecera', $this->ana->id);
        $this->actingAs($this->tsNorte);

        $paginas = [
            'ficha' => Livewire::test(FichaCiudadanoPage::class, ['ciudadano' => $this->ana->id])->html(),
            'historia' => Livewire::test(CiudadanoPage::class, ['historia' => $this->historiaAna])->html(),
            'plan' => Livewire::test(PlanPage::class, ['plan' => $this->pisoAna])->html(),
        ];

        foreach ($paginas as $pagina => $html) {
            $this->assertSame(1, preg_match('/<a\s[^>]*>.*?<\/a>/s', $html, $primero), $pagina);
            $this->assertStringContainsString('href="'.$vuelta.'"', $primero[0], $pagina);
            $this->assertMatchesRegularExpression('/class="btn btn-outline-primary[" ]/', $primero[0], $pagina);
            $this->assertDoesNotMatchRegularExpression('/btn-(sm|lg)/', $primero[0], $pagina);
            $this->assertStringContainsString('Volver a la persona', $primero[0], $pagina);
        }

        $this->assertSame(1, preg_match('/<h1\b([^>]*)>(.*?)<\/h1>/s', $paginas['ficha'], $h1));
        $this->assertStringContainsString($this->ana->nombre, $h1[2]);
        $this->assertDoesNotMatchRegularExpression('/\bh[1-6]\b/', $h1[1]);

        $this->assertStringNotContainsString('breadcrumb', $paginas['plan']);

        // La ficha se abre desde la cabecera: la Historia Social ya no tiene «Ficha completa»
        $this->assertStringNotContainsString('Ficha completa', $paginas['historia']);
        $this->assertStringNotContainsString(route('ciudadania.ciudadano.ficha', $this->ana->id), $paginas['historia']);
    }

    /** TF-CAB-22 — Abrir la cabecera se audita como consulta con `pantalla = cabecera`. */
    #[Test]
    public function tf_cab_22_apertura_auditada(): void
    {
        $this->actingAs($this->tsNorte)->get(route('ciudadania.ciudadano.cabecera', $this->ana->id))->assertOk();

        $fila = DB::table('audits')->where('user_id', $this->tsNorte->id)->where('ciudadano_id', $this->ana->id)
            ->where('accion', 'ver')->latest('id')->first();

        $this->assertNotNull($fila);
        $this->assertSame('cabecera', json_decode((string) $fila->contexto, true)['pantalla'] ?? null);
    }

    // -------------------------------------------------------------------------
    // Auxiliares
    // -------------------------------------------------------------------------

    /**
     * Cabecera de una persona para un usuario.
     *
     * @return Testable<CabeceraPersonaPage>
     */
    private function cabecera(User $usuario, Ciudadano $persona): Testable
    {
        $this->actingAs($usuario);

        return Livewire::test(CabeceraPersonaPage::class, ['ciudadano' => $persona->id]);
    }

    /**
     * Ana con documento verificado, residencia verificada, centros asignados e inscripción.
     *
     * @return void
     */
    private function completarAna(): void
    {
        CiudadanoIdentificador::create(['ciudadano_id' => $this->ana->id, 'tipo' => 'nif', 'valor' => '12345678Z', 'fecha_inicio' => '2020-01-01', 'verificado' => true]);
        $uc = UnidadConvivencia::create(['domicilio' => 'Calle del Norte 12', 'fecha_constitucion' => '2026-01-01']);
        $uc->agregarMiembro($this->ana->id)->verificar($this->tsNorte);
        $this->asignar($this->ana, $this->cssNorte);
        InscripcionCentro::create(['centro_id' => $this->ciamVallecas->id, 'ciudadano_id' => $this->ana->id, 'fecha_alta' => '2026-02-01', 'activa' => true]);
    }

    /**
     * Asignación de centro vigente.
     *
     * @return void
     */
    private function asignar(Ciudadano $persona, Centro $centro): void
    {
        AsignacionCentro::create([
            'ciudadano_id' => $persona->id, 'tipo_centro_id' => $centro->tipo_centro_id, 'centro_id' => $centro->id,
            'modo' => ModoAsignacionCentro::Manual, 'fecha_inicio' => '2026-01-01',
        ]);
    }

    /**
     * Menor de 11 años con todos sus datos registrados, con historia en el CSS Norte.
     *
     * @return Ciudadano
     */
    private function menor(): Ciudadano
    {
        [$menor] = $this->personaEnCentro($this->cssNorte, referencia: $this->tsNorte);
        $menor->update([
            'nombre' => 'Julia', 'apellido1' => 'Pérez', 'apellido2' => 'Gómez', 'sexo' => 'F', 'fecha_nacimiento' => '2015-03-14',
            'direccion_texto' => 'Calle Menor 3', 'telefono' => '611222333', 'email' => 'julia@example.org',
        ]);
        CiudadanoIdentificador::create(['ciudadano_id' => $menor->id, 'tipo' => 'nie', 'valor' => 'X1234567L', 'fecha_inicio' => '2020-01-01', 'verificado' => true]);

        return $menor->fresh();
    }

    /**
     * Representante de una persona con una relación vigente del tipo dado.
     *
     * @param array<string, mixed> $atributos
     *
     * @return Ciudadano
     */
    private function representanteDe(Ciudadano $persona, string $nombre, string $tipo, array $atributos = []): Ciudadano
    {
        $representante = Ciudadano::factory()->create(['nombre' => $nombre, 'apellido1' => 'Tutora', 'colectivo_extra_protegido' => false] + $atributos);
        CiudadanoRelacion::create(['ciudadano_id' => $persona->id, 'ciudadano_relacionado_id' => $representante->id, 'tipo_relacion' => $tipo, 'fecha_inicio' => '2024-01-01']);

        return $representante;
    }
}
