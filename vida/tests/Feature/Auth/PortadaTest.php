<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Response;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Portada (pantalla de acceso): TF-POR-01 a 14.
 *
 * @see docs/instrucciones-cli/2026-12-portada.md
 */
class PortadaTest extends TestCase
{
    use RefreshDatabase;

    private const REPOSITORIO_POR_DEFECTO = 'https://github.com/FranciscoUrsua/vida-project';

    // Grupo A — Contenido (P1, P2, P8)

    /** TF-POR-01 — Presentación. */
    #[Test]
    public function tf_por_01_presentacion(): void
    {
        $this->portada()
            ->assertOk()
            ->assertSee('Plataforma de servicios sociales · Software libre')
            ->assertSee('Una visión integral de cada persona, compartida por quienes la atienden')
            ->assertSee('VIDA 360 reúne en un mismo lugar la Historia Social única, los planes de intervención, las prestaciones, la agenda y los centros, para que cada profesional tenga lo que necesita cuando lo necesita.')
            ->assertSee('VIDA 360 · Visión Integral de la Persona en Atención Social — Licencia Apache 2.0');

        $this->assertSame(1, substr_count($this->portada()->getContent(), '<h1'));
    }

    /** TF-POR-02 — Sin aviso de acceso restringido. [negativo] */
    #[Test]
    public function tf_por_02_sin_aviso_de_acceso_restringido(): void
    {
        $this->portada()
            ->assertDontSee('Acceso restringido a personal autorizado')
            ->assertDontSee('responsable de unidad');
    }

    /** TF-POR-03 — Sin pastillas antiguas. */
    #[Test]
    public function tf_por_03_sin_pastillas_antiguas(): void
    {
        $this->portada()
            ->assertDontSee('Plataforma integrada de servicios sociales')
            ->assertDontSee('Áreas funcionales')
            ->assertDontSee('Servicios sociales</div>', false);
    }

    /** TF-POR-04 — Ilustración decorativa, en un fichero que existe. */
    #[Test]
    public function tf_por_04_ilustracion(): void
    {
        $this->portada()->assertSee('<img src="'.asset('images/portada/barrio.svg').'" alt=""', false);
        $this->assertFileExists(public_path('images/portada/barrio.svg'));

        // Solo colores de los tokens, sin estilos, scripts ni recursos embebidos (P3, paso 2.1)
        $svg = (string) file_get_contents(public_path('images/portada/barrio.svg'));
        $this->assertStringNotContainsString('<style', $svg);
        $this->assertStringNotContainsString('<script', $svg);
        $this->assertStringNotContainsString('<image', $svg);
        preg_match_all('/#[0-9A-Fa-f]{6}/', $svg, $colores);
        $tokens = (string) file_get_contents(resource_path('scss/_vida-sass-tokens.scss')).file_get_contents(resource_path('scss/_bootstrap-overrides.scss'));
        foreach (array_unique($colores[0]) as $color) {
            $this->assertTrue(strcasecmp($color, '#FFFFFF') === 0 || stripos($tokens, $color) !== false, "{$color} no es un token");
        }
    }

    /** TF-POR-05 — Demo activada. */
    #[Test]
    public function tf_por_05_demo_activada(): void
    {
        config(['app.demo' => true]);

        $this->portada()->assertSee('Sobre esta demo')->assertSee('Todas las personas, centros e historias sociales que verás son ficticios.');
    }

    /** TF-POR-06 — Demo desactivada. [negativo] */
    #[Test]
    public function tf_por_06_demo_desactivada(): void
    {
        config(['app.demo' => false]);

        $this->portada()->assertDontSee('Sobre esta demo')->assertDontSee('son ficticios');
    }

    /** TF-POR-07 — Etiqueta de entorno. */
    #[Test]
    public function tf_por_07_etiqueta_de_entorno(): void
    {
        config(['app.env_label' => 'Demo']);
        $this->portada()->assertSee('>Demo</span>', false);

        config(['app.env_label' => 'Staging']);
        $this->portada()->assertSee('>Staging</span>', false)->assertDontSee('>Demo</span>', false);
    }

    // Grupo B — Software libre y documentación (P5, P6)

    /** TF-POR-08 — Enlace al repositorio desde la configuración. */
    #[Test]
    public function tf_por_08_enlace_al_repositorio(): void
    {
        config(['vida.portada.repositorio_url' => 'https://example.org/repo']);

        $html = $this->portada()->assertSee('Contribuir en GitHub')->getContent();

        $this->assertSame(2, substr_count($html, 'href="https://example.org/repo"'));
        $this->assertStringNotContainsString(self::REPOSITORIO_POR_DEFECTO, $html);
    }

