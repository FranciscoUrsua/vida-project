<?php

namespace Modules\Consentimientos\Tests\Concerns;

use App\Models\Ciudadano;
use App\Models\User;
use App\Services\AmbitoUsuario;
use App\Support\FolioGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Modules\Centro\Models\Centro;
use Modules\Centro\Models\Servicio;
use Modules\Ciudadania\Enums\AmbitoRepresentacion;
use Modules\Ciudadania\Models\CiudadanoIdentificador;
use Modules\Consentimientos\Enums\EfectoCambioOtorgante;
use Modules\Consentimientos\Enums\EstadoConsentimiento;
use Modules\Consentimientos\Enums\NaturalezaConsentimiento;
use Modules\Consentimientos\Enums\RolOtorgante;
use Modules\Consentimientos\Enums\ViaAlternativa;
use Modules\Consentimientos\Models\Consentimiento;
use Modules\Consentimientos\Models\TipoConsentimiento;
use Modules\Consentimientos\Services\CatalogoConsentimientosService;
use Modules\Consentimientos\Services\GeneracionConsentimientoService;
use Modules\Consentimientos\Services\RegistroFirmaService;
use Modules\Consentimientos\Support\DatosFirma;
use Modules\Consentimientos\Support\OtorgantesElegidos;
use Modules\Consentimientos\Support\PdfGenerado;
use Modules\Requisitos\Tests\Concerns\RequisitosTestSetup;

/**
 * Escenario de los «Datos» de los tests de consentimientos: el de requisitos (representación legal
 * y CIAM) más el servicio RMI y los seis tipos, con versión publicada validada salvo
 * `$tipoImagenCss`, los usuarios del circuito y la custodia de documentos en un disco falso.
 */
trait ConsentimientosTestSetup
{
    use RequisitosTestSetup;

    protected Servicio $servicioRmi;

    /** `consulta_basica` en el CIAM Puente de Vallecas. */
    protected User $auxVallecas;

    protected User $psicologaUsera;

    protected User $tsNorte;

    /** Adscrita al servicio RMI; `consulta_basica`, porque `tramitacion` no genera (DS-2026-12-12-01). */
    protected User $tramitadoraRmi;

    protected TipoConsentimiento $tipoImagen;

    protected TipoConsentimiento $tipoActividades;

    protected TipoConsentimiento $tipoPsico;

    protected TipoConsentimiento $tipoDatos;

    protected TipoConsentimiento $tipoImagenCss;

    protected TipoConsentimiento $tipoRmi;

