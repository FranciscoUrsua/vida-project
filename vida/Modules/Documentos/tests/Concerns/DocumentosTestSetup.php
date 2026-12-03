<?php

namespace Modules\Documentos\Tests\Concerns;

use App\Models\Ciudadano;
use App\Models\UnidadOrganizativa;
use App\Models\User;
use App\Models\UsuarioUo;
use Database\Seeders\PermisosSeeder;
use Database\Seeders\RolesSeeder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Modules\Ciudadania\Models\UnidadConvivencia;
use Modules\Documentos\Data\DatosIngesta;
use Modules\Documentos\Enums\CanalCaptura;
use Modules\Documentos\Enums\FamiliaDocumental;
use Modules\Documentos\Enums\OrigenEni;
use Modules\Documentos\Enums\PoliticaVersiones;
use Modules\Documentos\Exceptions\IngestaRechazadaException;
use Modules\Documentos\Models\Documento;
use Modules\Documentos\Models\TipoDocumental;
use Modules\Documentos\Services\CicloVidaDocumentoService;

/**
 * Actores, tipos documentales y utilidades comunes de los tests de la custodia v2.
 *
 * @see docs/instrucciones-cli/documentos-custodia-tests.md «Actores y datos reutilizados»
 */
trait DocumentosTestSetup
{
    protected User $admin;

    protected User $profesional;

    protected User $profesionalOtraUo;

    protected UnidadOrganizativa $uo;

    protected UnidadOrganizativa $otraUo;

    protected UnidadConvivencia $uc;

    protected Ciudadano $ana;

    protected Ciudadano $luis;

    protected Ciudadano $eva;

    protected Ciudadano $pablo;

    protected Ciudadano $ciudadanoAjeno;

    protected TipoDocumental $tipoDni;

    protected TipoDocumental $tipoEmpadronamiento;

    protected TipoDocumental $tipoInformeMedico;

    protected TipoDocumental $tipoConConservacion;

    /**
     * Prepara disco falso, roles, actores y tipos documentales.
     *
     * El ámbito de acceso de los profesionales a los ciudadanos se completará con
     * los tests de acceso (grupo G).
     *
     * @return void
     */
    protected function prepararDocumentos(): void
    {
        Storage::fake('documentos');

        // Zona temporal de ingesta propia de los tests, vacía al empezar cada uno.
        $temporal = $this->carpetaTemporalDeTest('ingesta');
        File::deleteDirectory($temporal);
        config(['documentos.ingesta.directorio_temporal' => $temporal]);

        $this->seed(PermisosSeeder::class);
        $this->seed(RolesSeeder::class);

        $this->uo = UnidadOrganizativa::create(['nombre' => 'CSS Documentos', 'tipo' => 'centro', 'activa' => true]);
        $this->otraUo = UnidadOrganizativa::create(['nombre' => 'CSS Ajeno', 'tipo' => 'centro', 'activa' => true]);
        // R1 (RN-15 en toda actuación): subir documentos exige estar adscrito a un centro
        $this->centroParaUo($this->uo);
        $this->centroParaUo($this->otraUo);

        $this->admin = User::factory()->create();
        $this->admin->assignRole('adm_sistema');

        $this->profesional = $this->usuarioEnUo($this->uo);
        $this->profesionalOtraUo = $this->usuarioEnUo($this->otraUo);

        [$this->ana, $this->luis, $this->eva, $this->pablo, $this->ciudadanoAjeno] = Ciudadano::factory()->count(5)->create()->all();

        $this->uc = UnidadConvivencia::create(['domicilio' => 'Calle Prueba 1', 'fecha_constitucion' => now()->toDateString()]);
        foreach ([$this->ana, $this->luis, $this->eva, $this->pablo] as $miembro) {
            $this->uc->agregarMiembro($miembro->id);
        }

        $this->tipoDni = $this->tipo('dni', ['politica_versiones' => PoliticaVersiones::PurgarNoRetenidas]);
        $this->tipoEmpadronamiento = $this->tipo('certificado_empadronamiento', ['caduca' => true, 'validez_dias' => 90]);
        $this->tipoInformeMedico = $this->tipo('informe_medico', ['metadatos_requeridos' => ['fecha_emision', 'organo_emisor']]);
        $this->tipoConConservacion = $this->tipo('con_conservacion', ['conservacion_anyos' => 5]);
    }

    /**
     * Crea un usuario con rol intervencion adscrito a la UO indicada.
     *
     * @param UnidadOrganizativa $uo UO de adscripción.
     *
     * @return User
     */
    protected function usuarioEnUo(UnidadOrganizativa $uo): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('intervencion');

        UsuarioUo::create([
            'usuario_id' => $usuario->id,
            'unidad_organizativa_id' => $uo->id,
            'tipo_vinculo' => 'interno',
            'fecha_inicio' => today()->toDateString(),
        ]);

