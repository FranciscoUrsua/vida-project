<?php

namespace Database\Seeders\Demo;

use App\Models\Ciudadano;
use App\Models\HistoriaSocial;
use App\Models\User;
use Database\Seeders\Ciam\TiposPlanCiam;
use Database\Seeders\Concerns\SoloFueraDeProduccion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Centro\Models\AsignacionCentro;
use Modules\Centro\Models\Centro;
use Modules\Ciudadania\Models\CiudadanoRelacion;
use Modules\Ciudadania\Services\ProteccionCiudadanoService;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Services\VerificadorConsentimiento;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Support\OtorgantesElegidos;
use Modules\Documentos\Contracts\AlmacenDocumentos;
use Modules\Documentos\Models\DocumentoVersion;
use Modules\Requisitos\Enums\AccionRequisito;
use Modules\Requisitos\Enums\AmbitoRequisito;
use Modules\Requisitos\Enums\NivelRequisito;
use Modules\Requisitos\Models\RequisitoAccion;
use Modules\Requisitos\Support\Condicion;
use RuntimeException;

/**
 * Datos de prueba de consentimientos en staging (paso 9.3 de
 * docs/instrucciones-cli/2026-12-consentimientos-implementacion.md), mundo «Prueba CIAM», etiqueta
 * TEST_CIAM. Aditivo e idempotente con `DemoRegistrador`:
 * - los tipos del CIAM Puente de Vallecas, que tienen que existir: los trae el paquete del municipio;
 * - un `uso_imagen` del CSS Entrevías, con la misma clave común y otro texto (la agrupación);
 * - requisito *inscribir en actividad* en el CIAM, menores de 18, autorización de actividades,
 *   salvable; requisito *crear plan* del PIA infantil (`pia_psicologica_infantil`), atención
 *   psicológica a menores, bloqueante (DS-2026-12-13-03);
 * - dos menores con su madre (una autorización otorgada, la otra no) y una madre con su hijo y el
 *   padre, con la atención psicológica otorgada por la vía del art. 156 (reservada); la madre y el
 *   hijo, protegidos (como en un caso real de violencia).
 *
 * Los consentimientos se generan, se suben y se revisan con los servicios del módulo, como
 * psicologa.ciam; el «escaneo» es la propia hoja generada. Se lanza **desde la copia de staging**,
 * cuyo disco de documentos es el que sirve staging: lanzado desde otra copia, los registros
 * apuntarían a ficheros que staging no tiene. Con CONSENTIMIENTOS_DRY_RUN=1 lo hace todo y lo
 * deshace (borra los ficheros que guardó).
 */
class ConsentimientosPruebaSeeder extends Seeder
{
    use SoloFueraDeProduccion;

    private const CENTRO_CIAM = 'CIAM Puente de Vallecas';

    private const ETIQUETA = 'TEST_CIAM';

    private const OTRO_CENTRO = 'Centro de Servicios Sociales Entrevías';

    private DemoRegistrador $registrador;

    private Centro $ciam;

    private User $psicologa;

    /** @var list<string> */
    private array $temporales = [];

    /** @var list<int> Documentos guardados en la custodia, para borrar sus ficheros en la simulación. */
    private array $documentos = [];

    public function run(): void
    {
        $this->registrador = new DemoRegistrador(self::ETIQUETA);
        $dryRun = filter_var(getenv('CONSENTIMIENTOS_DRY_RUN'), FILTER_VALIDATE_BOOL);

        DB::beginTransaction();
        try {
            $this->cargar();
        } catch (\Throwable $e) {
            DB::rollBack();

            throw $e;
        } finally {
            Auth::forgetUser();
            array_map('unlink', array_filter($this->temporales, 'is_file'));
        }

        if ($dryRun) {
            $this->borrarFicherosNuevos();
            DB::rollBack();
        } else {
            DB::commit();
        }

        $this->command->info(($dryRun ? '[simulación, deshecha] ' : '').'Creados: '.json_encode($this->registrador->resumen()['creados'], JSON_UNESCAPED_UNICODE));
    }

