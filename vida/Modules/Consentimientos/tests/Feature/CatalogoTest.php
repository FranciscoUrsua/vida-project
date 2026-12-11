<?php

namespace Modules\Consentimientos\Tests\Feature;

use App\Filament\Resources\TipoConsentimientoResource;
use App\Filament\Resources\TipoConsentimientoResource\Pages\CreateTipoConsentimiento;
use App\Filament\Resources\TipoConsentimientoResource\Pages\EditTipoConsentimiento;
use DomainException;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Repeater;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use LogicException;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Consentimientos\Enums\EstadoVersion;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Models\VersionConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Consentimientos\Tests\Concerns\ConsentimientosTestSetup;
use Modules\Documentos\Enums\FamiliaDocumental;
use Modules\Documentos\Enums\OrigenEni;
use Modules\Documentos\Models\TipoDocumental;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Catálogo (TF-CON-16 a 18), en el modelo y en el servicio del catálogo. Lo que solo es de Filament
 * («un tipo sin reglas no se guarda», previsualizar) llega con el paso 4.
 *
 * @see docs/instrucciones-cli/2026-12-consentimientos-tests.md
 */
class CatalogoTest extends TestCase
{
    use ConsentimientosTestSetup;
    use RefreshDatabase;

    private CatalogoConsentimientosService $catalogo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->montarConsentimientos();
        $this->catalogo = app(CatalogoConsentimientosService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** TF-CON-16 — Tipo, propietario y tipo documental. */
    #[Test]
    public function tf_con_16_tipo_propietario_y_tipo_documental(): void
    {
        $documental = $this->tipoImagen->tipoDocumental;
        $this->assertSame(FamiliaDocumental::AportadoCiudadano, $documental->familia);
        $this->assertSame(OrigenEni::Ciudadano, $documental->origen_eni);
        $this->assertSame(['ciudadano'], $documental->vinculables);
        $this->assertTrue($this->tipoImagen->propietario->is($this->ciamVallecas));
        $this->assertSame('CIAM Puente de Vallecas', $this->tipoImagen->nombrePropietario());
        $this->assertSame($this->servicioRmi->nombre, $this->tipoRmi->nombrePropietario());

        // El mismo código en otro propietario se admite (lo hace el escenario); en el mismo, no
        $this->assertSame('uso_imagen', $this->tipoImagenCss->codigo);
        $this->assertThrows(fn () => $this->catalogo->crearTipo($this->ciamVallecas, ['codigo' => 'uso_imagen', 'nombre' => 'Otro', 'naturaleza' => NaturalezaConsentimiento::Consentimiento]), QueryException::class);

        // Si el tipo no se guarda, tampoco su tipo documental (misma transacción) [negativo]
        $documentales = TipoDocumental::count();
        $this->assertThrows(fn () => $this->catalogo->crearTipo($this->ciamUsera, ['codigo' => 'Uso Imagen', 'nombre' => 'Imagen', 'naturaleza' => NaturalezaConsentimiento::Consentimiento]), DomainException::class);
        $this->assertSame($documentales, TipoDocumental::count());

        // Propietario: solo centro o servicio [negativo]
        $this->assertThrows(fn () => TipoConsentimiento::create([
            'propietario_type' => $this->uoArea->getMorphClass(), 'propietario_id' => $this->uoArea->id, 'codigo' => 'general',
            'nombre' => 'General del Área', 'naturaleza' => NaturalezaConsentimiento::Consentimiento, 'tipo_documental_id' => $documental->id,
        ]), DomainException::class);

        // Sin registros, el código cambia; con registros, ni código ni propietario, y no se borra [negativo]
        $this->tipoDatos->update(['codigo' => 'tratamiento_datos_2026']);
        $this->consentimientoPendiente($this->tipoImagen, $this->lucas);
        $this->assertThrows(fn () => $this->tipoImagen->fresh()->update(['codigo' => 'imagen']), DomainException::class);
        $this->assertThrows(fn () => $this->tipoImagen->fresh()->update(['propietario_id' => $this->ciamUsera->id]), DomainException::class);
        $this->assertThrows(fn () => $this->tipoImagen->fresh()->delete(), DomainException::class);
        $this->assertSame('uso_imagen', $this->tipoImagen->fresh()->codigo);

        $this->tipoImagen->fresh()->update(['activo' => false, 'nombre' => 'Uso de imagen (2026)']);
        $this->assertFalse(TipoConsentimiento::activos()->whereKey($this->tipoImagen->id)->exists());

        // Los de unos propietarios
        $this->assertEqualsCanonicalizing(
            [$this->tipoActividades->id, $this->tipoPsico->id, $this->tipoDatos->id, $this->tipoRmi->id],
            TipoConsentimiento::activos()->dePropietarios(collect([$this->ciamVallecas, $this->servicioRmi]))->pluck('id')->all(),
        );
        $this->assertSame([], TipoConsentimiento::dePropietarios(collect())->pluck('id')->all());
    }

    /** TF-CON-17 — Versiones: una publicada, y publicada o retirada no se toca. */
    #[Test]
    public function tf_con_17_versiones(): void
    {
        $v1 = $this->tipoImagen->versionPublicada;
        $this->assertSame(1, $v1->numero);

        $v2 = $this->catalogo->crearBorrador($this->tipoImagen, $this->admin, $v1);
        $this->assertSame(2, $v2->numero);
        $this->assertSame(['uso_interno', 'publicacion'], $v2->apartados->pluck('codigo')->all());
        $this->assertThrows(fn () => $this->catalogo->crearBorrador($this->tipoImagen, $this->admin), DomainException::class);

        $v2->update(['texto' => 'Texto revisado de la versión 2.']);
        $this->catalogo->publicar($v2, $this->admin, validada: true);

        $this->assertSame(EstadoVersion::Retirada, $v1->fresh()->estado);
        $this->assertNotNull($v1->fresh()->retirada_at);
        $this->assertTrue($this->tipoImagen->fresh()->versionPublicada->is($v2));
        $this->assertSame(1, VersionConsentimiento::where('tipo_consentimiento_id', $this->tipoImagen->id)->where('estado', 'publicada')->count());

        // También el índice: dos publicadas no caben [negativo]
        $this->assertThrows(fn () => DB::transaction(fn () => DB::table('consentimiento_versiones')->where('id', $v1->id)->update(['estado' => 'publicada'])), QueryException::class);

        // Publicada: ni texto, ni validada, ni apartados [negativo]
        $v2 = $v2->fresh();
        $this->assertThrows(fn () => $v2->update(['texto' => 'Otro']), LogicException::class);
        $this->assertThrows(fn () => $v2->fresh()->update(['validada' => false]), LogicException::class);
        $this->assertThrows(fn () => $v2->apartados()->first()->update(['texto' => 'Otro']), LogicException::class);
        $this->assertThrows(fn () => $v2->apartados()->create(['codigo' => 'nuevo', 'texto' => 'Nuevo']), LogicException::class);
        $this->assertThrows(fn () => $v2->apartados()->first()->delete(), LogicException::class);
        $this->assertThrows(fn () => $v2->fresh()->delete(), LogicException::class);

        // Retirada: nada [negativo]
        $this->assertThrows(fn () => $v1->fresh()->update(['texto' => 'Otro']), LogicException::class);
        $this->assertThrows(fn () => $v1->fresh()->update(['estado' => EstadoVersion::Publicada]), LogicException::class);
        $this->assertThrows(fn () => $this->catalogo->publicar($v1->fresh(), $this->admin), DomainException::class);
    }

    /** TF-CON-18 — Reglas que necesitan el ámbito de representación del tipo. [negativo] */
    #[Test]
    public function tf_con_18_validacion_de_reglas(): void
    {
        foreach ([RolOtorgante::RepresentanteAmbito, RolOtorgante::PersonaConCurador] as $otorgante) {
            $this->assertThrows(fn () => $this->tipoActividades->reglas()->create([
                'orden' => 5, 'condicion' => ['tipo' => 'medida_apoyo_representativa'], 'otorgante' => $otorgante,
            ]), DomainException::class);
        }

        // Quitar el ámbito a un tipo con reglas que lo usan
        $this->assertThrows(fn () => $this->tipoImagen->update(['ambito_representacion' => null]), DomainException::class);

        // Condición fuera del catálogo
        $this->assertThrows(fn () => $this->tipoActividades->reglas()->create([
            'orden' => 5, 'condicion' => ['tipo' => 'discapacidad'], 'otorgante' => RolOtorgante::Persona,
        ]), DomainException::class);

        // Con el ámbito, se admite
        $this->tipoActividades->update(['ambito_representacion' => AmbitoRepresentacion::Actividades]);
        $regla = $this->tipoActividades->reglas()->create([
            'orden' => 5, 'condicion' => ['tipo' => 'medida_apoyo_representativa'], 'otorgante' => RolOtorgante::RepresentanteAmbito,
        ]);
        $this->assertSame(['tipo' => 'medida_apoyo_representativa'], $regla->condicion);
    }

    /** Escaneo opcional solo en información recibida; una sola forma de vigencia. [negativo] */
    #[Test]
    public function escaneo_y_vigencia(): void
    {
        $this->assertThrows(fn () => $this->tipoImagen->update(['exige_escaneo' => false]), DomainException::class);
        $this->tipoDatos->update(['exige_escaneo' => false]);
        $this->assertFalse($this->tipoDatos->fresh()->exige_escaneo);

        $this->assertThrows(fn () => $this->tipoImagen->update(['vigencia_meses' => 12, 'vigencia_hasta_cierre_hs' => true]), DomainException::class);
    }

    /** TF-CON-18 (Filament) — Sin reglas, o con curador sin ámbito, el tipo no se guarda. [negativo] */
    #[Test]
    public function tf_con_18_formulario_de_filament(): void
    {
        $this->actingAs($this->admin);
        $deshacer = Repeater::fake();
        $tipos = TipoConsentimiento::count();

        Livewire::test(CreateTipoConsentimiento::class)
            ->fillForm($this->datosFormulario(['reglas' => []]))
            ->call('create')
            ->assertHasFormErrors(['reglas']);

        Livewire::test(CreateTipoConsentimiento::class)
            ->fillForm($this->datosFormulario(['reglas' => [
                ['condicion' => ['tipo' => 'medida_apoyo_representativa'], 'otorgante' => RolOtorgante::RepresentanteAmbito->value, 'firma_persona' => false],
            ]]))
            ->call('create')
            ->assertHasFormErrors(['reglas.0.otorgante']);

        $this->assertSame($tipos, TipoConsentimiento::count());
        $deshacer();
    }

    /** Alta completa desde Filament: tipo, tipo documental, reglas en orden y vías, en una transacción. */
    #[Test]
    public function alta_desde_filament(): void
    {
        $this->actingAs($this->admin);
        $deshacer = Repeater::fake();

        Livewire::test(CreateTipoConsentimiento::class)
            ->fillForm($this->datosFormulario([
                'ambito_representacion' => AmbitoRepresentacion::Actividades->value,
                'vigencia_modo' => TipoConsentimientoResource::VIGENCIA_MESES,
                'vigencia_meses' => 12,
                'vias' => [['via' => ViaAlternativa::Art156->value]],
            ]))
            ->call('create')
            ->assertHasNoFormErrors();
        $deshacer();

        $tipo = TipoConsentimiento::where('codigo', 'salidas')->sole();
        $this->assertTrue($tipo->propietario->is($this->ciamUsera));
        $this->assertSame('consentimiento_centro_'.$this->ciamUsera->id.'_salidas', $tipo->tipoDocumental->codigo);
        $this->assertSame(12, $tipo->vigencia_meses);
        $this->assertFalse($tipo->vigencia_hasta_cierre_hs);
        $this->assertSame([RolOtorgante::TitularPatriaPotestad, RolOtorgante::Persona], $tipo->reglas->pluck('otorgante')->all());
        $this->assertEquals(['tipo' => 'edad_menor_que', 'n' => 18], $tipo->reglas->first()->condicion);
        $this->assertSame([ViaAlternativa::Art156], $tipo->vias->pluck('via')->all());
        $this->assertSame(RolOtorgante::TitularPatriaPotestad, $tipo->vias->first()->otorgante);
    }

    /** Con registros: propietario y código bloqueados, sin borrar; se desactiva. Sin registros, se borra. [negativo] */
    #[Test]
    public function edicion_con_registros(): void
    {
        $this->actingAs($this->admin);
        $this->consentimientoPendiente($this->tipoImagen, $this->lucas);

        Livewire::test(EditTipoConsentimiento::class, ['record' => $this->tipoImagen->getRouteKey()])
            ->assertFormFieldDisabled('codigo')
            ->assertFormFieldDisabled('propietario')
            ->assertActionHidden(DeleteAction::class)
            ->fillForm(['activo' => false])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertFalse($this->tipoImagen->fresh()->activo);
        $this->assertSame('uso_imagen', $this->tipoImagen->fresh()->codigo);

        Livewire::test(EditTipoConsentimiento::class, ['record' => $this->tipoDatos->getRouteKey()])
            ->assertFormFieldEnabled('codigo')
            ->callAction(DeleteAction::class);
        $this->assertNull(TipoConsentimiento::find($this->tipoDatos->id));
    }

    /** TF-CON-42 (catálogo) — Solo adm_sistema gestiona tipos. [negativo] */
    #[Test]
    public function solo_adm_sistema_gestiona_el_catalogo(): void
    {
        $this->actingAs($this->admin)->get(TipoConsentimientoResource::getUrl('index'))->assertOk();
        $this->get(TipoConsentimientoResource::getUrl('edit', ['record' => $this->tipoImagen]))->assertOk();

        foreach ([$this->psicologaVallecas, $this->directoraVallecas, $this->coordIgualdad] as $usuario) {
            $this->actingAs($usuario);
            $this->assertFalse(TipoConsentimientoResource::canViewAny());
            $this->assertFalse(TipoConsentimientoResource::canCreate());
            $this->assertFalse(TipoConsentimientoResource::canEdit($this->tipoImagen));
            $this->assertNotSame(200, $this->get(TipoConsentimientoResource::getUrl('index'))->status());
        }
    }

    /**
     * @param array<string, mixed> $cambios
     *
     * @return array<string, mixed>
     */
    private function datosFormulario(array $cambios = []): array
    {
        return [
            'propietario' => "centro:{$this->ciamUsera->id}",
            'nombre' => 'Salidas y excursiones',
            'codigo' => 'salidas',
            'naturaleza' => NaturalezaConsentimiento::Autorizacion->value,
            'activo' => true,
            'vigencia_modo' => TipoConsentimientoResource::VIGENCIA_INDEFINIDA,
            'efecto_cambio_otorgante' => 'requiere_renovacion',
            'dias_gracia' => 30,
            'reglas' => [
                ['condicion' => ['tipo' => 'edad_menor_que', 'n' => 18], 'otorgante' => RolOtorgante::TitularPatriaPotestad->value, 'firma_persona' => false],
                ['condicion' => ['tipo' => 'siempre'], 'otorgante' => RolOtorgante::Persona->value, 'firma_persona' => false],
            ],
            'vias' => [],
            ...$cambios,
        ];
    }
}
