<?php

namespace Database\Seeders\Demo\Ciam;

use App\Models\Ciudadano;
use App\Models\User;
use Database\Seeders\Ciam\TiposPlanCiam;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Support\OtorgantesElegidos;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Modules\Documentos\Models\DocumentoVersion;
use Modules\Intervencion\Enums\TipoEntrevista;
use RuntimeException;

/**
 * Alba, la hija de Lucía (demo del CIAM, paso 5): consentimiento de atención psicológica
 * otorgado por su madre y PIA infantil activo con la psicóloga infantil.
 *
 * Aparte de `DemoCiamSeeder` porque guarda la hoja firmada en la custodia de documentos: se
 * lanza **desde la copia de staging y como www-data**, cuyo disco de documentos es el que sirve
 * staging (como `ConsentimientosPruebaSeeder`). Después de `DemoCiamSeeder`. Con
 * CIAM_DEMO_DRY_RUN=1 lo hace todo y lo deshace, ficheros incluidos.
 */
class DemoCiamConsentimientosSeeder extends EscenasCiam
{
    /** @var list<int> Documentos guardados, para borrar sus ficheros en la simulación. */
    private array $documentos = [];

    protected function cargar(): void
    {
        $lucia = $this->delMundo('ciam_demo.lucia', Ciudadano::class);
        if ($lucia === null) {
            throw new RuntimeException('Falta Lucía: lanza antes DemoCiamSeeder.');
        }
        $infantil = $this->usuario(DemoCiamSeeder::PSICOLOGA_INFANTIL);

        $this->momento('2026-09-10 17:00');
        $alba = $this->persona('ciam_demo.alba', [
            'nombre' => 'Alba', 'apellido1' => 'Herrera', 'apellido2' => 'Moreno', 'fecha_nacimiento' => '2015-04-02', 'sexo' => 'F',
            'direccion_texto' => $lucia->direccion_texto, 'codigo_postal' => $lucia->codigo_postal,
        ]);
        $this->progenitor('ciam_demo.alba.madre', $alba, $lucia);
        $historia = $this->historia('ciam_demo.alba', $alba, $this->ciam, $infantil);
        $this->asignarCentro('ciam_demo.alba', $alba, $this->ciam);
        $this->proteger($alba, $infantil, 'Hija de una víctima de violencia de género atendida en el CIAM (datos de la demo)');
        $this->entrevista('ciam_demo.alba.entrevista_inicial', $historia, $infantil, TipoEntrevista::Inicial,
            'Primera cita con Alba y su madre. Alba presenció la agresión de agosto. Le cuesta dormir sola y se niega a ir a casa de su padre. Su madre firma la autorización para la atención psicológica.');

        $this->otorgar('ciam_demo.alba.consentimiento_psicologica', $alba, $lucia, $infantil);

        $vinculo = $this->ficha('ciam_demo.alba.ficha_vinculo', $historia, $infantil, 'vg_infantil_relacion_materno_filial', [
            'apego' => 'Inseguro', 'inversion_roles' => true,
            'inversion_roles_detalle' => 'Intenta cuidar y consolar a su madre; oculta su propio malestar para no preocuparla.',
            'relacion_agresor' => ['seleccion' => ['miedo', 'conflictos_de_lealtades'], 'otro' => null],
            'problemas_iguales' => false,
        ]);

        $this->momento('2026-09-14 17:00');
        $this->plan('ciam_demo.alba.pia_infantil', $historia, TiposPlanCiam::PIA_INFANTIL, $this->ciam, $infantil, [$vinculo],
            'Exposición a la violencia contra su madre, con una agresión presenciada. Miedo e hipervigilancia, problemas de sueño, inversión de roles y conflicto de lealtades con su padre.', 3,
            ['Psicóloga (madre)' => $this->usuario('psicologa.ciam@vida.local')]);
    }

    /** Genera la hoja, la sube firmada (el «escaneo» es la propia hoja) y la revisa. */
    private function otorgar(string $clave, Ciudadano $titular, Ciudadano $madre, User $profesional): void
    {
        $this->registrador->obtenerOCrear($clave, Consentimiento::class, function () use ($titular, $madre, $profesional): Consentimiento {
            $this->como($profesional);
            $tipo = TipoConsentimiento::where('propietario_type', $this->ciam->getMorphClass())->where('propietario_id', $this->ciam->id)
                ->where('codigo', 'atencion_psicologica_menores')->firstOrFail();
            $hoja = app(GeneracionConsentimientoService::class)->generar($tipo, [$titular], new OtorgantesElegidos([]), null, $profesional);

            $escaneo = tempnam(sys_get_temp_dir(), 'consentimiento-demo-');
            file_put_contents($escaneo, $hoja->contenido);

            try {
                $apartados = $tipo->versionPublicada?->apartados->pluck('codigo')->all() ?? [];
                /** @var Collection<int, Consentimiento> $registros */
                $registros = app(RegistroFirmaService::class)->subirFirmado($hoja->codigoHoja, $escaneo, new DatosFirma(
                    fechaFirma: Carbon::today(),
                    resultados: $apartados === [] ? [DatosFirma::SIN_APARTADOS => true] : array_fill_keys($apartados, true),
                    firmantes: [$madre->id],
                ), $profesional);
            } finally {
                unlink($escaneo);
            }

            $otorgado = app(RegistroFirmaService::class)->revisar($registros->sole(), $profesional)->sole();
            array_push($this->documentos, ...$otorgado->documentos()->pluck('documento_id')->all());

            return $otorgado;
        });
    }

    protected function deshacer(): void
    {
        $almacen = app(AlmacenDocumentos::class);
        DocumentoVersion::whereIn('documento_id', $this->documentos)->get()
            ->each(fn (DocumentoVersion $v) => $almacen->eliminar($v->clave_almacenamiento, $v->disco));
    }
}
