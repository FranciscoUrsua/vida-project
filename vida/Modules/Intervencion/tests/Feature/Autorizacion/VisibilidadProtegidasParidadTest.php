<?php

namespace Modules\Intervencion\Tests\Feature\Autorizacion;

use App\Models\AccesoProtegido;
use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use App\Services\AmbitoUsuario;
use App\Services\VisibilidadProtegidas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Intervencion\Enums\EstadoPlan;
use Modules\Intervencion\Tests\Concerns\EncargoTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * TF-AUT-17 — La subconsulta de protegidas ocultas de los listados (`VisibilidadProtegidas`) dice lo
 * mismo que `CiudadanoPolicy::view()` para cada par usuario × persona (calidad del 9 y 10 dic, tarea 1).
 */
class VisibilidadProtegidasParidadTest extends TestCase
{
    use EncargoTestSetup;
    use RefreshDatabase;

    /** @var array<string, User> */
    private array $usuarios = [];

    /** @var array<string, Ciudadano> */
    private array $personas = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarEncargo();

        // Personas
        $this->personas['protegida en CSS Norte'] = $this->marta;
        $this->personas['protegida sin marca en la historia'] = $this->persona(true, $this->cssNorte->unidad_organizativa_id, marcaHistoria: false);
        $this->personas['no protegida con la historia marcada'] = $this->persona(false, $this->cssNorte->unidad_organizativa_id, marcaHistoria: true);
        $this->personas['protegida en CSS Sur'] = $this->persona(true, $this->cssSur->unidad_organizativa_id);

        $this->personas['protegida con plan en curso en Vallecas'] = $this->persona(true, $this->cssSur->unidad_organizativa_id);
        $this->planActivo($this->historiaDe('protegida con plan en curso en Vallecas'), $this->planPsicologico, $this->ciamVallecas, $this->psicologaVallecas);

        $this->personas['protegida con plan cerrado en Vallecas'] = $this->persona(true, $this->cssSur->unidad_organizativa_id);
        $this->planActivo($this->historiaDe('protegida con plan cerrado en Vallecas'), $this->planPsicologico, $this->ciamVallecas, $this->psicologaVallecas)
            ->forceFill(['estado' => EstadoPlan::Cerrado, 'fecha_cierre' => '2026-10-15'])->save();

        $this->personas['protegida sin historia'] = Ciudadano::factory()->create(['colectivo_extra_protegido' => true]);
        $this->personas['protegida con la historia cerrada'] = $this->persona(true, $this->cssNorte->unidad_organizativa_id, estado: 'cerrada');

        $this->personas['protegida con encargo aceptado'] = $this->persona(true, $this->cssNorte->unidad_organizativa_id);
        $this->encargoAceptado($this->historiaDe('protegida con encargo aceptado'), $this->abogadaVallecas);
        $this->personas['protegida con encargo pendiente'] = $this->persona(true, $this->cssNorte->unidad_organizativa_id);
        $this->encargoPendiente($this->historiaDe('protegida con encargo pendiente'), $this->ciamVallecas);
        $this->personas['protegida con encargo cerrado'] = $this->persona(true, $this->cssNorte->unidad_organizativa_id);
        $this->encargoCerrado($this->historiaDe('protegida con encargo cerrado'), $this->abogadaVallecas);

        $this->personas['no protegida'] = $this->ana;

        // Usuarios
        $this->usuarios['encargo aceptado'] = $this->abogadaVallecas;
        $this->usuarios['encargo no aceptado'] = $this->educadorMulti;
        $this->usuarios['intervención con la UO de la historia'] = $this->tsNorte;
        $this->usuarios['intervención fuera de la UO de la historia'] = $this->profesionalCon('ts.usera', 'intervencion', $this->ciamUsera, 'Trabajador/a social');
        $this->usuarios['equipo de un plan en curso'] = $this->psicologaVallecas;

