<?php

namespace Modules\Documentos\Tests\Feature\Cierre;

use App\Filament\Resources\DocumentoResource;
use App\Filament\Resources\DocumentoResource\Pages\ListDocumentos;
use App\Models\HistoriaSocial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Tests\Concerns\DocumentosTestSetup;
use PHPUnit\Framework\Attributes\Test;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Cierre de la 1.0, P3: `adm_sistema` ve los metadatos de los documentos en el backoffice, pero no
 * lee la Historia Social ni abre el contenido de los documentos (TF-CIE-15 a 17).
 */
class AdmSistemaSinContenidoTest extends TestCase
{
    use DocumentosTestSetup;
    use RefreshDatabase;

    private const MIGRACION = 'database/migrations/2026_12_09_200001_adm_sistema_sin_contenido_de_la_historia.php';

    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararDocumentos();
    }

    /** TF-CIE-15 — `HistoriaSocialPolicy::view` niega la Historia Social a `adm_sistema`, también el detalle del documento en el backoffice. [negativo] */
    #[Test]
    public function tf_cie_15_adm_sistema_sin_historia_social(): void
    {
        $historia = HistoriaSocial::create([
            'ciudadano_id' => $this->ana->id,
            'unidad_organizativa_id' => $this->uo->id,
            'ciudadano_protegido' => false,
            'estado' => 'abierta',
        ]);
        $documento = $this->alta([$this->ana], $this->tipoEmpadronamiento);

        $this->assertFalse(Gate::forUser($this->admin)->allows('view', $historia));
        $this->assertTrue(Gate::forUser($this->profesional)->allows('view', $historia));

        $this->actingAs($this->admin)
            ->get(DocumentoResource::getUrl('view', ['record' => $documento]))
            ->assertForbidden();
    }

    /** TF-CIE-16 — `adm_sistema` ve la lista con los metadatos, sin «Ver PDF», y la descarga directa da 403. [negativo] */
    #[Test]
    public function tf_cie_16_metadatos_si_contenido_no(): void
    {
        $documento = $this->alta([$this->ana], $this->tipoEmpadronamiento);

        $this->actingAs($this->admin)
            ->get(DocumentoResource::getUrl('index'))
            ->assertOk()
            ->assertSee($this->tipoEmpadronamiento->nombre);

        Livewire::actingAs($this->admin)->test(ListDocumentos::class)
            ->assertCanSeeTableRecords([$documento])
            ->assertTableActionHidden('ver_fichero', $documento);

        $url = URL::temporarySignedRoute('documentos.descargar', now()->addMinutes(5), ['documento' => $documento->id]);
        $this->actingAs($this->admin)->get($url)->assertForbidden();
        $this->actingAs($this->profesional)->get($url)->assertOk();
    }

    /** TF-CIE-17 — La migración es idempotente: dos ejecuciones dejan a `adm_sistema` sin `historia.leer` ni `documento.ver_carpeta`, y a `supervision` sin `backoffice.documentos_ver` (DS-2026-12-09-09). */
    #[Test]
    public function tf_cie_17_migracion_idempotente(): void
    {
        $admSistema = Role::findByName('adm_sistema');
        $admSistema->givePermissionTo(['historia.leer', 'documento.ver_carpeta']);
        $this->assertTrue($this->admin->fresh()?->can('historia.leer'));
        $supervision = Role::findByName('supervision');
        $supervision->givePermissionTo('backoffice.documentos_ver');

        $migracion = require base_path(self::MIGRACION);
        $migracion->up();
        $migracion->up();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = $this->admin->fresh();
        $this->assertFalse($admin->can('historia.leer'));
        $this->assertFalse($admin->can('documento.ver_carpeta'));
        $this->assertTrue($admin->can('historia.abrir'));
        $this->assertTrue($admin->can('backoffice.documentos_ver'));
        $this->assertFalse($supervision->fresh()?->hasPermissionTo('backoffice.documentos_ver'));
        $this->assertSame(0, DB::table('role_has_permissions')->where('role_id', $admSistema->id)
            ->whereIn('permission_id', DB::table('permissions')->whereIn('name', ['historia.leer', 'documento.ver_carpeta'])->select('id'))->count());
    }
}