        return $usuario;
    }

    /**
     * Crea un tipo documental de familia «aportado por el ciudadano» con los atributos dados.
     *
     * @param string $codigo Código del tipo.
     * @param array<string, mixed> $atributos Atributos que sustituyen a los por defecto.
     *
     * @return TipoDocumental
     */
    protected function tipo(string $codigo, array $atributos = []): TipoDocumental
    {
        $tipo = new TipoDocumental([
            'codigo' => $codigo,
            'nombre' => ucfirst(str_replace('_', ' ', $codigo)),
            'familia' => FamiliaDocumental::AportadoCiudadano,
            'origen_eni' => OrigenEni::Ciudadano,
            'caduca' => false,
            'politica_versiones' => PoliticaVersiones::Conservar,
            'vinculables' => ['ciudadano'],
            'activo' => true,
        ]);
        $tipo->fill($atributos)->save();

        return $tipo;
    }

    /**
     * Ruta de un fichero de prueba.
     *
     * @param string $nombre Nombre del fichero en tests/fixtures, o una ruta absoluta.
     *
     * @return string
     */
    protected function fixture(string $nombre): string
    {
        if (str_starts_with($nombre, '/')) {
            return $nombre;
        }

        return dirname(__DIR__).'/fixtures/'.$nombre;
    }

    /**
     * Da de alta un documento a través del servicio de ciclo de vida.
     *
     * @param list<Model> $vinculos Entidades vinculadas.
     * @param TipoDocumental|null $tipo Tipo; por defecto, DNI.
     * @param string $fichero Fixture de origen.
     * @param array<string, mixed> $datos Argumentos adicionales de DatosIngesta.
     *
     * @return Documento
     */
    protected function alta(array $vinculos, ?TipoDocumental $tipo = null, string $fichero = 'valido.pdf', array $datos = []): Documento
    {
        return app(CicloVidaDocumentoService::class)->altaDocumento(
            $this->fixture($fichero),
            new DatosIngesta(
                tipo: $tipo ?? $this->tipoDni,
                usuario: $datos['usuario'] ?? $this->profesional,
                canal: $datos['canal'] ?? CanalCaptura::Presencial,
                vinculos: $vinculos,
                nombreOriginal: $datos['nombreOriginal'] ?? null,
                fechaEmision: $datos['fechaEmision'] ?? null,
                organoEmisor: $datos['organoEmisor'] ?? null,
            ),
        );
    }

    /**
     * Objetos presentes en el disco de documentos.
     *
     * @return list<string>
     */
    protected function objetosEnDisco(): array
    {
        return Storage::disk('documentos')->allFiles();
    }

    /**
     * Filas de la custodia y objetos en disco en este momento, para comparar tras una ingesta.
     *
     * @return array{documentos: int, versiones: int, vinculos: int, objetos: int}
     */
    protected function rastroIngesta(): array
    {
        return [
            'documentos' => DB::table('documentos')->count(),
            'versiones' => DB::table('documento_versiones')->count(),
            'vinculos' => DB::table('documento_vinculos')->count(),
            'objetos' => count($this->objetosEnDisco()),
        ];
    }

    /**
     * Comprueba que una ingesta no ha dejado nada: ni filas, ni objetos, ni temporales.
     *
     * @param array{documentos: int, versiones: int, vinculos: int, objetos: int} $antes Rastro previo.
     *
     * @return void
     */
    protected function assertIngestaSinRastro(array $antes): void
    {
        $this->assertSame($antes, $this->rastroIngesta(), 'La ingesta rechazada ha dejado filas u objetos.');
        $this->assertTemporalVacio();
    }

    /**
     * Comprueba que la zona temporal de ingesta no conserva ningún fichero.
     *
     * @return void
     */
    protected function assertTemporalVacio(): void
    {
        $temporal = (string) config('documentos.ingesta.directorio_temporal');
        $restos = is_dir($temporal) ? File::allFiles($temporal, true) : [];

        $this->assertSame([], array_map(fn ($f) => $f->getRelativePathname(), $restos), 'Quedan ficheros en la zona temporal de ingesta.');
    }

    /**
     * Ingiere un fichero que debe rechazarse y comprueba el código y que no queda rastro.
     *
     * @param string $fichero Fixture o ruta absoluta.
     * @param string $codigo Código de motivo esperado.
     * @param TipoDocumental|null $tipo Tipo; por defecto, DNI.
     *
     * @return void
     */
    protected function assertIngestaRechazada(string $fichero, string $codigo, ?TipoDocumental $tipo = null): void
    {
        $antes = $this->rastroIngesta();

        try {
            $this->alta([$this->ana], $tipo, $fichero);
            $this->fail("«{$fichero}» debió rechazarse con {$codigo}.");
        } catch (IngestaRechazadaException $e) {
            $this->assertSame($codigo, $e->codigo, "«{$fichero}» se rechazó por otro motivo.");
        }

        $this->assertIngestaSinRastro($antes);
    }
}
