<?php

namespace Modules\Usuarios\Tests\Feature;

use App\Models\User;
use App\Models\UsuarioUo;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use LogicException;
use Modules\Usuarios\Models\AprobacionResolucion;
use Modules\Usuarios\Models\UsuarioRol;
use Modules\Usuarios\Services\SolicitudesAprobacion;
use Modules\Usuarios\Tests\Concerns\AprobacionRolesTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** Aprobación de un rol global para quien está en varios centros (DS-2026-12-27-01 y 04). */
class AprobacionMulticentroTest extends TestCase
{
    use AprobacionRolesTestSetup;
    use RefreshDatabase;

    private User $supNorte;

    private User $supVallecas;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarAprobaciones();
        $this->supNorte = $this->aprobador('sup.css.norte', $this->uoCssNorte);
        $this->supVallecas = $this->aprobador('sup.ciam.vallecas', $this->uoCiamVallecas);
    }

    /** El coordinador, en el CSS Norte y en el CIAM Vallecas, que no tienen UO superior común. */
    private function solicitudEnDosRamas(): UsuarioRol
    {
        $this->adscribir($this->coordinador, $this->uoCiamVallecas);

        return $this->solicitar($this->coordinador);
    }

    /** TF-APR-20 — Con superior común competente, una sola aprobación cubre todos los centros. */
    #[Test]
    public function tf_apr_20_superior_comun(): void
    {
        $superior = $this->aprobador('sup.junta', $this->uoJuntaNorte);
        $this->adscribir($this->coordinador, $this->uoCssSur);
        $solicitud = $this->solicitar($this->coordinador);

        // Con superior común, los supervisores de centro no resuelven
        $this->assertFalse(Gate::forUser($this->supNorte)->allows('resolver', $solicitud));
        $this->assertTrue($this->resolucion()->aprobar($solicitud, $superior));
        $this->assertSame([AprobacionResolucion::CONJUNTO, AprobacionResolucion::CONJUNTO], $solicitud->revisiones()->sole()->resoluciones->pluck('base')->all());
        $this->assertTrue($this->coordinador->fresh()->hasRole('supervision'));
    }

    /** TF-APR-21 — Sin superior común aprueba cada centro: una sola no activa el rol en ningún sitio. */
    #[Test]
    public function tf_apr_21_cada_centro_aprueba_lo_suyo(): void
    {
        $solicitud = $this->solicitudEnDosRamas();
        $this->assertFalse(Gate::forUser($this->admin)->allows('resolver', $solicitud), 'Hay supervisión competente en los dos centros');

        $this->assertFalse($this->resolucion()->aprobar($solicitud, $this->supNorte));
        $this->assertSinRol($this->coordinador);
        $this->assertSame('pendiente_aprobacion', $solicitud->fresh()->estado);
        $this->assertFalse(Gate::forUser($this->supNorte)->allows('resolver', $solicitud), 'Ya dio la suya');

        $this->assertTrue($this->resolucion()->aprobar($solicitud, $this->supVallecas));
        $this->assertTrue($this->coordinador->fresh()->hasRole('supervision'));
        $this->assertSame(2, $solicitud->revisiones()->sole()->resoluciones()->count());
    }

    /** TF-APR-22 — `adm_sistema` solo suple el centro sin supervisor competente. */
    #[Test]
    public function tf_apr_22_respaldo_solo_del_centro_sin_supervisor(): void
    {
        $this->supVallecas->syncRoles(['supervision']);
        $solicitud = $this->solicitudEnDosRamas();

        $this->assertFalse($this->resolucion()->aprobar($solicitud, $this->admin));
        $this->assertSame([$this->uoCiamVallecas->id], $solicitud->revisiones()->sole()->resoluciones->pluck('unidad_organizativa_id')->all());
        $this->assertFalse(Gate::forUser($this->admin)->allows('resolver', $solicitud));
        $this->assertSinRol($this->coordinador);

        $this->assertTrue($this->resolucion()->aprobar($solicitud, $this->supNorte));
    }

    /**
     * TF-APR-23 — Una denegación bloquea; reformular emite otra revisión que necesita todas las
     * aprobaciones de nuevo, también la del centro que ya había aprobado.
     */
    #[Test]
    public function tf_apr_23_reformular_tras_denegar(): void
    {
        $solicitud = $this->solicitudEnDosRamas();
        $this->resolucion()->aprobar($solicitud, $this->supNorte);
        $this->resolucion()->denegar($solicitud, 'No supervisa este centro.', $this->supVallecas);

        $servicio = app(SolicitudesAprobacion::class);
        $revision = $servicio->reformular($solicitud, $this->asignador, 'Acordado con las dos direcciones.');

        // El centro que denegó sigue en el ámbito: su adscripción no se cierra sola
        $this->assertSame(2, $revision->numero);
        $this->assertEqualsCanonicalizing([$this->uoCssNorte->id, $this->uoCiamVallecas->id], $revision->ambito);
        $this->assertSame(2, $this->coordinador->adscripcionesVigentes()->count());

        $this->assertFalse($this->resolucion()->aprobar($solicitud, $this->supVallecas));
        $this->assertSinRol($this->coordinador);
        $this->assertTrue($this->resolucion()->aprobar($solicitud, $this->supNorte));

        // La primera revisión se conserva tal cual
        $primera = $solicitud->revisiones()->where('numero', 1)->sole();
        $this->assertSame([true, false], $primera->resoluciones->pluck('aprobada')->all());
        $this->expectException(LogicException::class);
        $primera->resoluciones->first()->update(['aprobada' => false]);
    }

    /** TF-APR-24 — [negativo] No reformula cualquiera, ni quien reformula aprueba después, ni sin necesidad. */
    #[Test]
    public function tf_apr_24_quien_reformula(): void
    {
        $solicitud = $this->solicitudEnDosRamas();
        $servicio = app(SolicitudesAprobacion::class);

        foreach ([[$this->asignador, DomainException::class], [$this->coordinador, AuthorizationException::class], [$this->directoraNorte, AuthorizationException::class]] as [$actor, $excepcion]) {
            try {
                $servicio->reformular($solicitud, $actor, 'Motivo');
                $this->fail('No debería reformularse.');
            } catch (DomainException|AuthorizationException $e) {
                $this->assertInstanceOf($excepcion, $e);
            }
        }

        $this->resolucion()->denegar($solicitud, 'No.', $this->supVallecas);
        $servicio->reformular($solicitud, $this->supNorte, 'La pido yo.');
        $this->assertFalse(Gate::forUser($this->supNorte)->allows('resolver', $solicitud), 'La ha formulado');
        // Sin otro supervisor en el CSS Norte, su parte pasa al respaldo
        $this->assertTrue(Gate::forUser($this->admin)->allows('resolver', $solicitud));
    }

    /** TF-APR-25 — [negativo] Si cambian las adscripciones a mitad, las aprobaciones dadas no activan nada. */
    #[Test]
    public function tf_apr_25_cambio_de_ambito_a_mitad(): void
    {
        $solicitud = $this->solicitudEnDosRamas();
        $this->resolucion()->aprobar($solicitud, $this->supNorte);
        $this->adscribir($this->coordinador, $this->uoCiamUsera);

        try {
            $this->resolucion()->aprobar($solicitud, $this->supVallecas);
            $this->fail('El ámbito real ya no es el que se aprobaba.');
        } catch (AuthorizationException $e) {
            $this->assertSame('Hay que reformular la solicitud antes de resolverla.', $e->getMessage());
        }
        $this->assertSinRol($this->coordinador);

        $revision = app(SolicitudesAprobacion::class)->reformular($solicitud, $this->asignador, 'Con el CIAM Usera.');
        $this->assertContains($this->uoCiamUsera->id, $revision->ambito);
    }

    /** TF-APR-26 — [negativo] Una aprobación parcial deja de contar si quien la dio ya no es competente. */
    #[Test]
    public function tf_apr_26_aprobador_que_deja_de_serlo(): void
    {
        $solicitud = $this->solicitudEnDosRamas();
        $this->resolucion()->aprobar($solicitud, $this->supNorte);
        UsuarioUo::where('usuario_id', $this->supNorte->id)->sole()->update(['fecha_fin' => today()->subDay()]);

        $this->assertFalse($this->resolucion()->aprobar($solicitud, $this->supVallecas));
        $this->assertSinRol($this->coordinador);
        $this->assertTrue(Gate::forUser($this->admin)->allows('resolver', $solicitud), 'El CSS Norte se queda sin supervisor competente');
    }
}
