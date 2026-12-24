<?php

namespace Tests;

use App\Models\UnidadOrganizativa;
use Database\Seeders\Demo\CredencialesDemo;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\ParallelTesting;
use Modules\Agenda\Models\TipoSlot;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\TipoCentro;

/**
 * Caso base de los tests de la aplicación.
 */
abstract class TestCase extends BaseTestCase
{
    /**
     * Ningún test escribe en el fichero local de credenciales de los mundos de demo (el de quien
     * desarrolla): cada uno tiene el suyo, que empieza vacío y se borra al terminar.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $ruta = $this->carpetaTemporalDeTest('credenciales_demo').'/credenciales-demo.json';
        @unlink($ruta);
        $this->app->bind(CredencialesDemo::class, fn () => new CredencialesDemo($ruta));
        $this->beforeApplicationDestroyed(fn () => @unlink($ruta));
        // Los bloqueos de mundos incluyen almacenamiento: aislarlo también por proceso del nightly.
        $almacen = $this->carpetaTemporalDeTest('mundos_storage');
        $documentos = $this->carpetaTemporalDeTest('mundos_documentos');
        File::ensureDirectoryExists($almacen);
        File::ensureDirectoryExists($documentos);
        config([
            'vida.instantaneas.carpetas' => ['storage' => $almacen, 'documentos' => $documentos],
            'vida.mundos.control' => $this->carpetaTemporalDeTest('mundos_control'),
        ]);
        $control = $this->carpetaTemporalDeTest('mundos_control');
        $this->beforeApplicationDestroyed(fn () => File::deleteDirectory($control));
        if (ParallelTesting::token()) {
            config(['filesystems.disks.documentos.root' => $documentos]);
        } else {
            // En local ya se exige la custodia temporal de DOCUMENTOS_RUTA.
            config(['vida.instantaneas.carpetas.documentos' => config('filesystems.disks.documentos.root')]);
        }
    }

    /**
     * Carpeta temporal de tests propia del proceso.
     *
     * Con `php artisan test --parallel` cada proceso tiene su token: una carpeta fija
     * compartida (p. ej. la zona de ingesta, que cada test vacía al empezar) haría que
     * un proceso borrase los ficheros de otro.
     *
     * @param string $nombre Nombre de la carpeta bajo storage/framework/testing.
     *
     * @return string Ruta absoluta (no se crea).
     */
    protected function carpetaTemporalDeTest(string $nombre): string
    {
        $token = ParallelTesting::token();

        return storage_path('framework/testing/'.$nombre.($token ? '_'.$token : ''));
    }

    /**
     * Id de un tipo de centro de prueba con ese código; lo crea la primera vez.
     *
     * Todo centro tiene tipo (RN-01 de docs/modulo-tipo-centro.md): los tests que
     * solo necesitan «un centro» lo crean con `'tipo_centro_id' => $this->tipoCentroId()`.
     * Los que prueban la configuración del tipo usan sus propios datos
     * (TipoCentroTestSetup).
     *
     * @param string $codigo Código del tipo (p. ej. `css_general`, `ciam`).
     * @param array<string, mixed> $atributos Configuración del tipo si hay que crearlo.
     *
     * @return int
     */
    protected function tipoCentroId(string $codigo = 'css_general', array $atributos = []): int
    {
        $existente = TipoCentro::where('codigo', $codigo)->value('id');
        if ($existente !== null) {
            return (int) $existente;
        }

        $uoFuncional = UnidadOrganizativa::firstOrCreate(
            ['nombre' => 'UO funcional de pruebas'],
            ['tipo' => 'departamento', 'parent_id' => null, 'activa' => true],
        );

        return TipoCentro::create(array_merge([
            'codigo' => $codigo,
            'nombre' => 'Tipo '.$codigo,
            'siglas' => mb_strtoupper(mb_substr($codigo, 0, 20)),
            'unidad_organizativa_id' => $uoFuncional->id,
            'fecha_alta' => '2020-01-01',
        ], $atributos))->id;
    }

    /**
     * Rejilla de citas del tipo del centro (DS-2026-12-03-07): el tipo de slot de los huecos, su
     * duración y la reserva de urgencias; por defecto, la duración y el porcentaje del tipo de slot.
     */
    protected function configurarRejillaCitas(Centro|int $centro, TipoSlot $tipoSlot, ?int $duracion = null, ?int $porcentajeUrgencias = null): void
    {
        $centro = $centro instanceof Centro ? $centro : Centro::findOrFail($centro);

        TipoCentro::findOrFail($centro->tipo_centro_id)->update([
            'tipo_slot_citas_id' => $tipoSlot->id,
            'duracion_cita_min' => $duracion ?? $tipoSlot->duracion_minutos,
            'porcentaje_urgencias' => $porcentajeUrgencias ?? $tipoSlot->porcentaje_urgencias,
        ]);
    }

    /**
     * Centro de la UO (relación 1:1, RN-14); lo crea la primera vez.
     *
     * Atender a ciudadanos exige estar adscrito a la UO de un centro (RN-15): los
     * tests que crean un profesional adscrito a una UO y le hacen abrir historias,
     * registrar apuntes o dar citas llaman a esto para que esa UO tenga centro.
     *
     * @param UnidadOrganizativa|int $uo UO del centro.
     * @param string $codigoTipo Código del tipo de centro si hay que crearlo.
     *
     * @return Centro
     */
    protected function centroParaUo(UnidadOrganizativa|int $uo, string $codigoTipo = 'css_general'): Centro
    {
        $uoId = $uo instanceof UnidadOrganizativa ? $uo->id : $uo;

        return Centro::where('unidad_organizativa_id', $uoId)->first()
            ?? Centro::create([
                'tipo_centro_id' => $this->tipoCentroId($codigoTipo),
                'unidad_organizativa_id' => $uoId,
                'nombre' => 'Centro de '.UnidadOrganizativa::find($uoId)?->nombre,
                'tipo_gestion' => 'municipal_directo',
                'fecha_alta' => '2020-01-01',
            ]);
    }
}