    private function cargar(): void
    {
        $this->ciam = Centro::where('nombre', self::CENTRO_CIAM)->first()
            ?? throw new RuntimeException('No existe el «'.self::CENTRO_CIAM.'»: lo trae el paquete del municipio de Madrid.');
        // Los tipos del CIAM son datos del paquete (tarea 2.4): el seeder de prueba no los crea
        if (! TipoConsentimiento::where('propietario_type', $this->ciam->getMorphClass())->where('propietario_id', $this->ciam->id)->exists()) {
            throw new RuntimeException('El «'.self::CENTRO_CIAM.'» no tiene sus tipos de consentimiento: carga antes el paquete del municipio de Madrid (módulo consentimientos).');
        }
        $this->psicologa = User::where('email', 'psicologa.ciam@vida.local')->firstOrFail();
        Auth::setUser($this->psicologa);

        $actividades = $this->tipo('autorizacion_actividades_menores');
        $psicologica = $this->tipo('atencion_psicologica_menores');
        $this->usoImagenOtroCentro();

        $this->requisito('consentimientos.requisito.inscribir', AccionRequisito::InscribirActividad, AmbitoRequisito::Centro, $this->ciam->id,
            $actividades, NivelRequisito::Salvable, Condicion::edadMenorQue(18));
        $tipoPlan = (int) DB::table('tipos_plan')->where('slug', TiposPlanCiam::PIA_INFANTIL)->value('id')
            ?: throw new RuntimeException('Falta el tipo de plan «'.TiposPlanCiam::PIA_INFANTIL.'»: lanza antes ConfiguracionCiamSeeder.');
        $this->requisito('consentimientos.requisito.plan', AccionRequisito::CrearPlan, AmbitoRequisito::TipoPlan, $tipoPlan,
            $psicologica, NivelRequisito::Bloqueante);

        // Dos menores: Lucía con la autorización de actividades otorgada; Mateo, sin ella
        $rocio = $this->persona('consentimientos.rocio', 'Rocío', 'Prueba Consentimientos', '1988-03-14', 'F');
        $lucia = $this->persona('consentimientos.lucia', 'Lucía', 'Prueba Consentimientos', '2016-05-20', 'F', menor: true);
        $this->progenitor('consentimientos.lucia.madre', $lucia, $rocio);
        $this->otorgar('consentimientos.lucia.actividades', $actividades, $lucia, [$rocio]);

        $elena = $this->persona('consentimientos.elena', 'Elena', 'Prueba Consentimientos', '1991-09-02', 'F');
        $mateo = $this->persona('consentimientos.mateo', 'Mateo', 'Prueba Consentimientos', '2017-11-08', 'M', menor: true);
        $this->progenitor('consentimientos.mateo.madre', $mateo, $elena);

        // Madre e hijo con el padre registrado: atención psicológica por la vía del art. 156 (reservada)
        $sara = $this->persona('consentimientos.sara', 'Sara', 'Prueba Art156', '1985-01-27', 'F');
        $diego = $this->persona('consentimientos.diego', 'Diego', 'Prueba Art156', '2015-06-30', 'M', menor: true);
        $padre = $this->persona('consentimientos.padre_diego', 'Andrés', 'Prueba Art156', '1983-04-11', 'M', historia: false);
        $this->progenitor('consentimientos.diego.madre', $diego, $sara);
        $this->progenitor('consentimientos.diego.padre', $diego, $padre);
        // Protegidos, como en un caso real del art. 156: desde otro centro hay que pedir acceso (RN-17)
        $this->protegida($sara);
        $this->protegida($diego);
        $this->otorgar('consentimientos.diego.psicologica', $psicologica, $diego, [$sara], ViaAlternativa::Art156, ['fecha' => Carbon::today()->subDays(7)->toDateString(), 'medio' => 'Burofax']);
    }

    private function tipo(string $codigo): TipoConsentimiento
    {
        return TipoConsentimiento::where('propietario_type', $this->ciam->getMorphClass())->where('propietario_id', $this->ciam->id)
            ->where('codigo', $codigo)->firstOrFail();
    }

    private function usoImagenOtroCentro(): void
    {
        $centro = Centro::where('nombre', self::OTRO_CENTRO)->firstOrFail();

        $this->registrador->obtenerOCrear('consentimientos.tipo.uso_imagen_entrevias', TipoConsentimiento::class, function () use ($centro): TipoConsentimiento {
            $catalogo = app(CatalogoConsentimientosService::class);
            $tipo = $catalogo->crearTipo($centro, [
                'codigo' => 'uso_imagen', 'nombre' => 'Uso de imagen', 'clave_comun' => 'uso_imagen',
                'naturaleza' => NaturalezaConsentimiento::Consentimiento,
            ]);
            $tipo->reglas()->create(['orden' => 0, 'condicion' => ['tipo' => 'edad_menor_que', 'n' => 18], 'otorgante' => RolOtorgante::TitularPatriaPotestad, 'firma_persona' => false]);
            $tipo->reglas()->create(['orden' => 1, 'condicion' => ['tipo' => 'siempre'], 'otorgante' => RolOtorgante::Persona, 'firma_persona' => false]);

            $version = $catalogo->crearBorrador($tipo, null, texto: "{{otorgante_nombre}} autoriza a {{propietario}} a usar la imagen de {{titular_nombre}} en los carteles y la memoria anual del centro.\n\nMadrid, {{fecha}}.");
            $catalogo->publicar($version, null);

            return $tipo;
        });
    }

    private function requisito(string $clave, AccionRequisito $accion, AmbitoRequisito $ambito, int $ambitoId, TipoConsentimiento $tipo, NivelRequisito $nivel, ?Condicion $condicion = null): void
    {
        $this->registrador->obtenerOCrear($clave, RequisitoAccion::class, fn () => RequisitoAccion::create([
            'accion' => $accion, 'ambito_tipo' => $ambito, 'ambito_id' => $ambitoId, 'condicion' => $condicion?->aArray(),
            'tipo_requisito' => VerificadorConsentimiento::CLAVE, 'parametros' => ['tipo_id' => $tipo->id],
            'nivel' => $nivel, 'activo' => true,
        ]));
    }

