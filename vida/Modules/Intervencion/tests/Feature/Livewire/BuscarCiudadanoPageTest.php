<?php

namespace Modules\Intervencion\Tests\Feature\Livewire;

use App\Enums\AccionAuditEnum;
use App\Models\AccesoProtegido;
use App\Models\Audit;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Modules\Intervencion\Http\Livewire\BuscarCiudadanoPage;
use Modules\Intervencion\Http\Livewire\CiudadanoPage;
use Modules\Mensajes\Models\Alerta;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Tests funcionales del componente Livewire BuscarCiudadanoPage.
 *
 * TF-LW-BUS-01 a TF-LW-BUS-10
 *
 * @see docs/instrucciones-cli/ui-intervencion-entrega2.md §6
 */
class BuscarCiudadanoPageTest extends TestCase
{
    use RefreshDatabase;

    private UnidadOrganizativa $uo;

    private User $usuario;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);

        $this->uo = UnidadOrganizativa::create([
            'nombre' => 'CSS Test Buscar',
            'tipo' => 'centro',
            'parent_id' => null,
            'activa' => true,
        ]);

        $this->usuario = User::create([
            'name' => 'Buscador Test',
            'email' => 'buscar@vida360.test',
            'password' => 'secreto',
            'email_verified_at' => now(),
            'primer_acceso' => false,
        ]);

        $this->usuario->assignRole('intervencion');

        UsuarioUo::create([
            'usuario_id' => $this->usuario->id,
            'unidad_organizativa_id' => $this->uo->id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => today()->toDateString(),
        ]);
    }

    /**
     * Crea un ciudadano con alias y los campos cifrados mínimos.
     *
     * @param array<string, mixed> $attrs
     */
    private function crearCiudadano(array $attrs = []): Ciudadano
    {
        return Ciudadano::create(array_merge([
            'alias' => null,
            'nombre' => 'María',
            'apellido1' => 'García',
            'apellido2' => 'López',
            'fecha_nacimiento' => '1980-01-01',
            'sexo' => 'F',
            'nivel_identificacion' => 'identificado',
            'activo' => true,
            'colectivo_extra_protegido' => false,
        ], $attrs));
    }

    /**
     * Supervisora adscrita a la UO del test: resuelve las solicitudes de acceso
     * cuando el centro no tiene director (RN-18).
     *
     * @return User
     */
    private function crearSupervisora(): User
    {
        $supervisora = User::create([
            'name' => 'Supervisora Test',
            'email' => 'supervisora-buscar@vida360.test',
            'password' => 'secreto',
            'email_verified_at' => now(),
            'primer_acceso' => false,
        ]);
        $supervisora->assignRole('supervision');
        UsuarioUo::create([
            'usuario_id' => $supervisora->id,
            'unidad_organizativa_id' => $this->uo->id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => today()->toDateString(),
        ]);

        return $supervisora;
    }

    /**
     * Crea una Historia Social del ciudadano en la UO dada.
     */
    private function crearHistoria(Ciudadano $ciudadano, UnidadOrganizativa $uo): HistoriaSocial
    {
        return HistoriaSocial::create([
            'ciudadano_id' => $ciudadano->id,
            'unidad_organizativa_id' => $uo->id,
            'ciudadano_protegido' => false,
            'estado' => 'abierta',
        ]);
    }

    // -------------------------------------------------------------------------
    // Tests
    // -------------------------------------------------------------------------

    /**
     * TF-LW-BUS-01 — Buscar por nombre devuelve ciudadanos que coinciden.
     */
    #[Test]
    public function buscar_por_nombre_devuelve_coincidencias(): void
    {
        $this->crearCiudadano(['nombre' => 'Ana', 'apellido1' => 'Pérez']);
        $this->crearCiudadano(['nombre' => 'Luis', 'apellido1' => 'Torres']);

        $componente = Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'nombre')
            ->set('query', 'Ana')
            ->call('buscar');

        $resultados = $componente->get('resultados');
        $this->assertCount(1, $resultados);
        $this->assertStringContainsString('Ana', $resultados[0]['nombre']);
    }

    /**
     * TF-LW-BUS-02 — Resultado de propia UO muestra nivel 1 (botón "Ir a Historia Social").
     */
    #[Test]
    public function resultado_propia_uo_muestra_nivel_1(): void
    {
        $ciudadano = $this->crearCiudadano(['alias' => 'test-nivel1', 'nombre' => 'Carlos', 'apellido1' => 'Ruiz']);
        $this->crearHistoria($ciudadano, $this->uo);

        $componente = Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'alias')
            ->set('query', 'test-nivel1')
            ->call('buscar');

        $resultados = $componente->get('resultados');
        $this->assertNotEmpty($resultados);
        $this->assertEquals(1, $resultados[0]['nivel']);
    }

    /**
     * TF-LW-BUS-03 — Resultado de otra UO muestra nivel 2 (botón con nota de acceso registrado).
     */
    #[Test]
    public function resultado_otra_uo_muestra_nivel_2(): void
    {
        $otraUo = UnidadOrganizativa::create([
            'nombre' => 'CSS Otra UO',
            'tipo' => 'centro',
            'activa' => true,
        ]);

        $ciudadano = $this->crearCiudadano(['alias' => 'test-nivel2', 'nombre' => 'Eva', 'apellido1' => 'Martín']);
        $this->crearHistoria($ciudadano, $otraUo);

        $componente = Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'alias')
            ->set('query', 'test-nivel2')
            ->call('buscar');

        $resultados = $componente->get('resultados');
        $this->assertNotEmpty($resultados);
        $this->assertEquals(2, $resultados[0]['nivel']);
    }

    /**
     * TF-LW-BUS-04 — Resultado de colectivo protegido muestra nivel 3 (botón "Solicitar acceso").
     *
     * Además del nivel, fija el marcado que lo hace visible: el color `protected`,
     * el aviso y el botón de solicitud. Si se quita cualquiera, el test falla.
     */
    #[Test]
    public function resultado_colectivo_protegido_muestra_nivel_3(): void
    {
        $ciudadano = $this->crearCiudadano([
            'alias' => 'test-nivel3',
            'nombre' => 'Rosa',
            'apellido1' => 'Díaz',
            'colectivo_extra_protegido' => true,
        ]);

        $componente = Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'alias')
            ->set('query', 'test-nivel3')
            ->call('buscar');

        $resultados = $componente->get('resultados');
        $this->assertNotEmpty($resultados);
        $this->assertEquals(3, $resultados[0]['nivel']);

        $html = $componente->html();
        $this->assertTieneClase('bg-protected', $html);
        $this->assertTieneClase('text-protected-emphasis', $html);
        $this->assertTieneClase('btn-outline-protected', $html);
        $this->assertStringContainsString('Requiere solicitud de acceso', $html);
        $this->assertStringContainsString('Solicitar acceso', $html);
        $this->assertStringNotContainsString('Ver Historia Social', $html);
        // Solo sus iniciales, para confirmar a quién se pide acceso (DS-2026-12-12-03) [negativo: ni el nombre]
        $this->assertStringContainsString('· R. D.', $html);
        $this->assertStringNotContainsString('Rosa', $html);
        $this->assertStringNotContainsString('Díaz', $html);
    }

    /**
     * El modal de solicitud lleva las iniciales de la persona del resultado; un id que no está en
     * la búsqueda no revela las de nadie (DS-2026-12-12-03). [negativo]
     */
    #[Test]
    public function modal_de_solicitud_con_iniciales_solo_de_los_resultados(): void
    {
        $buscada = $this->crearCiudadano(['alias' => 'test-iniciales', 'nombre' => 'Rosa', 'apellido1' => 'Díaz', 'apellido2' => null, 'colectivo_extra_protegido' => true]);
        $otra = $this->crearCiudadano(['alias' => 'otra-protegida', 'nombre' => 'Carmen', 'apellido1' => 'Ruiz', 'colectivo_extra_protegido' => true]);

        $componente = Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'alias')
            ->set('query', 'test-iniciales')
            ->call('buscar');

        $componente->call('abrirModalSolicitud', $buscada->id)
            ->assertSet('inicialesSolicitud', 'R. D.')
            ->assertSee('Solicitar acceso - ciudadano/a protegido/a (R. D.)');

        $componente->call('abrirModalSolicitud', $otra->id)
            ->assertSet('inicialesSolicitud', '')
            ->assertDontSee('C. R.');
    }

    /**
     * TF-LW-BUS-05 — Ciudadano protegido no expone domicilio en los resultados.
     */
    #[Test]
    public function ciudadano_protegido_no_expone_domicilio(): void
    {
        $ciudadano = $this->crearCiudadano([
            'alias' => 'test-dom',
            'nombre' => 'Juana',
            'apellido1' => 'Navarro',
            'colectivo_extra_protegido' => true,
        ]);

        $componente = Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'alias')
            ->set('query', 'test-dom')
            ->call('buscar');

        $resultados = $componente->get('resultados');
        $this->assertNotEmpty($resultados);
        $this->assertNull($resultados[0]['domicilio']);
    }

    /**
     * TF-LW-BUS-06 — Abrir una Historia Social de otra UO (nivel 2) deja una fila «ver» en audits.
     * Desde la cabecera de la persona (C7) se abre desde su botón; la audita la propia Historia.
     */
    #[Test]
    public function acceso_nivel_2_registra_en_log_de_auditoria(): void
    {
        $otraUo = UnidadOrganizativa::create([
            'nombre' => 'CSS Otra UO Bus06',
            'tipo' => 'centro',
            'activa' => true,
        ]);

        $ciudadano = $this->crearCiudadano(['nombre' => 'Pedro', 'apellido1' => 'Sáez']);
        $historia = $this->crearHistoria($ciudadano, $otraUo);

        Livewire::actingAs($this->usuario)
            ->test(CiudadanoPage::class, ['historia' => $historia])
            ->assertOk();

        $fila = Audit::where('ciudadano_id', $ciudadano->id)->sole();
        $this->assertSame(AccionAuditEnum::Ver, $fila->accion);
        $this->assertSame($this->usuario->id, $fila->user_id);
        $this->assertSame(HistoriaSocial::class, $fila->auditable_type);
        $this->assertSame($historia->id, $fila->auditable_id);
        $this->assertTrue($fila->contexto['autorizado']);
    }

    /**
     * TF-LW-BUS-07 — Solicitar acceso con justificacion vacía no crea la solicitud.
     */
    #[Test]
    public function solicitar_acceso_con_justificacion_corta_no_crea_solicitud(): void
    {
        $ciudadano = $this->crearCiudadano(['colectivo_extra_protegido' => true]);

        Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->call('solicitarAcceso', $ciudadano->id, 'corta');

        $this->assertDatabaseCount('accesos_protegidos', 0);
    }

    /**
     * TF-LW-BUS-08 — Solicitar acceso crea una alerta para quien la resuelve (RN-18):
     * sin director del centro, la supervisión adscrita a la UO de la historia.
     */
    #[Test]
    public function solicitar_acceso_crea_alerta_para_supervisor(): void
    {
        $ciudadano = $this->crearCiudadano(['colectivo_extra_protegido' => true]);
        $this->crearHistoria($ciudadano, $this->uo);
        $supervisora = $this->crearSupervisora();

        Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->call('solicitarAcceso', $ciudadano->id, 'Justificación suficientemente larga para superar el mínimo.');

        $this->assertDatabaseHas('alertas', [
            'destinatario_type' => 'usuario',
            'destinatario_usuario_id' => $supervisora->id,
        ]);
        $this->assertDatabaseCount('accesos_protegidos', 1);
    }

    /**
     * TF-LW-BUS-08b — La alerta de solicitud de acceso tiene plazo de vencimiento
     * (para que el job la pueda escalar) y apunta a la solicitud que la origina.
     */
    #[Test]
    public function solicitar_acceso_crea_alerta_con_vencimiento_y_origen(): void
    {
        $ciudadano = $this->crearCiudadano(['colectivo_extra_protegido' => true]);
        $this->crearHistoria($ciudadano, $this->uo);
        $this->crearSupervisora();

        Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->call('solicitarAcceso', $ciudadano->id, 'Justificación suficientemente larga para superar el mínimo.');

        $alerta = Alerta::sole();
        $acceso = AccesoProtegido::sole();

        $this->assertNotNull($alerta->expira_en);
        $this->assertSame(AccesoProtegido::class, $alerta->origen_type);
        $this->assertSame($acceso->id, $alerta->origen_id);
    }

    /**
     * TF-LW-BUS-09 — Por NI-HSU-CM sin ningún identificador que coincida no hay resultados.
     * (La búsqueda con coincidencia está en tests/Feature/Acceso/BusquedaPorDocumentoTest.php.)
     *
     * @return void
     */
    #[Test]
    public function busqueda_por_hsu_sin_identificador_no_devuelve_resultados(): void
    {
        $this->crearCiudadano();

        $componente = Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'hsu')
            ->set('query', '12345678')
            ->call('buscar');

        $this->assertEmpty($componente->get('resultados'));
        $this->assertTrue($componente->get('buscado'));
    }

    /**
     * TF-LW-BUS-10 — El pie "Dar de alta" es siempre visible aunque no haya resultados.
     */
    #[Test]
    public function boton_dar_de_alta_siempre_visible(): void
    {
        Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->assertSee('Dar de alta nuevo ciudadano');

        // También visible tras una búsqueda sin resultados
        Livewire::actingAs($this->usuario)
            ->test(BuscarCiudadanoPage::class)
            ->set('campoBusqueda', 'alias')
            ->set('query', 'inexistente-xyz')
            ->call('buscar')
            ->assertSee('Dar de alta nuevo ciudadano');
    }

    /**
     * Comprueba que alguna etiqueta del HTML lleva la clase exacta (no un prefijo:
     * `bg-protected` no se da por buena con `bg-protected-subtle`).
     *
     * @param string $clase
     * @param string $html
     *
     * @return void
     */
    private function assertTieneClase(string $clase, string $html): void
    {
        $this->assertMatchesRegularExpression(
            '/class="[^"]*(?<![\w-])'.preg_quote($clase, '/').'(?![\w-])/',
            $html,
            "Ningún elemento tiene la clase «{$clase}»."
        );
    }
}
