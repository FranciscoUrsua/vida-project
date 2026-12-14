<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolDocumentoConsentimiento;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Livewire\ConsentimientosPersona;
use Modules\Consentimientos\Livewire\GenerarConsentimiento;
use Modules\Consentimientos\Livewire\PendientesPage;
use Modules\Consentimientos\Livewire\RegistrarFirmado;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Support\EscaneoReservado;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Documentos\Policies\DocumentoPolicy;
use Modules\Documentos\Services\LecturaDocumentoService;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * La interfaz de consentimientos (paso 7): la tarjeta de la ficha con su circuito en papel, la
 * pantalla de pendientes y el escaneo por URL. Cubre las partes de Livewire e interfaz de TF-CON-38,
 * 42 y 43.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class InterfazTest extends TestCase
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

    /** El circuito desde la tarjeta: generar la hoja, subirla firmada y revisarla. */
    #[Test]
    public function circuito_desde_la_tarjeta(): void
    {
        // Con la fecha del escenario por delante de la real, Livewire borra la subida al recibirla: la
        // toma por un temporal de más de 24 horas
        Carbon::setTestNow();

        Livewire::actingAs($this->psicologaVallecas)->test(GenerarConsentimiento::class, ['ciudadanoId' => $this->lucas->id])
            ->call('abrirGenerar')
            ->set('tipoId', $this->tipoPsico->id)
            ->assertSee('Quién firma')
            ->call('generar')
            ->assertHasNoErrors()
            ->assertFileDownloaded()
            ->assertDispatched('consentimiento-actualizado');
        $tarjeta = Livewire::actingAs($this->psicologaVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->lucas->id]);

        $pendiente = Consentimiento::where('titular_id', $this->lucas->id)->sole();
        $this->assertSame(EstadoConsentimiento::PendienteFirma, $pendiente->estado);
        $this->assertSame(2, $pendiente->otorgantes()->count());

        Livewire::actingAs($this->psicologaVallecas)->test(RegistrarFirmado::class, ['ciudadanoId' => $this->lucas->id])
            ->call('abrirSubir', $pendiente->codigo_hoja)
            ->set('firmaron', ['0', '1'])
            ->set('resultados.sin_apartados', 'si')
            ->set('escaneo', UploadedFile::fake()->createWithContent('hoja.pdf', (string) file_get_contents($this->escaneo())))
            ->call('subir')
            ->assertHasNoErrors()
            ->assertDispatched('consentimiento-actualizado');
        $this->assertSame(EstadoConsentimiento::PendienteRevision, $pendiente->fresh()->estado);

        $tarjeta->call('revisar', $pendiente->id)->assertHasNoErrors()->assertSee('Otorgado');
        $this->assertSame(EstadoConsentimiento::Otorgado, $pendiente->fresh()->estado);
    }

    /**
     * TF-CON-38 — El consentimiento de Hugo por la vía del art. 156 lo ve la psicóloga; ni la auxiliar
     * ni la directora: ni en la tarjeta, ni en pendientes, ni el escaneo por URL. [negativo]
     */
    #[Test]
    public function tf_con_38_reservado_en_la_interfaz(): void
    {
        $hoja = $this->generarHoja($this->tipoPsico, $this->hugo, [0 => $this->marta->id], ViaAlternativa::Art156);
        $consentimiento = $this->subirHoja($hoja, [$this->marta], soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax'])->sole();
        $documento = $consentimiento->documentos()->where('rol', RolDocumentoConsentimiento::Firmado)->sole()->documento;
        $nombre = $this->tipoPsico->nombre;

        Livewire::actingAs($this->psicologaVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->hugo->id])->assertSee($nombre);
        Livewire::actingAs($this->auxVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->hugo->id])->assertDontSee($nombre);
        Livewire::actingAs($this->directoraVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->hugo->id])->assertDontSee($nombre);

        // En pendientes, la fila de Hugo (el tipo sí sale en el filtro: no es reservado, lo es este registro)
        $this->assertSame([$consentimiento->id], Livewire::actingAs($this->psicologaVallecas)->test(PendientesPage::class)
            ->assertSee($this->hugo->nombre_completo)->get('pendientesRevision')->map(fn ($f) => $f['consentimiento']->id)->all());
        $this->assertTrue(Livewire::actingAs($this->auxVallecas)->test(PendientesPage::class)
            ->assertDontSee($this->hugo->nombre_completo)->get('pendientesRevision')->isEmpty());

        $url = app(LecturaDocumentoService::class)->urlTemporal($documento);
        $this->actingAs($this->auxVallecas)->get($url)->assertForbidden();
        $this->actingAs($this->directoraVallecas)->get($url)->assertForbidden();
        $this->actingAs($this->psicologaVallecas)->get($url)->assertOk();
    }

    /**
     * TF-CON-38 (custodia) — La restricción del reservado está registrada en la custodia: impide el
     * escaneo a quien no ve la Historia Social del titular, aunque otra vía de la custodia (documentos
     * propios, accesos adicionales) le diera el documento; no toca los documentos de los no reservados. [negativo]
     */
    #[Test]
    public function tf_con_38_restriccion_en_la_custodia(): void
    {
        $reservado = $this->subirHoja($this->generarHoja($this->tipoPsico, $this->hugo, [0 => $this->marta->id], ViaAlternativa::Art156), [$this->marta],
            soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax'])->sole();
        $normal = $this->subirHoja($this->generarHoja($this->tipoDatos, $this->marta), [$this->marta])->sole();
        $escaneo = fn (Consentimiento $c) => $c->documentos()->where('rol', RolDocumentoConsentimiento::Firmado)->sole()->documento;

        $restriccion = collect(iterator_to_array(app()->tagged(DocumentoPolicy::ETIQUETA_RESTRICCIONES)))
            ->first(fn ($r) => $r instanceof EscaneoReservado);
        $this->assertNotNull($restriccion);

        $this->assertTrue($restriccion->impide($this->auxVallecas, $escaneo($reservado)));
        $this->assertTrue($restriccion->impide($this->directoraVallecas, $escaneo($reservado)));
        $this->assertFalse($restriccion->impide($this->psicologaVallecas, $escaneo($reservado)));
        $this->assertFalse($restriccion->impide($this->auxVallecas, $escaneo($normal)));
    }

    /** TF-CON-42 — Las acciones de la tarjeta rechazan en el servidor a quien no tiene permiso, aunque se invoquen directamente. [negativo] */
    #[Test]
    public function tf_con_42_acciones_sin_permiso(): void
    {
        $otorgado = $this->otorgado($this->tipoDatos, $this->pedro, [$this->pedro])->sole();
        $hoja = $this->generarHoja($this->tipoDatos, $this->marta);
        $enRevision = $this->subirHoja($hoja, [$this->marta])->sole();

        $aux = Livewire::actingAs($this->auxVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->marta->id]);
        $aux->assertDontSee('>Revisar<', false)
            ->call('revisar', $enRevision->id)
            ->assertHasErrors('accion');
        $this->assertSame(EstadoConsentimiento::PendienteRevision, $enRevision->fresh()->estado);

        Livewire::actingAs($this->auxVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->pedro->id])
            ->call('abrirRevocar', $otorgado->id)
            ->assertForbidden();
        Livewire::actingAs($this->auxVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->pedro->id])
            ->call('abrirAnular', $otorgado->id)
            ->assertForbidden();

        // Un consentimiento de otra persona no entra por la tarjeta de esta
        Livewire::actingAs($this->psicologaVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->marta->id])
            ->call('abrirRevocar', $otorgado->id)
            ->assertNotFound();
        $this->assertSame(EstadoConsentimiento::Otorgado, $otorgado->fresh()->estado);
    }

    /**
     * Paso 8 (§8 del diseño) — consulta_basica registra los no reservados de su centro y ve su
     * escaneo el día de la subida; al día siguiente, ya no. El de otra persona, nunca. [negativo]
     */
    #[Test]
    public function consulta_basica_ve_su_registro_el_dia_de_la_subida(): void
    {
        $suyo = $this->subirHoja($this->generarHoja($this->tipoDatos, $this->marta, usuario: $this->auxVallecas), [$this->marta], usuario: $this->auxVallecas)->sole();
        $ajeno = $this->subirHoja($this->generarHoja($this->tipoDatos, $this->pedro), [$this->pedro])->sole();

        $enlace = '>Documento</a>';
        $tarjeta = fn (User $usuario, int $persona) => Livewire::actingAs($usuario)->test(ConsentimientosPersona::class, ['ciudadanoId' => $persona]);
        $tarjeta($this->auxVallecas, $this->marta->id)->assertSee($suyo->tipo->nombre)->assertSeeHtml($enlace);
        $tarjeta($this->auxVallecas, $this->pedro->id)->assertSee($ajeno->tipo->nombre)->assertDontSeeHtml($enlace);

        Carbon::setTestNow(Carbon::now()->addDay());
        $tarjeta($this->auxVallecas, $this->marta->id)->assertSee($suyo->tipo->nombre)->assertDontSeeHtml($enlace);
        $tarjeta($this->psicologaVallecas, $this->marta->id)->assertSeeHtml($enlace);
    }

    /**
     * TF-CON-43 (tarjeta) — Un consentimiento firmado con una versión sin validar lleva «Borrador» en
     * la tarjeta; uno con versión validada, no.
     */
    #[Test]
    public function tf_con_43_borrador_en_la_tarjeta(): void
    {
        $this->otorgado($this->tipoImagenCss, $this->ana, [$this->ana], usuario: $this->tsNorte);

        Livewire::actingAs($this->tsNorte)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->ana->id])
            ->assertSee('CSS Norte')
            ->assertSeeHtml('<span class="badge text-bg-warning">Borrador</span>');

        Livewire::actingAs($this->psicologaVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->pedro->id])
            ->assertDontSeeHtml('<span class="badge text-bg-warning">Borrador</span>');
    }

    /** Los requisitos que aplican a la persona en su centro salen en la tarjeta, con su resultado y el atajo. */
    #[Test]
    public function requisitos_en_sus_centros(): void
    {
        AsignacionCentro::create([
            'ciudadano_id' => $this->lucas->id, 'tipo_centro_id' => $this->ciamVallecas->tipo_centro_id, 'centro_id' => $this->ciamVallecas->id,
            'modo' => 'manual', 'motivo' => 'Prueba', 'fecha_inicio' => '2026-01-01',
        ]);
        $requisito = RequisitoAccion::create([
            'accion' => AccionRequisito::CrearPlan, 'ambito_tipo' => AmbitoRequisito::TipoPlan, 'ambito_id' => $this->planPia->id,
            'tipo_requisito' => VerificadorConsentimiento::CLAVE, 'parametros' => ['tipo_id' => $this->tipoPsico->id],
            'nivel' => NivelRequisito::Bloqueante, 'activo' => true,
        ]);

        // La sección de requisitos llega en diferido (tarea 9.2 de las correcciones 11-14)
        Livewire::withoutLazyLoading()->actingAs($this->psicologaVallecas)->test(ConsentimientosPersona::class, ['ciudadanoId' => $this->lucas->id])
            ->assertSee('Requisitos en sus centros')
            ->assertSee($this->tipoPsico->nombre)
            ->assertSee($requisito->accion->etiqueta());
    }
}
