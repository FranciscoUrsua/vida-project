<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\User;
use App\Services\AmbitoUsuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Policies\ConsentimientoPolicy;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Matriz de permisos de los servicios (TF-CON-42). La comprobación en las acciones Livewire llega con
 * la interfaz (paso 7); el catálogo, en CatalogoTest.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class PermisosTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-59 — La lista de tipos y la habilidad `generarAlguno` coinciden, con y sin el permiso. [negativo] */
    #[Test]
    public function tf_con_59_generar_alguno(): void
    {
        $servicio = app(GeneracionConsentimientoService::class);
        $this->assertTrue(Gate::forUser($this->auxVallecas)->allows('generarAlguno', Consentimiento::class));
        $this->assertNotEmpty($servicio->tiposDisponibles($this->auxVallecas, $this->lucas), 'Con el permiso, hay tipos.');

        foreach ($this->auxVallecas->getRoleNames() as $rol) {
            Role::findByName($rol, 'web')->revokePermissionTo(ConsentimientoPolicy::PERMISO_GENERAR);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $sinPermiso = $this->auxVallecas->fresh();
        $this->assertNotNull($sinPermiso);

        $this->assertFalse(Gate::forUser($sinPermiso)->allows('generarAlguno', Consentimiento::class));
        $this->assertCount(0, $servicio->tiposDisponibles($sinPermiso, $this->lucas), 'Sin el permiso, la lista se vacía.');
    }

    /** consulta_basica genera, sube y registra existentes; no revisa, no revoca ni anula lo de otros. [negativo] */
    #[Test]
    public function tf_con_42_consulta_basica(): void
    {
        $registro = app(RegistroFirmaService::class);

        $hoja = $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->ana->id], usuario: $this->auxVallecas);
        $subido = $this->subirHoja($hoja, [$this->ana], usuario: $this->auxVallecas)->sole();
        $ajeno = $registro->registrarExistente($this->tipoImagen, [$this->sara], $this->escaneo(), new DatosFirma(
            Carbon::parse('2026-12-01'), $this->todoOtorgado($this->tipoImagen), [$this->ana->id, $this->sara->id],
        ), null, $this->psicologaVallecas)->sole();
        $this->assertTrue(Gate::forUser($this->auxVallecas)->allows('view', $subido));

        $this->assertThrows(fn () => $registro->revisar($subido, $this->auxVallecas), AuthorizationException::class);
        $this->assertThrows(fn () => $registro->anular($ajeno, $this->auxVallecas, 'Error al registrar'), AuthorizationException::class);

        $registro->revisar($subido, $this->psicologaVallecas);
        $this->assertThrows(fn () => $registro->revocar($subido->fresh(), $this->auxVallecas, 'Lo revoca la madre'), AuthorizationException::class);
        $this->assertSame(EstadoConsentimiento::Otorgado, $subido->fresh()->estado);
    }

    /** TF-CON-60 — El autor anula lo suyo el mismo día sin poder revisar (DS-2026-12-20-02); al día siguiente, no. [negativo] */
    #[Test]
    public function tf_con_60_el_autor_anula_el_mismo_dia(): void
    {
        $registro = app(RegistroFirmaService::class);
        $suyo = $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->ana->id], usuario: $this->auxVallecas)->consentimientos->sole();
        $this->assertFalse($this->auxVallecas->can(ConsentimientoPolicy::PERMISO_REVISAR));
        $this->assertFalse($this->auxVallecas->can(ConsentimientoPolicy::PERMISO_ANULAR));

        $registro->anular($suyo, $this->auxVallecas, 'Hoja generada por error');
        $this->assertSame(EstadoConsentimiento::Anulado, $suyo->fresh()->estado);

        $otro = $this->generarHoja($this->tipoImagen, $this->lucas, [0 => $this->ana->id], usuario: $this->auxVallecas)->consentimientos->sole();
        Carbon::setTestNow(now()->addDay());
        $this->assertThrows(fn () => $registro->anular($otro->fresh(), $this->auxVallecas, 'Hoja generada por error'), AuthorizationException::class);
        $this->assertSame(EstadoConsentimiento::PendienteFirma, $otro->fresh()->estado);
    }

    /** TF-CON-61 — Ser el autor no basta fuera del ámbito, con la persona protegida o si es reservado sin ver la Historia Social. [negativo] */
    #[Test]
    public function tf_con_61_el_autor_tiene_que_alcanzarlo(): void
    {
        $deAutor = function (User $autor, Consentimiento $consentimiento): Consentimiento {
            $consentimiento->forceFill(['creado_por' => $autor->id])->saveQuietly();

            return $consentimiento->fresh();
        };
        $puede = fn (User $autor, Consentimiento $c): bool => Gate::forUser($autor->fresh())->allows('anular', $c);

        $hoja = $this->generarHoja($this->tipoImagen, $this->ana)->consentimientos->sole();
        $this->assertTrue($puede($this->auxVallecas, $deAutor($this->auxVallecas, $hoja)));
        $this->assertFalse($puede($this->tsNorte, $deAutor($this->tsNorte, $hoja)), 'Persona y tipo de otro centro');

        $this->ana->forceFill(['colectivo_extra_protegido' => true])->saveQuietly();
        app(AmbitoUsuario::class)->olvidar();
        $this->assertFalse($puede($this->tsNorte, $hoja->fresh()), 'Protegida y sin acceso');

        $reservado = $this->subirHoja($this->generarHoja($this->tipoPsico, $this->hugo, [0 => $this->marta->id], ViaAlternativa::Art156), [$this->marta],
            soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax'])->sole();
        $this->assertTrue($reservado->reservado);
        $this->assertFalse($puede($this->auxVallecas, $deAutor($this->auxVallecas, $reservado)), 'Reservado sin ver la Historia Social');
    }

    /** Intervención hace todo en su ámbito; el autor anula el mismo día, no al siguiente. [negativo] */
    #[Test]
    public function tf_con_42_intervencion(): void
    {
        $registro = app(RegistroFirmaService::class);

        $otorgado = $this->otorgado($this->tipoImagen, $this->ana, [$this->ana])->sole();
        $registro->revocar($otorgado, $this->psicologaVallecas, 'Lo revoca la interesada');
        $this->assertSame(EstadoConsentimiento::Revocado, $otorgado->fresh()->estado);

        $hoy = $this->generarHoja($this->tipoImagen, $this->ana)->consentimientos->sole();
        $registro->anular($hoy, $this->psicologaVallecas, 'Hoja generada por error');
        $this->assertSame(EstadoConsentimiento::Anulado, $hoy->fresh()->estado);

        $ayer = $this->generarHoja($this->tipoImagen, $this->ana)->consentimientos->sole();
        Carbon::setTestNow('2026-12-16 09:00:00');
        $this->assertThrows(fn () => $registro->anular($ayer->fresh(), $this->psicologaVallecas, 'Hoja generada por error'), AuthorizationException::class);
        $this->assertSame(EstadoConsentimiento::PendienteFirma, $ayer->fresh()->estado);
    }

    /** La dirección ve en lectura y anula en su centro; no genera ni revisa. [negativo] */
    #[Test]
    public function tf_con_42_direccion(): void
    {
        $registro = app(RegistroFirmaService::class);
        $hoja = $this->generarHoja($this->tipoImagen, $this->ana);
        $pendiente = $this->subirHoja($hoja, [$this->ana])->sole();

        $this->assertTrue(Gate::forUser($this->directoraVallecas)->allows('view', $pendiente));
        $this->assertTrue(app(GeneracionConsentimientoService::class)->tiposDisponibles($this->directoraVallecas, $this->ana)->isEmpty());
        $this->assertThrows(fn () => $this->generarHoja($this->tipoImagen, $this->ana, usuario: $this->directoraVallecas), AuthorizationException::class);
        $this->assertThrows(fn () => $registro->revisar($pendiente, $this->directoraVallecas), AuthorizationException::class);

        $registro->anular($pendiente, $this->directoraVallecas, 'Hoja registrada en la persona equivocada');
        $this->assertSame(EstadoConsentimiento::Anulado, $pendiente->fresh()->estado);
    }

    /** Fuera de su ámbito no se ven los consentimientos de la persona. [negativo] */
    #[Test]
    public function tf_con_42_fuera_del_ambito(): void
    {
        $otorgado = $this->otorgado($this->tipoImagen, $this->lucas, [$this->ana], elegidos: [0 => $this->ana->id])->sole();

        $this->assertFalse(Gate::forUser($this->tsNorte)->allows('view', $otorgado));
        $this->assertThrows(fn () => app(RegistroFirmaService::class)->revocar($otorgado, $this->tsNorte, 'Revocación'), AuthorizationException::class);
    }
}
