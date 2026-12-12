<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Filament\Resources\RequisitoAccionResource;
use App\Filament\Resources\RequisitoAccionResource\Pages\CreateRequisitoAccion;
use App\Models\Ciudadano;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Centro\Models\Centro;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\OtorganteConsentimiento;
use Modules\Consentimientos\Models\ResultadoApartado;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\EstadoVerificacion;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Support\ContextoAccion;
use Modules\Requisitos\Support\ResultadoRequisito;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * El requisito «consentimiento vigente» (TF-CON-35 a 37; verificación de TF-CON-43, 44 y 47) y su
 * configuración en Filament (TF-CON-15).
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class VerificacionTest extends TestCase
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

    /** TF-CON-35 — Cambio de otorgante por edad: gracia y renovación; con efecto «caduca», no cumple. [negativo] */
    #[Test]
    public function tf_con_35_cambio_de_otorgante_por_edad(): void
    {
        $reglas = $this->tipoImagen->reglas;
        $reglas[0]->update(['condicion' => ['tipo' => 'edad_menor_que', 'n' => 16]]);
        $reglas[1]->update(['condicion' => ['tipo' => 'edad_entre', 'desde' => 16, 'hasta' => 18]]);

        $this->otorgado($this->tipoImagen, $this->sara, [$this->ana], '2026-12-01', [0 => $this->ana->id]);

        $this->assertResultado(EstadoVerificacion::Cumple, null, $this->tipoImagen, $this->sara, '2026-12-19');
        $this->assertResultado(EstadoVerificacion::CumpleConAviso, 'Requiere renovación antes del 19/01/2027', $this->tipoImagen, $this->sara, '2027-01-10');
        $this->assertResultado(EstadoVerificacion::CumpleConAviso, null, $this->tipoImagen, $this->sara, '2027-01-19');
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Requiere renovación', $this->tipoImagen, $this->sara, '2027-01-20');

        $this->tipoImagen->update(['efecto_cambio_otorgante' => EfectoCambioOtorgante::Caduca]);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Otorgante ya no válido', $this->tipoImagen, $this->sara, '2026-12-20');

        $this->tipoImagen->update(['efecto_cambio_otorgante' => EfectoCambioOtorgante::SigueVigente]);
        $this->assertResultado(EstadoVerificacion::Cumple, null, $this->tipoImagen, $this->sara, '2027-02-01');
    }

    /** TF-CON-36 — Estados que no cumplen, con su motivo; la revocación no vale hacia atrás. [negativo] */
    #[Test]
    public function tf_con_36_estados_que_no_cumplen(): void
    {
        $registro = app(RegistroFirmaService::class);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'No existe', $this->tipoImagen, $this->ana);

        $hoja = $this->generarHoja($this->tipoImagen, $this->ana);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Pendiente de firma', $this->tipoImagen, $this->ana);

        $subido = $this->subirHoja($hoja, [$this->ana], $this->todoOtorgado($this->tipoImagen, false))->sole();
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Pendiente de revisión', $this->tipoImagen, $this->ana);

        $registro->revisar($subido, $this->psicologaVallecas);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Denegado', $this->tipoImagen, $this->ana);

        $otorgado = $this->otorgado($this->tipoImagen, $this->ana, [$this->ana], '2026-12-05')->sole();
        Carbon::setTestNow('2026-12-10 10:00:00');
        $registro->revocar($otorgado, $this->psicologaVallecas, 'Lo revoca la interesada');
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->assertResultado(EstadoVerificacion::Cumple, null, $this->tipoImagen, $this->ana, '2026-12-09');
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Revocado', $this->tipoImagen, $this->ana, '2026-12-10');

        $caducado = $this->generarHoja($this->tipoImagen, $this->ana)->consentimientos->sole();
        $caducado->update(['estado' => EstadoConsentimiento::Caducado]);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Caducado', $this->tipoImagen, $this->ana);

        $anulado = $this->generarHoja($this->tipoImagen, $this->ana)->consentimientos->sole();
        $registro->anular($anulado, $this->psicologaVallecas, 'Hoja generada por error');
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Anulado', $this->tipoImagen, $this->ana);
    }

    /** TF-CON-37 — Vía del art. 156: con soporte e «informado», cumple; sin soporte, no. [negativo] */
    #[Test]
    public function tf_con_37_via_art_156(): void
    {
        // Registrado sin el documento de soporte (el servicio no lo admite: se fuerza en el modelo)
        $sinSoporte = $this->consentimientoPendiente($this->tipoPsico, $this->hugo, ViaAlternativa::Art156);
        OtorganteConsentimiento::create(['consentimiento_id' => $sinSoporte->id, 'rol_otorgante' => RolOtorgante::TitularPatriaPotestad, 'ciudadano_id' => $this->marta->id, 'firmo' => true]);
        ResultadoApartado::create(['consentimiento_id' => $sinSoporte->id, 'apartado_id' => null, 'otorgado' => true]);
        $sinSoporte->update(['estado' => EstadoConsentimiento::PendienteRevision, 'fecha_firma' => '2026-12-15']);
        $sinSoporte->update(['estado' => EstadoConsentimiento::Otorgado, 'vigente_desde' => '2026-12-15']);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Falta el documento de soporte de la vía', $this->tipoPsico, $this->hugo);

        $hoja = $this->generarHoja($this->tipoPsico, $this->hugo, [0 => $this->marta->id], ViaAlternativa::Art156);
        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->marta]), DomainException::class);
        $this->assertThrows(fn () => $this->subirHoja($hoja, [$this->marta], soporte: $this->escaneo()), DomainException::class);

        $registros = $this->subirHoja($hoja, [$this->marta], soporte: $this->escaneo(), informado: ['fecha' => '2026-12-10', 'medio' => 'Burofax']);
        app(RegistroFirmaService::class)->revisar($registros->sole(), $this->psicologaVallecas);

        $consentimiento = $registros->sole()->fresh();
        $this->assertTrue($consentimiento->reservado);
        $this->assertFalse($this->tipoPsico->reservado);
        $this->assertSame(['fecha' => '2026-12-10', 'medio' => 'Burofax'], $consentimiento->otorgantes->firstWhere('ciudadano_id', $this->marta->id)?->datos_informado);
        $this->assertResultado(EstadoVerificacion::Cumple, null, $this->tipoPsico, $this->hugo);
    }

    /** TF-CON-43 (verificación) — Firmado con un texto sin validar cumple igual, señalado como borrador. */
    #[Test]
    public function tf_con_43_borrador_cumple_y_se_senala(): void
    {
        $olga = $this->personaConHistoria('Olga', '1980-01-01', $this->cssNorte);
        $this->otorgado($this->tipoImagenCss, $olga, [$olga], usuario: $this->tsNorte);

        $resultado = $this->verificar($this->tipoImagenCss, $olga, centro: $this->cssNorte);
        $this->assertSame(EstadoVerificacion::Cumple, $resultado->estado);
        $this->assertTrue($resultado->borrador);

        $this->otorgado($this->tipoImagen, $this->ana, [$this->ana]);
        $this->assertFalse($this->verificar($this->tipoImagen, $this->ana)->borrador);
    }

    /** TF-CON-44 (verificación) — Una versión que exige renovar deja los anteriores con aviso 30 días, y después no cumplen. [negativo] */
    #[Test]
    public function tf_con_44_version_que_exige_renovar(): void
    {
        $olga = $this->personaConHistoria('Olga', '1980-01-01', $this->cssNorte);
        $this->otorgado($this->tipoImagenCss, $olga, [$olga], usuario: $this->tsNorte);

        $catalogo = app(CatalogoConsentimientosService::class);
        $v2 = $catalogo->crearBorrador($this->tipoImagenCss, $this->admin, $this->tipoImagenCss->versionPublicada);
        $catalogo->publicar($v2, $this->admin, validada: true, exigeRenovar: true);

        $this->assertResultado(EstadoVerificacion::CumpleConAviso, 'Requiere renovación antes del 14/01/2027', $this->tipoImagenCss, $olga, centro: $this->cssNorte);
        $this->assertResultado(EstadoVerificacion::CumpleConAviso, null, $this->tipoImagenCss, $olga, '2027-01-14', $this->cssNorte);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'Requiere renovación', $this->tipoImagenCss, $olga, '2027-01-15', $this->cssNorte);

        // Renovado con la versión nueva: cumple, ya sin la marca de borrador
        $this->otorgado($this->tipoImagenCss, $olga, [$olga], usuario: $this->tsNorte);
        $renovado = $this->verificar($this->tipoImagenCss, $olga, '2027-01-15', $this->cssNorte);
        $this->assertSame(EstadoVerificacion::Cumple, $renovado->estado);
        $this->assertFalse($renovado->borrador);
    }

    /** TF-CON-47 (verificación) — Un consentimiento vale solo para su propietario. [negativo] */
    #[Test]
    public function tf_con_47_un_consentimiento_vale_para_su_propietario(): void
    {
        $tipoUsera = $this->tipoConsentimiento($this->ciamUsera, 'imagen_usera', 'Imagen en el CIAM de Usera', [
            [['tipo' => 'edad_menor_que', 'n' => 18], RolOtorgante::TitularPatriaPotestad, false],
        ], ['clave_comun' => 'uso_imagen']);
        $this->otorgado($this->tipoImagen, $this->lucas, [$this->ana], elegidos: [0 => $this->ana->id]);

        $verificador = app(VerificadorConsentimiento::class);
        $this->assertSame(EstadoVerificacion::Cumple, $this->verificar($this->tipoImagen, $this->lucas)->estado);
        $this->assertResultado(EstadoVerificacion::NoCumple, 'No existe', $tipoUsera, $this->lucas, centro: $this->ciamUsera);

        $this->assertTrue($verificador->aplicaEnContexto(['tipo_id' => $this->tipoImagen->id], $this->contexto($this->ciamVallecas)));
        $this->assertFalse($verificador->aplicaEnContexto(['tipo_id' => $this->tipoImagen->id], $this->contexto($this->ciamUsera)));
        $this->assertFalse($verificador->aplicaEnContexto(['tipo_id' => $tipoUsera->id], $this->contexto($this->ciamVallecas)));
    }

    /** TF-CON-15 — Requisito de consentimiento en Filament: solo su centro, sus tipos de plan y sus actividades. [negativo] */
    #[Test]
    public function tf_con_15_filament_de_requisitos(): void
    {
        $tallerVallecas = $this->actividadEn($this->ciamVallecas, 'Taller de Vallecas');
        $tallerUsera = $this->actividadEn($this->ciamUsera, 'Taller de Usera');
        $clave = VerificadorConsentimiento::CLAVE;
        $imagen = ['tipo_id' => $this->tipoImagen->id];

        $this->assertSame([$this->ciamVallecas->id => $this->ciamVallecas->nombre], RequisitoAccionResource::opcionesAmbito('centro', $clave, $imagen));
        $this->assertSame([$tallerVallecas->id], array_keys(RequisitoAccionResource::opcionesAmbito('actividad', $clave, $imagen)));
        $this->assertArrayHasKey($this->planPia->id, RequisitoAccionResource::opcionesAmbito('tipo_plan', $clave, $imagen));
        $this->assertSame([], RequisitoAccionResource::opcionesAmbito('centro', $clave, ['tipo_id' => $this->tipoRmi->id]));

        foreach ([
            [AmbitoRequisito::Global, null, $imagen],
            [AmbitoRequisito::TipoCentro, $this->tipoCiam->id, $imagen],
            [AmbitoRequisito::Centro, $this->ciamUsera->id, $imagen],
            [AmbitoRequisito::Actividad, $tallerUsera->id, $imagen],
            [AmbitoRequisito::Centro, $this->ciamVallecas->id, ['tipo_id' => $this->tipoRmi->id]],
            [AmbitoRequisito::Centro, $this->ciamVallecas->id, ['tipo_id' => $this->tipoImagen->id, 'apartado' => 'no_existe']],
        ] as [$ambito, $id, $parametros]) {
            $this->assertThrows(fn () => $this->requisitoConsentimiento($ambito, $id, $parametros), DomainException::class);
        }
        $this->assertSame(0, RequisitoAccion::count());

        $this->requisitoConsentimiento(AmbitoRequisito::Actividad, $tallerVallecas->id, $imagen + ['apartado' => 'publicacion']);
        $this->requisitoConsentimiento(AmbitoRequisito::TipoPlan, $this->planPia->id, $imagen);

        $this->actingAs($this->admin);
        Livewire::test(CreateRequisitoAccion::class)
            ->fillForm([
                'accion' => AccionRequisito::DarCita->value,
                'tipo_requisito' => $clave,
                'nivel' => NivelRequisito::Bloqueante->value,
                'ambito_tipo' => AmbitoRequisito::Centro->value,
                'ambito_id' => $this->ciamVallecas->id,
                'parametros' => ['tipo_id' => $this->tipoImagen->id, 'apartado' => 'uso_interno'],
            ])
            ->call('create')
            ->assertHasNoFormErrors();
        $this->assertSame(['apartado' => 'uso_interno', 'tipo_id' => $this->tipoImagen->id], collect(RequisitoAccion::latest('id')->first()?->parametros)->sortKeys()->all());
        $this->assertSame([$this->tipoImagen->id], app(GeneracionConsentimientoService::class)->tiposDisponibles($this->psicologaVallecas)->where('id', $this->tipoImagen->id)->pluck('id')->all());
    }

    /** @param array<string, mixed> $parametros */
    private function requisitoConsentimiento(AmbitoRequisito $ambito, ?int $ambitoId, array $parametros): RequisitoAccion
    {
        return RequisitoAccion::create([
            'accion' => $ambito === AmbitoRequisito::Actividad ? AccionRequisito::InscribirActividad : AccionRequisito::CrearPlan,
            'ambito_tipo' => $ambito,
            'ambito_id' => $ambitoId,
            'tipo_requisito' => VerificadorConsentimiento::CLAVE,
            'parametros' => $parametros,
            'nivel' => NivelRequisito::Bloqueante,
            'activo' => true,
        ]);
    }

    private function verificar(TipoConsentimiento $tipo, Ciudadano $persona, ?string $fecha = null, ?Centro $centro = null): ResultadoRequisito
    {
        return app(VerificadorConsentimiento::class)->evaluar($persona, ['tipo_id' => $tipo->id], $this->contexto($centro ?? $this->ciamVallecas, $fecha));
    }

    private function assertResultado(EstadoVerificacion $estado, ?string $motivo, TipoConsentimiento $tipo, Ciudadano $persona, ?string $fecha = null, ?Centro $centro = null): void
    {
        $resultado = $this->verificar($tipo->fresh(), $persona, $fecha, $centro);
        $this->assertSame($estado, $resultado->estado, (string) $resultado->motivo);
        if ($motivo !== null) {
            $this->assertSame($motivo, $resultado->motivo);
        }
    }

    private function contexto(Centro $centro, ?string $fecha = null): ContextoAccion
    {
        return new ContextoAccion(AccionRequisito::DarCita, $centro, $this->psicologaVallecas, fecha: $fecha === null ? null : Carbon::parse($fecha));
    }
}
