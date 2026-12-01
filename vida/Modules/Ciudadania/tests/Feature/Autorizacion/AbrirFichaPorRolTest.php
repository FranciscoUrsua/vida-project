<?php

namespace Modules\Ciudadania\Tests\Feature\Autorizacion;

use App\Enums\AccionAuditEnum;
use App\Models\Audit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Tests\Concerns\EncargoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-02 — La ficha y la cabecera de la persona deciden con la misma regla
 * (`CiudadanoPolicy::abrirFicha`) y dan el mismo resultado que antes de moverla a la policy.
 *
 * @see docs/instrucciones-cli/grok/2026-12-autorizacion-policies.md
 */
class AbrirFichaPorRolTest extends TestCase
{
    use EncargoTestSetup;
    use RefreshDatabase;

    /**
     * Escenario del encargo: Ana en el CSS Norte, con `$tsNorte` de referencia.
     *
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncargo();
    }

    /** TF-AUT-02 — Un usuario de cada rol obtiene lo mismo en la ficha y en la cabecera; quien no tiene rol operativo, 403 auditado. [negativo] */
    #[Test]
    public function tf_aut_02_ficha_y_cabecera_dan_lo_mismo(): void
    {
        $this->encargoAceptado($this->historiaAna, $this->abogadaVallecas);

        $esperado = [
            'intervencion' => [$this->tsNorte, 200],
            'supervision' => [$this->supNorte, 200],
            'tramitacion' => [$this->profesionalCon('tramitacion.norte', 'tramitacion', $this->cssNorte, 'Administrativo/a'), 200],
            'consulta_basica' => [$this->profesionalCon('ventanilla.norte', 'consulta_basica', $this->cssNorte, 'Auxiliar administrativo/a'), 200],
            'consulta_profesional con encargo' => [$this->abogadaVallecas, 200],
            // Pasa la regla (tiene `ciudadano.leer_por_encargo`), pero la policy `view` lo limita a sus personas
            'consulta_profesional sin encargo' => [$this->educadorMulti, 403],
            'adm_usuarios solo' => [$this->usuario('adm.usuarios.norte', 'adm_usuarios', $this->uoCssNorte), 403],
            'adm_sistema solo' => [$this->admin, 403],
        ];

        foreach ($esperado as $caso => [$usuario, $estado]) {
            $this->actingAs($usuario);
            $ficha = $this->get(route('ciudadania.ciudadano.ficha', $this->ana->id))->status();
            $cabecera = $this->get(route('ciudadania.ciudadano.cabecera', $this->ana->id))->status();

            $this->assertSame($ficha, $cabecera, "{$caso}: la ficha y la cabecera dan lo mismo");
            $this->assertSame($estado, $ficha, "{$caso}: el mismo resultado que antes");
        }

        // [negativo] Los roles sin acceso operativo dejan la denegación auditada (denegarCiudadano)
        foreach (['adm_usuarios solo', 'adm_sistema solo'] as $caso) {
            /** @var User $usuario */
            $usuario = $esperado[$caso][0];
            $filas = Audit::where('ciudadano_id', $this->ana->id)
                ->where('user_id', $usuario->id)
                ->where('accion', AccionAuditEnum::Ver->value)
                ->get();

            $this->assertNotEmpty($filas, "{$caso}: el intento queda en audits");
            $this->assertTrue($filas->every(fn (Audit $fila) => $fila->contexto['autorizado'] === false), "{$caso}: anotado como no autorizado");
        }
    }
}