    /** TF-POR-09 — Documentación sin URL: texto, «Próximamente» y «Pronto». [negativo] */
    #[Test]
    public function tf_por_09_documentacion_sin_url(): void
    {
        $this->documentacion([]);

        $respuesta = $this->portada()->assertSee('Próximamente')->assertSee('Pronto');
        $html = $respuesta->getContent();

        foreach ($this->titulos() as $titulo) {
            $respuesta->assertSee($titulo);
            $this->assertDoesNotMatchRegularExpression('/<a[^>]*>\s*'.preg_quote($titulo, '/').'/', $html, "«{$titulo}» no debe ser un enlace");
        }
        $this->assertStringNotContainsString('href="#"', $html);
        $this->assertMatchesRegularExpression('/<a href="#documentacion"[^>]*>\s*Documentación\s*<span[^>]*>Pronto<\/span>/', $html);
        $this->assertStringContainsString('id="documentacion"', $html);
    }

    /** TF-POR-10 — Una entrada con URL es enlace; las otras, texto. */
    #[Test]
    public function tf_por_10_documentacion_con_url(): void
    {
        $this->documentacion(['Referencia de la API' => 'https://example.org/api']);

        $html = $this->portada()->getContent();

        $this->assertMatchesRegularExpression('/<a href="https:\/\/example\.org\/api"[^>]*>Referencia de la API<\/a>/', $html);
        foreach (['Manuales de uso', 'Sistema de diseño', 'Arquitectura y despliegue'] as $titulo) {
            $this->assertStringContainsString('<span class="text-body-secondary">'.$titulo.'</span>', $html);
        }
        $this->assertStringNotContainsString('Próximamente', $html);
        $this->assertStringNotContainsString('Pronto', $html);
    }

    /** TF-POR-11 — Toda la documentación disponible. */
    #[Test]
    public function tf_por_11_toda_la_documentacion(): void
    {
        $this->documentacion(array_fill_keys($this->titulos(), 'https://example.org/doc'));

        $this->portada()->assertDontSee('Próximamente')->assertDontSee('Pronto');
    }

    // Grupo C — Formulario sin cambios (P4)

    /** TF-POR-12 — Campos y enlaces del formulario. */
    #[Test]
    public function tf_por_12_campos_y_enlaces(): void
    {
        $html = $this->portada()
            ->assertSee('action="'.route('login.post').'"', false)
            ->assertSee('name="_token"', false)
            ->assertSee('>Entrar</button>', false)
            ->assertSee('¿Olvidaste tu contraseña?')
            ->assertSee('href="'.route('contrasena.olvidada').'"', false)
            ->assertSee('Contacta con soporte')
            ->getContent();

        $this->assertMatchesRegularExpression('/<input[^>]*id="email"[^>]*autocomplete="email"[^>]*autofocus/s', $html);
        $this->assertMatchesRegularExpression('/<input[^>]*id="password"[^>]*autocomplete="current-password"/s', $html);
    }

    /** TF-POR-13 — Acceso correcto desde la portada. */
    #[Test]
    public function tf_por_13_acceso_correcto(): void
    {
        $usuario = User::factory()->create(['email' => 'portada@madrid.es', 'password' => 'secreto123', 'email_verified_at' => now(), 'primer_acceso' => false]);

        $this->portada()->assertOk();
        $this->post(route('login.post'), ['email' => 'portada@madrid.es', 'password' => 'secreto123'])->assertRedirect();

        $this->assertAuthenticatedAs($usuario);
    }

    /** TF-POR-14 — Error de credenciales: vuelve a la portada con el mensaje y el correo. [negativo] */
    #[Test]
    public function tf_por_14_error_de_credenciales(): void
    {
        User::factory()->create(['email' => 'portada@madrid.es', 'password' => 'secreto123', 'email_verified_at' => now(), 'primer_acceso' => false]);

        $this->from(route('login'))
            ->post(route('login.post'), ['email' => 'portada@madrid.es', 'password' => 'incorrecta'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->portada()
            ->assertSee('value="portada@madrid.es"', false)
            ->assertSee('alert alert-danger', false)
            ->assertSee('Una visión integral de cada persona');
    }

    /** @return TestResponse<Response> */
    private function portada(): TestResponse
    {
        return $this->get(route('login'));
    }

    /** @return list<string> */
    private function titulos(): array
    {
        return ['Manuales de uso', 'Referencia de la API', 'Sistema de diseño', 'Arquitectura y despliegue'];
    }

    /** @param array<string, string> $urls título => URL; el resto, sin URL */
    private function documentacion(array $urls): void
    {
        config(['vida.portada.documentacion' => array_map(
            fn (string $titulo) => ['titulo' => $titulo, 'url' => $urls[$titulo] ?? null],
            $this->titulos(),
        )]);
    }
}