        foreach (['vigente' => ['aprobado', '+1 day'], 'caducado' => ['aprobado', '-1 day'], 'denegado' => ['denegado', null], 'pendiente' => ['pendiente', null]] as $caso => [$estado, $hasta]) {
            $usuario = $this->profesionalCon("acceso.{$caso}", 'intervencion', $this->ciamUsera, 'Trabajador/a social');
            $this->acceso($usuario, $this->personas['protegida en CSS Sur'], $estado, $hasta);
            $this->acceso($usuario, $this->personas['protegida sin historia'], $estado, $hasta);
            $this->acceso($usuario, $this->personas['protegida con encargo cerrado'], $estado, $hasta);
            $this->usuarios["acceso {$caso}"] = $usuario;
        }
        // El profesional de encargo con acceso vigente a la persona de su encargo cerrado (EP-7, RN-18)
        $this->usuarios['encargo cerrado con acceso vigente'] = $this->profesionalCon('abogada.acceso', 'consulta_profesional', $this->ciamVallecas, 'Abogado/a');
        $this->encargoCerrado($this->historiaDe('protegida con encargo cerrado'), $this->usuarios['encargo cerrado con acceso vigente']);
        $this->acceso($this->usuarios['encargo cerrado con acceso vigente'], $this->personas['protegida con encargo cerrado'], 'aprobado', '+1 day');

        // Supervisión con `intervencion`, adscrita a la junta de la que cuelgan los CSS (RN-17, salvedad de la UO superior)
        $supervisionIntervencion = $this->usuario('sup.intervencion', 'supervision', $this->uoJuntaNorte);
        $supervisionIntervencion->assignRole('intervencion');
        $this->usuarios['supervisión con intervención'] = $supervisionIntervencion;
        $this->usuarios['supervisión'] = $this->supNorte;
        $this->usuarios['adm_sistema'] = $this->admin;
        $this->usuarios['sin permisos'] = User::create(['email' => 'sin.permisos@vida360.test', 'password' => 'secreto', 'email_verified_at' => now(), 'primer_acceso' => false]);

        app(AmbitoUsuario::class)->olvidar();
    }

    /**
     * TF-AUT-17 — Dado cada usuario y cada persona protegida, cuando se pregunta a la policy y a la
     * subconsulta, entonces `view` es verdadero si y solo si la persona no está entre las ocultas; y una
     * persona no protegida nunca está entre ellas. [negativo: cada rama rota hace fallar un par]
     */
    #[Test]
    public function tf_aut_17_la_subconsulta_de_ocultas_coincide_con_view(): void
    {
        $vistas = 0;
        $ocultas = 0;

        foreach ($this->usuarios as $quien => $usuario) {
            $idsOcultos = app(VisibilidadProtegidas::class)->ocultasPara($usuario)->pluck('id')->map(fn ($id) => (int) $id)->all();

            foreach ($this->personas as $cual => $persona) {
                $oculta = in_array($persona->id, $idsOcultos, true);

                if (! $persona->colectivo_extra_protegido) {
                    $this->assertFalse($oculta, "«{$quien}» × «{$cual}»: una persona no protegida está en la subconsulta");

                    continue;
                }

                $ve = $usuario->can('view', $persona);
                $this->assertSame($ve, ! $oculta, "«{$quien}» × «{$cual}»: view dice ".($ve ? 'sí' : 'no').' y la subconsulta '.($oculta ? 'la oculta' : 'no la oculta'));
                $ve ? $vistas++ : $ocultas++;
            }
        }

        // La matriz cubre las dos respuestas: si todo saliera visible u oculto, la paridad no probaría nada
        $this->assertGreaterThan(10, $vistas);
        $this->assertGreaterThan(10, $ocultas);
    }

    private function persona(bool $protegida, int $uoId, ?bool $marcaHistoria = null, string $estado = 'abierta'): Ciudadano
    {
        $persona = Ciudadano::factory()->create(['colectivo_extra_protegido' => $protegida]);
        HistoriaSocial::create([
            'ciudadano_id' => $persona->id,
            'unidad_organizativa_id' => $uoId,
            'ciudadano_protegido' => $marcaHistoria ?? $protegida,
            'estado' => $estado,
        ]);

        return $persona;
    }

    private function historiaDe(string $persona): HistoriaSocial
    {
        return HistoriaSocial::withoutGlobalScopes()->where('ciudadano_id', $this->personas[$persona]->id)->sole();
    }

    private function acceso(User $usuario, Ciudadano $persona, string $estado, ?string $hasta): void
    {
        AccesoProtegido::create([
            'usuario_id' => $usuario->id,
            'ciudadano_id' => $persona->id,
            'solicitante_id' => $usuario->id,
            'justificacion' => 'Seguimiento del caso',
            'estado' => $estado,
            'aprobado_por' => $estado === 'aprobado' ? $this->tsNorte->id : null,
            'fecha_resolucion' => $estado === 'pendiente' ? null : now(),
            'acceso_valido_hasta' => $hasta !== null ? now()->modify($hasta) : null,
        ]);
    }
}