    protected function montarConsentimientos(): void
    {
        $this->montarRequisitos();

        Storage::fake('documentos');
        $temporal = $this->carpetaTemporalDeTest('ingesta-consentimientos');
        File::deleteDirectory($temporal);
        config(['documentos.ingesta.directorio_temporal' => $temporal]);

        $uoRmi = $this->uo('Servicio RMI', 'funcional', $this->uoArea);
        $this->servicioRmi = Servicio::create([
            'nombre' => 'Servicio de Renta Mínima de Inserción',
            'nombre_corto' => 'RMI',
            'unidad_organizativa_id' => $uoRmi->id,
            'cargo_nombre' => 'Jefatura del Servicio RMI',
            'activo' => true,
            'fecha_alta' => '2026-01-01',
        ]);

        $this->auxVallecas = $this->usuario('aux.vallecas', 'consulta_basica', $this->uoCiamVallecas);
        $this->psicologaUsera = $this->usuario('psicologa.usera', 'intervencion', $this->uoCiamUsera);
        $this->tsNorte = $this->usuario('ts.norte', 'intervencion', $this->uoCssNorte);
        $this->tramitadoraRmi = $this->usuario('tramitadora.rmi', 'consulta_basica', $uoRmi);
        app(AmbitoUsuario::class)->olvidar();

        CiudadanoIdentificador::create(['ciudadano_id' => $this->ana->id, 'tipo' => 'dni', 'valor' => '12345678Z', 'fecha_inicio' => '2020-01-01']);

        $this->tipoImagen = $this->tipoConsentimiento($this->ciamVallecas, 'uso_imagen', 'Uso de imagen', [
            [['tipo' => 'edad_menor_que', 'n' => 14], RolOtorgante::TitularPatriaPotestad, false],
            [['tipo' => 'edad_entre', 'desde' => 14, 'hasta' => 18], RolOtorgante::TitularPatriaPotestad, true],
            [['tipo' => 'medida_apoyo_representativa'], RolOtorgante::RepresentanteAmbito, false],
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], [
            'ambito_representacion' => AmbitoRepresentacion::Imagen,
            'clave_comun' => 'uso_imagen',
        ], apartados: ['uso_interno' => 'Uso interno del centro', 'publicacion' => 'Publicación en web y redes']);

        $this->tipoActividades = $this->tipoConsentimiento($this->ciamVallecas, 'autorizacion_actividades', 'Autorización para actividades', [
            [['tipo' => 'edad_menor_que', 'n' => 18], RolOtorgante::TitularPatriaPotestad, false],
        ], ['naturaleza' => NaturalezaConsentimiento::Autorizacion], vias: [ViaAlternativa::ImposibilidadComunicacion]);

        $this->tipoPsico = $this->tipoConsentimiento($this->ciamVallecas, 'atencion_psicologica', 'Atención psicológica a menores', [
            [['tipo' => 'edad_menor_que', 'n' => 16], RolOtorgante::TodosTitularesPatriaPotestad, false],
            [['tipo' => 'edad_entre', 'desde' => 16, 'hasta' => 18], RolOtorgante::TodosTitularesPatriaPotestad, true],
        ], [
            'naturaleza' => NaturalezaConsentimiento::Autorizacion,
            'efecto_cambio_otorgante' => EfectoCambioOtorgante::Caduca,
        ], vias: [ViaAlternativa::Art156, ViaAlternativa::ResolucionJudicial]);

        $this->tipoDatos = $this->tipoConsentimiento($this->ciamVallecas, 'tratamiento_datos', 'Tratamiento de datos', [
            [['tipo' => 'edad_menor_que', 'n' => 14], RolOtorgante::TitularPatriaPotestad, false],
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['naturaleza' => NaturalezaConsentimiento::Informacion]);

        $this->tipoImagenCss = $this->tipoConsentimiento($this->cssNorte, 'uso_imagen', 'Uso de imagen', [
            [['tipo' => 'edad_menor_que', 'n' => 18], RolOtorgante::TitularPatriaPotestad, false],
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['clave_comun' => 'uso_imagen'], validada: false, texto: 'Autorizo al CSS Norte a usar mi imagen.');

        $this->tipoRmi = $this->tipoConsentimiento($this->servicioRmi, 'informacion_rmi', 'Información sobre la RMI', [
            [['tipo' => 'siempre'], RolOtorgante::Persona, false],
        ], ['naturaleza' => NaturalezaConsentimiento::Informacion]);
    }

    /**
     * Tipo con su versión 1 publicada.
     *
     * @param list<array{0: array<string, int|string>, 1: RolOtorgante, 2: bool}> $reglas condición, otorgante, firma la persona
     * @param array<model-property<TipoConsentimiento>, mixed> $extra
     * @param list<ViaAlternativa> $vias
     * @param array<string, string> $apartados código => texto
     */
    protected function tipoConsentimiento(
        Centro|Servicio $propietario,
        string $codigo,
        string $nombre,
        array $reglas,
        array $extra = [],
        array $vias = [],
        array $apartados = [],
        bool $validada = true,
        ?string $texto = null,
    ): TipoConsentimiento {
        $catalogo = app(CatalogoConsentimientosService::class);

        $tipo = $catalogo->crearTipo($propietario, [
            'codigo' => $codigo,
            'nombre' => $nombre,
            'naturaleza' => NaturalezaConsentimiento::Consentimiento,
            ...$extra,
        ]);

        foreach ($reglas as $orden => [$condicion, $otorgante, $firmaPersona]) {
            $tipo->reglas()->create(['orden' => $orden, 'condicion' => $condicion, 'otorgante' => $otorgante, 'firma_persona' => $firmaPersona]);
        }
        foreach ($vias as $via) {
            $tipo->vias()->create(['via' => $via]);
        }

        $version = $catalogo->crearBorrador($tipo, $this->admin, texto: $texto ?? "Yo, {{otorgante_nombre}}, en relación con {{titular_nombre}}: {$nombre}.");
        $orden = 0;
        foreach ($apartados as $codigoApartado => $textoApartado) {
            $version->apartados()->create(['codigo' => $codigoApartado, 'texto' => $textoApartado, 'orden' => $orden++]);
        }
        $catalogo->publicar($version, $this->admin, validada: $validada);

        return $tipo->fresh();
    }

    /** Registro pendiente de firma con la versión publicada, como lo dejaría la generación. */
    protected function consentimientoPendiente(TipoConsentimiento $tipo, Ciudadano $titular, ?ViaAlternativa $via = null): Consentimiento
    {
        return Consentimiento::create([
            'tipo_consentimiento_id' => $tipo->id,
            'version_id' => $tipo->versionPublicada?->id,
            'titular_id' => $titular->id,
            'estado' => EstadoConsentimiento::PendienteFirma,
            'via' => $via,
            'pendiente_hasta' => now()->addDays(30)->toDateString(),
            'creado_por' => $this->admin->id,
        ]);
    }

    /** Hoja escaneada de prueba (la de los tests de la custodia). */
    protected function escaneo(): string
    {
        return base_path('Modules/Documentos/tests/fixtures/valido.pdf');
    }

    /**
     * @param Ciudadano|list<Ciudadano> $titulares
     * @param array<int, int|null> $elegidos Hueco => persona; los huecos de un solo candidato se rellenan solos.
     */
    protected function generarHoja(TipoConsentimiento $tipo, Ciudadano|array $titulares, array $elegidos = [], ?ViaAlternativa $via = null, ?User $usuario = null): PdfGenerado
    {
        return app(GeneracionConsentimientoService::class)->generar(
            $tipo->fresh(),
            is_array($titulares) ? $titulares : [$titulares],
            new OtorgantesElegidos($elegidos),
            $via,
            $usuario ?? $this->psicologaVallecas,
        );
    }

    /**
     * Sube la hoja firmada. Por defecto, todos los apartados otorgados y firmada hoy.
     *
     * @param list<Ciudadano> $firmantes
     * @param array<string, bool>|null $resultados
     * @param array{fecha: string, medio: string}|null $informado
     *
     * @return Collection<int, Consentimiento>
     */
    protected function subirHoja(PdfGenerado|string $hoja, array $firmantes, ?array $resultados = null, ?string $fecha = null, ?User $usuario = null, ?string $soporte = null, ?array $informado = null): Collection
    {
        $codigo = $hoja instanceof PdfGenerado ? $hoja->codigoHoja : $hoja;
        $primero = Consentimiento::deHoja((string) FolioGenerator::normalizar($codigo))->firstOrFail();

        return app(RegistroFirmaService::class)->subirFirmado($codigo, $this->escaneo(), new DatosFirma(
            fechaFirma: Carbon::parse($fecha ?? Carbon::today()->toDateString()),
            resultados: $resultados ?? $this->todoOtorgado($primero->tipo),
            firmantes: array_map(fn (Ciudadano $c) => $c->id, $firmantes),
            soporteVia: $soporte,
            informado: $informado,
        ), $usuario ?? $this->psicologaVallecas);
    }

    /** @return array<string, bool> */
    protected function todoOtorgado(TipoConsentimiento $tipo, bool $otorgado = true): array
    {
        $apartados = $tipo->versionPublicada?->apartados->pluck('codigo')->all() ?? [];

        return $apartados === [] ? [DatosFirma::SIN_APARTADOS => $otorgado] : array_fill_keys($apartados, $otorgado);
    }

    /**
     * Genera, sube y revisa una hoja en la fecha indicada (y vuelve a la fecha de los tests).
     *
     * @param Ciudadano|list<Ciudadano> $titulares
     * @param list<Ciudadano> $firmantes
     * @param array<int, int|null> $elegidos
     *
     * @return Collection<int, Consentimiento>
     */
    protected function otorgado(TipoConsentimiento $tipo, Ciudadano|array $titulares, array $firmantes, string $fecha = '2026-12-15', array $elegidos = [], ?User $usuario = null): Collection
    {
        $ahora = Carbon::now();
        Carbon::setTestNow($fecha.' 10:00:00');
        try {
            $usuario ??= $this->psicologaVallecas;
            $hoja = $this->generarHoja($tipo, $titulares, $elegidos, usuario: $usuario);
            $registros = $this->subirHoja($hoja, $firmantes, usuario: $usuario);

            return app(RegistroFirmaService::class)->revisar($registros->first(), $usuario)->map->fresh();
        } finally {
            Carbon::setTestNow($ahora);
        }
    }
}