    /** Persona con su Historia Social en el CIAM y, si es menor, asignada al centro (para «Requisitos en sus centros»). */
    private function persona(string $clave, string $nombre, string $apellido, string $nacimiento, string $sexo, bool $menor = false, bool $historia = true): Ciudadano
    {
        $persona = $this->registrador->obtenerOCrear($clave, Ciudadano::class, fn () => Ciudadano::withoutGlobalScopes()->create([
            'nombre' => $nombre, 'apellido1' => $apellido, 'fecha_nacimiento' => $nacimiento, 'sexo' => $sexo, 'municipio' => 'Madrid',
            'nivel_identificacion' => 'identificado', 'colectivo_extra_protegido' => false, 'activo' => true,
        ]));

        if ($historia) {
            $this->registrador->obtenerOCrear("{$clave}.historia", HistoriaSocial::class, fn () => HistoriaSocial::withoutGlobalScopes()->create([
                'ciudadano_id' => $persona->id, 'unidad_organizativa_id' => $this->ciam->unidad_organizativa_id, 'estado' => 'abierta',
            ]));
        }
        if ($menor) {
            $this->registrador->obtenerOCrear("{$clave}.asignacion", AsignacionCentro::class, fn () => AsignacionCentro::create([
                'ciudadano_id' => $persona->id, 'tipo_centro_id' => $this->ciam->tipo_centro_id, 'centro_id' => $this->ciam->id,
                'modo' => 'manual', 'motivo' => 'Datos de prueba de consentimientos', 'fecha_inicio' => Carbon::today()->subMonths(2)->toDateString(),
            ]));
        }

        return $persona;
    }

    private function protegida(Ciudadano $persona): void
    {
        if (! $persona->colectivo_extra_protegido) {
            app(ProteccionCiudadanoService::class)->marcar($persona, $this->psicologa, 'Violencia contra la madre; atención del menor por la vía del art. 156 CC (datos de prueba)');
            $persona->refresh();
        }
    }

    private function progenitor(string $clave, Ciudadano $hijo, Ciudadano $progenitor): void
    {
        $this->registrador->obtenerOCrear($clave, CiudadanoRelacion::class, fn () => CiudadanoRelacion::create([
            'ciudadano_id' => $hijo->id, 'ciudadano_relacionado_id' => $progenitor->id, 'tipo_relacion' => 'padre',
            'fecha_inicio' => $hijo->fecha_nacimiento,
        ]));
    }

    /**
     * Genera la hoja, la sube firmada (el escaneo es la propia hoja) y la revisa.
     *
     * @param list<Ciudadano> $firmantes
     * @param array{fecha: string, medio: string}|null $informado
     */
    private function otorgar(string $clave, TipoConsentimiento $tipo, Ciudadano $titular, array $firmantes, ?ViaAlternativa $via = null, ?array $informado = null): void
    {
        $this->registrador->obtenerOCrear($clave, Consentimiento::class, function () use ($tipo, $titular, $firmantes, $via, $informado): Consentimiento {
            $elegidos = $via === null ? [] : [0 => $firmantes[0]->id];
            $hoja = app(GeneracionConsentimientoService::class)->generar($tipo->fresh(), [$titular], new OtorgantesElegidos($elegidos), $via, $this->psicologa);

            $escaneo = tempnam(sys_get_temp_dir(), 'consentimiento-prueba-');
            file_put_contents($escaneo, $hoja->contenido);
            $this->temporales[] = $escaneo;

            $apartados = $tipo->versionPublicada?->apartados->pluck('codigo')->all() ?? [];
            /** @var Collection<int, Consentimiento> $registros */
            $registros = app(RegistroFirmaService::class)->subirFirmado($hoja->codigoHoja, $escaneo, new DatosFirma(
                fechaFirma: Carbon::today(),
                resultados: $apartados === [] ? [DatosFirma::SIN_APARTADOS => true] : array_fill_keys($apartados, true),
                firmantes: array_map(fn (Ciudadano $c) => $c->id, $firmantes),
                soporteVia: $via === null ? null : $escaneo,
                informado: $informado,
            ), $this->psicologa);

            $otorgado = app(RegistroFirmaService::class)->revisar($registros->sole(), $this->psicologa)->sole();
            array_push($this->documentos, ...$otorgado->documentos()->pluck('documento_id')->all());

            return $otorgado;
        });
    }

    /** En la simulación, los ficheros guardados en la custodia se borran: la transacción no los deshace. */
    private function borrarFicherosNuevos(): void
    {
        $almacen = app(AlmacenDocumentos::class);
        DocumentoVersion::whereIn('documento_id', $this->documentos)->get()
            ->each(fn (DocumentoVersion $v) => $almacen->eliminar($v->clave_almacenamiento, $v->disco));
    }
}
